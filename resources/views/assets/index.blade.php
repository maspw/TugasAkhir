@extends('layouts.app')

@section('title', 'Daftar Aset Tetap')
@section('breadcrumb', 'Master Data / Daftar Aset Tetap')

@section('content')
<div class="space-y-6">

    {{-- Header + Filter --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                REGISTER ASET TETAP
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Daftar Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Seluruh aset tetap terdaftar beserta harga perolehan, akumulasi penyusutan, nilai buku, dan metode penyusutan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(in_array(auth()->user()->role, ['admin', 'staff_aset'], true))
                <a href="{{ route('assets.import.index') }}"
                   class="inline-flex items-center gap-2 h-9 rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-3 text-[13px] font-medium text-[#0a0a0a] transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Impor Aset Lama
                </a>
            @endif

            <form method="GET" action="{{ route('assets.index') }}" class="flex flex-wrap items-center gap-2" x-data>
            <select name="category_id"
                    @change="$el.closest('form').submit()"
                    class="h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->category_id }}" {{ (string)$categoryFilter === (string)$cat->category_id ? 'selected' : '' }}>
                        [{{ $cat->category_code }}] {{ $cat->category_name }}
                    </option>
                @endforeach
            </select>

            <select name="status"
                    @change="$el.closest('form').submit()"
                    class="h-9 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 text-[13px] text-[#171717] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                <option value="">Semua Status</option>
                <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active</option>
                <option value="fully_depreciated" {{ $statusFilter === 'fully_depreciated' ? 'selected' : '' }}>Fully Depreciated</option>
                <option value="disposed" {{ $statusFilter === 'disposed' ? 'selected' : '' }}>Disposed</option>
            </select>

            @if($categoryFilter || $statusFilter)
                <a href="{{ route('assets.index') }}"
                   class="inline-flex items-center h-9 px-3 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#737373] hover:bg-[#f5f5f5]">
                    Reset
                </a>
            @endif
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode Aset</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nama Aset &amp; Kategori</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Metode</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Harga Perolehan</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Akum. Susut</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Buku</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Residu</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Status</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse ($assets as $asset)
                    @php
                        $accumDep = (float) ($asset->total_depreciation ?? max(0, (float)$asset->acquisition_cost - (float)$asset->book_value));
                        $method = $asset->depreciation_method ?? $asset->category?->depreciation_method;
                        $statusBadge = match ($asset->status) {
                            'active' => ['bg-[#f0fdf4] text-[#15803d] border-emerald-200', 'Active'],
                            'fully_depreciated' => ['bg-[#fffbeb] text-[#b45309] border-amber-200', 'Fully Depreciated'],
                            'disposed' => ['bg-[#fff1f2] text-[#e11d48] border-rose-200', 'Disposed'],
                            default => ['bg-[#f5f5f5] text-[#525252] border-[#e5e5e5]', ucfirst($asset->status)],
                        };
                    @endphp
                    <tr class="h-[46px] hover:bg-[#fafafa] transition-colors">
                        <td class="px-4 font-mono text-[12px] font-semibold text-[#432dd7] whitespace-nowrap">
                            {{ $asset->asset_code }}
                        </td>
                        <td class="px-4">
                            <p class="font-medium text-[#171717]">{{ $asset->asset_name }}</p>
                            <p class="text-[11px] text-[#737373]">{{ $asset->category?->category_name ?? '—' }}</p>
                        </td>
                        <td class="px-4 text-[12px] text-[#525252] whitespace-nowrap">
                            @if($asset->category && ! $asset->category->is_depreciable)
                                Non-Depreciable
                            @elseif($method === 'declining_balance')
                                Saldo Menurun Ganda
                            @else
                                Garis Lurus
                            @endif
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                            Rp {{ number_format((float)$asset->acquisition_cost, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#525252] whitespace-nowrap">
                            Rp {{ number_format($accumDep, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#171717] whitespace-nowrap">
                            Rp {{ number_format((float)$asset->book_value, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#737373] whitespace-nowrap">
                            Rp {{ number_format((float)($asset->residual_value ?? 0), 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border {{ $statusBadge[0] }}">
                                {{ $statusBadge[1] }}
                            </span>
                        </td>
                        <td class="px-4 text-center whitespace-nowrap">
                            <a href="{{ route('reports.asset-card', ['asset_id' => $asset->asset_id]) }}"
                               class="text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                Detail Kartu Aset
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                            Belum ada aset tetap terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
