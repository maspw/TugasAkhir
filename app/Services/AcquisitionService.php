<?php

namespace App\Services;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AcquisitionService
{
    /**
     * Mapping sumber perolehan ke akun COA kredit.
     */
    private const CREDIT_ACCOUNT_MAP = [
        Acquisition::SOURCE_CASH   => '1-1100', // Kas / Bank
        Acquisition::SOURCE_CREDIT => '2-1100', // Utang Usaha
        Acquisition::SOURCE_GRANT  => '4-1200', // Pendapatan Hibah
        Acquisition::SOURCE_GIFT   => '4-1300', // Pendapatan Sumbangan
    ];

    private const PAYMENT_STATUS_MAP = [
        Acquisition::SOURCE_CASH   => Acquisition::PAYMENT_PAID,
        Acquisition::SOURCE_CREDIT => Acquisition::PAYMENT_UNPAID,
        Acquisition::SOURCE_GRANT  => Acquisition::PAYMENT_NOT_APPLICABLE,
        Acquisition::SOURCE_GIFT   => Acquisition::PAYMENT_NOT_APPLICABLE,
    ];

    private const CONSUMABLE_ACCOUNT_PREFIX = '1-14';

    /**
     * Simpan satu dokumen perolehan (header + detail) beserta satu jurnal ACQ.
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

            $resolvedItems = $this->resolveItems($data['items'] ?? []);

            if ($resolvedItems->isEmpty()) {
                throw new RuntimeException('Dokumen perolehan harus memiliki minimal satu item.');
            }

            $totalCents = (int) $resolvedItems->sum('amount_cents');
            $total = round($totalCents / 100, 2);

            $invoiceNo = trim((string) ($data['invoice_no'] ?? ''))
                ?: $this->generateInvoiceNumber($tenantId, $data['acquisition_date']);

            // 1. Jurnal header ACQ-YYYYMM-XXXX
            $journal = JournalHeader::create([
                'tenant_id'        => $tenantId,
                'no_ref'           => $this->generateJournalRef($data['acquisition_date']),
                'transaction_date' => $data['acquisition_date'],
                'description'      => sprintf(
                    'Perolehan %d item dari %s (Faktur %s)',
                    $resolvedItems->count(),
                    trim((string) ($data['vendor_name'] ?? '-')),
                    $invoiceNo
                ),
            ]);

            // 2. Debit dikelompokkan per akun: 1-21xx (aset tetap) / 1-14xx (consumable).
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
                JournalDetail::create([
                    'journal_id' => $journal->journal_id,
                    'account_id' => $accountId,
                    'debit'      => round($cents / 100, 2),
                    'kredit'     => 0.00,
                ]);
            }

            JournalDetail::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $creditAccount->account_id,
                'debit'      => 0.00,
                'kredit'     => round($creditCents / 100, 2),
            ]);

            // 3. Header dokumen.
            $acquisition = Acquisition::create([
                'tenant_id'             => $tenantId,
                'journal_id'            => $journal->journal_id,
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

            // 4. Detail item + aset tetap untuk fixed_asset.
            foreach ($resolvedItems as $row) {
                $item = $acquisition->items()->create([
                    'item_type'     => $row['item_type'],
                    'item_name'     => trim((string) $row['item_name']),
                    'category_id'   => $row['category']?->category_id,
                    'quantity'      => $row['quantity'],
                    'unit_cost'     => $row['unit_cost'],
                    'converted_qty' => $row['converted_qty'],
                ]);

                if ($row['item_type'] === 'fixed_asset') {
                    $this->createAsset($tenantId, $acquisition, $item, $row);
                }
            }

            return $acquisition->load('items', 'journal.details.account');
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveItems(array $items): Collection
    {
        return collect($items)->values()->map(function (array $item, int $index) {
            $itemType = (string) ($item['item_type'] ?? '');

            if (! in_array($itemType, ['fixed_asset', 'consumable'], true)) {
                throw new RuntimeException("Tipe item baris ke-" . ($index + 1) . ' tidak valid.');
            }

            $quantity = (int) ($item['quantity'] ?? 0);
            $unitCost = round((float) ($item['unit_cost'] ?? 0), 2);

            if ($quantity < 1) {
                throw new RuntimeException("Jumlah item baris ke-" . ($index + 1) . ' minimal 1.');
            }

            if ($unitCost <= 0) {
                throw new RuntimeException("Harga satuan baris ke-" . ($index + 1) . ' harus lebih besar dari 0.');
            }

            $amountCents = (int) round($unitCost * 100) * $quantity;

            if ($itemType === 'fixed_asset') {
                if (empty($item['category_id'])) {
                    throw new RuntimeException("Kategori aset wajib dipilih pada baris ke-" . ($index + 1) . '.');
                }

                $category = AssetCategory::where('category_id', $item['category_id'])->firstOrFail();
                $debitAccount = $this->resolveAssetAccount($category);
            } else {
                $category = null;
                $debitAccount = $this->resolveConsumableAccount();
            }

            $convertedQty = (int) ($item['converted_qty'] ?? 0);

            return [
                'item_type'     => $itemType,
                'item_name'     => (string) ($item['item_name'] ?? ''),
                'quantity'      => $quantity,
                'unit_cost'     => $unitCost,
                'amount_cents'  => $amountCents,
                'converted_qty' => $convertedQty > 0 ? $convertedQty : $quantity,
                'category'      => $category,
                'debit_account' => $debitAccount,
                'source'        => $item,
            ];
        });
    }

    /**
     * Aturan header: status bayar diturunkan dari sumber, valuation untuk grant/gift,
     * dan biaya langsung terpisah ditolak (harus masuk unit_cost per item).
     */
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
     * Resolve akun COA Aset Tetap berdasarkan `asset_account_code` pada kategori aset.
     */
    public function resolveAssetAccount(AssetCategory $category): ChartOfAccount
    {
        $accountCode = $category->asset_account_code ?: '1-2100';

        $account = ChartOfAccount::where('account_code', $accountCode)->first()
            ?? ChartOfAccount::where('account_code', 'like', '1-21%')->orderBy('account_code')->first();

        if (! $account) {
            throw new RuntimeException("Akun COA Aset Tetap ({$accountCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Resolve akun perlengkapan/bahan habis pakai (1-14xx).
     */
    public function resolveConsumableAccount(): ChartOfAccount
    {
        $account = ChartOfAccount::where('account_code', 'like', self::CONSUMABLE_ACCOUNT_PREFIX . '%')
            ->orderBy('account_code')
            ->first();

        if (! $account) {
            throw new RuntimeException('Akun perlengkapan/bahan habis pakai (1-14xx) tidak ditemukan untuk tenant ini.');
        }

        return $account;
    }

    /**
     * Resolve akun COA lawan berdasarkan sumber perolehan.
     */
    public function resolveCreditAccount(string $sourceType): ChartOfAccount
    {
        $accountCode = self::CREDIT_ACCOUNT_MAP[$sourceType] ?? null;

        if (! $accountCode) {
            throw new RuntimeException("Sumber perolehan '{$sourceType}' tidak memiliki mapping COA.");
        }

        $account = ChartOfAccount::where('account_code', $accountCode)->first();

        if (! $account && in_array($sourceType, [Acquisition::SOURCE_GRANT, Acquisition::SOURCE_GIFT], true)) {
            $account = ChartOfAccount::where('account_code', 'like', '4-%')->orderBy('account_code')->first();
        }

        if (! $account) {
            throw new RuntimeException("Akun COA lawan ({$accountCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    private function createAsset(int $tenantId, Acquisition $acquisition, $item, array $row): Asset
    {
        /** @var AssetCategory $category */
        $category = $row['category'];
        $cost = round($row['amount_cents'] / 100, 2);
        $isDepreciable = (bool) $category->is_depreciable;

        $residualValue = $isDepreciable
            ? min($cost, round((float) ($row['source']['residual_value'] ?? 0), 2))
            : $cost;

        $depreciationMethod = $isDepreciable
            ? ($row['source']['depreciation_method'] ?? $category->depreciation_method)
            : null;

        return Asset::create([
            'tenant_id'           => $tenantId,
            'category_id'         => $category->category_id,
            'acquisition_item_id' => $item->acquisition_item_id,
            'asset_code'          => $this->generateAssetCode(
                $tenantId,
                $category,
                $acquisition->acquisition_date->toDateString()
            ),
            'asset_name'          => trim((string) $row['item_name']),
            'acquisition_date'    => $acquisition->acquisition_date->toDateString(),
            'acquisition_cost'    => $cost,
            'book_value'          => $cost,
            'residual_value'      => $residualValue,
            'depreciation_method' => $depreciationMethod,
            'status'              => 'active',
        ]);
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

        // asset_code unik lintas tenant, jadi pastikan kandidat belum dipakai tenant lain.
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
     */
    private function generateJournalRef(string $acquisitionDate): string
    {
        $ym = Carbon::parse($acquisitionDate)->format('Ym');
        $prefix = "ACQ-{$ym}-";

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $nextNumber = $lastRef
            ? ((int) substr($lastRef, -4)) + 1
            : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
