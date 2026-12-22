@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('breadcrumb', 'Dashboard Eksekutif Pimpinan')

@section('content')
@php
    $kpis = $summary['kpis'];
    $categories = $summary['category_breakdown'];
    $priorities = $summary['replacement_priorities'];
    $watchlist = $summary['risk_watchlist'];
    $ytd = $summary['ytd_activity'];
@endphp

<div class="space-y-6">

    {{-- Header + Filter Tahun + Print --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                RINGKASAN EKSEKUTIF · VALUASI, RISIKO &amp; PENGEMBALIAN MODAL
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Dashboard Eksekutif Manajemen Aset
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Tahun Evaluasi: <span class="font-mono font-semibold text-onyx">{{ $summary['year'] }}</span>
                &middot; Total Aset Terkelola: <span class="font-mono font-semibold text-onyx">{{ $kpis['total_active_assets'] }}</span> unit
            </p>
        </div>

        <div class="flex items-center gap-2 print:hidden">
            <form method="GET" action="{{ route('executive.dashboard') }}" x-data>
                <select name="year" @change="$el.closest('form').submit()"
                        class="h-9 rounded-md border border-mist bg-surface px-3 text-[13px] font-mono text-onyx">
                    @foreach ($availableYears as $yr)
                        <option value="{{ $yr }}" {{ (int)$summary['year'] === (int)$yr ? 'selected' : '' }}>
                            Tahun {{ $yr }}
                        </option>
                    @endforeach
                </select>
            </form>

            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md border border-brand-border bg-brand-soft text-brand text-[13px] font-medium hover:bg-emerald-100 cursor-pointer">
                Cetak Ringkasan Eksekutif
            </button>
        </div>
    </div>

    {{-- Baris 1: 4 Kartu KPI Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl border border-mist bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Total Nilai Buku Neto</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format($kpis['total_net_book_value'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-[11px] font-mono text-slate">
                Bruto: Rp {{ number_format($kpis['total_acquisition_cost'], 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Proyeksi Nilai Jual (MLR)</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-brand">
                Rp {{ number_format($kpis['total_projected_resale_value'], 0, ',', '.') }}
            </p>
            @php $gap = $kpis['unrealized_resale_gap']; @endphp
            <p class="mt-1.5 text-[11px] font-mono {{ $gap >= 0 ? 'text-signal-green' : 'text-alert-crimson' }}">
                Gap vs NBV: {{ $gap >= 0 ? '+' : '-' }}Rp {{ number_format(abs($gap), 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Akumulasi Impairment (PSAK 48)</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-alert-crimson">
                Rp {{ number_format($kpis['total_accumulated_impairment'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-[11px] font-mono text-slate">
                Akum. Susut: Rp {{ number_format($kpis['total_accumulated_depreciation'], 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Potensi Penghematan EAC / Thn</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-signal-green">
                Rp {{ number_format($kpis['potential_annual_eac_savings'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-[11px] text-slate">
                Dari aset status <span class="font-mono">replace_now</span>
            </p>
        </div>
    </div>

    {{-- Baris 2: Perbandingan Nilai Buku vs Proyeksi MLR per Kategori & YTD Activity --}}
    <div class="grid grid-cols-1 xl:grid-cols-5 gap-4">
        <div class="xl:col-span-3 rounded-xl border border-mist bg-surface p-5">
            <h2 class="text-[13px] font-semibold text-onyx mb-1">Nilai Buku Neto vs Proyeksi Nilai Jual per Kategori</h2>
            <p class="text-[11px] text-slate mb-4">Perbandingan nilai tercatat terhadap estimasi pasar MLR</p>

            @if(empty($categories))
                <p class="text-[13px] text-slate py-8 text-center">Belum ada data aset aktif.</p>
            @else
                @php
                    $maxVal = max(1, collect($categories)->max(fn($c) => max($c['net_book_value'], $c['projected_resale_value'])));
                @endphp
                <div class="space-y-4">
                    @foreach ($categories as $cat)
                        @php
                            $nbvPct = round($cat['net_book_value'] / $maxVal * 100, 1);
                            $mlrPct = round($cat['projected_resale_value'] / $maxVal * 100, 1);
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-[12px] mb-1">
                                <span class="font-medium text-onyx">[{{ $cat['category_code'] }}] {{ $cat['category_name'] }} ({{ $cat['unit_count'] }} unit)</span>
                                <span class="font-mono text-[11px] text-iron">
                                    NBV: Rp {{ number_format($cat['net_book_value'], 0, ',', '.') }} &middot; MLR: Rp {{ number_format($cat['projected_resale_value'], 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="space-y-1">
                                <div class="w-full bg-fog rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full bg-onyx" style="width: {{ $nbvPct }}%"></div>
                                </div>
                                <div class="w-full bg-fog rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full bg-brand" style="width: {{ $mlrPct }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    <div class="flex items-center gap-4 pt-2 text-[11px] text-slate">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-onyx"></span> Nilai Buku Neto</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-brand"></span> Proyeksi Nilai Jual (MLR)</span>
                    </div>
                </div>
            @endif
        </div>

        <div class="xl:col-span-2 rounded-xl border border-mist bg-surface p-5 space-y-3">
            <div>
                <h2 class="text-[13px] font-semibold text-onyx">Aktivitas Akuntansi Tahun {{ $summary['year'] }}</h2>
                <p class="text-[11px] text-slate">Ringkasan mutasi siklus aset tahun berjalan</p>
            </div>

            <div class="divide-y divide-mist text-[13px]">
                <div class="py-2.5 flex justify-between">
                    <span class="text-iron">Perolehan Aset Baru</span>
                    <span class="font-mono font-semibold tabular-nums">Rp {{ number_format($ytd['acquisitions'], 0, ',', '.') }}</span>
                </div>
                <div class="py-2.5 flex justify-between">
                    <span class="text-iron">Beban Penyusutan YTD</span>
                    <span class="font-mono font-semibold tabular-nums">Rp {{ number_format($ytd['depreciation'], 0, ',', '.') }}</span>
                </div>
                <div class="py-2.5 flex justify-between">
                    <span class="text-iron">Impairment Bersih (PSAK 48)</span>
                    <span class="font-mono font-semibold tabular-nums text-alert-crimson">Rp {{ number_format($ytd['net_impairment'], 0, ',', '.') }}</span>
                </div>
                <div class="py-2.5 flex justify-between">
                    <span class="text-iron">Laba / (Rugi) Pelepasan Aset</span>
                    <span class="font-mono font-semibold tabular-nums {{ $ytd['disposal_gain_loss'] >= 0 ? 'text-signal-green' : 'text-alert-crimson' }}">
                        {{ $ytd['disposal_gain_loss'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($ytd['disposal_gain_loss']), 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris 3: Prioritas Penggantian EAC & Watchlist PSAK 48 --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        {{-- Prioritas EAC --}}
        <div class="rounded-xl border border-mist bg-surface overflow-hidden">
            <div class="px-5 py-3 border-b border-mist bg-paper flex items-center justify-between">
                <h2 class="text-[13px] font-semibold text-onyx">Prioritas Penggantian Aset (EAC)</h2>
                <a href="{{ route('recommendations.eac.index') }}" class="text-[12px] text-brand hover:underline">Lihat Semua →</a>
            </div>
            <table class="w-full text-[12px]">
                <thead class="bg-fog border-b border-mist">
                    <tr class="h-9">
                        <th class="px-4 text-left font-semibold text-slate">Aset</th>
                        <th class="px-3 text-right font-semibold text-slate">CapEx Baru</th>
                        <th class="px-3 text-right font-semibold text-slate">Hemat/Thn</th>
                        <th class="px-4 text-center font-semibold text-slate">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist">
                    @forelse ($priorities as $p)
                        <tr class="h-11 hover:bg-paper">
                            <td class="px-4">
                                <p class="font-medium text-onyx">{{ $p['asset_name'] }}</p>
                                <p class="font-mono text-[11px] text-brand">{{ $p['asset_code'] }}</p>
                            </td>
                            <td class="px-3 text-right font-mono tabular-nums">Rp {{ number_format($p['challenger_cost'], 0, ',', '.') }}</td>
                            <td class="px-3 text-right font-mono font-semibold tabular-nums text-signal-green">
                                Rp {{ number_format($p['annual_savings'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 text-center">
                                <a href="{{ route('recommendations.eac.show', $p['recommendation_id']) }}" class="text-brand hover:underline font-medium">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate">Tidak ada prioritas penggantian saat ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Watchlist PSAK 48 & Umur Manfaat --}}
        <div class="rounded-xl border border-mist bg-surface overflow-hidden">
            <div class="px-5 py-3 border-b border-mist bg-paper flex items-center justify-between">
                <h2 class="text-[13px] font-semibold text-onyx">Watchlist Penurunan Nilai &amp; Aset Kritis</h2>
                <a href="{{ route('reports.asset-card') }}" class="text-[12px] text-brand hover:underline">Kartu Aset →</a>
            </div>
            <table class="w-full text-[12px]">
                <thead class="bg-fog border-b border-mist">
                    <tr class="h-9">
                        <th class="px-4 text-left font-semibold text-slate">Aset</th>
                        <th class="px-3 text-left font-semibold text-slate">Indikator</th>
                        <th class="px-3 text-right font-semibold text-slate">Nilai Buku</th>
                        <th class="px-4 text-center font-semibold text-slate">Kartu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist">
                    @forelse ($watchlist as $w)
                        <tr class="h-11 hover:bg-paper">
                            <td class="px-4">
                                <p class="font-medium text-onyx">{{ $w['asset_name'] }}</p>
                                <p class="font-mono text-[11px] text-brand">{{ $w['asset_code'] }}</p>
                            </td>
                            <td class="px-3 text-[11px] text-alert-crimson font-medium">{{ $w['risk_reason'] }}</td>
                            <td class="px-3 text-right font-mono tabular-nums">Rp {{ number_format($w['book_value'], 0, ',', '.') }}</td>
                            <td class="px-4 text-center">
                                <a href="{{ route('reports.asset-card', ['asset_id' => $w['asset_id']]) }}" class="text-brand hover:underline font-medium">
                                    Lihat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate">Seluruh aset dalam kondisi normal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
