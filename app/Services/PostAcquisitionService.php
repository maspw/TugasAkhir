<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use App\Models\PostAcquisitionCost;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostAcquisitionService
{
    private const OPEX_EXPENSE_ACCOUNT = '5-1200'; // Beban Pemeliharaan dan Perbaikan Aset
    private const CASH_ACCOUNT = '1-1100';         // Kas / Bank
    private const DEFAULT_ASSET_ACCOUNT = '1-2100';

    /**
     * Catat pengeluaran pasca-perolehan (OpEx / CapEx) beserta auto-jurnal atomik.
     *
     * PSAK 16:
     * - OpEx (revenue expenditure) dibebankan periode berjalan, nilai aset tetap.
     * - CapEx (capital expenditure) dikapitalisasi menambah acquisition_cost & book_value,
     *   sehingga penyusutan periode berikutnya bersifat prospektif.
     */
    public function record(array $data, int $userId): PostAcquisitionCost
    {
        return DB::transaction(function () use ($data, $userId) {
            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw new RuntimeException('Nominal pengeluaran harus lebih besar dari Rp 0.');
            }

            /** @var Asset $asset */
            $asset = Asset::lockForUpdate()->findOrFail($data['asset_id']);

            if ($asset->status !== 'active') {
                throw new RuntimeException(
                    "Aset {$asset->asset_code} berstatus {$asset->status}; transaksi hanya untuk aset aktif."
                );
            }

            $transactionDate = Carbon::parse($data['transaction_date']);

            app(PeriodLockService::class)->ensurePeriodOpen($asset->tenant_id, $transactionDate);

            if ($transactionDate->lt($asset->acquisition_date)) {
                throw new RuntimeException('Tanggal transaksi tidak boleh sebelum tanggal perolehan aset.');
            }

            $isCapex = $data['cost_type'] === 'capex';

            if ($isCapex) {
                // Kapitalisasi: tambah nilai tercatat aset (basis penyusutan prospektif)
                $asset->update([
                    'acquisition_cost' => round((float) $asset->acquisition_cost + $amount, 2),
                    'book_value'       => round((float) $asset->book_value + $amount, 2),
                ]);

                $debitAccount = $this->resolveAssetAccount($asset);
                $prefix = 'CAP';
                $description = sprintf(
                    'Kapitalisasi biaya pasca-perolehan %s (%s)',
                    $asset->asset_name,
                    $asset->asset_code
                );
            } else {
                $debitAccount = $this->account(self::OPEX_EXPENSE_ACCOUNT);
                $prefix = 'MNT';
                $description = sprintf(
                    'Pemeliharaan aset %s (%s)',
                    $asset->asset_name,
                    $asset->asset_code
                );
            }

            $creditAccount = $this->account(self::CASH_ACCOUNT);

            $journalHeader = JournalHeader::create([
                'tenant_id'        => $asset->tenant_id,
                'no_ref'           => $this->generateJournalRef($prefix, $transactionDate),
                'transaction_date' => $transactionDate->toDateString(),
                'description'      => $description,
                'source_type'      => 'post_acquisition',
                'source_code'      => $asset->asset_code,
            ]);

            $entries = [
                [
                    'journal_id' => $journalHeader->journal_id,
                    'account_id' => $debitAccount->account_id,
                    'debit'      => $amount,
                    'kredit'     => 0.00,
                ],
                [
                    'journal_id' => $journalHeader->journal_id,
                    'account_id' => $creditAccount->account_id,
                    'debit'      => 0.00,
                    'kredit'     => $amount,
                ],
            ];

            $totalDebit = round(array_sum(array_column($entries, 'debit')), 2);
            $totalKredit = round(array_sum(array_column($entries, 'kredit')), 2);

            if ($totalDebit <= 0 || $totalDebit !== $totalKredit) {
                throw new RuntimeException('Jurnal tidak seimbang. Transaksi dibatalkan.');
            }

            foreach ($entries as $entry) {
                JournalDetail::create($entry);
            }

            return PostAcquisitionCost::create([
                'tenant_id'          => $asset->tenant_id,
                'asset_id'           => $asset->asset_id,
                'journal_id'         => $journalHeader->journal_id,
                'transaction_date'   => $transactionDate->toDateString(),
                'created_by_user_id' => $userId,
                'cost_type'          => $isCapex ? 'capex' : 'opex',
                'description'        => trim($data['description']),
                'amount'             => $amount,
            ]);
        });
    }

    /**
     * Akun aset tetap: asset->category->assetAccountCode / fallback 1-2100.
     */
    private function resolveAssetAccount(Asset $asset): ChartOfAccount
    {
        $category = $asset->category;
        $accountCode = $category?->asset_account_code ?: self::DEFAULT_ASSET_ACCOUNT;

        $account = ChartOfAccount::where('account_code', $accountCode)->first()
            ?? ChartOfAccount::where('account_code', 'like', '1-21%')->orderBy('account_code')->first();

        if (! $account) {
            throw new RuntimeException("Akun COA Aset Tetap ({$accountCode}) tidak ditemukan untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Resolve akun COA wajib berdasarkan kode.
     */
    private function account(string $code): ChartOfAccount
    {
        $account = ChartOfAccount::where('account_code', $code)->first();

        if (! $account) {
            throw new RuntimeException("Akun COA {$code} belum tersedia untuk tenant ini.");
        }

        return $account;
    }

    /**
     * Nomor referensi unik: MNT-YYYYMM-XXXX (OpEx) / CAP-YYYYMM-XXXX (CapEx).
     */
    private function generateJournalRef(string $prefix, Carbon $date): string
    {
        $refPrefix = sprintf('%s-%s-', $prefix, $date->format('Ym'));

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$refPrefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $nextNumber = $lastRef
            ? ((int) substr($lastRef, -4)) + 1
            : 1;

        return $refPrefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
