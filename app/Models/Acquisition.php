<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Acquisition extends Model
{
    use BelongsToTenant;

    public const SOURCE_CASH = 'cash';
    public const SOURCE_CREDIT = 'credit';
    public const SOURCE_GRANT = 'grant';
    public const SOURCE_GIFT = 'gift';
    public const SOURCES = [self::SOURCE_CASH, self::SOURCE_CREDIT, self::SOURCE_GRANT, self::SOURCE_GIFT];

    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PARTIAL = 'partial';
    public const PAYMENT_NOT_APPLICABLE = 'not_applicable';

    protected $primaryKey = 'acquisition_id';

    protected $fillable = [
        'tenant_id',
        'journal_id',
        'acquisition_code',
        'source_type',
        'invoice_no',
        'vendor_name',
        'acquisition_date',
        'total_amount',
        'payment_status',
        'valuation_basis',
        'valuation_reference',
        'reference_document_no',
    ];

    protected $casts = [
        'acquisition_date' => 'date',
        'total_amount'     => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Acquisition $acquisition) {
            if (empty($acquisition->acquisition_code)) {
                $ym = $acquisition->acquisition_date
                    ? \Illuminate\Support\Carbon::parse($acquisition->acquisition_date)->format('Ym')
                    : now()->format('Ym');
                $prefix = "ACQ-{$ym}-";
                $seq = static::withoutGlobalScopes()
                    ->where('tenant_id', $acquisition->tenant_id)
                    ->where('acquisition_code', 'like', "{$prefix}%")
                    ->count() + 1;

                do {
                    $code = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                    $exists = static::withoutGlobalScopes()
                        ->where('tenant_id', $acquisition->tenant_id)
                        ->where('acquisition_code', $code)
                        ->exists();
                    $seq++;
                } while ($exists);

                $acquisition->acquisition_code = $code;
            }
        });
    }

    // ─── Relasi ───────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AcquisitionItem::class, 'acquisition_id', 'acquisition_id');
    }

    public function assets(): HasManyThrough
    {
        return $this->hasManyThrough(
            Asset::class,
            AcquisitionItem::class,
            'acquisition_id',
            'acquisition_item_id',
            'acquisition_id',
            'acquisition_item_id'
        );
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(JournalHeader::class, 'journal_id', 'journal_id');
    }

    public function journals(): HasMany
    {
        return $this->hasMany(JournalHeader::class, 'acquisition_id', 'acquisition_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(VendorPayment::class, 'acquisition_id', 'acquisition_id');
    }
}
