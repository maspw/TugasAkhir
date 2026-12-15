@extends('layouts.app')

@section('title', 'Detail Prediksi MLR')
@section('breadcrumb', 'Prediksi Nilai Sisa / Detail Koefisien')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                AUDIT TRAIL MULTIPLE LINEAR REGRESSION
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                {{ $prediction->asset?->asset_name ?? '—' }}
            </h1>
            <p class="mt-1 text-[13px] font-mono text-[#432dd7]">
                {{ $prediction->asset?->asset_code }} &middot; Proyeksi: {{ $prediction->prediction_date?->format('d M Y') }}
            </p>
        </div>

        <a href="{{ route('predictions.salvage.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#525252] hover:bg-[#f5f5f5]">
            ← Kembali
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Prediksi Nilai Jual (Ŷ)</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-[#432dd7]">
                Rp {{ number_format((float)$prediction->predicted_salvage_value, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">R² Model</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-[#171717]">
                {{ number_format((float)$prediction->r_squared, 4) }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">RMSE</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float)$prediction->rmse, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Sumber &amp; Sampel</p>
            <p class="mt-2 text-sm font-semibold text-[#171717]">
                {{ $prediction->model_source === 'historical_ols' ? 'Historical OLS' : 'Hybrid Benchmark' }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-[#737373]">N = {{ $prediction->sample_size }}</p>
        </div>
    </div>

    @php $c = $prediction->coefficients_json ?? []; @endphp
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa]">
            <h2 class="text-[13px] font-semibold text-[#171717]">Parameter Input &amp; Koefisien Regresi (OLS)</h2>
        </div>
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Variabel</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Input (X)</th>
                    <th class="px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Koefisien (β)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-[#171717]">Intersep (β₀)</td>
                    <td class="px-4 text-right font-mono text-[#737373]">1</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_0'] ?? 0), 4, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-[#171717]">X₁ — Harga Perolehan</td>
                    <td class="px-4 text-right font-mono tabular-nums">Rp {{ number_format((float)$prediction->acquisition_cost_input, 0, ',', '.') }}</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_1'] ?? 0), 6, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-[#171717]">X₂ — Umur Pakai Proyeksi (Bulan)</td>
                    <td class="px-4 text-right font-mono tabular-nums">{{ $prediction->age_months_projected }} bulan</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_2'] ?? 0), 4, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-[#171717]">X₃ — Akumulasi OpEx Pemeliharaan</td>
                    <td class="px-4 text-right font-mono tabular-nums">Rp {{ number_format((float)$prediction->cumulative_opex_input, 0, ',', '.') }}</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_3'] ?? 0), 6, ',', '.') }}</td>
                </tr>
                <tr class="h-[42px]">
                    <td class="px-5 font-medium text-[#171717]">X₄ — Akumulasi Impairment</td>
                    <td class="px-4 text-right font-mono tabular-nums">Rp {{ number_format((float)$prediction->net_impairment_input, 0, ',', '.') }}</td>
                    <td class="px-5 text-right font-mono tabular-nums">{{ number_format((float)($c['beta_4'] ?? 0), 6, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>
@endsection
