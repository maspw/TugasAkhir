@extends('layouts.app')

@section('title', 'Buku Besar (General Ledger)')
@section('breadcrumb', 'Laporan Akuntansi / Buku Besar')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                GENERAL LEDGER · RUNNING BALANCE PER AKUN
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Buku Besar (General Ledger)
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Mutasi debit/kredit kronologis dan saldo berjalan per akun Bagan Akun (COA).
            </p>
        </div>

        <div class="flex items-center gap-2 print:hidden">
            @if($selectedAccount)
                <a href="{{ route('accounting.ledger', array_merge(request()->query(), ['export' => 'csv'])) }}"
                   class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#171717] hover:bg-[#f5f5f5]">
                    Export CSV
                </a>
            @endif
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center h-9 px-4 rounded-md border border-[#a6a5fe] bg-[#d7defd] text-[#432dd7] text-[13px] font-medium hover:bg-[#c4cafd] cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('accounting.ledger') }}" class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end print:hidden">
        <div class="md:col-span-6">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#737373] mb-1">Pilih Akun (COA)</label>
            <select name="account_id" class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff]">
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->account_id }}" {{ $selectedAccount?->account_id === $acc->account_id ? 'selected' : '' }}>
                        [{{ $acc->account_code }}] {{ $acc->account_name }} ({{ ucfirst($acc->normal_balance) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#737373] mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}"
                   class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono">
        </div>
        <div class="md:col-span-2">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#737373] mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}"
                   class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono">
        </div>
        <div class="md:col-span-2 flex items-center gap-2">
            <button type="submit" class="flex-1 h-9 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] cursor-pointer">
                Tampilkan
            </button>
            @if($startDate || $endDate)
                <a href="{{ route('accounting.ledger', ['account_id' => $selectedAccount?->account_id]) }}"
                   class="inline-flex items-center justify-center h-9 px-3 rounded-md border border-[#e5e5e5] text-[13px] text-[#737373] hover:bg-[#f5f5f5]">
                    Reset
                </a>
            @endif
        </div>
    </form>

    @if ($selectedAccount)
        {{-- Account Info Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode &amp; Nama Akun</p>
                <p class="mt-1 font-mono text-sm font-semibold text-[#432dd7]">{{ $selectedAccount->account_code }}</p>
                <p class="text-[13px] font-medium text-[#171717]">{{ $selectedAccount->account_name }}</p>
            </div>
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kategori &amp; Saldo Normal</p>
                <p class="mt-1 text-[13px] font-medium text-[#171717]">{{ $selectedAccount->account_type }}</p>
                <p class="text-xs font-mono uppercase text-[#525252]">Normal: {{ $selectedAccount->normal_balance }}</p>
            </div>
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Saldo Awal</p>
                <p class="mt-2 text-lg font-mono font-semibold tabular-nums text-[#171717]">
                    Rp {{ number_format($beginningBalance, 2, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Saldo Akhir</p>
                <p class="mt-2 text-lg font-mono font-semibold tabular-nums text-[#432dd7]">
                    Rp {{ number_format($endingBalance, 2, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Running Balance Table --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                    <tr class="h-[40px]">
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Tanggal</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">No. Jurnal</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Keterangan</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Debit (Rp)</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kredit (Rp)</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Saldo Berjalan (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    <tr class="h-[42px] bg-[#fafafa] font-medium">
                        <td class="px-4 font-mono text-[12px] text-[#737373]">{{ $startDate ?: 'Awal' }}</td>
                        <td class="px-4 font-mono text-[12px] text-[#737373]">—</td>
                        <td class="px-4 text-[#171717]">Saldo Awal</td>
                        <td class="px-4 text-right font-mono text-[#737373]">—</td>
                        <td class="px-4 text-right font-mono text-[#737373]">—</td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#171717]">
                            Rp {{ number_format($beginningBalance, 2, ',', '.') }}
                        </td>
                    </tr>

                    @forelse ($entries as $row)
                        <tr class="h-[42px] hover:bg-[#fafafa]">
                            <td class="px-4 font-mono text-[12px] text-[#525252] whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($row['transaction_date'])->format('d M Y') }}
                            </td>
                            <td class="px-4 font-mono text-[12px] text-[#432dd7] whitespace-nowrap">
                                {{ $row['no_ref'] }}
                            </td>
                            <td class="px-4 text-[#171717]">{{ $row['description'] }}</td>
                            <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                                {{ $row['debit'] > 0 ? number_format($row['debit'], 2, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                                {{ $row['kredit'] > 0 ? number_format($row['kredit'], 2, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#171717] whitespace-nowrap">
                                Rp {{ number_format($row['running_balance'], 2, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-[13px] text-[#737373]">
                                Belum ada mutasi pada rentang tanggal ini.
                            </td>
                        </tr>
                    @endforelse

                    <tr class="h-[44px] bg-[#f5f5f5] font-semibold">
                        <td colspan="5" class="px-4 text-right text-[12px] uppercase tracking-wider text-[#525252]">Saldo Akhir</td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#432dd7]">
                            Rp {{ number_format($endingBalance, 2, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif

</div>
@endsection
