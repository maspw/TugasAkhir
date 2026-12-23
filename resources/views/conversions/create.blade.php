@extends('layouts.app')

@section('title', 'Konversi Item — ' . $acquisitionItem->item_name)
@section('breadcrumb', 'Konversi & Penetapan / ' . $acquisitionItem->item_name)

@section('content')
    @php
        $remaining = $acquisitionItem->remainingQty();
        $category = $acquisitionItem->category;
        $isDepreciable = (bool) $category?->is_depreciable;
        $defaultMethod = old('depreciation_method', $category?->depreciation_method ?? 'straight_line');
        $defaultCondition = old('condition', 'new');
        $acqDateStr = $acquisitionItem->acquisition?->acquisition_date?->toDateString() ?? now()->toDateString();
        $defaultConversionDate = old('conversion_date', max(now()->toDateString(), $acqDateStr));
    @endphp

    <div class="max-w-3xl space-y-6">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                    PENETAPAN UNIT
                </p>
                <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                    Konversi {{ $acquisitionItem->item_name }}
                </h1>
                <p class="mt-1 text-[13px] text-slate">
                    Kode Akuisisi <span class="font-mono font-medium text-onyx">{{ $acquisitionItem->acquisition?->acquisition_code ?? '—' }}</span>
                    @if($acquisitionItem->acquisition?->invoice_no)
                        (Faktur: <span class="font-mono">{{ $acquisitionItem->acquisition->invoice_no }}</span>)
                    @endif
                    &middot; {{ $acquisitionItem->acquisition?->acquisition_date?->format('d/m/Y') }}
                </p>
            </div>

            <a href="{{ route('acquisitions.show', $acquisitionItem->acquisition_id) }}"
               class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-iron hover:bg-fog">
                &larr; Kembali
            </a>
        </div>

        <div class="rounded-xl border border-mist bg-surface p-5">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-slate">Tipe</p>
                    <p class="mt-1 font-medium text-onyx">{{ $acquisitionItem->isFixedAsset() ? 'Aset Tetap' : 'Consumable' }}</p>
                </div>
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-slate">Sisa Unit</p>
                    <p class="mt-1 font-mono font-semibold text-brand">{{ $remaining }} / {{ $acquisitionItem->quantity }}</p>
                </div>
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-slate">Harga Satuan</p>
                    <p class="mt-1 font-mono text-onyx">Rp {{ number_format((float) $acquisitionItem->unit_cost, 2, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-slate">Kategori</p>
                    <p class="mt-1 text-onyx">{{ $category?->category_name ?? '—' }}</p>
                </div>
            </div>
        </div>

        <form method="POST"
              action="{{ route('conversions.store', $acquisitionItem) }}"
              x-data="{ condition: @js($defaultCondition) }"
              class="rounded-xl border border-mist bg-surface p-6 space-y-5">
            @csrf

            @if($errors->any())
                <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-alert-crimson">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="quantity" class="block text-xs font-medium text-iron mb-1.5">
                        Jumlah Unit Dikonversi <span class="text-alert-crimson">*</span>
                    </label>
                    <input id="quantity" name="quantity" type="number" min="1" max="{{ $remaining }}" step="1" required
                           value="{{ old('quantity', $remaining) }}"
                           class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-onyx focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                    <p class="mt-1 text-[11px] text-slate">Maksimal {{ $remaining }} unit sesuai sisa dokumen perolehan.</p>
                    @error('quantity')
                        <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                    @enderror
                </div>

                @if($acquisitionItem->isFixedAsset())
                    <div>
                        <label for="conversion_date" class="block text-xs font-medium text-iron mb-1.5">
                            Tanggal Konversi Aset <span class="text-alert-crimson">*</span>
                        </label>
                        <input id="conversion_date" name="conversion_date" type="date"
                               min="{{ $acqDateStr }}"
                               value="{{ $defaultConversionDate }}" required
                               class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-onyx focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-border/40">
                        <p class="mt-1 text-[11px] text-slate">Menentukan tanggal jurnal <span class="font-mono">CNV</span> &amp; awal penyusutan.</p>
                        @error('conversion_date')
                            <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            <div>
                <label for="condition" class="block text-xs font-medium text-iron mb-1.5">
                    Kondisi Unit <span class="text-alert-crimson">*</span>
                </label>
                <select id="condition" name="condition" x-model="condition" required
                        class="w-full sm:w-56 rounded-md border border-mist bg-surface px-3 py-2 text-sm text-onyx focus:border-brand focus:outline-none">
                    <option value="new">Baru</option>
                    <option value="used">Bekas</option>
                </select>
                @error('condition')
                    <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                @enderror
            </div>

            @if($isDepreciable)
                <div class="rounded-lg border border-mist bg-paper p-4 space-y-4">
                    <div>
                        <p class="text-xs font-semibold text-onyx">Metode &amp; Umur Ekonomis Batch</p>
                        <p class="mt-0.5 text-[11px] text-slate">
                            Berlaku untuk seluruh unit pada konversi ini dan dikunci dari edit master aset.
                            Umur default kategori: <span class="font-mono">{{ $defaultMonths }} bulan</span>.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="depreciation_method" class="block text-xs font-medium text-iron mb-1.5">
                                Metode Penyusutan <span class="text-alert-crimson">*</span>
                            </label>
                            <select id="depreciation_method" name="depreciation_method" required
                                    class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm text-onyx focus:border-brand focus:outline-none">
                                <option value="straight_line" @selected($defaultMethod === 'straight_line')>Garis Lurus</option>
                                <option value="declining_balance" @selected($defaultMethod === 'declining_balance')>Saldo Menurun Ganda</option>
                            </select>
                            @error('depreciation_method')
                                <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="condition === 'used'" x-cloak>
                            <label for="useful_life_months" class="block text-xs font-medium text-iron mb-1.5">
                                Override Umur (bulan)
                            </label>
                            <input id="useful_life_months" name="useful_life_months" type="number" min="1" max="600" step="1"
                                   value="{{ old('useful_life_months') }}"
                                   placeholder="Kosongkan = {{ $defaultMonths }} bulan"
                                   class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm font-mono tabular-nums text-onyx placeholder:text-slate focus:border-brand focus:outline-none">
                            <p class="mt-1 text-[11px] text-slate">Khusus kondisi bekas.</p>
                            @error('useful_life_months')
                                <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div x-show="condition === 'used'" x-cloak>
                        <label for="useful_life_reason" class="block text-xs font-medium text-iron mb-1.5">
                            Alasan Override Umur
                        </label>
                        <textarea id="useful_life_reason" name="useful_life_reason" rows="2"
                                  placeholder="Wajib diisi bila umur ekonomis diubah (mis. kondisi mesin bekas pakai)"
                                  class="w-full rounded-md border border-mist bg-surface px-3 py-2 text-sm text-onyx placeholder:text-slate focus:border-brand focus:outline-none">{{ old('useful_life_reason') }}</textarea>
                        @error('useful_life_reason')
                            <p class="mt-1 text-xs text-alert-crimson">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @else
                <div class="rounded-lg border border-mist bg-fog px-4 py-3 text-xs text-iron">
                    Kategori ini non-depreciable (mis. tanah). Unit tetap dibentuk sebagai aset tanpa metode/umur penyusutan.
                </div>
            @endif

            <div class="rounded-lg border border-brand-border bg-brand-soft/40 px-4 py-3 text-xs text-brand">
                @if($acquisitionItem->isFixedAsset())
                    Konversi aset tetap memposting jurnal reklasifikasi Tahap 2 (<span class="font-mono">CNV-YYYYMM-XXXX</span>): Debit <span class="font-mono">{{ $category?->asset_account_code ?? '1-2100' }}</span> dan Kredit <span class="font-mono">1-2105</span> (Aset Tetap Belum Dikonversi) sebesar nilai unit yang dikonversi.
                @else
                    Konversi consumable mencatat unit ke persediaan tanpa jurnal tambahan.
                @endif
            </div>

            <div class="pt-4 border-t border-mist flex items-center justify-end gap-3">
                <a href="{{ route('acquisitions.show', $acquisitionItem->acquisition_id) }}"
                   class="rounded-md border border-mist bg-surface hover:bg-fog px-4 py-2 text-sm font-medium text-onyx transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-md bg-brand hover:bg-brand-hover px-4 py-2 text-sm font-medium text-white transition-colors cursor-pointer">
                    Konversi Unit
                </button>
            </div>
        </form>
    </div>
@endsection
