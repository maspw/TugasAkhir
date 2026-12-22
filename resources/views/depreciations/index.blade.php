@extends('layouts.app')

@section('title', 'Riwayat Penyusutan Aset')
@section('breadcrumb', 'Penyusutan Aset Tetap')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Modul Transaksi Aset</p>
            <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx">
                Penyusutan Aset Tetap Bulanan
            </h1>
        </div>

        <a href="{{ route('depreciations.create') }}"
           class="inline-flex items-center gap-2 rounded-md bg-brand hover:bg-brand-hover px-4 py-2 text-sm font-medium text-white transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Jalankan Penyusutan Bulanan
        </a>
    </div>

    {{-- Clean Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-xs font-medium text-slate">Total Periode Disusutkan</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-onyx">
                {{ number_format($totalPostedPeriods, 0, ',', '.') }}
                <span class="text-xs font-sans font-normal text-slate">periode buku</span>
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-xs font-medium text-slate">Total Beban Penyusutan Terposting</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format((float) $totalDepreciationPosted, 2, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- High-Density Financial Data Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-fog border-b border-mist h-[40px]">
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Periode</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Tanggal Posting</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Jumlah Aset</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Total Beban Penyusutan</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Status</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Bukti Jurnal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist text-sm">
                    @forelse($batches as $batch)
                        <tr class="h-[44px] hover:bg-paper transition-colors">
                            <td class="px-4 py-2.5 font-mono text-xs font-semibold tabular-nums text-onyx whitespace-nowrap">
                                {{ $batch->period }}
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs tabular-nums text-iron whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($batch->transaction_date)->format('d/m/Y') }}
                            </td>
                            <td class="px-4 py-2.5 font-mono tabular-nums text-right text-onyx whitespace-nowrap">
                                {{ number_format($batch->asset_count, 0, ',', '.') }} aset
                            </td>
                            <td class="px-4 py-2.5 font-mono tabular-nums text-right font-medium text-onyx whitespace-nowrap">
                                Rp {{ number_format((float) $batch->total_depreciation, 2, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                                    POSTED
                                </span>
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <a href="{{ route('depreciations.show', $batch->journal_id) }}"
                                   class="inline-flex items-center gap-1.5 font-mono text-xs font-medium tabular-nums text-brand hover:text-brand-hover hover:underline">
                                    {{ $batch->no_ref }}
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <p class="text-sm font-medium text-onyx">Belum ada riwayat penyusutan periodik</p>
                                <p class="mt-1 text-xs text-slate">
                                    Klik tombol <strong>Jalankan Penyusutan Bulanan</strong> untuk menghitung dan memposting beban penyusutan aset aktif.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($batches->hasPages())
            <div class="border-t border-mist px-4 py-3 bg-paper">
                {{ $batches->links() }}
            </div>
        @endif
    </div>
@endsection
