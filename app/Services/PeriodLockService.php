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
     * Pastikan tanggal transaksi tidak melebihi hari ini (now()->endOfDay()).
     *
     * @throws DomainException
     */
    public function ensureNotFutureDate(Carbon|string $date, string $fieldLabel = 'Tanggal transaksi'): void
    {
        $parsed = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);

        if ($parsed->gt(now()->endOfDay())) {
            throw new DomainException(
                sprintf('%s tidak boleh melebihi tanggal hari ini (%s).', $fieldLabel, now()->toDateString())
            );
        }
    }

    /**
     * Pastikan periode transaksi tidak berada sebelum periode penyusutan terakhir yang terkunci (strictly <).
     * Transaksi pada bulan berjalan yang sama setelah tanggal eksekusi penyusutan tetap diperbolehkan.
     *
     * @throws DomainException
     */
    public function ensurePeriodNotBeforeLocked(
        int $tenantId,
        Carbon|string $date,
        ?string $customMessage = null
    ): void {
        $targetPeriod = $date instanceof Carbon
            ? $date->format('Y-m')
            : Carbon::parse($date)->format('Y-m');

        $latestLocked = $this->getLatestLockedDepreciationPeriod($tenantId);

        if ($latestLocked !== null && $targetPeriod < $latestLocked) {
            throw new DomainException(
                $customMessage
                    ?? "Periode {$targetPeriod} berada sebelum periode penyusutan terakhir yang sudah diposting / terkunci ({$latestLocked})."
            );
        }
    }

    /**
     * Pastikan tanggal konversi tidak masuk ke dalam jendela cutoff periode penyusutan yang sudah terkunci.
     * Jika penyusutan YYYY-MM (cutoff hari ke-15) sudah diposting, konversi <= YYYY-MM-15 (termasuk bulan sebelumnya)
     * ditolak, sedangkan konversi > YYYY-MM-15 di bulan yang sama tetap diperbolehkan (mulai susut bulan berikutnya).
     *
     * @throws DomainException
     */
    public function ensureConversionDateOpen(int $tenantId, Carbon|string $conversionDate): void
    {
        $latestLocked = $this->getLatestLockedDepreciationPeriod($tenantId);

        if ($latestLocked === null) {
            return;
        }

        $lockedCutoffDate = app(DepreciationService::class)->cutoffDateForPeriod($tenantId, $latestLocked);
        $convDateStr = ($conversionDate instanceof Carbon ? $conversionDate : Carbon::parse($conversionDate))->toDateString();

        if ($convDateStr <= $lockedCutoffDate) {
            throw new DomainException(
                "Tanggal konversi ({$convDateStr}) tidak boleh masuk ke periode penyusutan yang sudah terkunci (batas cutoff periode {$latestLocked}: {$lockedCutoffDate})."
            );
        }
    }

    /**
     * Pastikan periode penyusutan belum pernah diposting ganda dan tidak mundur dari periode penyusutan sebelumnya.
     *
     * @throws ValidationException
     */
    public function ensureDepreciationPeriodAvailable(int $tenantId, string $period, string $minPeriod): void
    {
        if ($this->isDepreciationPeriodPosted($tenantId, $period) || $period < $minPeriod) {
            throw ValidationException::withMessages([
                'period' => "Periode penyusutan {$period} sudah diposting / terkunci atau tidak boleh mundur dari periode penyusutan sebelumnya.",
            ]);
        }
    }

    /**
     * Pastikan tanggal mutasi nilai buku aset (CapEx, Impairment, Reversal, Disposal)
     * tidak menyisip ke periode penyusutan yang sudah diposting / terkunci.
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
