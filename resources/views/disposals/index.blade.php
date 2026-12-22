@extends('layouts.app')

@section('title', 'Pelepasan Aset Tetap')
@section('breadcrumb', 'Transaksi Aset / Pelepasan Aset')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                PENGHENTIAN &amp; PELEPASAN ASET TETAP (PSAK 16)
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Pelepasan Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Daftar penghentian aset (Penjualan, Penghapusan, Tukar Tambah) beserta jurnal penutup nilai tercatat &amp; laba/rugi pelepasan.
            </p>
        </div>

        @if(in_array(auth()->user()?->role, ['admin', 'staff_aset'], true))
            <a href="{{ route('disposals.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-brand text-white text-[13px] font-medium hover:bg-brand-hover transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Catat Pelepasan Aset
            </a>
        @endif
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-fog border-b border-mist">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Tanggal</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Aset</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Tipe</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">No. Jurnal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Nilai Buku</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Proceeds</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Laba / Rugi</th>
                    <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                @forelse ($disposals as $disp)
                    @php
                        $gl = (float) $disp->gain_loss_amount;
                        $typeLabel = match ($disp->disposal_type) {
                            'sale'      => 'Sale',
                            'write_off' => 'Write-Off',
                            'trade_in'  => 'Trade-In',
                            default     => ucfirst($disp->disposal_type),
                        };
                    @endphp
                    <tr class="h-[46px] hover:bg-paper transition-colors">
                        <td class="px-5 font-mono text-[12px] text-iron whitespace-nowrap">
                            {{ $disp->disposal_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="px-4">
                            <p class="font-medium text-onyx">{{ $disp->asset?->asset_name ?? '—' }}</p>
                            <p class="text-[11px] font-mono text-brand">{{ $disp->asset?->asset_code ?? '—' }}</p>
                        </td>
                        <td class="px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-fog text-iron border border-mist">
                                {{ $typeLabel }}
                            </span>
                        </td>
                        <td class="px-4 font-mono text-[12px] text-brand whitespace-nowrap">
                            {{ $disp->journal?->no_ref ?? '—' }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                            Rp {{ number_format((float) $disp->book_value_snapshot, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-onyx whitespace-nowrap">
                            Rp {{ number_format((float) $disp->proceeds_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums whitespace-nowrap {{ $gl > 0 ? 'text-signal-green' : ($gl < 0 ? 'text-alert-crimson' : 'text-iron') }}">
                            {{ $gl > 0 ? '+' : ($gl < 0 ? '-' : '') }}Rp {{ number_format(abs($gl), 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-center whitespace-nowrap">
                            <a href="{{ route('disposals.show', $disp->disposal_id) }}"
                               class="text-[12px] font-medium text-brand hover:underline underline-offset-2">
                                Detail &amp; Jurnal
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-[13px] text-slate">
                            Belum ada catatan pelepasan aset tetap.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $disposals->links() }}

</div>
@endsection
