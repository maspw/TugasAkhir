@extends('layouts.app')

@section('title', 'Catat Pelepasan Aset')
@section('breadcrumb', 'Pelepasan Aset / Catat Baru')

@section('content')
<div class="space-y-6" x-data="disposalForm()">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                PSAK 16 · ASSET DISPOSAL
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Catat Pelepasan Aset Tetap
            </h1>
        </div>

        <a href="{{ route('disposals.index') }}"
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
        <form method="POST" action="{{ route('disposals.store') }}" class="lg:col-span-7 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-4">
            @csrf

            <div>
                <label class="block text-[12px] font-medium text-[#525252] mb-1">Pilih Aset</label>
                <select name="asset_id" x-model="assetId" required
                        class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                    <option value="">-- Pilih Aset --</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset['asset_id'] }}" {{ old('asset_id') == $asset['asset_id'] ? 'selected' : '' }}>
                            [{{ $asset['asset_code'] }}] {{ $asset['asset_name'] }} (NBV: Rp {{ number_format($asset['book_value'], 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Tanggal Pelepasan</label>
                    <input type="date" name="disposal_date" value="{{ old('disposal_date', now()->toDateString()) }}" required
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Tipe Pelepasan</label>
                    <select name="disposal_type" x-model="disposalType" required
                            class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                        <option value="sale">Penjualan (Sale)</option>
                        <option value="write_off">Penghapusan (Write-Off)</option>
                        <option value="trade_in">Tukar Tambah (Trade-In)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Harga Jual / Nilai Tukar Bersih</label>
                    <input type="number" step="0.01" min="0" name="proceeds_amount"
                           x-model.number="proceedsAmount"
                           :readonly="disposalType === 'write_off'"
                           :class="disposalType === 'write_off' ? 'bg-[#f5f5f5]' : ''"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono tabular-nums focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">No. Dokumen BA / Faktur Jual</label>
                    <input type="text" name="reference_document_no" value="{{ old('reference_document_no') }}" maxlength="100"
                           placeholder="BA-DISP-2026-001"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#525252] mb-1">Pembeli / Penerima (Opsional)</label>
                <input type="text" name="buyer_or_recipient" value="{{ old('buyer_or_recipient') }}" maxlength="150"
                       placeholder="PT Pembeli Aset / Gudang Scrap"
                       class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#525252] mb-1">Catatan / Alasan Pelepasan</label>
                <textarea name="notes" rows="3" required
                          placeholder="Alasan penjualan atau penghapusan aset..."
                          class="w-full rounded-md border border-[#e5e5e5] p-3 text-[13px] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-3 border-t border-[#e5e5e5] flex justify-end gap-2">
                <a href="{{ route('disposals.index') }}"
                   class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#525252] hover:bg-[#f5f5f5]">
                    Batal
                </a>
                <button type="submit"
                        :disabled="!selectedAsset"
                        class="inline-flex items-center h-9 px-5 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                    Simpan &amp; Posting Jurnal
                </button>
            </div>
        </form>

        {{-- Right Live Preview --}}
        <div class="lg:col-span-5 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Pratinjau PSAK 16</p>
                <h2 class="text-sm font-semibold text-[#171717] mt-0.5">Estimasi Laba / Rugi &amp; Jurnal</h2>
            </div>

            <div class="space-y-2 text-[13px] border-t border-b border-[#e5e5e5] py-3">
                <div class="flex justify-between">
                    <span class="text-[#737373]">Harga Perolehan</span>
                    <span class="font-mono tabular-nums text-[#171717]" x-text="formatRupiah(cost)"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#737373]">Akumulasi Penyusutan</span>
                    <span class="font-mono tabular-nums text-[#525252]" x-text="formatRupiah(accDep)"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#737373]">Akumulasi Impairment</span>
                    <span class="font-mono tabular-nums text-[#525252]" x-text="formatRupiah(accImp)"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#737373]">Nilai Buku (NBV)</span>
                    <span class="font-mono tabular-nums font-medium text-[#171717]" x-text="formatRupiah(nbv)"></span>
                </div>
                <div class="flex justify-between pt-2 border-t border-[#f5f5f5]">
                    <span class="font-semibold text-[#171717]">Estimasi Laba / (Rugi)</span>
                    <span class="font-mono tabular-nums font-semibold"
                          :class="gainLoss > 0 ? 'text-[#00c950]' : (gainLoss < 0 ? 'text-[#e11d48]' : 'text-[#525252]')"
                          x-text="(gainLoss > 0 ? '+' : (gainLoss < 0 ? '-' : '')) + formatRupiah(Math.abs(gainLoss))"></span>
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
                        <tr class="h-8" x-show="effectiveProceeds > 0">
                            <td class="px-3 font-mono">1-1100 Kas / Bank</td>
                            <td class="px-3 text-right font-mono tabular-nums" x-text="formatRupiah(effectiveProceeds)"></td>
                            <td class="px-3 text-right font-mono text-[#737373]">0</td>
                        </tr>
                        <tr class="h-8" x-show="accDep > 0">
                            <td class="px-3 font-mono">1-2190 Akum. Penyusutan</td>
                            <td class="px-3 text-right font-mono tabular-nums" x-text="formatRupiah(accDep)"></td>
                            <td class="px-3 text-right font-mono text-[#737373]">0</td>
                        </tr>
                        <tr class="h-8" x-show="accImp > 0">
                            <td class="px-3 font-mono">1-2195 Akum. Impairment</td>
                            <td class="px-3 text-right font-mono tabular-nums" x-text="formatRupiah(accImp)"></td>
                            <td class="px-3 text-right font-mono text-[#737373]">0</td>
                        </tr>
                        <tr class="h-8" x-show="gainLoss < 0">
                            <td class="px-3 font-mono text-[#e11d48]">5-1300 Rugi Pelepasan</td>
                            <td class="px-3 text-right font-mono tabular-nums text-[#e11d48]" x-text="formatRupiah(Math.abs(gainLoss))"></td>
                            <td class="px-3 text-right font-mono text-[#737373]">0</td>
                        </tr>
                        <tr class="h-8" x-show="cost > 0">
                            <td class="px-3 font-mono" x-text="(selectedAsset?.asset_account_code || '1-2100') + ' Aset Tetap'"></td>
                            <td class="px-3 text-right font-mono text-[#737373]">0</td>
                            <td class="px-3 text-right font-mono tabular-nums" x-text="formatRupiah(cost)"></td>
                        </tr>
                        <tr class="h-8" x-show="gainLoss > 0">
                            <td class="px-3 font-mono text-[#00c950]">4-1100 Laba Pelepasan</td>
                            <td class="px-3 text-right font-mono text-[#737373]">0</td>
                            <td class="px-3 text-right font-mono tabular-nums text-[#00c950]" x-text="formatRupiah(gainLoss)"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function disposalForm() {
    const assets = @json($assets->keyBy('asset_id'));
    return {
        assetId: '{{ old('asset_id', '') }}',
        disposalType: '{{ old('disposal_type', 'sale') }}',
        proceedsAmount: {{ old('proceeds_amount', 0) }},
        get selectedAsset() {
            return assets[this.assetId] || null;
        },
        get cost() { return this.selectedAsset ? parseFloat(this.selectedAsset.acquisition_cost) : 0; },
        get accDep() { return this.selectedAsset ? parseFloat(this.selectedAsset.accumulated_depreciation) : 0; },
        get accImp() { return this.selectedAsset ? parseFloat(this.selectedAsset.accumulated_impairment) : 0; },
        get nbv() { return this.selectedAsset ? parseFloat(this.selectedAsset.book_value) : 0; },
        get effectiveProceeds() {
            return this.disposalType === 'write_off' ? 0 : parseFloat(this.proceedsAmount || 0);
        },
        get gainLoss() {
            return this.selectedAsset ? (this.effectiveProceeds - this.nbv) : 0;
        },
        formatRupiah(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(val || 0);
        }
    };
}
</script>
@endsection
