<?php

namespace App\Services;

use App\Models\Depreciation;
use Carbon\Carbon;
use DomainException;

class PeriodLockService
{
    /**
     * Ambil periode tutup buku terakhir (YYYY-MM) yang sudah memiliki posting penyusutan.
     */
    public function getLatestClosedPeriod(int $tenantId): ?string
    {
        $latest = Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->max('period');

        return $latest ?: null;
    }

    /**
     * Pastikan periode (YYYY-MM) dari tanggal transaksi masih terbuka (belum ditutup penyusutan).
     *
     * @throws DomainException
     */
    public function ensurePeriodOpen(int $tenantId, Carbon|string $date): void
    {
        $targetPeriod = $date instanceof Carbon
            ? $date->format('Y-m')
            : Carbon::parse($date)->format('Y-m');

        $latestClosedPeriod = $this->getLatestClosedPeriod($tenantId);

        if ($latestClosedPeriod !== null && $targetPeriod <= $latestClosedPeriod) {
            throw new DomainException(
                "Periode {$targetPeriod} sudah ditutup (tutup buku terakhir: {$latestClosedPeriod}). Transaksi tidak dapat dicatat pada periode tertutup."
            );
        }
    }
}
