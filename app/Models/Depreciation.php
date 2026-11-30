<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Depreciation extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'depreciation_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'journal_id',
        'period',
        'depreciation_amount',
        'accumulated_depreciation',
    ];

    protected $casts = [
        'depreciation_amount'      => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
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

    public function journal(): BelongsTo
    {
        return $this->belongsTo(JournalHeader::class, 'journal_id', 'journal_id');
    }
}
