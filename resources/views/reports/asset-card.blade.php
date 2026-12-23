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
            background: var(--color-surface) !important;
        }

        .print-card {
            border: 1px solid var(--color-mist) !important;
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
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Kartu Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Riwayat mutasi aset: perolehan, konversi, kapitalisasi, penyusutan, penurunan nilai (PSAK 48), dan pelepasan.
            </p>
            @if ($startDate || $endDate)
                <p class="mt-1 hidden print:block text-[12px] text-iron">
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
                   class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-onyx hover:bg-fog transition-colors">
                    <svg class="w-4 h-4 mr-1.5 text-slate" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Export Excel (CSV)
                </a>

                <button type="button"
                        onclick="window.print()"
                        class="inline-flex items-center h-9 px-4 rounded-md bg-brand-soft border border-brand-border text-[13px] font-medium text-near-black hover:bg-emerald-100 transition-colors">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6 18.75m10.56-4.921c.24.03.48.062.72.096m-.72-.096L18 18.75M8.25 6.75h7.5M6 9.75h12M6 3.75h12a1.5 1.5 0 011.5 1.5v9a1.5 1.5 0 01-1.5 1.5H6a1.5 1.5 0 01-1.5-1.5v-9a1.5 1.5 0 011.5-1.5z" />
                    </svg>
                    Cetak / PDF
                </button>
            </div>
        @endif
    </div>

    {{-- Bar Pencarian Aset --}}
    <div class="rounded-xl border border-mist bg-surface p-4 no-print">
        @if ($errors->any())
            <div class="mb-3 rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-[12px] text-alert-crimson">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="GET" action="{{ route('reports.asset-card') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-2">
                <label for="category_id" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate mb-1.5">
                    Kategori
                </label>
                <select id="category_id" name="category_id"
                        onchange="this.form.submit()"
                        class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->category_id }}" {{ (string) $categoryFilter === (string) $category->category_id ? 'selected' : '' }}>
                            [{{ $category->category_code }}] {{ $category->category_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-4">
                <label for="asset_id" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate mb-1.5">
                    Aset Tetap (Dikelompokkan per Kategori)
                </label>
                <select id="asset_id" name="asset_id"
                        class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                    @if ($assets->isEmpty())
                        <option value="">Tidak ada aset pada kategori ini</option>
                    @elseif (! $categoryFilter)
                        @foreach ($groupedAssets as $groupLabel => $groupItems)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($groupItems as $option)
                                    <option value="{{ $option->asset_id }}" {{ (string) $asset?->asset_id === (string) $option->asset_id ? 'selected' : '' }}>
                                        [{{ $option->asset_code }}] - {{ $option->asset_name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    @else
                        @foreach ($assets as $option)
                            <option value="{{ $option->asset_id }}" {{ (string) $asset?->asset_id === (string) $option->asset_id ? 'selected' : '' }}>
                                [{{ $option->asset_code }}] - {{ $option->asset_name }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="start_date" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate mb-1.5">
                    Dari Tanggal
                </label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                       class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
            </div>

            <div class="lg:col-span-2">
                <label for="end_date" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate mb-1.5">
                    Sampai Tanggal
                </label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" min="{{ $startDate }}"
                       class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
            </div>

            <div class="flex items-center gap-2 lg:col-span-2">
                <button type="submit"
                        class="inline-flex flex-1 items-center justify-center h-9 px-5 rounded-md bg-brand text-[13px] font-medium text-white hover:bg-brand-hover transition-colors shrink-0">
                    Cari
                </button>
                @if ($categoryFilter || $startDate || $endDate)
                    <a href="{{ route('reports.asset-card') }}"
                       class="inline-flex items-center justify-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-onyx hover:bg-fog transition-colors shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if (! $asset)
        <div class="rounded-xl border border-mist bg-surface px-6 py-16 text-center">
            @if ($categoryFilter)
                <p class="text-sm font-medium text-onyx">Tidak ada aset tetap pada kategori yang dipilih.</p>
                <p class="mt-1 text-[13px] text-slate">Pilih kategori lain atau reset filter untuk melihat seluruh aset.</p>
            @else
                <p class="text-sm font-medium text-onyx">Belum ada aset tetap terdaftar.</p>
                <p class="mt-1 text-[13px] text-slate">Catat perolehan dan konversi aset terlebih dahulu untuk menampilkan Kartu Aset Tetap.</p>
            @endif
        </div>
    @else
        {{-- Card 1 — Header & Identitas Aset (Tabel 2.11) --}}
        <div class="print-card rounded-xl border border-mist bg-surface overflow-hidden">
            <div class="px-5 py-3 border-b border-mist bg-paper flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[18px] font-semibold tracking-tight text-onyx">{{ $identity['asset_name'] }}</h2>
                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[12px]">
                        <span class="font-mono font-medium text-brand">{{ $identity['asset_code'] }}</span>
                        @if ($identity['acquisition_code'] !== '—')
                            <span class="text-slate">&bull;</span>
                            @if (! empty($identity['acquisition_id']))
                                <a href="{{ route('acquisitions.show', $identity['acquisition_id']) }}"
                                   class="font-mono text-iron hover:text-brand underline decoration-mist underline-offset-2">
                                    {{ $identity['acquisition_code'] }}
                                </a>
                            @else
                                <span class="font-mono text-iron">{{ $identity['acquisition_code'] }}</span>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($identity['is_depreciable'])
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-brand-soft text-brand border border-brand-border">
                            {{ $identity['frequency_label'] }}
                        </span>
                    @endif

                    @php
                        $statusBadge = match ($asset->status) {
                            'active' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'Active'],
                            'fully_depreciated' => ['bg-amber-50 text-amber-700 border-amber-200', 'Fully Depreciated'],
                            'disposed' => ['bg-rose-50 text-alert-crimson border-rose-200', 'Disposed'],
                            default => ['bg-fog text-iron border-mist', ucfirst((string) $asset->status)],
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold border {{ $statusBadge[0] }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                        {{ $statusBadge[1] }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-0 p-5">
                {{-- Kolom Kiri --}}
                <dl class="divide-y divide-fog">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Kode Aset &amp; Kode Akuisisi</dt>
                        <dd class="text-[13px] font-mono text-onyx text-right">
                            <span class="font-semibold">{{ $identity['asset_code'] }}</span>
                            <span class="text-slate">/</span>
                            <span class="text-iron">{{ $identity['acquisition_code'] }}</span>
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Nama Aset</dt>
                        <dd class="text-[13px] font-medium text-onyx text-right">{{ $identity['asset_name'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Kategori &amp; Lokasi</dt>
                        <dd class="text-[13px] text-onyx text-right">
                            {{ $identity['category_name'] }}
                            @if ($identity['location'] !== '—')
                                <span class="text-slate">&bull; {{ $identity['location'] }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Tanggal Perolehan (Akuisisi)</dt>
                        <dd class="text-[13px] font-mono text-onyx text-right">{{ $identity['acquisition_date'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Tanggal Konversi (Mulai Siap Pakai)</dt>
                        <dd class="text-[13px] font-mono font-semibold text-brand text-right">{{ $identity['conversion_date'] }}</dd>
                    </div>
                </dl>

                {{-- Kolom Kanan --}}
                <dl class="divide-y divide-fog">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Metode Penyusutan</dt>
                        <dd class="text-[13px] font-medium text-onyx text-right">{{ $identity['method_label'] }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Masa Manfaat &amp; Frekuensi</dt>
                        <dd class="text-[13px] text-onyx text-right">
                            <div>{{ $identity['useful_life_label'] }}</div>
                            <div class="text-[11px] font-mono text-brand mt-0.5">{{ $identity['frequency_label'] }}</div>
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Nilai Perolehan (Rp)</dt>
                        <dd class="text-[13px] font-mono font-semibold tabular-nums text-onyx text-right">Rp {{ number_format($identity['acquisition_cost'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Nilai Residu (Rp)</dt>
                        <dd class="text-[13px] font-mono tabular-nums text-onyx text-right">Rp {{ number_format($identity['residual_value'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-slate">Estimasi Beban Bulan Berikutnya (Rp)</dt>
                        <dd class="text-[13px] font-mono tabular-nums text-onyx text-right">Rp {{ number_format($identity['monthly_estimate'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Card 2 — Tabel Riwayat Penyusutan & Nilai Buku (Tabel 2.12) --}}
        <div class="print-card rounded-xl border border-mist bg-surface overflow-hidden">
            <div class="px-5 py-3 border-b border-mist bg-paper flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[18px] font-semibold tracking-tight text-onyx">Riwayat Penyusutan &amp; Nilai Buku Aset</h2>
                    <p class="text-[12px] text-slate">Mutasi kronologis aset beserta urutan periode penyusutan, saldo akumulasi, dan nilai buku netto.</p>
                </div>
                <span class="text-[12px] font-mono text-iron">
                    {{ $identity['frequency_label'] }}
                </span>
            </div>

            @if ($startDate && $opening)
                <div class="px-5 py-3 border-b border-mist bg-brand-soft">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-brand">
                        Saldo Awal per {{ \Carbon\Carbon::parse($startDate)->locale('id')->translatedFormat('d F Y') }}
                    </p>
                    <div class="mt-2 grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <p class="text-[11px] text-slate">Harga Perolehan</p>
                            <p class="text-[13px] font-mono font-semibold tabular-nums text-onyx">
                                Rp {{ number_format($opening['acquisition_cost'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate">Akumulasi Penyusutan</p>
                            <p class="text-[13px] font-mono font-semibold tabular-nums text-onyx">
                                Rp {{ number_format($opening['accumulated_depreciation'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate">Akumulasi Impairment</p>
                            <p class="text-[13px] font-mono font-semibold tabular-nums {{ $opening['accumulated_impairment'] > 0 ? 'text-alert-crimson' : 'text-onyx' }}">
                                Rp {{ number_format($opening['accumulated_impairment'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate">Nilai Buku</p>
                            <p class="text-[13px] font-mono font-bold tabular-nums text-onyx">
                                Rp {{ number_format($opening['net_book_value'], 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="bg-fog border-b border-mist">
                        <tr class="h-[40px]">
                            <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Periode</th>
                            <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Urutan Susut</th>
                            <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Transaksi / Keterangan</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Beban Penyusutan (Rp)</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Akumulasi Penyusutan (Rp)</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Akumulasi Impairment (Rp)</th>
                            <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate whitespace-nowrap">Nilai Buku Netto (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist">
                        @forelse ($rows as $row)
                            <tr class="h-[44px] hover:bg-paper transition-colors {{ $row['is_disposal'] ? 'bg-rose-50/40' : '' }}">
                                <td class="px-4 font-mono text-[12px] text-onyx whitespace-nowrap">{{ $row['period'] }}</td>
                                <td class="px-4 text-center font-mono text-[12px] whitespace-nowrap">
                                    @if (! empty($row['depreciation_sequence']))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-brand-soft text-brand border border-brand-border font-semibold">
                                            Ke-{{ $row['depreciation_sequence'] }}
                                        </span>
                                    @else
                                        <span class="text-slate">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 text-iron">{{ $row['description'] }}</td>
                                <td class="px-4 text-right font-mono tabular-nums text-onyx whitespace-nowrap">
                                    {{ $row['depreciation_amount'] > 0 ? 'Rp ' . number_format($row['depreciation_amount'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                                    Rp {{ number_format($row['accumulated_depreciation'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono tabular-nums whitespace-nowrap {{ $row['accumulated_impairment'] > 0 ? 'text-alert-crimson' : 'text-iron' }}">
                                    Rp {{ number_format($row['accumulated_impairment'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono font-semibold tabular-nums text-onyx whitespace-nowrap">
                                    Rp {{ number_format($row['net_book_value'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-[13px] text-slate">
                                    {{ ($startDate || $endDate)
                                        ? 'Tidak ada mutasi pada rentang tanggal yang dipilih.'
                                        : 'Belum ada riwayat mutasi untuk aset ini.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($rows) > 0 || $startDate)
                        <tfoot class="bg-fog border-t border-mist">
                            <tr class="h-[46px]">
                                <td colspan="4" class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">
                                    {{ ($startDate || $endDate) ? 'Saldo Akhir s/d Tanggal Filter' : 'Saldo Akhir' }}
                                </td>
                                <td class="px-4 text-right font-mono font-semibold tabular-nums text-onyx whitespace-nowrap">
                                    Rp {{ number_format($summary['accumulated_depreciation'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono font-semibold tabular-nums text-alert-crimson whitespace-nowrap">
                                    Rp {{ number_format($summary['accumulated_impairment'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 text-right font-mono font-bold tabular-nums text-onyx whitespace-nowrap">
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
