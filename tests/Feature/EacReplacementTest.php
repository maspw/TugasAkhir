<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ReplacementRecommendation;
use App\Models\SalvagePrediction;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EacReplacementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EacReplacementTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $staffA;
    private User $pimpinanA;
    private User $teknisiA;
    private User $staffB;
    private AssetCategory $catA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'company_name' => 'PT EAC Tenant A',
            'subdomain'    => 'eac-a-' . uniqid(),
            'status'       => 'active',
        ]);
        $this->tenantB = Tenant::create([
            'company_name' => 'PT EAC Tenant B',
            'subdomain'    => 'eac-b-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->staffA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'staff_eac',
            'email'     => 'staff-eac-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->pimpinanA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'pimpinan_eac',
            'email'     => 'pimpinan-eac-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'pimpinan',
        ]);

        $this->teknisiA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'teknisi_eac',
            'email'     => 'teknisi-eac-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'teknisi',
        ]);

        $this->staffB = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->tenant_id,
            'username'  => 'staff_eac_b',
            'email'     => 'staff-eac-b-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->catA = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantA->tenant_id,
            'category_code'       => 'MSN',
            'category_name'       => 'Peralatan dan Mesin',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);
    }

    public function test_crf_and_eac_formulas_including_zero_discount_rate(): void
    {
        $service = app(EacReplacementService::class);

        // Zero discount rate: CRF = 1 / 4 = 0.25; EAC = ((100jt - 20jt) * 0.25) + 5jt = 25jt
        $this->assertEqualsWithDelta(0.25, $service->calculateCrf(0.0, 4), 0.0001);
        $this->assertEquals(25000000.00, $service->calculateEac(100000000, 20000000, 5000000, 0.0, 4));

        // 10% discount rate, 5 tahun: CRF(0.10, 5) = 0.2637974808
        // PV(S=10jt) = 10jt / 1.1^5 = 6.209.213,23
        // EAC = ((100jt - 6.209.213,23) * 0.2637974808) + 8jt = 32.741.773,27
        $crf = $service->calculateCrf(0.10, 5);
        $this->assertEqualsWithDelta(0.26379748, $crf, 0.000001);
        $this->assertEqualsWithDelta(
            32741773.27,
            $service->calculateEac(100000000, 10000000, 8000000, 0.10, 5),
            0.05
        );
    }

    public function test_prefill_defender_data_pulls_latest_mlr_salvage_prediction(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantA->tenant_id,
            'category_id'         => $this->catA->category_id,
            'asset_code'          => 'AST-MSN-2026-4401',
            'asset_name'          => 'Mesin Prefill MLR',
            'acquisition_date'    => '2025-01-01',
            'acquisition_cost'    => 100000000.00,
            'book_value'          => 70000000.00,
            'residual_value'      => 10000000.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        SalvagePrediction::withoutGlobalScopes()->create([
            'tenant_id'               => $this->tenantA->tenant_id,
            'asset_id'                => $asset->asset_id,
            'prediction_date'         => '2026-12-31',
            'predicted_salvage_value' => 58500000.00,
            'model_source'            => 'hybrid_benchmark',
            'created_by'              => $this->staffA->user_id,
        ]);

        $prefill = app(EacReplacementService::class)->prefillDefenderData($asset);
        $this->assertTrue($prefill['has_mlr_prediction']);
        $this->assertEquals(58500000.00, $prefill['defender_current_value']);
    }

    public function test_recommendation_status_replace_now_and_retain(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantA->tenant_id,
            'category_id'         => $this->catA->category_id,
            'asset_code'          => 'AST-MSN-2026-4402',
            'asset_name'          => 'Mesin Uji Status EAC',
            'acquisition_date'    => '2024-01-01',
            'acquisition_cost'    => 100000000.00,
            'book_value'          => 50000000.00,
            'residual_value'      => 10000000.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        // Kasus 1: replace_now (Defender EAC 45jt > Challenger EAC 25jt)
        $this->actingAs($this->staffA)
            ->post('/recommendations/eac', [
                'asset_id'                  => $asset->asset_id,
                'analysis_date'             => '2026-12-15',
                'discount_rate_percent'     => 10,
                'defender_current_value'    => 50000000,
                'defender_terminal_salvage' => 10000000,
                'defender_remaining_years'  => 2,
                'defender_annual_opex'      => 20000000,
                'challenger_name'           => 'Mesin Baru Hemat Energi',
                'challenger_cost'           => 80000000,
                'challenger_salvage'        => 15000000,
                'challenger_life_years'     => 6,
                'challenger_annual_opex'    => 6000000,
            ])
            ->assertRedirect();

        $replaceRec = ReplacementRecommendation::withoutGlobalScopes()->latest('replacement_recommendation_id')->firstOrFail();
        $this->assertSame('replace_now', $replaceRec->recommendation_status);
        $this->assertGreaterThan(0, (float) $replaceRec->annual_savings);

        // Kasus 2: retain (Defender sangat ekonomis dibanding Challenger)
        $this->actingAs($this->staffA)
            ->post('/recommendations/eac', [
                'asset_id'                  => $asset->asset_id,
                'analysis_date'             => '2026-12-15',
                'discount_rate_percent'     => 10,
                'defender_current_value'    => 20000000,
                'defender_terminal_salvage' => 10000000,
                'defender_remaining_years'  => 3,
                'defender_annual_opex'      => 2000000,
                'challenger_name'           => 'Mesin Mahal',
                'challenger_cost'           => 200000000,
                'challenger_salvage'        => 20000000,
                'challenger_life_years'     => 5,
                'challenger_annual_opex'    => 10000000,
            ])
            ->assertRedirect();

        $retainRec = ReplacementRecommendation::withoutGlobalScopes()->latest('replacement_recommendation_id')->firstOrFail();
        $this->assertSame('retain', $retainRec->recommendation_status);
    }

    public function test_role_access_and_tenant_isolation(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantA->tenant_id,
            'category_id'         => $this->catA->category_id,
            'asset_code'          => 'AST-MSN-2026-4403',
            'asset_name'          => 'Mesin Uji Role EAC',
            'acquisition_date'    => '2025-01-01',
            'acquisition_cost'    => 100000000.00,
            'book_value'          => 80000000.00,
            'residual_value'      => 10000000.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        $recA = ReplacementRecommendation::withoutGlobalScopes()->create([
            'tenant_id'                 => $this->tenantA->tenant_id,
            'asset_id'                  => $asset->asset_id,
            'forecast_year'             => 2026,
            'estimated_salvage_value'   => 80000000,
            'eac_value'                 => 25000000,
            'recommendation'            => 'Pertahankan Aset',
            'analysis_date'             => '2026-12-15',
            'discount_rate'             => 0.1000,
            'defender_current_value'    => 80000000,
            'defender_terminal_salvage' => 10000000,
            'defender_remaining_years'  => 4,
            'defender_annual_opex'      => 3000000,
            'defender_eac'              => 25000000,
            'challenger_name'           => 'Kandidat X',
            'challenger_cost'           => 120000000,
            'challenger_salvage'        => 15000000,
            'challenger_life_years'     => 5,
            'challenger_annual_opex'    => 5000000,
            'challenger_eac'            => 35000000,
            'annual_savings'            => -10000000,
            'recommendation_status'     => 'retain',
            'created_by'                => $this->staffA->user_id,
        ]);

        // Pimpinan boleh lihat index & show (200), ditolak create/store (403)
        $this->actingAs($this->pimpinanA)->get('/recommendations/eac')->assertOk();
        $this->actingAs($this->pimpinanA)->get('/recommendations/eac/' . $recA->replacement_recommendation_id)->assertOk();
        $this->actingAs($this->pimpinanA)->post('/recommendations/eac', [])->assertForbidden();

        // Teknisi ditolak 403
        $this->actingAs($this->teknisiA)->get('/recommendations/eac')->assertForbidden();
        $this->actingAs($this->teknisiA)->post('/recommendations/eac', [])->assertForbidden();

        // Tenant B tidak dapat melihat detail rekomendasi Tenant A (404/403 karena Global Scope)
        $this->actingAs($this->staffB)
            ->get('/recommendations/eac/' . $recA->replacement_recommendation_id)
            ->assertNotFound();
    }
}
