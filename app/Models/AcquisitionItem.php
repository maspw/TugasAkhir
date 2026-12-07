<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AcquisitionItem extends Model
{
    protected $primaryKey = 'acquisition_item_id';

    protected $fillable = [
        'acquisition_id',
        'item_type',
        'item_name',
        'category_id',
        'quantity',
        'unit_cost',
        'converted_qty',
    ];

    protected $casts = [
        'quantity'      => 'integer',
        'unit_cost'     => 'decimal:2',
        'converted_qty' => 'integer',
    ];

    // ─── Relasi ───────────────────────────────────────────────

    public function acquisition(): BelongsTo
    {
        return $this->belongsTo(Acquisition::class, 'acquisition_id', 'acquisition_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'category_id', 'category_id');
    }

    public function asset(): HasOne
    {
        return $this->hasOne(Asset::class, 'acquisition_item_id', 'acquisition_item_id');
    }

    // ─── Helper ───────────────────────────────────────────────

    public function isFixedAsset(): bool
    {
        return $this->item_type === 'fixed_asset';
    }

    public function lineTotal(): float
    {
        return round((float) $this->unit_cost * (int) $this->quantity, 2);
    }
}
