<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChartOfAccountController extends Controller
{
    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $accounts = ChartOfAccount::where('tenant_id', $tenantId)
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

        ChartOfAccount::create([
            'tenant_id' => $tenantId,
            'account_code' => trim($validated['account_code']),
            'account_name' => trim($validated['account_name']),
            'account_type' => trim($validated['account_type']),
            'normal_balance' => $validated['normal_balance'],
        ]);

        return redirect()
            ->route('master.coa.index')
            ->with('success', 'Akun COA berhasil ditambahkan.');
    }

    public function update(Request $request, ChartOfAccount $coa): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;
        abort_if((int) $coa->tenant_id !== (int) $tenantId, 403);

        $validated = $request->validate([
            'account_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('chart_of_accounts', 'account_code')
                    ->where('tenant_id', $tenantId)
                    ->ignore($coa->account_id, 'account_id'),
            ],
            'account_name' => ['required', 'string', 'max:150'],
            'account_type' => ['required', 'string', 'max:100'],
            'normal_balance' => ['required', Rule::in(['debit', 'kredit'])],
        ]);

        $coa->update([
            'account_code' => trim($validated['account_code']),
            'account_name' => trim($validated['account_name']),
            'account_type' => trim($validated['account_type']),
            'normal_balance' => $validated['normal_balance'],
        ]);

        return redirect()
            ->route('master.coa.index')
            ->with('success', 'Akun COA berhasil diperbarui.');
    }
}
