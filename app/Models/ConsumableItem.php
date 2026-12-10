<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumableItem extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'consumable_id';

    protected $fillable = [
        'tenant_id',
        'acquisition_item_id',
        'name',
        'quantity',
        'unit_cost',
    ];

    protected $casts = [
        'quantity'  => 'integer',
        'unit_cost' => 'decimal:2',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function acquisitionItem(): BelongsTo
    {
        return $this->belongsTo(AcquisitionItem::class, 'acquisition_item_id', 'acquisition_item_id');
    }
}
