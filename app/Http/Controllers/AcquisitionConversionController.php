<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConvertAcquisitionItemRequest;
use App\Models\AcquisitionItem;
use App\Services\AcquisitionConversionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class AcquisitionConversionController extends Controller
{
    public function __construct(
        private readonly AcquisitionConversionService $conversionService
    ) {}

    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $baseQuery = AcquisitionItem::query()
            ->join('acquisitions', 'acquisitions.acquisition_id', '=', 'acquisition_items.acquisition_id')
            ->where('acquisitions.tenant_id', $tenantId)
            ->whereColumn('acquisition_items.converted_qty', '<', 'acquisition_items.quantity');

        $pendingFixed = (clone $baseQuery)->where('acquisition_items.item_type', 'fixed_asset')->count();
        $pendingConsumable = (clone $baseQuery)->where('acquisition_items.item_type', 'consumable')->count();

        $items = $baseQuery
            ->select('acquisition_items.*')
            ->with(['acquisition', 'category'])
            ->withCount(['assets', 'consumableItems'])
            ->orderByDesc('acquisition_items.acquisition_item_id')
            ->paginate(20);

        return view('conversions.index', compact('items', 'pendingFixed', 'pendingConsumable'));
    }

    public function create(AcquisitionItem $acquisitionItem): View
    {
        $this->authorizeItem($acquisitionItem);

        abort_if($acquisitionItem->remainingQty() < 1, 404);

        $acquisitionItem->loadMissing(['acquisition', 'category']);

        $defaultMonths = $acquisitionItem->category
            ? max(1, (int) $acquisitionItem->category->useful_life_years * 12)
            : null;

        return view('conversions.create', compact('acquisitionItem', 'defaultMonths'));
    }

    public function store(
        ConvertAcquisitionItemRequest $request,
        AcquisitionItem $acquisitionItem
    ): RedirectResponse {
        $this->authorizeItem($acquisitionItem);

        try {
            $result = $this->conversionService->convert(
                $acquisitionItem->acquisition_item_id,
                $request->validated()
            );

            $message = $result['consumable']
                ? sprintf(
                    'Berhasil mencatat %d unit consumable ke persediaan. Tidak ada jurnal tambahan.',
                    $result['quantity']
                )
                : sprintf(
                    'Berhasil mengonversi %d unit menjadi aset tetap dan memposting jurnal konversi (%s).',
                    $result['quantity'],
                    $result['journal']?->no_ref ?? 'CNV'
                );

            return redirect()
                ->route('acquisitions.show', $acquisitionItem->acquisition_id)
                ->with('success', $message);
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['conversion_date' => $e->getMessage()]);
        } catch (Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                throw $e;
            }

            return back()
                ->withInput()
                ->withErrors(['system' => 'Gagal memproses konversi: ' . $e->getMessage()]);
        }
    }

    private function authorizeItem(AcquisitionItem $item): void
    {
        $tenantId = auth()->user()->tenant_id;
        $item->loadMissing('acquisition');

        abort_if(
            ! $item->acquisition || (int) $item->acquisition->tenant_id !== (int) $tenantId,
            404
        );
    }
}
