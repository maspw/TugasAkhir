@extends('layouts.app')

@section('title', 'Detail Analisis EAC')
@section('breadcrumb', 'Rekomendasi EAC / Detail')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                LAPORAN ANALISIS EQUIVALENT ANNUAL COST
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                {{ $recommendation->asset?->asset_name ?? '—' }} vs {{ $recommendation->challenger_name }}
            </h1>
            <p class="mt-1 text-[13px] font-mono text-[#432dd7]">
                {{ $recommendation->asset?->asset_code }} &middot; Diskonto: {{ number_format((float)$recommendation->discount_rate * 100, 2) }}%
            </p>
        </div>

        <a href="{{ route('recommendations.eac.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#525252] hover:bg-[#f5f5f5]">
            ← Kembali
        </a>
    </div>

    @php
        $badge = match ($recommendation->recommendation_status) {
            'replace_now' => ['bg-[#fff1f2] text-[#e11d48] border-rose-200', 'SEGERA GANTI'],
            'monitor'     => ['bg-[#fffbeb] text-[#b45309] border-amber-200', 'PANTAU'],
            default       => ['bg-[#f0fdf4] text-[#15803d] border-emerald-200', 'PERTAHANKAN'],
        };
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">EAC Defender (Aset Lama)</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float)$recommendation->defender_eac, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#a6a5fe] bg-[#d7defd]/30 p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#432dd7]">EAC Challenger (Aset Baru)</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-[#432dd7]">
                Rp {{ number_format((float)$recommendation->challenger_eac, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Keputusan</p>
            <div class="mt-2 flex items-center justify-between">
                <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border {{ $badge[0] }}">
                    {{ $badge[1] }}
                </span>
                <span class="font-mono text-xs text-[#525252]">
                    Selisih: Rp {{ number_format((float)$recommendation->annual_savings, 0, ',', '.') }}/thn
                </span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 space-y-2 text-[13px]">
            <h2 class="font-semibold text-[#171717] mb-2">Parameter Defender</h2>
            <div class="flex justify-between"><span class="text-[#737373]">Nilai Jual Saat Ini (P_now)</span><span class="font-mono">Rp {{ number_format((float)$recommendation->defender_current_value, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-[#737373]">Nilai Sisa Akhir (S_end)</span><span class="font-mono">Rp {{ number_format((float)$recommendation->defender_terminal_salvage, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-[#737373]">Sisa Umur Manfaat</span><span class="font-mono">{{ $recommendation->defender_remaining_years }} tahun</span></div>
            <div class="flex justify-between"><span class="text-[#737373]">OpEx Tahunan (AOC)</span><span class="font-mono">Rp {{ number_format((float)$recommendation->defender_annual_opex, 0, ',', '.') }}</span></div>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 space-y-2 text-[13px]">
            <h2 class="font-semibold text-[#171717] mb-2">Parameter Challenger ({{ $recommendation->challenger_name }})</h2>
            <div class="flex justify-between"><span class="text-[#737373]">Harga Beli Baru (I₀)</span><span class="font-mono">Rp {{ number_format((float)$recommendation->challenger_cost, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-[#737373]">Estimasi Nilai Sisa (S_new)</span><span class="font-mono">Rp {{ number_format((float)$recommendation->challenger_salvage, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-[#737373]">Umur Ekonomis</span><span class="font-mono">{{ $recommendation->challenger_life_years }} tahun</span></div>
            <div class="flex justify-between"><span class="text-[#737373]">OpEx Tahunan (AOC)</span><span class="font-mono">Rp {{ number_format((float)$recommendation->challenger_annual_opex, 0, ',', '.') }}</span></div>
        </div>
    </div>

</div>
@endsection
