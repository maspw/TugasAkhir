<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Acquisition extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'acquisition_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'journal_id',
        'vendor_name',
        'invoice_number',
        'payment_method',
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
