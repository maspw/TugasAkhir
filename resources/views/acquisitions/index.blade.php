@extends('layouts.app')

@section('title', 'Perolehan Aset Tetap')
@section('breadcrumb', 'Perolehan Aset Tetap')

@section('content')
    @php
        $sourceLabels = [
            'cash'   => 'Tunai / Bank',
            'credit' => 'Kredit / Utang',
            'grant'  => 'Hibah',
            'gift'   => 'Sumbangan',
        ];
        $statusLabels = [
            'paid'           => ['label' => 'Lunas', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'partial'        => ['label' => 'Dibayar Sebagian', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
            'unpaid'         => ['label' => 'Belum Lunas', 'class' => 'bg-rose-50 text-alert-crimson border-rose-200'],
            'not_applicable' => ['label' => 'N/A', 'class' => 'bg-fog text-iron border-mist'],
        ];
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Modul Transaksi Aset</p>
            <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx">
                Perolehan Aset Tetap
            </h1>
        </div>

        <a href="{{ route('acquisitions.create') }}"
           class="inline-flex items-center gap-2 rounded-md bg-brand hover:bg-brand-hover px-4 py-2 text-sm font-medium text-white transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Catat Perolehan Baru
        </a>
    </div>

    {{-- Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-xs font-medium text-slate">Total Dokumen Perolehan</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-onyx">
                {{ number_format($totalCount, 0, ',', '.') }}
                <span class="text-xs font-sans font-normal text-slate">dokumen faktur</span>
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-xs font-medium text-slate">Akumulasi Nilai Perolehan</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format($totalValue, 2, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Search Bar --}}
    <form method="GET" action="{{ route('acquisitions.index') }}" class="mb-4 flex flex-col sm:flex-row gap-2">
        <input type="text" name="q" value="{{ $search ?? '' }}"
               placeholder="Cari Kode ACQ, Vendor, atau No. Faktur Vendor..."
               class="h-9 flex-1 rounded-md border border-mist bg-surface px-3 text-sm text-onyx placeholder:text-slate focus:border-brand focus:outline-none">
        <button type="submit" class="h-9 px-4 rounded-md bg-brand hover:bg-brand-hover text-white text-sm font-medium transition-colors cursor-pointer">
            Cari
        </button>
        @if(!empty($search))
            <a href="{{ route('acquisitions.index') }}" class="inline-flex items-center justify-center h-9 px-3 rounded-md border border-mist bg-surface text-sm text-slate hover:bg-fog">
                Reset
            </a>
        @endif
    </form>

    {{-- Document Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-fog border-b border-mist h-[40px]">
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Kode ACQ</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Faktur Vendor</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Vendor / Pemberi</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Tanggal</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Sumber</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-center">Item</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Total</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Status</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Bukti Jurnal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist text-sm">
                    @forelse($acquisitions as $acq)
                        <tr class="h-[44px] hover:bg-paper transition-colors">
                            <td class="px-4 py-2.5 font-mono text-xs font-semibold tabular-nums text-brand whitespace-nowrap">
                                <a href="{{ route('acquisitions.show', $acq->acquisition_id) }}" class="hover:underline">
                                    {{ $acq->acquisition_code }}
                                </a>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs tabular-nums text-iron whitespace-nowrap">
                                {{ $acq->invoice_no ?: '—' }}
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-onyx">{{ $acq->vendor_name }}</div>
                                @if($acq->reference_document_no)
                                    <div class="text-xs font-mono text-slate">Ref: {{ $acq->reference_document_no }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-iron whitespace-nowrap font-mono tabular-nums">
                                {{ $acq->acquisition_date?->format('d/m/Y') }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-fog text-iron border border-mist">
                                    {{ $sourceLabels[$acq->source_type] ?? ucfirst($acq->source_type) }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-center font-mono tabular-nums text-onyx">
                                {{ $acq->items_count }}
                            </td>
                            <td class="px-4 py-2.5 font-mono tabular-nums text-right font-medium text-onyx whitespace-nowrap">
                                Rp {{ number_format((float) $acq->total_amount, 2, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                @php $status = $statusLabels[$acq->payment_status] ?? $statusLabels['not_applicable']; @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $status['class'] }}">
                                    {{ $status['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <a href="{{ route('acquisitions.show', $acq->acquisition_id) }}"
                                   class="inline-flex items-center gap-1.5 font-mono text-xs font-medium tabular-nums text-brand hover:text-brand-hover hover:underline">
                                    {{ $acq->journal->no_ref }}
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center">
                                <p class="text-sm font-medium text-onyx">Belum ada dokumen perolehan aset</p>
                                <p class="mt-1 text-xs text-slate">
                                    Klik tombol <strong>Catat Perolehan Baru</strong> untuk merekam item dan membentuk jurnal umum otomatis.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($acquisitions->hasPages())
            <div class="border-t border-mist px-4 py-3 bg-paper">
                {{ $acquisitions->links() }}
            </div>
        @endif
    </div>
@endsection
