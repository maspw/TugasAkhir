@extends('layouts.guest')

@section('title', 'Masuk Sistem')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[#fafafa]">
    <div class="w-full max-w-[400px]">
        {{-- Brand Header --}}
        <div class="mb-6 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-md bg-[#432dd7] flex items-center justify-center text-white font-mono text-xs font-semibold">
                AT
            </div>
            <div>
                <h1 class="text-base font-semibold tracking-tight text-[#171717]">AsetTrack SIA</h1>
                <p class="text-xs text-[#737373]">Multi-Tenant Fixed Asset Accounting</p>
            </div>
        </div>

        {{-- Login Card --}}
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-6">
            <div class="mb-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#737373]">Autentikasi Tenant</p>
                <h2 class="mt-1 text-lg font-semibold tracking-[-0.01em] text-[#171717]">Masuk ke Workspace</h2>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-[#e11d48]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium text-[#525252] mb-1.5">
                        Email Pengguna
                    </label>
                    <input id="email"
                           name="email"
                           type="email"
                           value="{{ old('email', 'akuntan@nusantara.test') }}"
                           required
                           autofocus
                           class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-[#525252] mb-1.5">
                        Kata Sandi
                    </label>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           placeholder="••••••••"
                           class="w-full rounded-md border border-[#e5e5e5] bg-[#ffffff] px-3 py-2 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#432dd7] focus:outline-none focus:ring-2 focus:ring-[#a6a5fe]/40">
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-[#525252] cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-[#e5e5e5] text-[#432dd7] focus:ring-[#a6a5fe]">
                        Ingat sesi saya
                    </label>
                </div>

                <button type="submit"
                        class="w-full rounded-md border border-[#a6a5fe] bg-[#d7defd] hover:bg-[#c6d2ff] px-4 py-2 text-sm font-medium text-[#0a0a0a] transition-colors cursor-pointer">
                    Masuk ke Workspace
                </button>
            </form>
        </div>

        {{-- Demo Account Helper --}}
        <div class="mt-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] px-4 py-3 text-xs text-[#525252]">
            <p class="font-medium text-[#171717] mb-1">Akun Demo Bimbingan (PT Nusantara Logistik Tbk):</p>
            <div class="space-y-1 font-mono text-[11px] text-[#737373]">
                <div class="flex items-center justify-between">
                    <span>admin@nusantara.test</span>
                    <span>password</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>akuntan@nusantara.test</span>
                    <span>password</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
