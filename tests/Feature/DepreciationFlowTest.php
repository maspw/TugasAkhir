<?php

namespace Tests\Feature;

use App\Models\AcquisitionItem;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use App\Services\LegacyAssetImportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class DepreciationFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_multi_method_depreciation_excludes_land_and_posts_to_1_2190(): void
    {
        [$tenant, $user, $categories] = $this->createIsolatedTenantFixture();
        $this->actingAs($user);

        $period = '2026-10';
        $nextPeriod = '2026-11';
        $acqDate = '2026-10-05';

        // 1. Tanah (non-depreciable) -> tidak boleh muncul di preview/posting penyusutan
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'vendor_name'      => 'PT Kawasan Industri',
            'acquisition_date' => $acqDate,
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Tanah Gudang Cikarang',
                'category_id' => $categories['TNH']->category_id,
                'quantity'    => 1,
                'unit_cost'   => '500000000',
            ]],
        ])->assertRedirect();

        $this->convertItem($tenant->tenant_id, 'Tanah Gudang Cikarang', 1, $acqDate);

        // 2. Peralatan IT (declining_balance, 4 thn -> rate 50% -> 48jt * 50% / 12 = 2.000.000/bln)
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'vendor_name'      => 'PT Tech Indonesia',
            'acquisition_date' => $acqDate,
            'items'            => [[
                'item_type'      => 'fixed_asset',
                'item_name'      => 'Server Rack Dell PowerEdge',
                'category_id'    => $categories['IT']->category_id,
                'quantity'       => 1,
                'unit_cost'      => '48000000',
                'residual_value' => '0',
            ]],
        ])->assertRedirect();

        $this->convertItem($tenant->tenant_id, 'Server Rack Dell PowerEdge', 1, $acqDate);

        // 3. Peralatan dan Mesin (straight_line, 5 thn = 60 bln -> 60jt / 60 = 1.000.000/bln)
        $this->post('/acquisitions', [
            'source_type'      => 'credit',
            'vendor_name'      => 'PT Mesin Industri',
            'acquisition_date' => $acqDate,
            'items'            => [[
                'item_type'      => 'fixed_asset',
                'item_name'      => 'Mesin Conveyor Sortir',
                'category_id'    => $categories['MSN']->category_id,
                'quantity'       => 1,
                'unit_cost'      => '60000000',
                'residual_value' => '0',
            ]],
        ])->assertRedirect();

        $this->convertItem($tenant->tenant_id, 'Mesin Conveyor Sortir', 1, $acqDate);

        $itAsset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->where('asset_name', 'Server Rack Dell PowerEdge')
            ->firstOrFail();

        $msnAsset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->where('asset_name', 'Mesin Conveyor Sortir')
            ->firstOrFail();

        $preview = app(DepreciationService::class)->previewBatch($tenant->tenant_id, $period);
        $expectedBatchTotal = number_format($preview['total_depreciation'], 2, '.', '');

        // Preview periode minimum: Tanah tidak muncul, badge metode tampil
        $this->get('/depreciations/create?period=' . $period)
            ->assertOk()
            ->assertDontSee('Tanah Gudang Cikarang')
            ->assertSee('Server Rack Dell PowerEdge')
            ->assertSee('Saldo Menurun Ganda (Tarif 50%)')
            ->assertSee('Mesin Conveyor Sortir')
            ->assertSee('Garis Lurus')
            ->assertSee('BALANCED');

        // Post batch penyusutan pada periode minimum
        $postResponse = $this->post('/depreciations', ['period' => $period]);
        $postResponse->assertRedirect();

        $expenseAcc = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->where('account_code', '5-1100')
            ->firstOrFail();

        $accumAcc = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->where('account_code', '1-2190')
            ->firstOrFail();

        $this->assertDatabaseHas('journal_entries', [
            'account_id' => $expenseAcc->account_id,
            'debit'      => $expectedBatchTotal,
            'kredit'     => '0.00',
        ]);

        $this->assertDatabaseHas('journal_entries', [
            'account_id' => $accumAcc->account_id,
            'debit'      => '0.00',
            'kredit'     => $expectedBatchTotal,
        ]);

        // Cek hasil per metode
        $itAsset->refresh();
        $this->assertEquals('46000000.00', $itAsset->book_value);

        $msnAsset->refresh();
        $this->assertEquals('59000000.00', $msnAsset->book_value);

        // Kunci periode sekuensial: setelah periode terposting, minimum bergeser satu bulan
        $this->get('/depreciations/create?period=' . $period)
            ->assertOk()
            ->assertSee('Periode minimum yang dapat diproses:')
            ->assertSee($nextPeriod)
            ->assertSessionHas('warning');

        // Backend menolak periode penyusutan yang sudah diposting atau mundur ke belakang
        $this->post('/depreciations', ['period' => $period])
            ->assertSessionHasErrors('period');
    }

    public function test_floor_guard_stops_at_residual_value_and_marks_fully_depreciated(): void
    {
        [$tenant, $user, $categories] = $this->createIsolatedTenantFixture();
        $this->actingAs($user);

        // Book value 5.150.000, residual_value 5.000.000 -> monthly DDB = 214.583,33 -> dibatasi floor guard 150.000
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $tenant->tenant_id,
            'category_id'         => $categories['IT']->category_id,
            'asset_code'          => 'AST-IT-' . Str::upper(Str::random(6)),
            'asset_name'          => 'Laptop Akhir Masa Manfaat',
            'acquisition_date'    => '2026-10-01',
            'conversion_date'     => '2026-10-01',
            'acquisition_cost'    => '48000000.00',
            'book_value'          => '5150000.00',
            'residual_value'      => '5000000.00',
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $this->post('/depreciations', ['period' => '2026-10'])->assertRedirect();

        $asset->refresh();
        $this->assertEquals('5000000.00', $asset->book_value);
        $this->assertEquals('fully_depreciated', $asset->status);

        $this->assertDatabaseHas('depreciations', [
            'asset_id'                 => $asset->asset_id,
            'period'                   => '2026-10',
            'depreciation_amount'      => '150000.00',
            'accumulated_depreciation' => '43000000.00',
        ]);
    }

    public function test_legacy_imported_asset_uses_initial_elapsed_months_and_matches_asset_card_estimate(): void
    {
        [$tenant, $user] = $this->createIsolatedTenantFixture();
        $this->actingAs($user);

        $legacyCode = 'LEG-SL-' . Str::upper(Str::random(6));

        // Impor aset lama: cost 12.000.000, acc_dep 4.000.000, book_value 8.000.000,
        // useful_life_months = 60, initial_elapsed_months = 20 -> sisa 40 bulan -> 8.000.000 / 40 = 200.000/bulan.
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, LegacyAssetImportService::HEADERS, ',', '"', '');
        fputcsv($handle, [
            $legacyCode,
            'Mesin Kemas Legacy',
            'MSN',
            '2025-02-01',
            12000000,
            4000000,
            0,
            8000000,
            0,
            60,
            'straight_line',
            'active',
            20,
        ], ',', '"', '');
        rewind($handle);
        $csvContent = (string) stream_get_contents($handle);
        fclose($handle);

        $this->post('/assets/import', [
            'file' => UploadedFile::fake()->createWithContent('legacy-sl.csv', $csvContent),
        ])->assertSessionHasNoErrors();

        $asset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->where('asset_code', $legacyCode)
            ->sole();

        $service = app(DepreciationService::class);

        // Estimasi fungsi tunggal & Preview Penyusutan harus identik = Rp 200.000 (bukan 8.000.000 / 60 = 133.333,33)
        $singleEstimate = $service->calculateSingleAssetMonthlyEstimate($asset);
        $this->assertSame(200000.0, $singleEstimate);

        $preview = $service->previewBatch($tenant->tenant_id, '2026-10');
        $this->assertSame(1, $preview['eligible_count']);
        $this->assertSame(200000.0, $preview['total_depreciation']);

        // Kartu Aset Tetap menampilkan estimasi bulan berikutnya yang sama persis dengan Preview Penyusutan
        $this->get(route('reports.asset-card', ['asset_id' => $asset->asset_id]))
            ->assertOk()
            ->assertSee('Estimasi Beban Bulan Berikutnya (Rp)')
            ->assertSee('Rp 200.000');

        // Eksekusi posting penyusutan bulan ke-21 (periode 2026-10)
        $this->post('/depreciations', ['period' => '2026-10'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $asset->refresh();
        $this->assertEquals('7800000.00', $asset->book_value);
        $this->assertEquals('4200000.00', $asset->accumulated_depreciation);

        // Bulan berikutnya: sisa 7.800.000 / 39 bulan = tetap konsisten Rp 200.000
        $this->assertSame(200000.0, $service->calculateSingleAssetMonthlyEstimate($asset));
    }

    public function test_ddb_final_month_sweeps_remaining_depreciable_balance_and_syncs_with_asset_card(): void
    {
        [$tenant, $user, $categories] = $this->createIsolatedTenantFixture();
        $this->actingAs($user);

        // Aset DDB 4 tahun (48 bulan), sudah melewati 47 bulan (remainingMonths === 1):
        // book_value = 3.450.000, residual_value = 500.000 -> wajib sapu bersih 2.950.000 (bukan DDB normal 143.750)
        $asset = new Asset([
            'tenant_id'                => $tenant->tenant_id,
            'category_id'              => $categories['IT']->category_id,
            'asset_code'               => 'AST-DDB-FINAL-' . Str::upper(Str::random(5)),
            'asset_name'               => 'Server DDB Bulan Terakhir',
            'acquisition_date'         => '2022-11-01',
            'conversion_date'          => '2022-11-01',
            'acquisition_cost'         => '48000000.00',
            'accumulated_depreciation' => '44550000.00',
            'book_value'               => '3450000.00',
            'residual_value'           => '500000.00',
            'initial_elapsed_months'   => 47,
            'depreciation_method'      => 'declining_balance',
            'status'                   => 'active',
        ]);
        $asset->forceFill([
            'useful_life_months' => 48,
            'useful_life_locked' => true,
        ]);
        $asset->save();

        $service = app(DepreciationService::class);

        $this->assertSame(2950000.0, $service->calculateSingleAssetMonthlyEstimate($asset));

        $preview = $service->previewBatch($tenant->tenant_id, '2026-10');
        $this->assertSame(2950000.0, $preview['total_depreciation']);

        // Kartu Aset menampilkan angka sweep Rp 2.950.000 yang identik dengan Preview Penyusutan
        $this->get(route('reports.asset-card', ['asset_id' => $asset->asset_id]))
            ->assertOk()
            ->assertSee('Rp 2.950.000');

        // Post penyusutan bulan terakhir -> book_value berhenti tepat di residual_value (500.000) & status fully_depreciated
        $this->post('/depreciations', ['period' => '2026-10'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $asset->refresh();
        $this->assertEquals('500000.00', $asset->book_value);
        $this->assertEquals('47500000.00', $asset->accumulated_depreciation);
        $this->assertSame('fully_depreciated', $asset->status);
        $this->assertSame(0.0, $service->calculateSingleAssetMonthlyEstimate($asset));
    }

    public function test_skipping_sequential_period_and_posting_future_period_are_rejected(): void
    {
        [$tenant, $user, $categories] = $this->createIsolatedTenantFixture();
        $this->actingAs($user);

        Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $tenant->tenant_id,
            'category_id'         => $categories['MSN']->category_id,
            'asset_code'          => 'AST-SEQ-' . Str::upper(Str::random(6)),
            'asset_name'          => 'Mesin Uji Urutan Periode',
            'acquisition_date'    => '2026-10-01',
            'conversion_date'     => '2026-10-01',
            'acquisition_cost'    => '12000000.00',
            'book_value'          => '12000000.00',
            'residual_value'      => '0.00',
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        $futurePeriod = Carbon::now()->addMonthNoOverflow()->format('Y-m');

        // 1. Sebelum ada riwayat penyusutan sekalipun, periode masa depan wajib ditolak
        $this->from('/depreciations/create')
            ->post('/depreciations', ['period' => $futurePeriod])
            ->assertSessionHasErrors('period');

        // 2. Post periode awal 2026-10 -> berhasil
        $this->post('/depreciations', ['period' => '2026-10'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // 3. Loncat bulan dari 2026-10 langsung ke 2026-12 (melewati 2026-11) -> wajib ditolak
        $skipResponse = $this->from('/depreciations/create')
            ->post('/depreciations', ['period' => '2026-12']);
        $skipResponse->assertSessionHasErrors('period');
        $this->assertStringContainsString(
            '2026-11',
            implode(' ', session('errors')->get('period'))
        );

        // 4. Periode masa depan setelah punya riwayat penyusutan juga wajib ditolak
        $futureResponse = $this->from('/depreciations/create')
            ->post('/depreciations', ['period' => $futurePeriod]);
        $futureResponse->assertSessionHasErrors('period');
        $this->assertStringContainsString(
            'masa depan',
            implode(' ', session('errors')->get('period'))
        );

        // 5. Periode berurutan berikutnya (2026-11) -> berhasil
        $this->post('/depreciations', ['period' => '2026-11'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    /**
     * @return array{0: Tenant, 1: User, 2: array<string, AssetCategory>}
     */
    private function createIsolatedTenantFixture(): array
    {
        $tenant = Tenant::create([
            'company_name'            => 'PT Uji Penyusutan Revisi 5',
            'subdomain'               => 'dep5-' . Str::lower(Str::random(6)),
            'status'                  => 'active',
            'depreciation_run_day'    => 28,
            'depreciation_cutoff_day' => 15,
        ]);

        $user = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->tenant_id,
            'username'  => 'Akuntan Penyusutan',
            'email'     => 'dep5-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $coas = [
            ['1-1100', 'Kas / Bank', 'Aset Lancar', 'debit'],
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['1-2105', 'Aset Tetap Belum Dikonversi', 'Aset Tidak Lancar', 'debit'],
            ['1-2120', 'Aset Tetap – Bangunan', 'Aset Tidak Lancar', 'debit'],
            ['1-2130', 'Aset Tetap – Tanah', 'Aset Tidak Lancar', 'debit'],
            ['1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['1-2195', 'Akumulasi Penurunan Nilai Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['2-1100', 'Utang Usaha', 'Liabilitas Jangka Pendek', 'kredit'],
            ['3-1100', 'Ekuitas / Saldo Awal Migrasi', 'Ekuitas', 'kredit'],
            ['5-1100', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit'],
        ];

        foreach ($coas as [$code, $name, $type, $normal]) {
            ChartOfAccount::withoutGlobalScopes()->create([
                'tenant_id'        => $tenant->tenant_id,
                'account_code'     => $code,
                'account_name'     => $name,
                'account_type'     => $type,
                'normal_balance'   => $normal,
                'is_system_locked' => true,
            ]);
        }

        $categories = [
            'TNH' => AssetCategory::withoutGlobalScopes()->create([
                'tenant_id'           => $tenant->tenant_id,
                'category_code'       => 'TNH',
                'category_name'       => 'Tanah',
                'useful_life_years'   => 0,
                'depreciation_method' => null,
                'is_depreciable'      => false,
                'asset_account_code'  => '1-2130',
            ]),
            'IT' => AssetCategory::withoutGlobalScopes()->create([
                'tenant_id'           => $tenant->tenant_id,
                'category_code'       => 'IT',
                'category_name'       => 'Peralatan IT',
                'useful_life_years'   => 4,
                'depreciation_method' => 'declining_balance',
                'is_depreciable'      => true,
                'asset_account_code'  => '1-2100',
            ]),
            'MSN' => AssetCategory::withoutGlobalScopes()->create([
                'tenant_id'           => $tenant->tenant_id,
                'category_code'       => 'MSN',
                'category_name'       => 'Peralatan dan Mesin',
                'useful_life_years'   => 5,
                'depreciation_method' => 'straight_line',
                'is_depreciable'      => true,
                'asset_account_code'  => '1-2100',
            ]),
        ];

        return [$tenant, $user, $categories];
    }

    private function convertItem(int $tenantId, string $itemName, int $quantity, string $conversionDate): void
    {
        $item = AcquisitionItem::withoutGlobalScopes()
            ->where('item_name', $itemName)
            ->whereHas('acquisition', fn ($query) => $query->where('tenant_id', $tenantId))
            ->latest('acquisition_item_id')
            ->firstOrFail();

        $this->post('/acquisitions/' . $item->acquisition_item_id . '/convert', [
            'quantity'        => $quantity,
            'condition'       => 'new',
            'conversion_date' => $conversionDate,
        ])->assertSessionHasNoErrors();
    }
}
