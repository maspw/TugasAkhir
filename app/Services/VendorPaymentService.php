<?php

namespace App\Services;

use App\Models\Acquisition;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use App\Models\VendorPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class VendorPaymentService
{
    private const DEBT_ACCOUNT = '2-1100'; // Utang Usaha
    private const CASH_ACCOUNT = '1-1100'; // Kas / Bank

    public function record(array $data): VendorPayment
    {
        return DB::transaction(function () use ($data) {
            $tenantId = auth()->user()?->tenant_id;

            if (! $tenantId) {
                throw new RuntimeException('Tenant aktif tidak terdeteksi. Silakan login ulang.');
            }

            $amountCents = (int) round((float) $data['amount'] * 100);

            if ($amountCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
                ]);
            }

            /** @var Acquisition $acquisition */
            $acquisition = Acquisition::query()
                ->where('tenant_id', $tenantId)
                ->whereKey($data['acquisition_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($acquisition->source_type !== Acquisition::SOURCE_CREDIT) {
                throw ValidationException::withMessages([
                    'acquisition_id' => 'Hanya faktur perolehan kredit yang dapat dibayar. Faktur cash, hibah, dan sumbangan tidak memiliki utang usaha.',
                ]);
            }

            if ($acquisition->payment_status === Acquisition::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'acquisition_id' => 'Faktur ini sudah lunas dan tidak dapat dibayar lagi.',
                ]);
            }

            $totalCents = (int) round((float) $acquisition->total_amount * 100);
            $paidCents = (int) round((float) VendorPayment::query()
                ->where('tenant_id', $tenantId)
                ->where('acquisition_id', $acquisition->acquisition_id)
                ->sum('amount') * 100);

            $remainingCents = $totalCents - $paidCents;

            if ($amountCents > $remainingCents) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa utang (Rp ' .
                        number_format($remainingCents / 100, 2, ',', '.') . ').',
                ]);
            }

            $debtAccount = $this->account(self::DEBT_ACCOUNT);
            $cashAccount = $this->account(self::CASH_ACCOUNT);
            $paymentDate = Carbon::parse($data['payment_date']);

            app(PeriodLockService::class)->ensurePeriodOpen($tenantId, $paymentDate);

            $journal = JournalHeader::create([
                'tenant_id'        => $tenantId,
                'no_ref'           => $this->generateJournalRef($paymentDate),
                'transaction_date' => $paymentDate->toDateString(),
                'description'      => sprintf(
                    'Pembayaran %s (Faktur %s) kepada %s',
                    $acquisition->acquisition_code ?: '-',
                    $acquisition->invoice_no ?: '-',
                    $acquisition->vendor_name
                ),
                'source_type'      => 'vendor_payment',
                'source_code'      => $acquisition->acquisition_code,
                'acquisition_id'   => $acquisition->acquisition_id,
            ]);

            JournalDetail::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $debtAccount->account_id,
                'debit'      => $amountCents / 100,
                'kredit'     => 0.00,
            ]);

            JournalDetail::create([
                'journal_id' => $journal->journal_id,
                'account_id' => $cashAccount->account_id,
                'debit'      => 0.00,
                'kredit'     => $amountCents / 100,
            ]);

            $payment = VendorPayment::create([
                'tenant_id'          => $tenantId,
                'acquisition_id'     => $acquisition->acquisition_id,
                'payment_date'       => $paymentDate->toDateString(),
                'amount'             => $amountCents / 100,
                'payment_account_id' => $cashAccount->account_id,
                'journal_id'         => $journal->journal_id,
            ]);

            $acquisition->update([
                'payment_status' => $paidCents + $amountCents >= $totalCents
                    ? Acquisition::PAYMENT_PAID
                    : Acquisition::PAYMENT_PARTIAL,
            ]);

            return $payment->load('journal.details.account', 'acquisition', 'paymentAccount');
        });
    }

    private function account(string $code): ChartOfAccount
    {
        $account = ChartOfAccount::where('account_code', $code)->first();

        if (! $account) {
            throw new RuntimeException("Akun COA {$code} belum tersedia untuk tenant ini.");
        }

        return $account;
    }

    private function generateJournalRef(Carbon $date): string
    {
        $prefix = 'PAY-' . $date->format('Ym') . '-';

        $lastRef = JournalHeader::withoutGlobalScopes()
            ->where('no_ref', 'like', "{$prefix}%")
            ->orderByDesc('no_ref')
            ->value('no_ref');

        $nextNumber = $lastRef
            ? ((int) substr($lastRef, -4)) + 1
            : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
