@extends('layouts.app')

@section('title', 'Penurunan Nilai (PSAK 48)')
@section('breadcrumb', 'Transaksi Aset / Penurunan Nilai (PSAK 48)')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                PENGUJIAN PENURUNAN NILAI ASET (PSAK 48)
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Penurunan Nilai Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Riwayat pencatatan rugi penurunan nilai (*impairment loss*) beserta jurnal otomatis ke akun <span class="font-mono">5-1200</span> &amp; <span class="font-mono">1-2195</span>.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('impairment-reversals.index') }}"
               class="inline-flex items-center h-9 px-4 rounded-md border border-[#a6a5fe] bg-[#d7defd] text-[#432dd7] text-[13px] font-medium hover:bg-[#c4cafd] transition-colors">
                Pembalikan Kerugian (PSAK 48)
            </a>
            @if(in_array(auth()->user()?->role, ['admin', 'staff_aset'], true))
                <a href="{{ route('impairments.create') }}"
                   class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    Catat Penurunan Nilai
                </a>
            @endif
        </div>
    </div>

    {{-- Summary Card --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Total Akumulasi Rugi Penurunan Nilai</p>
            <p class="mt-1 text-2xl font-mono font-semibold tabular-nums text-[#e11d48]">
                Rp {{ number_format($totalLoss, 0, ',', '.') }}
            </p>
        </div>
        <span class="text-[11px] font-mono text-[#737373] bg-[#f5f5f5] border border-[#e5e5e5] px-2.5 py-1 rounded">
            PSAK 48 · IMPAIRMENT
        </span>
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Tanggal</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aset</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">No. Jurnal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Tercatat Awal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Jumlah Terpulihkan</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Rugi Penurunan</th>
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Indikasi / Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse ($impairments as $imp)
                    <tr class="h-[46px] hover:bg-[#fafafa] transition-colors">
                        <td class="px-5 font-mono text-[12px] text-[#525252] whitespace-nowrap">
                            {{ $imp->assessment_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="px-4">
                            <p class="font-medium text-[#171717]">{{ $imp->asset?->asset_name ?? '—' }}</p>
                            <p class="text-[11px] font-mono text-[#432dd7]">{{ $imp->asset?->asset_code ?? '—' }}</p>
                        </td>
                        <td class="px-4 font-mono text-[12px] text-[#432dd7] whitespace-nowrap">
                            {{ $imp->journal?->no_ref ?? '—' }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#525252] whitespace-nowrap">
                            Rp {{ number_format((float) $imp->carrying_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                            Rp {{ number_format((float) $imp->recoverable_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#e11d48] whitespace-nowrap">
                            Rp {{ number_format((float) $imp->impairment_loss, 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-[12px] text-[#525252] max-w-[240px] truncate" title="{{ $imp->reason }}">
                            {{ $imp->reason ?: '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                            Belum ada catatan penurunan nilai aset tetap.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $impairments->links() }}

</div>
@endsection
