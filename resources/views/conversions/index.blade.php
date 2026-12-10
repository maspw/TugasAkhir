@extends('layouts.app')

@section('title', 'Konversi & Penetapan Unit')
@section('breadcrumb', 'Transaksi Aset / Konversi & Penetapan')

@section('content')
    <div class="space-y-6">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#737373] mb-1">
                    PENETAPAN UNIT DARI DOKUMEN PEROLEHAN
                </p>
                <h1 class="text-2xl font-semibold tracking-tight text-[#171717]">
                    Konversi &amp; Penetapan
                </h1>
                <p class="mt-1 text-[13px] text-[#737373]">
                    Aset tetap dibentuk per unit fisik, consumable dicatat ke persediaan. Proses ini tidak membuat jurnal baru.
                </p>
            </div>

            <a href="{{ route('acquisitions.index') }}"
               class="inline-flex items-center h-9 px-4 rounded-md border border-[#e5e5e5] bg-[#ffffff] text-[13px] font-medium text-[#525252] hover:bg-[#f5f5f5]">
                &larr; Daftar Perolehan
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Item Aset Tetap Pending</p>
                <p class="mt-1.5 text-2xl font-mono font-semibold tabular-nums text-[#171717]">{{ $pendingFixed }}</p>
            </div>
            <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Item Consumable Pending</p>
                <p class="mt-1.5 text-2xl font-mono font-semibold tabular-nums text-[#171717]">{{ $pendingConsumable }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-[#e5e5e5] bg-[#ffffff] overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="bg-[#f5f5f5] border-b border-[#e5e5e5]">
                    <tr class="h-[40px]">
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Item</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Dokumen</th>
                        <th class="px-4 text-left text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Tipe</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Qty</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Dikonversi</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Sisa</th>
                        <th class="px-4 text-right text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Harga Satuan</th>
                        <th class="px-4 text-center text-[11px] font-semibold uppercase tracking-wider text-[#737373]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    @forelse ($items as $item)
                        <tr class="h-[52px] hover:bg-[#fafafa] transition-colors">
                            <td class="px-4">
                                <p class="font-medium text-[#171717]">{{ $item->item_name }}</p>
                                <p class="text-[11px] text-[#737373]">{{ $item->category?->category_name ?? '—' }}</p>
                            </td>
                            <td class="px-4">
                                <a href="{{ route('acquisitions.show', $item->acquisition_id) }}"
                                   class="font-mono text-[12px] text-[#432dd7] hover:underline">
                                    {{ $item->acquisition?->invoice_no ?? '—' }}
                                </a>
                                <p class="text-[11px] text-[#737373]">{{ $item->acquisition?->vendor_name }}</p>
                            </td>
                            <td class="px-4">
                                @if ($item->isFixedAsset())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#d7defd] text-[#432dd7] border border-[#a6a5fe]">Aset Tetap</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">Consumable</span>
                                @endif
                            </td>
                            <td class="px-4 text-right font-mono tabular-nums text-[#171717]">{{ $item->quantity }}</td>
                            <td class="px-4 text-right font-mono tabular-nums text-[#171717]">{{ $item->converted_qty }}</td>
                            <td class="px-4 text-right font-mono tabular-nums font-semibold text-[#432dd7]">{{ $item->remainingQty() }}</td>
                            <td class="px-4 text-right font-mono tabular-nums text-[#171717]">
                                Rp {{ number_format((float) $item->unit_cost, 2, ',', '.') }}
                            </td>
                            <td class="px-4 text-center">
                                <a href="{{ route('conversions.create', $item) }}"
                                   class="inline-flex items-center rounded-md border border-[#a6a5fe] bg-[#d7defd] px-3 py-1.5 text-[12px] font-medium text-[#0a0a0a] hover:bg-[#c6d2ff]">
                                    Konversi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-[13px] text-[#737373]">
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
