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
        $assetFilter = $request->input('asset_id');
        $typeFilter = $request->input('cost_type');
        $search = trim((string) $request->input('search'));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $applyFilters = static function ($query) use ($request, $search): void {
            $query
                ->when($request->filled('asset_id'), fn ($q) => $q->where('asset_id', $request->input('asset_id')))
                ->when($request->filled('cost_type'), fn ($q) => $q->where('cost_type', $request->input('cost_type')))
                ->when($search !== '', fn ($q) => $q->where('description', 'like', '%' . $search . '%'))
                ->when($request->filled('start_date'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->input('start_date')))
                ->when($request->filled('end_date'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->input('end_date')));
        };

        $recordsQuery = PostAcquisitionCost::with([
            'asset:asset_id,asset_code,asset_name',
            'journal:journal_id,no_ref',
            'creator:user_id,username,role',
        ]);

        $applyFilters($recordsQuery);

        $records = $recordsQuery
            ->orderByDesc('transaction_date')
            ->orderByDesc('post_acquisition_id')
            ->paginate(15)
            ->withQueryString();

        $statsQuery = PostAcquisitionCost::query();
        $applyFilters($statsQuery);

        $stats = $statsQuery->selectRaw("
                COUNT(*) AS total_count,
                COALESCE(SUM(CASE WHEN cost_type = 'opex' THEN amount ELSE 0 END), 0) AS total_opex,
                COALESCE(SUM(CASE WHEN cost_type = 'capex' THEN amount ELSE 0 END), 0) AS total_capex
            ")
            ->first();

        $hasFilters = $request->filled('asset_id')
            || $request->filled('cost_type')
            || $search !== ''
            || $request->filled('start_date')
            || $request->filled('end_date');

        $assets = Asset::orderBy('asset_code')
            ->get(['asset_id', 'asset_code', 'asset_name']);

        $canManage = in_array(auth()->user()->role, ['admin', 'staff_aset', 'teknisi'], true);

        return view('post-acquisition-costs.index', compact(
            'records',
            'stats',
            'assets',
            'assetFilter',
            'typeFilter',
            'search',
            'startDate',
            'endDate',
            'hasFilters',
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
                        ?? config('accounting.accounts.default_fixed_asset'),
                    'account_name'     => $account?->account_name ?? 'Aset Tetap',
                ],
            ];
        });

        $opexAccount = ChartOfAccount::where('account_code', config('accounting.accounts.maintenance_expense'))->first();
        $cashAccount = ChartOfAccount::where('account_code', config('accounting.accounts.cash'))->first();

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
