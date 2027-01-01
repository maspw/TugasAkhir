@extends('layouts.app')

@section('title', 'Kategori Aset')
@section('breadcrumb', 'Master Data / Kategori Aset')

@section('content')
@php
    $canManage = in_array(auth()->user()?->role, ['admin', 'staff_aset'], true);
@endphp

<div class="space-y-6" x-data="categoryManager()">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Kategori Aset
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Pengaturan umur ekonomis, metode penyusutan otomatis, dan akun COA aset tetap per kategori.
            </p>
        </div>

        @if ($canManage)
            <button type="button"
                    @click="openCreate()"
                    class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-brand text-white text-[13px] font-medium hover:bg-brand-hover transition-colors cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Tambah Kategori
            </button>
        @endif
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] text-alert-crimson">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Table --}}
    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
        <table class="w-full text-[13px]">
            <thead class="bg-fog border-b border-mist">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Kode</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Nama Kategori</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Umur (Thn)</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Metode Penyusutan</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Akun Aset (COA)</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Proteksi</th>
                    @if ($canManage)
                        <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                @forelse ($categories as $cat)
                    @php
                        $isInUse = (bool) ($cat->is_in_use ?? false);
                    @endphp
                    <tr class="h-[44px] hover:bg-paper transition-colors">
                        <td class="px-5">
                            <span class="font-mono text-[12px] font-semibold text-brand bg-brand-soft/60 border border-brand-border/60 px-2 py-0.5 rounded">
                                {{ $cat->category_code }}
                            </span>
                        </td>
                        <td class="px-4 font-medium text-onyx">
                            {{ $cat->category_name }}
                        </td>
                        <td class="px-4 text-center font-mono tabular-nums text-onyx">
                            {{ $cat->useful_life_years }}
                        </td>
                        <td class="px-4">
                            @if (! $cat->is_depreciable)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-fog text-slate border border-mist">
                                    Non-Depreciable
                                </span>
                            @elseif ($cat->depreciation_method === 'declining_balance')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                    Saldo Menurun Ganda
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Garis Lurus
                                </span>
                            @endif
                        </td>
                        <td class="px-4 font-mono text-[12px] text-iron">
                            {{ $cat->asset_account_code ?? '—' }}
                        </td>
                        <td class="px-4 text-center whitespace-nowrap">
                            @if ($isInUse)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200"
                                      title="Sudah memiliki aset atau transaksi perolehan: parameter akuntansi terkunci">
                                    <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    Parameter Terkunci
                                </span>
                            @else
                                <span class="text-[11px] text-slate">Dapat Diedit</span>
                            @endif
                        </td>
                        @if ($canManage)
                            <td class="px-5 text-center">
                                <button type="button"
                                        @click='openEdit(@json($cat), {{ $isInUse ? 'true' : 'false' }})'
                                        class="inline-flex items-center gap-1 text-[12px] font-medium text-brand hover:underline underline-offset-2 cursor-pointer">
                                    Edit
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManage ? 7 : 6 }}" class="px-5 py-10 text-center text-[13px] text-slate">
                            Belum ada kategori aset terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal Create / Edit --}}
    @if ($canManage)
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
         @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-lg rounded-xl border border-mist bg-surface p-6"
             @click.outside="modalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-onyx" x-text="isEdit ? 'Edit Kategori Aset' : 'Tambah Kategori Aset'"></h2>
                <button type="button" @click="modalOpen = false" class="text-slate hover:text-onyx cursor-pointer">✕</button>
            </div>

            <div x-show="isEdit && isInUse"
                 class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                Kategori ini sudah memiliki aset atau item perolehan. Parameter akuntansi (<strong>Kode</strong>, <strong>Umur Ekonomis</strong>, <strong>Status/Metode Penyusutan</strong>, dan <strong>Akun COA</strong>) dikunci, namun Anda tetap dapat mengubah <strong>Nama Kategori</strong>.
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[12px] font-medium text-iron">Kode Kategori</label>
                            <span x-show="isEdit && isInUse" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                        </div>
                        <input type="text" name="category_code" x-model="form.category_code" required maxlength="20"
                               :readonly="isEdit && isInUse"
                               placeholder="MSN"
                               :class="(isEdit && isInUse) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                               class="w-full h-9 rounded-md border border-mist px-3 text-[13px] font-mono uppercase focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-medium text-iron mb-1">Nama Kategori</label>
                        <input type="text" name="category_name" x-model="form.category_name" required maxlength="100"
                               placeholder="Peralatan dan Mesin"
                               class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[12px] font-medium text-iron">Umur Ekonomis (Tahun)</label>
                            <span x-show="isEdit && isInUse" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                        </div>
                        <input type="number" name="useful_life_years" x-model="form.useful_life_years" required min="0" max="100"
                               :readonly="isEdit && isInUse"
                               :class="(isEdit && isInUse) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                               class="w-full h-9 rounded-md border border-mist px-3 text-[13px] font-mono focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[12px] font-medium text-iron">Status Penyusutan</label>
                            <span x-show="isEdit && isInUse" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                        </div>
                        <template x-if="isEdit && isInUse">
                            <input type="hidden" name="is_depreciable" :value="form.is_depreciable">
                        </template>
                        <select name="is_depreciable" x-model="form.is_depreciable"
                                :disabled="isEdit && isInUse"
                                @change="if (form.is_depreciable == '0') { form.depreciation_method = ''; } else if (!form.depreciation_method) { form.depreciation_method = 'straight_line'; }"
                                :class="(isEdit && isInUse) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                                class="w-full h-9 rounded-md border border-mist px-3 text-[13px] focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                            <option value="1">Disusutkan (Depreciable)</option>
                            <option value="0">Tidak Disusutkan (Tanah)</option>
                        </select>
                    </div>
                </div>

                <div x-show="form.is_depreciable == '1'">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[12px] font-medium text-iron">Metode Penyusutan</label>
                        <span x-show="isEdit && isInUse" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                    </div>
                    <template x-if="isEdit && isInUse && form.is_depreciable == '1'">
                        <input type="hidden" name="depreciation_method" :value="form.depreciation_method">
                    </template>
                    <select name="depreciation_method" x-model="form.depreciation_method"
                            :disabled="isEdit && isInUse || form.is_depreciable != '1'"
                            :required="form.is_depreciable == '1' && !(isEdit && isInUse)"
                            :class="(isEdit && isInUse) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                            class="w-full h-9 rounded-md border border-mist px-3 text-[13px] focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                        <option value="straight_line">Garis Lurus (Straight-Line)</option>
                        <option value="declining_balance">Saldo Menurun Ganda (Double Declining)</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[12px] font-medium text-iron">Akun Aset Tetap (COA)</label>
                        <span x-show="isEdit && isInUse" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                    </div>
                    <template x-if="isEdit && isInUse">
                        <input type="hidden" name="asset_account_code" :value="form.asset_account_code">
                    </template>
                    <select name="asset_account_code" x-model="form.asset_account_code" required
                            :disabled="isEdit && isInUse"
                            :class="(isEdit && isInUse) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                            class="w-full h-9 rounded-md border border-mist px-3 text-[13px] focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                        <option value="">-- Pilih Akun COA --</option>
                        @foreach ($assetAccounts as $acc)
                            <option value="{{ $acc->account_code }}">
                                {{ $acc->account_code }} — {{ $acc->account_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-mist">
                    <button type="button" @click="modalOpen = false"
                            class="h-9 px-4 rounded-md border border-mist bg-surface text-[13px] text-iron hover:bg-fog cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="h-9 px-4 rounded-md bg-brand text-white text-[13px] font-medium hover:bg-brand-hover cursor-pointer">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>

<script>
function categoryManager() {
    return {
        modalOpen: false,
        isEdit: false,
        isInUse: false,
        formAction: '{{ route('master.categories.store') }}',
        form: {
            category_code: '',
            category_name: '',
            useful_life_years: 5,
            is_depreciable: '1',
            depreciation_method: 'straight_line',
            asset_account_code: '',
        },
        openCreate() {
            this.isEdit = false;
            this.isInUse = false;
            this.formAction = '{{ route('master.categories.store') }}';
            this.form = {
                category_code: '',
                category_name: '',
                useful_life_years: 5,
                is_depreciable: '1',
                depreciation_method: 'straight_line',
                asset_account_code: '',
            };
            this.modalOpen = true;
        },
        openEdit(cat, inUse) {
            this.isEdit = true;
            this.isInUse = Boolean(inUse);
            this.formAction = '{{ url('/master/categories') }}/' + cat.category_id;
            this.form = {
                category_code: cat.category_code,
                category_name: cat.category_name,
                useful_life_years: cat.useful_life_years,
                is_depreciable: cat.is_depreciable ? '1' : '0',
                depreciation_method: cat.is_depreciable ? (cat.depreciation_method || 'straight_line') : '',
                asset_account_code: cat.asset_account_code || '',
            };
            this.modalOpen = true;
        }
    };
}
</script>
@endsection
