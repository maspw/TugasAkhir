@extends('layouts.app')

@section('title', 'Catat Penurunan Nilai (PSAK 48)')
@section('breadcrumb', 'Penurunan Nilai / Catat Baru')

@section('content')
<div class="space-y-6" x-data="impairmentForm()">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                PSAK 48 · IMPAIRMENT ASSESSMENT
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Catat Penurunan Nilai Aset Tetap
            </h1>
        </div>

        <a href="{{ route('impairments.index') }}"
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
        {{-- Left Form (7 cols) --}}
        <form method="POST" action="{{ route('impairments.store') }}" class="lg:col-span-7 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-4">
            @csrf

            <div>
                <label class="block text-[12px] font-medium text-[#525252] mb-1">Pilih Aset Aktif</label>
                <select name="asset_id" x-model="assetId" required
                        class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                    <option value="">-- Pilih Aset --</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->asset_id }}" {{ old('asset_id') == $asset->asset_id ? 'selected' : '' }}>
                            [{{ $asset->asset_code }}] {{ $asset->asset_name }} (NBV: Rp {{ number_format((float)$asset->book_value, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Tanggal Penilaian</label>
                    <input type="date" name="impairment_date" value="{{ old('impairment_date', now()->toDateString()) }}" required
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Nilai Tercatat Saat Ini (NBV)</label>
                    <input type="text" readonly :value="formatRupiah(carryingAmount)"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] bg-[#f5f5f5] px-3 text-[13px] font-mono tabular-nums text-[#171717]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">
                        Nilai Wajar Dikurangi Biaya Pelepasan (FVLCD)
                    </label>
                    <input type="number" step="0.01" min="0" name="fair_value_less_costs" x-model.number="fvlcd"
                           placeholder="0"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">
                        Nilai Pakai (Value in Use / VIU)
                    </label>
                    <input type="number" step="0.01" min="0" name="value_in_use" x-model.number="viu"
                           placeholder="0"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#525252] mb-1">Indikasi &amp; Alasan Penurunan Nilai</label>
                <textarea name="reason" rows="3" required
                          placeholder="Contoh: Kerusakan fisik akibat banjir / keusangan teknologi..."
                          class="w-full rounded-md border border-[#e5e5e5] p-3 text-[13px] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">{{ old('reason') }}</textarea>
            </div>

            <div class="pt-3 border-t border-[#e5e5e5] flex justify-end gap-2">
                <a href="{{ route('impairments.index') }}"
                   class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#525252] hover:bg-[#f5f5f5]">
                    Batal
                </a>
                <button type="submit"
                        :disabled="estimatedLoss <= 0"
                        class="inline-flex items-center h-9 px-5 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                    Simpan &amp; Posting Jurnal
                </button>
            </div>
        </form>

        {{-- Right Live Preview (5 cols) --}}
        <div class="lg:col-span-5 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Pratinjau Kalkulasi PSAK 48</p>
                <h2 class="text-sm font-semibold text-[#171717] mt-0.5">Simulasi Jurnal Penurunan Nilai</h2>
            </div>

            <div class="space-y-2.5 text-[13px] border-t border-b border-[#e5e5e5] py-3">
                <div class="flex justify-between">
                    <span class="text-[#737373]">Nilai Tercatat (Carrying Amount)</span>
                    <span class="font-mono tabular-nums font-medium text-[#171717]" x-text="formatRupiah(carryingAmount)"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#737373]">Jumlah Terpulihkan (max FVLCD, VIU)</span>
                    <span class="font-mono tabular-nums font-medium text-[#171717]" x-text="formatRupiah(recoverableAmount)"></span>
                </div>
                <div class="flex justify-between pt-2 border-t border-[#f5f5f5]">
                    <span class="font-semibold text-[#171717]">Estimasi Rugi Penurunan Nilai</span>
                    <span class="font-mono tabular-nums font-semibold"
                          :class="estimatedLoss > 0 ? 'text-[#e11d48]' : 'text-[#737373]'"
                          x-text="formatRupiah(estimatedLoss)"></span>
                </div>
            </div>

            <div class="rounded-lg border border-[#e5e5e5] overflow-hidden">
                <table class="w-full text-[12px]">
                    <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                        <tr class="h-8">
                            <th class="px-3 text-left font-semibold text-[#737373]">Akun</th>
                            <th class="px-3 text-right font-semibold text-[#737373]">Debit</th>
                            <th class="px-3 text-right font-semibold text-[#737373]">Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        <tr class="h-9">
                            <td class="px-3 font-mono text-[#171717]">5-1200 Rugi Penurunan Nilai</td>
                            <td class="px-3 text-right font-mono tabular-nums" x-text="formatRupiah(estimatedLoss)"></td>
                            <td class="px-3 text-right font-mono tabular-nums text-[#737373]">0</td>
                        </tr>
                        <tr class="h-9">
                            <td class="px-3 font-mono text-[#171717]">1-2195 Akum. Penurunan Nilai</td>
                            <td class="px-3 text-right font-mono tabular-nums text-[#737373]">0</td>
                            <td class="px-3 text-right font-mono tabular-nums" x-text="formatRupiah(estimatedLoss)"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function impairmentForm() {
    const assets = @json($assets->keyBy('asset_id'));
    return {
        assetId: '{{ old('asset_id', '') }}',
        fvlcd: {{ old('fair_value_less_costs') !== null ? (float) old('fair_value_less_costs') : 'null' }},
        viu: {{ old('value_in_use') !== null ? (float) old('value_in_use') : 'null' }},
        get carryingAmount() {
            const a = assets[this.assetId];
            return a ? parseFloat(a.book_value) : 0;
        },
        get recoverableAmount() {
            return Math.max(parseFloat(this.fvlcd || 0), parseFloat(this.viu || 0));
        },
        get estimatedLoss() {
            if (!this.assetId || (this.fvlcd === null && this.viu === null)) return 0;
            return Math.max(0, this.carryingAmount - this.recoverableAmount);
        },
        formatRupiah(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(val || 0);
        }
    };
}
</script>
@endsection
