@extends('layouts.app')

@section('title', 'Eksekusi Penyusutan Bulanan')
@section('breadcrumb', 'Penyusutan / Eksekusi Periode')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">MULTI-METODE OTOMATIS (PER KATEGORI ASET)</p>
            <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-[#171717]">
                Eksekusi Penyusutan Periode {{ $period }}
            </h1>
        </div>

        <a href="{{ route('depreciations.index') }}"
           class="inline-flex items-center gap-1.5 rounded-md border border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5] px-3.5 py-2 text-sm font-medium text-[#171717] transition-colors shrink-0">
            &larr; Kembali ke Riwayat
        </a>
    </div>

    @if (session('warning'))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 mb-6">
            <p class="text-sm font-medium text-amber-800">{{ session('warning') }}</p>
        </div>
    @endif

    @error('period')
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 mb-6">
            <p class="text-sm font-medium text-rose-800">{{ $message }}</p>
        </div>
    @enderror

    {{-- Period Selector Card --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5 mb-6">
        <form method="GET" action="{{ route('depreciations.create') }}" class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                <div>
                    <label for="period" class="block text-xs font-medium text-[#525252] mb-1.5">
                        Pilih Periode Penyusutan
                    </label>
                    <input id="period"
                           name="period"
                           type="month"
                           min="{{ $minPeriod }}"
                           value="{{ $period }}"
                           onchange="this.form.submit()"
                           class="rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm font-mono tabular-nums text-[#171717] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                    <p class="mt-1.5 text-xs text-[#737373] max-w-xs">
                        Periode minimum yang dapat diproses: <span class="font-mono font-medium text-[#525252]">{{ $minPeriod }}</span>
                        (berurutan sesuai siklus tutup buku bulanan).
                    </p>
                </div>
                <button type="submit"
                        class="rounded-md border border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5] px-4 py-2 text-sm font-medium text-[#171717] transition-colors cursor-pointer">
                    Muat Preview Periode
                </button>
            </div>

            <div class="text-xs text-[#737373] font-mono tabular-nums">
                Aset eligible: <strong class="text-[#171717]">{{ $preview['eligible_count'] }}</strong>
                &bull; Sudah terposting: <strong class="text-[#171717]">{{ $preview['already_posted_count'] }}</strong>
            </div>
        </form>
    </div>

    {{-- Informative State if Already Posted or Empty --}}
    @if($preview['eligible_count'] === 0)
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-8 text-center mb-6">
            @if($preview['already_posted_count'] > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 mb-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                    PERIODE SUDAH DIPOSTING
                </span>
                <h2 class="text-base font-semibold text-[#171717]">
                    Seluruh aset aktif untuk periode <span class="font-mono">{{ $period }}</span> telah disusutkan
                </h2>
                <p class="mt-1 text-xs text-[#737373] max-w-md mx-auto">
                    Tercatat {{ $preview['already_posted_count'] }} aset sudah memiliki jurnal penyusutan pada periode ini. Tombol posting dinonaktifkan untuk mencegah duplikasi (double-posting).
                </p>
            @else
                <h2 class="text-base font-semibold text-[#171717]">
                    Tidak ada aset aktif yang dapat disusutkan pada periode <span class="font-mono">{{ $period }}</span>
                </h2>
                <p class="mt-1 text-xs text-[#737373] max-w-md mx-auto">
                    Pastikan terdapat aset dengan status <span class="font-mono">active</span> dan nilai buku lebih besar dari Rp 0,00.
                </p>
            @endif
        </div>
    @else
        {{-- Preview Kalkulasi Penyusutan Table --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden mb-6">
            <div class="px-5 py-3.5 border-b border-[#e5e5e5] flex items-center justify-between">
                <h2 class="text-[16px] font-semibold text-[#171717]">Preview Kalkulasi Penyusutan</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[40px]">
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Kode Aset</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373]">Nama Aset</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Harga Perolehan</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Nilai Buku Sebelumnya</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Beban Bulan Ini</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Nilai Buku Setelahnya</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-[#737373] text-right">Akumulasi Penyusutan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5] text-sm">
                        @foreach($preview['items'] as $item)
                            <tr class="h-[44px] hover:bg-[#fafafa] transition-colors">
                                <td class="px-4 py-2.5 font-mono text-xs font-medium text-[#171717] whitespace-nowrap">
                                    {{ $item['asset']->asset_code }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-[#171717]">{{ $item['asset']->asset_name }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-[#737373]">
                                        <span>{{ $item['asset']->category?->category_name }} ({{ $item['asset']->category?->useful_life_years }} thn)</span>
                                        @if($item['depreciation_method'] === 'declining_balance')
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Saldo Menurun Ganda (Tarif {{ rtrim(rtrim(number_format($item['declining_rate_percent'], 2, '.', ''), '0'), '.') }}%)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                                Garis Lurus
                                            </span>
                                        @endif
                                        @if($item['will_fully_depreciate'])
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono bg-amber-50 text-amber-700 border border-amber-200">
                                                FINAL &rarr; FULLY DEPRECIATED
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right text-[#525252] whitespace-nowrap">
                                    Rp {{ number_format($item['acquisition_cost'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right whitespace-nowrap">
                                    <div class="text-[#525252]">Rp {{ number_format($item['previous_book_value'], 2, ',', '.') }}</div>
                                    <div class="text-[11px] text-[#737373]">Residu: Rp {{ number_format($item['residual_value'], 2, ',', '.') }}</div>
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right font-semibold text-[#432dd7] whitespace-nowrap">
                                    Rp {{ number_format($item['depreciation_amount'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right font-medium text-[#171717] whitespace-nowrap">
                                    Rp {{ number_format($item['new_book_value'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right text-[#525252] whitespace-nowrap">
                                    Rp {{ number_format($item['accumulated_depreciation'], 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Bottom Journal Summary & Posting Action --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#e5e5e5]">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Ringkasan Jurnal Batch</p>
                <h3 class="mt-0.5 text-base font-semibold text-[#171717]">
                    Jurnal Penyusutan Periode <span class="font-mono">{{ $period }}</span>
                </h3>
            </div>

            @if($preview['eligible_count'] > 0 && $preview['total_depreciation'] > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 self-start sm:self-auto">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                    BALANCED
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-[#f5f5f5] text-[#737373] border border-[#e5e5e5] self-start sm:self-auto">
                    TIDAK ADA ENTRI
                </span>
            @endif
        </div>

        <div class="mt-4 rounded-xl border border-[#e5e5e5] overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[36px]">
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode Akun</th>
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nama Akun</th>
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Debit</th>
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] text-sm">
                    <tr class="h-[44px]">
                        <td class="px-4 font-mono text-xs font-semibold text-[#432dd7]">
                            {{ $expenseAccount?->account_code ?? '5-1100' }}
                        </td>
                        <td class="px-4 font-medium text-[#171717]">
                            {{ $expenseAccount?->account_name ?? 'Beban Penyusutan Aset Tetap' }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right font-medium text-[#171717]">
                            Rp {{ number_format($preview['total_depreciation'], 2, ',', '.') }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right text-[#737373]">Rp 0,00</td>
                    </tr>
                    <tr class="h-[44px]">
                        <td class="px-4 font-mono text-xs font-semibold text-[#525252]">
                            {{ $accumulatedAccount?->account_code ?? '1-2190' }}
                        </td>
                        <td class="px-4 pl-8 font-medium text-[#525252]">
                            {{ $accumulatedAccount?->account_name ?? 'Akumulasi Penyusutan Aset Tetap' }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right text-[#737373]">Rp 0,00</td>
                        <td class="px-4 font-mono tabular-nums text-right font-medium text-[#171717]">
                            Rp {{ number_format($preview['total_depreciation'], 2, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-[#f5f5f5] border-t border-[#e5e5e5] h-[44px] text-sm font-semibold">
                        <td colspan="2" class="px-4 text-[#171717]">Total Debit &amp; Kredit</td>
                        <td class="px-4 font-mono tabular-nums text-right text-[#171717]">
                            Rp {{ number_format($preview['total_depreciation'], 2, ',', '.') }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right text-[#171717]">
                            Rp {{ number_format($preview['total_depreciation'], 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <form method="POST" action="{{ route('depreciations.store') }}" class="mt-5 flex items-center justify-end gap-3">
            @csrf
            <input type="hidden" name="period" value="{{ $period }}">

            <a href="{{ route('depreciations.index') }}"
               class="rounded-md border border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5] px-4 py-2 text-sm font-medium text-[#171717] transition-colors">
                Batal
            </a>

            <button type="submit"
                    @disabled($preview['eligible_count'] === 0 || $preview['total_depreciation'] <= 0)
                    class="rounded-md px-4 py-2 text-sm font-medium transition-colors {{ ($preview['eligible_count'] > 0 && $preview['total_depreciation'] > 0) ? 'bg-[#432dd7] hover:bg-[#4f39f6] text-white cursor-pointer' : 'bg-[#f5f5f5] text-[#737373] border border-[#e5e5e5] cursor-not-allowed' }}">
                Posting Jurnal Penyusutan Periode Ini
            </button>
        </form>
    </div>
@endsection
