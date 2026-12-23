<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $primaryKey = 'tenant_id';

    protected $fillable = [
        'company_name',
        'subdomain',
        'status',
        'depreciation_run_day',
        'depreciation_cutoff_day',
    ];

    protected $casts = [
        'status'                  => 'string',
        'depreciation_run_day'    => 'integer',
        'depreciation_cutoff_day' => 'integer',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id', 'tenant_id');
    }

    public function assetCategories(): HasMany
    {
        return $this->hasMany(AssetCategory::class, 'tenant_id', 'tenant_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'tenant_id', 'tenant_id');
    }

    public function chartOfAccounts(): HasMany
    {
        return $this->hasMany(ChartOfAccount::class, 'tenant_id', 'tenant_id');
    }

    public function journalHeaders(): HasMany
    {
        return $this->hasMany(JournalHeader::class, 'tenant_id', 'tenant_id');
    }
}
