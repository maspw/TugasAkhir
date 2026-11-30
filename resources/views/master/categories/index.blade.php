@extends('layouts.app')

@section('title', 'Kategori Aset')
@section('breadcrumb', 'Master Data / Kategori Aset')

@section('content')
<div class="space-y-6" x-data="categoryManager()">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                MASTER DATA ASET TETAP
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Kategori Aset
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Pengaturan umur ekonomis, metode penyusutan otomatis, dan akun aset tetap per kategori.
            </p>
        </div>

        <button type="button"
                @click="openCreate()"
                class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] transition-colors cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Tambah Kategori
        </button>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] text-[#e11d48]">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Table --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nama Kategori</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Umur (Thn)</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Metode Penyusutan</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Akun Aset (COA)</th>
                    <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse ($categories as $cat)
                    <tr class="h-[44px] hover:bg-[#fafafa] transition-colors">
                        <td class="px-5">
                            <span class="font-mono text-[12px] font-semibold text-[#432dd7] bg-[#d7defd]/60 border border-[#a6a5fe]/60 px-2 py-0.5 rounded">
                                {{ $cat->category_code }}
                            </span>
                        </td>
                        <td class="px-4 font-medium text-[#171717]">
                            {{ $cat->category_name }}
                        </td>
                        <td class="px-4 text-center font-mono tabular-nums text-[#171717]">
                            {{ $cat->useful_life_years }}
                        </td>
                        <td class="px-4">
                            @if (! $cat->is_depreciable)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-[#f5f5f5] text-[#737373] border border-[#e5e5e5]">
                                    Non-Depreciable
                                </span>
                            @elseif ($cat->depreciation_method === 'declining_balance')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-[#fffbeb] text-[#b45309] border border-amber-200">
                                    Saldo Menurun Ganda
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-[#f0fdf4] text-[#15803d] border border-emerald-200">
                                    Garis Lurus
                                </span>
                            @endif
                        </td>
                        <td class="px-4 font-mono text-[12px] text-[#525252]">
                            {{ $cat->asset_account_code ?? '—' }}
                        </td>
                        <td class="px-5 text-center">
                            <button type="button"
                                    @click='openEdit(@json($cat))'
                                    class="inline-flex items-center gap-1 text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2 cursor-pointer">
                                Edit
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                            Belum ada kategori aset terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal Create / Edit --}}
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
         @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-lg rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6"
             @click.outside="modalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-[#171717]" x-text="isEdit ? 'Edit Kategori Aset' : 'Tambah Kategori Aset'"></h2>
                <button type="button" @click="modalOpen = false" class="text-[#737373] hover:text-[#171717] cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Kode Kategori</label>
                        <input type="text" name="category_code" x-model="form.category_code" required maxlength="20"
                               placeholder="MSN"
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono uppercase focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Nama Kategori</label>
                        <input type="text" name="category_name" x-model="form.category_name" required maxlength="100"
                               placeholder="Peralatan dan Mesin"
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Umur Ekonomis (Tahun)</label>
                        <input type="number" name="useful_life_years" x-model="form.useful_life_years" required min="0" max="100"
                               class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Status Penyusutan</label>
                        <select name="is_depreciable" x-model="form.is_depreciable"
                                class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                            <option value="1">Disusutkan (Depreciable)</option>
                            <option value="0">Tidak Disusutkan (Tanah)</option>
                        </select>
                    </div>
                </div>

                <div x-show="form.is_depreciable == '1'">
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Metode Penyusutan</label>
                    <select name="depreciation_method" x-model="form.depreciation_method"
                            :required="form.is_depreciable == '1'"
                            class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                        <option value="straight_line">Garis Lurus (Straight-Line)</option>
                        <option value="declining_balance">Saldo Menurun Ganda (Double Declining)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Akun Aset Tetap (COA)</label>
                    <select name="asset_account_code" x-model="form.asset_account_code" required
                            class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                        <option value="">-- Pilih Akun COA --</option>
                        @foreach ($assetAccounts as $acc)
                            <option value="{{ $acc->account_code }}">
                                {{ $acc->account_code }} — {{ $acc->account_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#e5e5e5]">
                    <button type="button" @click="modalOpen = false"
                            class="h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] text-[#525252] hover:bg-[#f5f5f5] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="h-9 px-4 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] cursor-pointer">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
function categoryManager() {
    return {
        modalOpen: false,
        isEdit: false,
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
        openEdit(cat) {
            this.isEdit = true;
            this.formAction = '{{ url('/master/categories') }}/' + cat.category_id;
            this.form = {
                category_code: cat.category_code,
                category_name: cat.category_name,
                useful_life_years: cat.useful_life_years,
                is_depreciable: cat.is_depreciable ? '1' : '0',
                depreciation_method: cat.depreciation_method || 'straight_line',
                asset_account_code: cat.asset_account_code || '',
            };
            this.modalOpen = true;
        }
    };
}
</script>
@endsection
