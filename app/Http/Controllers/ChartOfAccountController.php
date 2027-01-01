<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChartOfAccountController extends Controller
{
    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $accounts = ChartOfAccount::where('tenant_id', $tenantId)
            ->withExists('journalEntries as has_journal_entries')
            ->orderBy('account_code')
            ->get();

        return view('master.coa.index', compact('accounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'account_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('chart_of_accounts', 'account_code')
                    ->where('tenant_id', $tenantId),
            ],
            'account_name' => ['required', 'string', 'max:150'],
            'account_type' => ['required', 'string', 'max:100'],
            'normal_balance' => ['required', Rule::in(['debit', 'kredit'])],
        ]);

        $coa = ChartOfAccount::create([
            'tenant_id'        => $tenantId,
            'account_code'     => trim($validated['account_code']),
            'account_name'     => trim($validated['account_name']),
            'account_type'     => trim($validated['account_type']),
            'normal_balance'   => $validated['normal_balance'],
            'is_system_locked' => false,
        ]);

        if (class_exists(\App\Services\AuditLogService::class)) {
            app(\App\Services\AuditLogService::class)->record(
                'coa.created',
                $coa,
                null,
                $coa->attributesToArray()
            );
        }

        return redirect()
            ->route('master.coa.index')
            ->with('success', 'Akun COA berhasil ditambahkan.');
    }

    public function update(Request $request, ChartOfAccount $coa): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $coa->tenant_id !== (int) $tenantId, 403);

        $hasJournalEntries = $coa->journalEntries()->withoutGlobalScopes()->exists();
        $isRestricted = (bool) $coa->is_system_locked || $hasJournalEntries;

        $validated = $request->validate([
            'account_code' => [
                $isRestricted ? 'sometimes' : 'required',
                'string',
                'max:20',
                Rule::unique('chart_of_accounts', 'account_code')
                    ->where('tenant_id', $tenantId)
                    ->ignore($coa->account_id, 'account_id'),
            ],
            'account_name'   => ['required', 'string', 'max:150'],
            'account_type'   => [$isRestricted ? 'sometimes' : 'required', 'string', 'max:100'],
            'normal_balance' => [$isRestricted ? 'sometimes' : 'required', Rule::in(['debit', 'kredit'])],
        ]);

        if ($isRestricted) {
            $reason = $coa->is_system_locked
                ? 'akun inti sistem yang dikunci'
                : 'akun yang sudah memiliki transaksi jurnal';

            $lockedErrors = [];

            if (array_key_exists('account_code', $validated) && trim($validated['account_code']) !== (string) $coa->account_code) {
                $lockedErrors['account_code'] = "Kode akun tidak dapat diubah karena merupakan {$reason}.";
            }

            if (array_key_exists('account_type', $validated) && trim($validated['account_type']) !== (string) $coa->account_type) {
                $lockedErrors['account_type'] = "Tipe akun tidak dapat diubah karena merupakan {$reason}.";
            }

            if (array_key_exists('normal_balance', $validated) && $validated['normal_balance'] !== (string) $coa->normal_balance) {
                $lockedErrors['normal_balance'] = "Saldo normal tidak dapat diubah karena merupakan {$reason}.";
            }

            if ($lockedErrors !== []) {
                throw ValidationException::withMessages($lockedErrors);
            }
        }

        $oldValues = $coa->attributesToArray();

        if ($isRestricted) {
            $coa->update([
                'account_name' => trim($validated['account_name']),
            ]);
        } else {
            $coa->update([
                'account_code'   => trim($validated['account_code']),
                'account_name'   => trim($validated['account_name']),
                'account_type'   => trim($validated['account_type']),
                'normal_balance' => $validated['normal_balance'],
            ]);
        }

        if (class_exists(\App\Services\AuditLogService::class)) {
            app(\App\Services\AuditLogService::class)->record(
                'coa.updated',
                $coa,
                $oldValues,
                $coa->fresh()->attributesToArray()
            );
        }

        return redirect()
            ->route('master.coa.index')
            ->with('success', 'Akun COA berhasil diperbarui.');
    }
}
