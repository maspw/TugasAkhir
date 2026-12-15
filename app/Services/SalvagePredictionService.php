<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\PostAcquisitionCost;
use App\Models\SalvagePrediction;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

class SalvagePredictionService
{
    private const MIN_HISTORICAL_SAMPLES = 6;
    private const RIDGE_LAMBDA = 1e-6;

    /**
     * Ekstrak dataset latih milik tenant aktif dan latih model Multiple Linear Regression (OLS).
     */
    public function trainModel(int $tenantId): array
    {
        $disposals = AssetDisposal::withoutGlobalScopes()
            ->with(['asset.category'])
            ->where('tenant_id', $tenantId)
            ->whereIn('disposal_type', ['sale', 'trade_in'])
            ->get();

        $opexByAsset = PostAcquisitionCost::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('cost_type', 'opex')
            ->selectRaw('asset_id, SUM(amount) as total_opex')
            ->groupBy('asset_id')
            ->pluck('total_opex', 'asset_id');

        $samples = [];
        foreach ($disposals as $disp) {
            if (! $disp->asset) {
                continue;
            }

            $x1 = (float) ($disp->acquisition_cost_snapshot > 0 ? $disp->acquisition_cost_snapshot : $disp->asset->acquisition_cost);
            $x2 = max(1, (int) $disp->asset->acquisition_date->diffInMonths($disp->disposal_date));
            $x3 = (float) ($opexByAsset[$disp->asset_id] ?? 0.0);
            $x4 = (float) $disp->accumulated_impairment_snapshot;
            $y = (float) $disp->proceeds_amount;

            $samples[] = ['x' => [1.0, $x1, (float) $x2, $x3, $x4], 'y' => $y];
        }

        $historicalCount = count($samples);
        $modelSource = $historicalCount >= self::MIN_HISTORICAL_SAMPLES
            ? 'historical_ols'
            : 'hybrid_benchmark';

        if ($modelSource === 'hybrid_benchmark') {
            $samples = array_merge($samples, $this->buildSyntheticBenchmarks($tenantId));
        }

        $n = count($samples);
        $p = 5; // beta_0 .. beta_4

        // Bentuk matriks X^T * X (5x5) dan vektor X^T * y (5x1)
        $xtx = array_fill(0, $p, array_fill(0, $p, 0.0));
        $xty = array_fill(0, $p, 0.0);

        foreach ($samples as $row) {
            $x = $row['x'];
            $y = $row['y'];
            for ($i = 0; $i < $p; $i++) {
                $xty[$i] += $x[$i] * $y;
                for ($j = 0; $j < $p; $j++) {
                    $xtx[$i][$j] += $x[$i] * $x[$j];
                }
            }
        }

        // Ridge damping kecil pada koefisien non-intersep agar stabil terhadap kolinearitas
        for ($i = 1; $i < $p; $i++) {
            $xtx[$i][$i] += self::RIDGE_LAMBDA;
        }

        $beta = $this->solveGaussian($xtx, $xty);

        // Hitung R^2 dan RMSE dari residual data latih
        $meanY = array_sum(array_column($samples, 'y')) / max(1, $n);
        $sse = 0.0;
        $sst = 0.0;

        foreach ($samples as $row) {
            $x = $row['x'];
            $y = $row['y'];
            $yHat = 0.0;
            for ($i = 0; $i < $p; $i++) {
                $yHat += $beta[$i] * $x[$i];
            }
            $sse += ($y - $yHat) ** 2;
            $sst += ($y - $meanY) ** 2;
        }

        $rSquared = $sst > 1e-12
            ? max(0.0, min(1.0, 1.0 - ($sse / $sst)))
            : 1.0;
        $rmse = sqrt($sse / max(1, $n));

        return [
            'coefficients' => [
                'beta_0' => round($beta[0], 6),
                'beta_1' => round($beta[1], 6),
                'beta_2' => round($beta[2], 6),
                'beta_3' => round($beta[3], 6),
                'beta_4' => round($beta[4], 6),
            ],
            'r_squared'    => round($rSquared, 4),
            'rmse'         => round($rmse, 2),
            'sample_size'  => $n,
            'model_source' => $modelSource,
        ];
    }

    /**
     * Jalankan prediksi nilai jual untuk 1 aset aktif pada tanggal proyeksi tertentu.
     */
    public function predictForAsset(
        Asset $asset,
        Carbon|string $predictionDate,
        int $userId,
        ?array $trainedModel = null
    ): SalvagePrediction {
        $targetDate = $predictionDate instanceof Carbon
            ? $predictionDate->copy()
            : Carbon::parse($predictionDate);

        $model = $trainedModel ?? $this->trainModel((int) $asset->tenant_id);
        $c = $model['coefficients'];

        $x1 = (float) $asset->acquisition_cost;
        $x2 = max(1, (int) $asset->acquisition_date->diffInMonths($targetDate));
        $x3 = (float) PostAcquisitionCost::withoutGlobalScopes()
            ->where('tenant_id', $asset->tenant_id)
            ->where('asset_id', $asset->asset_id)
            ->where('cost_type', 'opex')
            ->sum('amount');
        $x4 = (float) $asset->accumulated_impairment;

        $rawPrediction = $c['beta_0']
            + ($c['beta_1'] * $x1)
            + ($c['beta_2'] * $x2)
            + ($c['beta_3'] * $x3)
            + ($c['beta_4'] * $x4);

        $predicted = round(max(0.0, min($rawPrediction, $x1)), 2);

        return SalvagePrediction::create([
            'tenant_id'               => $asset->tenant_id,
            'asset_id'                => $asset->asset_id,
            'prediction_date'         => $targetDate->toDateString(),
            'age_months_projected'    => $x2,
            'acquisition_cost_input'  => round($x1, 2),
            'cumulative_opex_input'   => round($x3, 2),
            'net_impairment_input'    => round($x4, 2),
            'predicted_salvage_value' => $predicted,
            'r_squared'               => $model['r_squared'],
            'rmse'                    => $model['rmse'],
            'sample_size'             => $model['sample_size'],
            'model_source'            => $model['model_source'],
            'coefficients_json'       => $c,
            'created_by'              => $userId,
        ]);
    }

    /**
     * Jalankan prediksi untuk seluruh aset aktif milik tenant.
     */
    public function predictAllActive(int $tenantId, Carbon|string $predictionDate, int $userId): Collection
    {
        $assets = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('asset_code')
            ->get();

        if ($assets->isEmpty()) {
            return collect();
        }

        $model = $this->trainModel($tenantId);

        return $assets->map(
            fn (Asset $asset) => $this->predictForAsset($asset, $predictionDate, $userId, $model)
        );
    }

    /**
     * Data benchmark sintetis untuk cold-start (< 6 disposal nyata) berbasis pola penyusutan realistis.
     */
    private function buildSyntheticBenchmarks(int $tenantId): array
    {
        $avgCost = (float) Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->avg('acquisition_cost');

        $base = $avgCost > 0 ? $avgCost : 50000000.0;

        $profiles = [
            [$base * 0.5, 12, $base * 0.02, 0.0,          $base * 0.5 * 0.72],
            [$base * 0.8, 24, $base * 0.05, $base * 0.04, $base * 0.8 * 0.55],
            [$base * 1.0, 36, $base * 0.08, 0.0,          $base * 1.0 * 0.42],
            [$base * 1.2, 48, $base * 0.12, $base * 0.08, $base * 1.2 * 0.28],
            [$base * 1.5, 18, $base * 0.04, $base * 0.02, $base * 1.5 * 0.65],
            [$base * 2.0, 60, $base * 0.15, $base * 0.10, $base * 2.0 * 0.18],
            [$base * 0.6, 42, $base * 0.09, $base * 0.05, $base * 0.6 * 0.30],
            [$base * 1.8, 30, $base * 0.06, 0.0,          $base * 1.8 * 0.52],
        ];

        return array_map(
            fn (array $p) => [
                'x' => [1.0, (float) $p[0], (float) $p[1], (float) $p[2], (float) $p[3]],
                'y' => (float) $p[4],
            ],
            $profiles
        );
    }

    /**
     * Gaussian Elimination with Partial Pivoting untuk menyelesaikan A * beta = b.
     */
    private function solveGaussian(array $A, array $b): array
    {
        $n = count($b);

        for ($i = 0; $i < $n; $i++) {
            // Partial pivoting: cari baris dengan nilai absolut terbesar pada kolom $i
            $maxRow = $i;
            $maxVal = abs($A[$i][$i]);
            for ($k = $i + 1; $k < $n; $k++) {
                if (abs($A[$k][$i]) > $maxVal) {
                    $maxVal = abs($A[$k][$i]);
                    $maxRow = $k;
                }
            }

            if ($maxRow !== $i) {
                [$A[$i], $A[$maxRow]] = [$A[$maxRow], $A[$i]];
                [$b[$i], $b[$maxRow]] = [$b[$maxRow], $b[$i]];
            }

            if (abs($A[$i][$i]) < 1e-12) {
                throw new RuntimeException('Matriks OLS singular dan tidak dapat diinversi.');
            }

            for ($k = $i + 1; $k < $n; $k++) {
                $factor = $A[$k][$i] / $A[$i][$i];
                for ($j = $i; $j < $n; $j++) {
                    $A[$k][$j] -= $factor * $A[$i][$j];
                }
                $b[$k] -= $factor * $b[$i];
            }
        }

        // Back substitution
        $x = array_fill(0, $n, 0.0);
        for ($i = $n - 1; $i >= 0; $i--) {
            $sum = $b[$i];
            for ($j = $i + 1; $j < $n; $j++) {
                $sum -= $A[$i][$j] * $x[$j];
            }
            $x[$i] = $sum / $A[$i][$i];
        }

        return $x;
    }
}
