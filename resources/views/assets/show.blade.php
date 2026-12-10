@extends('layouts.app')

@section('title', 'Kartu Aset — ' . $asset->asset_code)
@section('breadcrumb', 'Daftar Aset Tetap / ' . $asset->asset_code)

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                KARTU DETAIL ASET TETAP
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                {{ $asset->asset_name }}
            </h1>
            <p class="mt-1 text-[13px] font-mono text-[#432dd7]">
                {{ $asset->asset_code }} &middot; {{ $asset->category?->category_name ?? '—' }}
            </p>
        </div>

        <a href="{{ route('assets.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#525252] hover:bg-[#f5f5f5]">
            ← Kembali ke Daftar Aset
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Harga Perolehan</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float)$asset->acquisition_cost, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-[#737373]">
                Tgl: {{ $asset->acquisition_date?->format('d M Y') ?? '—' }}
            </p>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Buku Saat Ini</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float)$asset->book_value, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-[#737373]">
                Residu: Rp {{ number_format((float)($asset->residual_value ?? 0), 0, ',', '.') }}
                &middot; Akum. susut: Rp {{ number_format((float)($asset->accumulated_depreciation ?? max(0, (float)$asset->acquisition_cost - (float)$asset->book_value)), 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Metode &amp; Umur</p>
            <p class="mt-2 text-sm font-semibold text-[#171717]">
                @if($asset->category && ! $asset->category->is_depreciable)
                    Non-Depreciable
                @elseif(($asset->depreciation_method ?? $asset->category?->depreciation_method) === 'declining_balance')
                    Saldo Menurun Ganda
                @else
                    Garis Lurus
                @endif
            </p>
            <p class="mt-1 text-[11px] font-mono text-[#737373]">
                Umur ekonomis:
                {{ $asset->useful_life_months ? $asset->useful_life_months . ' bulan' : ($asset->category?->useful_life_years ?? 0) . ' tahun' }}
            </p>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Status Aset</p>
            <p class="mt-2 text-sm font-semibold text-[#171717] uppercase font-mono">
                {{ str_replace('_', ' ', $asset->status) }}
            </p>
            <p class="mt-1 text-[11px] text-[#737373]">
                Impairment: {{ $asset->impairments->count() }} catatan
            </p>
        </div>
    </div>

    {{-- Depreciation History --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa]">
            <h2 class="text-[13px] font-semibold text-[#171717]">Riwayat Penyusutan</h2>
        </div>
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Periode</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">No. Jurnal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Beban Susut</th>
                    <th class="px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Akumulasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse ($asset->depreciations as $dep)
                    <tr class="h-[42px] hover:bg-[#fafafa]">
                        <td class="px-5 font-mono text-[12px] text-[#171717]">{{ $dep->period }}</td>
                        <td class="px-4 font-mono text-[12px] text-[#432dd7]">
                            {{ $dep->journal?->no_ref ?? '—' }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#171717]">
                            Rp {{ number_format((float)$dep->depreciation_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-right font-mono tabular-nums text-[#525252]">
                            Rp {{ number_format((float)$dep->accumulated_depreciation, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-center text-[13px] text-[#737373]">
                            Belum ada riwayat penyusutan untuk aset ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
