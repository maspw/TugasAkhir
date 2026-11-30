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

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'tenant_id',
        'username',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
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
