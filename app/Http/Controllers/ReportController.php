<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\Depreciation;
use App\Models\Impairment;
use App\Models\PostAcquisitionCost;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Kartu Aset Tetap — riwayat mutasi lengkap satu aset (Tabel 2.11 & 2.12).
     */
    public function assetCard(Request $request): View
    {
        $tenantId = auth()->user()->tenant_id;

        $assets = Asset::where('tenant_id', $tenantId)
            ->orderBy('asset_code')
            ->get(['asset_id', 'asset_code', 'asset_name', 'category_id', 'acquisition_date', 'acquisition_cost', 'book_value', 'residual_value', 'depreciation_method', 'status']);

        $selectedAssetId = $request->query('asset_id', $assets->first()?->asset_id);
        $asset = $selectedAssetId
            ? Asset::with('category')->where('asset_id', $selectedAssetId)->first()
            : null;

        abort_if($selectedAssetId && ! $asset, 404);

        $timeline = $asset ? $this->buildTimeline($asset) : null;

        return view('reports.asset-card', [
            'assets'    => $assets,
            'asset'     => $asset,
            'rows'      => $timeline['rows'] ?? collect(),
            'summary'   => $timeline['summary'] ?? null,
            'identity'  => $asset ? $this->buildIdentity($asset, $timeline['summary']) : null,
        ]);
    }

    /**
     * Export Kartu Aset Tetap ke CSV (kompatibel Excel).
     */
    public function exportAssetCardCsv(Request $request): StreamedResponse
    {
        $asset = Asset::with('category')
            ->where('asset_id', $request->query('asset_id'))
            ->firstOrFail();

        $timeline = $this->buildTimeline($asset);
        $identity = $this->buildIdentity($asset, $timeline['summary']);
        $filename = 'kartu-aset-' . preg_replace('/[^A-Za-z0-9\-_]/', '', $asset->asset_code) . '.csv';

        return response()->streamDownload(function () use ($asset, $identity, $timeline) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar Excel membaca karakter Rupiah & en-dash dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['KARTU ASET TETAP']);
            fputcsv($handle, ['Kode Aset', $identity['asset_code']]);
            fputcsv($handle, ['Nama Aset', $identity['asset_name']]);
            fputcsv($handle, ['Kategori', $identity['category_name']]);
            fputcsv($handle, ['Lokasi Aset', $identity['location']]);
            fputcsv($handle, ['Tanggal Perolehan', $identity['acquisition_date']]);
            fputcsv($handle, ['Metode Penyusutan', $identity['method_label']]);
            fputcsv($handle, ['Masa Manfaat', $identity['useful_life_label']]);
            fputcsv($handle, ['Nilai Perolehan (Rp)', $identity['acquisition_cost']]);
            fputcsv($handle, ['Nilai Residu (Rp)', $identity['residual_value']]);
            fputcsv($handle, ['Estimasi Beban / Bulan (Rp)', $identity['monthly_estimate']]);
            fputcsv($handle, []);
            fputcsv($handle, [
                'PERIODE',
                'TRANSAKSI / KETERANGAN',
                'BEBAN PENYUSUTAN (RP)',
                'AKUMULASI PENYUSUTAN (RP)',
                'AKUMULASI IMPAIRMENT (RP)',
                'NILAI BUKU NETTO (RP)',
            ]);

            foreach ($timeline['rows'] as $row) {
                fputcsv($handle, [
                    $row['period'],
                    $row['description'],
                    number_format($row['depreciation_amount'], 2, ',', '.'),
                    number_format($row['accumulated_depreciation'], 2, ',', '.'),
                    number_format($row['accumulated_impairment'], 2, ',', '.'),
                    number_format($row['net_book_value'], 2, ',', '.'),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['SALDO AKHIR']);
            fputcsv($handle, ['Total Akumulasi Penyusutan (Rp)', number_format($timeline['summary']['accumulated_depreciation'], 2, ',', '.')]);
            fputcsv($handle, ['Total Akumulasi Impairment (Rp)', number_format($timeline['summary']['accumulated_impairment'], 2, ',', '.')]);
            fputcsv($handle, ['Nilai Buku Netto Akhir (Rp)', number_format($timeline['summary']['net_book_value'], 2, ',', '.')]);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Gabungkan seluruh siklus hidup aset menjadi satu timeline kronologis
     * beserta saldo berjalan (akumulasi penyusutan, impairment, nilai buku netto).
     */
    private function buildTimeline(Asset $asset): array
    {
        $acquisitionCost = (float) $asset->acquisition_cost;
        $events = collect();

        // 1. Perolehan Awal
        $events->push([
            'sort_date'  => $asset->acquisition_date->copy()->startOfDay(),
            'priority'   => 0,
            'period'     => $asset->acquisition_date->format('Y-m'),
            'description' => 'Perolehan Awal Aset',
            'type'       => 'acquisition',
            'cash_out'   => 0.0,
            'depreciation_amount' => 0.0,
            'accumulated_depreciation_value' => null,
            'accumulated_impairment_delta'   => null,
        ]);

        // 2. Kapitalisasi Biaya Pasca-Perolehan (CAPEX menambah nilai perolehan)
        if (Schema::hasTable('post_acquisition_costs')) {
            PostAcquisitionCost::where('asset_id', $asset->asset_id)
                ->whereIn('cost_type', ['CAPITAL_EXPENDITURE', 'CAPEX', 'capex'])
                ->orderBy('post_acquisition_id')
                ->get()
                ->each(function (PostAcquisitionCost $cost) use ($events, $asset) {
                    $date = $cost->created_at ?? $asset->acquisition_date;

                    $events->push([
                        'sort_date'  => $date->copy(),
                        'priority'   => 1,
                        'period'     => $date->format('Y-m'),
                        'description' => 'Kapitalisasi Biaya: ' . ($cost->description ?: 'Biaya Pasca-Perolehan'),
                        'type'       => 'capex',
                        'cash_out'   => (float) $cost->amount,
                        'depreciation_amount' => 0.0,
                        'accumulated_depreciation_value' => null,
                        'accumulated_impairment_delta'   => null,
                    ]);
                });
        }

        // 3. Penyusutan Periodik
        if (Schema::hasTable('depreciations')) {
            Depreciation::where('asset_id', $asset->asset_id)
                ->orderBy('period')
                ->get()
                ->each(function (Depreciation $dep) use ($events) {
                    $date = Carbon::createFromFormat('Y-m', $dep->period)->endOfMonth();

                    $events->push([
                        'sort_date'  => $date->copy(),
                        'priority'   => 3,
                        'period'     => $dep->period,
                        'description' => null, // diisi urutan bulan saat rekonsiliasi saldo
                        'type'       => 'depreciation',
                        'cash_out'   => 0.0,
                        'depreciation_amount' => (float) $dep->depreciation_amount,
                        'accumulated_depreciation_value' => (float) $dep->accumulated_depreciation,
                        'accumulated_impairment_delta'   => null,
                    ]);
                });
        }

        // 4. Pengujian & Pembalikan Impairment (PSAK 48)
        if (Schema::hasTable('impairments')) {
            Impairment::where('asset_id', $asset->asset_id)
                ->orderBy('assessment_date')
                ->get()
                ->each(function (Impairment $imp) use ($events) {
                    $loss = (float) $imp->impairment_loss;

                    $events->push([
                        'sort_date'  => $imp->assessment_date->copy()->startOfDay(),
                        'priority'   => 2,
                        'period'     => $imp->assessment_date->format('Y-m'),
                        'description' => $loss < 0
                            ? 'Pembalikan Kerugian Impairment'
                            : 'Pengujian Impairment (PSAK 48)',
                        'type'       => 'impairment',
                        'cash_out'   => 0.0,
                        'depreciation_amount' => 0.0,
                        'accumulated_depreciation_value' => null,
                        'accumulated_impairment_delta'   => $loss,
                    ]);
                });
        }

        // 5. Pelepasan Aset (Disposal)
        if (Schema::hasTable('asset_disposals')) {
            AssetDisposal::where('asset_id', $asset->asset_id)
                ->orderBy('disposal_date')
                ->get()
                ->each(function (AssetDisposal $disposal) use ($events) {
                    $events->push([
                        'sort_date'  => $disposal->disposal_date->copy()->startOfDay(),
                        'priority'   => 4,
                        'period'     => $disposal->disposal_date->format('Y-m'),
                        'description' => 'Pelepasan Aset (Disposal)',
                        'type'       => 'disposal',
                        'cash_out'   => 0.0,
                        'depreciation_amount' => 0.0,
                        'accumulated_depreciation_value' => null,
                        'accumulated_impairment_delta'   => null,
                    ]);
                });
        }

        $events = $events
            ->sortBy([
                ['sort_date', 'asc'],
                ['priority', 'asc'],
            ])
            ->values();

        $rows = [];
        $accumulatedDepreciation = 0.0;
        $accumulatedImpairment = 0.0;
        $capitalizedCost = 0.0;
        $monthCounter = 0;

        foreach ($events as $event) {
            switch ($event['type']) {
                case 'capex':
                    $capitalizedCost += $event['cash_out'];
                    break;

                case 'impairment':
                    $accumulatedImpairment += (float) $event['accumulated_impairment_delta'];
                    break;

                case 'depreciation':
                    $monthCounter++;
                    $accumulatedDepreciation = max(
                        $accumulatedDepreciation,
                        (float) $event['accumulated_depreciation_value']
                    );
                    $event['description'] = 'Penyusutan Bulan ke-' . $monthCounter;
                    break;
            }

            $netBookValue = $event['type'] === 'disposal'
                ? 0.0
                : max(0.0, $acquisitionCost + $capitalizedCost - $accumulatedDepreciation - $accumulatedImpairment);

            $rows[] = [
                'period'                   => $event['period'],
                'description'             => $event['description'],
                'depreciation_amount'     => round($event['depreciation_amount'], 2),
                'accumulated_depreciation' => round($accumulatedDepreciation, 2),
                'accumulated_impairment'  => round($accumulatedImpairment, 2),
                'net_book_value'          => round($netBookValue, 2),
                'is_disposal'             => $event['type'] === 'disposal',
            ];
        }

        $lastRow = end($rows) ?: null;

        return [
            'rows'    => $rows,
            'summary' => [
                'accumulated_depreciation' => $lastRow['accumulated_depreciation'] ?? 0.0,
                'accumulated_impairment'   => $lastRow['accumulated_impairment'] ?? 0.0,
                'net_book_value'           => $lastRow['net_book_value'] ?? 0.0,
                'capitalized_cost'         => round($capitalizedCost, 2),
            ],
        ];
    }

    /**
     * Metadata identitas aset untuk Card 1 (Tabel 2.11).
     */
    private function buildIdentity(Asset $asset, array $summary): array
    {
        $category = $asset->category;
        $isDepreciable = (bool) ($category?->is_depreciable ?? false);
        $method = $asset->depreciation_method ?? $category?->depreciation_method;
        $years = (int) ($category?->useful_life_years ?? 0);
        $costBasis = (float) $asset->acquisition_cost + (float) ($summary['capitalized_cost'] ?? 0);
        $months = $years * 12;

        $methodLabel = match (true) {
            ! $isDepreciable => 'Tidak Disusutkan (Non-Depreciable)',
            $method === 'declining_balance' => 'Saldo Menurun Ganda (Declining-Balance)',
            default => 'Garis Lurus (Straight-Line)',
        };

        $monthlyEstimate = ($isDepreciable && $months > 0)
            ? max(0.0, ($costBasis - (float) $asset->residual_value) / $months)
            : 0.0;

        return [
            'asset_code'          => $asset->asset_code,
            'asset_name'          => $asset->asset_name,
            'category_name'       => $category?->category_name ?? '—',
            'location'            => $asset->getAttribute('location') ?: '—',
            'acquisition_date'    => $asset->acquisition_date->locale('id')->translatedFormat('d F Y'),
            'method_label'        => $methodLabel,
            'useful_life_label'   => $isDepreciable
                ? "{$years} Tahun (" . ($months) . ' Bulan)'
                : '— (Tidak Disusutkan)',
            'acquisition_cost'    => (float) $asset->acquisition_cost,
            'residual_value'      => (float) $asset->residual_value,
            'monthly_estimate'    => round($monthlyEstimate, 2),
        ];
    }
}
