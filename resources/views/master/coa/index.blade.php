@extends('layouts.app')

@section('title', 'Bagan Akun (COA)')
@section('breadcrumb', 'Master Data / Bagan Akun (COA)')

@section('content')
@php
    $canManage = in_array(auth()->user()?->role, ['admin', 'staff_aset'], true);
@endphp

<div class="space-y-6" x-data="coaManager()">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                Bagan Akun (Chart of Accounts)
            </h1>
            <p class="mt-1 text-[13px] text-slate">
                Daftar akun buku besar untuk otomatisasi jurnal perolehan, konversi, penyusutan, penurunan nilai, dan pelepasan aset tetap.
            </p>
        </div>

        @if ($canManage)
            <button type="button"
                    @click="openCreate()"
                    class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-brand text-white text-[13px] font-medium hover:bg-brand-hover transition-colors cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Tambah Akun COA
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
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Kode Akun</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Nama Akun</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Tipe Akun</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Saldo Normal</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Proteksi</th>
                    @if ($canManage)
                        <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-mist">
                @forelse ($accounts as $acc)
                    @php
                        $hasEntries = (bool) ($acc->has_journal_entries ?? false);
                        $isLocked = (bool) $acc->is_system_locked || $hasEntries;
                    @endphp
                    <tr class="h-[44px] hover:bg-paper transition-colors">
                        <td class="px-5 font-mono text-[12px] font-semibold text-brand whitespace-nowrap">
                            {{ $acc->account_code }}
                        </td>
                        <td class="px-4 font-medium text-onyx">
                            {{ $acc->account_name }}
                        </td>
                        <td class="px-4 text-iron">
                            {{ $acc->account_type }}
                        </td>
                        <td class="px-4 text-center">
                            @if ($acc->normal_balance === 'debit')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">
                                    Debit
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-medium bg-brand-soft text-brand border border-brand-border uppercase">
                                    Kredit
                                </span>
                            @endif
                        </td>
                        <td class="px-4 text-center whitespace-nowrap">
                            @if ($acc->is_system_locked)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200"
                                      title="Akun inti sistem: kode, tipe, dan saldo normal dikunci">
                                    <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    Akun Inti
                                </span>
                            @elseif ($hasEntries)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-fog text-iron border border-mist"
                                      title="Sudah memiliki mutasi jurnal: kode, tipe, dan saldo normal dikunci">
                                    <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    Terpakai Jurnal
                                </span>
                            @else
                                <span class="text-[11px] text-slate">Dapat Diedit</span>
                            @endif
                        </td>
                        @if ($canManage)
                            <td class="px-5 text-center">
                                <button type="button"
                                        @click='openEdit(@json($acc), {{ $isLocked ? 'true' : 'false' }})'
                                        class="inline-flex items-center gap-1 text-[12px] font-medium text-brand hover:underline underline-offset-2 cursor-pointer">
                                    Edit
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManage ? 6 : 5 }}" class="px-5 py-10 text-center text-[13px] text-slate">
                            Belum ada akun COA terdaftar.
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
        <div class="w-full max-w-md rounded-xl border border-mist bg-surface p-6"
             @click.outside="modalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-onyx" x-text="isEdit ? 'Edit Akun COA' : 'Tambah Akun COA'"></h2>
                <button type="button" @click="modalOpen = false" class="text-slate hover:text-onyx cursor-pointer">✕</button>
            </div>

            <div x-show="isEdit && isLocked"
                 class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                Parameter <strong>Kode Akun</strong>, <strong>Tipe Akun</strong>, dan <strong>Saldo Normal</strong> terkunci karena merupakan akun inti sistem atau telah memiliki mutasi jurnal. Anda tetap dapat memperbarui <strong>Nama Akun</strong>.
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[12px] font-medium text-iron">Kode Akun</label>
                        <span x-show="isEdit && isLocked" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                    </div>
                    <input type="text" name="account_code" x-model="form.account_code" required maxlength="20"
                           :readonly="isEdit && isLocked"
                           placeholder="1-2100"
                           :class="(isEdit && isLocked) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                           class="w-full h-9 rounded-md border border-mist px-3 text-[13px] font-mono focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-iron mb-1">Nama Akun</label>
                    <input type="text" name="account_name" x-model="form.account_name" required maxlength="150"
                           placeholder="Aset Tetap – Peralatan dan Mesin"
                           class="w-full h-9 rounded-md border border-mist bg-surface px-3 text-[13px] text-onyx focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[12px] font-medium text-iron">Tipe Akun</label>
                        <span x-show="isEdit && isLocked" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                    </div>
                    <input type="text" name="account_type" x-model="form.account_type" required maxlength="100"
                           :readonly="isEdit && isLocked"
                           placeholder="Aset Tidak Lancar"
                           :class="(isEdit && isLocked) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                           class="w-full h-9 rounded-md border border-mist px-3 text-[13px] focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[12px] font-medium text-iron">Saldo Normal</label>
                        <span x-show="isEdit && isLocked" class="text-[10px] font-mono font-semibold uppercase text-amber-700">Terkunci</span>
                    </div>
                    <template x-if="isEdit && isLocked">
                        <input type="hidden" name="normal_balance" :value="form.normal_balance">
                    </template>
                    <select name="normal_balance" x-model="form.normal_balance" required
                            :disabled="isEdit && isLocked"
                            :class="(isEdit && isLocked) ? 'bg-fog text-slate cursor-not-allowed' : 'bg-surface text-onyx'"
                            class="w-full h-9 rounded-md border border-mist px-3 text-[13px] focus:outline-none focus:border-brand-border focus:ring-2 focus:ring-brand-soft">
                        <option value="debit">Debit</option>
                        <option value="kredit">Kredit</option>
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
function coaManager() {
    return {
        modalOpen: false,
        isEdit: false,
        isLocked: false,
        formAction: '{{ route('master.coa.store') }}',
        form: {
            account_code: '',
            account_name: '',
            account_type: 'Aset Tidak Lancar',
            normal_balance: 'debit',
        },
        openCreate() {
            this.isEdit = false;
            this.isLocked = false;
            this.formAction = '{{ route('master.coa.store') }}';
            this.form = {
                account_code: '',
                account_name: '',
                account_type: 'Aset Tidak Lancar',
                normal_balance: 'debit',
            };
            this.modalOpen = true;
        },
        openEdit(acc, locked) {
            this.isEdit = true;
            this.isLocked = Boolean(locked);
            this.formAction = '{{ url('/master/coa') }}/' + acc.account_id;
            this.form = {
                account_code: acc.account_code,
                account_name: acc.account_name,
                account_type: acc.account_type,
                normal_balance: acc.normal_balance,
            };
            this.modalOpen = true;
        }
    };
}
</script>
@endsection
