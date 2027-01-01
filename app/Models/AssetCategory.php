<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetCategory extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'category_id';

    protected $fillable = [
        'tenant_id',
        'category_code',
        'category_name',
        'useful_life_years',
        'depreciation_method',
        'is_depreciable',
        'asset_account_code',
    ];

    protected $casts = [
        'useful_life_years' => 'integer',
        'is_depreciable'    => 'boolean',
    ];

    // ─── Relasi ───────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'category_id', 'category_id');
    }

    public function acquisitionItems(): HasMany
    {
        return $this->hasMany(AcquisitionItem::class, 'category_id', 'category_id');
    }

    /**
     * Akun COA Aset Tetap untuk kategori ini (mis. 1-2100 Peralatan dan Mesin).
     */
    public function assetAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'asset_account_code', 'account_code');
    }
}
