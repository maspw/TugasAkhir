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
        'analysis_date',
        'discount_rate',
        'defender_current_value',
        'defender_terminal_salvage',
        'defender_remaining_years',
        'defender_annual_opex',
        'defender_eac',
        'challenger_name',
        'challenger_cost',
        'challenger_salvage',
        'challenger_life_years',
        'challenger_annual_opex',
        'challenger_eac',
        'annual_savings',
        'recommendation_status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'analysis_date'             => 'date',
        'discount_rate'             => 'decimal:4',
        'estimated_salvage_value'   => 'decimal:2',
        'eac_value'                 => 'decimal:2',
        'defender_current_value'    => 'decimal:2',
        'defender_terminal_salvage' => 'decimal:2',
        'defender_remaining_years'  => 'integer',
        'defender_annual_opex'      => 'decimal:2',
        'defender_eac'              => 'decimal:2',
        'challenger_cost'           => 'decimal:2',
        'challenger_salvage'        => 'decimal:2',
        'challenger_life_years'     => 'integer',
        'challenger_annual_opex'    => 'decimal:2',
        'challenger_eac'            => 'decimal:2',
        'annual_savings'            => 'decimal:2',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}
