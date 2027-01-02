<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingReportController extends Controller
{
    public function journals(Request $request): View|StreamedResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $type = (string) $request->query('type', 'all');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($startDate, fn ($q) => $q->whereDate('transaction_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('transaction_date', '<=', $endDate))
            ->when($type !== 'all' && $type !== '', function ($q) use ($type) {
                match ($type) {
                    'OPN' => $q->where(fn ($sub) => $sub->where('source_type', 'opening_balance')->orWhere('no_ref', 'like', 'OPN-%')),
                    'ACQ' => $q->where(fn ($sub) => $sub->where('source_type', 'acquisition')->orWhere('no_ref', 'like', 'ACQ-%')->orWhere('no_ref', 'like', 'JRN-ACQ-%')),
                    'CNV' => $q->where(fn ($sub) => $sub->where('source_type', 'conversion')->orWhere('no_ref', 'like', 'CNV-%')),
                    'PAY' => $q->where('no_ref', 'like', 'PAY-%'),
                    'CAPEX' => $q->where(fn ($sub) => $sub->where('no_ref', 'like', 'CAP-%')->orWhere('no_ref', 'like', 'CAPEX-%')),
                    'OPEX' => $q->where(fn ($sub) => $sub->where('no_ref', 'like', 'MNT-%')->orWhere('no_ref', 'like', 'OPEX-%')),
                    'DEP' => $q->where(fn ($sub) => $sub->where('no_ref', 'like', 'JRN-DEP-%')->orWhere('no_ref', 'like', 'DEP-%')),
                    'IMP' => $q->where('no_ref', 'like', 'IMP-%'),
                    'REV-IMP' => $q->where('no_ref', 'like', 'REV-IMP-%'),
                    'DISP' => $q->where('no_ref', 'like', 'DISP-%'),
                    default => null,
                };
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($sub) => $sub
                    ->where('no_ref', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"));
            });

        $matchingIds = (clone $baseQuery)->pluck('journal_id');

        $totals = JournalDetail::whereIn('journal_id', $matchingIds)
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(kredit), 0) as total_kredit')
            ->first();

        $totalDebit = round((float) ($totals->total_debit ?? 0), 2);
        $totalKredit = round((float) ($totals->total_kredit ?? 0), 2);
        $isBalanced = $totalDebit === $totalKredit;

        if ($request->query('export') === 'csv') {
            $exportJournals = (clone $baseQuery)
                ->with(['details.account'])
                ->orderByDesc('transaction_date')
                ->orderByDesc('journal_id')
                ->get();

            return $this->streamJournalsCsv($exportJournals, $totalDebit, $totalKredit);
        }

        $journals = (clone $baseQuery)
            ->with(['details.account'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('journal_id')
            ->paginate(15)
            ->withQueryString();

        return view('accounting.journals', compact(
            'journals',
            'startDate',
            'endDate',
            'type',
            'search',
            'totalDebit',
            'totalKredit',
            'isBalanced'
        ));
    }

    public function ledger(Request $request): View|StreamedResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $accounts = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->orderBy('account_code')
            ->get();

        $selectedAccountId = $request->query('account_id');
        $selectedAccount = $selectedAccountId
            ? $accounts->firstWhere('account_id', (int) $selectedAccountId)
            : ($accounts->firstWhere('account_code', '1-2110')
                ?? $accounts->firstWhere('account_code', '1-2100')
                ?? $accounts->first());

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $beginningBalance = 0.0;
        $entries = collect();
        $endingBalance = 0.0;

        if ($selectedAccount) {
            $isDebitNormal = $selectedAccount->normal_balance === 'debit';

            if ($startDate) {
                $openingAgg = JournalDetail::query()
                    ->join('journal_headers', 'journal_entries.journal_id', '=', 'journal_headers.journal_id')
                    ->where('journal_headers.tenant_id', $tenantId)
                    ->where('journal_entries.account_id', $selectedAccount->account_id)
                    ->whereDate('journal_headers.transaction_date', '<', $startDate)
                    ->selectRaw('COALESCE(SUM(journal_entries.debit), 0) as sum_debit, COALESCE(SUM(journal_entries.kredit), 0) as sum_kredit')
                    ->first();

                $sumDebit = (float) ($openingAgg->sum_debit ?? 0);
                $sumKredit = (float) ($openingAgg->sum_kredit ?? 0);
                $beginningBalance = $isDebitNormal
                    ? round($sumDebit - $sumKredit, 2)
                    : round($sumKredit - $sumDebit, 2);
            }

            $rows = JournalDetail::query()
                ->join('journal_headers', 'journal_entries.journal_id', '=', 'journal_headers.journal_id')
                ->where('journal_headers.tenant_id', $tenantId)
                ->where('journal_entries.account_id', $selectedAccount->account_id)
                ->when($startDate, fn ($q) => $q->whereDate('journal_headers.transaction_date', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->whereDate('journal_headers.transaction_date', '<=', $endDate))
                ->orderBy('journal_headers.transaction_date')
                ->orderBy('journal_headers.journal_id')
                ->orderBy('journal_entries.journal_detail_id')
                ->get([
                    'journal_headers.journal_id',
                    'journal_headers.no_ref',
                    'journal_headers.transaction_date',
                    'journal_headers.description',
                    'journal_entries.debit',
                    'journal_entries.kredit',
                ]);

            $running = $beginningBalance;
            $entries = $rows->map(function ($row) use (&$running, $isDebitNormal) {
                $debit = round((float) $row->debit, 2);
                $kredit = round((float) $row->kredit, 2);
                $running = $isDebitNormal
                    ? round($running + $debit - $kredit, 2)
                    : round($running + $kredit - $debit, 2);

                return [
                    'transaction_date' => $row->transaction_date,
                    'no_ref'           => $row->no_ref,
                    'description'      => $row->description,
                    'debit'            => $debit,
                    'kredit'           => $kredit,
                    'running_balance'  => $running,
                ];
            });

            $endingBalance = $running;
        }

        if ($request->query('export') === 'csv' && $selectedAccount) {
            return $this->streamLedgerCsv($selectedAccount, $beginningBalance, $entries, $endingBalance);
        }

        return view('accounting.ledger', compact(
            'accounts',
            'selectedAccount',
            'startDate',
            'endDate',
            'beginningBalance',
            'entries',
            'endingBalance'
        ));
    }

    private function streamJournalsCsv($journals, float $totalDebit, float $totalKredit): StreamedResponse
    {
        return response()->streamDownload(function () use ($journals, $totalDebit, $totalKredit) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal', 'No. Jurnal', 'Kode Akun', 'Nama Akun', 'Keterangan', 'Debit (Rp)', 'Kredit (Rp)']);

            foreach ($journals as $journal) {
                foreach ($journal->details as $detail) {
                    fputcsv($handle, [
                        $journal->transaction_date?->format('Y-m-d'),
                        $journal->no_ref,
                        $detail->account?->account_code,
                        $detail->account?->account_name,
                        $journal->description,
                        number_format((float) $detail->debit, 2, '.', ''),
                        number_format((float) $detail->kredit, 2, '.', ''),
                    ]);
                }
            }

            fputcsv($handle, ['', '', '', '', 'TOTAL', number_format($totalDebit, 2, '.', ''), number_format($totalKredit, 2, '.', '')]);
            fclose($handle);
        }, 'jurnal-umum-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function streamLedgerCsv(ChartOfAccount $account, float $beginningBalance, $entries, float $endingBalance): StreamedResponse
    {
        return response()->streamDownload(function () use ($account, $beginningBalance, $entries, $endingBalance) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Buku Besar', $account->account_code . ' - ' . $account->account_name]);
            fputcsv($handle, ['Tanggal', 'No. Jurnal', 'Keterangan', 'Debit (Rp)', 'Kredit (Rp)', 'Saldo Berjalan (Rp)']);
            fputcsv($handle, ['', '', 'Saldo Awal', '', '', number_format($beginningBalance, 2, '.', '')]);

            foreach ($entries as $row) {
                fputcsv($handle, [
                    $row['transaction_date'],
                    $row['no_ref'],
                    $row['description'],
                    number_format($row['debit'], 2, '.', ''),
                    number_format($row['kredit'], 2, '.', ''),
                    number_format($row['running_balance'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, ['', '', 'Saldo Akhir', '', '', number_format($endingBalance, 2, '.', '')]);
            fclose($handle);
        }, 'buku-besar-' . $account->account_code . '-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
