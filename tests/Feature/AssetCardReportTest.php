<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Depreciation;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssetCardReportTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $akuntan;
    private JournalHeader $journal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Uji Kartu Aset',
            'subdomain'    => 'kartu-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $this->akuntan = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Akuntan Uji',
            'email'     => 'akuntan-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->journal = JournalHeader::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'no_ref'           => 'JRN-' . Str::upper(Str::random(8)),
            'transaction_date' => '2026-01-31',
            'description'      => 'Jurnal Penyusutan Uji',
        ]);

        $this->actingAs($this->akuntan);
    }

    public function test_category_filter_limits_asset_options_and_resets_mismatched_asset(): void
    {
        $categoryA = $this->makeCategory('KTA', 'Kategori A');
        $categoryB = $this->makeCategory('KTB', 'Kategori B');

        $assetA1 = $this->makeAsset($categoryA, 'AST-AAA-0001', 'Aset A Satu', '2026-01-10', 12000000);
        $assetA2 = $this->makeAsset($categoryA, 'AST-AAA-0002', 'Aset A Dua', '2026-02-10', 8000000);
        $assetB = $this->makeAsset($categoryB, 'AST-BBB-0001', 'Aset B Satu', '2026-03-10', 5000000);

        $this->get('/reports/asset-card?category_id=' . $categoryA->category_id)
            ->assertOk()
            ->assertSee($assetA1->asset_code)
            ->assertSee($assetA2->asset_code)
            ->assertDontSee($assetB->asset_code);

        // asset_id milik kategori lain harus direset ke aset pertama kategori terpilih.
        $this->get('/reports/asset-card?category_id=' . $categoryA->category_id . '&asset_id=' . $assetB->asset_id)
            ->assertOk()
            ->assertSee($assetA1->asset_code)
            ->assertSee($assetA2->asset_code)
            ->assertDontSee($assetB->asset_code);
    }

    public function test_date_range_keeps_cumulative_balances_from_before_start_date(): void
    {
        $category = $this->makeCategory('MSN', 'Peralatan dan Mesin');
        $asset = $this->makeAsset($category, 'AST-MSN-0001', 'Mesin Uji', '2026-01-10', 12000000);

        foreach (['2026-01' => 1000000, '2026-02' => 2000000, '2026-03' => 3000000] as $period => $accumulated) {
            Depreciation::withoutGlobalScopes()->create([
                'tenant_id'               => $this->tenant->tenant_id,
                'asset_id'                => $asset->asset_id,
                'journal_id'              => $this->journal->journal_id,
                'period'                  => $period,
                'depreciation_amount'     => 1000000,
                'accumulated_depreciation' => $accumulated,
            ]);
        }

        $response = $this->get('/reports/asset-card?asset_id=' . $asset->asset_id . '&start_date=2026-03-01');

        $response->assertOk()
            // Baris sebelum start_date disembunyikan...
            ->assertDontSee('Perolehan Awal Aset')
            // ...tetapi saldo awal tetap terakumulasi dari riwayat sebelumnya.
            ->assertSee('Saldo Awal per 01 Maret 2026')
            ->assertSee('Rp 2.000.000')
            ->assertSee('Rp 10.000.000')
            // Baris Maret memakai akumulasi penuh (3jt -> NBV 9jt), bukan reset ke 0.
            ->assertSee('Rp 3.000.000')
            ->assertSee('Rp 9.000.000')
            ->assertSee('Saldo Akhir s/d Tanggal Filter');

        $csv = $this->get('/reports/asset-card/export?asset_id=' . $asset->asset_id . '&start_date=2026-03-01')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('SALDO AWAL SEBELUM 2026-03-01', $csv);
        $this->assertStringContainsString('2.000.000,00', $csv);
        $this->assertStringContainsString('10.000.000,00', $csv);
        $this->assertStringContainsString('9.000.000,00', $csv);
    }

    public function test_end_date_before_start_date_redirects_to_clean_page_with_error(): void
    {
        $category = $this->makeCategory('MSN', 'Peralatan dan Mesin');
        $asset = $this->makeAsset($category, 'AST-MSN-0001', 'Mesin Uji', '2026-01-10', 12000000);

        $query = '?asset_id=' . $asset->asset_id . '&start_date=2026-12-10&end_date=2026-12-01';

        // GET tidak boleh memantul ke URL berfilter yang sama (redirect loop).
        $this->followingRedirects()
            ->get('/reports/asset-card' . $query)
            ->assertOk()
            ->assertSee('Tanggal akhir tidak boleh lebih awal dari tanggal mulai.');

        $this->followingRedirects()
            ->get('/reports/asset-card/export' . $query)
            ->assertOk()
            ->assertSee('Tanggal akhir tidak boleh lebih awal dari tanggal mulai.');
    }

    private function makeCategory(string $code, string $name): AssetCategory
    {
        return AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => $code,
            'category_name'       => $name,
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);
    }

    private function makeAsset(
        AssetCategory $category,
        string $code,
        string $name,
        string $acquisitionDate,
        float $cost
    ): Asset {
        return Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $category->category_id,
            'asset_code'          => $code,
            'asset_name'          => $name,
            'acquisition_date'    => $acquisitionDate,
            'acquisition_cost'    => $cost,
            'book_value'          => $cost,
            'residual_value'      => '0.00',
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);
    }

    public function test_asset_card_displays_next_month_estimate_using_book_value_for_double_declining(): void
    {
        $category = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 4,
            'depreciation_method' => 'declining_balance',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        // Aset DDB 4 tahun (50%/thn): acquisition_cost = 24.000.000, book_value = 23.000.000
        // Estimasi bulan berikutnya = 23.000.000 * 50% / 12 = 958.333,33 -> Rp 958.333
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $category->category_id,
            'asset_code'          => 'AST-IT-2026-8801',
            'asset_name'          => 'Server DDB Kartu Aset',
            'acquisition_date'    => '2026-10-01',
            'acquisition_cost'    => 24000000.00,
            'book_value'          => 23000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $this->get(route('reports.asset-card', ['asset_id' => $asset->asset_id]))
            ->assertOk()
            ->assertSee('Estimasi Beban Bulan Berikutnya (Rp)')
            ->assertSee('Rp 958.333');
    }
}
