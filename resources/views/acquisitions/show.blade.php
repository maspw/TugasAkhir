@extends('layouts.app')

@section('title', 'Bukti Perolehan & Jurnal — ' . $acquisition->journal->no_ref)
@section('breadcrumb', 'Perolehan Aset / ' . $acquisition->journal->no_ref)

@section('content')
    @php
        $asset = $acquisition->asset;
        $journal = $acquisition->journal;
        $totalDebit = $journal->details->sum('debit');
        $totalKredit = $journal->details->sum('kredit');
        $isBalanced = (float) $totalDebit > 0 && round((float) $totalDebit, 2) === round((float) $totalKredit, 2);

        $methodLabels = [
            'tunai' => 'Tunai / Bank',
            'kredit' => 'Kredit / Utang Usaha',
            'hibah' => 'Hibah Aset',
        ];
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
            <a href="{{ route('acquisitions.create') }}"
               class="rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-3.5 py-2 text-sm font-medium text-[#0a0a0a] transition-colors">
                + Perolehan Baru
            </a>
        </div>
    </div>

    {{-- Info Cards (2 Columns) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Card 1: Informasi Aset --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <div class="flex items-center justify-between pb-3 border-b border-[#e5e5e5]">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Informasi Aset Tetap</h2>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                    {{ $asset->status }}
                </span>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Kode Aset</dt>
                    <dd class="font-mono font-semibold text-[#171717]">{{ $asset->asset_code }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Nama Aset</dt>
                    <dd class="font-medium text-[#171717] text-right">{{ $asset->asset_name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Kategori</dt>
                    <dd class="text-[#171717]">
                        {{ $asset->category?->category_name ?? '-' }}
                        @if($asset->category)
                            <span class="text-xs text-[#737373]">({{ $asset->category->useful_life_years }} tahun)</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Harga Perolehan</dt>
                    <dd class="font-mono tabular-nums font-semibold text-[#171717]">
                        Rp {{ number_format((float) $asset->acquisition_cost, 2, ',', '.') }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Nilai Buku Berjalan</dt>
                    <dd class="font-mono tabular-nums font-semibold text-[#432dd7]">
                        Rp {{ number_format((float) $asset->book_value, 2, ',', '.') }}
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Card 2: Detail Faktur Perolehan --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <div class="pb-3 border-b border-[#e5e5e5]">
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Detail Faktur Perolehan</h2>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Vendor / Pemasok</dt>
                    <dd class="font-medium text-[#171717] text-right">{{ $acquisition->vendor_name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Nomor Faktur</dt>
                    <dd class="font-mono text-[#171717]">{{ $acquisition->invoice_number ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Tanggal Perolehan</dt>
                    <dd class="font-mono tabular-nums text-[#171717]">{{ $asset->acquisition_date?->format('d/m/Y') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Metode Pembayaran</dt>
                    <dd class="text-[#171717]">{{ $methodLabels[$acquisition->payment_method] ?? ucfirst($acquisition->payment_method) }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#737373]">Keterangan Jurnal</dt>
                    <dd class="text-[#525252] text-right max-w-xs">{{ $journal->description }}</dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Official Double-Entry Journal Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#e5e5e5] flex items-center justify-between">
            <div>
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">Entri Jurnal Umum (Double-Entry)</h2>
                <p class="text-xs text-[#737373] mt-0.5">
                    Diposting pada <span class="font-mono tabular-nums">{{ $journal->transaction_date?->format('d/m/Y') }}</span> &bull; Jurnal bersifat immutable
                </p>
            </div>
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
                            <td class="px-5 py-2.5 text-xs text-[#737373]">
                                {{ $detail->account->account_type }}
                            </td>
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
@endsection
