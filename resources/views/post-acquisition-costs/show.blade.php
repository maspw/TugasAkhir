@extends('layouts.app')

@section('title', 'Detail Pengeluaran Pasca-Perolehan')
@section('breadcrumb', 'Pemeliharaan Aset / Detail')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                DETAIL PENGELUARAN PASCA-PEROLEHAN
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                {{ $cost->isCapitalExpenditure() ? 'Kapitalisasi Modal (CapEx)' : 'Beban Operasional (OpEx)' }}
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">Jurnal umum terbentuk otomatis dan tidak dapat diubah nominalnya.</p>
        </div>

        <a href="{{ route('post-acquisition-costs.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#525252] hover:bg-[#f5f5f5] shrink-0">
            ← Kembali ke Daftar
        </a>
    </div>

    @if ($cost->isCapitalExpenditure())
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 flex items-center gap-2.5 text-sm text-emerald-800">
            <span class="w-2 h-2 rounded-full bg-[#00c950] shrink-0"></span>
            <span>Pengeluaran dikapitalisasi: nilai perolehan &amp; nilai buku aset bertambah, penyusutan berikutnya prospektif.</span>
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
            <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa] flex items-center justify-between gap-2">
                <h2 class="text-[18px] font-semibold tracking-tight text-[#171717]">Identitas Transaksi</h2>
                @if ($cost->isCapitalExpenditure())
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#d7defd] text-[#432dd7] border border-[#a6a5fe]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#432dd7]"></span> CapEx
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> OpEx
                    </span>
                @endif
            </div>

            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 p-5 divide-y md:divide-y-0 divide-[#f5f5f5]">
                <div class="space-y-0">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Tanggal Transaksi</dt>
                        <dd class="text-[13px] font-mono tabular-nums text-[#171717] text-right">
                            {{ $cost->transaction_date?->locale('id')->translatedFormat('d F Y') ?? '—' }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Kode Aset</dt>
                        <dd class="text-[13px] font-mono font-semibold text-[#432dd7] text-right">{{ $cost->asset?->asset_code ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Nama Aset</dt>
                        <dd class="text-[13px] font-medium text-[#171717] text-right">{{ $cost->asset?->asset_name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Kategori</dt>
                        <dd class="text-[13px] text-[#171717] text-right">{{ $cost->asset?->category?->category_name ?? '—' }}</dd>
                    </div>
                </div>

                <div class="space-y-0">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">No. Ref Jurnal</dt>
                        <dd class="text-[13px] font-mono text-[#171717] text-right">{{ $cost->journal?->no_ref ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Pencatat</dt>
                        <dd class="text-[13px] text-[#171717] text-right">
                            {{ $cost->creator?->username ?? '—' }}
                            <span class="block text-[11px] text-[#737373] capitalize">{{ $cost->creator?->role ?? '' }}</span>
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Nilai Buku Aset Saat Ini</dt>
                        <dd class="text-[13px] font-mono tabular-nums text-[#171717] text-right">
                            Rp {{ number_format((float) ($cost->asset?->book_value ?? 0), 2, ',', '.') }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[12px] font-medium text-[#737373]">Kartu Aset</dt>
                        <dd class="text-[13px] text-right">
                            @if ($cost->asset)
                                <a href="{{ route('reports.asset-card', ['asset_id' => $cost->asset->asset_id]) }}"
                                   class="font-medium text-[#432dd7] hover:underline underline-offset-2">Lihat Kartu Aset</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </div>

                <div class="md:col-span-2 pt-3 mt-1 border-t border-[#e5e5e5]">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#737373] mb-1">Deskripsi Pekerjaan</dt>
                    <dd class="text-[13px] leading-relaxed text-[#525252]">{{ $cost->description }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 flex flex-col justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nominal Pengeluaran</p>
                <p class="mt-2 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                    Rp {{ number_format((float) $cost->amount, 2, ',', '.') }}
                </p>
            </div>
            <div class="mt-4 rounded-md border border-[#e5e5e5] bg-[#fafafa] px-3 py-2 text-[11px] text-[#525252]">
                @if ($cost->isCapitalExpenditure())
                    Debit akun aset tetap kategori &middot; Kredit Kas / Bank
                @else
                    Debit Beban Pemeliharaan &middot; Kredit Kas / Bank
                @endif
            </div>
        </div>
    </div>

    {{-- Jurnal Umum --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[18px] font-semibold tracking-tight text-[#171717]">Entri Jurnal Umum</h2>
                <p class="text-[12px] text-[#737373]">{{ $cost->journal?->description }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                BALANCED
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                    <tr class="h-[40px]">
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode Akun</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nama Akun</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Debit (Rp)</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kredit (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    @forelse (($cost->journal?->details ?? []) as $detail)
                        <tr class="h-[44px] hover:bg-[#fafafa]">
                            <td class="px-4 font-mono text-[12px] font-semibold text-[#432dd7] whitespace-nowrap">
                                {{ $detail->account?->account_code ?? '—' }}
                            </td>
                            <td class="px-4 {{ (float) $detail->debit > 0 ? 'font-medium text-[#171717]' : 'text-[#525252] pl-8' }}">
                                {{ $detail->account?->account_name ?? '—' }}
                            </td>
                            <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                                {{ (float) $detail->debit > 0 ? number_format((float) $detail->debit, 2, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                                {{ (float) $detail->kredit > 0 ? number_format((float) $detail->kredit, 2, ',', '.') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                                Detail jurnal tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-[#f5f5f5] border-t border-[#e5e5e5]">
                    <tr class="h-[46px]">
                        <td colspan="2" class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Total</td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#171717] whitespace-nowrap">
                            {{ number_format($debitTotal, 2, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#171717] whitespace-nowrap">
                            {{ number_format($kreditTotal, 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

</div>
@endsection
