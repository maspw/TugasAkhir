<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\ReplacementRecommendation;
use App\Services\EacReplacementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EacReplacementController extends Controller
{
    public function __construct(
        private readonly EacReplacementService $eacService
    ) {}

    public function index(): View
    {
        $recommendations = ReplacementRecommendation::with(['asset.category', 'createdBy'])
            ->orderByDesc('analysis_date')
            ->orderByDesc('replacement_recommendation_id')
            ->paginate(15);

        $replaceNowCount = ReplacementRecommendation::where('recommendation_status', 'replace_now')->count();
        $totalPotentialSavings = (float) ReplacementRecommendation::where('recommendation_status', 'replace_now')
            ->sum('annual_savings');

        return view('recommendations.eac.index', compact(
            'recommendations',
            'replaceNowCount',
            'totalPotentialSavings'
        ));
    }

    public function create(): View
    {
        $assets = Asset::with('category')
            ->where('status', 'active')
            ->whereHas('category', fn ($q) => $q->where('is_depreciable', true))
            ->orderBy('asset_code')
            ->get()
            ->map(function (Asset $asset) {
                return array_merge(
                    [
                        'asset_id'   => $asset->asset_id,
                        'asset_code' => $asset->asset_code,
                        'asset_name' => $asset->asset_name,
                    ],
                    $this->eacService->prefillDefenderData($asset)
                );
            });

        return view('recommendations.eac.create', compact('assets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id'                  => ['required', 'integer', 'exists:assets,asset_id'],
            'analysis_date'             => ['required', 'date'],
            'discount_rate_percent'     => ['required', 'numeric', 'min:0', 'max:100'],
            'defender_current_value'    => ['required', 'numeric', 'min:0'],
            'defender_terminal_salvage' => ['required', 'numeric', 'min:0'],
            'defender_remaining_years'  => ['required', 'integer', 'min:1', 'max:100'],
            'defender_annual_opex'      => ['required', 'numeric', 'min:0'],
            'challenger_name'           => ['required', 'string', 'max:150'],
            'challenger_cost'           => ['required', 'numeric', 'min:0'],
            'challenger_salvage'        => ['required', 'numeric', 'min:0'],
            'challenger_life_years'     => ['required', 'integer', 'min:1', 'max:100'],
            'challenger_annual_opex'    => ['required', 'numeric', 'min:0'],
            'notes'                     => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['discount_rate'] = round((float) $validated['discount_rate_percent'] / 100, 4);

        $rec = $this->eacService->evaluateAndStore($validated, auth()->id());

        return redirect()
            ->route('recommendations.eac.show', $rec->replacement_recommendation_id)
            ->with('success', 'Analisis Equivalent Annual Cost (EAC) berhasil disimpan.');
    }

    public function show(ReplacementRecommendation $recommendation): View
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $recommendation->tenant_id !== (int) $tenantId, 403);

        $recommendation->load(['asset.category', 'createdBy']);

        return view('recommendations.eac.show', compact('recommendation'));
    }
}
