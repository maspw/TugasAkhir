<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDisposal;
use App\Models\JournalHeader;
use App\Models\PostAcquisitionCost;
use App\Models\SalvagePrediction;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SalvagePredictionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SalvagePredictionTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $staffA;
    private User $pimpinanA;
    private User $teknisiA;
    private AssetCategory $catA;
    private AssetCategory $catB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'company_name' => 'PT MLR Tenant A',
            'subdomain'    => 'mlr-a-' . uniqid(),
            'status'       => 'active',
        ]);
        $this->tenantB = Tenant::create([
            'company_name' => 'PT MLR Tenant B',
            'subdomain'    => 'mlr-b-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->staffA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'staff_mlr',
            'email'     => 'staff-mlr-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->pimpinanA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'pimpinan_mlr',
            'email'     => 'pimpinan-mlr-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'pimpinan',
        ]);

        $this->teknisiA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->tenant_id,
            'username'  => 'teknisi_mlr',
            'email'     => 'teknisi-mlr-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'teknisi',
        ]);

        $this->catA = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantA->tenant_id,
            'category_code'       => 'KND',
            'category_name'       => 'Kendaraan Operasional',
            'useful_life_years'   => 8,
            'depreciation_method' => 'declining_balance',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2110',
        ]);

        $this->catB = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenantB->tenant_id,
            'category_code'       => 'KND',
            'category_name'       => 'Kendaraan Tenant B',
            'useful_life_years'   => 8,
            'depreciation_method' => 'declining_balance',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2110',
        ]);
    }

    public function test_ols_solver_produces_accurate_bounded_predictions_on_historical_dataset(): void
    {
        // Buat 7 data disposal historis linear:
        // Y = 1.000.000 + 0.6 * X1 - 100.000 * X2 + 0.2 * X3 - 0.5 * X4
        $rows = [
            [100000000, 12, 5000000, 2000000],
            [120000000, 24, 8000000, 0],
            [80000000,  36, 3000000, 4000000],
            [150000000, 18, 10000000, 1000000],
            [90000000,  48, 6000000, 5000000],
            [200000000, 30, 12000000, 0],
            [110000000, 42, 4000000, 3000000],
        ];

        foreach ($rows as $idx => [$x1, $x2, $x3, $x4]) {
            $y = 1000000 + (0.6 * $x1) - (100000 * $x2) + (0.2 * $x3) - (0.5 * $x4);
            $this->seedHistoricalDisposal($this->tenantA, $this->catA, $this->staffA, "HIST-{$idx}", $x1, $x2, $x3, $x4, $y);
        }

        // Aset aktif untuk diprediksi pada umur 24 bulan:
        // X1=100jt, X2=24, X3=5jt, X4=0 -> Y_true = 1jt + 60jt - 2.4jt + 1jt = 59.600.000
        $activeAsset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenantA->tenant_id,
            'category_id'            => $this->catA->category_id,
            'asset_code'             => 'AST-KND-2026-0101',
            'asset_name'             => 'Truk Aktif Uji OLS',
            'acquisition_date'       => '2025-01-01',
            'acquisition_cost'       => 100000000.00,
            'book_value'             => 70000000.00,
            'residual_value'         => 10000000.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'declining_balance',
            'status'                 => 'active',
        ]);

        PostAcquisitionCost::withoutGlobalScopes()->create([
            'tenant_id'          => $this->tenantA->tenant_id,
            'asset_id'           => $activeAsset->asset_id,
            'journal_id'         => $this->createJournal($this->tenantA->tenant_id, "OPX-ACT-1")->journal_id,
            'created_by_user_id' => $this->staffA->user_id,
            'cost_type'          => 'opex',
            'transaction_date'   => '2025-06-01',
            'amount'             => 5000000.00,
            'description'        => 'Servis berkala',
        ]);

        $prediction = app(SalvagePredictionService::class)
            ->predictForAsset($activeAsset, '2027-01-01', $this->staffA->user_id);

        $this->assertSame('historical_ols', $prediction->model_source);
        $this->assertGreaterThanOrEqual(0.0, (float) $prediction->r_squared);
        $this->assertLessThanOrEqual(1.0, (float) $prediction->r_squared);
        $this->assertEqualsWithDelta(59600000.00, (float) $prediction->predicted_salvage_value, 10000.0);
        $this->assertGreaterThanOrEqual(0.0, (float) $prediction->predicted_salvage_value);
        $this->assertLessThanOrEqual((float) $activeAsset->acquisition_cost, (float) $prediction->predicted_salvage_value);
    }

    public function test_cold_start_fallback_uses_hybrid_benchmark_without_singular_matrix(): void
    {
        $activeAsset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenantA->tenant_id,
            'category_id'            => $this->catA->category_id,
            'asset_code'             => 'AST-KND-2026-0102',
            'asset_name'             => 'Mobil Cold Start',
            'acquisition_date'       => '2026-01-01',
            'acquisition_cost'       => 80000000.00,
            'book_value'             => 70000000.00,
            'residual_value'         => 8000000.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'declining_balance',
            'status'                 => 'active',
        ]);

        $prediction = app(SalvagePredictionService::class)
            ->predictForAsset($activeAsset, '2027-01-01', $this->staffA->user_id);

        $this->assertSame('hybrid_benchmark', $prediction->model_source);
        $this->assertGreaterThanOrEqual(0.0, (float) $prediction->predicted_salvage_value);
        $this->assertLessThanOrEqual(80000000.00, (float) $prediction->predicted_salvage_value);
    }

    public function test_role_access_and_tenant_isolation(): void
    {
        $activeAsset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenantA->tenant_id,
            'category_id'            => $this->catA->category_id,
            'asset_code'             => 'AST-KND-2026-0103',
            'asset_name'             => 'Aset Uji Role & Tenant',
            'acquisition_date'       => '2026-01-01',
            'acquisition_cost'       => 100000000.00,
            'book_value'             => 90000000.00,
            'residual_value'         => 10000000.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'declining_balance',
            'status'                 => 'active',
        ]);

        // Seed 6 data disposal di Tenant B dengan harga jual sangat berbeda
        $userB = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->tenant_id,
            'username'  => 'staff_b',
            'email'     => 'staff-b-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);
        for ($i = 0; $i < 6; $i++) {
            $this->seedHistoricalDisposal($this->tenantB, $this->catB, $userB, "TENB-{$i}", 100000000, 12 + ($i * 6), 1000000, 0, 5000000);
        }

        // Tenant A tetap memakai hybrid_benchmark (tidak terpengaruh 6 disposal milik Tenant B)
        $modelA = app(SalvagePredictionService::class)->trainModel($this->tenantA->tenant_id);
        $this->assertSame('hybrid_benchmark', $modelA['model_source']);

        // Teknisi ditolak 403 pada GET & POST
        $this->actingAs($this->teknisiA)->get('/predictions/salvage')->assertForbidden();
        $this->actingAs($this->teknisiA)->post('/predictions/salvage', [])->assertForbidden();

        // Pimpinan boleh GET (200), ditolak POST (403)
        $this->actingAs($this->pimpinanA)->get('/predictions/salvage')->assertOk();
        $this->actingAs($this->pimpinanA)->post('/predictions/salvage', [
            'mode'            => 'batch',
            'prediction_date' => '2027-12-31',
        ])->assertForbidden();

        // Staff Aset boleh POST batch
        $this->actingAs($this->staffA)->post('/predictions/salvage', [
            'mode'            => 'batch',
            'prediction_date' => '2027-12-31',
        ])->assertRedirect(route('predictions.salvage.index'));

        $this->assertTrue(
            SalvagePrediction::withoutGlobalScopes()->where('asset_id', $activeAsset->asset_id)->exists()
        );
    }

    private function createJournal(int $tenantId, string $ref): JournalHeader
    {
        return JournalHeader::withoutGlobalScopes()->create([
            'tenant_id'        => $tenantId,
            'no_ref'           => $ref . '-' . uniqid(),
            'transaction_date' => '2026-01-01',
            'description'      => 'Jurnal uji MLR',
        ]);
    }

    private function seedHistoricalDisposal(
        Tenant $tenant,
        AssetCategory $category,
        User $user,
        string $codeSuffix,
        float $x1,
        int $x2Months,
        float $x3Opex,
        float $x4Impairment,
        float $yProceeds
    ): void {
        $acqDate = now()->subMonths($x2Months)->toDateString();
        $dispDate = now()->toDateString();

        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $tenant->tenant_id,
            'category_id'            => $category->category_id,
            'asset_code'             => 'AST-' . $codeSuffix,
            'asset_name'             => 'Aset Historis ' . $codeSuffix,
            'acquisition_date'       => $acqDate,
            'acquisition_cost'       => $x1,
            'book_value'             => 0.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => $x4Impairment,
            'depreciation_method'    => 'declining_balance',
            'status'                 => 'disposed',
        ]);

        if ($x3Opex > 0) {
            PostAcquisitionCost::withoutGlobalScopes()->create([
                'tenant_id'          => $tenant->tenant_id,
                'asset_id'           => $asset->asset_id,
                'journal_id'         => $this->createJournal($tenant->tenant_id, "OPX-{$codeSuffix}")->journal_id,
                'created_by_user_id' => $user->user_id,
                'cost_type'          => 'opex',
                'transaction_date'   => $acqDate,
                'amount'             => $x3Opex,
                'description'        => 'OpEx historis',
            ]);
        }

        AssetDisposal::withoutGlobalScopes()->create([
            'tenant_id'                         => $tenant->tenant_id,
            'asset_id'                          => $asset->asset_id,
            'journal_id'                        => $this->createJournal($tenant->tenant_id, "DISP-{$codeSuffix}")->journal_id,
            'disposal_date'                     => $dispDate,
            'disposal_type'                     => 'sale',
            'proceeds_amount'                   => $yProceeds,
            'acquisition_cost_snapshot'         => $x1,
            'accumulated_depreciation_snapshot' => 0.00,
            'accumulated_impairment_snapshot'   => $x4Impairment,
            'book_value_snapshot'               => $x1,
            'gain_loss_amount'                  => $yProceeds - $x1,
            'notes'                             => 'Penjualan historis uji MLR',
            'created_by'                        => $user->user_id,
        ]);
    }
}
