<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplacementRecommendation extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'replacement_recommendation_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'forecast_year',
        'estimated_salvage_value',
        'eac_value',
        'recommendation',
    ];

    protected $casts = [
        'estimated_salvage_value' => 'decimal:2',
        'eac_value'               => 'decimal:2',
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
