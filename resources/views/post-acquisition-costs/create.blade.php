@extends('layouts.app')

@section('title', 'Catat Pengeluaran Pasca-Perolehan')
@section('breadcrumb', 'Pemeliharaan Aset / Input Baru')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Auto-Jurnal Double-Entry</p>
        <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-onyx">
            Catat Pengeluaran Pasca-Perolehan
        </h1>
    </div>

    <a href="{{ route('post-acquisition-costs.index') }}"
       class="inline-flex items-center gap-1.5 rounded-md border border-mist bg-surface hover:bg-fog px-3.5 py-2 text-sm font-medium text-onyx transition-colors shrink-0">
        &larr; Kembali ke Daftar
    </a>
</div>

@if ($assets->isEmpty())
    <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 flex items-center gap-2.5 text-sm text-amber-800">
        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
        <span>Tidak ada aset berstatus <strong>active</strong>. Catat perolehan aset terlebih dahulu.</span>
    </div>
@endif

<div x-data="postAcquisitionForm({
        assetMap: {{ Js::from($assetMap) }},
        initialAssetId: '{{ old('asset_id', $assets->first()?->asset_id ?? '') }}',
        initialType: '{{ old('cost_type', 'opex') }}',
        initialDate: '{{ old('transaction_date', now()->toDateString()) }}',
        initialAmount: '{{ old('amount', '') }}',
        opexAccount: {{ Js::from(['code' => $opexAccount?->account_code ?? '5-1200', 'name' => $opexAccount?->account_name ?? 'Beban Pemeliharaan dan Perbaikan Aset']) }},
        cashAccount: {{ Js::from(['code' => $cashAccount?->account_code ?? '1-1100', 'name' => $cashAccount?->account_name ?? 'Kas / Bank']) }}
     })"
     class="grid grid-cols-12 gap-6 items-start">

    {{-- KOLOM KIRI: Form --}}
    <form method="POST"
          action="{{ route('post-acquisition-costs.store') }}"
          class="col-span-12 lg:col-span-7 rounded-xl border border-mist bg-surface p-6 space-y-6">
        @csrf

        {{-- Section 1: Aset & Tanggal --}}
        <div>
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx pb-3 border-b border-mist">
                1. Aset &amp; Tanggal Transaksi
            </h2>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="asset_id" class="block text-xs font-medium text-iron mb-1.5">
                        Aset Tetap Aktif <span class="text-alert-crimson">*</span>
                    </label>
                    <select id="asset_id" name="asset_id" x-model="assetId" required
                            class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm text-onyx focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                        @foreach ($assets as $asset)
                            <option value="{{ $asset->asset_id }}">
                                [{{ $asset->asset_code }}] - {{ $asset->asset_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('asset_id')
                        <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Info aset dinamis --}}
                <div class="rounded-md border border-mist bg-paper p-3.5" x-show="selectedAsset" x-cloak>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="block text-[11px] uppercase tracking-wider text-slate">Kategori</span>
                            <span class="font-medium text-onyx" x-text="selectedAsset?.category ?? '—'"></span>
                        </div>
                        <div>
                            <span class="block text-[11px] uppercase tracking-wider text-slate">Nilai Perolehan</span>
                            <span class="font-mono tabular-nums text-onyx" x-text="formatRupiah(selectedAsset?.acquisition_cost ?? 0)"></span>
                        </div>
                        <div>
                            <span class="block text-[11px] uppercase tracking-wider text-slate">Nilai Buku Saat Ini</span>
                            <span class="font-mono tabular-nums text-onyx" x-text="formatRupiah(selectedAsset?.book_value ?? 0)"></span>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="transaction_date" class="block text-xs font-medium text-iron mb-1.5">
                        Tanggal Transaksi <span class="text-alert-crimson">*</span>
                    </label>
                    <input id="transaction_date" name="transaction_date" type="date" x-model="transactionDate" required
                           class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-onyx focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                    @error('transaction_date')
                        <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Section 2: Jenis Pengeluaran --}}
        <div>
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx pb-3 border-b border-mist">
                2. Klasifikasi Pengeluaran (PSAK 16)
            </h2>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="block rounded-md border px-4 py-3.5 cursor-pointer transition-colors"
                       :class="type === 'opex' ? 'border-brand bg-brand-soft/30' : 'border-mist bg-surface hover:bg-fog'">
                    <div class="flex items-start gap-2.5">
                        <input type="radio" name="cost_type" value="opex" x-model="type" class="mt-0.5 text-brand focus:ring-brand-border">
                        <div>
                            <div class="text-sm font-semibold text-onyx">Beban Operasional (OpEx)</div>
                            <div class="text-[11px] font-mono text-slate">Revenue Expenditure · 5-1200</div>
                            <p class="mt-1.5 text-[11px] leading-relaxed text-iron">
                                Pemeliharaan rutin (ganti oli, servis berkala) yang dibebankan ke beban periode berjalan tanpa mengubah nilai buku.
                            </p>
                        </div>
                    </div>
                </label>

                <label class="block rounded-md border px-4 py-3.5 cursor-pointer transition-colors"
                       :class="type === 'capex' ? 'border-brand bg-brand-soft/30' : 'border-mist bg-surface hover:bg-fog'">
                    <div class="flex items-start gap-2.5">
                        <input type="radio" name="cost_type" value="capex" x-model="type" class="mt-0.5 text-brand focus:ring-brand-border">
                        <div>
                            <div class="text-sm font-semibold text-onyx">Kapitalisasi Modal (CapEx)</div>
                            <div class="text-[11px] font-mono text-slate">Capital Expenditure · 1-21xx</div>
                            <p class="mt-1.5 text-[11px] leading-relaxed text-iron">
                                Perbaikan besar / penggantian komponen utama yang menambah nilai aset dan disusutkan prospektif.
                            </p>
                        </div>
                    </div>
                </label>
            </div>
            @error('cost_type')
                <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
            @enderror
        </div>

        {{-- Section 3: Nominal & Deskripsi --}}
        <div>
            <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-onyx pb-3 border-b border-mist">
                3. Nominal &amp; Deskripsi Pekerjaan
            </h2>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="amount" class="block text-xs font-medium text-iron mb-1.5">
                        Nominal Pengeluaran (IDR) <span class="text-alert-crimson">*</span>
                    </label>
                    <input id="amount" name="amount" type="number" step="0.01" min="1" x-model="amount" required
                           placeholder="1500000"
                           class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-right text-onyx placeholder:text-slate focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                    @error('amount')
                        <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-xs font-medium text-iron mb-1.5">
                        Deskripsi Pekerjaan / Pengeluaran <span class="text-alert-crimson">*</span>
                    </label>
                    <textarea id="description" name="description" rows="3" required maxlength="1000"
                              placeholder="Contoh: Ganti oli dan filter mesin produksi"
                              class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm text-onyx placeholder:text-slate focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-mist flex items-center justify-end gap-3">
            <a href="{{ route('post-acquisition-costs.index') }}"
               class="rounded-md border border-mist bg-surface hover:bg-fog px-4 py-2 text-sm font-medium text-onyx transition-colors">
                Batal
            </a>
            <button type="submit" @disabled($assets->isEmpty())
                    class="rounded-md bg-brand hover:bg-brand-hover px-4 py-2 text-sm font-medium text-white transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                Simpan &amp; Posting Jurnal
            </button>
        </div>
    </form>

    {{-- KOLOM KANAN: Live Journal Preview --}}
    <div class="col-span-12 lg:col-span-5 lg:sticky lg:top-[80px] rounded-xl border border-mist bg-paper p-5">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-mist">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Simulasi Otomatis</p>
                <h3 class="mt-0.5 text-base font-semibold text-onyx">Live Journal Preview</h3>
            </div>

            <span x-show="numericAmount > 0" x-cloak
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                BALANCED
            </span>
            <span x-show="numericAmount <= 0"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-surface text-slate border border-mist">
                MENUNGGU NOMINAL
            </span>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
            <div class="rounded-md border border-mist bg-surface px-3 py-2">
                <span class="text-slate block">No. Ref (Auto)</span>
                <span class="font-mono font-medium text-onyx" x-text="previewRef"></span>
            </div>
            <div class="rounded-md border border-mist bg-surface px-3 py-2">
                <span class="text-slate block">Tanggal Posting</span>
                <span class="font-mono font-medium tabular-nums text-onyx" x-text="transactionDate || '-'"></span>
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-mist bg-surface overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-fog border-b border-mist h-[36px]">
                        <th class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate">Akun</th>
                        <th class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Debit</th>
                        <th class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist text-xs">
                    <tr class="h-[48px]">
                        <td class="px-3 py-2">
                            <div class="font-mono text-[11px] font-semibold text-brand" x-text="debitAccount.code"></div>
                            <div class="font-medium text-onyx" x-text="debitAccount.name"></div>
                        </td>
                        <td class="px-3 py-2 font-mono tabular-nums text-right font-medium text-onyx" x-text="formattedAmount"></td>
                        <td class="px-3 py-2 font-mono tabular-nums text-right text-slate">Rp 0,00</td>
                    </tr>
                    <tr class="h-[48px]">
                        <td class="px-3 py-2 pl-6">
                            <div class="font-mono text-[11px] font-semibold text-iron" x-text="creditAccount.code"></div>
                            <div class="font-medium text-iron" x-text="creditAccount.name"></div>
                        </td>
                        <td class="px-3 py-2 font-mono tabular-nums text-right text-slate">Rp 0,00</td>
                        <td class="px-3 py-2 font-mono tabular-nums text-right font-medium text-onyx" x-text="formattedAmount"></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-fog border-t border-mist h-[40px] text-xs font-semibold">
                        <td class="px-3 text-onyx">Total</td>
                        <td class="px-3 font-mono tabular-nums text-right text-onyx" x-text="formattedAmount"></td>
                        <td class="px-3 font-mono tabular-nums text-right text-onyx" x-text="formattedAmount"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-3 rounded-md border border-mist bg-surface px-3 py-2.5 text-[11px] leading-relaxed text-iron">
            <template x-if="!isCapex">
                <p><strong class="text-onyx">OpEx:</strong> nilai buku aset tetap
                    <span class="font-mono tabular-nums" x-text="formatRupiah(selectedAsset?.book_value ?? 0)"></span>.
                    Beban diakui pada periode berjalan.</p>
            </template>
            <template x-if="isCapex">
                <p><strong class="text-onyx">CapEx:</strong> nilai buku bertambah menjadi
                    <span class="font-mono tabular-nums text-brand" x-text="formatRupiah(projectedBookValue)"></span>.
                    Penyusutan periode berikutnya dihitung prospektif.</p>
            </template>
        </div>

        <p class="mt-3 text-[11px] leading-relaxed text-slate">
            Pratinjau memastikan aturan <strong>Zero Unbalanced Journal</strong> (<span class="font-mono">&Sigma; Debit = &Sigma; Kredit</span>) terpenuhi sebelum transaksi disimpan secara atomik.
        </p>
    </div>
</div>

<script>
    function postAcquisitionForm(config) {
        return {
            assetMap: config.assetMap,
            assetId: String(config.initialAssetId || ''),
            type: config.initialType || 'opex',
            transactionDate: config.initialDate,
            amount: config.initialAmount,
            opexAccount: config.opexAccount,
            cashAccount: config.cashAccount,

            get selectedAsset() {
                return this.assetMap[this.assetId] ?? null;
            },

            get isCapex() {
                return this.type === 'capex';
            },

            get numericAmount() {
                const val = parseFloat(this.amount);
                return Number.isFinite(val) && val > 0 ? val : 0;
            },

            get formattedAmount() {
                return 'Rp ' + new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                }).format(this.numericAmount);
            },

            get debitAccount() {
                if (!this.isCapex) {
                    return this.opexAccount;
                }

                return {
                    code: this.selectedAsset?.account_code ?? '1-2100',
                    name: this.selectedAsset?.account_name ?? 'Aset Tetap',
                };
            },

            get creditAccount() {
                return this.cashAccount;
            },

            get projectedBookValue() {
                const current = Number(this.selectedAsset?.book_value ?? 0);
                return current + (this.isCapex ? this.numericAmount : 0);
            },

            get previewRef() {
                if (!this.transactionDate) {
                    return (this.isCapex ? 'CAP' : 'MNT') + '-YYYYMM-XXXX';
                }

                const ym = this.transactionDate.slice(0, 7).replace('-', '');
                return `${this.isCapex ? 'CAP' : 'MNT'}-${ym}-XXXX`;
            },

            formatRupiah(value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                }).format(Number(value) || 0);
            },
        };
    }
</script>
@endsection
