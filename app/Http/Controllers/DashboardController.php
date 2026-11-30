<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Depreciation;
use App\Models\Impairment;
use App\Models\JournalHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $selectedCategoryId = $request->query('category_id');
        $selectedYear = (int) $request->query('year', now()->year);

        // ── Base query builder (closure) ──────────────────────────────────
        $assetQuery = fn() => Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'disposed')
            ->when($selectedCategoryId, fn($q) => $q->where('category_id', $selectedCategoryId))
            ->when($selectedYear, fn($q) => $q->whereYear('acquisition_date', $selectedYear));

        // ── KPI 1 & 2: Gross Value & Net Book Value ───────────────────────
        $grossValue    = (float) $assetQuery()->sum('acquisition_cost');
        $netBookValue  = (float) $assetQuery()->sum('book_value');

        $depreciationRatio = $grossValue > 0
            ? round(($grossValue - $netBookValue) / $grossValue * 100, 2)
            : 0.0;

        $netValueRatio = $grossValue > 0
            ? round($netBookValue / $grossValue * 100, 2)
            : 0.0;

        // ── KPI 3: Accumulated Depreciation ───────────────────────────────
        $totalAccumulatedDepreciation = (float) Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($selectedCategoryId, function ($q) use ($selectedCategoryId) {
                $q->whereHas('asset', fn($aq) => $aq->where('category_id', $selectedCategoryId));
            })
            ->sum('depreciation_amount');

        // ── KPI 4: Asset Health Counts ────────────────────────────────────
        $activeCount          = (int) $assetQuery()->where('status', 'active')->count();
        $fullyDepreciatedCount= (int) $assetQuery()->where('status', 'fully_depreciated')->count();
        $disposedCount        = (int) Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'disposed')
            ->when($selectedCategoryId, fn($q) => $q->where('category_id', $selectedCategoryId))
            ->when($selectedYear, fn($q) => $q->whereYear('acquisition_date', $selectedYear))
            ->count();

        // ── KPI 5: Impairment ─────────────────────────────────────────────
        $impairedCount      = 0;
        $totalImpairmentLoss= 0.0;
        try {
            $impairedCount       = (int) Impairment::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->distinct('asset_id')
                ->count('asset_id');
            $totalImpairmentLoss = (float) Impairment::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->sum('impairment_loss');
        } catch (\Throwable) {}

        // ── Category Breakdown ────────────────────────────────────────────
        $categoryBreakdown = Asset::withoutGlobalScopes()
            ->with('category:category_id,category_name,category_code')
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'disposed')
            ->select(
                'category_id',
                DB::raw('SUM(book_value)       as total_book_value'),
                DB::raw('SUM(acquisition_cost) as total_acquisition_cost'),
                DB::raw('COUNT(*)              as unit_count')
            )
            ->groupBy('category_id')
            ->orderByDesc('total_book_value')
            ->get();

        // Calculate proportions (% of total net book value)
        $totalNetForBreakdown = $categoryBreakdown->sum('total_book_value');
        $categoryBreakdown = $categoryBreakdown->map(function ($row) use ($totalNetForBreakdown) {
            $row->proportion = $totalNetForBreakdown > 0
                ? round($row->total_book_value / $totalNetForBreakdown * 100, 1)
                : 0;
            return $row;
        });

        // ── Recent Journal Entries (last 5) ───────────────────────────────
        $recentJournals = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->withSum('details as total_debit', 'debit')
            ->orderByDesc('journal_id')
            ->limit(5)
            ->get();

        // ── Filter Options ────────────────────────────────────────────────
        $categories = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->orderBy('category_name')
            ->get(['category_id', 'category_name', 'category_code']);

        $availableYears = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->selectRaw('YEAR(acquisition_date) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->filter()
            ->values();

        // If no assets yet, populate with current year for default display
        if ($availableYears->isEmpty()) {
            $availableYears = collect([now()->year]);
        }

        return view('dashboard.index', compact(
            'grossValue',
            'netBookValue',
            'depreciationRatio',
            'netValueRatio',
            'totalAccumulatedDepreciation',
            'activeCount',
            'fullyDepreciatedCount',
            'disposedCount',
            'impairedCount',
            'totalImpairmentLoss',
            'categoryBreakdown',
            'totalNetForBreakdown',
            'recentJournals',
            'categories',
            'availableYears',
            'selectedCategoryId',
            'selectedYear'
        ));
    }
}
