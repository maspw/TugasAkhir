<?php

namespace App\Http\Controllers;

use App\Models\AcquisitionItem;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDisposal;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\Impairment;
use App\Models\ImpairmentReversal;
use App\Models\JournalEntry;
use App\Models\PostAcquisitionCost;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Laporan Manajemen — Stok Barang Akuisisi yang Belum Dikonversi.
     */
    public function unconvertedItems(Request $request): View
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'item_type'   => ['nullable', Rule::in(['fixed_asset', 'consumable'])],
        ]);

        $tenantId = (int) auth()->user()->tenant_id;
        $categoryFilter = $filters['category_id'] ?? null;
        $itemTypeFilter = $filters['item_type'] ?? null;

        $categories = AssetCategory::orderBy('category_name')
            ->get(['category_id', 'category_code', 'category_name']);

        $items = $this->queryUnconvertedItems($tenantId, $categoryFilter, $itemTypeFilter);

        // Hitung juga total seluruh item belum dikonversi milik tenant untuk tie-out COA 1-2105
        $allUnconverted = ($categoryFilter || $itemTypeFilter)
            ? $this->queryUnconvertedItems($tenantId, null, null)
            : $items;

        $totalRows = $items->count();
        $totalRemainingUnits = (int) $items->sum('remaining_qty');
        $totalRemainingValue = round((float) $items->sum('remaining_value'), 2);

        $fixedAssetClearingValue = round(
            (float) $allUnconverted->where('item_type', 'fixed_asset')->sum('remaining_value'),
            2
        );

        $clearingLedgerBalance = $this->calculateClearingAccountBalance($tenantId);

        $kpis = [
            'total_rows'                 => $totalRows,
            'total_remaining_units'      => $totalRemainingUnits,
            'total_remaining_value'      => $totalRemainingValue,
            'fixed_asset_clearing_value' => $fixedAssetClearingValue,
            'clearing_ledger_balance'    => $clearingLedgerBalance,
            'is_reconciled'              => abs($fixedAssetClearingValue - $clearingLedgerBalance) < 0.01,
        ];

        return view('reports.unconverted-items', [
            'items'          => $items,
            'categories'     => $categories,
            'categoryFilter' => $categoryFilter,
            'itemTypeFilter' => $itemTypeFilter,
            'kpis'           => $kpis,
        ]);
    }

    /**
     * Export Laporan Barang Belum Dikonversi ke CSV.
     */
    public function exportUnconvertedItemsCsv(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'item_type'   => ['nullable', Rule::in(['fixed_asset', 'consumable'])],
        ]);

        $tenantId = (int) auth()->user()->tenant_id;
        $categoryFilter = $filters['category_id'] ?? null;
        $itemTypeFilter = $filters['item_type'] ?? null;

        $items = $this->queryUnconvertedItems($tenantId, $categoryFilter, $itemTypeFilter);
        $filename = 'laporan-stok-belum-dikonversi-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['LAPORAN MANAJEMEN - STOK BARANG BELUM DIKONVERSI']);
            fputcsv($handle, ['Tanggal Cetak', now()->format('Y-m-d H:i')]);
            fputcsv($handle, []);
            fputcsv($handle, [
                'KODE ACQ',
                'TANGGAL AKUISISI',
                'VENDOR',
                'NO. FAKTUR VENDOR',
                'NAMA BARANG',
                'TIPE ITEM',
                'KATEGORI',
                'QTY BELI',
                'SUDAH DIKONVERSI',
                'SISA DI GUDANG',
                'HARGA SATUAN (RP)',
                'TOTAL NILAI SISA (RP)',
            ]);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item->acquisition_code,
                    Carbon::parse($item->acquisition_date)->format('Y-m-d'),
                    $item->vendor_name,
                    $item->invoice_no ?? '-',
                    $item->item_name,
                    $item->item_type === 'fixed_asset' ? 'Aset Tetap' : 'Consumable',
                    $item->category_name ? "[{$item->category_code}] {$item->category_name}" : '-',
                    (int) $item->quantity,
                    (int) $item->converted_qty,
                    (int) $item->remaining_qty,
                    number_format((float) $item->unit_cost, 2, ',', '.'),
                    number_format((float) $item->remaining_value, 2, ',', '.'),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                'TOTAL',
                '',
                '',
                '',
                '',
                '',
                '',
                (int) $items->sum('quantity'),
                (int) $items->sum('converted_qty'),
                (int) $items->sum('remaining_qty'),
                '',
                number_format((float) $items->sum('remaining_value'), 2, ',', '.'),
            ]);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Kartu Aset Tetap — riwayat mutasi lengkap satu aset (Tabel 2.11 & 2.12).
     */
    public function assetCard(Request $request): View|RedirectResponse
    {
        try {
            $filters = $request->validate([
                'category_id' => ['nullable', 'integer'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            ], [
                'start_date.date' => 'Tanggal mulai tidak valid.',
                'end_date.date' => 'Tanggal akhir tidak valid.',
                'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            ]);
        } catch (ValidationException $e) {
            return redirect()
                ->route('reports.asset-card')
                ->withErrors($e->errors())
                ->withInput($request->only(['category_id', 'asset_id', 'start_date', 'end_date']));
        }

        $categoryFilter = $filters['category_id'] ?? null;
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;

        $tenantId = auth()->user()->tenant_id;

        $categories = AssetCategory::orderBy('category_name')
            ->get(['category_id', 'category_code', 'category_name']);

        // Dropdown unit aset mengikuti kategori terpilih (isolasinya tetap lewat tenant scope).
        $assets = Asset::with('category:category_id,category_code,category_name')
            ->where('tenant_id', $tenantId)
            ->when($categoryFilter, fn ($query) => $query->where('category_id', $categoryFilter))
            ->orderBy('category_id')
            ->orderBy('asset_code')
            ->get([
                'asset_id',
                'asset_code',
                'asset_name',
                'category_id',
                'acquisition_date',
                'conversion_date',
                'acquisition_cost',
                'book_value',
                'residual_value',
                'depreciation_method',
                'status',
            ]);

        // Kelompokkan opsi aset per kategori untuk <optgroup> ketika filter kategori tidak aktif
        $groupedAssets = $assets
            ->groupBy(function (Asset $item): string {
                if ($item->category) {
                    return "[{$item->category->category_code}] {$item->category->category_name}";
                }

                return 'Tanpa Kategori';
            })
            ->sortKeys();

        $selectedAssetId = $request->query('asset_id');
        $asset = $selectedAssetId
            ? Asset::with(['category', 'acquisitionItem.acquisition'])->where('asset_id', $selectedAssetId)->first()
            : null;

        abort_if($selectedAssetId && ! $asset, 404);

        // asset_id lama tidak cocok dengan kategori terpilih -> reset ke aset pertama kategori tersebut.
        if ($asset && $categoryFilter && (string) $asset->category_id !== (string) $categoryFilter) {
            $asset = null;
        }

        if (! $asset && $assets->isNotEmpty()) {
            $asset = Asset::with(['category', 'acquisitionItem.acquisition'])
                ->where('asset_id', $assets->first()->asset_id)
                ->first();
        }

        $timeline = $asset ? $this->buildTimeline($asset) : null;

        // Saldo berjalan dihitung dari seluruh riwayat, baru kemudian disaring tanggal tampil.
        $rows = $timeline
            ? $this->filterHistoryByDate($timeline['rows'], $startDate, $endDate)
            : [];
        $opening = $timeline
            ? $this->openingBalanceBefore($timeline['rows'], $startDate)
            : null;
        $summary = $timeline ? $this->summaryAfterFilter($rows, $opening) : null;

        return view('reports.asset-card', [
            'categories'     => $categories,
            'assets'         => $assets,
            'groupedAssets'  => $groupedAssets,
            'asset'          => $asset,
            'rows'           => $rows,
            'opening'        => $opening,
            'summary'        => $summary,
            'identity'       => $asset ? $this->buildIdentity($asset) : null,
            'categoryFilter' => $categoryFilter,
            'startDate'      => $startDate,
            'endDate'        => $endDate,
        ]);
    }

    /**
     * Export Kartu Aset Tetap ke CSV (kompatibel Excel).
     */
    public function exportAssetCardCsv(Request $request): StreamedResponse|RedirectResponse
    {
        try {
            $filters = $request->validate([
                'category_id' => ['nullable', 'integer'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            ], [
                'start_date.date' => 'Tanggal mulai tidak valid.',
                'end_date.date' => 'Tanggal akhir tidak valid.',
                'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            ]);
        } catch (ValidationException $e) {
            return redirect()
                ->route('reports.asset-card', array_filter([
                    'category_id' => $request->query('category_id'),
                    'asset_id' => $request->query('asset_id'),
                ]))
                ->withErrors($e->errors());
        }

        $asset = Asset::with(['category', 'acquisitionItem.acquisition'])
            ->where('asset_id', $request->query('asset_id'))
            ->firstOrFail();

        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;

        $timeline = $this->buildTimeline($asset);
        $rows = $this->filterHistoryByDate($timeline['rows'], $startDate, $endDate);
        $opening = $this->openingBalanceBefore($timeline['rows'], $startDate);
        $summary = $this->summaryAfterFilter($rows, $opening);
        $identity = $this->buildIdentity($asset);
        $filename = 'kartu-aset-'.preg_replace('/[^A-Za-z0-9\-_]/', '', $asset->asset_code).'.csv';

        return response()->streamDownload(function () use ($identity, $rows, $opening, $summary, $startDate, $endDate) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar Excel membaca karakter Rupiah & en-dash dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['KARTU ASET TETAP']);
            fputcsv($handle, ['Kode Aset', $identity['asset_code']]);
            fputcsv($handle, ['Nama Aset', $identity['asset_name']]);
            fputcsv($handle, ['Kategori', $identity['category_name']]);
            fputcsv($handle, ['Kode Akuisisi (ACQ)', $identity['acquisition_code']]);
            fputcsv($handle, ['Lokasi Aset', $identity['location']]);
            fputcsv($handle, ['Tanggal Perolehan', $identity['acquisition_date']]);
            fputcsv($handle, ['Tanggal Konversi', $identity['conversion_date']]);
            fputcsv($handle, ['Metode Penyusutan', $identity['method_label']]);
            fputcsv($handle, ['Masa Manfaat', $identity['useful_life_label']]);
            fputcsv($handle, ['Riwayat Frekuensi Penyusutan', $identity['frequency_label']]);
            fputcsv($handle, ['Nilai Perolehan (Rp)', $identity['acquisition_cost']]);
            fputcsv($handle, ['Nilai Residu (Rp)', $identity['residual_value']]);
            fputcsv($handle, ['Estimasi Beban Bulan Berikutnya (Rp)', $identity['monthly_estimate']]);

            if ($startDate || $endDate) {
                fputcsv($handle, ['Periode Laporan', ($startDate ?: 'Awal').' s/d '.($endDate ?: 'Akhir')]);
            }

            // Saldo awal = akumulasi seluruh mutasi sebelum start_date (tidak reset ke 0).
            if ($startDate) {
                fputcsv($handle, []);
                fputcsv($handle, ['SALDO AWAL SEBELUM '.$startDate]);
                fputcsv($handle, ['Harga Perolehan (Rp)', number_format($opening['acquisition_cost'], 2, ',', '.')]);
                fputcsv($handle, ['Akumulasi Penyusutan (Rp)', number_format($opening['accumulated_depreciation'], 2, ',', '.')]);
                fputcsv($handle, ['Akumulasi Impairment (Rp)', number_format($opening['accumulated_impairment'], 2, ',', '.')]);
                fputcsv($handle, ['Nilai Buku (Rp)', number_format($opening['net_book_value'], 2, ',', '.')]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                'PERIODE',
                'URUTAN PENYUSUTAN',
                'TRANSAKSI / KETERANGAN',
                'BEBAN PENYUSUTAN (RP)',
                'AKUMULASI PENYUSUTAN (RP)',
                'AKUMULASI IMPAIRMENT (RP)',
                'NILAI BUKU NETTO (RP)',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['period'],
                    $row['depreciation_sequence'] ? 'Ke-' . $row['depreciation_sequence'] : '-',
                    $row['description'],
                    number_format($row['depreciation_amount'], 2, ',', '.'),
                    number_format($row['accumulated_depreciation'], 2, ',', '.'),
                    number_format($row['accumulated_impairment'], 2, ',', '.'),
                    number_format($row['net_book_value'], 2, ',', '.'),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['SALDO AKHIR']);
            fputcsv($handle, ['Total Akumulasi Penyusutan (Rp)', number_format($summary['accumulated_depreciation'], 2, ',', '.')]);
            fputcsv($handle, ['Total Akumulasi Impairment (Rp)', number_format($summary['accumulated_impairment'], 2, ',', '.')]);
            fputcsv($handle, ['Nilai Buku Netto Akhir (Rp)', number_format($summary['net_book_value'], 2, ',', '.')]);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Query daftar acquisition_items yang belum dikonversi penuh milik tenant aktif.
     */
    private function queryUnconvertedItems(int $tenantId, ?int $categoryId, ?string $itemType): Collection
    {
        return AcquisitionItem::query()
            ->join('acquisitions', 'acquisitions.acquisition_id', '=', 'acquisition_items.acquisition_id')
            ->leftJoin('asset_categories', 'asset_categories.category_id', '=', 'acquisition_items.category_id')
            ->where('acquisitions.tenant_id', $tenantId)
            ->whereColumn('acquisition_items.converted_qty', '<', 'acquisition_items.quantity')
            ->when($categoryId, fn ($q) => $q->where('acquisition_items.category_id', $categoryId))
            ->when($itemType, fn ($q) => $q->where('acquisition_items.item_type', $itemType))
            ->orderBy('acquisitions.acquisition_date')
            ->orderBy('acquisitions.acquisition_id')
            ->orderBy('acquisition_items.acquisition_item_id')
            ->get([
                'acquisition_items.acquisition_item_id',
                'acquisition_items.acquisition_id',
                'acquisition_items.item_type',
                'acquisition_items.item_name',
                'acquisition_items.category_id',
                'acquisition_items.quantity',
                'acquisition_items.converted_qty',
                'acquisition_items.unit_cost',
                'acquisitions.acquisition_code',
                'acquisitions.invoice_no',
                'acquisitions.vendor_name',
                'acquisitions.acquisition_date',
                'asset_categories.category_code',
                'asset_categories.category_name',
            ])
            ->map(function ($row) {
                $remainingQty = max(0, (int) $row->quantity - (int) $row->converted_qty);
                $row->remaining_qty = $remainingQty;
                $row->remaining_value = round($remainingQty * (float) $row->unit_cost, 2);

                return $row;
            });
    }

    /**
     * Hitung saldo buku besar akun perantara 1-2105 (Debit - Kredit) untuk rekonsiliasi.
     */
    private function calculateClearingAccountBalance(int $tenantId): float
    {
        $account = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('account_code', config('accounting.accounts.unconverted_asset'))
            ->first();

        if (! $account) {
            return 0.0;
        }

        $totals = JournalEntry::query()
            ->join('journal_headers', 'journal_entries.journal_id', '=', 'journal_headers.journal_id')
            ->where('journal_headers.tenant_id', $tenantId)
            ->where('journal_entries.account_id', $account->account_id)
            ->selectRaw('COALESCE(SUM(journal_entries.debit), 0) as sum_debit, COALESCE(SUM(journal_entries.kredit), 0) as sum_kredit')
            ->first();

        return round((float) ($totals->sum_debit ?? 0) - (float) ($totals->sum_kredit ?? 0), 2);
    }

    /**
     * Gabungkan seluruh siklus hidup aset menjadi satu timeline kronologis
     * beserta saldo berjalan (akumulasi penyusutan, impairment, nilai buku netto).
     */
    private function buildTimeline(Asset $asset): array
    {
        $capexRecords = collect();

        if (Schema::hasTable('post_acquisition_costs')) {
            $capexRecords = PostAcquisitionCost::where('asset_id', $asset->asset_id)
                ->whereIn('cost_type', ['CAPITAL_EXPENDITURE', 'CAPEX', 'capex'])
                ->orderBy('post_acquisition_id')
                ->get();
        }

        $capitalizedTotal = (float) $capexRecords->sum('amount');
        $acquisitionCost = max(0.0, (float) $asset->acquisition_cost - $capitalizedTotal);
        $events = collect();

        // 1. Perolehan Awal
        $events->push([
            'sort_date' => $asset->acquisition_date->copy()->startOfDay(),
            'priority' => 0,
            'period' => $asset->acquisition_date->format('Y-m'),
            'description' => 'Perolehan Awal Aset',
            'type' => 'acquisition',
            'cash_out' => 0.0,
            'depreciation_amount' => 0.0,
            'accumulated_depreciation_value' => null,
            'accumulated_impairment_delta' => null,
        ]);

        // 2. Kapitalisasi Biaya Pasca-Perolehan (CAPEX menambah nilai perolehan)
        $capexRecords->each(function (PostAcquisitionCost $cost) use ($events, $asset) {
            $date = ($cost->transaction_date ?? $cost->created_at ?? $asset->acquisition_date)
                ->copy()
                ->startOfDay();

            $events->push([
                'sort_date' => $date,
                'priority' => 1,
                'period' => $date->format('Y-m'),
                'description' => 'Kapitalisasi Biaya: '.($cost->description ?: 'Biaya Pasca-Perolehan'),
                'type' => 'capex',
                'cash_out' => (float) $cost->amount,
                'depreciation_amount' => 0.0,
                'accumulated_depreciation_value' => null,
                'accumulated_impairment_delta' => null,
            ]);
        });

        // 3. Penyusutan Periodik
        if (Schema::hasTable('depreciations')) {
            Depreciation::where('asset_id', $asset->asset_id)
                ->orderBy('period')
                ->get()
                ->each(function (Depreciation $dep) use ($events) {
                    $date = Carbon::createFromFormat('Y-m', $dep->period)->endOfMonth();

                    $events->push([
                        'sort_date' => $date->copy(),
                        'priority' => 3,
                        'period' => $dep->period,
                        'description' => null,
                        'type' => 'depreciation',
                        'cash_out' => 0.0,
                        'depreciation_amount' => (float) $dep->depreciation_amount,
                        'accumulated_depreciation_value' => (float) $dep->accumulated_depreciation,
                        'accumulated_impairment_delta' => null,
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
                        'sort_date' => $imp->assessment_date->copy()->startOfDay(),
                        'priority' => 2,
                        'period' => $imp->assessment_date->format('Y-m'),
                        'description' => $loss < 0
                            ? 'Pembalikan Kerugian Impairment'
                            : 'Pengujian Impairment (PSAK 48)',
                        'type' => 'impairment',
                        'cash_out' => 0.0,
                        'depreciation_amount' => 0.0,
                        'accumulated_depreciation_value' => null,
                        'accumulated_impairment_delta' => $loss,
                    ]);
                });
        }

        // 4b. Pembalikan Penurunan Nilai (PSAK 48)
        if (Schema::hasTable('impairment_reversals')) {
            ImpairmentReversal::where('asset_id', $asset->asset_id)
                ->orderBy('reversal_date')
                ->get()
                ->each(function (ImpairmentReversal $rev) use ($events) {
                    $events->push([
                        'sort_date' => $rev->reversal_date->copy()->startOfDay(),
                        'priority' => 2,
                        'period' => $rev->reversal_date->format('Y-m'),
                        'description' => 'Pembalikan Penurunan Nilai (PSAK 48)',
                        'type' => 'impairment',
                        'cash_out' => 0.0,
                        'depreciation_amount' => 0.0,
                        'accumulated_depreciation_value' => null,
                        'accumulated_impairment_delta' => -((float) $rev->reversal_amount),
                    ]);
                });
        }

        // 5. Pelepasan Aset (Disposal)
        if (Schema::hasTable('asset_disposals')) {
            AssetDisposal::where('asset_id', $asset->asset_id)
                ->orderBy('disposal_date')
                ->get()
                ->each(function (AssetDisposal $disposal) use ($events) {
                    $typeLabel = match ($disposal->disposal_type) {
                        'sale' => 'Sale',
                        'write_off' => 'Write-Off',
                        'trade_in' => 'Trade-In',
                        default => ucfirst((string) $disposal->disposal_type),
                    };

                    $events->push([
                        'sort_date' => $disposal->disposal_date->copy()->startOfDay(),
                        'priority' => 4,
                        'period' => $disposal->disposal_date->format('Y-m'),
                        'description' => "Pelepasan Aset ({$typeLabel})",
                        'type' => 'disposal',
                        'cash_out' => 0.0,
                        'depreciation_amount' => 0.0,
                        'accumulated_depreciation_value' => null,
                        'accumulated_impairment_delta' => null,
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
            $depSequence = null;

            switch ($event['type']) {
                case 'capex':
                    $capitalizedCost += $event['cash_out'];
                    break;

                case 'impairment':
                    $accumulatedImpairment += (float) $event['accumulated_impairment_delta'];
                    break;

                case 'depreciation':
                    $monthCounter++;
                    $depSequence = $monthCounter;
                    $accumulatedDepreciation = max(
                        $accumulatedDepreciation,
                        (float) $event['accumulated_depreciation_value']
                    );
                    $event['description'] = 'Penyusutan Bulan ke-'.$monthCounter;
                    break;
            }

            $netBookValue = $event['type'] === 'disposal'
                ? 0.0
                : max(0.0, $acquisitionCost + $capitalizedCost - $accumulatedDepreciation - $accumulatedImpairment);

            $rows[] = [
                'date' => $event['sort_date']->toDateString(),
                'period' => $event['period'],
                'depreciation_sequence' => $depSequence,
                'description' => $event['description'],
                'acquisition_cost' => round($acquisitionCost + $capitalizedCost, 2),
                'depreciation_amount' => round($event['depreciation_amount'], 2),
                'accumulated_depreciation' => round($accumulatedDepreciation, 2),
                'accumulated_impairment' => round($accumulatedImpairment, 2),
                'net_book_value' => round($netBookValue, 2),
                'is_disposal' => $event['type'] === 'disposal',
            ];
        }

        return ['rows' => $rows];
    }

    /**
     * Metadata identitas aset untuk Card 1 (Tabel 2.11).
     */
    private function buildIdentity(Asset $asset): array
    {
        $category = $asset->category;
        $isDepreciable = (bool) ($category?->is_depreciable ?? false);
        $method = $asset->depreciation_method ?? $category?->depreciation_method;
        $years = (int) ($category?->useful_life_years ?? 0);
        $months = $asset->useful_life_months
            ? max(1, (int) $asset->useful_life_months)
            : max(0, $years * 12);

        $methodLabel = match (true) {
            ! $isDepreciable => 'Tidak Disusutkan (Non-Depreciable)',
            in_array($method, ['declining_balance', 'double_declining'], true) => 'Saldo Menurun Ganda (Declining-Balance)',
            default => 'Garis Lurus (Straight-Line)',
        };

        $bookValue = (float) $asset->book_value;
        $residualValue = (float) $asset->residual_value;

        $depreciationCount = Schema::hasTable('depreciations')
            ? Depreciation::where('asset_id', $asset->asset_id)->count()
            : 0;

        if ($asset->status !== 'active' || ! $isDepreciable || $months <= 0 || $bookValue <= $residualValue) {
            $monthlyEstimate = 0.0;
        } else {
            if (in_array($method, ['declining_balance', 'double_declining'], true)) {
                $rate = 2 / ($months / 12);
                $calculated = ($bookValue * $rate) / 12;
            } else {
                $hasAdjustment = (Schema::hasTable('impairments') && Impairment::where('asset_id', $asset->asset_id)->exists())
                    || (Schema::hasTable('impairment_reversals') && ImpairmentReversal::where('asset_id', $asset->asset_id)->exists())
                    || (Schema::hasTable('post_acquisition_costs') && PostAcquisitionCost::where('asset_id', $asset->asset_id)->whereIn('cost_type', ['CAPITAL_EXPENDITURE', 'CAPEX', 'capex'])->exists());

                if ($hasAdjustment) {
                    $remainingMonths = max(1, $months - $depreciationCount);
                    $calculated = ($bookValue - $residualValue) / $remainingMonths;
                } else {
                    $calculated = ((float) $asset->acquisition_cost - $residualValue) / $months;
                }
            }

            $maxDepreciable = max(0.0, $bookValue - $residualValue);
            $monthlyEstimate = min($calculated, $maxDepreciable);
        }

        $conversionDateObj = $asset->conversion_date ?? $asset->acquisition_date;
        $sourceAcquisition = $asset->acquisitionItem?->acquisition;

        return [
            'asset_code'         => $asset->asset_code,
            'asset_name'         => $asset->asset_name,
            'category_name'      => $category?->category_name ?? '—',
            'location'           => $asset->getAttribute('location') ?: '—',
            'acquisition_code'   => $sourceAcquisition?->acquisition_code ?? '—',
            'acquisition_id'     => $sourceAcquisition?->acquisition_id,
            'acquisition_date'   => $asset->acquisition_date->locale('id')->translatedFormat('d F Y'),
            'conversion_date'    => $conversionDateObj ? $conversionDateObj->locale('id')->translatedFormat('d F Y') : '—',
            'method_label'       => $methodLabel,
            'useful_life_label'  => $isDepreciable
                ? "{$years} Tahun (".($months).' Bulan)'
                : '— (Tidak Disusutkan)',
            'depreciation_count' => $depreciationCount,
            'useful_life_months' => $months,
            'is_depreciable'     => $isDepreciable,
            'frequency_label'    => $isDepreciable
                ? "Sudah Didepresiasi: {$depreciationCount} kali (dari {$months} bulan umur ekonomis)"
                : 'Tidak Disusutkan (Non-Depreciable)',
            'acquisition_cost'   => (float) $asset->acquisition_cost,
            'residual_value'     => (float) $asset->residual_value,
            'monthly_estimate'   => round($monthlyEstimate, 2),
        ];
    }

    /**
     * Saring baris mutasi untuk tampilan tanpa mengubah nilai akumulasinya.
     */
    private function filterHistoryByDate(array $rows, ?string $startDate, ?string $endDate): array
    {
        return array_values(array_filter(
            $rows,
            static function (array $row) use ($startDate, $endDate): bool {
                if ($startDate !== null && $row['date'] < $startDate) {
                    return false;
                }

                if ($endDate !== null && $row['date'] > $endDate) {
                    return false;
                }

                return true;
            }
        ));
    }

    /**
     * Saldo akumulasi tepat sebelum start_date, diambil dari baris terakhir
     * seluruh riwayat (bukan dari baris yang sudah disaring).
     */
    private function openingBalanceBefore(array $rows, ?string $startDate): array
    {
        $empty = [
            'has_history' => false,
            'acquisition_cost' => 0.0,
            'accumulated_depreciation' => 0.0,
            'accumulated_impairment' => 0.0,
            'net_book_value' => 0.0,
        ];

        if (! $startDate) {
            return $empty;
        }

        $last = null;

        foreach ($rows as $row) {
            if ($row['date'] < $startDate) {
                $last = $row;
            } else {
                break;
            }
        }

        if (! $last) {
            return $empty;
        }

        return [
            'has_history' => true,
            'acquisition_cost' => (float) $last['acquisition_cost'],
            'accumulated_depreciation' => (float) $last['accumulated_depreciation'],
            'accumulated_impairment' => (float) $last['accumulated_impairment'],
            'net_book_value' => (float) $last['net_book_value'],
        ];
    }

    /**
     * Saldo akhir mengikuti baris terakhir yang tampil; jika rentang kosong,
     * pakai saldo awal agar angka tidak jatuh ke 0.
     */
    private function summaryAfterFilter(array $rows, ?array $opening): array
    {
        if ($rows !== []) {
            $last = end($rows);

            return [
                'accumulated_depreciation' => (float) $last['accumulated_depreciation'],
                'accumulated_impairment' => (float) $last['accumulated_impairment'],
                'net_book_value' => (float) $last['net_book_value'],
            ];
        }

        return [
            'accumulated_depreciation' => (float) ($opening['accumulated_depreciation'] ?? 0.0),
            'accumulated_impairment' => (float) ($opening['accumulated_impairment'] ?? 0.0),
            'net_book_value' => (float) ($opening['net_book_value'] ?? 0.0),
        ];
    }
}
