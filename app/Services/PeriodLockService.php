<?php

namespace App\Services;

use App\Models\Depreciation;
use Carbon\Carbon;
use DomainException;
use Illuminate\Validation\ValidationException;

class PeriodLockService
{
    /**
     * Ambil periode penyusutan terakhir (YYYY-MM) yang sudah diposting / terkunci.
     */
    public function getLatestLockedDepreciationPeriod(int $tenantId): ?string
    {
        $latest = Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->max('period');

        return $latest ?: null;
    }

    /**
     * Alias kompatibilitas untuk membaca periode penyusutan terakhir yang sudah diposting.
     */
    public function getLatestClosedPeriod(int $tenantId): ?string
    {
        return $this->getLatestLockedDepreciationPeriod($tenantId);
    }

    /**
     * Cek apakah suatu periode penyusutan (YYYY-MM) sudah pernah diposting untuk tenant terkait.
     */
    public function isDepreciationPeriodPosted(int $tenantId, string $period): bool
    {
        return Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('period', $period)
            ->exists();
    }

    /**
     * Pastikan periode penyusutan tidak berada di masa depan, belum pernah diposting ganda,
     * dan berjalan berurutan (strict sequential) setelah riwayat penyusutan pertama terbentuk.
     *
     * @throws ValidationException
     */
    public function ensureDepreciationPeriodAvailable(int $tenantId, string $period, string $minPeriod): void
    {
        $currentPeriod = now()->format('Y-m');

        if ($period > $currentPeriod) {
            throw ValidationException::withMessages([
                'period' => "Periode penyusutan {$period} berada di masa depan dan belum dapat diposting.",
            ]);
        }

        if ($this->getLatestLockedDepreciationPeriod($tenantId) !== null) {
            if ($period !== $minPeriod) {
                throw ValidationException::withMessages([
                    'period' => "Periode penyusutan harus berurutan. Periode berikutnya yang wajib diposting adalah {$minPeriod}.",
                ]);
            }

            return;
        }

        if ($this->isDepreciationPeriodPosted($tenantId, $period) || $period < $minPeriod) {
            throw ValidationException::withMessages([
                'period' => "Periode penyusutan {$period} sudah diposting / terkunci atau tidak boleh mundur dari periode awal aset ({$minPeriod}).",
            ]);
        }
    }

    /**
     * Pastikan tanggal mutasi nilai buku aset (CapEx, Impairment, Reversal, Disposal)
     * tidak menyisip ke periode penyusutan yang sudah diposting / terkunci.
     * (Pencatatan akuisisi baru TIDAK memanggil method ini).
     *
     * @throws DomainException
     */
    public function ensurePeriodOpen(int $tenantId, Carbon|string $date): void
    {
        $targetPeriod = $date instanceof Carbon
            ? $date->format('Y-m')
            : Carbon::parse($date)->format('Y-m');

        $latestLockedPeriod = $this->getLatestLockedDepreciationPeriod($tenantId);

        if ($latestLockedPeriod !== null && $targetPeriod <= $latestLockedPeriod) {
            throw new DomainException(
                "Periode {$targetPeriod} merupakan periode penyusutan yang sudah diposting / terkunci (periode terakhir: {$latestLockedPeriod})."
            );
        }
    }
}
