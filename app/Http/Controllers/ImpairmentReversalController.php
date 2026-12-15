<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\ImpairmentReversal;
use App\Services\ImpairmentReversalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImpairmentReversalController extends Controller
{
    public function __construct(
        private readonly ImpairmentReversalService $reversalService
    ) {}

    public function index(): View
    {
        $reversals = ImpairmentReversal::with(['asset.category', 'journal', 'createdBy'])
            ->orderByDesc('reversal_date')
            ->orderByDesc('reversal_id')
            ->paginate(15);

        $totalReversed = (float) ImpairmentReversal::sum('reversal_amount');

        return view('impairment_reversals.index', compact('reversals', 'totalReversed'));
    }

    public function create(): View
    {
        $assets = Asset::with('category')
            ->where('status', 'active')
            ->where('accumulated_impairment', '>', 0)
            ->orderBy('asset_code')
            ->get()
            ->map(function (Asset $asset) {
                $hypothetical = $this->reversalService->calculateHypotheticalCarryingAmount($asset);
                return [
                    'asset_id'                     => $asset->asset_id,
                    'asset_code'                   => $asset->asset_code,
                    'asset_name'                   => $asset->asset_name,
                    'book_value'                   => (float) $asset->book_value,
                    'accumulated_impairment'       => (float) $asset->accumulated_impairment,
                    'hypothetical_carrying_amount' => $hypothetical,
                ];
            });

        return view('impairment_reversals.create', compact('assets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id'              => ['required', 'integer', 'exists:assets,asset_id'],
            'reversal_date'         => ['required', 'date'],
            'fair_value_less_costs' => ['nullable', 'numeric', 'min:0'],
            'value_in_use'          => ['nullable', 'numeric', 'min:0'],
            'reason'                => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->reversalService->record($validated, auth()->id());

            return redirect()
                ->route('impairment-reversals.index')
                ->with('success', 'Pembalikan penurunan nilai aset (PSAK 48) dan jurnal otomatis berhasil dicatat.');
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['reversal_date' => $e->getMessage()]);
        }
    }
}
