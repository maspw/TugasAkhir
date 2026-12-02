<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostAcquisitionCostRequest;
use App\Models\Asset;
use App\Models\ChartOfAccount;
use App\Models\PostAcquisitionCost;
use App\Services\PostAcquisitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PostAcquisitionCostController extends Controller
{
    public function __construct(
        private readonly PostAcquisitionService $postAcquisitionService
    ) {}

    public function index(Request $request): View
    {
        $assetFilter = $request->query('asset_id');
        $typeFilter = $request->query('cost_type');
        $search = trim((string) $request->query('q'));

        $records = PostAcquisitionCost::with([
                'asset:asset_id,asset_code,asset_name',
                'journal:journal_id,no_ref',
                'creator:user_id,username,role',
            ])
            ->when($assetFilter, fn ($q) => $q->where('asset_id', $assetFilter))
            ->when(in_array($typeFilter, ['opex', 'capex'], true), fn ($q) => $q->where('cost_type', $typeFilter))
            ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->orderByDesc('transaction_date')
            ->orderByDesc('post_acquisition_id')
            ->paginate(15)
            ->withQueryString();

        $stats = PostAcquisitionCost::selectRaw("
                COUNT(*) AS total_count,
                COALESCE(SUM(CASE WHEN cost_type = 'opex' THEN amount ELSE 0 END), 0) AS total_opex,
                COALESCE(SUM(CASE WHEN cost_type = 'capex' THEN amount ELSE 0 END), 0) AS total_capex
            ")
            ->first();

        $assets = Asset::orderBy('asset_code')
            ->get(['asset_id', 'asset_code', 'asset_name']);

        $canManage = in_array(auth()->user()->role, ['admin', 'akuntan', 'teknisi'], true);

        return view('post-acquisition-costs.index', compact(
            'records',
            'stats',
            'assets',
            'assetFilter',
            'typeFilter',
            'search',
            'canManage'
        ));
    }

    public function create(): View
    {
        $assets = Asset::with(['category.assetAccount'])
            ->where('status', 'active')
            ->orderBy('asset_code')
            ->get();

        $assetMap = $assets->mapWithKeys(function (Asset $asset) {
            $account = $asset->category?->assetAccount;

            return [
                $asset->asset_id => [
                    'code'             => $asset->asset_code,
                    'name'             => $asset->asset_name,
                    'category'         => $asset->category?->category_name ?? '—',
                    'acquisition_cost' => (float) $asset->acquisition_cost,
                    'book_value'       => (float) $asset->book_value,
                    'account_code'     => $account?->account_code
                        ?? $asset->category?->asset_account_code
                        ?? '1-2100',
                    'account_name'     => $account?->account_name ?? 'Aset Tetap',
                ],
            ];
        });

        $opexAccount = ChartOfAccount::where('account_code', '5-1200')->first();
        $cashAccount = ChartOfAccount::where('account_code', '1-1100')->first();

        return view('post-acquisition-costs.create', compact('assets', 'assetMap', 'opexAccount', 'cashAccount'));
    }

    public function store(StorePostAcquisitionCostRequest $request): RedirectResponse
    {
        try {
            $cost = $this->postAcquisitionService->record(
                $request->validated(),
                auth()->id()
            );

            return redirect()
                ->route('post-acquisition-costs.show', $cost)
                ->with('success', 'Pengeluaran pasca-perolehan berhasil dicatat dan jurnal umum telah diposting otomatis.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['system' => 'Gagal mencatat pengeluaran: ' . $e->getMessage()]);
        }
    }

    public function show(PostAcquisitionCost $postAcquisitionCost): View
    {
        $postAcquisitionCost->load([
            'asset.category',
            'journal.details.account',
            'creator',
        ]);

        $debitTotal = $postAcquisitionCost->journal->details->sum(fn ($detail) => (float) $detail->debit);
        $kreditTotal = $postAcquisitionCost->journal->details->sum(fn ($detail) => (float) $detail->kredit);

        return view('post-acquisition-costs.show', [
            'cost'        => $postAcquisitionCost,
            'debitTotal'  => $debitTotal,
            'kreditTotal' => $kreditTotal,
        ]);
    }
}
