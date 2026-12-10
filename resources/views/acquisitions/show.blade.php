@extends('layouts.app')

@section('title', 'Bukti Perolehan & Jurnal — ' . $acquisition->journal->no_ref)
@section('breadcrumb', 'Perolehan Aset / ' . $acquisition->journal->no_ref)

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
            'partial'        => ['label' => 'Dibayar Sebagian', 'class' => 'bg-amber-50 text-[#b45309] border-amber-200'],
            'unpaid'         => ['label' => 'Belum Lunas', 'class' => 'bg-rose-50 text-[#e11d48] border-rose-200'],
            'not_applicable' => ['label' => 'N/A', 'class' => 'bg-[#f5f5f5] text-[#525252] border-[#e5e5e5]'],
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
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Bukti Transaksi &amp; Jurnal Umum</p>
            <div class="mt-1 flex items-center gap-3 flex-wrap">
                <h1 class="text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-[#171717] font-mono">
                    {{ $journal->no_ref }}
                </h1>
                @if($isBalanced)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                        BALANCED
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-rose-50 text-[#e11d48] border border-rose-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#e11d48]"></span>
                        UNBALANCED
                    </span>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('acquisitions.index') }}"
               class="rounded-md border border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5] px-3.5 py-2 text-sm font-medium text-[#171717] transition-colors">
                &larr; Kembali ke Daftar
            </a>
            @if($canPay)
                <a href="{{ route('vendor-payments.create', $acquisition) }}"
                   class="rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-3.5 py-2 text-sm font-medium text-emerald-700 transition-colors">
                    Catat Pembayaran
                </a>
            @endif
            <a href="{{ route('acquisitions.create') }}"
               class="rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-3.5 py-2 text-sm text-[#0a0a0a] font-medium transition-colors">
                + Perolehan Baru
            </a>
        </div>
    </div>

    {{-- Info Cards --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <div class="flex items-center justify-between pb-3 border-b border-[#e5e5e5]">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Detail Dokumen Perolehan</h2>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $status['class'] }}">
                    {{ $status['label'] }}
                </span>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Vendor / Pemberi</dt>
                    <dd class="font-medium text-[#171717] text-right">{{ $acquisition->vendor_name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">No. Faktur</dt>
                    <dd class="font-mono text-[#171717]">{{ $acquisition->invoice_no ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Tanggal Perolehan</dt>
                    <dd class="font-mono tabular-nums text-[#171717]">{{ $acquisition->acquisition_date?->format('d/m/Y') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Sumber Perolehan</dt>
                    <dd class="text-[#171717]">{{ $sourceLabels[$acquisition->source_type] ?? ucfirst($acquisition->source_type) }}</dd>
                </div>
                @if($acquisition->valuation_basis)
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#737373]">Dasar Penilaian</dt>
                        <dd class="font-mono text-[#171717]">{{ $acquisition->valuation_basis }}</dd>
                    </div>
                @endif
                @if($acquisition->valuation_reference)
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#737373]">Referensi Penilaian</dt>
                        <dd class="text-[#525252] text-right max-w-xs">{{ $acquisition->valuation_reference }}</dd>
                    </div>
                @endif
                @if($acquisition->reference_document_no)
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#737373]">Dokumen Referensi</dt>
                        <dd class="font-mono text-[#171717]">{{ $acquisition->reference_document_no }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <div class="pb-3 border-b border-[#e5e5e5]">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Ringkasan Nilai</h2>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Total Item</dt>
                    <dd class="font-mono tabular-nums text-[#171717]">{{ $items->count() }} baris</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Aset Tetap / Consumable</dt>
                    <dd class="font-mono tabular-nums text-[#171717]">{{ $fixedCount }} / {{ $consumableCount }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Total Nilai Perolehan</dt>
                    <dd class="font-mono tabular-nums font-semibold text-[#432dd7]">
                        Rp {{ number_format((float) $acquisition->total_amount, 2, ',', '.') }}
                    </dd>
                </div>
                @if($acquisition->source_type === 'credit')
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#737373]">Total Dibayar</dt>
                        <dd class="font-mono tabular-nums text-[#525252]">
                            Rp {{ number_format($totalPaid, 2, ',', '.') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#737373]">Sisa Utang</dt>
                        <dd class="font-mono tabular-nums font-semibold text-[#171717]">
                            Rp {{ number_format($remaining, 2, ',', '.') }}
                        </dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Keterangan Jurnal</dt>
                    <dd class="text-[#525252] text-right max-w-xs">{{ $journal->description }}</dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-[#e5e5e5]">
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Rincian Item Perolehan</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[40px]">
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Jenis</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Nama Item</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Kategori</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Qty</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Harga Satuan</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Subtotal</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Kode Aset / Penetapan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] text-sm">
                    @foreach($items as $item)
                        <tr class="h-[44px]">
                            <td class="px-5 py-2.5">
                                @if($item->isFixedAsset())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-[#d7defd] text-[#432dd7] border border-[#a6a5fe]">Aset Tetap</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Consumable</span>
                                @endif
                            </td>
                            <td class="px-5 py-2.5 font-medium text-[#171717]">{{ $item->item_name }}</td>
                            <td class="px-5 py-2.5 text-[#525252]">{{ $item->category?->category_name ?? '—' }}</td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-[#171717]">{{ $item->quantity }}</td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-[#171717]">
                                Rp {{ number_format((float) $item->unit_cost, 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right font-medium text-[#171717]">
                                Rp {{ number_format($item->lineTotal(), 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 text-xs">
                                <div class="flex flex-col gap-1">
                                    <span class="font-mono text-[#737373]">
                                        {{ $item->converted_qty }}/{{ $item->quantity }} unit
                                    </span>

                                    @if($item->isFixedAsset() && $item->assets->isNotEmpty())
                                        <span class="font-mono text-[#432dd7]">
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
                                               class="inline-flex w-fit items-center rounded-md border border-[#a6a5fe] bg-[#d7defd] px-2 py-1 text-[11px] font-medium text-[#0a0a0a] hover:bg-[#c6d2ff]">
                                                Konversi sisa {{ $item->remainingQty() }} unit
                                            </a>
                                        @else
                                            <span class="text-[#737373]">Menunggu penetapan</span>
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
                    <tr class="bg-[#f5f5f5] border-t border-[#e5e5e5] h-[44px] text-sm font-semibold">
                        <td colspan="5" class="px-5 text-[#171717]">Total Perolehan</td>
                        <td class="px-5 font-mono tabular-nums text-right text-[#171717]">
                            Rp {{ number_format((float) $acquisition->total_amount, 2, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Journal Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#e5e5e5]">
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Entri Jurnal Umum (Double-Entry)</h2>
            <p class="text-xs text-[#737373] mt-0.5">
                Diposting pada <span class="font-mono tabular-nums">{{ $journal->transaction_date?->format('d/m/Y') }}</span> &bull; Jurnal bersifat immutable
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[40px]">
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Kode Akun</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Nama Akun</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Tipe</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Debit</th>
                        <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] text-sm">
                    @foreach($journal->details as $detail)
                        <tr class="h-[44px] hover:bg-[#fafafa] transition-colors">
                            <td class="px-5 py-2.5 font-mono text-xs font-semibold text-[#432dd7]">
                                {{ $detail->account->account_code }}
                            </td>
                            <td class="px-5 py-2.5 font-medium text-[#171717] {{ (float) $detail->kredit > 0 ? 'pl-10 text-[#525252]' : '' }}">
                                {{ $detail->account->account_name }}
                            </td>
                            <td class="px-5 py-2.5 text-xs text-[#737373]">{{ $detail->account->account_type }}</td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-[#171717]">
                                Rp {{ number_format((float) $detail->debit, 2, ',', '.') }}
                            </td>
                            <td class="px-5 py-2.5 font-mono tabular-nums text-right text-[#171717]">
                                Rp {{ number_format((float) $detail->kredit, 2, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-[#f5f5f5] border-t border-[#e5e5e5] h-[44px] text-sm font-semibold">
                        <td colspan="3" class="px-5 text-[#171717]">Total Jurnal</td>
                        <td class="px-5 font-mono tabular-nums text-right text-[#171717]">
                            Rp {{ number_format((float) $totalDebit, 2, ',', '.') }}
                        </td>
                        <td class="px-5 font-mono tabular-nums text-right text-[#171717]">
                            Rp {{ number_format((float) $totalKredit, 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @if($acquisition->source_type === 'credit')
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden mt-6">
            <div class="px-5 py-4 border-b border-[#e5e5e5] flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Riwayat Pembayaran Pemasok</h2>
                    <p class="text-xs text-[#737373] mt-0.5">Pelunasan utang usaha beserta jurnal PAY.</p>
                </div>
                @if($canPay)
                    <a href="{{ route('vendor-payments.create', $acquisition) }}"
                       class="inline-flex items-center rounded-md border border-[#a6a5fe] bg-[#d7defd] px-3 py-1.5 text-[12px] font-medium text-[#0a0a0a] hover:bg-[#c6d2ff]">
                        Catat Pembayaran
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[40px]">
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Tanggal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Akun Kas / Bank</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Nominal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Jurnal</th>
                            <th class="px-5 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5] text-sm">
                        @forelse($acquisition->payments->sortBy('payment_id') as $payment)
                            <tr class="h-[44px] hover:bg-[#fafafa] transition-colors">
                                <td class="px-5 font-mono tabular-nums text-[#525252] whitespace-nowrap">
                                    {{ $payment->payment_date?->format('d/m/Y') }}
                                </td>
                                <td class="px-5 font-mono text-xs text-[#525252] whitespace-nowrap">
                                    {{ $payment->paymentAccount?->account_code }} — {{ $payment->paymentAccount?->account_name }}
                                </td>
                                <td class="px-5 text-right font-mono tabular-nums font-semibold text-[#171717] whitespace-nowrap">
                                    Rp {{ number_format((float) $payment->amount, 2, ',', '.') }}
                                </td>
                                <td class="px-5 font-mono text-xs text-[#432dd7] whitespace-nowrap">
                                    {{ $payment->journal?->no_ref }}
                                </td>
                                <td class="px-5 text-center whitespace-nowrap">
                                    <a href="{{ route('vendor-payments.show', $payment) }}"
                                       class="text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                        Bukti
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-[13px] text-[#737373]">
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
