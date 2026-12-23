<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\JournalEntry;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class SixAccountingRevisionsTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $staffUser;
    private User $adminUser;
    private AssetCategory $itCategory;
    private AssetCategory $msnCategory;
    private ChartOfAccount $cashAccount;
    private ChartOfAccount $payableAccount;
    private ChartOfAccount $clearingAccount;
    private ChartOfAccount $assetAccount;
    private ChartOfAccount $depExpenseAccount;
    private ChartOfAccount $accDepAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name'            => 'PT Uji Enam Revisi SIA',
            'subdomain'               => 'rev6-' . Str::lower(Str::random(6)),
            'status'                  => 'active',
            'depreciation_run_day'    => 28,
            'depreciation_cutoff_day' => 15,
        ]);

        $this->staffUser = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Staff Aset Revisi',
            'email'     => 'staff-rev6-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $this->adminUser = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Admin Revisi',
            'email'     => 'admin-rev6-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->cashAccount = $this->makeCoa('1-1100', 'Kas / Bank', 'Aset Lancar', 'debit');
        $this->makeCoa('1-1400', 'Perlengkapan & Bahan Habis Pakai', 'Aset Lancar', 'debit');
        $this->clearingAccount = $this->makeCoa('1-2105', 'Aset Tetap Belum Dikonversi', 'Aset Tidak Lancar', 'debit');
        $this->assetAccount = $this->makeCoa('1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit');
        $this->accDepAccount = $this->makeCoa('1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit');
        $this->payableAccount = $this->makeCoa('2-1100', 'Utang Usaha', 'Liabilitas Jangka Pendek', 'kredit');
        $this->depExpenseAccount = $this->makeCoa('5-1100', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit');

        $this->itCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 5, // 60 bulan straight_line agar mudah diverifikasi (3.000.000 / 60 = 50.000/bln)
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->msnCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'MSN',
            'category_name'       => 'Peralatan dan Mesin',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->actingAs($this->staffUser);
    }

    /**
     * Skenario 1: Two-Stage Partial Conversion Tie-Out.
     * Beli 3 unit monitor @ Rp 3.000.000 (Oktober) -> jurnal akuisisi mendebit 1-2105 Rp 9.000.000 & kredit Kas Rp 9.000.000.
     * Konversi 1 unit di Desember -> jurnal CNV mendebit 1-2100 Rp 3.000.000 & kredit 1-2105 Rp 3.000.000,
     * SUM(assets.acquisition_cost) == Rp 3.000.000, sisa di Laporan Belum Dikonversi == 2 unit (Rp 6.000.000) == saldo 1-2105.
     */
    public function test_two_stage_partial_conversion_tie_out(): void
    {
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'invoice_no'       => 'INV-VENDOR-MON-01',
            'vendor_name'      => 'PT Display Nusantara',
            'acquisition_date' => '2026-10-12',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Monitor LED 27 Inch',
                'category_id' => $this->itCategory->category_id,
                'quantity'    => 3,
                'unit_cost'   => 3000000,
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->latest('acquisition_id')
            ->firstOrFail();

        $this->assertStringStartsWith('ACQ-202610-', $acquisition->acquisition_code);

        $acqJournal = JournalHeader::withoutGlobalScopes()->findOrFail($acquisition->journal_id);
        $this->assertSame('acquisition', $acqJournal->source_type);
        $this->assertSame($acquisition->acquisition_code, $acqJournal->source_code);
        $this->assertSame($acquisition->acquisition_id, $acqJournal->acquisition_id);

        // Tahap 1: Debit 1-2105 Rp 9.000.000, Kredit 1-1100 Rp 9.000.000
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $acqJournal->journal_id,
            'account_id' => $this->clearingAccount->account_id,
            'debit'      => '9000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $acqJournal->journal_id,
            'account_id' => $this->cashAccount->account_id,
            'debit'      => '0.00',
            'kredit'     => '9000000.00',
        ]);

        // Konversi parsial 1 unit pada 10 Desember 2026
        $item = $acquisition->items()->firstOrFail();
        $this->post("/acquisitions/{$item->acquisition_item_id}/convert", [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => '2026-12-10',
        ])->assertSessionHasNoErrors()->assertRedirect();

        // Tahap 2: Jurnal CNV-202612-XXXX mendebit 1-2100 Rp 3.000.000 & mengkredit 1-2105 Rp 3.000.000
        $cnvJournal = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('source_type', 'conversion')
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->sole();

        $this->assertStringStartsWith('CNV-202612-', $cnvJournal->no_ref);
        $this->assertSame($acquisition->acquisition_code, $cnvJournal->source_code);

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $cnvJournal->journal_id,
            'account_id' => $this->assetAccount->account_id,
            'debit'      => '3000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $cnvJournal->journal_id,
            'account_id' => $this->clearingAccount->account_id,
            'debit'      => '0.00',
            'kredit'     => '3000000.00',
        ]);

        // Sub-ledger assets hanya mencatat 1 unit (Rp 3.000.000) == saldo akun 1-2100
        $totalAssetCost = (float) Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->sum('acquisition_cost');
        $this->assertSame(3000000.00, round($totalAssetCost, 2));

        // Saldo akun perantara 1-2105 == Rp 6.000.000 (9jt - 3jt)
        $clearingBalance = $this->accountDebitMinusCredit($this->clearingAccount->account_id);
        $this->assertSame(6000000.00, $clearingBalance);

        // Laporan Manajemen Barang Belum Dikonversi menampilkan sisa 2 unit (Rp 6.000.000) & RECONCILED
        $reportResponse = $this->get(route('reports.unconverted-items'));
        $reportResponse->assertOk()
            ->assertSee($acquisition->acquisition_code)
            ->assertSee('Monitor LED 27 Inch')
            ->assertSee('2 unit')
            ->assertSee('Rp 6.000.000')
            ->assertSee('RECONCILED');

        $kpis = $reportResponse->viewData('kpis');
        $this->assertSame(2, $kpis['total_remaining_units']);
        $this->assertSame(6000000.00, $kpis['total_remaining_value']);
        $this->assertSame(6000000.00, $kpis['fixed_asset_clearing_value']);
        $this->assertTrue($kpis['is_reconciled']);
    }

    /**
     * Skenario 2: Partial Conversion Tidak Memblokir Depresiasi.
     * Posting penyusutan Desember berhasil untuk 1 unit yang sudah dikonversi
     * meskipun 2 unit lain di ACQ yang sama masih di gudang (belum dikonversi).
     */
    public function test_partial_conversion_does_not_block_depreciation(): void
    {
        $this->post('/acquisitions', [
            'source_type'      => 'credit',
            'vendor_name'      => 'PT Gudang IT',
            'acquisition_date' => '2026-10-15',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Monitor Kerja',
                'category_id' => $this->itCategory->category_id,
                'quantity'    => 3,
                'unit_cost'   => 3000000,
            ]],
        ])->assertSessionHasNoErrors();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->firstOrFail();
        $item = $acquisition->items()->firstOrFail();

        // Konversi hanya 1 dari 3 unit pada 2026-12-08 (2 unit masih belum dikonversi)
        $this->post("/acquisitions/{$item->acquisition_item_id}/convert", [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => '2026-12-08',
        ])->assertSessionHasNoErrors();

        // Posting penyusutan Desember 2026 berhasil tanpa error blokir
        $this->post('/depreciations', [
            'period' => '2026-12',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $convertedAsset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->sole();

        // 3.000.000 / 60 bulan = Rp 50.000
        $this->assertDatabaseHas('depreciations', [
            'tenant_id'           => $this->tenant->tenant_id,
            'asset_id'            => $convertedAsset->asset_id,
            'period'              => '2026-12',
            'depreciation_amount' => '50000.00',
        ]);

        $depJournal = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('source_type', 'depreciation')
            ->where('depreciation_period', '2026-12')
            ->sole();

        $this->assertSame('2026-12', $depJournal->source_code);
        $this->assertSame('2026-12-28', $depJournal->transaction_date->toDateString());
    }

    /**
     * Skenario 3: Awal Periode Penyusutan Mengikuti conversion_date & Cut-off Tenant.
     * - Aset dibeli Oktober (2026-10-10) tapi dikonversi 10 Desember (<= cut-off 15) tidak ikut susut di Okt/Nov, mulai Desember.
     * - Aset dikonversi 20 Desember (> cut-off 15) tidak ikut susut di Desember, baru mulai Januari 2027.
     */
    public function test_depreciation_start_period_follows_conversion_date_and_cutoff(): void
    {
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'vendor_name'      => 'PT Multi Jadwal Konversi',
            'acquisition_date' => '2026-10-10',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Monitor Batch Oktober',
                'category_id' => $this->itCategory->category_id,
                'quantity'    => 2,
                'unit_cost'   => 3000000,
            ]],
        ])->assertSessionHasNoErrors();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->firstOrFail();
        $item = $acquisition->items()->firstOrFail();

        // Unit #1 dikonversi 10 Desember 2026 (hari 10 <= cut-off 15 -> mulai 2026-12)
        $this->post("/acquisitions/{$item->acquisition_item_id}/convert", [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => '2026-12-10',
        ])->assertSessionHasNoErrors();

        // Unit #2 dikonversi 20 Desember 2026 (hari 20 > cut-off 15 -> mulai 2027-01)
        $this->post("/acquisitions/{$item->acquisition_item_id}/convert", [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => '2026-12-20',
        ])->assertSessionHasNoErrors();

        $assets = Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->orderBy('asset_id')
            ->get();
        $assetBeforeCutoff = $assets[0];
        $assetAfterCutoff = $assets[1];

        $depService = app(DepreciationService::class);

        // minimumPeriod membaca min(conversion_date) -> 2026-12 (bukan 2026-10!)
        $this->assertSame('2026-12', $depService->minimumPeriod($this->tenant->tenant_id));

        // Preview Oktober & November harus kosong (0 aset berhak susut)
        $this->assertSame(0, $depService->previewBatch($this->tenant->tenant_id, '2026-10')['eligible_count']);
        $this->assertSame(0, $depService->previewBatch($this->tenant->tenant_id, '2026-11')['eligible_count']);

        // Preview & Posting Desember 2026: hanya Unit #1 (konversi <= tgl 15) yang disusutkan
        $decPreview = $depService->previewBatch($this->tenant->tenant_id, '2026-12');
        $this->assertSame(1, $decPreview['eligible_count']);

        $depService->postBatch($this->tenant->tenant_id, '2026-12');

        $this->assertTrue(Depreciation::withoutGlobalScopes()
            ->where('asset_id', $assetBeforeCutoff->asset_id)
            ->where('period', '2026-12')
            ->exists());

        $this->assertFalse(Depreciation::withoutGlobalScopes()
            ->where('asset_id', $assetAfterCutoff->asset_id)
            ->where('period', '2026-12')
            ->exists());

        // Januari 2027: kedua unit disusutkan (Unit #1 bulan ke-2, Unit #2 bulan ke-1)
        $janPreview = $depService->previewBatch($this->tenant->tenant_id, '2027-01');
        $this->assertSame(2, $janPreview['eligible_count']);

        $depService->postBatch($this->tenant->tenant_id, '2027-01');

        // Verifikasi Kartu Aset Unit #1: optgroup kategori, conversion_date, ACQ, & frekuensi 2 kali
        $this->makeAssetInSecondCategory();
        $cardResponse = $this->get(route('reports.asset-card', ['asset_id' => $assetBeforeCutoff->asset_id]));
        $cardResponse->assertOk()
            ->assertSee('<optgroup label="[IT] Peralatan IT">', false)
            ->assertSee('<optgroup label="[MSN] Peralatan dan Mesin">', false)
            ->assertSee($acquisition->acquisition_code)
            ->assertSee('10 Desember 2026')
            ->assertSee('Sudah Didepresiasi: 2 kali (dari 60 bulan umur ekonomis)')
            ->assertSee('Ke-1')
            ->assertSee('Ke-2');
    }

    /**
     * Skenario 4: Akuisisi Baru Tidak Diblokir Setelah Posting Depresiasi.
     * Setelah penyusutan Desember diposting, input akuisisi baru bertanggal Desember tetap berhasil,
     * sementara posting depresiasi Desember kedua kali tetap ditolak.
     */
    public function test_new_acquisition_is_not_blocked_after_depreciation_posting(): void
    {
        Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->itCategory->category_id,
            'asset_code'          => 'AST-IT-2026-7101',
            'asset_name'          => 'Server Awal Desember',
            'acquisition_date'    => '2026-12-01',
            'conversion_date'     => '2026-12-05',
            'acquisition_cost'    => 6000000.00,
            'book_value'          => 6000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        // 1. Posting penyusutan Desember 2026
        $this->post('/depreciations', [
            'period' => '2026-12',
        ])->assertSessionHasNoErrors()->assertRedirect();

        // 2. Input akuisisi baru bertanggal 22 Desember 2026 -> WAJIB BERHASIL (tidak diblokir)
        $acqResponse = $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'invoice_no'       => 'INV-DEC-AFTER-DEP',
            'vendor_name'      => 'PT Pengadaan Akhir Desember',
            'acquisition_date' => '2026-12-22',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Laptop Tambahan Akhir Tahun',
                'category_id' => $this->itCategory->category_id,
                'quantity'    => 2,
                'unit_cost'   => 12000000,
            ]],
        ]);

        $acqResponse->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('acquisitions', [
            'tenant_id'    => $this->tenant->tenant_id,
            'invoice_no'   => 'INV-DEC-AFTER-DEP',
            'total_amount' => '24000000.00',
        ]);

        // 3. Posting penyusutan Desember 2026 kedua kali tetap ditolak
        $secondDepResponse = $this->from('/depreciations/create')
            ->post('/depreciations', [
                'period' => '2026-12',
            ]);

        $secondDepResponse->assertSessionHasErrors('period');

        // 4. Admin dapat memperbarui parameter depreciation_run_day & depreciation_cutoff_day
        $this->actingAs($this->adminUser)
            ->put(route('depreciations.settings.update'), [
                'depreciation_run_day'    => 25,
                'depreciation_cutoff_day' => 10,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame(25, $this->tenant->depreciation_run_day);
        $this->assertSame(10, $this->tenant->depreciation_cutoff_day);
    }

    private function makeCoa(string $code, string $name, string $type, string $normal): ChartOfAccount
    {
        return ChartOfAccount::withoutGlobalScopes()->create([
            'tenant_id'      => $this->tenant->tenant_id,
            'account_code'   => $code,
            'account_name'   => $name,
            'account_type'   => $type,
            'normal_balance' => $normal,
        ]);
    }

    private function accountDebitMinusCredit(int $accountId): float
    {
        $totals = JournalEntry::query()
            ->join('journal_headers', 'journal_entries.journal_id', '=', 'journal_headers.journal_id')
            ->where('journal_headers.tenant_id', $this->tenant->tenant_id)
            ->where('journal_entries.account_id', $accountId)
            ->selectRaw('COALESCE(SUM(journal_entries.debit), 0) as sum_debit, COALESCE(SUM(journal_entries.kredit), 0) as sum_kredit')
            ->first();

        return round((float) ($totals->sum_debit ?? 0) - (float) ($totals->sum_kredit ?? 0), 2);
    }

    private function makeAssetInSecondCategory(): Asset
    {
        return Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->msnCategory->category_id,
            'asset_code'          => 'AST-MSN-2026-8101',
            'asset_name'          => 'Mesin Produksi Pembanding',
            'acquisition_date'    => '2026-10-10',
            'conversion_date'     => '2026-12-10',
            'acquisition_cost'    => 12000000.00,
            'book_value'          => 12000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);
    }
}
