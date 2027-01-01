<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDisposal;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AcquisitionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class MasterDataIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $admin;
    private ChartOfAccount $cashCoa;
    private ChartOfAccount $clearingCoa;
    private ChartOfAccount $defaultAssetCoa;
    private ChartOfAccount $landCoa;
    private ChartOfAccount $disposalGainCoa;
    private ChartOfAccount $disposalLossCoa;
    private AssetCategory $landCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name'            => 'PT Master Integrity Test',
            'subdomain'               => 'mst-' . Str::lower(Str::random(6)),
            'status'                  => 'active',
            'depreciation_run_day'    => 28,
            'depreciation_cutoff_day' => 15,
        ]);

        $this->admin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Admin Master Uji',
            'email'     => 'admin-mst-' . Str::lower(Str::random(6)) . '@uji.test',
            'password'  => 'password',
            'role'      => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $accCfg = config('accounting.accounts');

        $this->cashCoa = $this->makeCoa($accCfg['cash'], 'Kas / Bank', 'Aset Lancar', 'debit', true);
        $this->clearingCoa = $this->makeCoa($accCfg['unconverted_asset'], 'Aset Tetap Belum Dikonversi', 'Aset Tidak Lancar', 'debit', true);
        $this->defaultAssetCoa = $this->makeCoa($accCfg['default_fixed_asset'], 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit', true);
        $this->landCoa = $this->makeCoa($accCfg['land_asset'], 'Aset Tetap – Tanah', 'Aset Tidak Lancar', 'debit', true);
        $this->makeCoa($accCfg['accumulated_depreciation'], 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit', true);
        $this->makeCoa($accCfg['accumulated_impairment'], 'Akumulasi Penurunan Nilai Aset Tetap', 'Kontra-Aset', 'kredit', true);
        $this->disposalGainCoa = $this->makeCoa($accCfg['disposal_gain'], 'Laba Pelepasan Aset Tetap', 'Pendapatan', 'kredit', true);
        $this->disposalLossCoa = $this->makeCoa($accCfg['disposal_loss'], 'Rugi Pelepasan Aset Tetap', 'Beban Operasional', 'debit', true);

        $this->landCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'TNH',
            'category_name'       => 'Tanah',
            'useful_life_years'   => 0,
            'depreciation_method' => null,
            'is_depreciable'      => false,
            'asset_account_code'  => $accCfg['land_asset'], // 1-2130
        ]);

        $this->actingAs($this->admin);
    }

    /**
     * 1. End-to-end kategori Tanah (1-2130):
     *    Beli Tanah -> Konversi Tanah -> Jurnal CNV mendebit 1-2130 (bukan fallback 1-2100)
     *    -> Disposal Tanah berhasil tanpa crash 404 dan mengkredit 1-2130.
     */
    public function test_end_to_end_land_lifecycle_uses_1_2130_on_conversion_and_disposal(): void
    {
        // 1a. Beli Tanah Rp 800.000.000 secara tunai
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'invoice_no'       => 'INV-TANAH-001',
            'vendor_name'      => 'PT Kawasan Industri Terpadu',
            'acquisition_date' => '2026-10-05',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Kavling Tanah Gudang Timur',
                'category_id' => $this->landCategory->category_id,
                'quantity'    => 1,
                'unit_cost'   => 800000000,
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('invoice_no', 'INV-TANAH-001')
            ->firstOrFail();

        // Jurnal Tahap 1: Debit 1-2105 / Kredit 1-1100
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $acquisition->journal_id,
            'account_id' => $this->clearingCoa->account_id,
            'debit'      => '800000000.00',
            'kredit'     => '0.00',
        ]);

        // 1b. Konversi Tanah -> Jurnal Tahap 2 (CNV) WAJIB mendebit 1-2130 (BUKAN 1-2100!)
        $item = $acquisition->items()->firstOrFail();
        $this->post("/acquisitions/{$item->acquisition_item_id}/convert", [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => '2026-10-10',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $cnvJournal = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('source_type', 'conversion')
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->sole();

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $cnvJournal->journal_id,
            'account_id' => $this->landCoa->account_id, // 1-2130
            'debit'      => '800000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseMissing('journal_entries', [
            'journal_id' => $cnvJournal->journal_id,
            'account_id' => $this->defaultAssetCoa->account_id, // bukan 1-2100
        ]);

        $landAsset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->sole();

        // 1c. Pelepasan (Sale) Tanah seharga Rp 950.000.000 -> berhasil tanpa crash 404 & mengkredit 1-2130
        $this->post('/disposals', [
            'asset_id'              => $landAsset->asset_id,
            'disposal_date'         => '2026-12-15',
            'disposal_type'         => 'sale',
            'proceeds_amount'       => 950000000,
            'buyer_or_recipient'    => 'PT Properti Makmur',
            'reference_document_no' => 'AJB-2026-099',
            'notes'                 => 'Penjualan kavling tanah gudang timur',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $landAsset->refresh();
        $this->assertSame('disposed', $landAsset->status);
        $this->assertEquals(0.00, (float) $landAsset->book_value);

        $disposal = AssetDisposal::withoutGlobalScopes()
            ->where('asset_id', $landAsset->asset_id)
            ->firstOrFail();

        $this->assertEquals(150000000.00, (float) $disposal->gain_loss_amount);

        // Jurnal Pelepasan: Debit Kas 950jt, Kredit Tanah (1-2130) 800jt, Kredit Laba Pelepasan (4-1100) 150jt
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $disposal->journal_id,
            'account_id' => $this->cashCoa->account_id,
            'debit'      => '950000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $disposal->journal_id,
            'account_id' => $this->landCoa->account_id, // 1-2130
            'debit'      => '0.00',
            'kredit'     => '800000000.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $disposal->journal_id,
            'account_id' => $this->disposalGainCoa->account_id,
            'debit'      => '0.00',
            'kredit'     => '150000000.00',
        ]);
    }

    /**
     * 2. ChartOfAccountController::update menolak perubahan account_code, account_type, & normal_balance
     *    pada akun is_system_locked = true maupun akun yang sudah memiliki journal_entries,
     *    tetapi tetap mengizinkan perubahan account_name.
     */
    public function test_coa_update_guards_system_locked_and_journal_referenced_accounts_while_allowing_rename(): void
    {
        // 2a. Akun is_system_locked = true (1-2130): tolak perubahan kode, tipe, & saldo normal
        $this->from(route('master.coa.index'))
            ->put(route('master.coa.update', $this->landCoa->account_id), [
                'account_code'   => '1-9999',
                'account_name'   => 'Tanah Diubah Ilegal',
                'account_type'   => 'Aset Lancar',
                'normal_balance' => 'kredit',
            ])
            ->assertRedirect(route('master.coa.index'))
            ->assertSessionHasErrors(['account_code', 'account_type', 'normal_balance']);

        $this->landCoa->refresh();
        $this->assertSame('1-2130', $this->landCoa->account_code);
        $this->assertSame('debit', $this->landCoa->normal_balance);

        // Mengubah account_name saja pada akun system-locked diperbolehkan
        $this->put(route('master.coa.update', $this->landCoa->account_id), [
            'account_code'   => '1-2130',
            'account_name'   => 'Aset Tetap – Tanah Hak Guna Bangunan',
            'account_type'   => 'Aset Tidak Lancar',
            'normal_balance' => 'debit',
        ])->assertSessionHasNoErrors()->assertRedirect(route('master.coa.index'));

        $this->landCoa->refresh();
        $this->assertSame('Aset Tetap – Tanah Hak Guna Bangunan', $this->landCoa->account_name);

        // 2b. Akun custom (is_system_locked = false) yang sudah memiliki journal_entries
        $customCoa = $this->makeCoa('1-2188', 'Aset Khusus Awal', 'Aset Tidak Lancar', 'debit', false);

        // Sebelum ada jurnal: edit penuh diizinkan
        $this->put(route('master.coa.update', $customCoa->account_id), [
            'account_code'   => '1-2189',
            'account_name'   => 'Aset Khusus Revisi',
            'account_type'   => 'Aset Tetap Khusus',
            'normal_balance' => 'debit',
        ])->assertSessionHasNoErrors();

        $customCoa->refresh();
        $this->assertSame('1-2189', $customCoa->account_code);

        // Buat 1 transaksi jurnal yang mereferensikan $customCoa
        $journal = JournalHeader::create([
            'tenant_id'        => $this->tenant->tenant_id,
            'no_ref'           => 'JRN-TEST-COA-' . Str::upper(Str::random(5)),
            'transaction_date' => '2026-10-10',
            'description'      => 'Jurnal pengunci COA custom',
        ]);
        JournalEntry::create([
            'journal_id' => $journal->journal_id,
            'account_id' => $customCoa->account_id,
            'debit'      => 1000000.00,
            'kredit'     => 0.00,
        ]);
        JournalEntry::create([
            'journal_id' => $journal->journal_id,
            'account_id' => $this->cashCoa->account_id,
            'debit'      => 0.00,
            'kredit'     => 1000000.00,
        ]);

        // Setelah direferensikan jurnal: tolak perubahan account_code & normal_balance
        $this->from(route('master.coa.index'))
            ->put(route('master.coa.update', $customCoa->account_id), [
                'account_code'   => '1-9888',
                'account_name'   => 'percobaan ubah kode',
                'account_type'   => 'Aset Tetap Khusus',
                'normal_balance' => 'kredit',
            ])
            ->assertRedirect(route('master.coa.index'))
            ->assertSessionHasErrors(['account_code', 'normal_balance']);

        $customCoa->refresh();
        $this->assertSame('1-2189', $customCoa->account_code);
        $this->assertSame('debit', $customCoa->normal_balance);

        // Namun ubah account_name tetap diizinkan
        $this->put(route('master.coa.update', $customCoa->account_id), [
            'account_name' => 'Aset Khusus Nama Final',
        ])->assertSessionHasNoErrors();

        $customCoa->refresh();
        $this->assertSame('Aset Khusus Nama Final', $customCoa->account_name);
    }

    /**
     * 3. AssetCategoryController::update menolak perubahan asset_account_code, is_depreciable,
     *    useful_life_years, dan depreciation_method ketika kategori sudah dipakai oleh aset atau acquisition_items,
     *    namun mengizinkan edit penuh untuk kategori baru yang belum dipakai.
     */
    public function test_category_update_allows_full_edit_when_unused_and_locks_accounting_params_when_used(): void
    {
        $secondAssetCoa = $this->makeCoa('1-2110', 'Aset Tetap – Kendaraan Operasional', 'Aset Tidak Lancar', 'debit', true);

        $category = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'ALT',
            'category_name'       => 'Alat Berat Awal',
            'useful_life_years'   => 5,
            'is_depreciable'      => true,
            'depreciation_method' => 'straight_line',
            'asset_account_code'  => '1-2100',
        ]);

        // 3a. Kategori belum dipakai -> edit penuh berhasil
        $this->put(route('master.categories.update', $category->category_id), [
            'category_code'       => 'ALB',
            'category_name'       => 'Alat Berat Konstruksi',
            'useful_life_years'   => 8,
            'is_depreciable'      => '1',
            'depreciation_method' => 'declining_balance',
            'asset_account_code'  => $secondAssetCoa->account_code, // 1-2110
        ])->assertSessionHasNoErrors()->assertRedirect(route('master.categories.index'));

        $category->refresh();
        $this->assertSame('ALB', $category->category_code);
        $this->assertSame(8, $category->useful_life_years);
        $this->assertSame('declining_balance', $category->depreciation_method);
        $this->assertSame('1-2110', $category->asset_account_code);

        // 3b. Pakai kategori di acquisition_items (belum dikonversi ke assets pun sudah wajib terkunci!)
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'vendor_name'      => 'PT Traktor Nusantara',
            'acquisition_date' => '2026-11-01',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Forklift Gudang 5 Ton',
                'category_id' => $category->category_id,
                'quantity'    => 1,
                'unit_cost'   => 350000000,
            ]],
        ])->assertSessionHasNoErrors();

        // Percobaan mengubah parameter akuntansi wajib ditolak semuanya
        $this->from(route('master.categories.index'))
            ->put(route('master.categories.update', $category->category_id), [
                'category_code'       => 'ALB',
                'category_name'       => 'Alat Berat Diubah Ilegal',
                'useful_life_years'   => 4,
                'is_depreciable'      => '0',
                'depreciation_method' => 'straight_line',
                'asset_account_code'  => '1-2100',
            ])
            ->assertRedirect(route('master.categories.index'))
            ->assertSessionHasErrors([
                'asset_account_code',
                'is_depreciable',
                'useful_life_years',
                'depreciation_method',
            ]);

        $category->refresh();
        $this->assertSame(8, $category->useful_life_years);
        $this->assertTrue($category->is_depreciable);
        $this->assertSame('declining_balance', $category->depreciation_method);
        $this->assertSame('1-2110', $category->asset_account_code);

        // Mengubah category_name saja tetap diperbolehkan
        $this->put(route('master.categories.update', $category->category_id), [
            'category_name' => 'Alat Berat & Forklift Gudang',
        ])->assertSessionHasNoErrors()->assertRedirect(route('master.categories.index'));

        $category->refresh();
        $this->assertSame('Alat Berat & Forklift Gudang', $category->category_name);
    }

    /**
     * 4. AcquisitionService::resolveAssetAccount melempar RuntimeException (tidak silent fallback ke 1-2100)
     *    bila asset_account_code kategori tidak eksis di COA tenant.
     */
    public function test_resolve_asset_account_fails_fast_without_silent_fallback_when_coa_is_missing(): void
    {
        // Tenant sudah memiliki akun 1-2100 & 1-2130, namun belum memiliki 1-2177
        $brokenCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'BRK',
            'category_name'       => 'Kategori Akun Hilang',
            'useful_life_years'   => 5,
            'is_depreciable'      => true,
            'depreciation_method' => 'straight_line',
            'asset_account_code'  => '1-2177',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('1-2177');

        app(AcquisitionService::class)->resolveAssetAccount($brokenCategory);
    }

    private function makeCoa(
        string $code,
        string $name,
        string $type,
        string $normal,
        bool $locked
    ): ChartOfAccount {
        return ChartOfAccount::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'account_code'     => $code,
            'account_name'     => $name,
            'account_type'     => $type,
            'normal_balance'   => $normal,
            'is_system_locked' => $locked,
        ]);
    }
}
