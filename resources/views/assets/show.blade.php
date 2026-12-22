@extends('layouts.app')

@section('title', 'Kartu Aset — ' . $asset->asset_code)
@section('breadcrumb', 'Daftar Aset Tetap / ' . $asset->asset_code)

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                KARTU DETAIL ASET TETAP
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                {{ $asset->asset_name }}
            </h1>
            <p class="mt-1 text-[13px] font-mono text-brand">
                {{ $asset->asset_code }} &middot; {{ $asset->category?->category_name ?? '—' }}
            </p>
        </div>

        <a href="{{ route('assets.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-iron hover:bg-fog">
            ← Kembali ke Daftar Aset
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Harga Perolehan</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format((float)$asset->acquisition_cost, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-slate">
                Tgl: {{ $asset->acquisition_date?->format('d M Y') ?? '—' }}
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Nilai Buku Saat Ini</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format((float)$asset->book_value, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-slate">
                Residu: Rp {{ number_format((float)($asset->residual_value ?? 0), 0, ',', '.') }}
                &middot; Akum. susut: Rp {{ number_format((float)($asset->accumulated_depreciation ?? max(0, (float)$asset->acquisition_cost - (float)$asset->book_value)), 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Metode &amp; Umur</p>
            <p class="mt-2 text-sm font-semibold text-onyx">
                @if($asset->category && ! $asset->category->is_depreciable)
                    Non-Depreciable
                @elseif(($asset->depreciation_method ?? $asset->category?->depreciation_method) === 'declining_balance')
                    Saldo Menurun Ganda
                @else
                    Garis Lurus
                @endif
            </p>
            <p class="mt-1 text-[11px] font-mono text-slate">
                Umur ekonomis:
                {{ $asset->useful_life_months ? $asset->useful_life_months . ' bulan' : ($asset->category?->useful_life_years ?? 0) . ' tahun' }}
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Status Aset</p>
            <p class="mt-2 text-sm font-semibold text-onyx uppercase font-mono">
                {{ str_replace('_', ' ', $asset->status) }}
            </p>
            <p class="mt-1 text-[11px] text-slate">
                Impairment: {{ $asset->impairments->count() }} catatan
            </p>
        </div>
    </div>

    {{-- Depreciation History --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-mist bg-paper">
            <h2 class="text-[13px] font-semibold text-onyx">Riwayat Penyusutan</h2>
        </div>
        <table class="w-full text-[13px]">
            <thead class="bg-fog border-b border-mist">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Periode</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">No. Jurnal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Beban Susut</th>
                    <th class="px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Akumulasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                @forelse ($asset->depreciations as $dep)
                    <tr class="h-[42px] hover:bg-paper">
                        <td class="px-5 font-mono text-[12px] text-onyx">{{ $dep->period }}</td>
                        <td class="px-4 font-mono text-[12px] text-brand">
                            {{ $dep->journal?->no_ref ?? '—' }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-onyx">
                            Rp {{ number_format((float)$dep->depreciation_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-right font-mono tabular-nums text-iron">
                            Rp {{ number_format((float)$dep->accumulated_depreciation, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-center text-[13px] text-slate">
                            Belum ada riwayat penyusutan untuk aset ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
