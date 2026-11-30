<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToTenant
{
    /**
     * Boot the trait.
     * - Menerapkan Global Scope untuk mengisolasi seluruh query per tenant.
     * - Otomatis mengisi `tenant_id` saat event `creating`.
     */
    public static function bootBelongsToTenant(): void
    {
        // Global Scope: setiap query Eloquent otomatis ter-filter by tenant_id
        // Gunakan hasUser() agar tidak memicu infinite recursion saat SessionGuard::retrieveById()
        static::addGlobalScope('tenant', function (Builder $query) {
            if (auth()->hasUser() && auth()->user()->tenant_id) {
                $query->where(
                    (new static)->getTable() . '.tenant_id',
                    auth()->user()->tenant_id
                );
            }
        });

        // Otomatis isi tenant_id dari user yang sedang login saat insert
        static::creating(function ($model) {
            if (auth()->hasUser() && empty($model->tenant_id)) {
                $model->tenant_id = auth()->user()->tenant_id;
            }
        });
    }

    /**
     * Helper: Jalankan query tanpa Global Scope tenant (untuk admin super/seeder).
     */
    public static function withoutTenantScope(): Builder
    {
        return static::withoutGlobalScope('tenant');
    }
}
