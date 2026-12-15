<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\SalvagePrediction;
use App\Services\SalvagePredictionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalvagePredictionController extends Controller
{
    public function __construct(
        private readonly SalvagePredictionService $predictionService
    ) {}

    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $activeAssets = Asset::with('category')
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
            ]);

        $predictions = SalvagePrediction::with(['asset.category', 'createdBy'])
            ->orderByDesc('salvage_prediction_id')
            ->paginate(15);

        $latestPrediction = SalvagePrediction::latest('salvage_prediction_id')->first();
        $modelSummary = $latestPrediction
            ? [
                'coefficients' => $latestPrediction->coefficients_json ?? [],
                'r_squared'    => (float) $latestPrediction->r_squared,
                'rmse'         => (float) $latestPrediction->rmse,
                'sample_size'  => (int) $latestPrediction->sample_size,
                'model_source' => $latestPrediction->model_source,
            ]
            : $this->predictionService->trainModel($tenantId);

        return view('predictions.salvage.index', compact(
            'activeAssets',
            'predictions',
            'modelSummary'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'mode'            => ['required', Rule::in(['single', 'batch'])],
            'asset_id'        => ['nullable', 'required_if:mode,single', 'integer', 'exists:assets,asset_id'],
            'prediction_date' => ['required', 'date'],
        ]);

        if ($validated['mode'] === 'batch') {
            $results = $this->predictionService->predictAllActive(
                $tenantId,
                $validated['prediction_date'],
                auth()->id()
            );

            return redirect()
                ->route('predictions.salvage.index')
                ->with('success', "Berhasil menghitung prediksi nilai sisa MLR untuk {$results->count()} aset aktif.");
        }

        $asset = Asset::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->findOrFail($validated['asset_id']);

        $prediction = $this->predictionService->predictForAsset(
            $asset,
            $validated['prediction_date'],
            auth()->id()
        );

        return redirect()
            ->route('predictions.salvage.show', $prediction->salvage_prediction_id)
            ->with('success', "Prediksi nilai sisa untuk {$asset->asset_code} berhasil dihitung.");
    }

    public function show(SalvagePrediction $salvagePrediction): View
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $salvagePrediction->tenant_id !== (int) $tenantId, 403);

        $salvagePrediction->load(['asset.category', 'createdBy']);

        return view('predictions.salvage.show', ['prediction' => $salvagePrediction]);
    }
}
