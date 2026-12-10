@extends('layouts.app')

@section('title', 'Impor Aset Lama')
@section('breadcrumb', 'Master Data / Impor Aset Lama')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                MIGRASI DATA LEGACY
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                Impor Aset Lama Tanpa Faktur
            </h1>
            <p class="mt-1 max-w-3xl text-[13px] text-[#737373]">
                Masukkan aset yang sudah berjalan sebelum sistem dipakai. Aset dibuat dengan
                <span class="font-mono text-[12px]">acquisition_item_id = null</span> dan
                <strong>tanpa jurnal ACQ</strong>, sehingga saldo awal migrasi tidak menggelembungkan kas atau pendapatan berjalan.
            </p>
        </div>

        <a href="{{ route('assets.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-4 py-2 text-sm font-medium text-[#525252] hover:bg-[#f5f5f5] transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali ke Daftar Aset
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->has('file'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3">
            <p class="text-sm font-semibold text-[#be123c]">Impor dibatalkan. Tidak ada satu pun baris yang disimpan.</p>
            <ul class="mt-2 space-y-1 text-[13px] text-[#9f1239] list-disc list-inside">
                @foreach ($errors->get('file') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Aset Hasil Migrasi</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                {{ number_format($legacyCount, 0, ',', '.') }}
                <span class="text-xs font-sans font-normal text-[#737373]">unit</span>
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Nilai Perolehan Migrasi</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format($legacyValue, 2, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-xs font-medium text-[#737373]">Jurnal ACQ Dibuat</p>
            <p class="mt-1 text-[24px] font-mono font-semibold tabular-nums text-[#171717]">
                0
                <span class="text-xs font-sans font-normal text-[#737373]">selalu nol untuk impor</span>
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">
        {{-- Form unggah --}}
        <div class="xl:col-span-3 space-y-6">
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
                <h2 class="text-sm font-semibold text-[#171717]">Unggah File Impor</h2>
                <p class="mt-1 text-[13px] text-[#737373]">
                    Gunakan template resmi agar nama dan urutan kolom sesuai. Format yang didukung: <strong>XLSX</strong> dan <strong>CSV</strong> (maksimal 10 MB).
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('assets.import.template', ['format' => 'xlsx']) }}"
                       class="inline-flex items-center gap-2 rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-3 py-2 text-sm font-medium text-[#0a0a0a] transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
                        </svg>
                        Template Excel (XLSX)
                    </a>
                    <a href="{{ route('assets.import.template', ['format' => 'csv']) }}"
                       class="inline-flex items-center gap-2 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm font-medium text-[#525252] hover:bg-[#f5f5f5] transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
                        </svg>
                        Template CSV
                    </a>
                </div>

                <form method="POST" action="{{ route('assets.import.store') }}"
                      enctype="multipart/form-data" class="mt-5 space-y-4" x-data="{ filename: '' }">
                    @csrf

                    <div>
                        <label for="file" class="block text-[12px] font-medium text-[#525252] mb-1.5">
                            File Impor <span class="text-[#e11d48]">*</span>
                        </label>
                        <input id="file" name="file" type="file" required
                               accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                               @change="filename = $event.target.files[0]?.name ?? ''"
                               class="block w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] file:mr-3 file:rounded-md file:border-0 file:bg-[#f5f5f5] file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-[#525252] hover:file:bg-[#ebebeb] focus:outline-none focus:border-[#a6a5fe] focus:ring-2 focus:ring-[#d7defd]">
                        <p class="mt-1 text-xs text-[#737373]" x-show="filename" x-text="'Dipilih: ' + filename"></p>
                    </div>

                    <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-[12px] text-[#92400e]">
                        Mode <strong>all-or-nothing</strong>: jika satu baris gagal divalidasi, seluruh file dibatalkan dan setiap kesalahan ditampilkan per nomor baris.
                    </div>

                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-md bg-[#432dd7] hover:bg-[#3730a3] px-4 py-2 text-sm font-medium text-white transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M12 16V4m0 0L8 8m4-4l4 4" />
                        </svg>
                        Impor Sekarang
                    </button>
                </form>
            </div>

            {{-- Hasil impor terakhir --}}
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#e5e5e5]">
                    <h2 class="text-sm font-semibold text-[#171717]">Aset Lama Terbaru</h2>
                    <p class="mt-0.5 text-[12px] text-[#737373]">10 aset migrasi terakhir pada tenant aktif.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[13px]">
                        <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                            <tr class="h-[40px]">
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode</th>
                                <th class="px-4 text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nama &amp; Kategori</th>
                                <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Harga Perolehan</th>
                                <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Buku</th>
                                <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @forelse ($recentImports as $asset)
                                <tr class="h-[44px] hover:bg-[#fafafa]">
                                    <td class="px-4 font-mono text-xs font-semibold text-[#432dd7] whitespace-nowrap">
                                        {{ $asset->asset_code }}
                                    </td>
                                    <td class="px-4">
                                        <p class="font-medium text-[#171717]">{{ $asset->asset_name }}</p>
                                        <p class="text-[11px] text-[#737373]">{{ $asset->category?->category_name ?? '—' }}</p>
                                    </td>
                                    <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                                        Rp {{ number_format((float) $asset->acquisition_cost, 2, ',', '.') }}
                                    </td>
                                    <td class="px-4 text-right font-mono tabular-nums text-[#171717] whitespace-nowrap">
                                        Rp {{ number_format((float) $asset->book_value, 2, ',', '.') }}
                                    </td>
                                    <td class="px-4 text-center whitespace-nowrap text-xs text-[#525252]">
                                        {{ $asset->status }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-[13px] text-[#737373]">
                                        Belum ada aset hasil migrasi. Unggah file pertama di atas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Panduan --}}
        <div class="xl:col-span-2 space-y-6">
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
                <h2 class="text-sm font-semibold text-[#171717]">Aturan Validasi Wajib</h2>
                <ul class="mt-3 space-y-2 text-[13px] text-[#525252]">
                    <li class="flex gap-2">
                        <span class="text-[#432dd7] font-semibold">1.</span>
                        <span><span class="font-mono text-[12px]">category_code</span> harus terdaftar sebagai kategori milik tenant aktif.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="text-[#432dd7] font-semibold">2.</span>
                        <span><span class="font-mono text-[12px]">acquisition_cost</span> harus lebih besar dari 0.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="text-[#432dd7] font-semibold">3.</span>
                        <span><span class="font-mono text-[12px]">accumulated_depreciation</span> dan <span class="font-mono text-[12px]">accumulated_impairment</span> tidak boleh negatif.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="text-[#432dd7] font-semibold">4.</span>
                        <span>Rumus harus tepat sampai sen (toleransi 0):<br>
                            <span class="mt-1 inline-block rounded bg-[#f5f5f5] px-2 py-1 font-mono text-[11px] text-[#171717]">
                                acquisition_cost − accumulated_depreciation − accumulated_impairment = book_value
                            </span>
                        </span>
                    </li>
                    <li class="flex gap-2">
                        <span class="text-[#432dd7] font-semibold">5.</span>
                        <span>Kolom opsional: <span class="font-mono text-[12px]">residual_value</span>, <span class="font-mono text-[12px]">useful_life_months</span>, <span class="font-mono text-[12px]">depreciation_method</span>, <span class="font-mono text-[12px]">status</span>.</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-5">
                <h2 class="text-sm font-semibold text-[#171717]">Referensi Kategori Tenant</h2>
                <p class="mt-1 text-[12px] text-[#737373]">Gunakan salah satu kode berikut pada kolom <span class="font-mono">category_code</span>.</p>

                <div class="mt-3 max-h-64 overflow-y-auto rounded-md border border-[#e5e5e5]">
                    <table class="w-full text-left text-[12px]">
                        <thead class="bg-[#f5f5f5] sticky top-0">
                            <tr>
                                <th class="px-3 py-2 font-semibold text-[#737373]">Kode</th>
                                <th class="px-3 py-2 font-semibold text-[#737373]">Nama</th>
                                <th class="px-3 py-2 font-semibold text-[#737373]">Metode</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @forelse ($categories as $category)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-[#432dd7]">{{ $category->category_code }}</td>
                                    <td class="px-3 py-2 text-[#171717]">{{ $category->category_name }}</td>
                                    <td class="px-3 py-2 text-[#737373]">
                                        {{ $category->is_depreciable ? ($category->depreciation_method ?? 'straight_line') : 'non-depreciable' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-3 py-6 text-center text-[#737373]">
                                        Belum ada kategori. Buat kategori terlebih dahulu.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
