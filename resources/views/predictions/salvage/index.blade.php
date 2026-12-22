@extends('layouts.app')

@section('title', 'Prediksi Nilai Sisa (MLR)')
@section('breadcrumb', 'Analitik Prediktif / Prediksi Nilai Sisa')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                MULTIPLE LINEAR REGRESSION · ORDINARY LEAST SQUARES
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Prediksi Nilai Sisa &amp; Nilai Jual Aset Tetap
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Estimasi nilai jual (<em>salvage value</em>) aset aktif berbasis data historis pelepasan aset &amp; biaya pemeliharaan.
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
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Akurasi Model ($R^2$)</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-brand">
                {{ number_format((float) ($modelSummary['r_squared'] ?? 0) * 100, 2) }}%
            </p>
            <p class="mt-1 text-[11px] font-mono text-slate">
                R² = {{ number_format((float) ($modelSummary['r_squared'] ?? 0), 4) }}
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">RMSE Model</p>
            <p class="mt-2 text-2xl font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format((float) ($modelSummary['rmse'] ?? 0), 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-slate">
                Sampel latih: {{ $modelSummary['sample_size'] ?? 0 }} observasi
            </p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Sumber Data Model</p>
            <p class="mt-2 text-base font-semibold text-onyx">{{ $sourceLabel }}</p>
            <p class="mt-1 text-[11px] text-slate">Terisolasi per tenant aktif</p>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Persamaan Regresi</p>
            <p class="mt-2 text-[11px] font-mono text-onyx break-all">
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
        <div class="rounded-xl border border-mist bg-surface p-5">
            <h2 class="text-[13px] font-semibold text-onyx mb-3">Jalankan Prediksi Nilai Sisa (MLR)</h2>
            <form method="POST" action="{{ route('predictions.salvage.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="md:col-span-5">
                    <label class="block text-[12px] font-medium text-iron mb-1">Pilih Aset Aktif (untuk mode tunggal)</label>
                    <select name="asset_id"
                            class="w-full h-9 rounded-md border border-mist px-3 text-[13px] bg-surface focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                        <option value="">-- Pilih Aset --</option>
                        @foreach ($activeAssets as $asset)
                            <option value="{{ $asset->asset_id }}">
                                [{{ $asset->asset_code }}] {{ $asset->asset_name }} (NBV: Rp {{ number_format((float)$asset->book_value, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="block text-[12px] font-medium text-iron mb-1">Tanggal Proyeksi</label>
                    <input type="date" name="prediction_date" value="{{ now()->endOfYear()->toDateString() }}" required
                           class="w-full h-9 rounded-md border border-mist px-3 text-[13px] font-mono focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                </div>

                <div class="md:col-span-4 flex flex-wrap items-center gap-2">
                    <button type="submit" name="mode" value="single"
                            class="h-9 px-4 rounded-md border border-brand-border bg-brand-soft text-brand text-[13px] font-medium hover:bg-emerald-100 cursor-pointer">
                        Prediksi 1 Aset
                    </button>
                    <button type="submit" name="mode" value="batch"
                            class="h-9 px-4 rounded-md bg-brand text-white text-[13px] font-medium hover:bg-brand-hover cursor-pointer">
                        Hitung Semua Aset Aktif
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Tabel Hasil Prediksi --}}
    <div class="rounded-xl border border-mist bg-surface overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-fog border-b border-mist">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Kode &amp; Nama Aset</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Tgl Proyeksi</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Nilai Buku (NBV)</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Residu Awal</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Prediksi Nilai Jual</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Potensi Untung / Rugi</th>
                    <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                @forelse ($predictions as $pred)
                    @php
                        $nbv = (float) ($pred->asset?->book_value ?? 0);
                        $predicted = (float) $pred->predicted_salvage_value;
                        $diff = $predicted - $nbv;
                    @endphp
                    <tr class="h-[46px] hover:bg-paper transition-colors">
                        <td class="px-5">
                            <p class="font-medium text-onyx">{{ $pred->asset?->asset_name ?? '—' }}</p>
                            <p class="text-[11px] font-mono text-brand">{{ $pred->asset?->asset_code ?? '—' }}</p>
                        </td>
                        <td class="px-4 font-mono text-[12px] text-iron whitespace-nowrap">
                            {{ $pred->prediction_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-iron whitespace-nowrap">
                            Rp {{ number_format($nbv, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono tabular-nums text-slate whitespace-nowrap">
                            Rp {{ number_format((float)($pred->asset?->residual_value ?? 0), 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums text-brand whitespace-nowrap">
                            Rp {{ number_format($predicted, 0, ',', '.') }}
                        </td>
                        <td class="px-4 text-right font-mono font-semibold tabular-nums whitespace-nowrap {{ $diff > 0 ? 'text-signal-green' : ($diff < 0 ? 'text-alert-crimson' : 'text-iron') }}">
                            {{ $diff > 0 ? '+' : ($diff < 0 ? '-' : '') }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-center whitespace-nowrap">
                            <a href="{{ route('predictions.salvage.show', $pred->salvage_prediction_id) }}"
                               class="text-[12px] font-medium text-brand hover:underline underline-offset-2">
                                Koefisien
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-[13px] text-slate">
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
