<?php

namespace Tests\Feature;

use App\Models\AcquisitionItem;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Services\DepreciationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DepreciationFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_multi_method_depreciation_excludes_land_and_posts_to_1_2190(): void
    {
        $user = User::withoutGlobalScopes()->where('email', 'akuntan@nusantara.test')->firstOrFail();
        $this->actingAs($user);

        // Ikuti batas periode minimum penyusutan tenant agar test tidak bergantung pada riwayat yang sudah diposting.
        $period = app(DepreciationService::class)->minimumPeriod($user->tenant_id);
        $nextPeriod = \Carbon\Carbon::createFromFormat('Y-m', $period)->addMonthNoOverflow()->format('Y-m');
        $acqDate = \Carbon\Carbon::createFromFormat('Y-m', $period)->startOfMonth()->toDateString();

        // 1. Tanah (non-depreciable) -> tidak boleh muncul di preview/posting penyusutan
        $landCategory = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('category_code', 'TNH')
            ->firstOrFail();

        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'vendor_name'      => 'PT Kawasan Industri',
            'acquisition_date' => $acqDate,
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Tanah Gudang Cikarang',
                'category_id' => $landCategory->category_id,
                'quantity'    => 1,
                'unit_cost'   => '500000000',
            ]],
        ])->assertRedirect();

        $this->convertItem($user->tenant_id, 'Tanah Gudang Cikarang', 1, $acqDate);

        // 2. Peralatan IT (declining_balance, 4 thn -> rate 50% -> 48jt * 50% / 12 = 2.000.000/bln)
        $itCategory = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('category_code', 'IT')
            ->firstOrFail();

        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'vendor_name'      => 'PT Tech Indonesia',
            'acquisition_date' => $acqDate,
            'items'            => [[
                'item_type'     => 'fixed_asset',
                'item_name'     => 'Server Rack Dell PowerEdge',
                'category_id'   => $itCategory->category_id,
                'quantity'      => 1,
                'unit_cost'     => '48000000',
                'residual_value' => '0',
            ]],
        ])->assertRedirect();

        $this->convertItem($user->tenant_id, 'Server Rack Dell PowerEdge', 1, $acqDate);

        // 3. Peralatan dan Mesin (straight_line, 5 thn = 60 bln -> 60jt / 60 = 1.000.000/bln)
        $msnCategory = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('category_code', 'MSN')
            ->firstOrFail();

        $this->post('/acquisitions', [
            'source_type'      => 'credit',
            'vendor_name'      => 'PT Mesin Industri',
            'acquisition_date' => $acqDate,
            'items'            => [[
                'item_type'     => 'fixed_asset',
                'item_name'     => 'Mesin Conveyor Sortir',
                'category_id'   => $msnCategory->category_id,
                'quantity'      => 1,
                'unit_cost'     => '60000000',
                'residual_value' => '0',
            ]],
        ])->assertRedirect();

        $this->convertItem($user->tenant_id, 'Mesin Conveyor Sortir', 1, $acqDate);

        $itAsset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('asset_name', 'Server Rack Dell PowerEdge')
            ->firstOrFail();

        $msnAsset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('asset_name', 'Mesin Conveyor Sortir')
            ->firstOrFail();

        $preview = app(DepreciationService::class)->previewBatch($user->tenant_id, $period);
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
            ->where('tenant_id', $user->tenant_id)
            ->where('account_code', '5-1100')
            ->firstOrFail();

        $accumAcc = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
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
        $user = User::withoutGlobalScopes()->where('email', 'akuntan@nusantara.test')->firstOrFail();
        $this->actingAs($user);

        $period = app(DepreciationService::class)->minimumPeriod($user->tenant_id);

        $itCategory = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('category_code', 'IT')
            ->firstOrFail();

        // Book value 5.150.000, residual_value 5.000.000 -> monthly DDB = 214.583,33 -> dibatasi floor guard 150.000
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $user->tenant_id,
            'category_id'         => $itCategory->category_id,
            'asset_code'          => 'AST-IT-2026-9999',
            'asset_name'          => 'Laptop Akhir Masa Manfaat',
            'acquisition_date'    => '2022-12-01',
            'acquisition_cost'    => '48000000.00',
            'book_value'          => '5150000.00',
            'residual_value'      => '5000000.00',
            'depreciation_method' => 'declining_balance',
            'status'              => 'active',
        ]);

        $this->post('/depreciations', ['period' => $period])->assertRedirect();

        $asset->refresh();
        $this->assertEquals('5000000.00', $asset->book_value);
        $this->assertEquals('fully_depreciated', $asset->status);

        $this->assertDatabaseHas('depreciations', [
            'asset_id'                 => $asset->asset_id,
            'period'                   => $period,
            'depreciation_amount'      => '150000.00',
            'accumulated_depreciation' => '43000000.00',
        ]);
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
