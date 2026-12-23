@extends('layouts.app')

@section('title', 'Bukti Perolehan & Jurnal — ' . $acquisition->acquisition_code)
@section('breadcrumb', 'Perolehan Aset / ' . $acquisition->acquisition_code)

@section('content')
    @php
        $journal = $acquisition->journal;
        $items = $acquisition->items;
        $totalDebit = $journal->details->sum('debit');
        $totalKredit = $journal->details->sum('kredit');
        $isBalanced = (float) $totalDebit > 0 && round((float) $totalDebit, 2) === round((float) $totalKredit, 2);

        $sourceLabels = [
            'cash'   => 'Tunai / Bank',
            'credit' => 'Kredit / Utang Usaha',
            'grant'  => 'Hibah',
            'gift'   => 'Sumbangan',
        ];
        $statusLabels = [
            'paid'           => ['label' => 'Lunas', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'partial'        => ['label' => 'Dibayar Sebagian', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
            'unpaid'         => ['label' => 'Belum Lunas', 'class' => 'bg-rose-50 text-alert-crimson border-rose-200'],
            'not_applicable' => ['label' => 'N/A', 'class' => 'bg-fog text-iron border-mist'],
        ];
        $status = $statusLabels[$acquisition->payment_status] ?? $statusLabels['not_applicable'];
        $fixedCount = $items->where('item_type', 'fixed_asset')->count();
        $consumableCount = $items->where('item_type', 'consumable')->count();
        $canConvert = in_array(auth()->user()?->role, ['admin', 'staff_aset'], true);
        $totalPaid = round((float) $acquisition->payments->sum('amount'), 2);
        $remaining = round((float) $acquisition->total_amount - $totalPaid, 2);
        $canPay = $acquisition->source_type === 'credit'
            && $acquisition->payment_status !== 'paid'
            && $remaining > 0
            && $canConvert;
    @endphp

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Bukti Transaksi &amp; Jurnal Umum</p>
            <div class="mt-1 flex items-center gap-3 flex-wrap">
                <h1 class="text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx font-mono">
                    {{ $acquisition->acquisition_code }}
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
            <a href="{{ route('acquisitions.index') }}"
               class="rounded-md border border-mist bg-surface hover:bg-fog px-3.5 py-2 text-sm font-medium text-onyx transition-colors">
                &larr; Kembali ke Daftar
            </a>
            @if($canPay)
                <a href="{{ route('vendor-payments.create', $acquisition) }}"
                   class="rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-3.5 py-2 text-sm font-medium text-emerald-700 transition-colors">
                    Catat Pembayaran
                </a>
            @endif
            <a href="{{ route('acquisitions.create') }}"
               class="rounded-md bg-brand hover:bg-brand-hover px-3.5 py-2 text-sm text-white font-medium transition-colors">
                + Perolehan Baru
            </a>
        </div>
    </div>

    {{-- Info Cards --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="rounded-xl border border-mist bg-surface p-5">
            <div class="flex items-center justify-between pb-3 border-b border-mist">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Detail Dokumen Perolehan</h2>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $status['class'] }}">
                    {{ $status['label'] }}
                </span>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Kode Akuisisi Internal</dt>
                    <dd class="font-mono font-semibold text-brand">{{ $acquisition->acquisition_code }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Vendor / Pemberi</dt>
                    <dd class="font-medium text-onyx text-right">{{ $acquisition->vendor_name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">No. Faktur Vendor</dt>
                    <dd class="font-mono text-onyx">{{ $acquisition->invoice_no ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Tanggal Perolehan</dt>
                    <dd class="font-mono tabular-nums text-onyx">{{ $acquisition->acquisition_date?->format('d/m/Y') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Sumber Perolehan</dt>
                    <dd class="text-onyx">{{ $sourceLabels[$acquisition->source_type] ?? ucfirst($acquisition->source_type) }}</dd>
                </div>
                @if($acquisition->valuation_basis)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Dasar Penilaian</dt>
                        <dd class="font-mono text-onyx">{{ $acquisition->valuation_basis }}</dd>
                    </div>
                @endif
                @if($acquisition->valuation_reference)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Referensi Penilaian</dt>
                        <dd class="text-iron text-right max-w-xs">{{ $acquisition->valuation_reference }}</dd>
                    </div>
                @endif
                @if($acquisition->reference_document_no)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Dokumen Referensi</dt>
                        <dd class="font-mono text-onyx">{{ $acquisition->reference_document_no }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-5">
            <div class="pb-3 border-b border-mist">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Ringkasan Nilai</h2>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Total Item</dt>
                    <dd class="font-mono tabular-nums text-onyx">{{ $items->count() }} baris</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Aset Tetap / Consumable</dt>
                    <dd class="font-mono tabular-nums text-onyx">{{ $fixedCount }} / {{ $consumableCount }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Total Nilai Perolehan</dt>
                    <dd class="font-mono tabular-nums font-semibold text-brand">
                        Rp {{ number_format((float) $acquisition->total_amount, 2, ',', '.') }}
                    </dd>
                </div>
                {{-- Conversion Journals (Stage 2) if any --}}
    @if($acquisition->journals && $acquisition->journals->isNotEmpty())
        <div class="rounded-xl border border-mist bg-surface overflow-hidden mt-6">
            <div class="px-5 py-4 border-b border-mist">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Jurnal Konversi Aset Tetap (Tahap 2 — CNV)</h2>
                <p class="text-xs text-slate mt-0.5">Reklasifikasi bertahap dari akun <span class="font-mono">1-2105</span> ke akun Aset Tetap kategori terkait.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-fog border-b border-mist h-[40px]">
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">No. Jurnal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Tgl Konversi</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Akun</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Debit</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist">
                        @foreach($acquisition->journals as $cnvJournal)
                            @foreach($cnvJournal->details as $idx => $entry)
                                <tr class="h-[42px] hover:bg-paper">
                                    <td class="px-5 font-mono text-xs text-brand">{{ $idx === 0 ? $cnvJournal->no_ref : '' }}</td>
                                    <td class="px-5 font-mono text-xs text-iron">{{ $idx === 0 ? $cnvJournal->transaction_date?->format('d/m/Y') : '' }}</td>
                                    <td class="px-5 {{ (float)$entry->kredit > 0 ? 'pl-10 text-iron' : 'font-medium text-onyx' }}">
                                        <span class="font-mono text-xs">{{ $entry->account?->account_code }}</span> — {{ $entry->account?->account_name }}
                                    </td>
                                    <td class="px-5 text-right font-mono tabular-nums text-onyx">Rp {{ number_format((float)$entry->debit, 2, ',', '.') }}</td>
                                    <td class="px-5 text-right font-mono tabular-nums text-onyx">Rp {{ number_format((float)$entry->kredit, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if($acquisition->source_type === 'credit')
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Total Dibayar</dt>
                        <dd class="font-mono tabular-nums text-iron">
                            Rp {{ number_format($totalPaid, 2, ',', '.') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate">Sisa Utang</dt>
                        <dd class="font-mono tabular-nums font-semibold text-onyx">
                            Rp {{ number_format($remaining, 2, ',', '.') }}
                        </dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4">
                    <dt class="text-slate">Keterangan Jurnal</dt>
                    <dd class="text-iron text-right max-w-xs">{{ $journal->description }}</dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-mist">
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Rincian Item Perolehan</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-fog border-b border-mist h-[40px]">
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Jenis</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Nama Item</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Kategori</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Qty</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Harga Satuan</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Subtotal</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Kode Aset / Penetapan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist text-sm">
                    @foreach($items as $item)
                        <tr class="h-[44px]">
                            <td class="px-5 py-2.5">
                                @if($item->isFixedAsset())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-brand-soft text-brand border border-brand-border">Aset Tetap</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Consumable</span>
                                @endif
                            </td>
                            <td class="px-5 py-2.5 font-medium text-onyx">{{ $item->item_name }}</td>
                            <td class="px-5 py-2.5 text-iron">{{ $item->category?->category_name ?? '—' }}</td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-onyx">{{ $item->quantity }}</td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-onyx">
                                Rp {{ number_format((float) $item->unit_cost, 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right font-medium text-onyx">
                                Rp {{ number_format($item->lineTotal(), 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 text-xs">
                                <div class="flex flex-col gap-1">
                                    <span class="font-mono text-slate">
                                        {{ $item->converted_qty }}/{{ $item->quantity }} unit
                                    </span>

                                    @if($item->isFixedAsset() && $item->assets->isNotEmpty())
                                        <span class="font-mono text-brand">
                                            {{ $item->assets->take(3)->pluck('asset_code')->implode(', ') }}
                                            @if($item->assets->count() > 3)
                                                +{{ $item->assets->count() - 3 }} lainnya
                                            @endif
                                        </span>
                                    @elseif(! $item->isFixedAsset() && $item->consumableItems->isNotEmpty())
                                        <span class="text-amber-700">
                                            {{ $item->consumableItems->sum('quantity') }} unit di persediaan
                                        </span>
                                    @endif

                                    @if($item->remainingQty() > 0)
                                        @if($canConvert)
                                            <a href="{{ route('conversions.create', $item) }}"
                                               class="inline-flex w-fit items-center rounded-md border border-brand-border bg-brand-soft px-2 py-1 text-[11px] font-medium text-near-black hover:bg-emerald-100">
                                                Konversi sisa {{ $item->remainingQty() }} unit
                                            </a>
                                        @else
                                            <span class="text-slate">Menunggu penetapan</span>
                                        @endif
                                    @else
                                        <span class="inline-flex w-fit items-center rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                            Selesai
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-fog border-t border-mist h-[44px] text-sm font-semibold">
                        <td colspan="5" class="px-5 text-onyx">Total Perolehan</td>
                        <td class="px-5 font-mono tabular-nums text-right text-onyx">
                            Rp {{ number_format((float) $acquisition->total_amount, 2, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Journal Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-mist">
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Entri Jurnal Umum (Double-Entry)</h2>
            <p class="text-xs text-slate mt-0.5">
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
                    @foreach($journal->details as $detail)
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
    {{-- Conversion Journals (Stage 2) if any --}}
    @if($acquisition->journals && $acquisition->journals->isNotEmpty())
        <div class="rounded-xl border border-mist bg-surface overflow-hidden mt-6">
            <div class="px-5 py-4 border-b border-mist">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Jurnal Konversi Aset Tetap (Tahap 2 — CNV)</h2>
                <p class="text-xs text-slate mt-0.5">Reklasifikasi bertahap dari akun <span class="font-mono">1-2105</span> ke akun Aset Tetap kategori terkait.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-fog border-b border-mist h-[40px]">
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">No. Jurnal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Tgl Konversi</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Akun</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Debit</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist">
                        @foreach($acquisition->journals as $cnvJournal)
                            @foreach($cnvJournal->details as $idx => $entry)
                                <tr class="h-[42px] hover:bg-paper">
                                    <td class="px-5 font-mono text-xs text-brand">{{ $idx === 0 ? $cnvJournal->no_ref : '' }}</td>
                                    <td class="px-5 font-mono text-xs text-iron">{{ $idx === 0 ? $cnvJournal->transaction_date?->format('d/m/Y') : '' }}</td>
                                    <td class="px-5 {{ (float)$entry->kredit > 0 ? 'pl-10 text-iron' : 'font-medium text-onyx' }}">
                                        <span class="font-mono text-xs">{{ $entry->account?->account_code }}</span> — {{ $entry->account?->account_name }}
                                    </td>
                                    <td class="px-5 text-right font-mono tabular-nums text-onyx">Rp {{ number_format((float)$entry->debit, 2, ',', '.') }}</td>
                                    <td class="px-5 text-right font-mono tabular-nums text-onyx">Rp {{ number_format((float)$entry->kredit, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if($acquisition->source_type === 'credit')
        <div class="rounded-xl border border-mist bg-surface overflow-hidden mt-6">
            <div class="px-5 py-4 border-b border-mist flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx">Riwayat Pembayaran Pemasok</h2>
                    <p class="text-xs text-slate mt-0.5">Pelunasan utang usaha beserta jurnal PAY.</p>
                </div>
                @if($canPay)
                    <a href="{{ route('vendor-payments.create', $acquisition) }}"
                       class="inline-flex items-center rounded-md border border-brand-border bg-brand-soft px-3 py-1.5 text-[12px] font-medium text-near-black hover:bg-emerald-100">
                        Catat Pembayaran
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-fog border-b border-mist h-[40px]">
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Tanggal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Akun Kas / Bank</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Nominal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate">Jurnal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-slate text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist text-sm">
                        @forelse($acquisition->payments->sortBy('payment_id') as $payment)
                            <tr class="h-[44px] hover:bg-paper transition-colors">
                                <td class="px-5 font-mono tabular-nums text-iron whitespace-nowrap">
                                    {{ $payment->payment_date?->format('d/m/Y') }}
                                </td>
                                <td class="px-5 font-mono text-xs text-iron whitespace-nowrap">
                                    {{ $payment->paymentAccount?->account_code }} — {{ $payment->paymentAccount?->account_name }}
                                </td>
                                <td class="px-5 text-right font-mono tabular-nums font-semibold text-onyx whitespace-nowrap">
                                    Rp {{ number_format((float) $payment->amount, 2, ',', '.') }}
                                </td>
                                <td class="px-5 font-mono text-xs text-brand whitespace-nowrap">
                                    {{ $payment->journal?->no_ref }}
                                </td>
                                <td class="px-5 text-center whitespace-nowrap">
                                    <a href="{{ route('vendor-payments.show', $payment) }}"
                                       class="text-[12px] font-medium text-brand hover:underline underline-offset-2">
                                        Bukti
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-[13px] text-slate">
                                    Belum ada pembayaran. Faktur kredit ini masih memiliki sisa utang
                                    Rp {{ number_format($remaining, 2, ',', '.') }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
