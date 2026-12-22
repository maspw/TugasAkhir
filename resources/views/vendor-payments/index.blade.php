@extends('layouts.app')

@section('title', 'Pembayaran Pemasok')
@section('breadcrumb', 'Transaksi Aset / Pembayaran Pemasok')

@section('content')
    @php
        $statusLabels = [
            'partial'        => ['label' => 'Dibayar Sebagian', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
            'unpaid'         => ['label' => 'Belum Lunas', 'class' => 'bg-rose-50 text-alert-crimson border-rose-200'],
            'paid'           => ['label' => 'Lunas', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'not_applicable' => ['label' => 'N/A', 'class' => 'bg-fog text-iron border-mist'],
        ];
    @endphp

    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Pelunasan Utang Usaha</p>
                <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx">
                    Pembayaran Pemasok
                </h1>
                <p class="mt-1 text-[13px] text-slate">
                    Cari faktur perolehan kredit lalu catat pelunasan. Jurnal otomatis: Debit Utang Usaha (2-1100), Kredit Kas/Bank (1-1100).
                </p>
            </div>
        </div>

        {{-- Summary --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-xl border border-mist bg-surface p-4">
                <p class="text-xs font-medium text-slate">Total Pembayaran Tercatat</p>
                <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-onyx">
                    Rp {{ number_format($totalPaid, 2, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-mist bg-surface p-4">
                <p class="text-xs font-medium text-slate">Jumlah Transaksi Pembayaran</p>
                <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-onyx">
                    {{ number_format($totalCount, 0, ',', '.') }}
                    <span class="text-xs font-sans font-normal text-slate">pembayaran</span>
                </p>
            </div>
        </div>

        {{-- Invoice Search --}}
        <div class="rounded-xl border border-mist bg-surface p-5">
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Cari Faktur Pemasok</h2>
            <p class="mt-1 text-[12px] text-slate">
                Hanya faktur dengan sumber <strong>Kredit / Utang Usaha</strong> dan status belum lunas yang dapat diproses.
            </p>

            <form method="GET" action="{{ route('vendor-payments.index') }}" class="mt-4 flex flex-col sm:flex-row gap-2">
                <input type="text" name="invoice_no" value="{{ $invoiceNo }}"
                       placeholder="Masukkan nomor faktur, mis. INV-202612-0001"
                       class="h-9 flex-1 rounded-md border border-mist bg-surface px-3 text-[13px] font-mono text-onyx placeholder:text-slate placeholder:font-sans focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                <button type="submit"
                        class="h-9 rounded-md bg-brand hover:bg-brand-hover px-4 text-[13px] font-medium text-white transition-colors">
                    Cari Faktur
                </button>
                @if ($invoiceNo !== '')
                    <a href="{{ route('vendor-payments.index') }}"
                       class="inline-flex items-center justify-center h-9 px-3 rounded-md border border-mist bg-surface text-[13px] text-slate hover:bg-fog">
                        Reset
                    </a>
                @endif
            </form>

            @if ($notice)
                <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-[12px] text-amber-700">
                    {{ $notice }}
                </div>
            @endif

            @if ($invoiceNo !== '')
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-fog border-y border-mist h-[40px]">
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">No. Faktur</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Vendor</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Tanggal</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Total</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Dibayar</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Sisa Utang</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Status</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-mist text-sm">
                            @forelse ($eligible as $acq)
                                @php
                                    $paid = (float) ($acq->total_paid ?? 0);
                                    $remaining = max(0, (float) $acq->total_amount - $paid);
                                    $status = $statusLabels[$acq->payment_status] ?? $statusLabels['not_applicable'];
                                @endphp
                                <tr class="h-[46px] hover:bg-paper">
                                    <td class="px-4 font-mono text-xs font-medium text-onyx whitespace-nowrap">{{ $acq->invoice_no }}</td>
                                    <td class="px-4 text-iron">{{ $acq->vendor_name }}</td>
                                    <td class="px-4 font-mono tabular-nums text-iron whitespace-nowrap">{{ $acq->acquisition_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 text-right font-mono tabular-nums text-onyx whitespace-nowrap">Rp {{ number_format((float) $acq->total_amount, 2, ',', '.') }}</td>
                                    <td class="px-4 text-right font-mono tabular-nums text-iron whitespace-nowrap">Rp {{ number_format($paid, 2, ',', '.') }}</td>
                                    <td class="px-4 text-right font-mono tabular-nums font-semibold text-onyx whitespace-nowrap">Rp {{ number_format($remaining, 2, ',', '.') }}</td>
                                    <td class="px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $status['class'] }}">
                                            {{ $status['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 text-center whitespace-nowrap">
                                        <a href="{{ route('vendor-payments.create', $acq) }}"
                                           class="inline-flex items-center rounded-md border border-brand-border bg-brand-soft px-2.5 py-1 text-[11px] font-medium text-near-black hover:bg-emerald-100">
                                            Bayar
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                @if (! $notice)
                                    <tr>
                                        <td colspan="8" class="px-5 py-8 text-center text-[13px] text-slate">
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
        <div class="rounded-xl border border-mist bg-surface overflow-hidden">
            <div class="px-5 py-4 border-b border-mist">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Riwayat Pembayaran</h2>
                <p class="mt-0.5 text-xs text-slate">Seluruh pembayaran pemasok tenant aktif beserta bukti jurnalnya.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-fog border-b border-mist h-[40px]">
                            <th class="px-5 text-[11px] font-semibold uppercase tracking-wider text-slate">Tanggal</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">No. Faktur</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Vendor</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Akun Kredit</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Nominal</th>
                            <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Jurnal</th>
                            <th class="px-5 text-[11px] font-semibold uppercase tracking-wider text-slate text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist text-sm">
                        @forelse ($payments as $payment)
                            <tr class="h-[46px] hover:bg-paper">
                                <td class="px-5 font-mono tabular-nums text-iron whitespace-nowrap">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                                <td class="px-4 font-mono text-xs font-medium text-onyx whitespace-nowrap">{{ $payment->acquisition?->invoice_no ?? '—' }}</td>
                                <td class="px-4 text-iron">{{ $payment->acquisition?->vendor_name ?? '—' }}</td>
                                <td class="px-4 font-mono text-xs text-iron whitespace-nowrap">
                                    {{ $payment->paymentAccount?->account_code }} — {{ $payment->paymentAccount?->account_name }}
                                </td>
                                <td class="px-4 text-right font-mono tabular-nums font-semibold text-onyx whitespace-nowrap">
                                    Rp {{ number_format((float) $payment->amount, 2, ',', '.') }}
                                </td>
                                <td class="px-4 font-mono text-xs text-brand whitespace-nowrap">{{ $payment->journal?->no_ref }}</td>
                                <td class="px-5 text-center whitespace-nowrap">
                                    <a href="{{ route('vendor-payments.show', $payment) }}"
                                       class="text-[12px] font-medium text-brand hover:underline underline-offset-2">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <p class="text-sm font-medium text-onyx">Belum ada pembayaran pemasok</p>
                                    <p class="mt-1 text-[13px] text-slate">Cari faktur kredit di atas untuk mencatat pelunasan pertama.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="border-t border-mist px-4 py-3 bg-paper">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
