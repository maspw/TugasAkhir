<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Services\AssetDisposalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetDisposalController extends Controller
{
    public function __construct(
        private readonly AssetDisposalService $disposalService
    ) {}

    public function index(): View
    {
        $disposals = AssetDisposal::with(['asset.category', 'journal', 'createdBy'])
            ->orderByDesc('disposal_date')
            ->orderByDesc('disposal_id')
            ->paginate(15);

        return view('disposals.index', compact('disposals'));
    }

    public function create(): View
    {
        $assets = Asset::with(['category'])
            ->withSum('depreciations as total_depreciation', 'depreciation_amount')
            ->whereIn('status', ['active', 'fully_depreciated'])
            ->orderBy('asset_code')
            ->get()
            ->map(function (Asset $asset) {
                $cost = (float) $asset->acquisition_cost;
                $accImp = (float) $asset->accumulated_impairment;
                $nbv = (float) $asset->book_value;
                $accDep = (float) ($asset->total_depreciation ?? 0);
                if ($accDep <= 0 && ($cost - $nbv - $accImp) > 0) {
                    $accDep = max(0.0, round($cost - $nbv - $accImp, 2));
                }

                return [
                    'asset_id'               => $asset->asset_id,
                    'asset_code'             => $asset->asset_code,
                    'asset_name'             => $asset->asset_name,
                    'asset_account_code'     => $asset->category?->asset_account_code ?? config('accounting.accounts.default_fixed_asset'),
                    'acquisition_cost'       => $cost,
                    'accumulated_depreciation' => $accDep,
                    'accumulated_impairment' => $accImp,
                    'book_value'             => $nbv,
                ];
            });

        return view('disposals.create', compact('assets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id'              => ['required', 'integer', 'exists:assets,asset_id'],
            'disposal_date'         => ['required', 'date'],
            'disposal_type'         => ['required', Rule::in(['sale', 'write_off', 'trade_in'])],
            'proceeds_amount'       => ['nullable', 'numeric', 'min:0'],
            'buyer_or_recipient'    => ['nullable', 'string', 'max:150'],
            'reference_document_no' => ['nullable', 'string', 'max:100'],
            'notes'                 => ['required', 'string', 'max:1000'],
        ]);

        try {
            $disposal = $this->disposalService->record($validated, auth()->id());

            return redirect()
                ->route('disposals.show', $disposal->disposal_id)
                ->with('success', 'Pelepasan aset tetap dan jurnal otomatis berhasil dicatat.');
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['disposal_date' => $e->getMessage()]);
        }
    }

    public function show(AssetDisposal $disposal): View
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $disposal->tenant_id !== (int) $tenantId, 403);

        $disposal->load(['asset.category', 'journal.details.account', 'createdBy']);

        return view('disposals.show', compact('disposal'));
    }
}
