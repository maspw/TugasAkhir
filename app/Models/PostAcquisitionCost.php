<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostAcquisitionCost extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'post_acquisition_id';

    protected $fillable = [
        'tenant_id',
        'asset_id',
        'journal_id',
        'transaction_date',
        'created_by_user_id',
        'cost_type',
        'description',
        'amount',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount'           => 'decimal:2',
    ];

    /**
     * Helper sesuai Class Diagram: true jika pengeluaran dikapitalisasi (CapEx).
     */
    public function isCapitalExpenditure(): bool
    {
        return $this->cost_type === 'capex';
    }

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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'user_id');
    }
}
