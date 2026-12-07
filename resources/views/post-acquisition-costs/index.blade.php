@extends('layouts.app')

@section('title', 'Pemeliharaan Aset')
@section('breadcrumb', 'Transaksi Aset / Pemeliharaan Aset')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                PENGELUARAN PASCA-PEROLEHAN
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Pemeliharaan Aset
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Pencatatan OpEx (beban periode) dan CapEx (kapitalisasi) beserta auto-jurnal double-entry.
            </p>
        </div>

        @if ($canManage)
            <a href="{{ route('post-acquisition-costs.create') }}"
               class="inline-flex items-center gap-2 h-9 px-4 rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] text-[13px] font-medium text-[#0a0a0a] transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Catat Pengeluaran
            </a>
        @endif
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="min-w-0 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Total Transaksi Pemeliharaan</p>
            <p class="mt-1 text-[20px] leading-tight font-mono font-semibold tabular-nums text-[#171717]">
                {{ number_format((int) ($stats->total_count ?? 0), 0, ',', '.') }}
                <span class="text-xs font-sans font-normal text-[#737373]">transaksi</span>
            </p>
        </div>

        <div class="min-w-0 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Total Beban Operasional (OpEx)</p>
            <p class="mt-1 text-[20px] leading-tight font-mono font-semibold tabular-nums text-[#171717] break-words">
                Rp {{ number_format((float) ($stats->total_opex ?? 0), 2, ',', '.') }}
            </p>
        </div>

        <div class="min-w-0 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Total Kapitalisasi Modal (CapEx)</p>
            <p class="mt-1 text-[20px] leading-tight font-mono font-semibold tabular-nums text-[#432dd7] break-words">
                Rp {{ number_format((float) ($stats->total_capex ?? 0), 2, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('post-acquisition-costs.index') }}"
          class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 lg:flex lg:flex-row lg:flex-wrap lg:items-end">
        <div class="min-w-0 sm:col-span-2 lg:flex-[2] lg:min-w-[220px]">
            <label for="asset_id" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">Aset</label>
            <select id="asset_id" name="asset_id"
                    class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                <option value="">Semua Aset</option>
                @foreach ($assets as $asset)
                    <option value="{{ $asset->asset_id }}" {{ (string) $assetFilter === (string) $asset->asset_id ? 'selected' : '' }}>
                        [{{ $asset->asset_code }}] {{ $asset->asset_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="min-w-0 lg:flex-1 lg:min-w-[130px]">
            <label for="cost_type" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">Jenis</label>
            <select id="cost_type" name="cost_type"
                    class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                <option value="">Semua Jenis</option>
                <option value="opex" {{ $typeFilter === 'opex' ? 'selected' : '' }}>OpEx</option>
                <option value="capex" {{ $typeFilter === 'capex' ? 'selected' : '' }}>CapEx</option>
            </select>
        </div>

        <div class="min-w-0 lg:flex-1 lg:min-w-[150px]">
            <label for="start_date" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">Dari Tanggal</label>
            <input id="start_date" name="start_date" type="date" value="{{ $startDate }}"
                   class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] font-mono tabular-nums text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
        </div>

        <div class="min-w-0 lg:flex-1 lg:min-w-[150px]">
            <label for="end_date" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">Sampai Tanggal</label>
            <input id="end_date" name="end_date" type="date" value="{{ $endDate }}"
                   class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] font-mono tabular-nums text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
        </div>

        <div class="min-w-0 sm:col-span-2 lg:flex-1 lg:min-w-[180px]">
            <label for="search" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373] mb-1.5">Cari Deskripsi</label>
            <input id="search" name="search" type="text" value="{{ $search }}" placeholder="Ganti oli, overhaul mesin..."
                   class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] placeholder:text-[#737373] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
        </div>

        <div class="flex items-center gap-2 sm:col-span-2 lg:shrink-0 lg:justify-end">
            <button type="submit"
                    class="inline-flex items-center h-9 px-4 rounded-md bg-[#432dd7] text-[13px] font-medium text-white hover:bg-[#4f39f6] transition-colors">
                Cari
            </button>
            @if ($hasFilters)
                <a href="{{ route('post-acquisition-costs.index') }}"
                   class="inline-flex items-center h-9 px-3 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#737373] hover:bg-[#f5f5f5]">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                    <tr class="h-[40px]">
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373] whitespace-nowrap">Tanggal</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aset</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Jenis</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Deskripsi Pekerjaan</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nominal (Rp)</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373] whitespace-nowrap">No. Ref Jurnal</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Pencatat</th>
                        <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    @forelse ($records as $record)
                        @php
                            $isCapex = $record->isCapitalExpenditure();
                            $roleLabel = match ($record->creator?->role) {
                                'admin' => 'Admin',
                                'staff_aset' => 'Staff Aset',
                                'teknisi' => 'Teknisi',
                                'pimpinan' => 'Pimpinan',
                                default => ucfirst((string) ($record->creator?->role ?? '—')),
                            };
                        @endphp
                        <tr class="h-[46px] hover:bg-[#fafafa] transition-colors align-top">
                            <td class="px-4 py-2.5 font-mono text-[12px] tabular-nums text-[#171717] whitespace-nowrap">
                                {{ $record->transaction_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5">
                                <p class="font-mono text-[11px] font-semibold text-[#432dd7]">{{ $record->asset?->asset_code ?? '—' }}</p>
                                <p class="font-medium text-[#171717]">{{ $record->asset?->asset_name ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                @if ($isCapex)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-[#d7defd] text-[#432dd7] border border-[#a6a5fe]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#432dd7]"></span>
                                        CapEx
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        OpEx
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-[#525252] max-w-[280px]">
                                <p class="line-clamp-2">{{ $record->description }}</p>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono tabular-nums font-medium text-[#171717] whitespace-nowrap">
                                Rp {{ number_format((float) $record->amount, 2, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 font-mono text-[12px] text-[#432dd7] whitespace-nowrap">
                                {{ $record->journal?->no_ref ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <p class="text-[12px] font-medium text-[#171717]">{{ $record->creator?->username ?? '—' }}</p>
                                <p class="text-[11px] text-[#737373]">{{ $roleLabel }}</p>
                            </td>
                            <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                <a href="{{ route('post-acquisition-costs.show', $record) }}"
                                   class="text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                @if ($hasFilters)
                                    <p class="text-sm font-medium text-[#171717]">Tidak ada transaksi yang cocok dengan filter</p>
                                    <p class="mt-1 text-[13px] text-[#737373]">
                                        Coba ubah aset, jenis, rentang tanggal, atau kata kunci deskripsi.
                                    </p>
                                @else
                                    <p class="text-sm font-medium text-[#171717]">Belum ada riwayat pemeliharaan</p>
                                    <p class="mt-1 text-[13px] text-[#737373]">
                                        Catat pengeluaran pasca-perolehan untuk membentuk jurnal umum otomatis.
                                    </p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="border-t border-[#e5e5e5] px-4 py-3 bg-[#fafafa]">
                {{ $records->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
