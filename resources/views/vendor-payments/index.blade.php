@extends('layouts.app')

@section('title', 'Pembayaran Pemasok')
@section('breadcrumb', 'Transaksi Aset / Pembayaran Pemasok')

@section('content')
    @php
        $statusLabels = [
            'partial'        => ['label' => 'Dibayar Sebagian', 'class' => 'bg-amber-50 text-[#b45309] border-amber-200'],
            'unpaid'         => ['label' => 'Belum Lunas', 'class' => 'bg-rose-50 text-[#e11d48] border-rose-200'],
            'paid'           => ['label' => 'Lunas', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'not_applicable' => ['label' => 'N/A', 'class' => 'bg-[#f5f5f5] text-[#525252] border-[#e5e5e5]'],
        ];
    @endphp

    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Pelunasan Utang Usaha</p>
                <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-[#171717]">
                    Pembayaran Pemasok
                </h1>
                <p class="mt-1 text-[13px] text-[#737373]">
                    Cari faktur perolehan kredit lalu catat pelunasan. Jurnal otomatis: Debit Utang Usaha (2-1100), Kredit Kas/Bank (1-1100).
                </p>
            </div>
        </div>

        {{-- Summary --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-xs font-medium text-[#737373]">Total Pembayaran Tercatat</p>
                <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                    Rp {{ number_format($totalPaid, 2, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-xs font-medium text-[#737373]">Jumlah Transaksi Pembayaran</p>
                <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                    {{ number_format($totalCount, 0, ',', '.') }}
                    <span class="text-xs font-sans font-normal text-[#737373]">pembayaran</span>
                </p>
            </div>
        </div>

        {{-- Invoice Search --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Cari Faktur Pemasok</h2>
            <p class="mt-1 text-[12px] text-[#737373]">
                Hanya faktur dengan sumber <strong>Kredit / Utang Usaha</strong> dan status belum lunas yang dapat diproses.
            </p>

            <form method="GET" action="{{ route('vendor-payments.index') }}" class="mt-4 flex flex-col sm:flex-row gap-2">
                <input type="text" name="invoice_no" value="{{ $invoiceNo }}"
                       placeholder="Masukkan nomor faktur, mis. INV-202612-0001"
                       class="h-9 flex-1 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] font-mono text-[#171717] placeholder:text-[#737373] placeholder:font-sans focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                <button type="submit"
                        class="h-9 rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-4 text-[13px] font-medium text-[#0a0a0a] transition-colors">
                    Cari Faktur
                </button>
                @if ($invoiceNo !== '')
                    <a href="{{ route('vendor-payments.index') }}"
                       class="inline-flex items-center justify-center h-9 px-3 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#737373] hover:bg-[#f5f5f5]">
                        Reset
                    </a>
                @endif
            </form>

            @if ($notice)
                <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-[12px] text-[#b45309]">
                    {{ $notice }}
                </div>
            @endif

            @if ($invoiceNo !== '')
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#f5f5f5] border-y border-[#e5e5e5] h-[40px]">
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">No. Faktur</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Vendor</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Tanggal</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Total</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Dibayar</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Sisa Utang</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Status</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5] text-sm">
                            @forelse ($eligible as $acq)
                                @php
                                    $paid = (float) ($acq->total_paid ?? 0);
                                    $remaining = max(0, (float) $acq->total_amount - $paid);
                                    $status = $statusLabels[$acq->payment_status] ?? $statusLabels['not_applicable'];
                                @endphp
                                <tr class="h-[46px] hover:bg-[#fafafa]">
                                    <td class="px-4 font-mono text-xs font-medium text-[#171717] whitespace-nowrap">{{ $acq->invoice_no }}</td>
                                    <td class="px-4 text-[#525252]">{{ $acq->vendor_name }}</td>
                                    <td class="px-4 font-mono tabular-nums text-[#525252] whitespace-nowrap">{{ $acq->acquisition_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">Rp {{ number_format((float) $acq->total_amount, 2, ',', '.') }}</td>
                                    <td class="px-4 text-right font-mono tabular-nums text-[#525252] whitespace-nowrap">Rp {{ number_format($paid, 2, ',', '.') }}</td>
                                    <td class="px-4 text-right font-mono tabular-nums font-semibold text-[#171717] whitespace-nowrap">Rp {{ number_format($remaining, 2, ',', '.') }}</td>
                                    <td class="px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $status['class'] }}">
                                            {{ $status['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 text-center whitespace-nowrap">
                                        <a href="{{ route('vendor-payments.create', $acq) }}"
                                           class="inline-flex items-center rounded-md border border-[#a6a5fe] bg-[#d7defd] px-2.5 py-1 text-[11px] font-medium text-[#0a0a0a] hover:bg-[#c6d2ff]">
                                            Bayar
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                @if (! $notice)
                                    <tr>
                                        <td colspan="8" class="px-5 py-8 text-center text-[13px] text-[#737373]">
                                            Tidak ada faktur kredit belum lunas yang cocok dengan pencarian.
                                        </td>
                                    </tr>
                                @endif
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Payment History --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#e5e5e5]">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Riwayat Pembayaran</h2>
                <p class="mt-0.5 text-xs text-[#737373]">Seluruh pembayaran pemasok tenant aktif beserta bukti jurnalnya.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[40px]">
                            <th class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Tanggal</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">No. Faktur</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Vendor</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Akun Kredit</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Nominal</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Jurnal</th>
                            <th class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5] text-sm">
                        @forelse ($payments as $payment)
                            <tr class="h-[46px] hover:bg-[#fafafa]">
                                <td class="px-5 font-mono tabular-nums text-[#525252] whitespace-nowrap">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                                <td class="px-4 font-mono text-xs font-medium text-[#171717] whitespace-nowrap">{{ $payment->acquisition?->invoice_no ?? '—' }}</td>
                                <td class="px-4 text-[#525252]">{{ $payment->acquisition?->vendor_name ?? '—' }}</td>
                                <td class="px-4 font-mono text-xs text-[#525252] whitespace-nowrap">
                                    {{ $payment->paymentAccount?->account_code }} — {{ $payment->paymentAccount?->account_name }}
                                </td>
                                <td class="px-4 text-right font-mono tabular-nums font-semibold text-[#171717] whitespace-nowrap">
                                    Rp {{ number_format((float) $payment->amount, 2, ',', '.') }}
                                </td>
                                <td class="px-4 font-mono text-xs text-[#432dd7] whitespace-nowrap">{{ $payment->journal?->no_ref }}</td>
                                <td class="px-5 text-center whitespace-nowrap">
                                    <a href="{{ route('vendor-payments.show', $payment) }}"
                                       class="text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <p class="text-sm font-medium text-[#171717]">Belum ada pembayaran pemasok</p>
                                    <p class="mt-1 text-[13px] text-[#737373]">Cari faktur kredit di atas untuk mencatat pelunasan pertama.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="border-t border-[#e5e5e5] px-4 py-3 bg-[#fafafa]">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
