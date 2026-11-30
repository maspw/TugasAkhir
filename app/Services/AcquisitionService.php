<?php

namespace App\Services;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AcquisitionService
{
    /**
     * Mapping metode pembayaran ke kode akun COA kredit.
     */
    private const PAYMENT_ACCOUNT_MAP = [
        'tunai'  => '1-1100', // Kas & Bank
        'kredit' => '2-1100', // Utang Usaha / Pembelian Aset
        'hibah'  => '4-9100', // Pendapatan Hibah Aset
    ];

    /**
     * Simpan perolehan aset tetap beserta Auto-Jurnal Double-Entry secara atomik.
     */
    public function recordAcquisition(array $data): Acquisition
    {
        return DB::transaction(function () use ($data) {
            $cost = round((float) $data['acquisition_cost'], 2);

            if ($cost <= 0) {
                throw new RuntimeException('Nominal perolehan aset harus lebih besar dari 0.');
            }

            $category = AssetCategory::findOrFail($data['category_id']);
            $tenantId = auth()->user()?->tenant_id ?? $category->tenant_id;

            // 1. Generate kode aset otomatis per tenant & simpan record baru ke tabel `assets`
            $assetCode = $this->generateAssetCode($tenantId, $category, $data['acquisition_date']);

            $asset = Asset::create([
                'category_id'      => $category->category_id,
                'asset_code'       => $assetCode,
                'asset_name'       => trim($data['asset_name']),
                'acquisition_date' => $data['acquisition_date'],
                'acquisition_cost' => $cost,
                'book_value'       => $cost,
                'status'           => 'active',
            ]);

            // 2. Generate nomor referensi jurnal unik (JRN-ACQ-YYYYMM-XXXX) & simpan header
            $noRef = $this->generateJournalRef($data['acquisition_date']);

            $journalHeader = JournalHeader::create([
                'no_ref'           => $noRef,
                'transaction_date' => $data['acquisition_date'],
                'description'      => sprintf(
                    'Perolehan aset tetap %s (%s) dari %s',
                    $asset->asset_name,
                    $asset->asset_code,
                    trim($data['vendor_name'])
                ),
            ]);

            // 3. Tentukan akun Debit (Aset Tetap) & akun Kredit (Lawan)
            $debitAccount = $this->resolveAssetAccount($category);
            $creditAccount = $this->resolveCreditAccount($data['payment_method']);

            $entries = [
                [
                    'journal_id' => $journalHeader->journal_id,
                    'account_id' => $debitAccount->account_id,
                    'debit'      => $cost,
                    'kredit'     => 0.00,
                ],
                [
                    'journal_id' => $journalHeader->journal_id,
                    'account_id' => $creditAccount->account_id,
                    'debit'      => 0.00,
                    'kredit'     => $cost,
                ],
            ];

            // 4. Validasi internal Double-Entry sebelum commit (Zero Unbalanced Journal)
            $totalDebit = round(array_sum(array_column($entries, 'debit')), 2);
            $totalKredit = round(array_sum(array_column($entries, 'kredit')), 2);

            if ($totalDebit <= 0 || $totalDebit !== $totalKredit) {
                throw new RuntimeException(
                    "Jurnal tidak seimbang (Debit: {$totalDebit}, Kredit: {$totalKredit}). Transaksi dibatalkan."
                );
            }

            foreach ($entries as $entry) {
                JournalDetail::create($entry);
            }

            // 5. Generate nomor faktur otomatis per tenant & simpan record ke `acquisitions`
            $invoiceNumber = $this->generateInvoiceNumber($tenantId, $data['acquisition_date']);

            return Acquisition::create([
                'asset_id'       => $asset->asset_id,
                'journal_id'     => $journalHeader->journal_id,
                'vendor_name'    => trim($data['vendor_name']),
                'invoice_number' => $invoiceNumber,
                'payment_method' => $data['payment_method'],
            ]);
        });
    }

    /**
     * Resolve akun COA Aset Tetap berdasarkan kategori aset.
     */
    public function resolveAssetAccount(AssetCategory $category): ChartOfAccount
    {
        $name = strtolower($category->category_name);

        $accountCode = match (true) {
            str_contains($name, 'kendaraan') => '1-2100',
            str_contains($name, 'it') || str_contains($name, 'komputer') || str_contains($name, 'peralatan') => '1-2200',
            str_contains($name, 'mesin') => '1-2300',
            default => '1-2100',
        };

        $account = ChartOfAccount::where('account_code', $accountCode)->first()
            ?? ChartOfAccount::where('account_code', 'like', '1-2%')->orderBy('account_code')->first();

        if (! $account) {
            throw new RuntimeException("Akun COA Aset Tetap ({$accountCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Resolve akun COA lawan berdasarkan metode pembayaran.
     */
    public function resolveCreditAccount(string $paymentMethod): ChartOfAccount
    {
        $accountCode = self::PAYMENT_ACCOUNT_MAP[$paymentMethod] ?? null;

        if (! $accountCode) {
            throw new RuntimeException("Metode pembayaran '{$paymentMethod}' tidak memiliki mapping COA.");
        }

        $account = ChartOfAccount::where('account_code', $accountCode)->first();

        if (! $account) {
            throw new RuntimeException("Akun COA lawan ({$accountCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Generate kode aset otomatis per tenant dengan format AST-{PREFIX}-{YYYY}-{XXXX}.
     */
    public function generateAssetCode(int $tenantId, AssetCategory $category, string $acquisitionDate): string
    {
        $year = Carbon::parse($acquisitionDate)->format('Y');
        $name = strtolower($category->category_name);

        $prefix = match (true) {
            str_contains($name, 'kendaraan') => 'KND',
            str_contains($name, 'it') || str_contains($name, 'komputer') => 'IT',
            str_contains($name, 'mesin') => 'MSN',
            default => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $category->category_name), 0, 3)) ?: 'AST',
        };

        $sequence = Asset::where('tenant_id', $tenantId)
            ->whereYear('acquisition_date', $year)
            ->lockForUpdate()
            ->count() + 1;

        return sprintf(
            'AST-%s-%s-%s',
            $prefix,
            $year,
            str_pad((string) $sequence, 4, '0', STR_PAD_LEFT)
        );
    }

    /**
     * Generate nomor faktur/invoice otomatis per tenant dengan format INV-{YYYYMM}-{XXXX}.
     */
    public function generateInvoiceNumber(int $tenantId, string $acquisitionDate): string
    {
        $ym = Carbon::parse($acquisitionDate)->format('Ym');
        $prefix = "INV-{$ym}-";

        $sequence = Acquisition::where('tenant_id', $tenantId)
            ->where('invoice_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->count() + 1;

        return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate nomor referensi jurnal unik format JRN-ACQ-YYYYMM-XXXX.
     */
    private function generateJournalRef(string $acquisitionDate): string
    {
        $ym = Carbon::parse($acquisitionDate)->format('Ym');
        $prefix = "JRN-ACQ-{$ym}-";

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
