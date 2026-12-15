<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\PostAcquisitionCost;
use App\Models\ReplacementRecommendation;
use App\Models\SalvagePrediction;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class EacReplacementService
{
    /**
     * Capital Recovery Factor (CRF): (i * (1+i)^n) / ((1+i)^n - 1), atau 1/n jika i = 0.
     */
    public function calculateCrf(float $rate, int $years): float
    {
        $n = max(1, $years);

        if ($rate <= 0.0) {
            return 1.0 / $n;
        }

        $factor = pow(1.0 + $rate, $n);

        return ($rate * $factor) / ($factor - 1.0);
    }

    /**
     * Rumus PV-to-EAC identik untuk Defender dan Challenger:
     * ((P - S / (1+i)^n) * CRF(i, n)) + AOC
     */
    public function calculateEac(
        float $initialValue,
        float $salvageValue,
        float $annualOpex,
        float $rate,
        int $years
    ): float {
        $n = max(1, $years);
        $crf = $this->calculateCrf($rate, $n);
        $pvSalvage = $rate > 0.0
            ? $salvageValue / pow(1.0 + $rate, $n)
            : $salvageValue;

        $eac = (($initialValue - $pvSalvage) * $crf) + $annualOpex;

        return round($eac, 2);
    }

    /**
     * Isi otomatis parameter Defender dari data aset, prediksi MLR terbaru, dan histori OpEx.
     */
    public function prefillDefenderData(Asset $asset): array
    {
        $asset->loadMissing('category');

        $latestPrediction = SalvagePrediction::withoutGlobalScopes()
            ->where('tenant_id', $asset->tenant_id)
            ->where('asset_id', $asset->asset_id)
            ->orderByDesc('salvage_prediction_id')
            ->first();

        $currentValue = $latestPrediction
            ? (float) $latestPrediction->predicted_salvage_value
            : max((float) $asset->book_value, (float) $asset->residual_value);

        $totalOpex = (float) PostAcquisitionCost::withoutGlobalScopes()
            ->where('tenant_id', $asset->tenant_id)
            ->where('asset_id', $asset->asset_id)
            ->where('cost_type', 'opex')
            ->sum('amount');

        $actualMonths = max(1, (int) $asset->acquisition_date->diffInMonths(now()));
        $annualOpex = $totalOpex > 0
            ? round(($totalOpex / $actualMonths) * 12, 2)
            : 0.0;

        $totalLifeMonths = $asset->useful_life_months
            ? max(1, (int) $asset->useful_life_months)
            : max(12, (int) ($asset->category?->useful_life_years ?? 1) * 12);

        $elapsedDepMonths = $asset->depreciations()->withoutGlobalScopes()->count();
        $remainingMonths = max(1, $totalLifeMonths - max($elapsedDepMonths, 0));
        $remainingYears = max(1, (int) ceil($remainingMonths / 12));

        return [
            'defender_current_value'    => round($currentValue, 2),
            'defender_terminal_salvage' => round((float) $asset->residual_value, 2),
            'defender_remaining_years'  => $remainingYears,
            'defender_annual_opex'      => $annualOpex,
            'has_mlr_prediction'        => $latestPrediction !== null,
        ];
    }

    public function determineStatus(float $defenderEac, float $challengerEac): string
    {
        if ($defenderEac > $challengerEac) {
            return 'replace_now';
        }

        if (($challengerEac - $defenderEac) <= (0.10 * $challengerEac)) {
            return 'monitor';
        }

        return 'retain';
    }

    public function evaluateAndStore(array $data, int $userId): ReplacementRecommendation
    {
        $tenantId = auth()->user()?->tenant_id;

        if (! $tenantId) {
            throw new RuntimeException('Tenant aktif tidak terdeteksi.');
        }

        /** @var Asset $asset */
        $asset = Asset::withoutGlobalScopes()
            ->with('category')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->findOrFail($data['asset_id']);

        if ($asset->category && ! $asset->category->is_depreciable) {
            throw ValidationException::withMessages([
                'asset_id' => 'Aset kategori non-depreciable (Tanah) dikecualikan dari analisis penggantian EAC.',
            ]);
        }

        $analysisDate = Carbon::parse($data['analysis_date']);
        $discountRate = round((float) $data['discount_rate'], 4);

        $defCurrent = round((float) $data['defender_current_value'], 2);
        $defSalvage = round((float) $data['defender_terminal_salvage'], 2);
        $defYears = max(1, (int) $data['defender_remaining_years']);
        $defOpex = round((float) $data['defender_annual_opex'], 2);

        $chalCost = round((float) $data['challenger_cost'], 2);
        $chalSalvage = round((float) $data['challenger_salvage'], 2);
        $chalYears = max(1, (int) $data['challenger_life_years']);
        $chalOpex = round((float) $data['challenger_annual_opex'], 2);

        $defenderEac = $this->calculateEac($defCurrent, $defSalvage, $defOpex, $discountRate, $defYears);
        $challengerEac = $this->calculateEac($chalCost, $chalSalvage, $chalOpex, $discountRate, $chalYears);
        $annualSavings = round($defenderEac - $challengerEac, 2);
        $status = $this->determineStatus($defenderEac, $challengerEac);

        $legacyLabel = match ($status) {
            'replace_now' => 'Ganti Aset',
            'monitor'     => 'Pantau Aset',
            default       => 'Pertahankan Aset',
        };

        return ReplacementRecommendation::create([
            'tenant_id'                 => $tenantId,
            'asset_id'                  => $asset->asset_id,
            'forecast_year'             => (int) $analysisDate->year,
            'estimated_salvage_value'   => $defCurrent,
            'eac_value'                 => $defenderEac,
            'recommendation'            => $legacyLabel,
            'analysis_date'             => $analysisDate->toDateString(),
            'discount_rate'             => $discountRate,
            'defender_current_value'    => $defCurrent,
            'defender_terminal_salvage' => $defSalvage,
            'defender_remaining_years'  => $defYears,
            'defender_annual_opex'      => $defOpex,
            'defender_eac'              => $defenderEac,
            'challenger_name'           => trim((string) $data['challenger_name']),
            'challenger_cost'           => $chalCost,
            'challenger_salvage'        => $chalSalvage,
            'challenger_life_years'     => $chalYears,
            'challenger_annual_opex'    => $chalOpex,
            'challenger_eac'            => $challengerEac,
            'annual_savings'            => $annualSavings,
            'recommendation_status'     => $status,
            'notes'                     => $data['notes'] ?? null,
            'created_by'                => $userId,
        ]);
    }
}
