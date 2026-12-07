@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('breadcrumb', 'Master Data / Manajemen Pengguna')

@section('content')
<div class="space-y-6" x-data="userManager()">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                OTORISASI &amp; AKSES TENANT
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Manajemen Pengguna
            </h1>
            <p class="mt-1 text-[13px] text-[#737373]">
                Kelola akun &amp; role pada tenant aktif: admin, staff aset, teknisi, dan pimpinan.
            </p>
        </div>

        <button type="button"
                @click="openCreate()"
                class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md bg-[#432dd7] text-white text-[13px] font-medium hover:bg-[#4f39f6] transition-colors cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Tambah Pengguna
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
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nama Pengguna</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Email</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Role</th>
                    <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Status</th>
                    <th class="px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse ($users as $usr)
                    @php
                        $roleLabel = match ($usr->role) {
                            'admin' => 'Admin',
                            'staff_aset' => 'Staff Aset',
                            'teknisi' => 'Teknisi',
                            'pimpinan' => 'Pimpinan',
                            default => ucfirst($usr->role),
                        };
                        $roleClass = match ($usr->role) {
                            'admin' => 'bg-[#d7defd] text-[#432dd7] border-[#a6a5fe]',
                            'staff_aset' => 'bg-[#f0fdf4] text-[#15803d] border-emerald-200',
                            'teknisi' => 'bg-[#eef2ff] text-[#3730a3] border-[#c7d2fe]',
                            'pimpinan' => 'bg-[#fffbeb] text-[#b45309] border-amber-200',
                            default => 'bg-[#f5f5f5] text-[#525252] border-[#e5e5e5]',
                        };
                        $isSelf = (int) $usr->user_id === (int) $currentUserId;
                    @endphp
                    <tr class="h-[46px] hover:bg-[#fafafa] transition-colors {{ $usr->is_active ? '' : 'opacity-70' }}">
                        <td class="px-5 font-medium text-[#171717]">
                            {{ $usr->username }}
                            @if ($isSelf)
                                <span class="ml-1.5 text-[10px] font-medium text-[#432dd7]">(Anda)</span>
                            @endif
                        </td>
                        <td class="px-4 font-mono text-[12px] text-[#525252]">
                            {{ $usr->email }}
                        </td>
                        <td class="px-4 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border {{ $roleClass }}">
                                {{ $roleLabel }}
                            </span>
                        </td>
                        <td class="px-4 text-center">
                            @if ($usr->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-[#f0fdf4] text-[#15803d] border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-[#f5f5f5] text-[#737373] border border-[#e5e5e5]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#a3a3a3]"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="px-5 text-center">
                            <div class="inline-flex items-center gap-3">
                                <button type="button"
                                        @click='openEdit(@json($usr))'
                                        class="inline-flex items-center gap-1 text-[12px] font-medium text-[#432dd7] hover:underline underline-offset-2 cursor-pointer">
                                    Edit
                                </button>

                                @if ($isSelf)
                                    <span class="text-[11px] text-[#a3a3a3]">—</span>
                                @else
                                    <form method="POST"
                                          action="{{ route('master.users.destroy', $usr) }}"
                                          onsubmit="return confirm('Hapus pengguna {{ $usr->username }}? Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="text-[12px] font-medium text-[#e11d48] hover:underline underline-offset-2 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-[13px] text-[#737373]">
                            Belum ada pengguna terdaftar.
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
        <div class="w-full max-w-md rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6"
             @click.outside="modalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-[#171717]" x-text="isEdit ? 'Edit Pengguna' : 'Tambah Pengguna'"></h2>
                <button type="button" @click="modalOpen = false" class="text-[#737373] hover:text-[#171717] cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Nama Pengguna</label>
                    <input type="text" name="username" x-model="form.username" required maxlength="100"
                           placeholder="Nama Lengkap"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">Email</label>
                    <input type="email" name="email" x-model="form.email" required maxlength="150"
                           placeholder="user@nusantara.test"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] font-mono focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#525252] mb-1">
                        Kata Sandi
                        <span x-show="isEdit" class="text-[11px] font-normal text-[#737373]">(kosongkan jika tidak diubah)</span>
                    </label>
                    <input type="password" name="password" x-model="form.password" :required="!isEdit" minlength="6"
                           placeholder="Minimal 6 karakter"
                           class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Role</label>
                        <select name="role" x-model="form.role" required
                                class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                            <option value="admin">Admin</option>
                            <option value="staff_aset">Staff Aset</option>
                            <option value="teknisi">Teknisi</option>
                            <option value="pimpinan">Pimpinan</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[12px] font-medium text-[#525252] mb-1">Status Akun</label>
                        <select name="is_active" x-model="form.is_active" required
                                class="w-full h-9 rounded-md border border-[#e5e5e5] px-3 text-[13px] bg-[#ffffff] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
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
function userManager() {
    return {
        modalOpen: false,
        isEdit: false,
        formAction: '{{ route('master.users.store') }}',
        form: {
            username: '',
            email: '',
            password: '',
            role: 'staff_aset',
            is_active: '1',
        },
        openCreate() {
            this.isEdit = false;
            this.formAction = '{{ route('master.users.store') }}';
            this.form = {
                username: '',
                email: '',
                password: '',
                role: 'staff_aset',
                is_active: '1',
            };
            this.modalOpen = true;
        },
        openEdit(usr) {
            this.isEdit = true;
            this.formAction = '{{ url('/master/users') }}/' + usr.user_id;
            this.form = {
                username: usr.username,
                email: usr.email,
                password: '',
                role: usr.role,
                is_active: usr.is_active ? '1' : '0',
            };
            this.modalOpen = true;
        }
    };
}
</script>
@endsection
