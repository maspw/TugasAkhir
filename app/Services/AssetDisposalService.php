<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AssetDisposalService
{
    private const CASH_ACCOUNT_CODE = '1-1100';
    private const ACCUMULATED_DEP_CODE = '1-2190';
    private const ACCUMULATED_IMP_CODE = '1-2195';
    private const GAIN_ACCOUNT_CODE = '4-1100';
    private const LOSS_ACCOUNT_CODE = '5-1300';
    private const DEFAULT_ASSET_CODE = '1-2100';

    public function record(array $data, int $userId): AssetDisposal
    {
        return DB::transaction(function () use ($data, $userId) {
            $tenantId = auth()->user()?->tenant_id;

            if (! $tenantId) {
                throw new RuntimeException('Tenant aktif tidak terdeteksi.');
            }

            $disposalDate = Carbon::parse($data['disposal_date']);
            app(PeriodLockService::class)->ensurePeriodOpen($tenantId, $disposalDate);

            /** @var Asset $asset */
            $asset = Asset::withoutGlobalScopes()
                ->with('category')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($data['asset_id']);

            if ($asset->status === 'disposed') {
                throw ValidationException::withMessages([
                    'asset_id' => "Aset {$asset->asset_code} sudah berstatus disposed.",
                ]);
            }

            if ($disposalDate->lt($asset->acquisition_date)) {
                throw ValidationException::withMessages([
                    'disposal_date' => 'Tanggal pelepasan tidak boleh sebelum tanggal perolehan aset.',
                ]);
            }

            $lastDepPeriod = $asset->depreciations()->withoutGlobalScopes()->max('period');
            if ($lastDepPeriod && $disposalDate->format('Y-m') < $lastDepPeriod) {
                throw ValidationException::withMessages([
                    'disposal_date' => "Tanggal pelepasan tidak boleh mendahului periode penyusutan terakhir aset ({$lastDepPeriod}).",
                ]);
            }

            $disposalType = (string) $data['disposal_type'];
            $proceedsAmount = $disposalType === 'write_off'
                ? 0.0
                : round((float) ($data['proceeds_amount'] ?? 0), 2);

            if ($disposalType === 'sale' && $proceedsAmount <= 0) {
                throw ValidationException::withMessages([
                    'proceeds_amount' => 'Harga jual wajib lebih besar dari Rp 0 untuk pelepasan penjualan (sale).',
                ]);
            }

            $cost = round((float) $asset->acquisition_cost, 2);
            $accImp = round((float) $asset->accumulated_impairment, 2);
            $nbv = round((float) $asset->book_value, 2);
            $accDep = round((float) $asset->depreciations()->withoutGlobalScopes()->sum('depreciation_amount'), 2);
            if ($accDep <= 0 && ($cost - $nbv - $accImp) > 0) {
                $accDep = max(0.0, round($cost - $nbv - $accImp, 2));
            }

            $gainLoss = round($proceedsAmount - $nbv, 2);

            $entries = [];
            if ($proceedsAmount > 0) {
                $entries[] = [
                    'account_id' => $this->account($tenantId, self::CASH_ACCOUNT_CODE)->account_id,
                    'debit'      => $proceedsAmount,
                    'kredit'     => 0.00,
                ];
            }
            if ($accDep > 0) {
                $entries[] = [
                    'account_id' => $this->account($tenantId, self::ACCUMULATED_DEP_CODE)->account_id,
                    'debit'      => $accDep,
                    'kredit'     => 0.00,
                ];
            }
            if ($accImp > 0) {
                $entries[] = [
                    'account_id' => $this->account($tenantId, self::ACCUMULATED_IMP_CODE)->account_id,
                    'debit'      => $accImp,
                    'kredit'     => 0.00,
                ];
            }

            $assetAccountCode = $asset->category?->asset_account_code ?: self::DEFAULT_ASSET_CODE;
            if ($cost > 0) {
                $entries[] = [
                    'account_id' => $this->account($tenantId, $assetAccountCode)->account_id,
                    'debit'      => 0.00,
                    'kredit'     => $cost,
                ];
            }

            if ($gainLoss > 0) {
                $entries[] = [
                    'account_id' => $this->account($tenantId, self::GAIN_ACCOUNT_CODE)->account_id,
                    'debit'      => 0.00,
                    'kredit'     => $gainLoss,
                ];
            } elseif ($gainLoss < 0) {
                $entries[] = [
                    'account_id' => $this->account($tenantId, self::LOSS_ACCOUNT_CODE)->account_id,
                    'debit'      => abs($gainLoss),
                    'kredit'     => 0.00,
                ];
            }

            $totalDebit = round(array_sum(array_column($entries, 'debit')), 2);
            $totalCredit = round(array_sum(array_column($entries, 'kredit')), 2);

            if ($totalDebit !== $totalCredit) {
                throw new RuntimeException(
                    "Jurnal pelepasan tidak seimbang (Debit {$totalDebit} vs Kredit {$totalCredit})."
                );
            }

            $journal = JournalHeader::create([
                'tenant_id'        => $tenantId,
                'no_ref'           => $this->generateJournalRef($disposalDate),
                'transaction_date' => $disposalDate->toDateString(),
                'description'      => sprintf(
                    'Pelepasan aset (%s) %s (%s)',
                    strtoupper($disposalType),
                    $asset->asset_name,
                    $asset->asset_code
                ),
                'source_type'      => 'disposal',
                'source_code'      => $asset->asset_code,
            ]);

            foreach ($entries as $entry) {
                JournalDetail::create([
                    'journal_id' => $journal->journal_id,
                    'account_id' => $entry['account_id'],
                    'debit'      => $entry['debit'],
                    'kredit'     => $entry['kredit'],
                ]);
            }

            $disposal = AssetDisposal::create([
                'tenant_id'                         => $tenantId,
                'asset_id'                          => $asset->asset_id,
                'journal_id'                        => $journal->journal_id,
                'disposal_date'                     => $disposalDate->toDateString(),
                'disposal_type'                     => $disposalType,
                'proceeds_amount'                   => $proceedsAmount,
                'acquisition_cost_snapshot'         => $cost,
                'accumulated_depreciation_snapshot' => $accDep,
                'accumulated_impairment_snapshot'   => $accImp,
                'book_value_snapshot'               => $nbv,
                'gain_loss_amount'                  => $gainLoss,
                'buyer_or_recipient'                => $data['buyer_or_recipient'] ?? null,
                'reference_document_no'             => $data['reference_document_no'] ?? null,
                'notes'                             => trim((string) ($data['notes'] ?? '')),
                'created_by'                        => $userId,
            ]);

            $asset->update([
                'status'     => 'disposed',
                'book_value' => 0.00,
            ]);

            return $disposal;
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
        $prefix = 'DISP-' . $date->format('Ym') . '-';

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $next = $lastRef ? ((int) substr($lastRef, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
