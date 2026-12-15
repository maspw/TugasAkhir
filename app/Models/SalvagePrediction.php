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
        'age_months_projected',
        'acquisition_cost_input',
        'cumulative_opex_input',
        'net_impairment_input',
        'predicted_salvage_value',
        'r_squared',
        'rmse',
        'sample_size',
        'model_source',
        'coefficients_json',
        'created_by',
    ];

    protected $casts = [
        'prediction_date'         => 'date',
        'age_months_projected'    => 'integer',
        'acquisition_cost_input'  => 'decimal:2',
        'cumulative_opex_input'   => 'decimal:2',
        'net_impairment_input'    => 'decimal:2',
        'predicted_salvage_value' => 'decimal:2',
        'r_squared'               => 'decimal:4',
        'rmse'                    => 'decimal:2',
        'sample_size'             => 'integer',
        'coefficients_json'       => 'array',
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
