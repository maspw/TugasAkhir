<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetCategoryController extends Controller
{
    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $categories = AssetCategory::where('tenant_id', $tenantId)
            ->withCount(['assets', 'acquisitionItems'])
            ->orderBy('category_code')
            ->get()
            ->map(function (AssetCategory $cat) {
                $cat->setAttribute(
                    'is_in_use',
                    ((int) $cat->assets_count + (int) $cat->acquisition_items_count) > 0
                );

                return $cat;
            });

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
            'category_name'     => ['required', 'string', 'max:100'],
            'useful_life_years' => ['required', 'integer', 'min:0', 'max:100'],
            'is_depreciable'    => ['required', 'boolean'],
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

        $category = AssetCategory::create([
            'tenant_id'           => $tenantId,
            'category_code'       => strtoupper(trim($validated['category_code'])),
            'category_name'       => trim($validated['category_name']),
            'useful_life_years'   => (int) $validated['useful_life_years'],
            'is_depreciable'      => (bool) $validated['is_depreciable'],
            'depreciation_method' => $validated['is_depreciable'] ? $validated['depreciation_method'] : null,
            'asset_account_code'  => $validated['asset_account_code'],
        ]);

        if (class_exists(\App\Services\AuditLogService::class)) {
            app(\App\Services\AuditLogService::class)->record(
                'category.created',
                $category,
                null,
                $category->attributesToArray()
            );
        }

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Kategori aset berhasil ditambahkan.');
    }

    public function update(Request $request, AssetCategory $category): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $category->tenant_id !== (int) $tenantId, 403);

        $isInUse = $category->assets()->withoutGlobalScopes()->exists()
            || $category->acquisitionItems()->withoutGlobalScopes()->exists();

        $validated = $request->validate([
            'category_code' => [
                $isInUse ? 'sometimes' : 'required',
                'string',
                'max:20',
                Rule::unique('asset_categories', 'category_code')
                    ->where('tenant_id', $tenantId)
                    ->ignore($category->category_id, 'category_id'),
            ],
            'category_name'     => ['required', 'string', 'max:100'],
            'useful_life_years' => [$isInUse ? 'sometimes' : 'required', 'integer', 'min:0', 'max:100'],
            'is_depreciable'    => [$isInUse ? 'sometimes' : 'required', 'boolean'],
            'depreciation_method' => [
                'nullable',
                Rule::requiredIf(fn () => ! $isInUse && $request->boolean('is_depreciable')),
                Rule::in(['straight_line', 'declining_balance']),
            ],
            'asset_account_code' => [
                $isInUse ? 'sometimes' : 'required',
                'string',
                Rule::exists('chart_of_accounts', 'account_code')
                    ->where('tenant_id', $tenantId),
            ],
        ]);

        if ($isInUse) {
            $msgPrefix = 'Parameter akuntansi kategori terkunci karena sudah memiliki aset atau transaksi perolehan';
            $lockedErrors = [];

            if (array_key_exists('category_code', $validated) && strtoupper(trim($validated['category_code'])) !== (string) $category->category_code) {
                $lockedErrors['category_code'] = "{$msgPrefix}: kode kategori tidak dapat diubah.";
            }

            if (array_key_exists('asset_account_code', $validated) && trim($validated['asset_account_code']) !== (string) $category->asset_account_code) {
                $lockedErrors['asset_account_code'] = "{$msgPrefix}: akun COA aset tetap tidak dapat diubah.";
            }

            if (array_key_exists('is_depreciable', $validated) && (bool) $validated['is_depreciable'] !== (bool) $category->is_depreciable) {
                $lockedErrors['is_depreciable'] = "{$msgPrefix}: status penyusutan tidak dapat diubah.";
            }

            if (array_key_exists('useful_life_years', $validated) && (int) $validated['useful_life_years'] !== (int) $category->useful_life_years) {
                $lockedErrors['useful_life_years'] = "{$msgPrefix}: umur ekonomis tidak dapat diubah.";
            }

            if (array_key_exists('depreciation_method', $validated)) {
                $incomingMethod = ($validated['depreciation_method'] ?? null) ?: null;
                if ($incomingMethod !== $category->depreciation_method) {
                    $lockedErrors['depreciation_method'] = "{$msgPrefix}: metode penyusutan tidak dapat diubah.";
                }
            }

            if ($lockedErrors !== []) {
                throw ValidationException::withMessages($lockedErrors);
            }
        }

        $oldValues = $category->attributesToArray();

        if ($isInUse) {
            $category->update([
                'category_name' => trim($validated['category_name']),
            ]);
        } else {
            $isDepreciable = (bool) $validated['is_depreciable'];
            $category->update([
                'category_code'       => strtoupper(trim($validated['category_code'])),
                'category_name'       => trim($validated['category_name']),
                'useful_life_years'   => (int) $validated['useful_life_years'],
                'is_depreciable'      => $isDepreciable,
                'depreciation_method' => $isDepreciable ? $validated['depreciation_method'] : null,
                'asset_account_code'  => $validated['asset_account_code'],
            ]);
        }

        if (class_exists(\App\Services\AuditLogService::class)) {
            app(\App\Services\AuditLogService::class)->record(
                'category.updated',
                $category,
                $oldValues,
                $category->fresh()->attributesToArray()
            );
        }

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Kategori aset berhasil diperbarui.');
    }
}
