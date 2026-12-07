@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="space-y-6" x-data="dashboard()">

    {{-- ═══════════════════════════════════════════════════════════════
         PAGE HEADER + FILTER BAR
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                RINGKASAN KINERJA &amp; VALUASI SIKLUS ASET
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Dashboard Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Periode:
                <span class="font-mono font-medium text-[#171717]">{{ $selectedYear }}</span>
                @if($selectedCategoryId)
                    &middot;
                    <span class="font-medium text-[#432dd7]">
                        {{ $categories->firstWhere('category_id', $selectedCategoryId)?->category_name ?? '—' }}
                    </span>
                @endif
            </p>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
            {{-- Category Filter --}}
            <select name="category_id"
                    class="h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd] cursor-pointer"
                    @change="$el.closest('form').submit()">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->category_id }}"
                        {{ (string)$selectedCategoryId === (string)$cat->category_id ? 'selected' : '' }}>
                        [{{ $cat->category_code }}] {{ $cat->category_name }}
                    </option>
                @endforeach
            </select>

            {{-- Year Filter --}}
            <select name="year"
                    class="h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd] cursor-pointer"
                    @change="$el.closest('form').submit()">
                @foreach ($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (int)$selectedYear === (int)$yr ? 'selected' : '' }}>
                        {{ $yr }}
                    </option>
                @endforeach
            </select>

            {{-- Reset --}}
            @if($selectedCategoryId || (int)$selectedYear !== now()->year)
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center h-9 px-3 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#737373] hover:bg-[#f5f5f5] transition-colors">
                    Reset
                </a>
            @endif

            {{-- Action Buttons --}}
            <div class="flex items-center gap-2 ml-2">
                <a href="{{ route('acquisitions.create') }}"
                   class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    Catat Perolehan
                </a>
                <a href="{{ route('depreciations.create') }}"
                   class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md border border-[#a6a5fe] bg-[#d7defd] text-[#432dd7] text-[13px] font-medium hover:bg-[#c4cafd] transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>
                    </svg>
                    Eksekusi Penyusutan
                </a>
            </div>
        </form>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         KPI CARDS — 4 Columns
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        {{-- Card 1: Gross Acquisition Value --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">
                    Nilai Perolehan Bruto
                </span>
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#f5f5f5] border border-[#e5e5e5]">
                    <svg class="w-4 h-4 text-[#432dd7]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                    </svg>
                </span>
            </div>
            <div>
                <p class="text-[24px] font-mono font-semibold tabular-nums text-[#171717] leading-none">
                    Rp {{ number_format($grossValue, 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs font-mono text-[#737373]">
                    {{ $activeCount + $fullyDepreciatedCount + $disposedCount }} unit aset dicatat
                </p>
            </div>
            <div class="mt-auto pt-2 border-t border-[#f5f5f5]">
                <span class="text-[11px] text-[#737373]">
                    Aktif &amp; Susut:
                    <span class="font-mono font-medium text-[#171717]">{{ $activeCount + $fullyDepreciatedCount }}</span>
                    unit
                </span>
            </div>
        </div>

        {{-- Card 2: Net Book Value --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">
                    Nilai Buku Bersih
                </span>
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#f5f5f5] border border-[#e5e5e5]">
                    <svg class="w-4 h-4 text-[#00c950]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <div>
                <p class="text-[24px] font-mono font-semibold tabular-nums text-[#171717] leading-none">
                    Rp {{ number_format($netBookValue, 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs font-mono text-[#737373]">
                    {{ $netValueRatio }}% nilai masih tersisa
                </p>
            </div>
            <div class="mt-auto pt-2 border-t border-[#f5f5f5]">
                {{-- Mini progress bar --}}
                <div class="w-full bg-[#f5f5f5] rounded-full h-1.5 overflow-hidden">
                    <div class="h-1.5 rounded-full bg-[#00c950] transition-all"
                         style="width: {{ min($netValueRatio, 100) }}%"></div>
                </div>
                <p class="mt-1 text-[11px] text-[#737373] font-mono">{{ $netValueRatio }}% carrying amount</p>
            </div>
        </div>

        {{-- Card 3: Accumulated Depreciation --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">
                    Akumulasi Penyusutan
                </span>
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#f5f5f5] border border-[#e5e5e5]">
                    <svg class="w-4 h-4 text-[#f59e0b]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>
                    </svg>
                </span>
            </div>
            <div>
                <p class="text-[24px] font-mono font-semibold tabular-nums text-[#171717] leading-none">
                    Rp {{ number_format($totalAccumulatedDepreciation, 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs font-mono text-[#737373]">
                    {{ $depreciationRatio }}% rasio penyusutan
                </p>
            </div>
            <div class="mt-auto pt-2 border-t border-[#f5f5f5]">
                {{-- Depreciation bar --}}
                <div class="w-full bg-[#f5f5f5] rounded-full h-1.5 overflow-hidden">
                    <div class="h-1.5 rounded-full bg-[#f59e0b] transition-all"
                         style="width: {{ min($depreciationRatio, 100) }}%"></div>
                </div>
                <p class="mt-1 text-[11px] text-[#737373] font-mono">{{ $depreciationRatio }}% terdepresiasi</p>
            </div>
        </div>

        {{-- Card 4: Asset Health & Impairment --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">
                    Kesehatan Aset
                </span>
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#f5f5f5] border border-[#e5e5e5]">
                    <svg class="w-4 h-4 {{ $impairedCount > 0 ? 'text-[#e11d48]' : 'text-[#00c950]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                    </svg>
                </span>
            </div>
            <div>
                <p class="text-[24px] font-mono font-semibold tabular-nums text-[#171717] leading-none">
                    {{ $activeCount }}
                    <span class="text-sm font-sans font-normal text-[#737373]">aktif</span>
                </p>
                <p class="mt-1.5 text-xs font-mono text-[#737373]">
                    {{ $fullyDepreciatedCount }} habis susut &middot; {{ $disposedCount }} dilepas
                </p>
            </div>
            <div class="mt-auto pt-2 border-t border-[#f5f5f5]">
                @if($impairedCount > 0)
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#e11d48]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#e11d48]"></span>
                        {{ $impairedCount }} aset penurunan nilai
                        (Rp {{ number_format($totalImpairmentLoss, 0, ',', '.') }})
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#00c950]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                        Tidak ada penurunan nilai
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         2-COLUMN VISUAL AREA
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 xl:grid-cols-5 gap-4">

        {{-- LEFT: Category Book Value Breakdown (3/5) --}}
        <div class="xl:col-span-3 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-[13px] font-semibold text-[#171717]">Distribusi Nilai Buku per Kategori</h2>
                    <p class="text-[11px] text-[#737373] font-mono mt-0.5">
                        Total NBV: Rp {{ number_format($totalNetForBreakdown, 0, ',', '.') }}
                    </p>
                </div>
                <span class="text-[10px] font-mono text-[#737373] bg-[#f5f5f5] border border-[#e5e5e5] px-2 py-0.5 rounded">
                    NET BOOK VALUE
                </span>
            </div>

            @if($categoryBreakdown->isEmpty())
                <div class="flex flex-col items-center justify-center py-10 text-center">
                    <svg class="w-8 h-8 text-[#d4d4d4] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                    </svg>
                    <p class="text-[13px] text-[#737373]">Belum ada aset dalam filter ini</p>
                </div>
            @else
                @php
                    $barColors = ['#432dd7', '#00c950', '#f59e0b', '#e11d48', '#06b6d4', '#8b5cf6'];
                @endphp
                <div class="space-y-3">
                    @foreach ($categoryBreakdown as $i => $row)
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full shrink-0"
                                          style="background-color: {{ $barColors[$i % count($barColors)] }}"></span>
                                    <span class="text-[12px] font-medium text-[#171717] truncate">
                                        {{ $row->category?->category_name ?? 'Tanpa Kategori' }}
                                    </span>
                                    <span class="text-[11px] font-mono text-[#737373]">({{ $row->unit_count }} unit)</span>
                                </div>
                                <div class="text-right shrink-0 ml-3">
                                    <span class="text-[12px] font-mono font-semibold tabular-nums text-[#171717]">
                                        Rp {{ number_format($row->total_book_value, 0, ',', '.') }}
                                    </span>
                                    <span class="ml-1.5 text-[11px] font-mono text-[#737373]">
                                        {{ $row->proportion }}%
                                    </span>
                                </div>
                            </div>
                            {{-- Proportion bar --}}
                            <div class="w-full bg-[#f5f5f5] rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full transition-all"
                                     style="width: {{ $row->proportion }}%; background-color: {{ $barColors[$i % count($barColors)] }}; opacity: 0.85;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- RIGHT: Asset Status Breakdown (2/5) --}}
        <div class="xl:col-span-2 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <div class="mb-4">
                <h2 class="text-[13px] font-semibold text-[#171717]">Status Portofolio Aset</h2>
                <p class="text-[11px] text-[#737373] mt-0.5">Distribusi berdasarkan kondisi operasional</p>
            </div>

            @php
                $totalUnits = $activeCount + $fullyDepreciatedCount + $disposedCount;
                $activePct  = $totalUnits > 0 ? round($activeCount / $totalUnits * 100) : 0;
                $fdPct      = $totalUnits > 0 ? round($fullyDepreciatedCount / $totalUnits * 100) : 0;
                $disPct     = $totalUnits > 0 ? round($disposedCount / $totalUnits * 100) : 0;
            @endphp

            <div class="space-y-3">
                {{-- Active --}}
                <div class="flex items-center gap-3 p-3 rounded-lg bg-[#f0fdf4] border border-emerald-100">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#00c950] shrink-0"></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-[12px] font-medium text-[#171717]">Aktif</p>
                        <p class="text-[11px] text-[#737373]">Beroperasi normal</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[18px] font-mono font-semibold tabular-nums text-[#171717]">{{ $activeCount }}</p>
                        <p class="text-[11px] font-mono text-[#737373]">{{ $activePct }}%</p>
                    </div>
                </div>

                {{-- Fully Depreciated --}}
                <div class="flex items-center gap-3 p-3 rounded-lg bg-[#fffbeb] border border-amber-100">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#f59e0b] shrink-0"></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-[12px] font-medium text-[#171717]">Habis Susut</p>
                        <p class="text-[11px] text-[#737373]">Fully depreciated</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[18px] font-mono font-semibold tabular-nums text-[#171717]">{{ $fullyDepreciatedCount }}</p>
                        <p class="text-[11px] font-mono text-[#737373]">{{ $fdPct }}%</p>
                    </div>
                </div>

                {{-- Disposed --}}
                <div class="flex items-center gap-3 p-3 rounded-lg bg-[#fff1f2] border border-rose-100">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#e11d48] shrink-0"></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-[12px] font-medium text-[#171717]">Dilepas</p>
                        <p class="text-[11px] text-[#737373]">Disposed / retired</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[18px] font-mono font-semibold tabular-nums text-[#171717]">{{ $disposedCount }}</p>
                        <p class="text-[11px] font-mono text-[#737373]">{{ $disPct }}%</p>
                    </div>
                </div>

                {{-- Stacked bar visual --}}
                @if($totalUnits > 0)
                    <div class="mt-2 w-full flex h-2 rounded-full overflow-hidden gap-0.5">
                        @if($activePct > 0)
                            <div class="bg-[#00c950] transition-all" style="width: {{ $activePct }}%"></div>
                        @endif
                        @if($fdPct > 0)
                            <div class="bg-[#f59e0b] transition-all" style="width: {{ $fdPct }}%"></div>
                        @endif
                        @if($disPct > 0)
                            <div class="bg-[#e11d48] transition-all" style="width: {{ $disPct }}%"></div>
                        @endif
                    </div>
                    <p class="text-[11px] font-mono text-[#737373]">Total: {{ $totalUnits }} unit terdaftar</p>
                @else
                    <p class="text-[12px] text-[#737373] text-center py-2">Belum ada data aset</p>
                @endif
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         AUDIT TRAIL — Last 5 Journal Entries
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        {{-- Table Header --}}
        <div class="flex items-center justify-between px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa]">
            <div>
                <h2 class="text-[13px] font-semibold text-[#171717]">Jejak Audit Jurnal</h2>
                <p class="text-[11px] text-[#737373] mt-0.5">5 entri jurnal terakhir yang diposting</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('acquisitions.index') }}"
                   class="text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                    Lihat Semua →
                </a>
            </div>
        </div>

        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">
                        No. Referensi
                    </th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">
                        Tanggal
                    </th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">
                        Keterangan
                    </th>
                    <th class="px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">
                        Total Nominal
                    </th>
                    <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">
                        Aksi
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse($recentJournals as $journal)
                    @php
                        $noRef = $journal->no_ref ?? '';
                        $isAcq = str_starts_with($noRef, 'ACQ-') || str_starts_with($noRef, 'JRN-ACQ-');
                        $isDep = str_starts_with($noRef, 'JRN-DEP-');
                        $badgeClass = $isAcq
                            ? 'bg-[#d7defd] text-[#432dd7] border-[#a6a5fe]'
                            : ($isDep
                                ? 'bg-[#fffbeb] text-[#b45309] border-amber-200'
                                : 'bg-[#f5f5f5] text-[#525252] border-[#e5e5e5]');
                        $badgeLabel = $isAcq ? 'ACQ' : ($isDep ? 'DEP' : 'JRN');
                    @endphp
                    <tr class="h-[44px] hover:bg-[#fafafa] transition-colors">
                        <td class="px-5">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold border {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                                <span class="font-mono text-[12px] text-[#432dd7] font-medium">
                                    {{ $noRef ?: '—' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4">
                            <span class="font-mono text-[12px] text-[#525252]">
                                {{ $journal->transaction_date?->format('d M Y') ?? '—' }}
                            </span>
                        </td>
                        <td class="px-4">
                            <span class="text-[13px] text-[#171717] truncate max-w-[260px] block">
                                {{ $journal->description ?? '—' }}
                            </span>
                        </td>
                        <td class="px-5 text-right">
                            <span class="font-mono font-semibold tabular-nums text-[13px] text-[#171717]">
                                Rp {{ number_format((float)$journal->total_debit, 0, ',', '.') }}
                            </span>
                        </td>
                        <td class="px-5 text-center">
                            @if($isAcq)
                                {{-- Link to acquisition show via journal's acquisition record --}}
                                @php $acqRecord = $journal->acquisition->first(); @endphp
                                @if($acqRecord)
                                    <a href="{{ route('acquisitions.show', $acqRecord->acquisition_id) }}"
                                       class="inline-flex items-center gap-1 text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                        Detail
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                                        </svg>
                                    </a>
                                @else
                                    <span class="text-[12px] text-[#737373]">—</span>
                                @endif
                            @elseif($isDep)
                                <a href="{{ route('depreciations.show', $journal->journal_id) }}"
                                   class="inline-flex items-center gap-1 text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                    Detail
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                                    </svg>
                                </a>
                            @else
                                <span class="text-[12px] text-[#737373]">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center">
                            <svg class="w-8 h-8 text-[#d4d4d4] mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <p class="text-[13px] text-[#737373]">Belum ada jurnal yang diposting</p>
                            <p class="text-[11px] text-[#737373] mt-1">Mulai dengan mencatat perolehan aset pertama</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Table Footer --}}
        @if($recentJournals->isNotEmpty())
            <div class="px-5 py-3 border-t border-[#e5e5e5] bg-[#fafafa] flex items-center justify-between">
                <span class="text-[11px] text-[#737373]">
                    Menampilkan {{ $recentJournals->count() }} entri terbaru
                </span>
                <span class="text-[11px] font-mono text-[#737373]">
                    Double-entry · Balance verified
                </span>
            </div>
        @endif
    </div>

</div>

@push('scripts')
<script>
function dashboard() {
    return {
        // Placeholder for future Alpine.js interactivity
        // e.g. real-time refresh, animated counters
    };
}
</script>
@endpush
@endsection
