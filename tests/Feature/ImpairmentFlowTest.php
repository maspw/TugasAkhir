<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\Depreciation;
use App\Models\Impairment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ImpairmentFlowTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $staffAset;
    private User $pimpinan;
    private AssetCategory $msnCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Impairment Test',
            'subdomain'    => 'imp-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->staffAset = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'staff_imp',
            'email'     => 'staff-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->pimpinan = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'pimpinan_imp',
            'email'     => 'pimpinan-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'pimpinan',
        ]);

        $coas = [
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['1-2195', 'Akumulasi Penurunan Nilai Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['5-1100', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit'],
            ['5-1200', 'Rugi Penurunan Nilai Aset Tetap', 'Beban Operasional', 'debit'],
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

        // Mesin 5 tahun = 60 bulan, straight_line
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

    public function test_impairment_uses_max_recoverable_amount_posts_journal_and_updates_asset(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->msnCategory->category_id,
            'asset_code'          => 'AST-MSN-2026-7701',
            'asset_name'          => 'Mesin Bubut CNC',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 60000000.00,
            'book_value'          => 60000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        // Recoverable >= book_value harus ditolak
        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $asset->asset_id,
                'impairment_date'       => '2026-11-15',
                'fair_value_less_costs' => 65000000,
                'value_in_use'          => 58000000,
                'reason'                => 'Uji nilai lebih tinggi',
            ])
            ->assertSessionHasErrors('recoverable_amount');

        // FVLCD = 40jt, VIU = 45jt -> recoverable = 45jt, loss = 15jt
        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $asset->asset_id,
                'impairment_date'       => '2026-11-15',
                'fair_value_less_costs' => 40000000,
                'value_in_use'          => 45000000,
                'reason'                => 'Kerusakan komponen utama',
            ])
            ->assertRedirect(route('impairments.index'));

        $asset->refresh();
        $this->assertEquals(45000000.00, (float) $asset->book_value);
        $this->assertEquals(15000000.00, (float) $asset->accumulated_impairment);

        $impairment = Impairment::withoutGlobalScopes()->where('asset_id', $asset->asset_id)->firstOrFail();
        $this->assertEquals(45000000.00, (float) $impairment->recoverable_amount);
        $this->assertEquals(15000000.00, (float) $impairment->impairment_loss);
        $this->assertStringStartsWith('IMP-202611-', $impairment->journal->no_ref);

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $impairment->journal_id,
            'debit'      => '15000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $impairment->journal_id,
            'debit'      => '0.00',
            'kredit'     => '15000000.00',
        ]);
    }

    public function test_depreciation_after_impairment_uses_new_carrying_amount_divided_by_remaining_life(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->msnCategory->category_id,
            'asset_code'          => 'AST-MSN-2026-7702',
            'asset_name'          => 'Mesin Press',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 60000000.00,
            'book_value'          => 60000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        // Bulan 1 (2026-10): 60jt / 60 bln = 1.000.000 -> sisa book_value = 59.000.000, sisa umur = 59 bln
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-10');

        // Impairment pada 2026-11: recoverable = 29.500.000
        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $asset->asset_id,
                'impairment_date'       => '2026-11-10',
                'fair_value_less_costs' => 29500000,
                'reason'                => 'Penurunan nilai pasar signifikan',
            ])
            ->assertRedirect();

        // Bulan 2 (2026-11): 29.500.000 / 59 bln = 500.000
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-11');

        $depMonth2 = (float) Depreciation::withoutGlobalScopes()
            ->where('asset_id', $asset->asset_id)
            ->where('period', '2026-11')
            ->value('depreciation_amount');

        $this->assertEquals(500000.00, $depMonth2);
    }

    public function test_period_lock_and_role_restriction_on_impairments(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->msnCategory->category_id,
            'asset_code'          => 'AST-MSN-2026-7703',
            'asset_name'          => 'Mesin Uji Lock',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 60000000.00,
            'book_value'          => 60000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        // Pimpinan ditolak 403 saat akses create/store
        $this->actingAs($this->pimpinan)
            ->get('/impairments/create')
            ->assertForbidden();

        // Tutup periode 2026-10
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-10');

        // Catat impairment pada periode tertutup 2026-10 harus ditolak
        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $asset->asset_id,
                'impairment_date'       => '2026-10-20',
                'fair_value_less_costs' => 40000000,
                'reason'                => 'Backdate ke periode tertutup',
            ])
            ->assertSessionHasErrors('impairment_date');
    }
}
