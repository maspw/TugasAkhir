<?php

namespace App\Services;

use App\Models\AcquisitionItem;
use App\Models\Asset;
use App\Models\ConsumableItem;
use App\Models\JournalEntry;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AcquisitionConversionService
{
    public const CONDITION_NEW  = 'new';
    public const CONDITION_USED = 'used';

    public function __construct(
        private readonly AcquisitionService $acquisitionService
    ) {}

    /**
     * Konversi/penetapan unit dari satu baris acquisition_items.
     * - fixed_asset: membentuk unit Asset dengan conversion_date & Jurnal Tahap 2 (CNV-YYYYMM-XXXX):
     *   Debit Akun Aset Tetap Kategori (1-21xx) / Kredit Aset Tetap Belum Dikonversi (1-2105).
     * - consumable: mencatat unit persediaan tanpa jurnal tambahan (sudah di 1-14xx saat akuisisi).
     *
     * @return array{assets: Collection<int, Asset>, consumable: ?ConsumableItem, journal: ?JournalHeader, quantity: int}
     */
    public function convert(int $acquisitionItemId, array $data): array
    {
        return DB::transaction(function () use ($acquisitionItemId, $data) {
            $tenantId = auth()->user()?->tenant_id;

            if (! $tenantId) {
                throw new RuntimeException('Tenant aktif tidak terdeteksi. Silakan login ulang.');
            }

            /** @var AcquisitionItem $item */
            $item = AcquisitionItem::query()
                ->with(['acquisition', 'category'])
                ->whereKey($acquisitionItemId)
                ->whereHas('acquisition', fn ($query) => $query->where('tenant_id', $tenantId))
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = (int) ($data['quantity'] ?? 0);

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah unit yang dikonversi minimal 1.',
                ]);
            }

            $remaining = $item->remainingQty();

            if ($quantity > $remaining) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'Jumlah konversi melebihi sisa unit. Sisa yang dapat dikonversi: %d unit.',
                        $remaining
                    ),
                ]);
            }

            $result = $item->isFixedAsset()
                ? $this->convertFixedAsset((int) $tenantId, $item, $data, $quantity)
                : $this->convertConsumable((int) $tenantId, $item, $quantity);

            $item->converted_qty = (int) $item->converted_qty + $quantity;
            $item->save();

            return $result + ['quantity' => $quantity];
        });
    }

    private function convertFixedAsset(int $tenantId, AcquisitionItem $item, array $data, int $quantity): array
    {
        $category = $item->category;

        if (! $category) {
            throw ValidationException::withMessages([
                'quantity' => 'Kategori aset pada item perolehan tidak ditemukan.',
            ]);
        }

        $acquisition = $item->acquisition;
        $acquisitionDateObj = $acquisition->acquisition_date->copy()->startOfDay();
        $acquisitionDate = $acquisitionDateObj->toDateString();

        $rawConversionDate = $data['conversion_date'] ?? max(now()->toDateString(), $acquisitionDate);
        $conversionDateObj = Carbon::parse($rawConversionDate)->startOfDay();

        if ($conversionDateObj->lt($acquisitionDateObj)) {
            throw ValidationException::withMessages([
                'conversion_date' => 'Tanggal konversi tidak boleh lebih awal dari tanggal akuisisi (' . $acquisitionDateObj->format('d/m/Y') . ').',
            ]);
        }

        $conversionDate = $conversionDateObj->toDateString();

        $condition = (string) ($data['condition'] ?? self::CONDITION_NEW);

        if (! in_array($condition, [self::CONDITION_NEW, self::CONDITION_USED], true)) {
            throw ValidationException::withMessages([
                'condition' => 'Kondisi aset harus baru atau bekas.',
            ]);
        }

        $requestedMonths = $data['useful_life_months'] ?? null;
        $hasOverride = $requestedMonths !== null && $requestedMonths !== '';

        if ($hasOverride && $condition !== self::CONDITION_USED) {
            throw ValidationException::withMessages([
                'useful_life_months' => 'Override umur ekonomis hanya diizinkan untuk kondisi bekas.',
            ]);
        }

        $method = null;
        $months = null;
        $reason = null;

        if ((bool) $category->is_depreciable) {
            $method = $data['depreciation_method'] ?? $category->depreciation_method;

            if (! in_array($method, ['straight_line', 'declining_balance'], true)) {
                throw ValidationException::withMessages([
                    'depreciation_method' => 'Metode penyusutan wajib dipilih untuk aset yang disusutkan.',
                ]);
            }

            $months = max(1, (int) $category->useful_life_years * 12);

            if ($hasOverride) {
                $months = (int) $requestedMonths;

                if ($months < 1) {
                    throw ValidationException::withMessages([
                        'useful_life_months' => 'Umur ekonomis minimal 1 bulan.',
                    ]);
                }

                $reason = trim((string) ($data['useful_life_reason'] ?? ''));

                if ($reason === '') {
                    throw ValidationException::withMessages([
                        'useful_life_reason' => 'Alasan wajib diisi saat mengubah umur ekonomis aset bekas.',
                    ]);
                }
            }
        } elseif ($hasOverride) {
            throw ValidationException::withMessages([
                'useful_life_months' => 'Aset non-depreciable tidak memiliki umur ekonomis.',
            ]);
        }

        $unitCost = round((float) $item->unit_cost, 2);

        if ($unitCost <= 0) {
            throw new RuntimeException('Harga satuan item perolehan tidak valid.');
        }

        $assets = collect();

        for ($unit = 0; $unit < $quantity; $unit++) {
            $asset = new Asset([
                'tenant_id'                => $tenantId,
                'category_id'              => $category->category_id,
                'acquisition_item_id'      => $item->acquisition_item_id,
                'asset_code'               => $this->acquisitionService->generateAssetCode(
                    $tenantId,
                    $category,
                    $acquisitionDate
                ),
                'asset_name'               => $item->item_name,
                'acquisition_date'         => $acquisitionDate,
                'conversion_date'          => $conversionDate,
                'acquisition_cost'         => $unitCost,
                'book_value'               => $unitCost,
                'accumulated_depreciation' => 0,
                'residual_value'           => 0,
                'depreciation_method'      => $method,
                'status'                   => 'active',
            ]);

            $asset->forceFill([
                'useful_life_months'          => $months,
                'useful_life_locked'          => $months !== null,
                'useful_life_override_reason' => $reason,
            ]);

            $asset->save();
            $assets->push($asset);
        }

        // Jurnal Tahap 2 (Reklasifikasi Konversi Parsial / Penuh):
        // Debit Akun Aset Tetap Kategori (1-21xx) / Kredit Aset Tetap Belum Dikonversi (1-2105)
        $convertedTotal = round($quantity * $unitCost, 2);
        $assetAccount = $this->acquisitionService->resolveAssetAccount($category);
        $clearingAccount = $this->acquisitionService->resolveUnconvertedAssetAccount($tenantId);

        $journal = JournalHeader::create([
            'tenant_id'        => $tenantId,
            'no_ref'           => $this->generateConversionJournalRef($conversionDateObj),
            'transaction_date' => $conversionDate,
            'description'      => sprintf(
                'Konversi %d unit %s dari %s ke register aset tetap',
                $quantity,
                $item->item_name,
                $acquisition->acquisition_code
            ),
            'source_type'      => 'conversion',
            'source_code'      => $acquisition->acquisition_code,
            'acquisition_id'   => $acquisition->acquisition_id,
        ]);

        JournalEntry::create([
            'journal_id' => $journal->journal_id,
            'account_id' => $assetAccount->account_id,
            'debit'      => $convertedTotal,
            'kredit'     => 0.00,
        ]);

        JournalEntry::create([
            'journal_id' => $journal->journal_id,
            'account_id' => $clearingAccount->account_id,
            'debit'      => 0.00,
            'kredit'     => $convertedTotal,
        ]);

        return [
            'assets'     => $assets,
            'consumable' => null,
            'journal'    => $journal,
        ];
    }

    private function convertConsumable(int $tenantId, AcquisitionItem $item, int $quantity): array
    {
        $consumable = ConsumableItem::create([
            'tenant_id'           => $tenantId,
            'acquisition_item_id' => $item->acquisition_item_id,
            'name'                => $item->item_name,
            'quantity'            => $quantity,
            'unit_cost'           => round((float) $item->unit_cost, 2),
        ]);

        return [
            'assets'     => collect(),
            'consumable' => $consumable,
            'journal'    => null,
        ];
    }

    private function generateConversionJournalRef(Carbon $conversionDate): string
    {
        $prefix = 'CNV-' . $conversionDate->format('Ym') . '-';

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $nextNumber = $lastRef ? ((int) substr($lastRef, -4)) + 1 : 1;

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = JournalHeader::withoutGlobalScopes()->where('no_ref', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
