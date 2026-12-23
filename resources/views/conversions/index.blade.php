@extends('layouts.app')

@section('title', 'Konversi & Penetapan Unit')
@section('breadcrumb', 'Transaksi Aset / Konversi & Penetapan')

@section('content')
    <div class="space-y-6">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate mb-1">
                    PENETAPAN UNIT DARI DOKUMEN PEROLEHAN
                </p>
                <h1 class="text-2xl font-semibold tracking-tight text-onyx">
                    Konversi &amp; Penetapan
                </h1>
                <p class="mt-1 text-[13px] text-slate">
                    Konversi aset tetap membentuk unit fisik beserta jurnal reklasifikasi (<span class="font-mono">CNV</span>) dari akun <span class="font-mono">1-2105</span> ke akun aset kategori; consumable dicatat ke persediaan.
                </p>
            </div>

            <a href="{{ route('acquisitions.index') }}"
               class="inline-flex items-center h-9 px-4 rounded-md border border-mist bg-surface text-[13px] font-medium text-iron hover:bg-fog">
                &larr; Daftar Perolehan
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-xl border border-mist bg-surface p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Item Aset Tetap Pending</p>
                <p class="mt-1.5 text-2xl font-mono font-semibold tabular-nums text-onyx">{{ $pendingFixed }}</p>
            </div>
            <div class="rounded-xl border border-mist bg-surface p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate">Item Consumable Pending</p>
                <p class="mt-1.5 text-2xl font-mono font-semibold tabular-nums text-onyx">{{ $pendingConsumable }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-mist bg-surface overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="bg-fog border-b border-mist">
                    <tr class="h-[40px]">
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Item</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Dokumen</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-slate">Tipe</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Qty</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Dikonversi</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Sisa</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-slate">Harga Satuan</th>
                        <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-slate">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist">
                    @forelse ($items as $item)
                        <tr class="h-[52px] hover:bg-paper transition-colors">
                            <td class="px-4">
                                <p class="font-medium text-onyx">{{ $item->item_name }}</p>
                                <p class="text-[11px] text-slate">{{ $item->category?->category_name ?? '—' }}</p>
                            </td>
                            <td class="px-4">
                                <a href="{{ route('acquisitions.show', $item->acquisition_id) }}"
                                   class="font-mono text-[12px] font-semibold text-brand hover:underline">
                                    {{ $item->acquisition?->acquisition_code ?? '—' }}
                                </a>
                                <p class="text-[11px] text-slate">{{ $item->acquisition?->vendor_name }} @if($item->acquisition?->invoice_no)&middot; <span class="font-mono">{{ $item->acquisition->invoice_no }}</span>@endif</p>
                            </td>
                            <td class="px-4">
                                @if ($item->isFixedAsset())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-brand-soft text-brand border border-brand-border">Aset Tetap</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">Consumable</span>
                                @endif
                            </td>
                            <td class="px-4 text-right font-mono tabular-nums text-onyx">{{ $item->quantity }}</td>
                            <td class="px-4 text-right font-mono tabular-nums text-onyx">{{ $item->converted_qty }}</td>
                            <td class="px-4 text-right font-mono tabular-nums font-semibold text-brand">{{ $item->remainingQty() }}</td>
                            <td class="px-4 text-right font-mono tabular-nums text-onyx">
                                Rp {{ number_format((float) $item->unit_cost, 2, ',', '.') }}
                            </td>
                            <td class="px-4 text-center">
                                <a href="{{ route('conversions.create', $item) }}"
                                   class="inline-flex items-center rounded-md border border-brand-border bg-brand-soft px-3 py-1.5 text-[12px] font-medium text-near-black hover:bg-emerald-100">
                                    Konversi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-[13px] text-slate">
                                Tidak ada unit yang menunggu konversi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $items->links() }}
        </div>
    </div>
@endsection
