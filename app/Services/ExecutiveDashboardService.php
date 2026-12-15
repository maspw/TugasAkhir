<?php

namespace App\Services;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\Depreciation;
use App\Models\Impairment;
use App\Models\ImpairmentReversal;
use App\Models\ReplacementRecommendation;
use App\Models\SalvagePrediction;
use Illuminate\Support\Facades\Schema;

class ExecutiveDashboardService
{
    public function getExecutiveSummary(int $tenantId, ?int $year = null): array
    {
        $selectedYear = $year ?: (int) now()->year;

        // 1. Aset aktif & fully_depreciated milik tenant
        $assets = Asset::withoutGlobalScopes()
            ->with(['category'])
            ->withSum('depreciations as total_depreciation', 'depreciation_amount')
            ->withCount('depreciations as dep_months_count')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['active', 'fully_depreciated'])
            ->orderBy('asset_code')
            ->get();

        $assetIds = $assets->pluck('asset_id')->all();

        // Prediksi MLR terbaru per aset
        $latestPredictions = collect();
        if (! empty($assetIds) && Schema::hasTable('salvage_predictions')) {
            $latestPredictions = SalvagePrediction::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereIn('asset_id', $assetIds)
                ->orderByDesc('salvage_prediction_id')
                ->get()
                ->unique('asset_id')
                ->keyBy('asset_id');
        }

        // Rekomendasi EAC terbaru per aset
        $latestRecommendations = collect();
        if (! empty($assetIds) && Schema::hasTable('replacement_recommendations')) {
            $latestRecommendations = ReplacementRecommendation::withoutGlobalScopes()
                ->with('asset:asset_id,asset_code,asset_name')
                ->where('tenant_id', $tenantId)
                ->whereIn('asset_id', $assetIds)
                ->orderByDesc('replacement_recommendation_id')
                ->get()
                ->unique('asset_id')
                ->keyBy('asset_id');
        }

        // Impairment terbaru per aset
        $latestImpairments = collect();
        if (! empty($assetIds) && Schema::hasTable('impairments')) {
            $latestImpairments = Impairment::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereIn('asset_id', $assetIds)
                ->orderByDesc('impairment_id')
                ->get()
                ->unique('asset_id')
                ->keyBy('asset_id');
        }

        $totalCost = 0.0;
        $totalAccDep = 0.0;
        $totalAccImp = 0.0;
        $totalNbv = 0.0;
        $totalProjectedResale = 0.0;
        $categoryGroups = [];
        $riskWatchlist = [];

        foreach ($assets as $asset) {
            $cost = (float) $asset->acquisition_cost;
            $accImp = (float) $asset->accumulated_impairment;
            $nbv = (float) $asset->book_value;
            $accDep = (float) ($asset->total_depreciation ?? 0);
            if ($accDep <= 0 && ($cost - $nbv - $accImp) > 0) {
                $accDep = max(0.0, round($cost - $nbv - $accImp, 2));
            }

            $pred = $latestPredictions->get($asset->asset_id);
            $projectedResale = $pred ? (float) $pred->predicted_salvage_value : $nbv;

            $totalCost += $cost;
            $totalAccDep += $accDep;
            $totalAccImp += $accImp;
            $totalNbv += $nbv;
            $totalProjectedResale += $projectedResale;

            $catId = $asset->category_id ?? 0;
            if (! isset($categoryGroups[$catId])) {
                $categoryGroups[$catId] = [
                    'category_name'          => $asset->category?->category_name ?? 'Tanpa Kategori',
                    'category_code'          => $asset->category?->category_code ?? '—',
                    'unit_count'             => 0,
                    'acquisition_cost'       => 0.0,
                    'net_book_value'         => 0.0,
                    'projected_resale_value' => 0.0,
                ];
            }
            $categoryGroups[$catId]['unit_count']++;
            $categoryGroups[$catId]['acquisition_cost'] += $cost;
            $categoryGroups[$catId]['net_book_value'] += $nbv;
            $categoryGroups[$catId]['projected_resale_value'] += $projectedResale;

            // Watchlist PSAK 48 & sisa umur <= 6 bulan
            $isDepreciable = (bool) ($asset->category?->is_depreciable ?? false);
            $totalLifeMonths = $asset->useful_life_months
                ? (int) $asset->useful_life_months
                : ((int) ($asset->category?->useful_life_years ?? 0) * 12);
            $remainingMonths = $isDepreciable && $totalLifeMonths > 0
                ? max(0, $totalLifeMonths - (int) $asset->dep_months_count)
                : null;

            $nearEndOfLife = $remainingMonths !== null && $remainingMonths <= 6 && $asset->status === 'active';

            if ($accImp > 0 || $nearEndOfLife) {
                $lastImp = $latestImpairments->get($asset->asset_id);
                $recoverable = $lastImp ? (float) $lastImp->recoverable_amount : $nbv;

                $riskWatchlist[] = [
                    'asset_id'               => $asset->asset_id,
                    'asset_code'             => $asset->asset_code,
                    'asset_name'             => $asset->asset_name,
                    'book_value'             => round($nbv, 2),
                    'accumulated_impairment' => round($accImp, 2),
                    'last_recoverable'       => round($recoverable, 2),
                    'recoverable_diff'       => round($nbv - $recoverable, 2),
                    'remaining_months'       => $remainingMonths,
                    'risk_reason'            => $accImp > 0 && $nearEndOfLife
                        ? 'Impairment & Umur <= 6 Bln'
                        : ($accImp > 0 ? 'Impairment PSAK 48' : 'Sisa Umur <= 6 Bln'),
                ];
            }
        }

        $potentialAnnualEacSavings = (float) $latestRecommendations
            ->where('recommendation_status', 'replace_now')
            ->sum('annual_savings');

        $replacementPriorities = $latestRecommendations
            ->whereIn('recommendation_status', ['replace_now', 'monitor'])
            ->sortByDesc('annual_savings')
            ->take(5)
            ->values()
            ->map(fn (ReplacementRecommendation $rec) => [
                'recommendation_id'     => $rec->replacement_recommendation_id,
                'asset_id'              => $rec->asset_id,
                'asset_code'            => $rec->asset?->asset_code ?? '—',
                'asset_name'            => $rec->asset?->asset_name ?? '—',
                'defender_eac'          => (float) $rec->defender_eac,
                'challenger_eac'        => (float) $rec->challenger_eac,
                'annual_savings'        => (float) $rec->annual_savings,
                'challenger_cost'       => (float) $rec->challenger_cost,
                'recommendation_status' => $rec->recommendation_status,
            ])
            ->all();

        // 5. Ringkasan Aktivitas Tahun Berjalan (YTD)
        $ytdAcquisitions = (float) Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereYear('acquisition_date', $selectedYear)
            ->sum('total_amount');

        $ytdDepreciation = (float) Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('period', 'like', "{$selectedYear}-%")
            ->sum('depreciation_amount');

        $ytdImpairmentLoss = Schema::hasTable('impairments')
            ? (float) Impairment::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereYear('assessment_date', $selectedYear)
                ->sum('impairment_loss')
            : 0.0;

        $ytdImpairmentReversal = Schema::hasTable('impairment_reversals')
            ? (float) ImpairmentReversal::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereYear('reversal_date', $selectedYear)
                ->sum('reversal_amount')
            : 0.0;

        $ytdDisposalGainLoss = Schema::hasTable('asset_disposals')
            ? (float) AssetDisposal::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereYear('disposal_date', $selectedYear)
                ->sum('gain_loss_amount')
            : 0.0;

        return [
            'year' => $selectedYear,
            'kpis' => [
                'total_active_assets'            => $assets->count(),
                'total_acquisition_cost'         => round($totalCost, 2),
                'total_accumulated_depreciation' => round($totalAccDep, 2),
                'total_accumulated_impairment'   => round($totalAccImp, 2),
                'total_net_book_value'           => round($totalNbv, 2),
                'total_projected_resale_value'   => round($totalProjectedResale, 2),
                'unrealized_resale_gap'          => round($totalProjectedResale - $totalNbv, 2),
                'potential_annual_eac_savings'   => round($potentialAnnualEacSavings, 2),
            ],
            'category_breakdown'     => array_values($categoryGroups),
            'replacement_priorities' => $replacementPriorities,
            'risk_watchlist'         => $riskWatchlist,
            'ytd_activity'           => [
                'acquisitions'            => round($ytdAcquisitions, 2),
                'depreciation'            => round($ytdDepreciation, 2),
                'net_impairment'          => round($ytdImpairmentLoss - $ytdImpairmentReversal, 2),
                'disposal_gain_loss'      => round($ytdDisposalGainLoss, 2),
            ],
        ];
    }
}
