<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use RuntimeException;

class Asset extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'asset_id';

    protected $fillable = [
        'tenant_id',
        'category_id',
        'acquisition_item_id',
        'asset_code',
        'asset_name',
        'acquisition_date',
        'conversion_date',
        'acquisition_cost',
        'book_value',
        'accumulated_depreciation',
        'accumulated_impairment',
        'residual_value',
        'initial_elapsed_months',
        'depreciation_method',
        'status',
    ];

    protected $casts = [
        'acquisition_date'         => 'date',
        'conversion_date'          => 'date',
        'acquisition_cost'         => 'decimal:2',
        'book_value'            => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'accumulated_impairment' => 'decimal:2',
        'residual_value'        => 'decimal:2',
        'useful_life_months'    => 'integer',
        'initial_elapsed_months' => 'integer',
        'useful_life_locked'    => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Asset $asset) {
            if (empty($asset->conversion_date) && ! empty($asset->acquisition_date)) {
                $asset->conversion_date = $asset->acquisition_date;
            }
        });

        // Umur ekonomis ditetapkan sekali saat konversi; edit master tidak boleh mengubahnya.
        static::updating(function (Asset $asset) {
            if ($asset->useful_life_locked && $asset->isDirty('useful_life_months')) {
                throw new RuntimeException(
                    "Umur ekonomis aset {$asset->asset_code} terkunci setelah penetapan konversi."
                );
            }
        });
    }

    // ─── Relasi ───────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'category_id', 'category_id');
    }

    public function acquisitionItem(): BelongsTo
    {
        return $this->belongsTo(AcquisitionItem::class, 'acquisition_item_id', 'acquisition_item_id');
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(Depreciation::class, 'asset_id', 'asset_id');
    }

    public function postAcquisitionCosts(): HasMany
    {
        return $this->hasMany(PostAcquisitionCost::class, 'asset_id', 'asset_id');
    }

    public function impairments(): HasMany
    {
        return $this->hasMany(Impairment::class, 'asset_id', 'asset_id');
    }

    public function disposal(): HasOne
    {
        return $this->hasOne(AssetDisposal::class, 'asset_id', 'asset_id');
    }

    public function salvagePredictions(): HasMany
    {
        return $this->hasMany(SalvagePrediction::class, 'asset_id', 'asset_id');
    }

    public function replacementRecommendations(): HasMany
    {
        return $this->hasMany(ReplacementRecommendation::class, 'asset_id', 'asset_id');
    }
}
