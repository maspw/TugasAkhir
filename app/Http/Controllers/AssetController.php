<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $tenantId = auth()->user()->tenant_id;
        $statusFilter = $request->query('status');
        $categoryFilter = $request->query('category_id');

        $assets = Asset::with(['category:category_id,category_code,category_name,is_depreciable,depreciation_method'])
            ->withSum('depreciations as total_depreciation', 'depreciation_amount')
            ->where('tenant_id', $tenantId)
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->when($categoryFilter, fn ($q) => $q->where('category_id', $categoryFilter))
            ->orderByDesc('asset_id')
            ->get();

        $categories = AssetCategory::where('tenant_id', $tenantId)
            ->orderBy('category_name')
            ->get(['category_id', 'category_code', 'category_name']);

        return view('assets.index', compact('assets', 'categories', 'statusFilter', 'categoryFilter'));
    }

    public function show(Asset $asset): View
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $asset->tenant_id !== (int) $tenantId, 403);

        $asset->load([
            'category',
            'acquisitionItem.acquisition.journal',
            'depreciations' => fn ($q) => $q->with('journal:journal_id,no_ref,transaction_date')->orderByDesc('period'),
            'impairments',
        ]);

        return view('assets.show', compact('asset'));
    }
}
