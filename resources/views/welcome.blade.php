<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AsetTrack SIA — Sistem Informasi Akuntansi Aset Tetap</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-paper text-onyx antialiased selection:bg-brand-soft selection:text-brand">

    {{-- 1. Sticky Navbar --}}
    <header class="sticky top-0 z-30 h-16 bg-paper/90 backdrop-blur-sm border-b border-mist">
        <div class="max-w-6xl mx-auto h-full px-6 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-md bg-brand text-white font-mono text-xs font-semibold flex items-center justify-center shrink-0">
                    AT
                </span>
                <span class="text-sm font-semibold tracking-tight text-onyx">AsetTrack SIA</span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-[13px] font-medium text-iron">
                <a href="#siklus-aset" class="hover:text-onyx transition-colors">Siklus Aset</a>
                <a href="#analitik" class="hover:text-onyx transition-colors">Analitik</a>
                <a href="#arsitektur" class="hover:text-onyx transition-colors">Arsitektur</a>
            </nav>

            <a href="{{ route('login') }}"
               class="inline-flex items-center justify-center h-9 px-4 rounded-md bg-brand hover:bg-brand-hover text-white text-[13px] font-medium transition-colors">
                Masuk Workspace
            </a>
        </div>
    </header>

    <main>
        {{-- 2. Hero Section (Split 2 Kolom) --}}
        <section class="max-w-6xl mx-auto px-6 py-16 lg:py-24">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                {{-- Kiri --}}
                <div class="lg:col-span-6 space-y-6">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-md border border-mist bg-surface text-iron text-xs font-mono">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                        PSAK 48 · Regresi Nilai Residu · Analisis EAC
                    </span>

                    <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-semibold tracking-[-0.03em] leading-[1.12] text-onyx">
                        Kelola Siklus Aset Tetap, Auto-Jurnal, dan Keputusan Penggantian dalam Satu Sistem.
                    </h1>

                    <p class="text-[15px] leading-relaxed text-iron max-w-xl">
                        Integrasikan pencatatan akuntansi <em>double-entry</em> otomatis dari perolehan hingga pelepasan aset, lengkap dengan pengujian penurunan nilai PSAK 48. Dukung keputusan strategis manajemen melalui prediksi nilai residu berbasis regresi dan evaluasi <em>Equivalent Annual Cost</em>.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center justify-center gap-2 h-10 px-5 rounded-md bg-brand hover:bg-brand-hover text-white text-sm font-medium transition-colors">
                            Masuk ke Workspace
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                        <a href="#siklus-aset"
                           class="inline-flex items-center justify-center h-10 px-5 rounded-md border border-mist bg-surface hover:bg-fog text-onyx text-sm font-medium transition-colors">
                            Lihat Alur Sistem
                        </a>
                    </div>
                </div>

                {{-- Kanan: Interactive Product Preview (Alpine.js) --}}
                <div class="lg:col-span-6" x-data="{ tab: 'valuasi' }">
                    <div class="rounded-xl border border-mist bg-surface overflow-hidden">
                        {{-- Top Preview Chrome + Tab Switcher --}}
                        <div class="px-4 py-3 bg-fog border-b border-mist flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        @click="tab = 'valuasi'"
                                        :class="tab === 'valuasi' ? 'bg-brand text-white border-brand' : 'bg-surface text-iron border-mist hover:text-onyx'"
                                        class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors cursor-pointer">
                                    Valuasi Aset
                                </button>
                                <button type="button"
                                        @click="tab = 'psak48'"
                                        :class="tab === 'psak48' ? 'bg-brand text-white border-brand' : 'bg-surface text-iron border-mist hover:text-onyx'"
                                        class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors cursor-pointer">
                                    Uji PSAK 48
                                </button>
                                <button type="button"
                                        @click="tab = 'eac'"
                                        :class="tab === 'eac' ? 'bg-brand text-white border-brand' : 'bg-surface text-iron border-mist hover:text-onyx'"
                                        class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors cursor-pointer">
                                    Analisis EAC
                                </button>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-mono text-slate">
                                <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                                LIVE LEDGER
                            </span>
                        </div>

                        {{-- Tab 1: Valuasi Aset --}}
                        <div x-show="tab === 'valuasi'" class="p-5 space-y-4">
                            <div class="flex items-start justify-between gap-4 pb-4 border-b border-mist">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Total Nilai Buku Neto</p>
                                    <p class="mt-1 text-2xl font-mono font-semibold tabular-nums text-onyx">Rp 1.482.500.000</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-mono font-medium bg-emerald-50 text-signal-green border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                                    24 Unit Aktif
                                </span>
                            </div>

                            <div class="space-y-3 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-iron">Harga Perolehan Bruto</span>
                                    <span class="font-mono tabular-nums font-medium text-onyx">Rp 1.920.000.000</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-iron">Akumulasi Penyusutan (<span class="font-mono">1-2190</span>)</span>
                                    <span class="font-mono tabular-nums text-iron">(Rp 412.500.000)</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-iron">Akumulasi Impairment (<span class="font-mono">1-2195</span>)</span>
                                    <span class="font-mono tabular-nums text-alert-crimson">(Rp 25.000.000)</span>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-mist space-y-2">
                                <div class="flex items-center justify-between text-[11px] text-slate">
                                    <span>Komposisi Nilai Buku — Kendaraan &amp; Mesin</span>
                                    <span class="font-mono tabular-nums text-onyx">77,2% tersisa</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-fog overflow-hidden">
                                    <div class="h-2 rounded-full bg-brand" style="width: 77.2%"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2: Uji PSAK 48 --}}
                        <div x-show="tab === 'psak48'" x-cloak class="p-5 space-y-4">
                            <div class="flex items-start justify-between gap-4 pb-4 border-b border-mist">
                                <div>
                                    <p class="text-[11px] font-mono text-brand font-medium">AST-MSN-2026-0004</p>
                                    <p class="mt-0.5 text-sm font-semibold text-onyx">Mesin Roasting Kopi Pro 50kg</p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-mono font-medium bg-rose-50 text-alert-crimson border border-rose-200">
                                    IMPAIRMENT LOSS
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-md border border-mist bg-paper p-3">
                                    <p class="text-[11px] text-slate">Carrying Amount</p>
                                    <p class="mt-1 text-base font-mono font-semibold tabular-nums text-onyx">Rp 59.000.000</p>
                                </div>
                                <div class="rounded-md border border-mist bg-paper p-3">
                                    <p class="text-[11px] text-slate">Recoverable (max FVLCD, VIU)</p>
                                    <p class="mt-1 text-base font-mono font-semibold tabular-nums text-brand">Rp 47.200.000</p>
                                </div>
                            </div>

                            <div class="rounded-md border border-rose-200 bg-rose-50 px-3.5 py-2.5 flex items-center justify-between text-xs">
                                <span class="font-medium text-alert-crimson">Rugi Penurunan Nilai (PSAK 48)</span>
                                <span class="font-mono font-semibold tabular-nums text-alert-crimson">Rp 11.800.000</span>
                            </div>

                            <div class="text-[11px] text-slate flex items-center justify-between pt-1">
                                <span>Auto-Jurnal: <span class="font-mono text-onyx">Dr 5-1200 / Cr 1-2195</span></span>
                                <span class="font-mono text-signal-green font-medium">BALANCED</span>
                            </div>
                        </div>

                        {{-- Tab 3: Analisis EAC --}}
                        <div x-show="tab === 'eac'" x-cloak class="p-5 space-y-4">
                            <div class="flex items-start justify-between gap-4 pb-4 border-b border-mist">
                                <div>
                                    <p class="text-[11px] font-mono text-slate">DISKONTING MARR 10,00% / THN</p>
                                    <p class="mt-0.5 text-sm font-semibold text-onyx">Truk Distribusi vs Hino Euro 4 Baru</p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold bg-rose-50 text-alert-crimson border border-rose-200">
                                    Ganti Sekarang
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-md border border-mist bg-paper p-3">
                                    <p class="text-[11px] text-slate">EAC Defender (Lama)</p>
                                    <p class="mt-1 text-base font-mono font-semibold tabular-nums text-onyx">Rp 36.297.000</p>
                                    <p class="text-[10px] font-mono text-slate mt-0.5">per tahun</p>
                                </div>
                                <div class="rounded-md border border-brand-border bg-brand-soft p-3">
                                    <p class="text-[11px] text-brand font-medium">EAC Challenger (Baru)</p>
                                    <p class="mt-1 text-base font-mono font-semibold tabular-nums text-brand">Rp 17.619.000</p>
                                    <p class="text-[10px] font-mono text-brand/80 mt-0.5">per tahun</p>
                                </div>
                            </div>

                            <div class="rounded-md border border-brand-border bg-brand-soft px-3.5 py-2.5 flex items-center justify-between text-xs">
                                <span class="font-medium text-brand">Estimasi Penghematan Tahunan</span>
                                <span class="font-mono font-semibold tabular-nums text-brand">Rp 18.678.000 / thn</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Section #siklus-aset — Alur Siklus Hidup Aset (Hairline Grid 4 Kolom) --}}
        <section id="siklus-aset" class="max-w-6xl mx-auto px-6 py-16 border-t border-mist">
            <div class="max-w-2xl mb-10">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-brand font-mono mb-2">
                    SIKLUS HIDUP ASET TETAP
                </p>
                <h2 class="text-2xl sm:text-[28px] font-semibold tracking-[-0.02em] text-onyx">
                    Alur pencatatan terstruktur dari akuisisi hingga penghentian aset.
                </h2>
            </div>

            <div class="rounded-xl border border-mist bg-surface grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 divide-y md:divide-y-0 md:divide-x divide-mist overflow-hidden">
                <div class="p-6 space-y-3">
                    <p class="font-mono text-xs font-semibold text-brand">01 · Perolehan &amp; Konversi</p>
                    <h3 class="text-[15px] font-semibold text-onyx">Akuisisi &amp; Impor Saldo Awal</h3>
                    <p class="text-[13px] leading-relaxed text-iron">
                        Catat faktur tunai, kredit, hibah, atau impor aset lama dengan auto-jurnal <em>double-entry</em> ke Bagan Akun (COA) dan konversi unit fisik.
                    </p>
                </div>

                <div class="p-6 space-y-3">
                    <p class="font-mono text-xs font-semibold text-brand">02 · Penyusutan &amp; CapEx/OpEx</p>
                    <h3 class="text-[15px] font-semibold text-onyx">Depresiasi Multi-Metode</h3>
                    <p class="text-[13px] leading-relaxed text-iron">
                        Jalankan penyusutan bulanan metode Garis Lurus maupun Saldo Menurun Ganda lengkap dengan kapitalisasi CapEx dan beban pemeliharaan OpEx.
                    </p>
                </div>

                <div class="p-6 space-y-3">
                    <p class="font-mono text-xs font-semibold text-brand">03 · Penurunan Nilai (PSAK 48)</p>
                    <h3 class="text-[15px] font-semibold text-onyx">Impairment &amp; Reversal</h3>
                    <p class="text-[13px] leading-relaxed text-iron">
                        Evaluasi <em>Carrying Amount</em> terhadap <em>Recoverable Amount</em>, posting jurnal rugi penurunan nilai, serta pembalikan dengan <em>ceiling guard</em>.
                    </p>
                </div>

                <div class="p-6 space-y-3">
                    <p class="font-mono text-xs font-semibold text-brand">04 · Prediksi &amp; Pelepasan</p>
                    <h3 class="text-[15px] font-semibold text-onyx">MLR, EAC, &amp; Disposal</h3>
                    <p class="text-[13px] leading-relaxed text-iron">
                        Proyeksikan nilai residu dengan regresi linear berganda, bandingkan biaya tahunan EAC, dan catat pelepasan aset dengan laba/rugi otomatis.
                    </p>
                </div>
            </div>
        </section>

        {{-- 4. Section #analitik — Sorotan Fitur Pembeda (Bento Asimetris 7 + 5) --}}
        <section id="analitik" class="max-w-6xl mx-auto px-6 py-16 border-t border-mist">
            <div class="max-w-2xl mb-10">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-brand font-mono mb-2">
                    ANALITIK KUANTITATIF &amp; INTEGRITAS JURNAL
                </p>
                <h2 class="text-2xl sm:text-[28px] font-semibold tracking-[-0.02em] text-onyx">
                    Dukungan keputusan berbasis data di atas pembukuan yang seimbang.
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {{-- Kartu Kiri (7 kolom) --}}
                <div class="lg:col-span-7 rounded-xl border border-mist bg-surface p-6 flex flex-col justify-between gap-6">
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-lg font-semibold tracking-[-0.01em] text-onyx">
                                Prediksi Nilai Residu (MLR) &amp; Analisis EAC
                            </h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-mono font-medium bg-brand-soft border border-brand-border text-brand">
                                OLS · R² &amp; RMSE
                            </span>
                        </div>
                        <p class="text-[13px] leading-relaxed text-iron">
                            Model <em>Multiple Linear Regression</em> menghitung proyeksi nilai jual aset dari histori pelepasan dan biaya OpEx, lalu diteruskan ke kalkulator <em>Equivalent Annual Cost</em> untuk menentukan waktu penggantian paling ekonomis.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-lg border border-mist bg-paper p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">EAC Defender</p>
                            <p class="mt-1 text-xl font-mono font-semibold tabular-nums text-onyx">Rp 28.450.000</p>
                            <p class="mt-1 text-[11px] text-iron">Aset lama · sisa 3 tahun</p>
                        </div>
                        <div class="rounded-lg border border-brand-border bg-brand-soft p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand">EAC Challenger</p>
                            <p class="mt-1 text-xl font-mono font-semibold tabular-nums text-brand">Rp 21.120.000</p>
                            <p class="mt-1 text-[11px] text-brand font-mono">Hemat Rp 7.330.000 / thn</p>
                        </div>
                    </div>
                </div>

                {{-- Kartu Kanan (5 kolom) --}}
                <div class="lg:col-span-5 rounded-xl border border-mist bg-surface p-6 flex flex-col justify-between gap-5">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-lg font-semibold tracking-[-0.01em] text-onyx">
                                Auto-Jurnal &amp; Buku Besar
                            </h3>
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-emerald-50 text-signal-green border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                                Balanced
                            </span>
                        </div>
                        <p class="text-[13px] leading-relaxed text-iron">
                            Setiap transaksi membentuk entri jurnal otomatis dengan validasi keseimbangan sebelum commit ke Buku Besar.
                        </p>
                    </div>

                    <div class="rounded-lg border border-mist overflow-hidden">
                        <table class="w-full text-[12px]">
                            <thead class="bg-fog border-b border-mist">
                                <tr class="h-8">
                                    <th class="px-3 text-left font-semibold text-slate">Akun</th>
                                    <th class="px-3 text-right font-semibold text-slate">Debit</th>
                                    <th class="px-3 text-right font-semibold text-slate">Kredit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-mist font-mono tabular-nums">
                                <tr class="h-9 bg-surface">
                                    <td class="px-3 text-onyx">5-1100 Beban Susut</td>
                                    <td class="px-3 text-right text-onyx">1.500.000</td>
                                    <td class="px-3 text-right text-slate">—</td>
                                </tr>
                                <tr class="h-9 bg-surface">
                                    <td class="px-3 pl-6 text-iron">1-2190 Akm. Susut</td>
                                    <td class="px-3 text-right text-slate">—</td>
                                    <td class="px-3 text-right text-onyx">1.500.000</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. Section #arsitektur — Arsitektur Multi-Tenant & Kontrol Akses --}}
        <section id="arsitektur" class="max-w-6xl mx-auto px-6 py-16 border-t border-mist">
            <div class="max-w-2xl mb-10">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-brand font-mono mb-2">
                    ARSITEKTUR &amp; PENGENDALIAN INTERNAL
                </p>
                <h2 class="text-2xl sm:text-[28px] font-semibold tracking-[-0.02em] text-onyx">
                    Dirancang untuk tata kelola akuntansi multi-perusahaan.
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="rounded-xl border border-mist bg-surface p-6 space-y-2.5">
                    <div class="w-9 h-9 rounded-md border border-brand-border bg-brand-soft text-brand flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15" />
                        </svg>
                    </div>
                    <h3 class="text-[15px] font-semibold text-onyx">Isolasi Multi-Tenant (<span class="font-mono text-xs">tenant_id</span>)</h3>
                    <p class="text-[13px] leading-relaxed text-iron">
                        Seluruh master aset, jurnal, dan model prediksi terisolasi otomatis pada level query per perusahaan sehingga data antar entitas tidak pernah tercampur.
                    </p>
                </div>

                <div class="rounded-xl border border-mist bg-surface p-6 space-y-2.5">
                    <div class="w-9 h-9 rounded-md border border-brand-border bg-brand-soft text-brand flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <h3 class="text-[15px] font-semibold text-onyx">Pemisahan Peran RBAC</h3>
                    <p class="text-[13px] leading-relaxed text-iron">
                        Hak akses dipisahkan secara tegas antara Admin, Staff Aset, Teknisi, dan Pimpinan lengkap dengan kunci periode penyusutan bulanan.
                    </p>
                </div>

                <div class="rounded-xl border border-mist bg-surface p-6 space-y-2.5">
                    <div class="w-9 h-9 rounded-md border border-brand-border bg-brand-soft text-brand flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </div>
                    <h3 class="text-[15px] font-semibold text-onyx">Kartu Aset &amp; Buku Besar Siap Cetak</h3>
                    <p class="text-[13px] leading-relaxed text-iron">
                        Tersedia laporan Kartu Aset Tetap kronologis, Jurnal Umum, dan Buku Besar dengan saldo berjalan yang siap cetak maupun ekspor CSV.
                    </p>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer 1 Baris --}}
    <footer class="border-t border-mist bg-paper">
        <div class="max-w-6xl mx-auto px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate">
            <p class="font-medium text-iron">AsetTrack SIA — Sistem Informasi Akuntansi Aset Tetap</p>
            <a href="{{ route('login') }}" class="font-medium text-brand hover:text-brand-hover hover:underline underline-offset-2">
                Masuk Workspace &rarr;
            </a>
        </div>
    </footer>

</body>
</html>
