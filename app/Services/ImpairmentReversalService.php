<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\ChartOfAccount;
use App\Models\ImpairmentReversal;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ImpairmentReversalService
{
    private const ACCUMULATED_ACCOUNT_CODE = '1-2195';
    private const REVERSAL_INCOME_ACCOUNT_CODE = '4-1200';

    public function calculateHypotheticalCarryingAmount(Asset $asset): float
    {
        $asset->loadMissing('category');
        $isDepreciable = (bool) ($asset->category?->is_depreciable ?? false);
        $acquisitionCost = round((float) $asset->acquisition_cost, 2);
        $residualValue = round((float) $asset->residual_value, 2);

        if (! $isDepreciable) {
            return $acquisitionCost;
        }

        $lifeMonths = $asset->useful_life_months
            ? max(1, (int) $asset->useful_life_months)
            : max(0, (int) ($asset->category?->useful_life_years ?? 0) * 12);

        if ($lifeMonths <= 0) {
            return $acquisitionCost;
        }

        $elapsedMonths = $asset->depreciations()->withoutGlobalScopes()->count();
        if ($elapsedMonths <= 0) {
            return $acquisitionCost;
        }

        $method = $asset->depreciation_method ?? $asset->category?->depreciation_method ?? 'straight_line';

        if (in_array($method, ['declining_balance', 'double_declining'], true)) {
            $rate = 2 / ($lifeMonths / 12);
            $hypo = $acquisitionCost;
            for ($i = 0; $i < $elapsedMonths; $i++) {
                $maxDep = max(0.0, $hypo - $residualValue);
                $dep = round(min(($hypo * $rate) / 12, $maxDep), 2);
                $hypo = round($hypo - $dep, 2);
                if ($hypo <= $residualValue) {
                    return $residualValue;
                }
            }
            return $hypo;
        }

        $monthlyNormal = max(0.0, ($acquisitionCost - $residualValue) / $lifeMonths);
        $hypo = round($acquisitionCost - ($monthlyNormal * $elapsedMonths), 2);

        return max($residualValue, $hypo);
    }

    public function record(array $data, int $userId): ImpairmentReversal
    {
        return DB::transaction(function () use ($data, $userId) {
            $tenantId = auth()->user()?->tenant_id;

            if (! $tenantId) {
                throw new RuntimeException('Tenant aktif tidak terdeteksi.');
            }

            $reversalDate = Carbon::parse($data['reversal_date']);

            app(PeriodLockService::class)->ensurePeriodOpen($tenantId, $reversalDate);

            /** @var Asset $asset */
            $asset = Asset::withoutGlobalScopes()
                ->with('category')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($data['asset_id']);

            if ($asset->status !== 'active') {
                throw ValidationException::withMessages([
                    'asset_id' => "Aset {$asset->asset_code} berstatus {$asset->status}; hanya aset aktif yang dapat dibalikkan penurunan nilainya.",
                ]);
            }

            if ((float) $asset->accumulated_impairment <= 0) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Aset ini tidak memiliki saldo akumulasi penurunan nilai untuk dibalikkan.',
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
                    'fair_value_less_costs' => 'Minimal salah satu dari FVLCD atau Value in Use wajib diisi.',
                ]);
            }

            $recoverableAmount = max((float) ($fvlcd ?? 0), (float) ($viu ?? 0));
            $carryingBefore = round((float) $asset->book_value, 2);

            if ($recoverableAmount <= $carryingBefore) {
                throw ValidationException::withMessages([
                    'recoverable_amount' => 'Jumlah terpulihkan tidak melebihi nilai tercatat saat ini; tidak terdapat pembalikan rugi penurunan nilai.',
                ]);
            }

            $hypotheticalCarryingAmount = $this->calculateHypotheticalCarryingAmount($asset);
            $ceilingByDepreciation = max(0.0, round($hypotheticalCarryingAmount - $carryingBefore, 2));
            $maxAllowedReversal = min((float) $asset->accumulated_impairment, $ceilingByDepreciation);

            if ($maxAllowedReversal <= 0) {
                throw ValidationException::withMessages([
                    'recoverable_amount' => 'Nilai tercatat aset telah mencapai batas maksimum penyusutan historis seandainya tidak pernah terjadi penurunan nilai.',
                ]);
            }

            $reversalAmount = round(min($recoverableAmount - $carryingBefore, $maxAllowedReversal), 2);
            $carryingAfter = round($carryingBefore + $reversalAmount, 2);

            $accumulatedAccount = $this->account($tenantId, self::ACCUMULATED_ACCOUNT_CODE);
            $incomeAccount = $this->account($tenantId, self::REVERSAL_INCOME_ACCOUNT_CODE);

            $journal = JournalHeader::create([
                'tenant_id'        => $tenantId,
                'no_ref'           => $this->generateJournalRef($reversalDate),
                'transaction_date' => $reversalDate->toDateString(),
                'description'      => sprintf(
                    'Pembalikan penurunan nilai (PSAK 48) %s (%s)',
                    $asset->asset_name,
                    $asset->asset_code
                ),
                'source_type'      => 'impairment_reversal',
                'source_code'      => $asset->asset_code,
            ]);

            JournalDetail::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $accumulatedAccount->account_id,
                'debit'      => $reversalAmount,
                'kredit'     => 0.00,
            ]);

            JournalDetail::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $incomeAccount->account_id,
                'debit'      => 0.00,
                'kredit'     => $reversalAmount,
            ]);

            $reversal = ImpairmentReversal::create([
                'tenant_id'                    => $tenantId,
                'asset_id'                     => $asset->asset_id,
                'journal_id'                   => $journal->journal_id,
                'reversal_date'                => $reversalDate->toDateString(),
                'carrying_amount_before'       => $carryingBefore,
                'fair_value_less_costs'        => $fvlcd,
                'value_in_use'                 => $viu,
                'recoverable_amount'           => $recoverableAmount,
                'hypothetical_carrying_amount' => $hypotheticalCarryingAmount,
                'reversal_amount'              => $reversalAmount,
                'carrying_amount_after'        => $carryingAfter,
                'reason'                       => trim((string) ($data['reason'] ?? '')),
                'created_by'                   => $userId,
            ]);

            $asset->update([
                'accumulated_impairment' => round(max(0.0, (float) $asset->accumulated_impairment - $reversalAmount), 2),
                'book_value'             => $carryingAfter,
            ]);

            return $reversal;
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
        $prefix = 'REV-IMP-' . $date->format('Ym') . '-';

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $next = $lastRef ? ((int) substr($lastRef, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
