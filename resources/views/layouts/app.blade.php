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
</head>
<body class="min-h-screen bg-[#fafafa] text-[#171717] antialiased">
    @php
        $user = auth()->user();
        $tenant = $user?->tenant;
    @endphp

    <div class="flex min-h-screen">
        {{-- Left Sidebar (240px fixed) --}}
        <aside class="w-[240px] shrink-0 border-r border-[#e5e5e5] bg-[#fafafa] flex flex-col justify-between">
            <div>
                {{-- Brand & Tenant Aktif --}}
                <div class="p-4 border-b border-[#e5e5e5]">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-6 h-6 rounded-md bg-[#432dd7] flex items-center justify-center text-white font-mono text-xs font-semibold">
                            AT
                        </div>
                        <span class="text-sm font-semibold tracking-tight text-[#171717]">AsetTrack SIA</span>
                    </div>

                    <div class="rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#00c950] shrink-0"></span>
                            <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Tenant Aktif</span>
                        </div>
                        <p class="mt-1 text-xs font-semibold text-[#171717] truncate" title="{{ $tenant?->company_name }}">
                            {{ $tenant?->company_name ?? 'Demo Tenant' }}
                        </p>
                        <p class="text-[11px] font-mono text-[#737373] truncate">
                            {{ $tenant?->subdomain ?? 'tenant' }}.asettrack.id
                        </p>
                    </div>
                </div>

                {{-- Navigation --}}
                <nav class="p-3 space-y-5">
                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">
                            Transaksi Aset
                        </p>
                        <ul class="space-y-0.5">
                            <li>
                                <a href="{{ route('acquisitions.index') }}"
                                   class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] font-medium transition-colors {{ request()->routeIs('acquisitions.*') ? 'bg-[#ffffff] text-[#432dd7] border border-[#e5e5e5]' : 'text-[#525252] hover:bg-[#f5f5f5] hover:text-[#171717]' }}">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Perolehan Aset
                                    </span>
                                    @if(request()->routeIs('acquisitions.*'))
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#432dd7]"></span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <span class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] text-[#737373] cursor-not-allowed">
                                    <span>Biaya Pasca-Perolehan</span>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f5f5f5] border border-[#e5e5e5]">F2</span>
                                </span>
                            </li>
                            <li>
                                <span class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] text-[#737373] cursor-not-allowed">
                                    <span>Penyusutan Periodik</span>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f5f5f5] border border-[#e5e5e5]">F2</span>
                                </span>
                            </li>
                            <li>
                                <span class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] text-[#737373] cursor-not-allowed">
                                    <span>Penurunan Nilai (PSAK 48)</span>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f5f5f5] border border-[#e5e5e5]">F3</span>
                                </span>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">
                            Analitik Prediktif
                        </p>
                        <ul class="space-y-0.5">
                            <li>
                                <span class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] text-[#737373] cursor-not-allowed">
                                    <span>Prediksi Nilai Residu</span>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f5f5f5] border border-[#e5e5e5]">F4</span>
                                </span>
                            </li>
                            <li>
                                <span class="flex items-center justify-between px-2.5 py-2 rounded-md text-[13px] text-[#737373] cursor-not-allowed">
                                    <span>Rekomendasi EAC</span>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f5f5f5] border border-[#e5e5e5]">F4</span>
                                </span>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>

            {{-- Footer User & Logout --}}
            <div class="p-3 border-t border-[#e5e5e5] bg-[#fafafa]">
                <div class="flex items-center justify-between gap-2 px-2 py-1.5">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[#171717] truncate">{{ $user?->username }}</p>
                        <p class="text-[11px] text-[#737373] capitalize">{{ $user?->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                title="Keluar"
                                class="p-1.5 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[#525252] hover:bg-[#f5f5f5] hover:text-[#e11d48] transition-colors cursor-pointer">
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
            <header class="h-[56px] shrink-0 bg-[#ffffff] border-b border-[#e5e5e5] px-6 flex items-center justify-between sticky top-0 z-10">
                <div class="flex items-center gap-2 text-xs text-[#737373]">
                    <span>SIA Aset Tetap</span>
                    <span>/</span>
                    <span class="font-medium text-[#171717]">@yield('breadcrumb', 'Perolehan Aset')</span>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-[#f5f5f5] text-[#525252] border border-[#e5e5e5]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00c950]"></span>
                        Isolasi Tenant Aktif
                    </span>
                    <span class="text-xs font-mono text-[#737373]">{{ $user?->email }}</span>
                </div>
            </header>

            {{-- Page Content --}}
            <main class="flex-1 p-6 max-w-[1360px] w-full mx-auto">
                @if(session('success'))
                    <div class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 flex items-center gap-2.5 text-sm text-emerald-800">
                        <span class="w-2 h-2 rounded-full bg-[#00c950] shrink-0"></span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->has('system'))
                    <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 flex items-center gap-2.5 text-sm text-[#e11d48]">
                        <span class="w-2 h-2 rounded-full bg-[#e11d48] shrink-0"></span>
                        <span>{{ $errors->first('system') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
