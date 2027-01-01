<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\ReplacementRecommendation;
use App\Models\SalvagePrediction;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use App\Services\ExecutiveDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExecutiveDashboardTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $pimpinanA;
    private User $staffA;
    private User $teknisiA;
    private User $pimpinanB;
    private AssetCategory $catA;
    private AssetCategory $catB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'company_name' => 'PT Exec Tenant A',
            'subdomain'    => 'exec-a-' . uniqid(),
            'status'       => 'active',
        ]);
        $this->tenantB = Tenant::create([
            'company_name' => 'PT Exec Tenant B',
            'subdomain'    => 'exec-b-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->pimpinanA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'pimpinan_exec_a',
            'email'     => 'pimpinan-exec-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'pimpinan',
            'is_active' => true,
        ]);

        $this->staffA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'staff_exec_a',
            'email'     => 'staff-exec-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $this->teknisiA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'teknisi_exec_a',
            'email'     => 'teknisi-exec-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'teknisi',
            'is_active' => true,
        ]);

        $this->pimpinanB = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->tenant_id,
            'username'  => 'pimpinan_exec_b',
            'email'     => 'pimpinan-exec-b-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'pimpinan',
            'is_active' => true,
        ]);

        foreach ([$this->tenantA, $this->tenantB] as $tenant) {
            foreach ([
                ['1-2100', 'Aset Tetap', 'Aset Tidak Lancar', 'debit'],
                ['1-2190', 'Akumulasi Penyusutan', 'Kontra-Aset', 'kredit'],
                ['1-2195', 'Akumulasi Impairment', 'Kontra-Aset', 'kredit'],
                ['5-1100', 'Beban Penyusutan', 'Beban Operasional', 'debit'],
                ['7-1100', 'Rugi Penurunan Nilai', 'Beban Lain-Lain', 'debit'],
            ] as [$code, $name, $type, $normal]) {
                ChartOfAccount::withoutGlobalScopes()->create([
                    'tenant_id'      => $tenant->tenant_id,
                    'account_code'   => $code,
                    'account_name'   => $name,
                    'account_type'   => $type,
                    'normal_balance' => $normal,
                ]);
            }
        }

        $this->catA = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantA->tenant_id,
            'category_code'       => 'MSN',
            'category_name'       => 'Peralatan dan Mesin',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->catB = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantB->tenant_id,
            'category_code'       => 'MSN',
            'category_name'       => 'Mesin Tenant B',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);
    }

    public function test_executive_kpi_aggregation_and_tenant_isolation(): void
    {
        // Tenant A: 1 aset Rp 60jt, susut 1jt (2026-10), impair 9jt (NBV -> 50jt), MLR 52jt, EAC savings 4jt
        $assetA = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenantA->tenant_id,
            'category_id'            => $this->catA->category_id,
            'asset_code'             => 'AST-MSN-2026-3301',
            'asset_name'             => 'Mesin Tenant A',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 60000000.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'active',
        ]);

        app(DepreciationService::class)->postBatch($this->tenantA->tenant_id, '2026-10');

        $this->actingAs($this->staffA)
            ->post('/impairments', [
                'asset_id'              => $assetA->asset_id,
                'impairment_date'       => '2026-11-05',
                'fair_value_less_costs' => 50000000,
                'reason'                => 'Uji impairment exec',
            ])
            ->assertRedirect();

        SalvagePrediction::withoutGlobalScopes()->create([
            'tenant_id'               => $this->tenantA->tenant_id,
            'asset_id'                => $assetA->asset_id,
            'prediction_date'         => '2026-12-31',
            'predicted_salvage_value' => 52000000.00,
            'model_source'            => 'hybrid_benchmark',
            'created_by'              => $this->staffA->user_id,
        ]);

        ReplacementRecommendation::withoutGlobalScopes()->create([
            'tenant_id'                 => $this->tenantA->tenant_id,
            'asset_id'                  => $assetA->asset_id,
            'forecast_year'             => 2026,
            'estimated_salvage_value'   => 52000000,
            'eac_value'                 => 20000000,
            'recommendation'            => 'Ganti Aset',
            'analysis_date'             => '2026-12-15',
            'discount_rate'             => 0.1000,
            'defender_current_value'    => 52000000,
            'defender_terminal_salvage' => 0,
            'defender_remaining_years'  => 4,
            'defender_annual_opex'      => 10000000,
            'defender_eac'              => 20000000,
            'challenger_name'           => 'Mesin Baru',
            'challenger_cost'           => 70000000,
            'challenger_salvage'        => 10000000,
            'challenger_life_years'     => 6,
            'challenger_annual_opex'    => 4000000,
            'challenger_eac'            => 16000000,
            'annual_savings'            => 4000000,
            'recommendation_status'     => 'replace_now',
            'created_by'                => $this->staffA->user_id,
        ]);

        // Tenant B: aset Rp 500jt (tidak boleh bocor ke Tenant A)
        $assetB = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantB->tenant_id,
            'category_id'         => $this->catB->category_id,
            'asset_code'          => 'AST-MSN-2026-3399',
            'asset_name'          => 'Mesin Tenant B',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 500000000.00,
            'book_value'          => 500000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        ReplacementRecommendation::withoutGlobalScopes()->create([
            'tenant_id'             => $this->tenantB->tenant_id,
            'asset_id'              => $assetB->asset_id,
            'forecast_year'         => 2026,
            'estimated_salvage_value' => 450000000,
            'eac_value'             => 90000000,
            'recommendation'        => 'Ganti Aset',
            'analysis_date'         => '2026-12-15',
            'annual_savings'        => 50000000,
            'recommendation_status' => 'replace_now',
            'created_by'            => $this->pimpinanB->user_id,
        ]);

        $summary = app(ExecutiveDashboardService::class)->getExecutiveSummary($this->tenantA->tenant_id, 2026);
        $kpis = $summary['kpis'];

        $this->assertSame(1, $kpis['total_active_assets']);
        $this->assertEquals(60000000.00, $kpis['total_acquisition_cost']);
        $this->assertEquals(1000000.00, $kpis['total_accumulated_depreciation']);
        $this->assertEquals(9000000.00, $kpis['total_accumulated_impairment']);
        $this->assertEquals(50000000.00, $kpis['total_net_book_value']);
        $this->assertEquals(52000000.00, $kpis['total_projected_resale_value']);
        $this->assertEquals(2000000.00, $kpis['unrealized_resale_gap']);
        $this->assertEquals(4000000.00, $kpis['potential_annual_eac_savings']);
    }

    public function test_role_access_and_pimpinan_login_redirect(): void
    {
        // Pimpinan login -> redirect ke /executive-dashboard
        $this->post('/login', [
            'email'    => $this->pimpinanA->email,
            'password' => 'password',
        ])->assertRedirect(route('executive.dashboard'));

        $this->actingAs($this->pimpinanA)
            ->get(route('executive.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Eksekutif Manajemen Aset');

        // Staff Aset & Teknisi ditolak 403
        $this->actingAs($this->staffA)->get(route('executive.dashboard'))->assertForbidden();
        $this->actingAs($this->teknisiA)->get(route('executive.dashboard'))->assertForbidden();
    }
}
