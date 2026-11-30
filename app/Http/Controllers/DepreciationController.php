<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepreciationRequest;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\JournalHeader;
use App\Services\DepreciationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class DepreciationController extends Controller
{
    public function __construct(
        private readonly DepreciationService $depreciationService
    ) {}

    public function index(): View
    {
        $batches = Depreciation::query()
            ->join('journal_headers', 'depreciations.journal_id', '=', 'journal_headers.journal_id')
            ->selectRaw('
                depreciations.journal_id,
                depreciations.period,
                journal_headers.no_ref,
                journal_headers.transaction_date,
                COUNT(depreciations.depreciation_id) as asset_count,
                SUM(depreciations.depreciation_amount) as total_depreciation
            ')
            ->groupBy(
                'depreciations.journal_id',
                'depreciations.period',
                'journal_headers.no_ref',
                'journal_headers.transaction_date'
            )
            ->orderByDesc('depreciations.period')
            ->orderByDesc('depreciations.journal_id')
            ->paginate(15);

        $totalPostedPeriods = Depreciation::distinct('period')->count('period');
        $totalDepreciationPosted = Depreciation::sum('depreciation_amount');

        return view('depreciations.index', compact(
            'batches',
            'totalPostedPeriods',
            'totalDepreciationPosted'
        ));
    }

    public function create(Request $request): View
    {
        $period = $request->query('period', now()->format('Y-m'));

        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = now()->format('Y-m');
        }

        $tenantId = auth()->user()->tenant_id;
        $preview = $this->depreciationService->previewBatch($tenantId, $period);

        $expenseAccount = ChartOfAccount::where('account_code', '5-1100')->first();
        $accumulatedAccount = ChartOfAccount::where('account_code', '1-2190')->first();

        return view('depreciations.create', compact(
            'period',
            'preview',
            'expenseAccount',
            'accumulatedAccount'
        ));
    }

    public function store(StoreDepreciationRequest $request): RedirectResponse
    {
        try {
            $journal = $this->depreciationService->postBatch(
                auth()->user()->tenant_id,
                $request->validated('period')
            );

            return redirect()
                ->route('depreciations.show', $journal->journal_id)
                ->with('success', 'Jurnal penyusutan periode ' . $request->validated('period') . ' berhasil diposting.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['system' => 'Gagal memproses penyusutan: ' . $e->getMessage()]);
        }
    }

    public function show(int $journal): View
    {
        $journalHeader = JournalHeader::with(['details.account'])
            ->findOrFail($journal);

        $depreciations = Depreciation::with(['asset.category'])
            ->where('journal_id', $journalHeader->journal_id)
            ->orderBy('depreciation_id')
            ->get();

        return view('depreciations.show', [
            'journal'       => $journalHeader,
            'depreciations' => $depreciations,
        ]);
    }
}
