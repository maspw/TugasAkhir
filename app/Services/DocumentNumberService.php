<?php

namespace App\Services;

use App\Models\Acquisition;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Generate nomor referensi jurnal unik format {PREFIX}-{YYYYMM}-{XXXX}
     * di dalam transaksi dengan row-level lock (lockForUpdate).
     */
    public function nextJournalRef(string $prefix, Carbon|string $date, ?string $preferredRef = null): string
    {
        $cleanPrefix = rtrim(strtoupper(trim($prefix)), '-');
        $ym = ($date instanceof Carbon ? $date : Carbon::parse($date))->format('Ym');
        $fullPrefix = "{$cleanPrefix}-{$ym}-";

        return DB::transaction(function () use ($fullPrefix, $preferredRef): string {
            if ($preferredRef !== null && trim($preferredRef) !== '') {
                $candidatePreferred = trim($preferredRef);
                $preferredTaken = JournalHeader::withoutGlobalScopes()
                    ->where('no_ref', $candidatePreferred)
                    ->lockForUpdate()
                    ->exists();

                if (! $preferredTaken) {
                    return $candidatePreferred;
                }
            }

            $lastRef = JournalHeader::withoutGlobalScopes()
                ->where('no_ref', 'like', "{$fullPrefix}%")
                ->lockForUpdate()
                ->orderByDesc('no_ref')
                ->value('no_ref');

            $seq = ($lastRef && preg_match('/(\d+)$/', (string) $lastRef, $matches))
                ? ((int) $matches[1]) + 1
                : 1;

            do {
                $candidate = $fullPrefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $exists = JournalHeader::withoutGlobalScopes()
                    ->where('no_ref', $candidate)
                    ->lockForUpdate()
                    ->exists();
                $seq++;
            } while ($exists);

            return $candidate;
        });
    }

    /**
     * Generate kode identitas internal akuisisi unik per tenant dengan format ACQ-{YYYYMM}-{XXXX}.
     */
    public function nextAcquisitionCode(int $tenantId, Carbon|string $acquisitionDate): string
    {
        $ym = ($acquisitionDate instanceof Carbon ? $acquisitionDate : Carbon::parse($acquisitionDate))->format('Ym');
        $fullPrefix = "ACQ-{$ym}-";

        return DB::transaction(function () use ($tenantId, $fullPrefix): string {
            $lastCode = Acquisition::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('acquisition_code', 'like', "{$fullPrefix}%")
                ->lockForUpdate()
                ->orderByDesc('acquisition_code')
                ->value('acquisition_code');

            $seq = ($lastCode && preg_match('/(\d+)$/', (string) $lastCode, $matches))
                ? ((int) $matches[1]) + 1
                : 1;

            do {
                $candidate = $fullPrefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $exists = Acquisition::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('acquisition_code', $candidate)
                    ->lockForUpdate()
                    ->exists();
                $seq++;
            } while ($exists);

            return $candidate;
        });
    }

    /**
     * Generate nomor faktur/invoice otomatis per tenant dengan format INV-{YYYYMM}-{XXXX}.
     * Menggunakan orderByDesc('invoice_no') + lockForUpdate() (bukan count() + 1).
     */
    public function nextInvoiceNumber(int $tenantId, Carbon|string $acquisitionDate): string
    {
        $ym = ($acquisitionDate instanceof Carbon ? $acquisitionDate : Carbon::parse($acquisitionDate))->format('Ym');
        $fullPrefix = "INV-{$ym}-";

        return DB::transaction(function () use ($tenantId, $fullPrefix): string {
            $lastInvoice = Acquisition::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('invoice_no', 'like', "{$fullPrefix}%")
                ->lockForUpdate()
                ->orderByDesc('invoice_no')
                ->value('invoice_no');

            $seq = ($lastInvoice && preg_match('/(\d+)$/', (string) $lastInvoice, $matches))
                ? ((int) $matches[1]) + 1
                : 1;

            do {
                $candidate = $fullPrefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $exists = Acquisition::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('invoice_no', $candidate)
                    ->lockForUpdate()
                    ->exists();
                $seq++;
            } while ($exists);

            return $candidate;
        });
    }
}
