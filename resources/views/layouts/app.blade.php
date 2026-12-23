<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Perolehan Aset') — AsetTrack SIA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-paper text-onyx antialiased">
    @php
        $user = auth()->user();
        $tenant = $user?->tenant;
    @endphp

    <div class="flex min-h-screen">
        {{-- Left Sidebar (240px fixed) --}}
        <aside class="w-[240px] shrink-0 border-r border-mist bg-paper flex flex-col justify-between">
            <div>
                {{-- Brand & Tenant Aktif --}}
                <div class="p-4 border-b border-mist">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-6 h-6 rounded-md bg-brand flex items-center justify-center text-white font-mono text-xs font-semibold">
                            AT
                        </div>
                        <span class="text-sm font-semibold tracking-tight text-onyx">AsetTrack SIA</span>
                    </div>

                    <div class="rounded-md border border-mist bg-surface px-3 py-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-signal-green shrink-0"></span>
                            <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">Tenant Aktif</span>
                        </div>
                        <p class="mt-1 text-xs font-semibold text-onyx truncate" title="{{ $tenant?->company_name }}">
                            {{ $tenant?->company_name ?? 'Demo Tenant' }}
                        </p>
                        <p class="text-[11px] font-mono text-slate truncate">
                            {{ $tenant?->subdomain ?? 'tenant' }}.asettrack.id
                        </p>
                    </div>
                </div>

                {{-- Navigation --}}
                <nav class="p-3 space-y-5">

                    {{-- Dashboard (top-level, no group label) --}}
                    <ul class="space-y-0.5">
                        @if(in_array($user?->role, ['admin', 'pimpinan'], true))
                            <li>
                                <a href="{{ route('executive.dashboard') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('executive.dashboard') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                        </svg>
                                        Dashboard Eksekutif
                                    </span>
                                    @if(request()->routeIs('executive.dashboard'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('dashboard') }}"
                               class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                                    </svg>
                                    Dashboard
                                </span>
                                @if(request()->routeIs('dashboard'))
                                    <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                @endif
                            </a>
                        </li>
                    </ul>

                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">
                            Master Data
                        </p>
                        <ul class="space-y-0.5">
                            <li>
                                <a href="{{ route('master.categories.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('master.categories.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                                        </svg>
                                        Kategori Aset
                                    </span>
                                    @if(request()->routeIs('master.categories.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('master.coa.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('master.coa.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
                                        </svg>
                                        Bagan Akun (COA)
                                    </span>
                                    @if(request()->routeIs('master.coa.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('assets.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('assets.index') || request()->routeIs('assets.show') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                        </svg>
                                        Daftar Aset Tetap
                                    </span>
                                    @if(request()->routeIs('assets.index') || request()->routeIs('assets.show'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            @if(in_array($user?->role ?? null, ['admin', 'staff_aset'], true))
                            <li>
                                <a href="{{ route('assets.import.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('assets.import.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        Impor Aset Lama
                                    </span>
                                    @if(request()->routeIs('assets.import.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            @endif
                            @if(($user?->role ?? null) === 'admin')
                            <li>
                                <a href="{{ route('master.users.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('master.users.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                        </svg>
                                        Manajemen Pengguna
                                    </span>
                                    @if(request()->routeIs('master.users.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            @endif
                        </ul>
                    </div>

                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">
                            Transaksi Aset
                        </p>
                        <ul class="space-y-0.5">
                            <li>
                                <a href="{{ route('acquisitions.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('acquisitions.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Perolehan Aset
                                    </span>
                                    @if(request()->routeIs('acquisitions.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            @if(in_array($user?->role, ['admin', 'staff_aset'], true))
                            <li>
                                <a href="{{ route('vendor-payments.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('vendor-payments.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Pembayaran Pemasok
                                    </span>
                                    @if(request()->routeIs('vendor-payments.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            @endif
                            @if(in_array($user?->role, ['admin', 'staff_aset'], true))
                            <li>
                                <a href="{{ route('conversions.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('conversions.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                        </svg>
                                        Konversi &amp; Penetapan
                                    </span>
                                    @if(request()->routeIs('conversions.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            @endif
                            <li>
                                <a href="{{ route('depreciations.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('depreciations.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
                                        </svg>
                                        Penyusutan
                                    </span>
                                    @if(request()->routeIs('depreciations.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('post-acquisition-costs.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('post-acquisition-costs.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z" />
                                        </svg>
                                        Pemeliharaan Aset
                                    </span>
                                    @if(request()->routeIs('post-acquisition-costs.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('impairments.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('impairments.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.51l-5.511-3.181" />
                                        </svg>
                                        Penurunan Nilai (PSAK 48)
                                    </span>
                                    @if(request()->routeIs('impairments.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('disposals.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('disposals.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                        Pelepasan Aset
                                    </span>
                                    @if(request()->routeIs('disposals.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">
                            Laporan Manajemen
                        </p>
                        <ul class="space-y-0.5">
                            <li>
                                <a href="{{ route('reports.unconverted-items') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('reports.unconverted-items*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                        </svg>
                                        Stok Belum Dikonversi
                                    </span>
                                    @if(request()->routeIs('reports.unconverted-items*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">
                            Laporan Akuntansi
                        </p>
                        <ul class="space-y-0.5">
                            <li>
                                <a href="{{ route('reports.asset-card') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('reports.asset-card*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Kartu Aset Tetap
                                    </span>
                                    @if(request()->routeIs('reports.asset-card*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            @if(in_array($user?->role, ['admin', 'staff_aset', 'pimpinan'], true))
                                <li>
                                    <a href="{{ route('accounting.journals') }}"
                                       class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('accounting.journals') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                                            </svg>
                                            Jurnal Umum
                                        </span>
                                        @if(request()->routeIs('accounting.journals'))
                                            <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('accounting.ledger') }}"
                                       class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('accounting.ledger') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
                                            </svg>
                                            Buku Besar
                                        </span>
                                        @if(request()->routeIs('accounting.ledger'))
                                            <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                        @endif
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate">
                            Analitik Prediktif
                        </p>
                        <ul class="space-y-0.5">
                            <li>
                                <a href="{{ route('predictions.salvage.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('predictions.salvage.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                        </svg>
                                        Prediksi Nilai Residu
                                    </span>
                                    @if(request()->routeIs('predictions.salvage.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('recommendations.eac.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('recommendations.eac.*') ? 'bg-surface text-brand border border-mist' : 'text-iron hover:bg-fog hover:text-onyx' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                        </svg>
                                        Rekomendasi EAC
                                    </span>
                                    @if(request()->routeIs('recommendations.eac.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                                    @endif
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>

            {{-- Footer User & Logout --}}
            <div class="p-3 border-t border-mist bg-paper">
                <div class="flex items-center justify-between gap-2 px-2 py-1.5">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-onyx truncate">{{ $user?->username }}</p>
                        <p class="text-[11px] text-slate capitalize">{{ str_replace('_', ' ', $user?->role ?? '') }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                title="Keluar"
                                class="p-1.5 rounded-md border border-mist bg-surface text-iron hover:bg-fog hover:text-alert-crimson transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Area --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Context Bar (56px) --}}
            <header class="h-[56px] shrink-0 bg-surface border-b border-mist px-6 flex items-center justify-between sticky top-0 z-10">
                <div class="flex items-center gap-2 text-xs text-slate">
                    <span>SIA Aset Tetap</span>
                    <span>/</span>
                    <span class="font-medium text-onyx">@yield('breadcrumb', 'Perolehan Aset')</span>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-fog text-iron border border-mist">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal-green"></span>
                        Isolasi Tenant Aktif
                    </span>

                    @php
                        $displayName = $user?->username ?? 'Pengguna';
                        $initials = collect(preg_split('/[\s._-]+/', trim($displayName)))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                            ->implode('') ?: 'U';
                        $roleLabel = match ($user?->role) {
                            'admin' => 'Admin',
                            'staff_aset' => 'Staff Aset',
                            'teknisi' => 'Teknisi',
                            'pimpinan' => 'Pimpinan',
                            default => ucfirst((string) ($user?->role ?? 'User')),
                        };
                    @endphp

                    <div class="relative" x-data="{ open: false }">
                        <button type="button"
                                @click="open = !open"
                                class="inline-flex items-center gap-2.5 pl-1.5 pr-2.5 py-1 rounded-full border border-mist bg-surface hover:bg-paper transition-colors cursor-pointer">
                            <span class="w-8 h-8 rounded-full bg-brand/10 text-brand font-semibold text-xs flex items-center justify-center shrink-0">
                                {{ $initials }}
                            </span>
                            <span class="hidden sm:flex flex-col items-start leading-tight text-left">
                                <span class="text-xs font-semibold text-onyx">{{ $displayName }}</span>
                                <span class="text-[10px] font-medium text-slate">{{ $roleLabel }}</span>
                            </span>
                            <svg class="w-3.5 h-3.5 text-slate transition-transform" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-show="open"
                             x-cloak
                             @click.outside="open = false"
                             @keydown.escape.window="open = false"
                             class="absolute right-0 mt-2 w-64 rounded-xl border border-mist bg-surface py-2 z-30">
                            <div class="px-4 py-2.5">
                                <p class="text-xs font-semibold text-onyx truncate">{{ $displayName }}</p>
                                <p class="text-[11px] font-mono text-slate truncate">{{ $user?->email }}</p>
                                <div class="mt-2 flex items-center justify-between gap-2 text-[11px]">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-brand-soft text-brand font-medium">
                                        {{ $roleLabel }}
                                    </span>
                                    <span class="text-slate truncate" title="{{ $tenant?->company_name }}">
                                        {{ $tenant?->company_name ?? '-' }}
                                    </span>
                                </div>
                            </div>

                            <div class="my-1 border-t border-slate-100"></div>

                            <form method="POST" action="{{ route('logout') }}" class="px-2">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-2 px-2.5 py-2 rounded-md text-xs font-medium text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    Keluar (Logout)
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Page Content --}}
            <main class="flex-1 p-6 max-w-[1360px] w-full mx-auto">
                @if(session('success'))
                    <div class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 flex items-center gap-2.5 text-sm text-emerald-800">
                        <span class="w-2 h-2 rounded-full bg-signal-green shrink-0"></span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 flex items-center gap-2.5 text-sm text-alert-crimson">
                        <span class="w-2 h-2 rounded-full bg-alert-crimson shrink-0"></span>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->has('system'))
                    <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 flex items-center gap-2.5 text-sm text-alert-crimson">
                        <span class="w-2 h-2 rounded-full bg-alert-crimson shrink-0"></span>
                        <span>{{ $errors->first('system') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
