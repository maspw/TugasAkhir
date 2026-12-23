@extends('layouts.app')

@section('title', 'Stok Barang Belum Dikonversi')
@section('breadcrumb', 'Laporan Manajemen / Stok Barang Belum Dikonversi')

@push('styles')
<style>
    @media print {
        aside,
        header,
        .no-print {
            display: none !important;
        }

        main {
            padding: 0 !important;
            max-width: none !important;
        }

        body {
            background: var(--color-surface) !important;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }
    }
</style>
@endpush

@section('content')
@php
    $canConvert = in_array(auth()->user()?->role, ['admin', 'staff_aset'], true);
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Stok Barang Akuisisi Belum Dikonversi
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Monitoring unit perolehan yang masih berada di gudang dan rekonsiliasi saldo akun perantara <span class="font-mono font-medium text-onyx">1-2105</span>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 no-print">
            <a href="{{ route('reports.unconverted-items.export', array_filter([
                    'category_id' => $categoryFilter,
                    'item_type'   => $itemTypeFilter,
                ])) }}"
               class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-onyx hover:bg-fog transition-colors">
                <svg class="w-4 h-4 mr-1.5 text-slate" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Export CSV
            </a>

            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center h-9 px-4 rounded-md bg-brand-soft border border-brand-border text-[13px] font-medium text-near-black hover:bg-emerald-100 transition-colors cursor-pointer">
                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6 18.75m10.56-4.921c.24.03.48.062.72.096m-.72-.096L18 18.75M8.25 6.75h7.5M6 9.75h12M6 3.75h12a1.5 1.5 0 011.5 1.5v9a1.5 1.5 0 01-1.5 1.5H6a1.5 1.5 0 01-1.5-1.5v-9a1.5 1.5 0 011.5-1.5z" />
                </svg>
                Cetak Laporan
            </button>
        </div>
    </div>

    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Baris Item Tertunda</p>
            <p class="mt-1.5 text-2xl font-mono font-semibold tabular-nums text-onyx">
                {{ number_format($kpis['total_rows'], 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate">Baris item dengan sisa stok gudang</p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Total Unit Sisa di Gudang</p>
            <p class="mt-1.5 text-2xl font-mono font-semibold tabular-nums text-onyx">
                {{ number_format($kpis['total_remaining_units'], 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate">Unit fisik belum ditetapkan</p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Nilai Perolehan di Gudang</p>
            <p class="mt-1.5 text-xl font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format($kpis['total_remaining_value'], 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate">Total nilai sisa sesuai filter</p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Saldo Akun 1-2105</p>
                @if ($kpis['is_reconciled'])
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                        RECONCILED
                    </span>
                @endif
            </div>
            <p class="mt-1.5 text-xl font-mono font-semibold tabular-nums text-brand">
                Rp {{ number_format($kpis['fixed_asset_clearing_value'], 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate font-mono tabular-nums">
                Buku Besar 1-2105: Rp {{ number_format($kpis['clearing_ledger_balance'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-xl border border-mist bg-surface p-4 no-print">
        <form method="GET" action="{{ route('reports.unconverted-items') }}"
              class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label for="category_id" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate mb-1.5">
                    Kategori Aset
                </label>
                <select id="category_id" name="category_id"
                        class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->category_id }}" {{ (string) $categoryFilter === (string) $category->category_id ? 'selected' : '' }}>
                            [{{ $category->category_code }}] {{ $category->category_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4">
                <label for="item_type" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate mb-1.5">
                    Tipe Item
                </label>
                <select id="item_type" name="item_type"
                        class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                    <option value="">Semua Tipe (Aset Tetap &amp; Consumable)</option>
                    <option value="fixed_asset" {{ $itemTypeFilter === 'fixed_asset' ? 'selected' : '' }}>Aset Tetap (Akun 1-2105)</option>
                    <option value="consumable" {{ $itemTypeFilter === 'consumable' ? 'selected' : '' }}>Consumable (Bahan Habis Pakai)</option>
                </select>
            </div>

            <div class="sm:col-span-3 flex items-center gap-2">
                <button type="submit"
                        class="inline-flex flex-1 items-center justify-center h-9 px-4 rounded-md bg-brand text-[13px] font-medium text-white hover:bg-brand-hover transition-colors cursor-pointer">
                    Terapkan Filter
                </button>
                @if ($categoryFilter || $itemTypeFilter)
                    <a href="{{ route('reports.unconverted-items') }}"
                       class="inline-flex items-center justify-center h-9 px-3 rounded-md border border-mist bg-surface text-[13px] font-medium text-onyx hover:bg-fog transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Utama --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="bg-fog border-b border-mist">
                    <tr class="h-[40px]">
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Kode ACQ</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Tgl Akuisisi</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Vendor</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Nama Barang</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Tipe</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Kategori</th>
                        <th class="px-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Qty Beli</th>
                        <th class="px-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Sudah Dikonversi</th>
                        <th class="px-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Sisa di Gudang</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Harga Satuan</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Total Nilai Sisa</th>
                        @if ($canConvert)
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap no-print">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist">
                    @forelse ($items as $item)
                        <tr class="hover:bg-paper transition-colors">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-brand whitespace-nowrap">
                                <a href="{{ route('acquisitions.show', $item->acquisition_id) }}" class="hover:underline">
                                    {{ $item->acquisition_code }}
                                </a>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-iron whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($item->acquisition_date)->format('Y-m-d') }}
                            </td>
                            <td class="px-4 py-3 text-onyx">
                                <div class="font-medium">{{ $item->vendor_name }}</div>
                                @if (! empty($item->invoice_no))
                                    <div class="text-[11px] font-mono text-slate">Faktur: {{ $item->invoice_no }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-medium text-onyx">
                                {{ $item->item_name }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($item->item_type === 'fixed_asset')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-brand-soft text-brand border border-brand-border">
                                        Aset Tetap
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-fog text-iron border border-mist">
                                        Consumable
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-iron whitespace-nowrap">
                                @if ($item->category_name)
                                    <span class="font-mono text-xs text-slate">[{{ $item->category_code }}]</span>
                                    {{ $item->category_name }}
                                @else
                                    <span class="text-slate">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                                {{ number_format($item->quantity, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                                {{ number_format($item->converted_qty, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3 text-right font-mono font-semibold tabular-nums text-onyx whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">
                                    {{ number_format($item->remaining_qty, 0, ',', '.') }} unit
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                                Rp {{ number_format($item->unit_cost, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-onyx whitespace-nowrap">
                                Rp {{ number_format($item->remaining_value, 0, ',', '.') }}
                            </td>
                            @if ($canConvert)
                                <td class="px-4 py-3 text-right whitespace-nowrap no-print">
                                    <a href="{{ route('conversions.create', $item->acquisition_item_id) }}"
                                       class="inline-flex items-center h-8 px-3 rounded-md bg-brand text-xs font-medium text-white hover:bg-brand-hover transition-colors">
                                        Konversi Sekarang
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canConvert ? 12 : 11 }}" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-onyx">Seluruh barang akuisisi telah dikonversi penuh.</p>
                                <p class="mt-1 text-xs text-slate">Tidak ada sisa stok barang yang menunggu penetapan aset di gudang.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($items->isNotEmpty())
                    <tfoot class="bg-fog border-t border-mist">
                        <tr class="h-[44px]">
                            <td colspan="6" class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">
                                Total Sisa Stok Belum Dikonversi
                            </td>
                            <td class="px-3 text-right font-mono font-semibold tabular-nums text-iron">
                                {{ number_format($items->sum('quantity'), 0, ',', '.') }}
                            </td>
                            <td class="px-3 text-right font-mono font-semibold tabular-nums text-iron">
                                {{ number_format($items->sum('converted_qty'), 0, ',', '.') }}
                            </td>
                            <td class="px-3 text-right font-mono font-bold tabular-nums text-onyx">
                                {{ number_format($items->sum('remaining_qty'), 0, ',', '.') }} unit
                            </td>
                            <td class="px-4"></td>
                            <td class="px-4 text-right font-mono font-bold tabular-nums text-onyx whitespace-nowrap">
                                Rp {{ number_format($items->sum('remaining_value'), 0, ',', '.') }}
                            </td>
                            @if ($canConvert)
                                <td class="no-print"></td>
                            @endif
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

</div>
@endsection
