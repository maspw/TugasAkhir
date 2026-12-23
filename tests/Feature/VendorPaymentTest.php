<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VendorPayment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorPaymentTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $user;
    private AssetCategory $category;
    private ChartOfAccount $cashAccount;
    private ChartOfAccount $debtAccount;
    private ChartOfAccount $assetAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Uji Pembayaran',
            'subdomain'    => 'pay-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $this->user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Staf Pembayaran',
            'email'     => 'bayar-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $accounts = [
            ['1-1100', 'Kas / Bank', 'Aset Lancar', 'debit'],
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['2-1100', 'Utang Usaha', 'Liabilitas Jangka Pendek', 'kredit'],
            ['4-1200', 'Pendapatan Hibah', 'Pendapatan', 'kredit'],
            ['4-1300', 'Pendapatan Sumbangan', 'Pendapatan', 'kredit'],
        ];

        foreach ($accounts as [$code, $name, $type, $balance]) {
            ChartOfAccount::withoutGlobalScopes()->create([
                'tenant_id'      => $this->tenant->tenant_id,
                'account_code'   => $code,
                'account_name'   => $name,
                'account_type'   => $type,
                'normal_balance' => $balance,
            ]);
        }

        $this->cashAccount = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '1-1100')
            ->firstOrFail();

        $this->debtAccount = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '2-1100')
            ->firstOrFail();

        $this->assetAccount = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '1-2100')
            ->firstOrFail();

        $this->category = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 4,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->actingAs($this->user);
    }

    public function test_credit_payment_posts_debt_journal_without_duplicating_asset_value(): void
    {
        $acquisition = $this->recordAcquisition('credit', 'INV-KRD-' . Str::upper(Str::random(6)), '10000000');
        $asset = $this->convertToAsset($acquisition);

        $journalHeadersBefore = JournalHeader::withoutGlobalScopes()->count();
        $journalDetailsBefore = JournalDetail::withoutGlobalScopes()->count();

        // Pembayaran pertama: cicilan 4 juta -> status partial.
        $this->post('/vendor-payments', [
            'acquisition_id' => $acquisition->acquisition_id,
            'payment_date'   => '2026-06-01',
            'amount'         => '4000000',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $acquisition->refresh();
        $this->assertSame('partial', $acquisition->payment_status);

        $firstPayment = VendorPayment::withoutGlobalScopes()
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->sole();

        $this->assertEquals('4000000.00', $firstPayment->amount);
        $this->assertSame($this->cashAccount->account_id, $firstPayment->payment_account_id);
        $this->assertStringStartsWith('PAY-', $firstPayment->journal->no_ref);

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $firstPayment->journal_id,
            'account_id' => $this->debtAccount->account_id,
            'debit'      => '4000000.00',
            'kredit'     => '0.00',
        ]);

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $firstPayment->journal_id,
            'account_id' => $this->cashAccount->account_id,
            'debit'      => '0.00',
            'kredit'     => '4000000.00',
        ]);

        // Pelunasan tidak boleh menyentuh akun aset tetap.
        $this->assertSame(0, JournalDetail::withoutGlobalScopes()
            ->where('journal_id', $firstPayment->journal_id)
            ->where('account_id', $this->assetAccount->account_id)
            ->count());

        $this->assertSame($journalHeadersBefore + 1, JournalHeader::withoutGlobalScopes()->count());
        $this->assertSame($journalDetailsBefore + 2, JournalDetail::withoutGlobalScopes()->count());

        $asset->refresh();
        $this->assertEquals('10000000.00', $asset->acquisition_cost);
        $this->assertEquals('10000000.00', $asset->book_value);
        $this->assertSame(1, Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());

        // Pelunasan sisa 6 juta -> status paid.
        $this->post('/vendor-payments', [
            'acquisition_id' => $acquisition->acquisition_id,
            'payment_date'   => '2026-06-15',
            'amount'         => '6000000',
        ])->assertSessionHasNoErrors();

        $acquisition->refresh();
        $this->assertSame('paid', $acquisition->payment_status);

        // Faktur lunas menolak pembayaran berikutnya (overpay / double payment).
        $this->post('/vendor-payments', [
            'acquisition_id' => $acquisition->acquisition_id,
            'payment_date'   => '2026-06-20',
            'amount'         => '1',
        ])->assertSessionHasErrors('acquisition_id');

        $this->assertSame(2, VendorPayment::withoutGlobalScopes()
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->count());

        $asset->refresh();
        $this->assertEquals('10000000.00', $asset->acquisition_cost);
        $this->assertEquals('10000000.00', $asset->book_value);
    }

    public function test_payment_above_remaining_balance_is_rejected(): void
    {
        $acquisition = $this->recordAcquisition('credit', 'INV-BATAS-' . Str::upper(Str::random(6)), '5000000');

        $headersBefore = JournalHeader::withoutGlobalScopes()->count();

        $this->post('/vendor-payments', [
            'acquisition_id' => $acquisition->acquisition_id,
            'payment_date'   => '2026-07-01',
            'amount'         => '5000000.01',
        ])->assertSessionHasErrors('amount');

        $this->assertSame(0, VendorPayment::withoutGlobalScopes()
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->count());

        $this->assertSame($headersBefore, JournalHeader::withoutGlobalScopes()->count());

        $acquisition->refresh();
        $this->assertSame('unpaid', $acquisition->payment_status);
    }

    public function test_cash_grant_and_gift_invoices_are_rejected(): void
    {
        $acquisitions = [
            $this->recordAcquisition('cash', 'INV-TUNAI-' . Str::upper(Str::random(6)), '3000000'),
            $this->recordAcquisition('grant', 'INV-HIBAH-' . Str::upper(Str::random(6)), '3000000'),
            $this->recordAcquisition('gift', 'INV-SUMBANGAN-' . Str::upper(Str::random(6)), '3000000'),
        ];

        $headersBefore = JournalHeader::withoutGlobalScopes()->count();
        $statusesBefore = collect($acquisitions)->map(
            fn (Acquisition $acquisition) => $acquisition->payment_status
        );

        foreach ($acquisitions as $acquisition) {
            $this->post('/vendor-payments', [
                'acquisition_id' => $acquisition->acquisition_id,
                'payment_date'   => '2026-08-01',
                'amount'         => '1000000',
            ])->assertSessionHasErrors('acquisition_id');
        }

        $this->assertSame(0, VendorPayment::withoutGlobalScopes()
            ->whereIn('acquisition_id', collect($acquisitions)->pluck('acquisition_id'))
            ->count());

        $this->assertSame($headersBefore, JournalHeader::withoutGlobalScopes()->count());

        // Status faktur non-kredit tidak boleh berubah oleh percobaan pembayaran.
        foreach ($acquisitions as $index => $acquisition) {
            $acquisition->refresh();
            $this->assertSame($statusesBefore[$index], $acquisition->payment_status);
        }
    }

    public function test_invoice_search_only_returns_credit_invoices(): void
    {
        $creditInvoice = 'INV-CARI-KRD-' . Str::upper(Str::random(5));
        $grantInvoice = 'INV-CARI-HBH-' . Str::upper(Str::random(5));

        $credit = $this->recordAcquisition('credit', $creditInvoice, '7000000');
        $this->recordAcquisition('grant', $grantInvoice, '7000000');

        $this->get('/vendor-payments?invoice_no=' . $creditInvoice)
            ->assertOk()
            ->assertSee($creditInvoice)
            ->assertSee(route('vendor-payments.create', $credit));

        $this->get('/vendor-payments?invoice_no=' . $grantInvoice)
            ->assertOk()
            ->assertSee($grantInvoice)
            ->assertSee('tidak dapat dibayar melalui modul Pembayaran Pemasok');
    }

    public function test_vendor_payment_requires_admin_or_staff_asset_role(): void
    {
        $acquisition = $this->recordAcquisition('credit', 'INV-ROLE-' . Str::upper(Str::random(6)), '2000000');

        foreach (['teknisi', 'pimpinan'] as $role) {
            $user = User::withoutGlobalScopes()->create([
                'tenant_id' => $this->tenant->tenant_id,
                'username'  => 'Uji ' . $role,
                'email'     => $role . '-' . Str::random(6) . '@uji.test',
                'password'  => 'password',
                'role'      => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)->get('/vendor-payments')->assertForbidden();
            $this->actingAs($user)->post('/vendor-payments', [
                'acquisition_id' => $acquisition->acquisition_id,
                'payment_date'   => '2026-09-01',
                'amount'         => '1000000',
            ])->assertForbidden();
        }

        $this->assertSame(0, VendorPayment::withoutGlobalScopes()
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->count());
    }

    private function recordAcquisition(string $sourceType, string $invoiceNo, string $amount): Acquisition
    {
        $payload = [
            'source_type'      => $sourceType,
            'invoice_no'       => $invoiceNo,
            'vendor_name'      => 'PT Vendor Pembayaran',
            'acquisition_date' => '2026-05-10',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Laptop Uji Bayar',
                'category_id' => $this->category->category_id,
                'quantity'    => 1,
                'unit_cost'   => $amount,
            ]],
        ];

        if (in_array($sourceType, ['grant', 'gift'], true)) {
            $payload['valuation_basis'] = 'appraisal';
            $payload['valuation_reference'] = 'Laporan appraisal uji';
        }

        if ($sourceType === 'grant') {
            $payload['reference_document_no'] = 'BAST-' . Str::upper(Str::random(6));
        }

        $this->post('/acquisitions', $payload)->assertSessionHasNoErrors();

        return Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('invoice_no', $invoiceNo)
            ->firstOrFail();
    }

    private function convertToAsset(Acquisition $acquisition): Asset
    {
        $item = $acquisition->items()->firstOrFail();

        $this->post('/acquisitions/' . $item->acquisition_item_id . '/convert', [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => '2026-05-10',
        ])->assertSessionHasNoErrors();

        return Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->sole();
    }
}
