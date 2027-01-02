@extends('layouts.app')

@section('title', 'Jurnal Umum (General Journal)')
@section('breadcrumb', 'Laporan Akuntansi / Jurnal Umum')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                GENERAL JOURNAL · DOUBLE-ENTRY AUDIT TRAIL
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Jurnal Umum
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Daftar seluruh entri jurnal transaksi siklus aset tetap secara kronologis beserta kontrol keseimbangan Debit &amp; Kredit.
            </p>
        </div>

        <div class="flex items-center gap-2 print:hidden">
            <a href="{{ route('accounting.journals', array_merge(request()->query(), ['export' => 'csv'])) }}"
               class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-onyx hover:bg-fog">
                Export CSV
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center h-9 px-4 rounded-md border border-brand-border bg-brand-soft text-brand text-[13px] font-medium hover:bg-emerald-100 cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('accounting.journals') }}" class="rounded-xl border border-mist bg-surface p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end print:hidden">
        <div class="md:col-span-2">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}"
                   class="w-full h-9 rounded-md border border-mist px-3 text-[13px] font-mono">
        </div>
        <div class="md:col-span-2">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}"
                   class="w-full h-9 rounded-md border border-mist px-3 text-[13px] font-mono">
        </div>
        <div class="md:col-span-3">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate mb-1">Jenis Transaksi</label>
            <select name="type" class="w-full h-9 rounded-md border border-mist px-3 text-[13px] bg-surface">
                <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Semua Transaksi</option>
                <option value="OPN" {{ $type === 'OPN' ? 'selected' : '' }}>Saldo Awal Migrasi (OPN)</option>
                <option value="ACQ" {{ $type === 'ACQ' ? 'selected' : '' }}>Perolehan Aset (ACQ)</option>
                <option value="CNV" {{ $type === 'CNV' ? 'selected' : '' }}>Konversi Aset Tetap (CNV)</option>
                <option value="PAY" {{ $type === 'PAY' ? 'selected' : '' }}>Pembayaran Vendor (PAY)</option>
                <option value="CAPEX" {{ $type === 'CAPEX' ? 'selected' : '' }}>Kapitalisasi CapEx (CAP)</option>
                <option value="OPEX" {{ $type === 'OPEX' ? 'selected' : '' }}>Pemeliharaan OpEx (MNT)</option>
                <option value="DEP" {{ $type === 'DEP' ? 'selected' : '' }}>Penyusutan Bulanan (DEP)</option>
                <option value="IMP" {{ $type === 'IMP' ? 'selected' : '' }}>Impairment PSAK 48 (IMP)</option>
                <option value="REV-IMP" {{ $type === 'REV-IMP' ? 'selected' : '' }}>Pembalikan Impairment (REV-IMP)</option>
                <option value="DISP" {{ $type === 'DISP' ? 'selected' : '' }}>Pelepasan Aset (DISP)</option>
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate mb-1">Cari No. Ref / Keterangan</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="Contoh: JRN-DEP / Truk..."
                   class="w-full h-9 rounded-md border border-mist px-3 text-[13px]">
        </div>
        <div class="md:col-span-2 flex items-center gap-2">
            <button type="submit" class="flex-1 h-9 rounded-md bg-brand text-white text-[13px] font-medium hover:bg-brand-hover cursor-pointer">
                Filter
            </button>
            @if($startDate || $endDate || $type !== 'all' || $search !== '')
                <a href="{{ route('accounting.journals') }}"
                   class="inline-flex items-center justify-center h-9 px-3 rounded-md border border-mist text-[13px] text-slate hover:bg-fog">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Balance Summary Bar --}}
    <div class="rounded-xl border border-mist bg-surface px-5 py-3 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-6 text-[13px]">
            <div>
                <span class="text-slate">Total Debit:</span>
                <span class="ml-1 font-mono font-semibold tabular-nums text-onyx">Rp {{ number_format($totalDebit, 2, ',', '.') }}</span>
            </div>
            <div>
                <span class="text-slate">Total Kredit:</span>
                <span class="ml-1 font-mono font-semibold tabular-nums text-onyx">Rp {{ number_format($totalKredit, 2, ',', '.') }}</span>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-mono font-semibold border {{ $isBalanced ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-alert-crimson border-rose-200' }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $isBalanced ? 'bg-signal-green' : 'bg-alert-crimson' }}"></span>
            {{ $isBalanced ? 'BALANCED' : 'UNBALANCED' }}
        </span>
    </div>

    {{-- General Journal Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-fog border-b border-mist">
                <tr class="h-[40px]">
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Tanggal</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">No. Jurnal</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Kode Akun</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Nama Akun &amp; Keterangan</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Debit (Rp)</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Kredit (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                @forelse ($journals as $journal)
                    @foreach ($journal->details as $idx => $detail)
                        @php $isCreditRow = (float) $detail->kredit > 0 && (float) $detail->debit == 0; @endphp
                        <tr class="h-[40px] hover:bg-paper {{ $idx === 0 ? 'border-t-2 border-mist' : '' }}">
                            <td class="px-4 font-mono text-[12px] text-iron whitespace-nowrap">
                                {{ $idx === 0 ? ($journal->transaction_date?->format('d M Y') ?? '—') : '' }}
                            </td>
                            <td class="px-4 font-mono text-[12px] font-medium text-brand whitespace-nowrap">
                                {{ $idx === 0 ? $journal->no_ref : '' }}
                            </td>
                            <td class="px-4 font-mono text-[12px] text-iron whitespace-nowrap">
                                {{ $detail->account?->account_code ?? '—' }}
                            </td>
                            <td class="px-4 {{ $isCreditRow ? 'pl-10 text-iron' : 'font-medium text-onyx' }}">
                                <p>{{ $detail->account?->account_name ?? '—' }}</p>
                                @if ($idx === 0)
                                    <p class="text-[11px] font-normal text-slate">{{ $journal->description }}</p>
                                @endif
                            </td>
                            <td class="px-4 text-right font-mono tabular-nums text-onyx whitespace-nowrap">
                                {{ (float)$detail->debit > 0 ? number_format((float)$detail->debit, 2, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 text-right font-mono tabular-nums text-onyx whitespace-nowrap">
                                {{ (float)$detail->kredit > 0 ? number_format((float)$detail->kredit, 2, ',', '.') : '—' }}
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-[13px] text-slate">
                            Tidak ada entri jurnal pada filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $journals->links() }}

</div>
@endsection
