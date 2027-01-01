<?php

namespace App\Services;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AcquisitionService
{
    private const PAYMENT_STATUS_MAP = [
        Acquisition::SOURCE_CASH   => Acquisition::PAYMENT_PAID,
        Acquisition::SOURCE_CREDIT => Acquisition::PAYMENT_UNPAID,
        Acquisition::SOURCE_GRANT  => Acquisition::PAYMENT_NOT_APPLICABLE,
        Acquisition::SOURCE_GIFT   => Acquisition::PAYMENT_NOT_APPLICABLE,
    ];

    /**
     * Simpan satu dokumen perolehan (header + detail) beserta jurnal Tahap 1 (ACQ).
     * Aset tetap didebit ke akun perantara 1-2105 (Aset Tetap Belum Dikonversi).
     */
    public function recordAcquisition(array $data): Acquisition
    {
        return DB::transaction(function () use ($data) {
            $tenantId = auth()->user()?->tenant_id;

            if (! $tenantId) {
                throw new RuntimeException('Tenant aktif tidak terdeteksi. Silakan login ulang.');
            }

            $sourceType = (string) ($data['source_type'] ?? '');
            $this->assertHeaderPayload($sourceType, $data);

            $resolvedItems = $this->resolveItems((int) $tenantId, $data['items'] ?? []);

            if ($resolvedItems->isEmpty()) {
                throw new RuntimeException('Dokumen perolehan harus memiliki minimal satu item.');
            }

            $totalCents = (int) $resolvedItems->sum('amount_cents');
            $total = round($totalCents / 100, 2);

            $acquisitionCode = $this->generateAcquisitionCode((int) $tenantId, $data['acquisition_date']);
            $invoiceNo = trim((string) ($data['invoice_no'] ?? ''))
                ?: $this->generateInvoiceNumber((int) $tenantId, $data['acquisition_date']);

            // 1. Jurnal header Tahap 1 (ACQ)
            $journal = JournalHeader::create([
                'tenant_id'        => $tenantId,
                'no_ref'           => $this->generateJournalRef($acquisitionCode, $data['acquisition_date']),
                'transaction_date' => $data['acquisition_date'],
                'description'      => sprintf(
                    'Perolehan %s — %d item dari %s (Faktur %s)',
                    $acquisitionCode,
                    $resolvedItems->count(),
                    trim((string) ($data['vendor_name'] ?? '-')),
                    $invoiceNo
                ),
                'source_type'      => 'acquisition',
                'source_code'      => $acquisitionCode,
            ]);

            // 2. Debit dikelompokkan per akun: 1-2105 (aset tetap belum dikonversi) / 1-14xx (consumable).
            $debitCents = [];
            foreach ($resolvedItems as $row) {
                $accountId = $row['debit_account']->account_id;
                $debitCents[$accountId] = ($debitCents[$accountId] ?? 0) + $row['amount_cents'];
            }

            $creditAccount = $this->resolveCreditAccount($sourceType);
            $creditCents = $totalCents;

            // Wajib Debit === Kredit (dihitung dalam satuan sen agar eksak).
            if (array_sum($debitCents) !== $creditCents) {
                throw new RuntimeException('Jurnal tidak seimbang. Transaksi dibatalkan.');
            }

            foreach ($debitCents as $accountId => $cents) {
                JournalEntry::create([
                    'journal_id' => $journal->journal_id,
                    'account_id' => $accountId,
                    'debit'      => round($cents / 100, 2),
                    'kredit'     => 0.00,
                ]);
            }

            JournalEntry::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $creditAccount->account_id,
                'debit'      => 0.00,
                'kredit'     => round($creditCents / 100, 2),
            ]);

            // 3. Header dokumen perolehan dengan kode identitas internal ACQ.
            $acquisition = Acquisition::create([
                'tenant_id'             => $tenantId,
                'journal_id'            => $journal->journal_id,
                'acquisition_code'      => $acquisitionCode,
                'source_type'           => $sourceType,
                'invoice_no'            => $invoiceNo,
                'vendor_name'           => trim((string) ($data['vendor_name'] ?? '')),
                'acquisition_date'      => $data['acquisition_date'],
                'total_amount'          => $total,
                'payment_status'        => self::PAYMENT_STATUS_MAP[$sourceType],
                'valuation_basis'       => $data['valuation_basis'] ?? null,
                'valuation_reference'   => $data['valuation_reference'] ?? null,
                'reference_document_no' => $data['reference_document_no'] ?? null,
            ]);

            // Hubungkan FK eksplisit acquisition_id pada journal_headers
            $journal->update(['acquisition_id' => $acquisition->acquisition_id]);

            // 4. Detail item. Aset fisik baru dibentuk lewat konversi/penetapan (Tahap 2).
            foreach ($resolvedItems as $row) {
                $acquisition->items()->create([
                    'item_type'     => $row['item_type'],
                    'item_name'     => trim((string) $row['item_name']),
                    'category_id'   => $row['category']?->category_id,
                    'quantity'      => $row['quantity'],
                    'unit_cost'     => $row['unit_cost'],
                    'converted_qty' => 0,
                ]);
            }

            return $acquisition->load('items', 'journal.details.account');
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveItems(int $tenantId, array $items): Collection
    {
        return collect($items)->values()->map(function (array $item, int $index) use ($tenantId) {
            $itemType = (string) ($item['item_type'] ?? '');

            if (! in_array($itemType, ['fixed_asset', 'consumable'], true)) {
                throw new RuntimeException('Tipe item baris ke-' . ($index + 1) . ' tidak valid.');
            }

            $quantity = (int) ($item['quantity'] ?? 0);
            $unitCost = round((float) ($item['unit_cost'] ?? 0), 2);

            if ($quantity < 1) {
                throw new RuntimeException('Jumlah item baris ke-' . ($index + 1) . ' minimal 1.');
            }

            if ($unitCost <= 0) {
                throw new RuntimeException('Harga satuan baris ke-' . ($index + 1) . ' harus lebih besar dari 0.');
            }

            $amountCents = (int) round($unitCost * 100) * $quantity;

            if ($itemType === 'fixed_asset') {
                if (empty($item['category_id'])) {
                    throw new RuntimeException('Kategori aset wajib dipilih pada baris ke-' . ($index + 1) . '.');
                }

                $category = AssetCategory::where('category_id', $item['category_id'])->firstOrFail();
                // Tahap 1: seluruh item fixed_asset masuk ke akun perantara 1-2105
                $debitAccount = $this->resolveUnconvertedAssetAccount($tenantId);
            } else {
                $category = null;
                $debitAccount = $this->resolveConsumableAccount();
            }

            return [
                'item_type'     => $itemType,
                'item_name'     => (string) ($item['item_name'] ?? ''),
                'quantity'      => $quantity,
                'unit_cost'     => $unitCost,
                'amount_cents'  => $amountCents,
                'converted_qty' => 0,
                'category'      => $category,
                'debit_account' => $debitAccount,
            ];
        });
    }

    private function assertHeaderPayload(string $sourceType, array $data): void
    {
        if (! in_array($sourceType, Acquisition::SOURCES, true)) {
            throw new RuntimeException("Sumber perolehan '{$sourceType}' tidak valid.");
        }

        foreach (['shipping_cost', 'freight_cost', 'installation_cost', 'direct_cost', 'other_cost'] as $field) {
            $value = $data[$field] ?? null;

            if ($value !== null && $value !== '' && (float) $value != 0.0) {
                throw new RuntimeException(
                    'Biaya langsung (ongkir/instalasi) wajib dimasukkan ke unit_cost per item, bukan sebagai field terpisah di header.'
                );
            }
        }

        if (in_array($sourceType, [Acquisition::SOURCE_GRANT, Acquisition::SOURCE_GIFT], true)) {
            if (empty($data['valuation_basis'])) {
                throw new RuntimeException('Perolehan hibah/sumbangan wajib memiliki dasar penilaian (valuation_basis).');
            }

            if (empty($data['valuation_reference'])) {
                throw new RuntimeException('Perolehan hibah/sumbangan wajib memiliki referensi penilaian (valuation_reference).');
            }
        }

        if ($sourceType === Acquisition::SOURCE_GRANT && empty($data['reference_document_no'])) {
            throw new RuntimeException('Perolehan hibah wajib memiliki nomor dokumen referensi (reference_document_no).');
        }
    }

    /**
     * Resolve akun perantara Aset Tetap Belum Dikonversi (1-2105).
     */
    public function resolveUnconvertedAssetAccount(int $tenantId): ChartOfAccount
    {
        $code = (string) config('accounting.accounts.unconverted_asset', '1-2105');

        return ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
            [
                'tenant_id'    => $tenantId,
                'account_code' => $code,
            ],
            [
                'account_name'     => 'Aset Tetap Belum Dikonversi',
                'account_type'     => 'Aset Tidak Lancar',
                'normal_balance'   => 'debit',
                'is_system_locked' => true,
            ]
        );
    }

    /**
     * Resolve akun COA Aset Tetap berdasarkan `asset_account_code` pada kategori aset (fail-fast tanpa silent fallback).
     */
    public function resolveAssetAccount(AssetCategory $category): ChartOfAccount
    {
        $accountCode = trim((string) $category->asset_account_code);

        if ($accountCode === '') {
            throw new RuntimeException(
                "Kategori aset '{$category->category_name}' tidak memiliki kode akun COA Aset Tetap."
            );
        }

        $query = ChartOfAccount::withoutGlobalScopes()
            ->where('account_code', $accountCode);

        if ($category->tenant_id) {
            $query->where('tenant_id', $category->tenant_id);
        } elseif (auth()->hasUser() && auth()->user()->tenant_id) {
            $query->where('tenant_id', auth()->user()->tenant_id);
        }

        $account = $query->first();

        if (! $account) {
            throw new RuntimeException("Akun COA Aset Tetap ({$accountCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Resolve akun perlengkapan/bahan habis pakai (1-1400 / 1-14xx).
     */
    public function resolveConsumableAccount(): ChartOfAccount
    {
        $exactCode = (string) config('accounting.accounts.consumable', '1-1400');
        $prefix = (string) config('accounting.accounts.consumable_prefix', '1-14');

        $account = ChartOfAccount::where('account_code', $exactCode)->first()
            ?? ChartOfAccount::where('account_code', 'like', $prefix . '%')
                ->orderBy('account_code')
                ->first();

        if (! $account) {
            throw new RuntimeException("Akun perlengkapan/bahan habis pakai ({$exactCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Resolve akun COA lawan berdasarkan sumber perolehan (fail-fast tanpa wildcard fallback).
     */
    public function resolveCreditAccount(string $sourceType): ChartOfAccount
    {
        $creditAccountMap = [
            Acquisition::SOURCE_CASH   => (string) config('accounting.accounts.cash', '1-1100'),
            Acquisition::SOURCE_CREDIT => (string) config('accounting.accounts.accounts_payable', '2-1100'),
            Acquisition::SOURCE_GRANT  => (string) config('accounting.accounts.grant_income', '4-1200'),
            Acquisition::SOURCE_GIFT   => (string) config('accounting.accounts.gift_income', '4-1300'),
        ];

        $accountCode = $creditAccountMap[$sourceType] ?? null;

        if (! $accountCode) {
            throw new RuntimeException("Sumber perolehan '{$sourceType}' tidak memiliki mapping COA.");
        }

        $account = ChartOfAccount::where('account_code', $accountCode)->first();

        if (! $account) {
            throw new RuntimeException("Akun COA lawan ({$accountCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Generate kode identitas internal akuisisi unik per tenant dengan format ACQ-YYYYMM-XXXX.
     */
    public function generateAcquisitionCode(int $tenantId, string $acquisitionDate): string
    {
        $ym = Carbon::parse($acquisitionDate)->format('Ym');
        $prefix = "ACQ-{$ym}-";

        $lastCode = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('acquisition_code', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('acquisition_code')
            ->value('acquisition_code');

        $seq = $lastCode ? ((int) substr($lastCode, -4)) + 1 : 1;

        do {
            $code = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $exists = Acquisition::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('acquisition_code', $code)
                ->exists();
            $seq++;
        } while ($exists);

        return $code;
    }

    /**
     * Generate kode aset otomatis per tenant dengan format AST-{PREFIX}-{YYYY}-{XXXX}.
     */
    public function generateAssetCode(int $tenantId, AssetCategory $category, string $acquisitionDate): string
    {
        $year = Carbon::parse($acquisitionDate)->format('Y');
        $prefix = $category->category_code ?: (
            strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $category->category_name), 0, 3)) ?: 'AST'
        );

        $sequence = Asset::where('tenant_id', $tenantId)
            ->whereYear('acquisition_date', $year)
            ->lockForUpdate()
            ->count() + 1;

        do {
            $code = sprintf(
                'AST-%s-%s-%s',
                $prefix,
                $year,
                str_pad((string) $sequence, 4, '0', STR_PAD_LEFT)
            );
            $taken = Asset::withoutGlobalScopes()->where('asset_code', $code)->exists();
            $sequence++;
        } while ($taken);

        return $code;
    }

    /**
     * Generate nomor faktur/invoice otomatis per tenant dengan format INV-{YYYYMM}-{XXXX}.
     */
    public function generateInvoiceNumber(int $tenantId, string $acquisitionDate): string
    {
        $ym = Carbon::parse($acquisitionDate)->format('Ym');
        $prefix = "INV-{$ym}-";

        $sequence = Acquisition::where('tenant_id', $tenantId)
            ->where('invoice_no', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->count() + 1;

        return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate nomor referensi jurnal unik format ACQ-YYYYMM-XXXX.
     * Menggunakan kandidat $preferredCode bila belum dipakai pada journal_headers.no_ref.
     */
    private function generateJournalRef(string $preferredCode, string $acquisitionDate): string
    {
        $taken = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', $preferredCode)
            ->exists();

        if (! $taken) {
            return $preferredCode;
        }

        $ym = Carbon::parse($acquisitionDate)->format('Ym');
        $prefix = "ACQ-{$ym}-";

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $nextNumber = $lastRef ? ((int) substr($lastRef, -4)) + 1 : 1;

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = JournalHeader::withoutGlobalScopes()->where('no_ref', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
