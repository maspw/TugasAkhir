@extends('layouts.app')

@section('title', 'Bukti Jurnal Penyusutan — ' . $journal->no_ref)
@section('breadcrumb', 'Penyusutan / ' . $journal->no_ref)

@section('content')
    @php
        $totalDebit = $journal->details->sum('debit');
        $totalKredit = $journal->details->sum('kredit');
        $isBalanced = (float) $totalDebit > 0 && round((float) $totalDebit, 2) === round((float) $totalKredit, 2);
        $period = $depreciations->first()?->period ?? '-';
    @endphp

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Bukti Jurnal Penyusutan Periodik</p>
            <div class="mt-1 flex items-center gap-3 flex-wrap">
                <h1 class="text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx font-mono">
                    {{ $journal->no_ref }}
                </h1>
                @if($isBalanced)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                        BALANCED
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-rose-50 text-alert-crimson border border-rose-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-alert-crimson"></span>
                        UNBALANCED
                    </span>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('depreciations.index') }}"
               class="rounded-md border border-mist bg-surface hover:bg-fog px-3.5 py-2 text-sm font-medium text-onyx transition-colors">
                &larr; Kembali ke Riwayat
            </a>
            <a href="{{ route('depreciations.create') }}"
               class="rounded-md bg-brand hover:bg-brand-hover px-3.5 py-2 text-sm font-medium text-white transition-colors">
                + Eksekusi Periode Lain
            </a>
        </div>
    </div>

    {{-- Official Double-Entry Journal Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-mist flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Entri Jurnal Umum (Double-Entry)</h2>
                <p class="text-xs text-slate mt-0.5">
                    Periode <span class="font-mono font-medium text-onyx">{{ $period }}</span> &bull;
                    Diposting pada <span class="font-mono tabular-nums">{{ $journal->transaction_date?->format('d/m/Y') }}</span> &bull;
                    {{ $journal->description }}
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-fog border-b border-mist h-[40px]">
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Kode Akun</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Nama Akun</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Tipe</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Debit</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist text-sm">
                    @foreach($journal->details as $detail)
                        <tr class="h-[44px] hover:bg-paper transition-colors">
                            <td class="px-5 py-2.5 font-mono text-xs font-semibold text-brand">
                                {{ $detail->account->account_code }}
                            </td>
                            <td class="px-5 py-2.5 font-medium text-onyx {{ (float) $detail->kredit > 0 ? 'pl-10 text-iron' : '' }}">
                                {{ $detail->account->account_name }}
                            </td>
                            <td class="px-5 py-2.5 text-xs text-slate">
                                {{ $detail->account->account_type }}
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-onyx">
                                Rp {{ number_format((float) $detail->debit, 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-onyx">
                                Rp {{ number_format((float) $detail->kredit, 2, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-fog border-t border-mist h-[44px] text-sm font-semibold">
                        <td colspan="3" class="px-5 text-onyx">Total Jurnal</td>
                        <td class="px-5 font-mono tabular-nums text-right text-onyx">
                            Rp {{ number_format((float) $totalDebit, 2, ',', '.') }}
                        </td>
                        <td class="px-5 font-mono tabular-nums text-right text-onyx">
                            Rp {{ number_format((float) $totalKredit, 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Asset Breakdown Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-mist">
            <h2 class="text-[16px] font-semibold text-onyx">Rincian Aset Disusutkan ({{ $depreciations->count() }} aset)</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-fog border-b border-mist h-[40px]">
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Kode Aset</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Nama Aset</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Status Aset</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Beban Periode Ini</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Akumulasi Penyusutan</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Nilai Buku Terkini</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist text-sm">
                    @foreach($depreciations as $dep)
                        <tr class="h-[44px] hover:bg-paper transition-colors">
                            <td class="px-5 py-2.5 font-mono text-xs font-medium text-onyx">
                                {{ $dep->asset->asset_code }}
                            </td>
                            <td class="px-5 py-2.5 font-medium text-onyx">
                                {{ $dep->asset->asset_name }}
                            </td>
                            <td class="px-5 py-2.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono uppercase {{ $dep->asset->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ $dep->asset->status }}
                                </span>
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right font-medium text-onyx">
                                Rp {{ number_format((float) $dep->depreciation_amount, 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-iron">
                                Rp {{ number_format((float) $dep->accumulated_depreciation, 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right font-medium text-brand">
                                Rp {{ number_format((float) $dep->asset->book_value, 2, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
