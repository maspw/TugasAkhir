<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\AcquisitionItem;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AcquisitionService;
use App\Services\DepreciationService;
use App\Services\VendorPaymentService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuditControlTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $user;
    private AssetCategory $itCategory;
    private ChartOfAccount $assetAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Audit Control Test',
            'subdomain'    => 'audit-ctrl-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'akuntan_audit',
            'email'     => 'audit-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'admin',
        ]);

        $coas = [
            ['1-1100', 'Kas / Bank', 'Aset Lancar', 'debit'],
            ['1-2105', 'Aset Tetap Belum Dikonversi', 'Aset Tidak Lancar', 'debit'],
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['2-1100', 'Utang Usaha', 'Liabilitas Jangka Pendek', 'kredit'],
            ['5-1100', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit'],
        ];

        foreach ($coas as [$code, $name, $type, $normal]) {
            $coa = ChartOfAccount::withoutGlobalScopes()->create([
                'tenant_id'      => $this->tenant->tenant_id,
                'account_code'   => $code,
                'account_name'   => $name,
                'account_type'   => $type,
                'normal_balance' => $normal,
            ]);
            if ($code === '1-2100') {
                $this->assetAccount = $coa;
            }
        }

        $this->itCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 4,
            'depreciation_method' => 'declining_balance',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->actingAs($this->user);
    }

    public function test_depreciation_lock_allows_new_acquisition_but_blocks_backdated_vendor_payment_and_duplicate_depreciation(): void
    {
        Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->itCategory->category_id,
            'asset_code'          => 'AST-IT-2026-9901',
            'asset_name'          => 'Server Uji Period Lock',
            'acquisition_date'    => '2026-11-05',
            'conversion_date'     => '2026-11-05',
            'acquisition_cost'    => 12000000.00,
            'book_value'          => 12000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $acqJournal = JournalHeader::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'no_ref'           => 'JRN-ACQ-202611-9901',
            'transaction_date' => '2026-11-05',
            'description'      => 'Faktur Kredit Uji',
        ]);

        $creditAcq = Acquisition::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'journal_id'       => $acqJournal->journal_id,
            'vendor_name'      => 'PT Vendor Uji',
            'invoice_no'       => 'INV-202611-9901',
            'acquisition_date' => '2026-11-05',
            'source_type'      => Acquisition::SOURCE_CREDIT,
            'payment_status'   => Acquisition::PAYMENT_UNPAID,
            'total_amount'     => 12000000.00,
        ]);

        // Posting penyusutan 2026-11 lalu 2026-12
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-11');
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-12');

        // 1. Akuisisi baru di bulan Desember (2026-12-20) TIDAK boleh diblokir oleh posting penyusutan Desember
        $newAcq = app(AcquisitionService::class)->recordAcquisition([
            'source_type'      => Acquisition::SOURCE_CASH,
            'acquisition_date' => '2026-12-20',
            'vendor_name'      => 'PT Akuisisi Akhir Tahun',
            'items'            => [
                [
                    'item_type'   => 'fixed_asset',
                    'category_id' => $this->itCategory->category_id,
                    'item_name'   => 'Laptop Baru Desember',
                    'quantity'    => 1,
                    'unit_cost'   => 10000000,
                ],
            ],
        ]);
        $this->assertStringStartsWith('ACQ-202612-', $newAcq->acquisition_code);

        $journalCountAfterNewAcq = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count();

        // 2. Percobaan posting penyusutan ganda untuk periode 2026-12 wajib ditolak
        $duplicateDepThrown = false;
        try {
            app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-12');
        } catch (\Illuminate\Validation\ValidationException) {
            $duplicateDepThrown = true;
        }
        $this->assertTrue($duplicateDepThrown, 'Posting penyusutan ganda pada periode yang sudah diposting wajib ditolak.');

        // 3. Pembayaran vendor di bulan berjalan yang sama (2026-12-29) diperbolehkan,
        //    tetapi backdate ke periode sebelum periode penyusutan terakhir yang terkunci (2026-11-25 < 2026-12) wajib ditolak
        $sameMonthPayment = app(VendorPaymentService::class)->record([
            'acquisition_id' => $creditAcq->acquisition_id,
            'payment_date'   => '2026-12-29',
            'amount'         => 2000000,
        ]);
        $this->assertStringStartsWith('PAY-202612-', $sameMonthPayment->journal->no_ref);

        $journalCountAfterSameMonthPay = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count();

        $paymentThrown = false;
        try {
            app(VendorPaymentService::class)->record([
                'acquisition_id' => $creditAcq->acquisition_id,
                'payment_date'   => '2026-11-25',
                'amount'         => 5000000,
            ]);
        } catch (DomainException) {
            $paymentThrown = true;
        }
        $this->assertTrue($paymentThrown, 'VendorPaymentService wajib menolak backdate ke bulan sebelum periode penyusutan terakhir.');
        $this->assertSame(
            $journalCountAfterSameMonthPay,
            JournalHeader::withoutGlobalScopes()->where('tenant_id', $this->tenant->tenant_id)->count()
        );
    }

    public function test_unconverted_fixed_assets_in_warehouse_do_not_block_depreciation_of_converted_assets(): void
    {
        $convertedAsset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->itCategory->category_id,
            'asset_code'          => 'AST-IT-2026-9902',
            'asset_name'          => 'Server Sudah Dikonversi',
            'acquisition_date'    => '2026-12-05',
            'conversion_date'     => '2026-12-10',
            'acquisition_cost'    => 24000000.00,
            'book_value'          => 24000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $journal = JournalHeader::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'no_ref'           => 'ACQ-202612-9902',
            'transaction_date' => '2026-12-10',
            'description'      => 'Faktur Belum Konversi',
        ]);

        $acquisition = Acquisition::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'journal_id'       => $journal->journal_id,
            'vendor_name'      => 'PT Unconverted',
            'invoice_no'       => 'INV-202612-9902',
            'acquisition_date' => '2026-12-10',
            'source_type'      => Acquisition::SOURCE_CASH,
            'payment_status'   => Acquisition::PAYMENT_PAID,
            'total_amount'     => 20000000.00,
        ]);

        AcquisitionItem::create([
            'acquisition_id' => $acquisition->acquisition_id,
            'item_type'      => 'fixed_asset',
            'category_id'    => $this->itCategory->category_id,
            'item_name'      => 'Workstation Belum Konversi',
            'quantity'       => 2,
            'converted_qty'  => 0,
            'unit_cost'      => 10000000.00,
        ]);

        $depJournal = app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-12');

        $this->assertStringStartsWith('JRN-DEP-202612-', $depJournal->no_ref);
        $this->assertDatabaseHas('depreciations', [
            'asset_id'            => $convertedAsset->asset_id,
            'period'              => '2026-12',
            'depreciation_amount' => '1000000.00',
        ]);
    }

    public function test_ddb_declining_curve_and_salvage_floor_guard(): void
    {
        $ddbAsset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->itCategory->category_id,
            'asset_code'          => 'AST-IT-2026-9903',
            'asset_name'          => 'Server DDB 4 Tahun',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 24000000.00,
            'book_value'          => 24000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $floorAsset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->itCategory->category_id,
            'asset_code'          => 'AST-IT-2026-9904',
            'asset_name'          => 'Laptop Mendekati Residu',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 12000000.00,
            'book_value'          => 5100000.00,
            'residual_value'      => 5000000.00,
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $service = app(DepreciationService::class);

        // Bulan 1: 2026-10 -> 24.000.000 * 50% / 12 = 1.000.000
        $service->postBatch($this->tenant->tenant_id, '2026-10');

        $depMonth1 = (float) Depreciation::withoutGlobalScopes()
            ->where('asset_id', $ddbAsset->asset_id)
            ->where('period', '2026-10')
            ->value('depreciation_amount');
        $this->assertEquals(1000000.00, $depMonth1);

        // Floor asset harus berhenti tepat di 5.000.000 dengan status fully_depreciated
        $floorAsset->refresh();
        $this->assertEquals(5000000.00, (float) $floorAsset->book_value);
        $this->assertSame('fully_depreciated', $floorAsset->status);

        // Bulan 2: 2026-11 -> 23.000.000 * 50% / 12 = 958.333,33 (< Bulan 1)
        $service->postBatch($this->tenant->tenant_id, '2026-11');

        $depMonth2 = (float) Depreciation::withoutGlobalScopes()
            ->where('asset_id', $ddbAsset->asset_id)
            ->where('period', '2026-11')
            ->value('depreciation_amount');

        $this->assertLessThan($depMonth1, $depMonth2);
        $this->assertEquals(958333.33, $depMonth2);
    }

    public function test_master_asset_parameter_lock_rejects_financial_edits_after_depreciation(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->itCategory->category_id,
            'asset_code'          => 'AST-IT-2026-9905',
            'asset_name'          => 'Aset Terkunci',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 12000000.00,
            'book_value'          => 12000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $originalLifeMonths = $asset->useful_life_months;

        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-10');

        $response = $this->putJson(route('assets.update', $asset->asset_id), [
            'acquisition_cost'   => 99000000,
            'useful_life_months' => 12,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['acquisition_cost', 'useful_life_months']);

        $asset->refresh();
        $this->assertEquals(12000000.00, (float) $asset->acquisition_cost);
        $this->assertSame($originalLifeMonths, $asset->useful_life_months);
    }
}
