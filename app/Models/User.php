<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use BelongsToTenant, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_STAFF_ASET = 'staff_aset';
    public const ROLE_TEKNISI = 'teknisi';
    public const ROLE_PIMPINAN = 'pimpinan';

    /**
     * Role yang diizinkan pada Use Case "Kelola User & Role".
     */
    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_STAFF_ASET,
        self::ROLE_TEKNISI,
        self::ROLE_PIMPINAN,
    ];

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'tenant_id',
        'username',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password'  => 'hashed',
        'is_active' => 'boolean',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    // ─── Relasi ───────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function postAcquisitionCosts(): HasMany
    {
        return $this->hasMany(PostAcquisitionCost::class, 'created_by_user_id', 'user_id');
    }

    public function impairments(): HasMany
    {
        return $this->hasMany(Impairment::class, 'assessed_by_user_id', 'user_id');
    }
}
