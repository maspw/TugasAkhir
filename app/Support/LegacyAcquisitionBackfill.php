<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill bersama untuk migrasi header-detail perolehan.
 * Dipisah agar logika backfill dapat diuji tanpa menjalankan ulang migrasi.
 */
class LegacyAcquisitionBackfill
{
    /**
     * Ubah setiap baris `acquisitions` lama (masih memiliki asset_id) menjadi
     * satu `acquisition_items` fixed_asset dan hubungkan kembali asetnya.
     */
    public function backfillItemsAndLinks(): int
    {
        if (! Schema::hasTable('acquisition_items') || ! Schema::hasColumn('acquisitions', 'asset_id')) {
            return 0;
        }

        $legacyRows = DB::table('acquisitions as a')
            ->join('assets as s', 's.asset_id', '=', 'a.asset_id')
            ->leftJoin('acquisition_items as i', 'i.acquisition_id', '=', 'a.acquisition_id')
            ->whereNull('i.acquisition_item_id')
            ->select('a.acquisition_id', 's.asset_id')
            ->orderBy('a.acquisition_id')
            ->get();

        $created = 0;

        foreach ($legacyRows as $row) {
            $created += $this->backfillRow((int) $row->acquisition_id, (int) $row->asset_id);
        }

        return $created;
    }

    /**
     * Backfill satu pasangan acquisition–asset. Idempotent: baris yang sudah
     * punya item tidak diproses ulang.
     */
    public function backfillRow(int $acquisitionId, int $assetId): int
    {
        $alreadyHasItem = DB::table('acquisition_items')
            ->where('acquisition_id', $acquisitionId)
            ->exists();

        if ($alreadyHasItem) {
            return 0;
        }

        $asset = DB::table('assets')->where('asset_id', $assetId)->first();

        if (! $asset) {
            return 0;
        }

        $itemId = DB::table('acquisition_items')->insertGetId([
            'acquisition_id' => $acquisitionId,
            'item_type'      => 'fixed_asset',
            'item_name'      => $asset->asset_name,
            'category_id'    => $asset->category_id,
            'quantity'       => 1,
            'unit_cost'      => $asset->acquisition_cost,
            'converted_qty'  => 1,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        DB::table('assets')
            ->where('asset_id', $assetId)
            ->update([
                'acquisition_item_id' => $itemId,
                'updated_at'          => now(),
            ]);

        return 1;
    }
}
