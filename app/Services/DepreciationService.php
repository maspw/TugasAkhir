<?php

namespace App\Services;

use App\Models\AcquisitionItem;
use App\Models\Asset;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DepreciationService
{
    private const EXPENSE_ACCOUNT_CODE = '5-1100';     // Beban Penyusutan Aset Tetap (Debit)

    private const ACCUMULATED_ACCOUNT_CODE = '1-2190'; // Akumulasi Penyusutan Aset Tetap (Kredit)

    /**
     * Batas periode penyusutan paling awal yang boleh diproses (kontrol tutup buku).
     * - Ada riwayat: 1 bulan setelah periode terakhir yang terposting.
     * - Belum ada riwayat: bulan perolehan aset paling awal, atau bulan berjalan jika belum ada aset.
     */
    public function minimumPeriod(int $tenantId): string
    {
        $lastPeriod = Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->max('period');

        if ($lastPeriod) {
            return Carbon::createFromFormat('Y-m', $lastPeriod)
                ->addMonthNoOverflow()
                ->format('Y-m');
        }

        $firstAcquisition = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->min('acquisition_date');

        return $firstAcquisition
            ? Carbon::parse($firstAcquisition)->format('Y-m')
            : now()->format('Y-m');
    }

    /**
     * Preview kalkulasi penyusutan Multi-Metode (Straight-Line Prospektif & Saldo Menurun Ganda)
     * untuk seluruh aset aktif depreciable milik tenant yang belum disusutkan pada periode tertentu.
     */
    public function previewBatch(int $tenantId, string $period): array
    {
        $assets = Asset::withoutGlobalScopes()
            ->with(['category', 'depreciations' => function ($q) {
                $q->withoutGlobalScopes()->orderBy('depreciation_id');
            }])
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereHas('category', function ($q) {
                $q->withoutGlobalScopes()->where('is_depreciable', true);
            })
            ->whereColumn('book_value', '>', 'residual_value')
            ->whereDoesntHave('depreciations', function ($query) use ($period) {
                $query->withoutGlobalScopes()->where('period', $period);
            })
            ->orderBy('asset_code')
            ->get();

        $alreadyPostedCount = Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('period', $period)
            ->count();

        $items = $this->calculateItems($assets);
        $totalDepreciation = round($items->sum('depreciation_amount'), 2);

        return [
            'period' => $period,
            'items' => $items,
            'total_depreciation' => $totalDepreciation,
            'eligible_count' => $items->count(),
            'already_posted_count' => $alreadyPostedCount,
        ];
    }

    /**
     * Eksekusi & posting jurnal penyusutan batch untuk satu periode secara atomik.
     */
    public function postBatch(int $tenantId, string $period): JournalHeader
    {
        if ($period < $this->minimumPeriod($tenantId)) {
            throw ValidationException::withMessages([
                'period' => 'Periode penyusutan tidak boleh mundur dari periode tutup buku terakhir atau sebelum tanggal perolehan aset.',
            ]);
        }

        $this->ensureNoUnconvertedFixedAssets($tenantId, $period);

        return Cache::lock("depreciation:{$tenantId}:{$period}", 15)->block(5, function () use ($tenantId, $period) {
            return DB::transaction(function () use ($tenantId, $period) {
                $assets = Asset::withoutGlobalScopes()
                    ->with(['category', 'depreciations' => function ($q) {
                        $q->withoutGlobalScopes()->orderBy('depreciation_id');
                    }])
                    ->where('tenant_id', $tenantId)
                    ->where('status', 'active')
                    ->whereHas('category', function ($q) {
                        $q->withoutGlobalScopes()->where('is_depreciable', true);
                    })
                    ->whereColumn('book_value', '>', 'residual_value')
                    ->whereDoesntHave('depreciations', function ($query) use ($period) {
                        $query->withoutGlobalScopes()->where('period', $period);
                    })
                    ->orderBy('asset_code')
                    ->lockForUpdate()
                    ->get();

                if ($assets->isEmpty()) {
                    throw new RuntimeException("Tidak ada aset aktif yang perlu disusutkan untuk periode {$period}.");
                }

                $items = $this->calculateItems($assets);
                $totalDepreciation = round($items->sum('depreciation_amount'), 2);

                if ($totalDepreciation <= 0) {
                    throw new RuntimeException('Total beban penyusutan harus lebih besar dari Rp 0.');
                }

                $expenseAccount = ChartOfAccount::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('account_code', self::EXPENSE_ACCOUNT_CODE)
                    ->first();

                $accumulatedAccount = ChartOfAccount::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('account_code', self::ACCUMULATED_ACCOUNT_CODE)
                    ->first();

                if (! $expenseAccount || ! $accumulatedAccount) {
                    throw new RuntimeException('Akun COA Penyusutan (5-1100 / 1-2190) belum tersedia untuk tenant ini.');
                }

                // 1. Generate 1 nomor referensi jurnal batch (JRN-DEP-YYYYMM-XXXX)
                $noRef = $this->generateJournalRef($period);
                $transactionDate = Carbon::createFromFormat('Y-m', $period)->endOfMonth()->toDateString();

                $journalHeader = JournalHeader::withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId,
                    'no_ref' => $noRef,
                    'transaction_date' => $transactionDate,
                    'description' => sprintf(
                        'Penyusutan aset tetap periode %s (%d aset)',
                        $period,
                        $items->count()
                    ),
                ]);

                // 2. Insert journal_details seimbang (5-1100 Debit, 1-2190 Kredit)
                $entries = [
                    [
                        'journal_id' => $journalHeader->journal_id,
                        'account_id' => $expenseAccount->account_id,
                        'debit' => $totalDepreciation,
                        'kredit' => 0.00,
                    ],
                    [
                        'journal_id' => $journalHeader->journal_id,
                        'account_id' => $accumulatedAccount->account_id,
                        'debit' => 0.00,
                        'kredit' => $totalDepreciation,
                    ],
                ];

                $totalDebit = round(array_sum(array_column($entries, 'debit')), 2);
                $totalKredit = round(array_sum(array_column($entries, 'kredit')), 2);

                if ($totalDebit <= 0 || $totalDebit !== $totalKredit) {
                    throw new RuntimeException('Jurnal penyusutan tidak seimbang. Transaksi dibatalkan.');
                }

                foreach ($entries as $entry) {
                    JournalDetail::create($entry);
                }

                // 3. Simpan riwayat penyusutan & perbarui book_value / status aset
                foreach ($items as $item) {
                    /** @var Asset $asset */
                    $asset = $item['asset'];

                    Depreciation::withoutGlobalScopes()->create([
                        'tenant_id' => $tenantId,
                        'asset_id' => $asset->asset_id,
                        'journal_id' => $journalHeader->journal_id,
                        'period' => $period,
                        'depreciation_amount' => $item['depreciation_amount'],
                        'accumulated_depreciation' => $item['accumulated_depreciation'],
                    ]);

                    $asset->update([
                        'book_value' => $item['new_book_value'],
                        'accumulated_depreciation' => $item['accumulated_depreciation'],
                        'status' => $item['will_fully_depreciate'] ? 'fully_depreciated' : 'active',
                    ]);
                }

                return $journalHeader;
            });
        });
    }

    /**
     * Pre-Close Unconverted Fixed Assets Gate:
     * Blokir tutup buku jika masih ada item fixed_asset pada faktur s.d. akhir periode yang belum dikonversi penuh.
     *
     * @throws DomainException
     */
    private function ensureNoUnconvertedFixedAssets(int $tenantId, string $period): void
    {
        $periodEnd = Carbon::createFromFormat('Y-m', $period)->endOfMonth()->toDateString();

        $unconverted = AcquisitionItem::query()
            ->join('acquisitions', 'acquisition_items.acquisition_id', '=', 'acquisitions.acquisition_id')
            ->where('acquisitions.tenant_id', $tenantId)
            ->where('acquisition_items.item_type', 'fixed_asset')
            ->whereDate('acquisitions.acquisition_date', '<=', $periodEnd)
            ->whereColumn('acquisition_items.converted_qty', '<', 'acquisition_items.quantity')
            ->get([
                'acquisitions.invoice_no',
                'acquisition_items.item_name',
                'acquisition_items.quantity',
                'acquisition_items.converted_qty',
            ]);

        if ($unconverted->isNotEmpty()) {
            $details = $unconverted->map(fn ($row) => sprintf(
                '%s (%s: %d/%d unit)',
                $row->invoice_no ?: 'Tanpa Faktur',
                $row->item_name,
                $row->converted_qty,
                $row->quantity
            ))->implode('; ');

            throw new DomainException(
                "Tutup buku periode {$period} diblokir: masih ada aset tetap yang belum dikonversi penuh ke register aset: {$details}."
            );
        }
    }

    /**
     * Hitung rincian penyusutan Multi-Metode (Garis Lurus Prospektif & Saldo Menurun Ganda)
     * dengan Floor Guard Nilai Residu.
     */
    private function calculateItems(Collection $assets): Collection
    {
        return $assets->map(function (Asset $asset) {
            // Umur ekonomi per unit (hasil penetapan konversi) mengalahkan default kategori.
            $lifeMonths = $asset->useful_life_months
                ? max(1, (int) $asset->useful_life_months)
                : max(1, (int) ($asset->category?->useful_life_years ?? 1) * 12);

            $usefulLifeYears = $lifeMonths / 12;
            $acquisitionCost = (float) $asset->acquisition_cost;
            $bookValue = (float) $asset->book_value;
            $residualValue = (float) $asset->residual_value;

            $method = $asset->depreciation_method ?? $asset->category?->depreciation_method ?? 'straight_line';
            $elapsedMonths = $asset->depreciations->count();
            $remainingMonths = max(1, $lifeMonths - $elapsedMonths);

            $decliningRatePercent = null;

            if (in_array($method, ['declining_balance', 'double_declining'], true)) {
                $rate = 2 / $usefulLifeYears;
                $decliningRatePercent = round($rate * 100, 2);

                // Basis pengali wajib menggunakan Nilai Buku (book_value) saat ini
                $monthly = ($bookValue * $rate) / 12;
            } else {
                // Garis Lurus Prospektif
                $monthly = ($bookValue - $residualValue) / $remainingMonths;
            }

            // Batas Bawah Nilai Residu (Floor Guard)
            $maxDepreciable = max(0, $bookValue - $residualValue);
            $depreciationAmount = round(min($monthly, $maxDepreciable), 2);
            $newBookValue = round($bookValue - $depreciationAmount, 2);
            $willFullyDepreciate = $newBookValue <= $residualValue;

            $accumulatedImpairment = (float) ($asset->accumulated_impairment ?? 0);
            $previousAccumulatedDep = max(
                (float) ($asset->accumulated_depreciation ?? 0),
                max(0.0, $acquisitionCost - $bookValue - $accumulatedImpairment)
            );
            $accumulatedDepreciation = round($previousAccumulatedDep + $depreciationAmount, 2);

            return [
                'asset' => $asset,
                'depreciation_method' => $method,
                'declining_rate_percent' => $decliningRatePercent,
                'acquisition_cost' => $acquisitionCost,
                'previous_book_value' => $bookValue,
                'residual_value' => $residualValue,
                'depreciation_amount' => $depreciationAmount,
                'new_book_value' => $newBookValue,
                'accumulated_depreciation' => $accumulatedDepreciation,
                'will_fully_depreciate' => $willFullyDepreciate,
            ];
        });
    }

    /**
     * Generate nomor referensi jurnal unik format JRN-DEP-YYYYMM-XXXX.
     */
    private function generateJournalRef(string $period): string
    {
        $ym = str_replace('-', '', $period);
        $prefix = "JRN-DEP-{$ym}-";

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $nextNumber = $lastRef
            ? ((int) substr($lastRef, -4)) + 1
            : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
