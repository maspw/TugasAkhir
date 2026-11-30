<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalvagePrediction extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'salvage_prediction_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'prediction_date',
        'predicted_salvage_value',
        'r_squared',
    ];

    protected $casts = [
        'prediction_date'         => 'date',
        'predicted_salvage_value' => 'decimal:2',
        'r_squared'               => 'decimal:6',
    ];

    // ─── Relasi ───────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id', 'asset_id');
    }
}
