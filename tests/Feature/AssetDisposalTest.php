<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDisposal;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AssetDisposalTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $staffAset;
    private User $teknisi;
    private AssetCategory $msnCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Disposal Test',
            'subdomain'    => 'disp-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->staffAset = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'staff_disp',
            'email'     => 'staff-disp-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->teknisi = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'teknisi_disp',
            'email'     => 'teknisi-disp-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'teknisi',
        ]);

        $coas = [
            ['1-1100', 'Kas / Bank', 'Aset Lancar', 'debit'],
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['1-2195', 'Akumulasi Penurunan Nilai Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['4-1100', 'Laba Pelepasan Aset Tetap', 'Pendapatan', 'kredit'],
            ['5-1100', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit'],
            ['5-1200', 'Rugi Penurunan Nilai Aset Tetap', 'Beban Operasional', 'debit'],
            ['5-1300', 'Rugi Pelepasan Aset Tetap', 'Beban Operasional', 'debit'],
        ];

        foreach ($coas as [$code, $name, $type, $normal]) {
            ChartOfAccount::withoutGlobalScopes()->create([
                'tenant_id'      => $this->tenant->tenant_id,
                'account_code'   => $code,
                'account_name'   => $name,
                'account_type'   => $type,
                'normal_balance' => $normal,
            ]);
        }

        $this->msnCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'MSN',
            'category_name'       => 'Peralatan dan Mesin',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);
    }

    public function test_sale_disposal_with_gain_posts_balanced_journal_and_closes_accounts(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenant->tenant_id,
            'category_id'            => $this->msnCategory->category_id,
            'asset_code'             => 'AST-MSN-2026-5501',
            'asset_name'             => 'Mesin Dijual Laba',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 60000000.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'active',
        ]);

        // Bulan 1 (2026-10): susut 1jt -> NBV 59jt
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-10');

        // Impairment pada 2026-11: NBV turun ke 50jt (impairment 9jt)
        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $asset->asset_id,
                'impairment_date'       => '2026-11-05',
                'fair_value_less_costs' => 50000000,
                'reason'                => 'Penurunan nilai sebelum jual',
            ])
            ->assertRedirect();

        // Jual pada 2026-11 seharga 55jt -> Laba 5jt
        $this->actingAs($this->staffAset)
            ->post('/disposals', [
                'asset_id'              => $asset->asset_id,
                'disposal_date'         => '2026-11-20',
                'disposal_type'         => 'sale',
                'proceeds_amount'       => 55000000,
                'buyer_or_recipient'    => 'PT Pembeli Jaya',
                'reference_document_no' => 'FJ-2026-001',
                'notes'                 => 'Penjualan mesin tidak terpakai',
            ])
            ->assertRedirect();

        $asset->refresh();
        $this->assertSame('disposed', $asset->status);
        $this->assertEquals(0.00, (float) $asset->book_value);

        $disposal = AssetDisposal::withoutGlobalScopes()->where('asset_id', $asset->asset_id)->firstOrFail();
        $this->assertEquals(5000000.00, (float) $disposal->gain_loss_amount);
        $this->assertStringStartsWith('DISP-202611-', $disposal->journal->no_ref);

        // Total Debit (55jt + 1jt + 9jt = 65jt) === Total Kredit (60jt + 5jt = 65jt)
        $totalDebit = (float) $disposal->journal->details()->sum('debit');
        $totalKredit = (float) $disposal->journal->details()->sum('kredit');
        $this->assertEquals(65000000.00, $totalDebit);
        $this->assertEquals(65000000.00, $totalKredit);
    }

    public function test_write_off_with_impairment_posts_loss_and_closes_impairment_account(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenant->tenant_id,
            'category_id'            => $this->msnCategory->category_id,
            'asset_code'             => 'AST-MSN-2026-5502',
            'asset_name'             => 'Mesin Dihapuskan',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 40000000.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 20000000.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'active',
        ]);

        $this->actingAs($this->staffAset)
            ->post('/disposals', [
                'asset_id'        => $asset->asset_id,
                'disposal_date'   => '2026-10-25',
                'disposal_type'   => 'write_off',
                'proceeds_amount' => 9999999, // harus dipaksa 0 untuk write_off
                'notes'           => 'Rusak total tidak bisa diperbaiki',
            ])
            ->assertRedirect();

        $disposal = AssetDisposal::withoutGlobalScopes()->where('asset_id', $asset->asset_id)->firstOrFail();
        $this->assertEquals(0.00, (float) $disposal->proceeds_amount);
        $this->assertEquals(-40000000.00, (float) $disposal->gain_loss_amount);

        // Debit 1-2195 (20jt) + Debit 5-1300 (40jt) === Kredit 1-2100 (60jt)
        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $disposal->journal_id,
            'debit'      => '20000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $disposal->journal_id,
            'debit'      => '40000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $disposal->journal_id,
            'debit'      => '0.00',
            'kredit'     => '60000000.00',
        ]);
    }

    public function test_disposed_asset_is_excluded_from_depreciation_and_rejected_by_impairment(): void
    {
        $disposedAsset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenant->tenant_id,
            'category_id'            => $this->msnCategory->category_id,
            'asset_code'             => 'AST-MSN-2026-5503',
            'asset_name'             => 'Mesin Sudah Disposed',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 0.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'disposed',
        ]);

        // Aset aktif pendamping agar batch 2026-10 bisa berjalan
        Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenant->tenant_id,
            'category_id'            => $this->msnCategory->category_id,
            'asset_code'             => 'AST-MSN-2026-5504',
            'asset_name'             => 'Mesin Aktif Pendamping',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 60000000.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'active',
        ]);

        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-10');

        $this->assertFalse(
            Depreciation::withoutGlobalScopes()->where('asset_id', $disposedAsset->asset_id)->exists()
        );

        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $disposedAsset->asset_id,
                'impairment_date'       => '2026-11-10',
                'fair_value_less_costs' => 10000000,
                'reason'                => 'Uji aset disposed',
            ])
            ->assertSessionHasErrors('asset_id');
    }

    public function test_role_separation_allows_teknisi_to_view_index_but_forbids_create_and_store(): void
    {
        $this->actingAs($this->teknisi)
            ->get('/disposals')
            ->assertOk();

        $this->actingAs($this->teknisi)
            ->get('/disposals/create')
            ->assertForbidden();

        $this->actingAs($this->teknisi)
            ->post('/disposals', [])
            ->assertForbidden();
    }
}
