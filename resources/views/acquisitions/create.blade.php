@extends('layouts.app')

@section('title', 'Catat Perolehan Aset')
@section('breadcrumb', 'Perolehan Aset / Input Baru')

@section('content')
    @php
        $defaultCategoryId = $categories->first()?->category_id;
        $oldItems = old('items', [[
            'item_type'     => 'fixed_asset',
            'item_name'     => '',
            'category_id'   => $defaultCategoryId,
            'quantity'      => 1,
            'unit_cost'     => '',
            'converted_qty' => 1,
        ]]);
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Auto-Jurnal Double-Entry</p>
            <h1 class="mt-1 text-[24px] leading-[1.33] font-semibold tracking-[-0.02em] text-[#171717]">
                Input Dokumen Perolehan
            </h1>
        </div>

        <a href="{{ route('acquisitions.index') }}"
           class="inline-flex items-center gap-1.5 rounded-md border border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5] px-3.5 py-2 text-sm font-medium text-[#171717] transition-colors shrink-0">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <div x-data="acquisitionForm({
            categoryMap: {{ Js::from($categoryMap) }},
            paymentMap: {{ Js::from($paymentMap) }},
            consumable: {{ Js::from($consumableAccount) }},
            initialItems: {{ Js::from($oldItems) }},
            initialSource: '{{ old('source_type', 'cash') }}',
            initialDate: '{{ old('acquisition_date', now()->toDateString()) }}'
         })"
         class="grid grid-cols-12 gap-6 items-start">

        {{-- Form --}}
        <form method="POST"
              action="{{ route('acquisitions.store') }}"
              class="col-span-12 lg:col-span-7 rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6 space-y-6">
            @csrf

            @if($errors->any())
                <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-[#e11d48]">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Section 1: Dokumen --}}
            <div>
                <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717] pb-3 border-b border-[#e5e5e5]">
                    1. Identitas Dokumen
                </h2>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#525252] mb-2">
                            Sumber Perolehan <span class="text-[#e11d48]">*</span>
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            @foreach([
                                'cash'   => ['Tunai / Bank', $paymentMap['cash']['code'] ?? '1-1100'],
                                'credit' => ['Kredit / Utang', $paymentMap['credit']['code'] ?? '2-1100'],
                                'grant'  => ['Hibah', $paymentMap['grant']['code'] ?? '4-1200'],
                                'gift'   => ['Sumbangan', $paymentMap['gift']['code'] ?? '4-1300'],
                            ] as $value => [$label, $code])
                                <label class="flex items-center gap-2 rounded-md border px-3 py-2 cursor-pointer transition-colors"
                                       :class="sourceType === '{{ $value }}' ? 'border-[#432dd7] bg-[#d7defd]/30' : 'border-[#e5e5e5] bg-[#ffffff] hover:bg-[#f5f5f5]'">
                                    <input type="radio" name="source_type" value="{{ $value }}" x-model="sourceType" class="text-[#432dd7] focus:ring-[#a6a5fe]">
                                    <div>
                                        <div class="text-xs font-semibold text-[#171717]">{{ $label }}</div>
                                        <div class="text-[10px] font-mono text-[#737373]">{{ $code }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('source_type')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="invoice_no" class="block text-xs font-medium text-[#525252] mb-1.5">
                            No. Faktur / Invoice
                        </label>
                        <input id="invoice_no" name="invoice_no" type="text" value="{{ old('invoice_no') }}"
                               placeholder="Otomatis bila dikosongkan (INV-YYYYMM-000X)"
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                        @error('invoice_no')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="acquisition_date" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Tanggal Perolehan <span class="text-[#e11d48]">*</span>
                        </label>
                        <input id="acquisition_date" name="acquisition_date" type="date" x-model="acquisitionDate" required
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm font-mono tabular-nums text-[#171717] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                        @error('acquisition_date')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="vendor_name" class="block text-xs font-medium text-[#525252] mb-1.5">
                            Nama Vendor / Pemberi <span class="text-[#e11d48]">*</span>
                        </label>
                        <input id="vendor_name" name="vendor_name" type="text" value="{{ old('vendor_name') }}" required
                               placeholder="PT Krama Yudha Tiga Berlian"
                               class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                        @error('vendor_name')
                            <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Penilaian khusus hibah/sumbangan --}}
                    <div x-show="needsValuation" x-cloak class="sm:col-span-2 rounded-md border border-amber-200 bg-amber-50 p-3.5 space-y-3">
                        <p class="text-xs font-medium text-amber-800">
                            Hibah/sumbangan wajib memiliki dasar penilaian. Nilai unit item menjadi dasar jurnal.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="valuation_basis" class="block text-xs font-medium text-amber-900 mb-1.5">Dasar Penilaian</label>
                                <select id="valuation_basis" name="valuation_basis"
                                        class="w-full rounded-md border border-amber-200 bg-[#ffffff] px-3 py-2 text-sm text-[#171717] focus:border-[#432dd7] focus:outline-none">
                                    <option value="">— Pilih —</option>
                                    <option value="appraisal" @selected(old('valuation_basis') === 'appraisal')>Appraisal</option>
                                    <option value="market_price" @selected(old('valuation_basis') === 'market_price')>Harga Pasar</option>
                                </select>
                                @error('valuation_basis')
                                    <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="valuation_reference" class="block text-xs font-medium text-amber-900 mb-1.5">Referensi Penilaian</label>
                                <input id="valuation_reference" name="valuation_reference" type="text" value="{{ old('valuation_reference') }}"
                                       placeholder="No. laporan appraisal / sumber harga"
                                       class="w-full rounded-md border border-amber-200 bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none">
                                @error('valuation_reference')
                                    <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div x-show="sourceType === 'grant'" class="sm:col-span-2">
                                <label for="reference_document_no" class="block text-xs font-medium text-amber-900 mb-1.5">No. Dokumen Hibah</label>
                                <input id="reference_document_no" name="reference_document_no" type="text" value="{{ old('reference_document_no') }}"
                                       placeholder="Nomor BAST / surat hibah"
                                       class="w-full rounded-md border border-amber-200 bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none">
                                @error('reference_document_no')
                                    <p class="mt-1 text-xs text-[#e11d48]">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Items --}}
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-[#e5e5e5]">
                    <h2 class="text-[18px] font-semibold tracking-[-0.01em] text-[#171717]">2. Rincian Item</h2>
                    <button type="button" @click="addItem()"
                            class="rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-3 py-1.5 text-xs font-medium text-[#0a0a0a] transition-colors">
                        + Tambah Item
                    </button>
                </div>

                @error('items')
                    <p class="mt-2 text-xs text-[#e11d48]">{{ $message }}</p>
                @enderror

                <div class="mt-4 space-y-4">
                    <template x-for="(item, index) in items" :key="item.uid">
                        <div class="rounded-lg border border-[#e5e5e5] bg-[#fafafa] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-[#e5e5e5] text-[11px] font-mono font-semibold text-[#525252]" x-text="index + 1"></span>
                                    <select :name="`items[${index}][item_type]`" x-model="item.item_type"
                                            class="rounded-md border border-[#e5e5e5] bg-[#ffffff] px-2 py-1.5 text-xs text-[#171717] focus:border-[#432dd7] focus:outline-none">
                                        <option value="fixed_asset">Aset Tetap</option>
                                        <option value="consumable">Consumable / Habis Pakai</option>
                                    </select>
                                    <span class="text-[10px] font-mono text-[#737373]" x-text="accountFor(item).code"></span>
                                </div>
                                <button type="button" @click="removeItem(index)" :disabled="items.length === 1"
                                        class="text-xs font-medium text-[#e11d48] hover:underline disabled:opacity-40 disabled:cursor-not-allowed">
                                    Hapus
                                </button>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-12 gap-3">
                                <div class="col-span-2 sm:col-span-8">
                                    <label class="block text-[11px] font-medium text-[#737373] mb-1">Nama Item</label>
                                    <input type="text" :name="`items[${index}][item_name]`" x-model="item.item_name" required
                                           placeholder="Mesin / perlengkapan"
                                           class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-2.5 py-1.5 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none">
                                </div>

                                <div class="col-span-2 sm:col-span-4" x-show="item.item_type === 'fixed_asset'">
                                    <label class="block text-[11px] font-medium text-[#737373] mb-1">Kategori Aset</label>
                                    <select :name="`items[${index}][category_id]`" x-model="item.category_id"
                                            class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-2.5 py-1.5 text-sm text-[#171717] focus:border-[#432dd7] focus:outline-none">
                                        <option value="">— Pilih —</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->category_id }}">{{ $category->category_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-span-1 sm:col-span-2" x-show="item.item_type === 'consumable'">
                                    <label class="block text-[11px] font-medium text-[#737373] mb-1">Akun</label>
                                    <input type="text" :value="consumable.code" readonly
                                           class="w-full rounded-md border border-[#e5e5e5] bg-[#f5f5f5] px-2.5 py-1.5 text-xs font-mono text-[#525252]">
                                </div>

                                <div class="col-span-1 sm:col-span-2">
                                    <label class="block text-[11px] font-medium text-[#737373] mb-1">Qty</label>
                                    <input type="number" min="1" step="1" :name="`items[${index}][quantity]`" x-model.number="item.quantity"
                                           class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-2.5 py-1.5 text-sm font-mono tabular-nums text-right text-[#171717] focus:border-[#432dd7] focus:outline-none">
                                </div>

                                <div class="col-span-2 sm:col-span-4">
                                    <label class="block text-[11px] font-medium text-[#737373] mb-1">Harga Satuan (termasuk biaya langsung)</label>
                                    <input type="number" min="0.01" step="0.01" :name="`items[${index}][unit_cost]`" x-model="item.unit_cost" required
                                           placeholder="0"
                                           class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-2.5 py-1.5 text-sm font-mono tabular-nums text-right text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none">
                                </div>

                                <div class="col-span-1 sm:col-span-2">
                                    <label class="block text-[11px] font-medium text-[#737373] mb-1">Konversi</label>
                                    <input type="number" min="1" step="1" :name="`items[${index}][converted_qty]`" x-model.number="item.converted_qty"
                                           class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-2.5 py-1.5 text-sm font-mono tabular-nums text-right text-[#171717] focus:border-[#432dd7] focus:outline-none">
                                </div>

                                <div class="col-span-1 sm:col-span-2 flex items-end justify-end">
                                    <div class="w-full text-right">
                                        <span class="block text-[11px] text-[#737373]">Subtotal</span>
                                        <span class="font-mono text-sm font-semibold tabular-nums text-[#171717]" x-text="formatCurrency(lineTotal(item))"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <p class="mt-2 text-[11px] leading-relaxed text-[#737373]">
                    Ongkos kirim/instalasi tidak diinput terpisah — masukkan ke <strong>harga satuan</strong> agar sub-ledger aset tidak selisih.
                </p>
            </div>

            {{-- Actions --}}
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

        {{-- Live Journal Preview --}}
        <div class="col-span-12 lg:col-span-5 lg:sticky lg:top-[80px] rounded-xl border border-[#e5e5e5] bg-[#fafafa] p-5">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#e5e5e5]">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Simulasi Otomatis</p>
                    <h3 class="mt-0.5 text-base font-semibold text-[#171717]">Live Journal Preview</h3>
                </div>

                <span x-show="grandTotal > 0" x-cloak
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                    BALANCED
                </span>

                <span x-show="grandTotal <= 0"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-[#ffffff] text-[#737373] border border-[#e5e5e5]">
                    MENUNGGU NOMINAL
                </span>
            </div>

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
                        <template x-for="row in debitRows" :key="row.key">
                            <tr class="h-[44px]">
                                <td class="px-3 py-2">
                                    <div class="font-mono text-[11px] font-semibold text-[#432dd7]" x-text="row.code"></div>
                                    <div class="font-medium text-[#171717]" x-text="row.name"></div>
                                </td>
                                <td class="px-3 py-2 font-mono tabular-nums text-right font-medium text-[#171717]" x-text="formatCurrency(row.amount)"></td>
                                <td class="px-3 py-2 font-mono tabular-nums text-right text-[#737373]">Rp 0,00</td>
                            </tr>
                        </template>

                        <tr class="h-[44px]">
                            <td class="px-3 py-2 pl-6">
                                <div class="font-mono text-[11px] font-semibold text-[#525252]" x-text="creditAccount.code"></div>
                                <div class="font-medium text-[#525252]" x-text="creditAccount.name"></div>
                            </td>
                            <td class="px-3 py-2 font-mono tabular-nums text-right text-[#737373]">Rp 0,00</td>
                            <td class="px-3 py-2 font-mono tabular-nums text-right font-medium text-[#171717]" x-text="formatCurrency(grandTotal)"></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#f5f5f5] border-t border-[#e5e5e5] h-[40px] text-xs font-semibold">
                            <td class="px-3 text-[#171717]">Total</td>
                            <td class="px-3 font-mono tabular-nums text-right text-[#171717]" x-text="formatCurrency(grandTotal)"></td>
                            <td class="px-3 font-mono tabular-nums text-right text-[#171717]" x-text="formatCurrency(grandTotal)"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p class="mt-3 text-[11px] leading-relaxed text-[#737373]">
                Debit dikelompokkan per akun: aset tetap mengikuti akun kategori (<span class="font-mono">1-21xx</span>),
                consumable ke <span class="font-mono">1-14xx</span>. Pratinjau memastikan <span class="font-mono">&Sigma; Debit = &Sigma; Kredit</span>.
            </p>
        </div>
    </div>

    <script>
        function acquisitionForm(config) {
            return {
                categoryMap: config.categoryMap,
                paymentMap: config.paymentMap,
                consumable: config.consumable,
                sourceType: config.initialSource || 'cash',
                acquisitionDate: config.initialDate,
                items: [],
                nextUid: 1,

                init() {
                    const seed = Array.isArray(config.initialItems) && config.initialItems.length
                        ? config.initialItems
                        : [{}];
                    this.items = seed.map((item) => this.makeItem(item));
                },

                makeItem(source) {
                    const type = source.item_type === 'consumable' ? 'consumable' : 'fixed_asset';
                    return {
                        uid: this.nextUid++,
                        item_type: type,
                        item_name: source.item_name || '',
                        category_id: source.category_id || this.defaultCategoryId(),
                        quantity: source.quantity || 1,
                        unit_cost: source.unit_cost || '',
                        converted_qty: source.converted_qty || source.quantity || 1,
                    };
                },

                defaultCategoryId() {
                    return Object.keys(this.categoryMap)[0] || '';
                },

                addItem() {
                    this.items.push(this.makeItem({}));
                },

                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },

                accountFor(item) {
                    if (item.item_type === 'consumable') {
                        return this.consumable;
                    }
                    return this.categoryMap[item.category_id] || { code: '1-2100', name: 'Aset Tetap' };
                },

                lineTotal(item) {
                    const qty = parseInt(item.quantity, 10) || 0;
                    const cost = parseFloat(item.unit_cost) || 0;
                    return qty * cost;
                },

                get grandTotal() {
                    return this.items.reduce((sum, item) => sum + this.lineTotal(item), 0);
                },

                get debitRows() {
                    const groups = {};
                    this.items.forEach((item) => {
                        const account = this.accountFor(item);
                        const key = account.code;
                        if (!groups[key]) {
                            groups[key] = { key, code: account.code, name: account.name, amount: 0 };
                        }
                        groups[key].amount += this.lineTotal(item);
                    });
                    return Object.values(groups);
                },

                get creditAccount() {
                    return this.paymentMap[this.sourceType] || { code: '-', name: '-' };
                },

                get needsValuation() {
                    return this.sourceType === 'grant' || this.sourceType === 'gift';
                },

                get previewRef() {
                    if (!this.acquisitionDate) return 'ACQ-YYYYMM-XXXX';
                    const ym = this.acquisitionDate.slice(0, 7).replace('-', '');
                    return `ACQ-${ym}-XXXX`;
                },

                formatCurrency(value) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    }).format(Number(value) || 0);
                },
            };
        }
    </script>
@endsection
