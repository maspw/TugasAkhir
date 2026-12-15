@extends('layouts.app')

@section('title', 'Detail Pelepasan Aset')
@section('breadcrumb', 'Pelepasan Aset / Detail')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                BUKTI PELEPASAN ASET TETAP (PSAK 16)
            </p>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                {{ $disposal->asset?->asset_name ?? '—' }}
            </h1>
            <p class="mt-1 text-[13px] font-mono text-[#432dd7]">
                {{ $disposal->asset?->asset_code }} &middot; {{ $disposal->journal?->no_ref }}
            </p>
        </div>

        <a href="{{ route('disposals.index') }}"
           class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#525252] hover:bg-[#f5f5f5]">
            ← Kembali
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nilai Buku Saat Dilepas</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float)$disposal->book_value_snapshot, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Harga Jual / Proceeds</p>
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums text-[#171717]">
                Rp {{ number_format((float)$disposal->proceeds_amount, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Laba / (Rugi) Pelepasan</p>
            @php $gl = (float) $disposal->gain_loss_amount; @endphp
            <p class="mt-2 text-xl font-mono font-semibold tabular-nums {{ $gl > 0 ? 'text-[#00c950]' : ($gl < 0 ? 'text-[#e11d48]' : 'text-[#171717]') }}">
                {{ $gl > 0 ? '+' : ($gl < 0 ? '-' : '') }}Rp {{ number_format(abs($gl), 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Dokumen &amp; Tanggal</p>
            <p class="mt-2 text-sm font-mono font-semibold text-[#171717]">
                {{ $disposal->disposal_date?->format('d M Y') }}
            </p>
            <p class="mt-1 text-[11px] font-mono text-[#737373]">
                Ref: {{ $disposal->reference_document_no ?: '—' }}
            </p>
        </div>
    </div>

    {{-- Journal Details --}}
    <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-hidden">
        <div class="px-5 py-3 border-b border-[#e5e5e5] bg-[#fafafa] flex items-center justify-between">
            <h2 class="text-[13px] font-semibold text-[#171717]">Entri Jurnal Penutup ({{ $disposal->journal?->no_ref }})</h2>
            <span class="text-[11px] font-mono text-[#00c950] font-semibold">BALANCED</span>
        </div>
        <table class="w-full text-[13px]">
            <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                <tr class="h-[40px]">
                    <th class="px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kode Akun</th>
                    <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Nama Akun</th>
                    <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Debit</th>
                    <th class="px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Kredit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @foreach ($disposal->journal?->details ?? [] as $detail)
                    <tr class="h-[42px]">
                        <td class="px-5 font-mono text-[12px] text-[#432dd7]">{{ $detail->account?->account_code }}</td>
                        <td class="px-4 text-[#171717]">{{ $detail->account?->account_name }}</td>
                        <td class="px-4 text-right font-mono tabular-nums">
                            Rp {{ number_format((float)$detail->debit, 0, ',', '.') }}
                        </td>
                        <td class="px-5 text-right font-mono tabular-nums">
                            Rp {{ number_format((float)$detail->kredit, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>
@endsection
