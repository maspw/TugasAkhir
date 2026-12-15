@extends('layouts.app')

@section('title', 'Simulasi Penggantian EAC')
@section('breadcrumb', 'Rekomendasi EAC / Simulasi Baru')

@section('content')
<div class="space-y-6" x-data="eacSimulator()">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                CAPITAL BUDGETING · EQUIVALENT ANNUAL COST
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Simulasi Analisis Penggantian Aset (EAC)
            </h1>
        </div>

        <a href="{{ route('recommendations.eac.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#525252] hover:bg-[#f5f5f5]">
            ← Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] text-[#e11d48]">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <form method="POST" action="{{ route('recommendations.eac.store') }}" class="lg:col-span-7 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Pilih Aset Aktif (Defender)</label>
                    <select name="asset_id" x-model="assetId" @change="onAssetChange()" required
                            class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                        <option value="">-- Pilih Aset --</option>
                        @foreach ($assets as $asset)
                            <option value="{{ $asset['asset_id'] }}">
                                [{{ $asset['asset_code'] }}] {{ $asset['asset_name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Tanggal Analisis</label>
                    <input type="date" name="analysis_date" value="{{ old('analysis_date', now()->toDateString()) }}" required
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#525252] mb-1">Tingkat Diskonto / MARR (% per tahun)</label>
                <input type="number" step="0.01" min="0" max="100" name="discount_rate_percent" x-model.number="ratePercent" required
                       class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
            </div>

            {{-- Defender Parameters --}}
            <div class="pt-3 border-t border-[#e5e5e5] space-y-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Parameter Aset Lama (Defender)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Nilai Jual Saat Ini (P_now)</label>
                        <input type="number" step="0.01" min="0" name="defender_current_value" x-model.number="defCurrent" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Nilai Sisa Akhir (S_end)</label>
                        <input type="number" step="0.01" min="0" name="defender_terminal_salvage" x-model.number="defSalvage" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Sisa Umur Manfaat (Tahun)</label>
                        <input type="number" min="1" max="100" name="defender_remaining_years" x-model.number="defYears" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">OpEx Tahunan (AOC)</label>
                        <input type="number" step="0.01" min="0" name="defender_annual_opex" x-model.number="defOpex" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                </div>
            </div>

            {{-- Challenger Parameters --}}
            <div class="pt-3 border-t border-[#e5e5e5] space-y-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Parameter Aset Pengganti (Challenger)</p>
                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Nama / Spesifikasi Kandidat Baru</label>
                    <input type="text" name="challenger_name" value="{{ old('challenger_name') }}" required maxlength="150"
                           placeholder="Contoh: Truk Hino Dutro Euro 4 Baru"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Harga Beli Baru (I₀)</label>
                        <input type="number" step="0.01" min="0" name="challenger_cost" x-model.number="chalCost" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Estimasi Nilai Sisa (S_new)</label>
                        <input type="number" step="0.01" min="0" name="challenger_salvage" x-model.number="chalSalvage" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Umur Ekonomis (Tahun)</label>
                        <input type="number" min="1" max="100" name="challenger_life_years" x-model.number="chalYears" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Estimasi OpEx Tahunan (AOC)</label>
                        <input type="number" step="0.01" min="0" name="challenger_annual_opex" x-model.number="chalOpex" required
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#525252] mb-1">Catatan Analisis (Opsional)</label>
                <textarea name="notes" rows="2" class="w-full rounded-md border border-[#e5e5e5] p-3 text-[13px]">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-3 border-t border-[#e5e5e5] flex justify-end gap-2">
                <a href="{{ route('recommendations.eac.index') }}"
                   class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#525252] hover:bg-[#f5f5f5]">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center h-9 px-5 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] cursor-pointer">
                    Simpan Rekomendasi EAC
                </button>
            </div>
        </form>

        {{-- Right Live Preview --}}
        <div class="lg:col-span-5 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-5">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Pratinjau Perbandingan EAC Real-Time</p>
                <h2 class="text-sm font-semibold text-[#171717] mt-0.5">Keputusan Penggantian Aset</h2>
            </div>

            <div class="grid grid-cols-1 gap-3">
                <div class="rounded-lg border border-[#e5e5e5] bg-[#fafafa] p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">EAC Defender (Aset Lama / Thn)</p>
                    <p class="mt-1 text-2xl font-mono font-semibold tabular-nums text-[#171717]" x-text="formatRupiah(defenderEac)"></p>
                </div>

                <div class="rounded-lg border border-[#a6a5fe] bg-[#d7defd]/40 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#432dd7]">EAC Challenger (Aset Baru / Thn)</p>
                    <p class="mt-1 text-2xl font-mono font-semibold tabular-nums text-[#432dd7]" x-text="formatRupiah(challengerEac)"></p>
                </div>
            </div>

            <div class="pt-3 border-t border-[#e5e5e5] space-y-2 text-[13px]">
                <div class="flex justify-between">
                    <span class="text-[#737373]">Potensi Penghematan / Tahun</span>
                    <span class="font-mono font-semibold tabular-nums"
                          :class="annualSavings > 0 ? 'text-[#00c950]' : 'text-[#525252]'"
                          x-text="formatRupiah(annualSavings)"></span>
                </div>
                <div class="flex items-center justify-between pt-2">
                    <span class="font-semibold text-[#171717]">Status Rekomendasi</span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border"
                          :class="decisionBadgeClass"
                          x-text="decisionLabel"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function eacSimulator() {
    const assets = @json($assets->keyBy('asset_id'));
    return {
        assetId: '{{ old('asset_id', '') }}',
        ratePercent: {{ old('discount_rate_percent', 10) }},
        defCurrent: {{ old('defender_current_value', 0) }},
        defSalvage: {{ old('defender_terminal_salvage', 0) }},
        defYears: {{ old('defender_remaining_years', 1) }},
        defOpex: {{ old('defender_annual_opex', 0) }},
        chalCost: {{ old('challenger_cost', 0) }},
        chalSalvage: {{ old('challenger_salvage', 0) }},
        chalYears: {{ old('challenger_life_years', 5) }},
        chalOpex: {{ old('challenger_annual_opex', 0) }},
        onAssetChange() {
            const a = assets[this.assetId];
            if (!a) return;
            this.defCurrent = parseFloat(a.defender_current_value || 0);
            this.defSalvage = parseFloat(a.defender_terminal_salvage || 0);
            this.defYears = parseInt(a.defender_remaining_years || 1);
            this.defOpex = parseFloat(a.defender_annual_opex || 0);
        },
        calcEac(initialVal, salvageVal, opex, rate, years) {
            const n = Math.max(1, parseInt(years || 1));
            const i = Math.max(0, parseFloat(rate || 0));
            const crf = i <= 0 ? (1 / n) : ((i * Math.pow(1 + i, n)) / (Math.pow(1 + i, n) - 1));
            const pvSalvage = i > 0 ? (salvageVal / Math.pow(1 + i, n)) : salvageVal;
            return ((initialVal - pvSalvage) * crf) + opex;
        },
        get defenderEac() {
            return this.calcEac(this.defCurrent || 0, this.defSalvage || 0, this.defOpex || 0, (this.ratePercent || 0) / 100, this.defYears);
        },
        get challengerEac() {
            return this.calcEac(this.chalCost || 0, this.chalSalvage || 0, this.chalOpex || 0, (this.ratePercent || 0) / 100, this.chalYears);
        },
        get annualSavings() {
            return this.defenderEac - this.challengerEac;
        },
        get decisionStatus() {
            if (this.defenderEac > this.challengerEac) return 'replace_now';
            if ((this.challengerEac - this.defenderEac) <= (0.10 * this.challengerEac)) return 'monitor';
            return 'retain';
        },
        get decisionLabel() {
            if (this.decisionStatus === 'replace_now') return 'SEGERA GANTI';
            if (this.decisionStatus === 'monitor') return 'PANTAU';
            return 'PERTAHANKAN';
        },
        get decisionBadgeClass() {
            if (this.decisionStatus === 'replace_now') return 'bg-[#fff1f2] text-[#e11d48] border-rose-200';
            if (this.decisionStatus === 'monitor') return 'bg-[#fffbeb] text-[#b45309] border-amber-200';
            return 'bg-[#f0fdf4] text-[#15803d] border-emerald-200';
        },
        formatRupiah(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(val || 0);
        }
    };
}
</script>
@endsection
