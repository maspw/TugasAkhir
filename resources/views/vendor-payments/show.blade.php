@extends('layouts.app')

@section('title', 'Bukti Pembayaran — ' . $vendorPayment->journal->no_ref)
@section('breadcrumb', 'Pembayaran Pemasok / ' . $vendorPayment->journal->no_ref)

@section('content')
    @php
        $journal = $vendorPayment->journal;
        $acquisition = $vendorPayment->acquisition;
        $totalDebit = $journal->details->sum(fn ($detail) => (float) $detail->debit);
        $totalKredit = $journal->details->sum(fn ($detail) => (float) $detail->kredit);
        $isBalanced = $totalDebit > 0 && round($totalDebit, 2) === round($totalKredit, 2);

        $statusLabels = [
            'partial' => ['label' => 'Dibayar Sebagian', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
            'unpaid'  => ['label' => 'Belum Lunas', 'class' => 'bg-rose-50 text-alert-crimson border-rose-200'],
            'paid'    => ['label' => 'Lunas', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        ];
        $status = $statusLabels[$acquisition->payment_status] ?? $statusLabels['unpaid'];
    @endphp

    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Bukti Pembayaran Pemasok &amp; Jurnal Umum</p>
                <div class="mt-1 flex items-center gap-3 flex-wrap">
                    <h1 class="text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx font-mono">
                        {{ $journal->no_ref }}
                    </h1>
                    @if ($isBalanced)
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
                <a href="{{ route('vendor-payments.index') }}"
                   class="rounded-md border border-mist bg-surface hover:bg-fog px-3.5 py-2 text-sm font-medium text-onyx transition-colors">
                    &larr; Riwayat Pembayaran
                </a>
                <a href="{{ route('acquisitions.show', $acquisition) }}"
                   class="rounded-md bg-brand hover:bg-brand-hover px-3.5 py-2 text-sm font-medium text-white transition-colors">
                    Lihat Faktur
                </a>
            </div>
        </div>

        {{-- Info Cards --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-xl border border-mist bg-surface p-5">
                <div class="flex items-center justify-between pb-3 border-b border-mist">
                    <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Detail Pembayaran</h2>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $status['class'] }}">
                        {{ $status['label'] }}
                    </span>
                </div>

                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Tanggal Bayar</dt>
                        <dd class="font-mono tabular-nums text-onyx">{{ $vendorPayment->payment_date?->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">No. Faktur</dt>
                        <dd class="font-mono text-onyx">{{ $acquisition->invoice_no }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Vendor</dt>
                        <dd class="font-medium text-onyx text-right">{{ $acquisition->vendor_name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Akun Kas / Bank</dt>
                        <dd class="font-mono text-onyx">
                            {{ $vendorPayment->paymentAccount?->account_code }} — {{ $vendorPayment->paymentAccount?->account_name }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 pt-2 border-t border-mist">
                        <dt class="text-iron font-medium">Nominal Pembayaran</dt>
                        <dd class="font-mono tabular-nums text-lg font-semibold text-onyx">
                            Rp {{ number_format((float) $vendorPayment->amount, 2, ',', '.') }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-xl border border-mist bg-surface p-5">
                <div class="pb-3 border-b border-mist">
                    <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Posisi Utang Faktur</h2>
                </div>

                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Total Faktur</dt>
                        <dd class="font-mono tabular-nums text-onyx">Rp {{ number_format((float) $acquisition->total_amount, 2, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Total Dibayar</dt>
                        <dd class="font-mono tabular-nums text-iron">Rp {{ number_format($totalPaid, 2, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Sisa Utang</dt>
                        <dd class="font-mono tabular-nums font-semibold text-brand">Rp {{ number_format($remaining, 2, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Keterangan Jurnal</dt>
                        <dd class="text-iron text-right max-w-xs">{{ $journal->description }}</dd>
                    </div>
                </dl>

                @if ($remaining > 0)
                    <a href="{{ route('vendor-payments.create', $acquisition) }}"
                       class="mt-4 inline-flex items-center rounded-md border border-brand-border bg-brand-soft px-3 py-1.5 text-[12px] font-medium text-near-black hover:bg-emerald-100">
                        Bayar Sisa Rp {{ number_format($remaining, 2, ',', '.') }}
                    </a>
                @endif
            </div>
        </div>

        {{-- Journal --}}
        <div class="rounded-xl border border-mist bg-surface overflow-hidden">
            <div class="px-5 py-4 border-b border-mist">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Entri Jurnal Pelunasan</h2>
                <p class="mt-0.5 text-xs text-slate">
                    Diposting pada <span class="font-mono tabular-nums">{{ $journal->transaction_date?->format('d/m/Y') }}</span> &bull; Jurnal bersifat immutable
                </p>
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
                        @foreach ($journal->details as $detail)
                            <tr class="h-[44px] hover:bg-paper transition-colors">
                                <td class="px-5 py-2.5 font-mono text-xs font-semibold text-brand">
                                    {{ $detail->account->account_code }}
                                </td>
                                <td class="px-5 py-2.5 font-medium text-onyx {{ (float) $detail->kredit > 0 ? 'pl-10 text-iron' : '' }}">
                                    {{ $detail->account->account_name }}
                                </td>
                                <td class="px-5 py-2.5 text-xs text-slate">{{ $detail->account->account_type }}</td>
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
                                Rp {{ number_format($totalDebit, 2, ',', '.') }}
                            </td>
                            <td class="px-5 font-mono tabular-nums text-right text-onyx">
                                Rp {{ number_format($totalKredit, 2, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
@endsection
