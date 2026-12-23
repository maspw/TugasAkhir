<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalHeader extends Model
{
    use BelongsToTenant;

    protected $primaryKey = 'journal_id';

    protected $fillable = [
        'tenant_id',
        'no_ref',
        'transaction_date',
        'description',
        'source_type',
        'source_code',
        'acquisition_id',
        'depreciation_period',
    ];

    protected $casts = [
        'transaction_date' => 'date',
    ];

    // ─── Relasi ───────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(JournalEntry::class, 'journal_id', 'journal_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(JournalDetail::class, 'journal_id', 'journal_id');
    }

    public function sourceAcquisition(): BelongsTo
    {
        return $this->belongsTo(Acquisition::class, 'acquisition_id', 'acquisition_id');
    }

    public function acquisition(): HasMany
    {
        return $this->hasMany(Acquisition::class, 'journal_id', 'journal_id');
    }
}
