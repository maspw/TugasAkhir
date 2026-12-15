<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Impairment extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'impairment_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'journal_id',
        'assessed_by_user_id',
        'assessment_date',
        'carrying_amount',
        'fair_value_less_costs',
        'value_in_use',
        'recoverable_amount',
        'impairment_loss',
        'carrying_amount_after',
        'reason',
    ];

    protected $casts = [
        'assessment_date'       => 'date',
        'carrying_amount'       => 'decimal:2',
        'fair_value_less_costs' => 'decimal:2',
        'value_in_use'          => 'decimal:2',
        'recoverable_amount'    => 'decimal:2',
        'impairment_loss'       => 'decimal:2',
        'carrying_amount_after' => 'decimal:2',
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

    public function assessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by_user_id', 'user_id');
    }
}
