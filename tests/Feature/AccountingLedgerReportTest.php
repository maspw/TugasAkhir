<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AccountingLedgerReportTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $staffA;
    private User $pimpinanA;
    private User $teknisiA;
    private ChartOfAccount $cashA;
    private ChartOfAccount $vehicleA;
    private ChartOfAccount $accDepA;
    private ChartOfAccount $depExpA;
    private ChartOfAccount $impExpA;
    private ChartOfAccount $accImpA;
    private ChartOfAccount $vehicleB;
    private ChartOfAccount $cashB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'company_name' => 'PT Ledger Tenant A',
            'subdomain'    => 'ldg-a-' . uniqid(),
            'status'       => 'active',
        ]);
        $this->tenantB = Tenant::create([
            'company_name' => 'PT Ledger Tenant B',
            'subdomain'    => 'ldg-b-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->staffA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'staff_ldg',
            'email'     => 'staff-ldg-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $this->pimpinanA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'pimpinan_ldg',
            'email'     => 'pimpinan-ldg-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'pimpinan',
            'is_active' => true,
        ]);

        $this->teknisiA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'teknisi_ldg',
            'email'     => 'teknisi-ldg-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'teknisi',
            'is_active' => true,
        ]);

        $this->cashA = $this->makeCoa($this->tenantA->tenant_id, '1-1100', 'Kas / Bank', 'Aset Lancar', 'debit');
        $this->vehicleA = $this->makeCoa($this->tenantA->tenant_id, '1-2110', 'Aset Tetap – Kendaraan', 'Aset Tidak Lancar', 'debit');
        $this->accDepA = $this->makeCoa($this->tenantA->tenant_id, '1-2190', 'Akumulasi Penyusutan', 'Kontra-Aset', 'kredit');
        $this->accImpA = $this->makeCoa($this->tenantA->tenant_id, '1-2195', 'Akumulasi Impairment', 'Kontra-Aset', 'kredit');
        $this->depExpA = $this->makeCoa($this->tenantA->tenant_id, '5-1100', 'Beban Penyusutan', 'Beban Operasional', 'debit');
        $this->impExpA = $this->makeCoa($this->tenantA->tenant_id, '5-1200', 'Rugi Impairment', 'Beban Operasional', 'debit');

        $this->cashB = $this->makeCoa($this->tenantB->tenant_id, '1-1100', 'Kas / Bank B', 'Aset Lancar', 'debit');
        $this->vehicleB = $this->makeCoa($this->tenantB->tenant_id, '1-2110', 'Kendaraan B', 'Aset Tidak Lancar', 'debit');
    }

    public function test_general_journal_displays_balanced_entries_and_filters_by_type(): void
    {
        $this->postBalancedJournal($this->tenantA->tenant_id, 'ACQ-202610-9801', '2026-10-05', 'Perolehan Truk A', $this->vehicleA, $this->cashA, 100000000);
        $this->postBalancedJournal($this->tenantA->tenant_id, 'JRN-DEP-202610-9801', '2026-10-31', 'Penyusutan Okt', $this->depExpA, $this->accDepA, 2000000);
        $this->postBalancedJournal($this->tenantA->tenant_id, 'IMP-202611-9801', '2026-11-10', 'Impairment Truk', $this->impExpA, $this->accImpA, 5000000);
        $this->postBalancedJournal($this->tenantA->tenant_id, 'DISP-202611-9801', '2026-11-20', 'Pelepasan Truk', $this->cashA, $this->vehicleA, 100000000);

        $this->actingAs($this->staffA)
            ->get(route('accounting.journals'))
            ->assertOk()
            ->assertSee('BALANCED')
            ->assertSee('ACQ-202610-9801')
            ->assertSee('JRN-DEP-202610-9801')
            ->assertSee('IMP-202611-9801')
            ->assertSee('DISP-202611-9801');

        // Filter type = IMP hanya menampilkan IMP
        $this->actingAs($this->pimpinanA)
            ->get(route('accounting.journals', ['type' => 'IMP']))
            ->assertOk()
            ->assertSee('IMP-202611-9801')
            ->assertDontSee('ACQ-202610-9801');
    }

    public function test_general_ledger_computes_beginning_running_and_ending_balance_for_debit_and_credit_accounts(): void
    {
        // Mutasi sebelum start_date (2026-10-05) -> menjadi Saldo Awal
        $this->postBalancedJournal($this->tenantA->tenant_id, 'ACQ-202610-9101', '2026-10-05', 'Perolehan Awal', $this->vehicleA, $this->cashA, 100000000);
        $this->postBalancedJournal($this->tenantA->tenant_id, 'JRN-DEP-202610-9101', '2026-10-31', 'Susut Okt', $this->depExpA, $this->accDepA, 2000000);

        // Mutasi dalam rentang 2026-11-01 s.d. 2026-11-30
        $this->postBalancedJournal($this->tenantA->tenant_id, 'ACQ-202611-9102', '2026-11-10', 'Perolehan Tambahan', $this->vehicleA, $this->cashA, 50000000);
        $this->postBalancedJournal($this->tenantA->tenant_id, 'JRN-DEP-202611-9102', '2026-11-30', 'Susut Nov', $this->depExpA, $this->accDepA, 3000000);

        // Akun Debit (1-2110): Saldo Awal 100.000.000 + Debit 50.000.000 = Saldo Akhir 150.000.000
        $this->actingAs($this->staffA)
            ->get(route('accounting.ledger', [
                'account_id' => $this->vehicleA->account_id,
                'start_date' => '2026-11-01',
                'end_date'   => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Rp 100.000.000,00')
            ->assertSee('Rp 150.000.000,00')
            ->assertDontSee('ACQ-202610-9101');

        // Akun Kredit (1-2190 Akum. Penyusutan): Saldo Awal 2.000.000 + Kredit 3.000.000 = Saldo Akhir 5.000.000
        $this->actingAs($this->staffA)
            ->get(route('accounting.ledger', [
                'account_id' => $this->accDepA->account_id,
                'start_date' => '2026-11-01',
                'end_date'   => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Rp 2.000.000,00')
            ->assertSee('Rp 5.000.000,00');
    }

    public function test_tenant_isolation_and_role_restriction(): void
    {
        $this->postBalancedJournal($this->tenantB->tenant_id, 'ACQ-TENB-9999', '2026-11-15', 'Jurnal Rahasia Tenant B', $this->vehicleB, $this->cashB, 999000000);

        // Tenant A tidak melihat jurnal Tenant B di Jurnal Umum maupun Buku Besar
        $this->actingAs($this->staffA)
            ->get(route('accounting.journals'))
            ->assertOk()
            ->assertDontSee('ACQ-TENB-9999');

        $this->actingAs($this->staffA)
            ->get(route('accounting.ledger', ['account_id' => $this->vehicleA->account_id]))
            ->assertOk()
            ->assertDontSee('ACQ-TENB-9999');

        // Teknisi ditolak 403
        $this->actingAs($this->teknisiA)->get(route('accounting.journals'))->assertForbidden();
        $this->actingAs($this->teknisiA)->get(route('accounting.ledger'))->assertForbidden();
    }

    private function makeCoa(int $tenantId, string $code, string $name, string $type, string $normal): ChartOfAccount
    {
        return ChartOfAccount::withoutGlobalScopes()->create([
            'tenant_id'      => $tenantId,
            'account_code'   => $code,
            'account_name'   => $name,
            'account_type'   => $type,
            'normal_balance' => $normal,
        ]);
    }

    private function postBalancedJournal(
        int $tenantId,
        string $noRef,
        string $date,
        string $desc,
        ChartOfAccount $debitAcc,
        ChartOfAccount $kreditAcc,
        float $amount
    ): void {
        $header = JournalHeader::withoutGlobalScopes()->create([
            'tenant_id'        => $tenantId,
            'no_ref'           => $noRef,
            'transaction_date' => $date,
            'description'      => $desc,
        ]);

        JournalDetail::create([
            'journal_id' => $header->journal_id,
            'account_id' => $debitAcc->account_id,
            'debit'      => $amount,
            'kredit'     => 0.00,
        ]);

        JournalDetail::create([
            'journal_id' => $header->journal_id,
            'account_id' => $kreditAcc->account_id,
            'debit'      => 0.00,
            'kredit'     => $amount,
        ]);
    }
}
