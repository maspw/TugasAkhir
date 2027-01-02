<?php

namespace App\Http\Controllers;

use App\Exceptions\LegacyAssetImportException;
use App\Http\Requests\ImportLegacyAssetsRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Services\LegacyAssetImportService;
use App\Support\Xlsx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LegacyAssetImportController extends Controller
{
    public function __construct(
        private readonly LegacyAssetImportService $importService
    ) {}

    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $legacyCount = Asset::where('tenant_id', $tenantId)
            ->whereNull('acquisition_item_id')
            ->count();

        $legacyValue = (float) Asset::where('tenant_id', $tenantId)
            ->whereNull('acquisition_item_id')
            ->sum('acquisition_cost');

        $recentImports = Asset::with('category:category_id,category_code,category_name')
            ->where('tenant_id', $tenantId)
            ->whereNull('acquisition_item_id')
            ->orderByDesc('asset_id')
            ->limit(10)
            ->get();

        $categories = AssetCategory::where('tenant_id', $tenantId)
            ->orderBy('category_code')
            ->get(['category_id', 'category_code', 'category_name', 'is_depreciable', 'depreciation_method']);

        return view('assets.import', compact(
            'legacyCount',
            'legacyValue',
            'recentImports',
            'categories'
        ));
    }

    public function store(ImportLegacyAssetsRequest $request): RedirectResponse
    {
        try {
            $result = $this->importService->import(
                $request->file('file'),
                auth()->user()->tenant_id
            );
        } catch (LegacyAssetImportException $e) {
            return back()->withErrors(['file' => $e->errors()]);
        } catch (Throwable $e) {
            return back()->withErrors(['file' => 'Impor gagal: ' . $e->getMessage()]);
        }

        $journalRef = $result['journal']?->no_ref;

        return redirect()
            ->route('assets.import.index')
            ->with('success', sprintf(
                'Berhasil mengimpor %d aset lama senilai Rp %s%s. Tidak ada jurnal ACQ yang dibuat.',
                $result['count'],
                number_format($result['total_cost_cents'] / 100, 2, ',', '.'),
                $journalRef ? " (Jurnal Saldo Awal: {$journalRef})" : ''
            ));
    }

    public function template(Request $request, string $format): StreamedResponse|BinaryFileResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $rows = $this->importService->templateRows($tenantId);

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $output = fopen('php://output', 'wb');
                fwrite($output, "\xEF\xBB\xBF");

                foreach ($rows as $row) {
                    fputcsv($output, $row, ',', '"', '');
                }

                fclose($output);
            }, 'template-impor-aset-lama.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'legacy-assets-');
        Xlsx::write($path, [
            ['name' => 'Aset Lama', 'rows' => $rows],
            ['name' => 'Referensi', 'rows' => $this->importService->categoryReferenceRows($tenantId)],
        ]);

        return response()
            ->download($path, 'template-impor-aset-lama.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}
