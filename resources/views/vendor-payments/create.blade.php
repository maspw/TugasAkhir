@extends('layouts.app')

@section('title', 'Pembayaran Faktur — ' . ($acquisition->invoice_no ?: $acquisition->vendor_name))
@section('breadcrumb', 'Pembayaran Pemasok / ' . ($acquisition->invoice_no ?: '—'))

@section('content')
    @php
        $statusLabels = [
            'partial' => ['label' => 'Dibayar Sebagian', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
            'unpaid'  => ['label' => 'Belum Lunas', 'class' => 'bg-rose-50 text-alert-crimson border-rose-200'],
            'paid'    => ['label' => 'Lunas', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        ];
        $status = $statusLabels[$acquisition->payment_status] ?? $statusLabels['unpaid'];
    @endphp

    <div class="space-y-6"
         x-data="{ amount: @js((string) old('amount', number_format($remaining, 2, '.', ''))) }">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Pelunasan Utang Usaha</p>
                <div class="mt-1 flex items-center gap-3 flex-wrap">
                    <h1 class="text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx font-mono">
                        {{ $acquisition->invoice_no }}
                    </h1>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $status['class'] }}">
                        {{ $status['label'] }}
                    </span>
                </div>
                <p class="mt-1 text-[13px] text-slate">{{ $acquisition->vendor_name }}</p>
            </div>

            <a href="{{ route('vendor-payments.index', ['invoice_no' => $acquisition->invoice_no]) }}"
               class="rounded-md border border-mist bg-surface hover:bg-fog px-3.5 py-2 text-sm font-medium text-onyx transition-colors">
                &larr; Kembali
            </a>
        </div>

        {{-- Ringkasan Utang --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl border border-mist bg-surface p-4">
                <p class="text-xs font-medium text-slate">Total Faktur</p>
                <p class="mt-1 text-xl font-mono font-semibold tabular-nums text-onyx">
                    Rp {{ number_format((float) $acquisition->total_amount, 2, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-mist bg-surface p-4">
                <p class="text-xs font-medium text-slate">Sudah Dibayar</p>
                <p class="mt-1 text-xl font-mono font-semibold tabular-nums text-iron">
                    Rp {{ number_format($totalPaid, 2, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-brand-border bg-brand-soft/30 p-4">
                <p class="text-xs font-medium text-brand">Sisa Utang</p>
                <p class="mt-1 text-xl font-mono font-semibold tabular-nums text-onyx">
                    Rp {{ number_format($remaining, 2, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-6 items-start">

            {{-- Form --}}
            <form method="POST" action="{{ route('vendor-payments.store') }}"
                  class="col-span-12 lg:col-span-7 rounded-xl border border-mist bg-surface p-6 space-y-5">
                @csrf
                <input type="hidden" name="acquisition_id" value="{{ $acquisition->acquisition_id }}">

                @if ($errors->any())
                    <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-alert-crimson">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx pb-3 border-b border-mist">
                        Data Pembayaran
                    </h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="payment_date" class="block text-xs font-medium text-iron mb-1.5">
                            Tanggal Pembayaran <span class="text-alert-crimson">*</span>
                        </label>
                        <input id="payment_date" name="payment_date" type="date" required
                               value="{{ old('payment_date', now()->toDateString()) }}"
                               class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-onyx focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                    </div>

                    <div>
                        <label for="amount" class="block text-xs font-medium text-iron mb-1.5">
                            Nominal Pembayaran <span class="text-alert-crimson">*</span>
                        </label>
                        <input id="amount" name="amount" type="number" min="0.01" step="0.01"
                               max="{{ number_format($remaining, 2, '.', '') }}" required
                               x-model="amount"
                               value="{{ old('amount', number_format($remaining, 2, '.', '')) }}"
                               class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-right text-onyx focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                        <p class="mt-1 text-[11px] text-slate">
                            Maksimal Rp {{ number_format($remaining, 2, ',', '.') }} atau lebih kecil untuk pembayaran bertahap.
                        </p>
                    </div>
                </div>

                <div class="rounded-md border border-mist bg-paper px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Akun Jurnal Otomatis</p>
                    <div class="mt-2 space-y-1.5 text-[12px]">
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-mono text-brand">2-1100</span>
                            <span class="flex-1 text-iron">Utang Usaha</span>
                            <span class="font-mono tabular-nums font-semibold text-onyx"
                                  x-text="'Debit Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(amount) || 0)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-mono text-brand">1-1100</span>
                            <span class="flex-1 text-iron">Kas / Bank</span>
                            <span class="font-mono tabular-nums font-semibold text-onyx"
                                  x-text="'Kredit Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(amount) || 0)"></span>
                        </div>
                    </div>
                </div>

                <p class="text-[11px] leading-relaxed text-slate">
                    Pembayaran hanya melunasi utang usaha. Nilai aset, akumulasi penyusutan, dan akun <span class="font-mono">1-21xx</span> tidak berubah.
                </p>

                <div class="pt-4 border-t border-mist flex items-center justify-end gap-3">
                    <a href="{{ route('vendor-payments.index', ['invoice_no' => $acquisition->invoice_no]) }}"
                       class="rounded-md border border-mist bg-surface hover:bg-fog px-4 py-2 text-sm font-medium text-onyx transition-colors">
                        Batal
                    </a>
                    <button type="submit"
                            class="rounded-md bg-brand hover:bg-brand-hover px-4 py-2 text-sm font-medium text-white transition-colors cursor-pointer">
                        Posting Pembayaran
                    </button>
                </div>
            </form>

            {{-- Invoice Summary --}}
            <div class="col-span-12 lg:col-span-5 rounded-xl border border-mist bg-surface p-5">
                <div class="pb-3 border-b border-mist">
                    <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Ringkasan Faktur</h2>
                </div>

                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">No. Faktur</dt>
                        <dd class="font-mono text-onyx">{{ $acquisition->invoice_no }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Vendor</dt>
                        <dd class="font-medium text-onyx text-right">{{ $acquisition->vendor_name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Tanggal Perolehan</dt>
                        <dd class="font-mono tabular-nums text-onyx">{{ $acquisition->acquisition_date?->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Total Faktur</dt>
                        <dd class="font-mono tabular-nums text-onyx">Rp {{ number_format((float) $acquisition->total_amount, 2, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Sisa Utang</dt>
                        <dd class="font-mono tabular-nums font-semibold text-brand">Rp {{ number_format($remaining, 2, ',', '.') }}</dd>
                    </div>
                </dl>

                <div class="mt-4 rounded-md border border-mist bg-paper px-4 py-3 text-[11px] text-slate">
                    Jurnal perolehan awal:
                    <span class="font-mono text-brand">{{ $acquisition->journal?->no_ref }}</span>
                </div>
            </div>

        </div>
    </div>
@endsection
