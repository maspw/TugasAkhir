<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDisposal extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'disposal_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'journal_id',
        'disposal_date',
        'disposal_type',
        'proceeds_amount',
        'acquisition_cost_snapshot',
        'accumulated_depreciation_snapshot',
        'accumulated_impairment_snapshot',
        'book_value_snapshot',
        'gain_loss_amount',
        'buyer_or_recipient',
        'reference_document_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'disposal_date'                     => 'date',
        'proceeds_amount'                   => 'decimal:2',
        'acquisition_cost_snapshot'         => 'decimal:2',
        'accumulated_depreciation_snapshot' => 'decimal:2',
        'accumulated_impairment_snapshot'   => 'decimal:2',
        'book_value_snapshot'               => 'decimal:2',
        'gain_loss_amount'                  => 'decimal:2',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}
