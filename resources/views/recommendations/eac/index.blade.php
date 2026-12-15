@extends('layouts.app')

@section('title', 'Rekomendasi Penggantian EAC')
@section('breadcrumb', 'Analitik Prediktif / Rekomendasi EAC')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                EQUIVALENT ANNUAL COST · DEFENDER VS CHALLENGER
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Rekomendasi Penggantian Aset Tetap (EAC)
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Analisis kelayakan ekonomi penggantian aset lama (*Defender*) dengan aset baru (*Challenger*) berbasis *time value of money*.
            </p>
        </div>

        @if(in_array(auth()->user()?->role, ['admin', 'staff_aset'], true))
            <a href="{{ route('recommendations.eac.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Buat Analisis EAC
            </a>
        @endif
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aset Direkomendasikan Segera Ganti</p>
            <p class="mt-1 text-2xl font-mono font-semibold tabular-nums text-[#e11d48]">
                {{ $replaceNowCount }} unit
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Total Potensi Penghematan Tahunan</p>
            <p class="mt-1 text-2xl font-mono font-semibold tabular-nums text-[#00c950]">
                Rp {{ number_format($totalPotentialSavings, 0, ',', '.') }} / thn
            </p>
        </div>
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Tanggal</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Defender (Aset Lama)</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Challenger (Kandidat Baru)</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">EAC Defender</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">EAC Challenger</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Keputusan</th>
                    <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse ($recommendations as $rec)
                    @php
                        $badge = match ($rec->recommendation_status) {
                            'replace_now' => ['bg-[#fff1f2] text-[#e11d48] border-rose-200', 'SEGERA GANTI'],
                            'monitor'     => ['bg-[#fffbeb] text-[#b45309] border-amber-200', 'PANTAU'],
                            default       => ['bg-[#f0fdf4] text-[#15803d] border-emerald-200', 'PERTAHANKAN'],
                        };
                    @endphp
                    <tr class="h-[46px] hover:bg-[#fafafa] transition-colors">
                        <td class="px-5 font-mono text-[12px] text-[#525252] whitespace-nowrap">
                            {{ $rec->analysis_date?->format('d M Y') ?? $rec->forecast_year }}
                        </td>
                        <td class="px-4">
                            <p class="font-medium text-[#171717]">{{ $rec->asset?->asset_name ?? '—' }}</p>
                            <p class="text-[11px] font-mono text-[#432dd7]">{{ $rec->asset?->asset_code ?? '—' }}</p>
                        </td>
                        <td class="px-4 text-[#171717]">{{ $rec->challenger_name ?? '—' }}</td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                            Rp {{ number_format((float)$rec->defender_eac, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#432dd7] whitespace-nowrap">
                            Rp {{ number_format((float)$rec->challenger_eac, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border {{ $badge[0] }}">
                                {{ $badge[1] }}
                            </span>
                        </td>
                        <td class="px-5 text-center whitespace-nowrap">
                            <a href="{{ route('recommendations.eac.show', $rec->replacement_recommendation_id) }}"
                               class="text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                Detail Analisis
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                            Belum ada analisis rekomendasi penggantian EAC.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $recommendations->links() }}

</div>
@endsection
