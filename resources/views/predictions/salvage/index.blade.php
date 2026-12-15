@extends('layouts.app')

@section('title', 'Prediksi Nilai Sisa (MLR)')
@section('breadcrumb', 'Analitik Prediktif / Prediksi Nilai Sisa')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                MULTIPLE LINEAR REGRESSION · ORDINARY LEAST SQUARES
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Prediksi Nilai Sisa &amp; Nilai Jual Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Estimasi nilai jual (*salvage value*) aset aktif berbasis data historis pelepasan aset &amp; biaya pemeliharaan.
            </p>
        </div>
    </div>

    {{-- Model Summary Cards --}}
    @php
        $coeffs = $modelSummary['coefficients'] ?? [];
        $sourceLabel = ($modelSummary['model_source'] ?? 'hybrid_benchmark') === 'historical_ols'
            ? 'Historical OLS'
            : 'Hybrid Benchmark';
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Akurasi Model ($R^2$)</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-[#432dd7]">
                {{ number_format((float) ($modelSummary['r_squared'] ?? 0) * 100, 2) }}%
            </p>
            <p class="mt-1 text-[11px] font-mono text-[#737373]">
                R² = {{ number_format((float) ($modelSummary['r_squared'] ?? 0), 4) }}
            </p>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">RMSE Model</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float) ($modelSummary['rmse'] ?? 0), 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-[#737373]">
                Sampel latih: {{ $modelSummary['sample_size'] ?? 0 }} observasi
            </p>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Sumber Data Model</p>
            <p class="mt-2 text-base font-semibold text-[#171717]">{{ $sourceLabel }}</p>
            <p class="mt-1 text-[11px] text-[#737373]">Terisolasi per tenant aktif</p>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Persamaan Regresi</p>
            <p class="mt-2 text-[11px] font-mono text-[#171717] break-all">
                Ŷ = {{ number_format((float)($coeffs['beta_0'] ?? 0), 0, ',', '.') }}
                + ({{ number_format((float)($coeffs['beta_1'] ?? 0), 4) }})X₁
                + ({{ number_format((float)($coeffs['beta_2'] ?? 0), 0, ',', '.') }})X₂
                + ({{ number_format((float)($coeffs['beta_3'] ?? 0), 4) }})X₃
                + ({{ number_format((float)($coeffs['beta_4'] ?? 0), 4) }})X₄
            </p>
        </div>
    </div>

    {{-- Form Eksekusi Prediksi (Admin & Staff Aset) --}}
    @if(in_array(auth()->user()?->role, ['admin', 'staff_aset'], true))
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
            <h2 class="text-[13px] font-semibold text-[#171717] mb-3">Jalankan Prediksi Nilai Sisa (MLR)</h2>
            <form method="POST" action="{{ route('predictions.salvage.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="md:col-span-5">
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Pilih Aset Aktif (untuk mode tunggal)</label>
                    <select name="asset_id"
                            class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                        <option value="">-- Pilih Aset --</option>
                        @foreach ($activeAssets as $asset)
                            <option value="{{ $asset->asset_id }}">
                                [{{ $asset->asset_code }}] {{ $asset->asset_name }} (NBV: Rp {{ number_format((float)$asset->book_value, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Tanggal Proyeksi</label>
                    <input type="date" name="prediction_date" value="{{ now()->endOfYear()->toDateString() }}" required
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div class="md:col-span-4 flex flex-wrap items-center gap-2">
                    <button type="submit" name="mode" value="single"
                            class="h-9 px-4 rounded-md border border-[#a6a5fe] bg-[#d7defd] text-[#432dd7] text-[13px] font-medium hover:bg-[#c4cafd] cursor-pointer">
                        Prediksi 1 Aset
                    </button>
                    <button type="submit" name="mode" value="batch"
                            class="h-9 px-4 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] cursor-pointer">
                        Hitung Semua Aset Aktif
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Tabel Hasil Prediksi --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode &amp; Nama Aset</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Tgl Proyeksi</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Buku (NBV)</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Residu Awal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Prediksi Nilai Jual</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Potensi Untung / Rugi</th>
                    <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse ($predictions as $pred)
                    @php
                        $nbv = (float) ($pred->asset?->book_value ?? 0);
                        $predicted = (float) $pred->predicted_salvage_value;
                        $diff = $predicted - $nbv;
                    @endphp
                    <tr class="h-[46px] hover:bg-[#fafafa] transition-colors">
                        <td class="px-5">
                            <p class="font-medium text-[#171717]">{{ $pred->asset?->asset_name ?? '—' }}</p>
                            <p class="text-[11px] font-mono text-[#432dd7]">{{ $pred->asset?->asset_code ?? '—' }}</p>
                        </td>
                        <td class="px-4 font-mono text-[12px] text-[#525252] whitespace-nowrap">
                            {{ $pred->prediction_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#525252] whitespace-nowrap">
                            Rp {{ number_format($nbv, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-[#737373] whitespace-nowrap">
                            Rp {{ number_format((float)($pred->asset?->residual_value ?? 0), 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-[#432dd7] whitespace-nowrap">
                            Rp {{ number_format($predicted, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums whitespace-nowrap {{ $diff > 0 ? 'text-[#00c950]' : ($diff < 0 ? 'text-[#e11d48]' : 'text-[#525252]') }}">
                            {{ $diff > 0 ? '+' : ($diff < 0 ? '-' : '') }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-center whitespace-nowrap">
                            <a href="{{ route('predictions.salvage.show', $pred->salvage_prediction_id) }}"
                               class="text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2">
                                Koefisien
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                            Belum ada hasil prediksi nilai sisa. Jalankan prediksi untuk memulai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $predictions->links() }}

</div>
@endsection
