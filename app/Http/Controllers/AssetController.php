<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $asset->tenant_id !== (int) $tenantId, 403);

        $isLocked = $asset->depreciations()->exists() || $asset->acquisition_item_id !== null;

        if ($isLocked) {
            $lockedFields = [];

            if ($request->has('acquisition_cost') && round((float) $request->input('acquisition_cost'), 2) !== round((float) $asset->acquisition_cost, 2)) {
                $lockedFields['acquisition_cost'] = 'Harga perolehan tidak dapat diubah setelah aset disusutkan atau dikonversi dari faktur.';
            }

            if ($request->has('residual_value') && round((float) $request->input('residual_value'), 2) !== round((float) $asset->residual_value, 2)) {
                $lockedFields['residual_value'] = 'Nilai residu tidak dapat diubah setelah aset disusutkan atau dikonversi dari faktur.';
            }

            if ($request->has('salvage_value') && round((float) $request->input('salvage_value'), 2) !== round((float) $asset->residual_value, 2)) {
                $lockedFields['salvage_value'] = 'Nilai residu tidak dapat diubah setelah aset disusutkan atau dikonversi dari faktur.';
            }

            if ($request->has('useful_life_months') && (int) $request->input('useful_life_months') !== (int) $asset->useful_life_months) {
                $lockedFields['useful_life_months'] = 'Umur ekonomis tidak dapat diubah setelah aset disusutkan atau dikonversi dari faktur.';
            }

            if ($request->has('depreciation_method') && $request->input('depreciation_method') !== $asset->depreciation_method) {
                $lockedFields['depreciation_method'] = 'Metode penyusutan tidak dapat diubah setelah aset disusutkan atau dikonversi dari faktur.';
            }

            if ($lockedFields !== []) {
                throw ValidationException::withMessages($lockedFields);
            }
        }

        $validated = $request->validate([
            'asset_name' => ['sometimes', 'required', 'string', 'max:150'],
        ]);

        if (isset($validated['asset_name'])) {
            $asset->update(['asset_name' => trim($validated['asset_name'])]);
        }

        return redirect()
            ->route('assets.show', $asset->asset_id)
            ->with('success', 'Metadata aset berhasil diperbarui.');
    }
}
