<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalDetail extends Model
{
    protected $table = 'journal_entries';

    protected $primaryKey = 'journal_detail_id';

    protected $fillable = [
        'journal_id',
        'account_id',
        'debit',
        'kredit', // WAJIB: nama kolom 'kredit' (pakai k), bukan 'credit'
    ];

    protected $casts = [
        'debit'  => 'decimal:2',
        'kredit' => 'decimal:2',
    ];

    // ─── Relasi ───────────────────────────────────────────────

    public function journal(): BelongsTo
    {
        return $this->belongsTo(JournalHeader::class, 'journal_id', 'journal_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id', 'account_id');
    }
}
