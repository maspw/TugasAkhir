@extends('layouts.app')

@section('title', 'Detail Prediksi MLR')
@section('breadcrumb', 'Prediksi Nilai Sisa / Detail Koefisien')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                AUDIT TRAIL MULTIPLE LINEAR REGRESSION
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                {{ $prediction->asset?->asset_name ?? '—' }}
            </h1>
            <p class="mt-1 text-[13px] font-mono text-brand">
                {{ $prediction->asset?->asset_code }} &middot; Proyeksi: {{ $prediction->prediction_date?->format('d M Y') }}
            </p>
        </div>

        <a href="{{ route('predictions.salvage.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-iron hover:bg-fog">
            ← Kembali
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Prediksi Nilai Jual (Ŷ)</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-brand">
                Rp {{ number_format((float)$prediction->predicted_salvage_value, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">R² Model</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-onyx">
                {{ number_format((float)$prediction->r_squared, 4) }}
            </p>
        </div>
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">RMSE</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-onyx">
                Rp {{ number_format((float)$prediction->rmse, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-mist bg-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Sumber &amp; Sampel</p>
            <p class="mt-2 text-sm font-semibold text-onyx">
                {{ $prediction->model_source === 'historical_ols' ? 'Historical OLS' : 'Hybrid Benchmark' }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-slate">N = {{ $prediction->sample_size }}</p>
        </div>
    </div>

    @php $c = $prediction->coefficients_json ?? []; @endphp
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-mist bg-paper">
            <h2 class="text-[13px] font-semibold text-onyx">Parameter Input &amp; Koefisien Regresi (OLS)</h2>
        </div>
        <table class="w-full text-[13px]">
            <thead class="bg-fog border-b border-mist">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Variabel</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Nilai Input (X)</th>
                    <th class="px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Koefisien (β)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-onyx">Intersep (β₀)</td>
                    <td class="px-4 text-right font-mono text-slate">1</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_0'] ?? 0), 4, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-onyx">X₁ — Harga Perolehan</td>
                    <td class="px-4 text-right font-mono tabular-nums">Rp {{ number_format((float)$prediction->acquisition_cost_input, 0, ',', '.') }}</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_1'] ?? 0), 6, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-onyx">X₂ — Umur Pakai Proyeksi (Bulan)</td>
                    <td class="px-4 text-right font-mono tabular-nums">{{ $prediction->age_months_projected }} bulan</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_2'] ?? 0), 4, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-onyx">X₃ — Akumulasi OpEx Pemeliharaan</td>
                    <td class="px-4 text-right font-mono tabular-nums">Rp {{ number_format((float)$prediction->cumulative_opex_input, 0, ',', '.') }}</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_3'] ?? 0), 6, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-onyx">X₄ — Akumulasi Impairment</td>
                    <td class="px-4 text-right font-mono tabular-nums">Rp {{ number_format((float)$prediction->net_impairment_input, 0, ',', '.') }}</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_4'] ?? 0), 6, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>
@endsection
