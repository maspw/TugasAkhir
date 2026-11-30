@extends('layouts.app')

@section('title', 'Catat Perolehan Aset')
@section('breadcrumb', 'Perolehan Aset / Input Baru')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Auto-Jurnal Double-Entry</p>
            <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-[#171717]">
                Input Perolehan Aset Tetap
            </h1>
        </div>

        <a href="{{ route('acquisitions.index') }}"
           class="inline-flex items-center gap-1.5 rounded-md border border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5] px-3.5 py-2 text-sm font-medium text-[#171717] transition-colors shrink-0">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <div x-data="acquisitionPreview({
            categoryMap: {{ Js::from($categoryAccountMap) }},
            paymentMap: {{ Js::from($paymentAccountMap) }},
            initialCategoryId: '{{ old('category_id', $categories->first()?->category_id ?? '') }}',
            initialCost: '{{ old('acquisition_cost', '') }}',
            initialPaymentMethod: '{{ old('payment_method', 'tunai') }}',
            initialAssetName: '{{ old('asset_name', '') }}',
            initialDate: '{{ old('acquisition_date', now()->toDateString()) }}'
         })"
         class="grid grid-cols-12 gap-6 items-start">

        {{-- KOLOM KIRI (60% -> 7 kolom): Form Input Terstruktur --}}
        <form method="POST"
              action="{{ route('acquisitions.store') }}"
              class="col-span-12 lg:col-span-7 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-6">
            @csrf

            {{-- Section 1: Identitas Aset Tetap --}}
            <div>
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717] pb-3 border-b border-[#e5e5e5]">
                    1. Informasi Aset Tetap
                </h2>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="asset_code" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Kode Aset
                        </label>
                        <input id="asset_code"
                               type="text"
                               value="Otomatis oleh sistem (AST-XXX-YYYY-000X)"
                               readonly
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#f5f5f5] px-3 py-2 text-xs font-mono text-[#737373] cursor-not-allowed focus:outline-none">
                    </div>

                    <div>
                        <label for="category_id" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Kategori Aset <span class="text-[#e11d48]">*</span>
                        </label>
                        <select id="category_id"
                                name="category_id"
                                x-model="categoryId"
                                required
                                class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                            @foreach($categories as $category)
                                <option value="{{ $category->category_id }}">
                                    {{ $category->category_name }} ({{ $category->useful_life_years }} thn)
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="asset_name" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Nama Aset <span class="text-[#e11d48]">*</span>
                        </label>
                        <input id="asset_name"
                               name="asset_name"
                               type="text"
                               x-model="assetName"
                               placeholder="Truk Box Mitsubishi Fuso Canter FE 74"
                               required
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                        @error('asset_name')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="acquisition_date" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Tanggal Perolehan <span class="text-[#e11d48]">*</span>
                        </label>
                        <input id="acquisition_date"
                               name="acquisition_date"
                               type="date"
                               x-model="acquisitionDate"
                               required
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm font-mono tabular-nums text-[#171717] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                        @error('acquisition_date')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="acquisition_cost" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Harga Perolehan (IDR) <span class="text-[#e11d48]">*</span>
                        </label>
                        <input id="acquisition_cost"
                               name="acquisition_cost"
                               type="number"
                               step="0.01"
                               min="1"
                               x-model="cost"
                               placeholder="350000000"
                               required
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm font-mono tabular-nums text-right text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                        @error('acquisition_cost')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Section 2: Detail Faktur & Pembayaran --}}
            <div>
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717] pb-3 border-b border-[#e5e5e5]">
                    2. Detail Faktur &amp; Pembayaran
                </h2>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="vendor_name" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Nama Vendor / Pemasok <span class="text-[#e11d48]">*</span>
                        </label>
                        <input id="vendor_name"
                               name="vendor_name"
                               type="text"
                               value="{{ old('vendor_name') }}"
                               placeholder="PT Krama Yudha Tiga Berlian"
                               required
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                        @error('vendor_name')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="invoice_number" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Nomor Faktur / Invoice
                        </label>
                        <input id="invoice_number"
                               type="text"
                               value="Otomatis oleh sistem (INV-YYYYMM-000X)"
                               readonly
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#f5f5f5] px-3 py-2 text-xs font-mono text-[#737373] cursor-not-allowed focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#525252] mb-2">
                            Metode Pembayaran <span class="text-[#e11d48]">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <label class="flex items-center gap-2.5 rounded-md border px-3 py-2.5 cursor-pointer transition-colors"
                                   :class="paymentMethod === 'tunai' ? 'border-[#432dd7] bg-[#d7defd]/30' : 'border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5]'">
                                <input type="radio" name="payment_method" value="tunai" x-model="paymentMethod" class="text-[#432dd7] focus:ring-[#a6a5fe]">
                                <div>
                                    <div class="text-xs font-semibold text-[#171717]">Tunai / Bank</div>
                                    <div class="text-[11px] font-mono text-[#737373]">1-1100</div>
                                </div>
                            </label>

                            <label class="flex items-center gap-2.5 rounded-md border px-3 py-2.5 cursor-pointer transition-colors"
                                   :class="paymentMethod === 'kredit' ? 'border-[#432dd7] bg-[#d7defd]/30' : 'border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5]'">
                                <input type="radio" name="payment_method" value="kredit" x-model="paymentMethod" class="text-[#432dd7] focus:ring-[#a6a5fe]">
                                <div>
                                    <div class="text-xs font-semibold text-[#171717]">Kredit / Utang</div>
                                    <div class="text-[11px] font-mono text-[#737373]">2-1100</div>
                                </div>
                            </label>

                            <label class="flex items-center gap-2.5 rounded-md border px-3 py-2.5 cursor-pointer transition-colors"
                                   :class="paymentMethod === 'hibah' ? 'border-[#432dd7] bg-[#d7defd]/30' : 'border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5]'">
                                <input type="radio" name="payment_method" value="hibah" x-model="paymentMethod" class="text-[#432dd7] focus:ring-[#a6a5fe]">
                                <div>
                                    <div class="text-xs font-semibold text-[#171717]">Hibah Aset</div>
                                    <div class="text-[11px] font-mono text-[#737373]">4-9100</div>
                                </div>
                            </label>
                        </div>
                        @error('payment_method')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Form Actions --}}
            <div class="pt-4 border-t border-[#e5e5e5] flex items-center justify-end gap-3">
                <a href="{{ route('acquisitions.index') }}"
                   class="rounded-md border border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5] px-4 py-2 text-sm font-medium text-[#171717] transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-4 py-2 text-sm font-medium text-[#0a0a0a] transition-colors cursor-pointer">
                    Simpan &amp; Posting Jurnal
                </button>
            </div>
        </form>

        {{-- KOLOM KANAN (40% -> 5 kolom, Sticky): Live Journal Preview --}}
        <div class="col-span-12 lg:col-span-5 lg:sticky lg:top-[80px] rounded-xl border border-[#e5e5e5] bg-[#fafafa] p-5">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#e5e5e5]">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Simulasi Otomatis</p>
                    <h3 class="mt-0.5 text-base font-semibold text-[#171717]">Live Journal Preview</h3>
                </div>

                <span x-show="numericCost > 0"
                      x-cloak
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                    BALANCED
                </span>

                <span x-show="numericCost <= 0"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-[#ffffff] text-[#737373] border border-[#e5e5e5]">
                    MENUNGGU NOMINAL
                </span>
            </div>

            {{-- Metadata Preview --}}
            <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                <div class="rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2">
                    <span class="text-[#737373] block">No. Ref (Auto)</span>
                    <span class="font-mono font-medium text-[#171717]" x-text="previewRef"></span>
                </div>
                <div class="rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2">
                    <span class="text-[#737373] block">Tanggal Posting</span>
                    <span class="font-mono font-medium tabular-nums text-[#171717]" x-text="acquisitionDate || '-'"></span>
                </div>
            </div>

            {{-- Double-Entry Table --}}
            <div class="mt-4 rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f5f5f5] border-b border-[#e5e5e5] h-[36px]">
                            <th class="px-3 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Akun</th>
                            <th class="px-3 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Debit</th>
                            <th class="px-3 text-[11px] font-semibold uppercase tracking-wider text-[#737373] text-right">Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5] text-xs">
                        {{-- Baris Debit --}}
                        <tr class="h-[48px]">
                            <td class="px-3 py-2">
                                <div class="font-mono text-[11px] font-semibold text-[#432dd7]" x-text="debitAccount.code"></div>
                                <div class="font-medium text-[#171717]" x-text="debitAccount.name"></div>
                            </td>
                            <td class="px-3 py-2 font-mono tabular-nums text-right font-medium text-[#171717]" x-text="formattedCost"></td>
                            <td class="px-3 py-2 font-mono tabular-nums text-right text-[#737373]">Rp 0,00</td>
                        </tr>
                        {{-- Baris Kredit --}}
                        <tr class="h-[48px]">
                            <td class="px-3 py-2 pl-6">
                                <div class="font-mono text-[11px] font-semibold text-[#525252]" x-text="creditAccount.code"></div>
                                <div class="font-medium text-[#525252]" x-text="creditAccount.name"></div>
                            </td>
                            <td class="px-3 py-2 font-mono tabular-nums text-right text-[#737373]">Rp 0,00</td>
                            <td class="px-3 py-2 font-mono tabular-nums text-right font-medium text-[#171717]" x-text="formattedCost"></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#f5f5f5] border-t border-[#e5e5e5] h-[40px] text-xs font-semibold">
                            <td class="px-3 text-[#171717]">Total</td>
                            <td class="px-3 font-mono tabular-nums text-right text-[#171717]" x-text="formattedCost"></td>
                            <td class="px-3 font-mono tabular-nums text-right text-[#171717]" x-text="formattedCost"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p class="mt-3 text-[11px] leading-relaxed text-[#737373]">
                Pratinjau ini memastikan aturan <strong>Zero Unbalanced Journal</strong> (<span class="font-mono">&Sigma; Debit = &Sigma; Kredit</span>) terpenuhi sebelum transaksi disimpan ke database secara atomik.
            </p>
        </div>
    </div>

    <script>
        function acquisitionPreview(config) {
            return {
                categoryMap: config.categoryMap,
                paymentMap: config.paymentMap,
                categoryId: config.initialCategoryId,
                cost: config.initialCost,
                paymentMethod: config.initialPaymentMethod,
                assetName: config.initialAssetName,
                acquisitionDate: config.initialDate,

                get numericCost() {
                    const val = parseFloat(this.cost);
                    return Number.isFinite(val) && val > 0 ? val : 0;
                },

                get formattedCost() {
                    return 'Rp ' + new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    }).format(this.numericCost);
                },

                get debitAccount() {
                    return this.categoryMap[this.categoryId] ?? { code: '1-2100', name: 'Aset Tetap' };
                },

                get creditAccount() {
                    return this.paymentMap[this.paymentMethod] ?? { code: '1-1100', name: 'Kas & Bank' };
                },

                get previewRef() {
                    if (!this.acquisitionDate) return 'JRN-ACQ-YYYYMM-XXXX';
                    const ym = this.acquisitionDate.slice(0, 7).replace('-', '');
                    return `JRN-ACQ-${ym}-XXXX`;
                }
            };
        }
    </script>
@endsection
