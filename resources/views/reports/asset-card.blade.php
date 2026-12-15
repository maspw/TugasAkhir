@extends('layouts.app')

@section('title', 'Kartu Aset Tetap')
@section('breadcrumb', 'Laporan Akuntansi / Kartu Aset Tetap')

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
            background: #ffffff !important;
        }

        .print-card {
            border: 1px solid #e5e5e5 !important;
            break-inside: avoid;
        }

        table {
            font-size: 11px;
        }

        tr {
            break-inside: avoid;
        }

        @page {
            size: A4;
            margin: 12mm;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                LAPORAN AKUNTANSI
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Kartu Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Riwayat mutasi aset: perolehan, kapitalisasi, penyusutan, penurunan nilai (PSAK 48), dan pelepasan.
            </p>
            @if ($startDate || $endDate)
                <p class="mt-1 hidden print:block text-[12px] text-[#525252]">
                    Periode laporan:
                    {{ $startDate ? \Carbon\Carbon::parse($startDate)->locale('id')->translatedFormat('d F Y') : 'Awal' }}
                    s/d
                    {{ $endDate ? \Carbon\Carbon::parse($endDate)->locale('id')->translatedFormat('d F Y') : 'Akhir' }}
                </p>
            @endif
        </div>

        @if ($asset)
            <div class="flex flex-wrap items-center gap-2 no-print">
                <a href="{{ route('reports.asset-card.export', array_filter([
                        'asset_id'    => $asset->asset_id,
                        'category_id' => $categoryFilter,
                        'start_date'  => $startDate,
                        'end_date'    => $endDate,
                    ])) }}"
                   class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#171717] hover:bg-[#f5f5f5] transition-colors">
                    <svg class="w-4 h-4 mr-1.5 text-[#737373]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Export Excel (CSV)
                </a>

                <button type="button"
                        onclick="window.print()"
                        class="inline-flex items-center h-9 px-4 rounded-md bg-[#d7defd] border border-[#a6a5fe] text-[13px] font-medium text-[#0a0a0a] hover:bg-[#c6d2ff] transition-colors">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6 18.75m10.56-4.921c.24.03.48.062.72.096m-.72-.096L18 18.75M8.25 6.75h7.5M6 9.75h12M6 3.75h12a1.5 1.5 0 011.5 1.5v9a1.5 1.5 0 01-1.5 1.5H6a1.5 1.5 0 01-1.5-1.5v-9a1.5 1.5 0 011.5-1.5z" />
                    </svg>
                    Cetak / PDF
                </button>
            </div>
        @endif
    </div>

    {{-- Bar Pencarian Aset --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4 no-print">
        @if ($errors->any())
            <div class="mb-3 rounded-md border border-[#fecdd3] bg-[#fff1f2] px-3 py-2 text-[12px] text-[#e11d48]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="GET" action="{{ route('reports.asset-card') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-2">
                <label for="category_id" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">
                    Kategori
                </label>
                <select id="category_id" name="category_id"
                        onchange="this.form.submit()"
                        class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->category_id }}" {{ (string) $categoryFilter === (string) $category->category_id ? 'selected' : '' }}>
                            [{{ $category->category_code }}] {{ $category->category_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-4">
                <label for="asset_id" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">
                    Aset Tetap
                </label>
                <select id="asset_id" name="asset_id"
                        class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                    @forelse ($assets as $option)
                        <option value="{{ $option->asset_id }}" {{ (string) $asset?->asset_id === (string) $option->asset_id ? 'selected' : '' }}>
                            [{{ $option->asset_code }}] - {{ $option->asset_name }}
                        </option>
                    @empty
                        <option value="">Tidak ada aset pada kategori ini</option>
                    @endforelse
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="start_date" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">
                    Dari Tanggal
                </label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                       class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
            </div>

            <div class="lg:col-span-2">
                <label for="end_date" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">
                    Sampai Tanggal
                </label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" min="{{ $startDate }}"
                       class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
            </div>

            <div class="flex items-center gap-2 lg:col-span-2">
                <button type="submit"
                        class="inline-flex flex-1 items-center justify-center h-9 px-5 rounded-md bg-[#432dd7] text-[13px] font-medium text-white hover:bg-[#4f39f6] transition-colors shrink-0">
                    Cari
                </button>
                @if ($categoryFilter || $startDate || $endDate)
                    <a href="{{ route('reports.asset-card') }}"
                       class="inline-flex items-center justify-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#171717] hover:bg-[#f5f5f5] transition-colors shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if (! $asset)
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] px-6 py-16 text-center">
            @if ($categoryFilter)
                <p class="text-sm font-medium text-[#171717]">Tidak ada aset tetap pada kategori yang dipilih.</p>
                <p class="mt-1 text-[13px] text-[#737373]">Pilih kategori lain atau reset filter untuk melihat seluruh aset.</p>
            @else
                <p class="text-sm font-medium text-[#171717]">Belum ada aset tetap terdaftar.</p>
                <p class="mt-1 text-[13px] text-[#737373]">Catat perolehan aset terlebih dahulu untuk menampilkan Kartu Aset Tetap.</p>
            @endif
        </div>
    @else
        {{-- Card 1 — Header & Identitas Aset (Tabel 2.11) --}}
        <div class="print-card rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
            <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[18px] font-semibold tracking-tight text-[#171717]">{{ $identity['asset_name'] }}</h2>
                    <p class="text-[12px] font-mono text-[#432dd7]">{{ $identity['asset_code'] }}</p>
                </div>
                @php
                    $statusBadge = match ($asset->status) {
                        'active' => ['bg-[#f0fdf4] text-[#15803d] border-emerald-200', 'Active'],
                        'fully_depreciated' => ['bg-[#fffbeb] text-[#b45309] border-amber-200', 'Fully Depreciated'],
                        'disposed' => ['bg-[#fff1f2] text-[#e11d48] border-rose-200', 'Disposed'],
                        default => ['bg-[#f5f5f5] text-[#525252] border-[#e5e5e5]', ucfirst((string) $asset->status)],
                    };
                @endphp
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold border {{ $statusBadge[0] }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                    {{ $statusBadge[1] }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-0 p-5">
                {{-- Kolom Kiri --}}
                <dl class="divide-y divide-[#f5f5f5]">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Kode Aset</dt>
                        <dd class="text-[13px] font-mono font-semibold text-[#171717] text-right">{{ $identity['asset_code'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Nama Aset</dt>
                        <dd class="text-[13px] font-medium text-[#171717] text-right">{{ $identity['asset_name'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Kategori Aset</dt>
                        <dd class="text-[13px] text-[#171717] text-right">{{ $identity['category_name'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Lokasi Aset</dt>
                        <dd class="text-[13px] text-[#171717] text-right">{{ $identity['location'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Tanggal Perolehan</dt>
                        <dd class="text-[13px] font-mono text-[#171717] text-right">{{ $identity['acquisition_date'] }}</dd>
                    </div>
                </dl>

                {{-- Kolom Kanan --}}
                <dl class="divide-y divide-[#f5f5f5]">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Metode Penyusutan</dt>
                        <dd class="text-[13px] font-medium text-[#171717] text-right">{{ $identity['method_label'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Masa Manfaat</dt>
                        <dd class="text-[13px] text-[#171717] text-right">{{ $identity['useful_life_label'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Nilai Perolehan (Rp)</dt>
                        <dd class="text-[13px] font-mono font-semibold tabular-nums text-[#171717] text-right">Rp {{ number_format($identity['acquisition_cost'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Nilai Residu (Rp)</dt>
                        <dd class="text-[13px] font-mono tabular-nums text-[#171717] text-right">Rp {{ number_format($identity['residual_value'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Estimasi Beban Bulan Berikutnya (Rp)</dt>
                        <dd class="text-[13px] font-mono tabular-nums text-[#171717] text-right">Rp {{ number_format($identity['monthly_estimate'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Card 2 — Tabel Riwayat Penyusutan & Nilai Buku (Tabel 2.12) --}}
        <div class="print-card rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
            <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa]">
                <h2 class="text-[18px] font-semibold tracking-tight text-[#171717]">Riwayat Penyusutan &amp; Nilai Buku Aset</h2>
                <p class="text-[12px] text-[#737373]">Mutasi kronologis aset beserta saldo akumulasi dan nilai buku netto.</p>
            </div>

            @if ($startDate && $opening)
                <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#f5f7ff]">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#432dd7]">
                        Saldo Awal per {{ \Carbon\Carbon::parse($startDate)->locale('id')->translatedFormat('d F Y') }}
                    </p>
                    <div class="mt-2 grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <p class="text-[11px] text-[#737373]">Harga Perolehan</p>
                            <p class="text-[13px] font-mono font-semibold tabular-nums text-[#171717]">
                                Rp {{ number_format($opening['acquisition_cost'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] text-[#737373]">Akumulasi Penyusutan</p>
                            <p class="text-[13px] font-mono font-semibold tabular-nums text-[#171717]">
                                Rp {{ number_format($opening['accumulated_depreciation'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] text-[#737373]">Akumulasi Impairment</p>
                            <p class="text-[13px] font-mono font-semibold tabular-nums {{ $opening['accumulated_impairment'] > 0 ? 'text-[#e11d48]' : 'text-[#171717]' }}">
                                Rp {{ number_format($opening['accumulated_impairment'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] text-[#737373]">Nilai Buku</p>
                            <p class="text-[13px] font-mono font-bold tabular-nums text-[#171717]">
                                Rp {{ number_format($opening['net_book_value'], 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                        <tr class="h-[40px]">
                            <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373] whitespace-nowrap">Periode</th>
                            <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Transaksi / Keterangan</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373] whitespace-nowrap">Beban Penyusutan (Rp)</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373] whitespace-nowrap">Akumulasi Penyusutan (Rp)</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373] whitespace-nowrap">Akumulasi Impairment (Rp)</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373] whitespace-nowrap">Nilai Buku Netto (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @forelse ($rows as $row)
                            <tr class="h-[44px] hover:bg-[#fafafa] transition-colors {{ $row['is_disposal'] ? 'bg-[#fff1f2]/40' : '' }}">
                                <td class="px-4 font-mono text-[12px] text-[#171717] whitespace-nowrap">{{ $row['period'] }}</td>
                                <td class="px-4 text-[#525252]">{{ $row['description'] }}</td>
                                <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                                    {{ $row['depreciation_amount'] > 0 ? 'Rp ' . number_format($row['depreciation_amount'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 text-right font-mono tabular-nums text-[#525252] whitespace-nowrap">
                                    Rp {{ number_format($row['accumulated_depreciation'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono tabular-nums whitespace-nowrap {{ $row['accumulated_impairment'] > 0 ? 'text-[#e11d48]' : 'text-[#525252]' }}">
                                    Rp {{ number_format($row['accumulated_impairment'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#171717] whitespace-nowrap">
                                    Rp {{ number_format($row['net_book_value'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                                    {{ ($startDate || $endDate)
                                        ? 'Tidak ada mutasi pada rentang tanggal yang dipilih.'
                                        : 'Belum ada riwayat mutasi untuk aset ini.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($rows) > 0 || $startDate)
                        <tfoot class="bg-[#f5f5f5] border-t border-[#e5e5e5]">
                            <tr class="h-[46px]">
                                <td colspan="3" class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">
                                    {{ ($startDate || $endDate) ? 'Saldo Akhir s/d Tanggal Filter' : 'Saldo Akhir' }}
                                </td>
                                <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#171717] whitespace-nowrap">
                                    Rp {{ number_format($summary['accumulated_depreciation'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#e11d48] whitespace-nowrap">
                                    Rp {{ number_format($summary['accumulated_impairment'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono font-bold tabular-nums text-[#171717] whitespace-nowrap">
                                    Rp {{ number_format($summary['net_book_value'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

</div>
@endsection
