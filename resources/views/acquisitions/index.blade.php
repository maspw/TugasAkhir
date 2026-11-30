@extends('layouts.app')

@section('title', 'Perolehan Aset Tetap')
@section('breadcrumb', 'Perolehan Aset Tetap')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Modul Transaksi Aset</p>
            <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-[#171717]">
                Perolehan Aset Tetap
            </h1>
        </div>

        <a href="{{ route('acquisitions.create') }}"
           class="inline-flex items-center gap-2 rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-4 py-2 text-sm font-medium text-[#0a0a0a] transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Catat Perolehan Baru
        </a>
    </div>

    {{-- Clean Summary Strip (No gradients) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Total Transaksi Perolehan</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                {{ number_format($totalCount, 0, ',', '.') }}
                <span class="text-xs font-sans font-normal text-[#737373]">unit tercatat</span>
            </p>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Akumulasi Nilai Perolehan Aset</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float) $totalValue, 2, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- High-Density Financial Data Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[40px]">
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Kode Aset</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Nama Aset</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Kategori</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Vendor &amp; No. Faktur</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Metode Bayar</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Harga Perolehan</th>
                        <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Bukti Jurnal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] text-sm">
                    @forelse($acquisitions as $acq)
                        <tr class="h-[44px] hover:bg-[#fafafa] transition-colors">
                            <td class="px-4 py-2.5 font-mono text-xs font-medium tabular-nums text-[#171717] whitespace-nowrap">
                                {{ $acq->asset->asset_code }}
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-[#171717]">{{ $acq->asset->asset_name }}</div>
                                <div class="text-xs text-[#737373] font-mono tabular-nums">
                                    {{ $acq->asset->acquisition_date?->format('d/m/Y') }}
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-[#525252] whitespace-nowrap">
                                {{ $acq->asset->category?->category_name ?? '-' }}
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="text-[#171717]">{{ $acq->vendor_name }}</div>
                                <div class="text-xs font-mono text-[#737373]">
                                    {{ $acq->invoice_number ?: 'Tanpa No. Faktur' }}
                                </div>
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                @php
                                    $methodLabels = [
                                        'tunai' => 'Tunai / Bank',
                                        'kredit' => 'Kredit / Utang',
                                        'hibah' => 'Hibah Aset',
                                    ];
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-[#f5f5f5] text-[#525252] border border-[#e5e5e5]">
                                    {{ $methodLabels[$acq->payment_method] ?? ucfirst($acq->payment_method) }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono tabular-nums text-right font-medium text-[#171717] whitespace-nowrap">
                                Rp {{ number_format((float) $acq->asset->acquisition_cost, 2, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <a href="{{ route('acquisitions.show', $acq->acquisition_id) }}"
                                   class="inline-flex items-center gap-1.5 font-mono text-xs font-medium tabular-nums text-[#432dd7] hover:text-[#4f39f6] hover:underline">
                                    {{ $acq->journal->no_ref }}
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <p class="text-sm font-medium text-[#171717]">Belum ada transaksi perolehan aset</p>
                                <p class="mt-1 text-xs text-[#737373]">
                                    Klik tombol <strong>Catat Perolehan Baru</strong> untuk merekam aset dan membentuk jurnal umum otomatis.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($acquisitions->hasPages())
            <div class="border-t border-[#e5e5e5] px-4 py-3 bg-[#fafafa]">
                {{ $acquisitions->links() }}
            </div>
        @endif
    </div>
@endsection
