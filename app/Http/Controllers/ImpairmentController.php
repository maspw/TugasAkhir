<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Impairment;
use App\Services\ImpairmentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImpairmentController extends Controller
{
    public function __construct(
        private readonly ImpairmentService $impairmentService
    ) {}

    public function index(): View
    {
        $impairments = Impairment::with(['asset.category', 'journal', 'assessedBy'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('impairment_id')
            ->paginate(15);

        $totalLoss = (float) Impairment::sum('impairment_loss');

        return view('impairments.index', compact('impairments', 'totalLoss'));
    }

    public function create(): View
    {
        $assets = Asset::with('category')
            ->where('status', 'active')
            ->orderBy('asset_code')
            ->get([
                'asset_id',
                'category_id',
                'asset_code',
                'asset_name',
                'acquisition_cost',
                'book_value',
                'residual_value',
                'acquisition_date',
            ]);

        return view('impairments.create', compact('assets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id'              => ['required', 'integer', 'exists:assets,asset_id'],
            'impairment_date'       => ['required', 'date'],
            'fair_value_less_costs' => ['nullable', 'numeric', 'min:0'],
            'value_in_use'          => ['nullable', 'numeric', 'min:0'],
            'reason'                => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->impairmentService->record($validated, auth()->id());

            return redirect()
                ->route('impairments.index')
                ->with('success', 'Penurunan nilai aset (PSAK 48) dan jurnal otomatis berhasil dicatat.');
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['impairment_date' => $e->getMessage()]);
        }
    }
}
