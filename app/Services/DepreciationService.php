<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\JournalEntry;
use App\Models\JournalHeader;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DepreciationService
{
    public function __construct(
        private readonly DocumentNumberService $documentNumberService
    ) {}

    /**
     * Batas periode penyusutan paling awal yang dapat diproses:
     * - Bila sudah ada riwayat posting penyusutan: 1 bulan setelah periode penyusutan terakhir yang sudah diposting / terkunci.
     * - Bila belum ada riwayat: bulan conversion_date paling awal pada tabel assets, atau bulan berjalan jika belum ada aset.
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

        $firstConversion = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->min('conversion_date');

        return $firstConversion
            ? Carbon::parse($firstConversion)->format('Y-m')
            : now()->format('Y-m');
    }

    /**
     * Hitung batas tanggal conversion_date maksimum agar aset berhak mulai disusutkan pada periode YYYY-MM:
     * - Bulan conversion_date < YYYY-MM, ATAU
     * - Bulan conversion_date == YYYY-MM dan hari conversion_date <= depreciation_cutoff_day.
     */
    public function cutoffDateForPeriod(int $tenantId, string $period): string
    {
        $cutoffDay = (int) (Tenant::whereKey($tenantId)->value('depreciation_cutoff_day') ?? 15);
        $cutoffDay = max(1, min(31, $cutoffDay));

        $periodStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $effectiveDay = min($cutoffDay, $periodStart->daysInMonth);

        return $periodStart->copy()->day($effectiveDay)->toDateString();
    }

    /**
     * Preview kalkulasi penyusutan Multi-Metode murni dari tabel assets (unit yang sudah dikonversi)
     * dan memenuhi syarat conversion_date <= batas cut-off periode tersebut.
     */
    public function previewBatch(int $tenantId, string $period): array
    {
        $cutoffDate = $this->cutoffDateForPeriod($tenantId, $period);

        $assets = Asset::withoutGlobalScopes()
            ->with(['category', 'depreciations' => function ($q) {
                $q->withoutGlobalScopes()->orderBy('depreciation_id');
            }])
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereDate('conversion_date', '<=', $cutoffDate)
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
            'period'               => $period,
            'cutoff_date'          => $cutoffDate,
            'items'                => $items,
            'total_depreciation'   => $totalDepreciation,
            'eligible_count'       => $items->count(),
            'already_posted_count' => $alreadyPostedCount,
        ];
    }

    /**
     * Estimasi beban penyusutan bulan berikutnya untuk 1 aset (Single Source of Truth dengan Kartu Aset Tetap).
     */
    public function calculateSingleAssetMonthlyEstimate(Asset $asset): float
    {
        $asset->loadMissing('category');

        $isDepreciable = (bool) ($asset->category?->is_depreciable ?? false);
        $bookValue = (float) $asset->book_value;
        $residualValue = (float) $asset->residual_value;
        $lifeMonths = $this->resolveUsefulLifeMonths($asset);

        if ($asset->status !== 'active' || ! $isDepreciable || $lifeMonths <= 0 || $bookValue <= $residualValue) {
            return 0.0;
        }

        $item = $this->calculateAssetItem($asset);

        return (float) $item['depreciation_amount'];
    }

    /**
     * Eksekusi & posting jurnal penyusutan batch untuk satu periode secara atomik.
     * Murni membaca tabel assets tanpa memblokir item akuisisi yang masih di gudang (belum dikonversi).
     */
    public function postBatch(int $tenantId, string $period): JournalHeader
    {
        $minPeriod = $this->minimumPeriod($tenantId);
        app(PeriodLockService::class)->ensureDepreciationPeriodAvailable($tenantId, $period, $minPeriod);

        return Cache::lock("depreciation:{$tenantId}:{$period}", 15)->block(5, function () use ($tenantId, $period) {
            return DB::transaction(function () use ($tenantId, $period) {
                $minPeriodInside = $this->minimumPeriod($tenantId);
                app(PeriodLockService::class)->ensureDepreciationPeriodAvailable($tenantId, $period, $minPeriodInside);

                $cutoffDate = $this->cutoffDateForPeriod($tenantId, $period);

                $assets = Asset::withoutGlobalScopes()
                    ->with(['category', 'depreciations' => function ($q) {
                        $q->withoutGlobalScopes()->orderBy('depreciation_id');
                    }])
                    ->where('tenant_id', $tenantId)
                    ->where('status', 'active')
                    ->whereDate('conversion_date', '<=', $cutoffDate)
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
                    throw new RuntimeException("Tidak ada aset aktif yang memenuhi syarat konversi untuk disusutkan pada periode {$period}.");
                }

                $items = $this->calculateItems($assets);
                $totalDepreciation = round($items->sum('depreciation_amount'), 2);

                if ($totalDepreciation <= 0) {
                    throw new RuntimeException('Total beban penyusutan harus lebih besar dari Rp 0.');
                }

                $expenseCode = (string) config('accounting.accounts.depreciation_expense', '5-1100');
                $accumulatedCode = (string) config('accounting.accounts.accumulated_depreciation', '1-2190');

                $expenseAccount = ChartOfAccount::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('account_code', $expenseCode)
                    ->first();

                $accumulatedAccount = ChartOfAccount::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('account_code', $accumulatedCode)
                    ->first();

                if (! $expenseAccount || ! $accumulatedAccount) {
                    throw new RuntimeException("Akun COA Penyusutan ({$expenseCode} / {$accumulatedCode}) belum tersedia untuk tenant ini.");
                }

                $tenant = Tenant::find($tenantId);
                $periodStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
                $runDay = max(1, min((int) ($tenant?->depreciation_run_day ?? 28), $periodStart->daysInMonth));
                $transactionDate = $periodStart->copy()->day($runDay)->toDateString();

                // 1. Generate 1 nomor referensi jurnal batch (JRN-DEP-YYYYMM-XXXX) concurrency-safe
                $noRef = $this->documentNumberService->nextJournalRef('JRN-DEP', $periodStart);

                $journalHeader = JournalHeader::withoutGlobalScopes()->create([
                    'tenant_id'           => $tenantId,
                    'no_ref'              => $noRef,
                    'transaction_date'    => $transactionDate,
                    'description'         => sprintf(
                        'Penyusutan aset tetap periode %s (%d aset)',
                        $period,
                        $items->count()
                    ),
                    'source_type'         => 'depreciation',
                    'source_code'         => $period,
                    'depreciation_period' => $period,
                ]);

                // 2. Insert journal_entries seimbang (5-1100 Debit, 1-2190 Kredit)
                $entries = [
                    [
                        'journal_id' => $journalHeader->journal_id,
                        'account_id' => $expenseAccount->account_id,
                        'debit'      => $totalDepreciation,
                        'kredit'     => 0.00,
                    ],
                    [
                        'journal_id' => $journalHeader->journal_id,
                        'account_id' => $accumulatedAccount->account_id,
                        'debit'      => 0.00,
                        'kredit'     => $totalDepreciation,
                    ],
                ];

                $totalDebit = round(array_sum(array_column($entries, 'debit')), 2);
                $totalKredit = round(array_sum(array_column($entries, 'kredit')), 2);

                if ($totalDebit <= 0 || $totalDebit !== $totalKredit) {
                    throw new RuntimeException('Jurnal penyusutan tidak seimbang. Transaksi dibatalkan.');
                }

                foreach ($entries as $entry) {
                    JournalEntry::create($entry);
                }

                // 3. Simpan riwayat penyusutan & perbarui book_value / status aset
                foreach ($items as $item) {
                    /** @var Asset $asset */
                    $asset = $item['asset'];

                    Depreciation::withoutGlobalScopes()->create([
                        'tenant_id'                => $tenantId,
                        'asset_id'                 => $asset->asset_id,
                        'journal_id'               => $journalHeader->journal_id,
                        'period'                   => $period,
                        'depreciation_amount'      => $item['depreciation_amount'],
                        'accumulated_depreciation' => $item['accumulated_depreciation'],
                    ]);

                    $asset->update([
                        'book_value'               => $item['new_book_value'],
                        'accumulated_depreciation' => $item['accumulated_depreciation'],
                        'status'                   => $item['will_fully_depreciate'] ? 'fully_depreciated' : 'active',
                    ]);
                }

                return $journalHeader;
            });
        });
    }

    /**
     * Hitung rincian penyusutan Multi-Metode (Garis Lurus Prospektif & Saldo Menurun Ganda)
     * dengan integrasi initial_elapsed_months, Final-Month Sweep DDB, dan Floor Guard Nilai Residu.
     */
    private function calculateItems(Collection $assets): Collection
    {
        return $assets->map(fn (Asset $asset) => $this->calculateAssetItem($asset));
    }

    private function calculateAssetItem(Asset $asset): array
    {
        $lifeMonths = max(1, $this->resolveUsefulLifeMonths($asset));
        $usefulLifeYears = $lifeMonths / 12;
        $acquisitionCost = (float) $asset->acquisition_cost;
        $bookValue = (float) $asset->book_value;
        $residualValue = (float) $asset->residual_value;

        $method = $asset->depreciation_method ?? $asset->category?->depreciation_method ?? 'straight_line';

        $postedCount = $asset->relationLoaded('depreciations')
            ? $asset->depreciations->count()
            : $asset->depreciations()->withoutGlobalScopes()->count();

        $elapsedMonths = max(0, (int) ($asset->initial_elapsed_months ?? 0)) + $postedCount;
        $remainingMonths = max(1, $lifeMonths - $elapsedMonths);

        $decliningRatePercent = null;

        if (in_array($method, ['declining_balance', 'double_declining'], true)) {
            $rate = 2 / $usefulLifeYears;
            $decliningRatePercent = round($rate * 100, 2);

            if ($remainingMonths <= 1) {
                $monthly = max(0.0, $bookValue - $residualValue);
            } else {
                $monthly = ($bookValue * $rate) / 12;
            }
        } else {
            $monthly = ($bookValue - $residualValue) / $remainingMonths;
        }

        $maxDepreciable = max(0.0, $bookValue - $residualValue);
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
            'asset'                    => $asset,
            'depreciation_method'      => $method,
            'declining_rate_percent'   => $decliningRatePercent,
            'acquisition_cost'         => $acquisitionCost,
            'previous_book_value'      => $bookValue,
            'residual_value'           => $residualValue,
            'depreciation_amount'      => $depreciationAmount,
            'new_book_value'           => $newBookValue,
            'accumulated_depreciation' => $accumulatedDepreciation,
            'will_fully_depreciate'    => $willFullyDepreciate,
        ];
    }

    private function resolveUsefulLifeMonths(Asset $asset): int
    {
        if ($asset->useful_life_months) {
            return max(1, (int) $asset->useful_life_months);
        }

        $years = (int) ($asset->category?->useful_life_years ?? 0);

        return $years > 0 ? $years * 12 : 0;
    }
}
