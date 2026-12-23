<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\ChartOfAccount;
use App\Models\Impairment;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ImpairmentService
{
    private const EXPENSE_ACCOUNT_CODE = '5-1200';
    private const ACCUMULATED_ACCOUNT_CODE = '1-2195';

    public function record(array $data, int $userId): Impairment
    {
        return DB::transaction(function () use ($data, $userId) {
            $tenantId = auth()->user()?->tenant_id;

            if (! $tenantId) {
                throw new RuntimeException('Tenant aktif tidak terdeteksi.');
            }

            $impairmentDate = Carbon::parse($data['impairment_date']);

            app(PeriodLockService::class)->ensurePeriodOpen($tenantId, $impairmentDate);

            /** @var Asset $asset */
            $asset = Asset::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($data['asset_id']);

            if ($asset->status !== 'active') {
                throw ValidationException::withMessages([
                    'asset_id' => "Aset {$asset->asset_code} berstatus {$asset->status}; hanya aset aktif yang dapat diuji penurunan nilainya.",
                ]);
            }

            if ($impairmentDate->lt($asset->acquisition_date)) {
                throw ValidationException::withMessages([
                    'impairment_date' => 'Tanggal penilaian penurunan nilai tidak boleh sebelum tanggal perolehan aset.',
                ]);
            }

            $fvlcd = isset($data['fair_value_less_costs']) && $data['fair_value_less_costs'] !== ''
                ? round((float) $data['fair_value_less_costs'], 2)
                : null;
            $viu = isset($data['value_in_use']) && $data['value_in_use'] !== ''
                ? round((float) $data['value_in_use'], 2)
                : null;

            if ($fvlcd === null && $viu === null) {
                throw ValidationException::withMessages([
                    'fair_value_less_costs' => 'Minimal salah satu dari Nilai Wajar Dikurangi Biaya Pelepasan (FVLCD) atau Nilai Pakai (VIU) wajib diisi.',
                ]);
            }

            $recoverableAmount = max((float) ($fvlcd ?? 0), (float) ($viu ?? 0));
            $carryingBefore = round((float) $asset->book_value, 2);
            $residualValue = round((float) $asset->residual_value, 2);

            if ($recoverableAmount >= $carryingBefore) {
                throw ValidationException::withMessages([
                    'recoverable_amount' => 'Jumlah terpulihkan lebih besar atau sama dengan nilai tercatat; tidak terjadi penurunan nilai aset.',
                ]);
            }

            if ($recoverableAmount < $residualValue) {
                $recoverableAmount = $residualValue;
            }

            $loss = round($carryingBefore - $recoverableAmount, 2);

            if ($loss <= 0) {
                throw ValidationException::withMessages([
                    'recoverable_amount' => 'Rugi penurunan nilai harus lebih besar dari Rp 0.',
                ]);
            }

            $expenseAccount = $this->account($tenantId, self::EXPENSE_ACCOUNT_CODE);
            $accumulatedAccount = $this->account($tenantId, self::ACCUMULATED_ACCOUNT_CODE);

            $journal = JournalHeader::create([
                'tenant_id'        => $tenantId,
                'no_ref'           => $this->generateJournalRef($impairmentDate),
                'transaction_date' => $impairmentDate->toDateString(),
                'description'      => sprintf(
                    'Penurunan nilai (PSAK 48) %s (%s)',
                    $asset->asset_name,
                    $asset->asset_code
                ),
                'source_type'      => 'impairment',
                'source_code'      => $asset->asset_code,
            ]);

            JournalDetail::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $expenseAccount->account_id,
                'debit'      => $loss,
                'kredit'     => 0.00,
            ]);

            JournalDetail::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $accumulatedAccount->account_id,
                'debit'      => 0.00,
                'kredit'     => $loss,
            ]);

            $impairment = Impairment::create([
                'tenant_id'             => $tenantId,
                'asset_id'              => $asset->asset_id,
                'journal_id'            => $journal->journal_id,
                'assessed_by_user_id'   => $userId,
                'assessment_date'       => $impairmentDate->toDateString(),
                'carrying_amount'       => $carryingBefore,
                'fair_value_less_costs' => $fvlcd,
                'value_in_use'          => $viu,
                'recoverable_amount'    => $recoverableAmount,
                'impairment_loss'       => $loss,
                'carrying_amount_after' => $recoverableAmount,
                'reason'                => trim((string) ($data['reason'] ?? '')),
            ]);

            $newAccumulatedImpairment = round((float) $asset->accumulated_impairment + $loss, 2);
            $newStatus = $recoverableAmount <= $residualValue ? 'fully_depreciated' : 'active';

            $asset->update([
                'accumulated_impairment' => $newAccumulatedImpairment,
                'book_value'             => $recoverableAmount,
                'status'                 => $newStatus,
            ]);

            return $impairment;
        });
    }

    private function account(int $tenantId, string $code): ChartOfAccount
    {
        return ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('account_code', $code)
            ->firstOrFail();
    }

    private function generateJournalRef(Carbon $date): string
    {
        $prefix = 'IMP-' . $date->format('Ym') . '-';

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $next = $lastRef ? ((int) substr($lastRef, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
