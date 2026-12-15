<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImpairmentReversal extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'reversal_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'journal_id',
        'reversal_date',
        'carrying_amount_before',
        'fair_value_less_costs',
        'value_in_use',
        'recoverable_amount',
        'hypothetical_carrying_amount',
        'reversal_amount',
        'carrying_amount_after',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'reversal_date'                => 'date',
        'carrying_amount_before'       => 'decimal:2',
        'fair_value_less_costs'        => 'decimal:2',
        'value_in_use'                 => 'decimal:2',
        'recoverable_amount'           => 'decimal:2',
        'hypothetical_carrying_amount' => 'decimal:2',
        'reversal_amount'              => 'decimal:2',
        'carrying_amount_after'        => 'decimal:2',
    ];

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
