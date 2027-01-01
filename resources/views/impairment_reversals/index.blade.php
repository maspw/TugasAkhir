@extends('layouts.app')

@section('title', 'Pembalikan Penurunan Nilai (PSAK 48)')
@section('breadcrumb', 'Penurunan Nilai / Pembalikan Kerugian (PSAK 48)')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                PEMBALIKAN KERUGIAN PENURUNAN NILAI (PSAK 48 PAR. 114–122)
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Pembalikan Penurunan Nilai Aset
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Riwayat pemulihan nilai tercatat aset (<em>reversal of impairment loss</em>) beserta jurnal otomatis ke akun <span class="font-mono">{{ config('accounting.accounts.accumulated_impairment') }}</span> &amp; <span class="font-mono">{{ config('accounting.accounts.impairment_reversal_income') }}</span>.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('impairments.index') }}"
               class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-iron hover:bg-fog">
                ← Daftar Penurunan Nilai
            </a>
            @if(in_array(auth()->user()?->role, ['admin', 'staff_aset'], true))
                <a href="{{ route('impairment-reversals.create') }}"
                   class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-brand text-white text-[13px] font-medium hover:bg-brand-hover transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    Catat Pembalikan Kerugian
                </a>
            @endif
        </div>
    </div>

    {{-- Summary Card --}}
    <div class="rounded-xl border border-mist bg-surface p-5 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Total Pembalikan Penurunan Nilai</p>
            <p class="mt-1 text-2xl font-mono font-semibold tabular-nums text-signal-green">
                Rp {{ number_format($totalReversed, 0, ',', '.') }}
            </p>
        </div>
        <span class="text-[11px] font-mono text-slate bg-fog border border-mist px-2.5 py-1 rounded">
            PSAK 48 · REVERSAL
        </span>
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-fog border-b border-mist">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Tanggal</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Aset</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">No. Jurnal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">NBV Sebelum</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Batas Historis</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Nominal Pembalikan</th>
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Bukti Perubahan Estimasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                @forelse ($reversals as $rev)
                    <tr class="h-[46px] hover:bg-paper transition-colors">
                        <td class="px-5 font-mono text-[12px] text-iron whitespace-nowrap">
                            {{ $rev->reversal_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="px-4">
                            <p class="font-medium text-onyx">{{ $rev->asset?->asset_name ?? '—' }}</p>
                            <p class="text-[11px] font-mono text-brand">{{ $rev->asset?->asset_code ?? '—' }}</p>
                        </td>
                        <td class="px-4 font-mono text-[12px] text-brand whitespace-nowrap">
                            {{ $rev->journal?->no_ref ?? '—' }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                            Rp {{ number_format((float) $rev->carrying_amount_before, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                            Rp {{ number_format((float) $rev->hypothetical_carrying_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-signal-green whitespace-nowrap">
                            Rp {{ number_format((float) $rev->reversal_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-[12px] text-iron max-w-[240px] truncate" title="{{ $rev->reason }}">
                            {{ $rev->reason ?: '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-[13px] text-slate">
                            Belum ada catatan pembalikan penurunan nilai aset tetap.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reversals->links() }}

</div>
@endsection
