<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetCategoryController extends Controller
{
    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $categories = AssetCategory::where('tenant_id', $tenantId)
            ->orderBy('category_code')
            ->get();

        $assetAccounts = ChartOfAccount::where('tenant_id', $tenantId)
            ->orderBy('account_code')
            ->get(['account_id', 'account_code', 'account_name']);

        return view('master.categories.index', compact('categories', 'assetAccounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'category_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('asset_categories', 'category_code')
                    ->where('tenant_id', $tenantId),
            ],
            'category_name' => ['required', 'string', 'max:100'],
            'useful_life_years' => ['required', 'integer', 'min:0', 'max:100'],
            'is_depreciable' => ['required', 'boolean'],
            'depreciation_method' => [
                'nullable',
                Rule::requiredIf(fn () => $request->boolean('is_depreciable')),
                Rule::in(['straight_line', 'declining_balance']),
            ],
            'asset_account_code' => [
                'required',
                'string',
                Rule::exists('chart_of_accounts', 'account_code')
                    ->where('tenant_id', $tenantId),
            ],
        ]);

        AssetCategory::create([
            'tenant_id' => $tenantId,
            'category_code' => strtoupper(trim($validated['category_code'])),
            'category_name' => trim($validated['category_name']),
            'useful_life_years' => (int) $validated['useful_life_years'],
            'is_depreciable' => (bool) $validated['is_depreciable'],
            'depreciation_method' => $validated['is_depreciable'] ? $validated['depreciation_method'] : null,
            'asset_account_code' => $validated['asset_account_code'],
        ]);

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Kategori aset berhasil ditambahkan.');
    }

    public function update(Request $request, AssetCategory $category): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $category->tenant_id !== (int) $tenantId, 403);

        $validated = $request->validate([
            'category_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('asset_categories', 'category_code')
                    ->where('tenant_id', $tenantId)
                    ->ignore($category->category_id, 'category_id'),
            ],
            'category_name' => ['required', 'string', 'max:100'],
            'useful_life_years' => ['required', 'integer', 'min:0', 'max:100'],
            'is_depreciable' => ['required', 'boolean'],
            'depreciation_method' => [
                'nullable',
                Rule::requiredIf(fn () => $request->boolean('is_depreciable')),
                Rule::in(['straight_line', 'declining_balance']),
            ],
            'asset_account_code' => [
                'required',
                'string',
                Rule::exists('chart_of_accounts', 'account_code')
                    ->where('tenant_id', $tenantId),
            ],
        ]);

        $category->update([
            'category_code' => strtoupper(trim($validated['category_code'])),
            'category_name' => trim($validated['category_name']),
            'useful_life_years' => (int) $validated['useful_life_years'],
            'is_depreciable' => (bool) $validated['is_depreciable'],
            'depreciation_method' => $validated['is_depreciable'] ? $validated['depreciation_method'] : null,
            'asset_account_code' => $validated['asset_account_code'],
        ]);

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Kategori aset berhasil diperbarui.');
    }
}
