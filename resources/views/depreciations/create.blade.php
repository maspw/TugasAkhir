@extends('layouts.app')

@section('title', 'Eksekusi Penyusutan Bulanan')
@section('breadcrumb', 'Penyusutan / Eksekusi Periode')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">MULTI-METODE OTOMATIS (PER KATEGORI ASET)</p>
            <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx">
                Eksekusi Penyusutan Periode {{ $period }}
            </h1>
        </div>

        <a href="{{ route('depreciations.index') }}"
           class="inline-flex items-center gap-1.5 rounded-md border border-mist bg-surface hover:bg-fog px-3.5 py-2 text-sm font-medium text-onyx transition-colors shrink-0">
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

    {{-- Parameter Tanggal Rutin & Cut-off Penyusutan --}}
    <div class="rounded-xl border border-mist bg-surface p-5 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-onyx">Parameter Jadwal &amp; Cut-off Konversi Aset</p>
                <p class="mt-0.5 text-xs text-slate">
                    Aset yang dikonversi hingga tanggal <span class="font-mono font-semibold text-onyx">{{ $tenant?->depreciation_cutoff_day ?? 15 }}</span> mulai disusutkan pada periode berjalan (batas periode ini: <span class="font-mono text-brand">{{ $preview['cutoff_date'] ?? '—' }}</span>). Konversi setelah tanggal tersebut mulai disusutkan di bulan berikutnya.
                </p>
            </div>

            @if(auth()->user()?->role === 'admin')
                <form method="POST" action="{{ route('depreciations.settings.update') }}" class="flex flex-wrap items-end gap-2.5 shrink-0">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-medium text-slate mb-1">Tgl Posting Rutin</label>
                        <input type="number" name="depreciation_run_day" min="1" max="28"
                               value="{{ $tenant?->depreciation_run_day ?? 28 }}"
                               class="w-20 h-9 rounded-md border border-mist bg-surface px-2.5 text-xs font-mono tabular-nums text-onyx">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate mb-1">Tgl Cut-off Konversi</label>
                        <input type="number" name="depreciation_cutoff_day" min="1" max="28"
                               value="{{ $tenant?->depreciation_cutoff_day ?? 15 }}"
                               class="w-20 h-9 rounded-md border border-mist bg-surface px-2.5 text-xs font-mono tabular-nums text-onyx">
                    </div>
                    <button type="submit" class="h-9 px-3.5 rounded-md bg-brand hover:bg-brand-hover text-white text-xs font-medium transition-colors cursor-pointer">
                        Simpan Parameter
                    </button>
                </form>
            @else
                <div class="flex items-center gap-3 text-xs font-mono text-iron shrink-0">
                    <span class="px-2.5 py-1 rounded-md border border-mist bg-fog">Tgl Posting: {{ $tenant?->depreciation_run_day ?? 28 }}</span>
                    <span class="px-2.5 py-1 rounded-md border border-mist bg-fog">Cut-off Konversi: Tgl {{ $tenant?->depreciation_cutoff_day ?? 15 }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Period Selector Card --}}
    <div class="rounded-xl border border-mist bg-surface p-5 mb-6">
        <form method="GET" action="{{ route('depreciations.create') }}" class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                <div>
                    <label for="period" class="block text-xs font-medium text-iron mb-1.5">
                        Pilih Periode Penyusutan
                    </label>
                    <input id="period"
                           name="period"
                           type="month"
                           min="{{ $minPeriod }}"
                           max="{{ now()->format('Y-m') }}"
                           value="{{ $period }}"
                           onchange="this.form.submit()"
                           class="rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-onyx focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                    <p class="mt-1.5 text-xs text-slate max-w-xs">
                        Periode minimum yang dapat diproses: <span class="font-mono font-medium text-iron">{{ $minPeriod }}</span>
                        (periode penyusutan sebelumnya sudah diposting / terkunci).
                    </p>
                </div>
                <button type="submit"
                        class="rounded-md border border-mist bg-surface hover:bg-fog px-4 py-2 text-sm font-medium text-onyx transition-colors cursor-pointer">
                    Muat Preview Periode
                </button>
            </div>

            <div class="text-xs text-slate font-mono tabular-nums">
                Aset eligible: <strong class="text-onyx">{{ $preview['eligible_count'] }}</strong>
                &bull; Sudah terposting: <strong class="text-onyx">{{ $preview['already_posted_count'] }}</strong>
            </div>
        </form>
    </div>

    {{-- Informative State if Already Posted or Empty --}}
    @if($preview['eligible_count'] === 0)
        <div class="rounded-xl border border-mist bg-surface p-8 text-center mb-6">
            @if($preview['already_posted_count'] > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 mb-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                    PERIODE SUDAH DIPOSTING
                </span>
                <h2 class="text-base font-semibold text-onyx">
                    Seluruh aset aktif untuk periode <span class="font-mono">{{ $period }}</span> telah disusutkan
                </h2>
                <p class="mt-1 text-xs text-slate max-w-md mx-auto">
                    Tercatat {{ $preview['already_posted_count'] }} aset sudah memiliki jurnal penyusutan pada periode ini. Tombol posting dinonaktifkan untuk mencegah duplikasi (double-posting).
                </p>
            @else
                <h2 class="text-base font-semibold text-onyx">
                    Tidak ada aset aktif yang dapat disusutkan pada periode <span class="font-mono">{{ $period }}</span>
                </h2>
                <p class="mt-1 text-xs text-slate max-w-md mx-auto">
                    Pastikan terdapat aset dengan status <span class="font-mono">active</span> dan nilai buku lebih besar dari Rp 0,00.
                </p>
            @endif
        </div>
    @else
        {{-- Preview Kalkulasi Penyusutan Table --}}
        <div class="rounded-xl border border-mist bg-surface overflow-hidden mb-6">
            <div class="px-5 py-3.5 border-b border-mist flex items-center justify-between">
                <h2 class="text-[16px] font-semibold text-onyx">Preview Kalkulasi Penyusutan</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-fog border-b border-mist h-[40px]">
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Kode Aset</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate">Nama Aset</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Harga Perolehan</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Nilai Buku Sebelumnya</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Beban Bulan Ini</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Nilai Buku Setelahnya</th>
                            <th class="px-4 text-[12px] font-semibold uppercase tracking-wider text-slate text-right">Akumulasi Penyusutan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist text-sm">
                        @foreach($preview['items'] as $item)
                            <tr class="h-[44px] hover:bg-paper transition-colors">
                                <td class="px-4 py-2.5 font-mono text-xs font-medium text-onyx whitespace-nowrap">
                                    {{ $item['asset']->asset_code }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-onyx">{{ $item['asset']->asset_name }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-slate">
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
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right text-iron whitespace-nowrap">
                                    Rp {{ number_format($item['acquisition_cost'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right whitespace-nowrap">
                                    <div class="text-iron">Rp {{ number_format($item['previous_book_value'], 2, ',', '.') }}</div>
                                    <div class="text-[11px] text-slate">Residu: Rp {{ number_format($item['residual_value'], 2, ',', '.') }}</div>
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right font-semibold text-brand whitespace-nowrap">
                                    Rp {{ number_format($item['depreciation_amount'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right font-medium text-onyx whitespace-nowrap">
                                    Rp {{ number_format($item['new_book_value'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right text-iron whitespace-nowrap">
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
    <div class="rounded-xl border border-mist bg-surface p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-mist">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Ringkasan Jurnal Batch</p>
                <h3 class="mt-0.5 text-base font-semibold text-onyx">
                    Jurnal Penyusutan Periode <span class="font-mono">{{ $period }}</span>
                </h3>
            </div>

            @if($preview['eligible_count'] > 0 && $preview['total_depreciation'] > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 self-start sm:self-auto">
                    <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                    BALANCED
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-fog text-slate border border-mist self-start sm:self-auto">
                    TIDAK ADA ENTRI
                </span>
            @endif
        </div>

        <div class="mt-4 rounded-xl border border-mist overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-fog border-b border-mist h-[36px]">
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Kode Akun</th>
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate">Nama Akun</th>
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Debit</th>
                        <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist text-sm">
                    <tr class="h-[44px]">
                        <td class="px-4 font-mono text-xs font-semibold text-brand">
                            {{ $expenseAccount?->account_code ?? '5-1100' }}
                        </td>
                        <td class="px-4 font-medium text-onyx">
                            {{ $expenseAccount?->account_name ?? 'Beban Penyusutan Aset Tetap' }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right font-medium text-onyx">
                            Rp {{ number_format($preview['total_depreciation'], 2, ',', '.') }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right text-slate">Rp 0,00</td>
                    </tr>
                    <tr class="h-[44px]">
                        <td class="px-4 font-mono text-xs font-semibold text-iron">
                            {{ $accumulatedAccount?->account_code ?? '1-2190' }}
                        </td>
                        <td class="px-4 pl-8 font-medium text-iron">
                            {{ $accumulatedAccount?->account_name ?? 'Akumulasi Penyusutan Aset Tetap' }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right text-slate">Rp 0,00</td>
                        <td class="px-4 font-mono tabular-nums text-right font-medium text-onyx">
                            Rp {{ number_format($preview['total_depreciation'], 2, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-fog border-t border-mist h-[44px] text-sm font-semibold">
                        <td colspan="2" class="px-4 text-onyx">Total Debit &amp; Kredit</td>
                        <td class="px-4 font-mono tabular-nums text-right text-onyx">
                            Rp {{ number_format($preview['total_depreciation'], 2, ',', '.') }}
                        </td>
                        <td class="px-4 font-mono tabular-nums text-right text-onyx">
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
               class="rounded-md border border-mist bg-surface hover:bg-fog px-4 py-2 text-sm font-medium text-onyx transition-colors">
                Batal
            </a>

            <button type="submit"
                    @disabled($preview['eligible_count'] === 0 || $preview['total_depreciation'] <= 0)
                    class="rounded-md px-4 py-2 text-sm font-medium transition-colors {{ ($preview['eligible_count'] > 0 && $preview['total_depreciation'] > 0) ? 'bg-brand hover:bg-brand-hover text-white cursor-pointer' : 'bg-fog text-slate border border-mist cursor-not-allowed' }}">
                Posting Jurnal Penyusutan Periode Ini
            </button>
        </form>
    </div>
@endsection
