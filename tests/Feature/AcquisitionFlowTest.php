<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcquisitionFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/acquisitions')->assertRedirect('/login');
    }

    public function test_accountant_can_login_and_record_acquisition_with_balanced_journal(): void
    {
        $user = User::withoutGlobalScopes()->where('email', 'akuntan@nusantara.test')->firstOrFail();

        $this->post('/login', [
            'email' => 'akuntan@nusantara.test',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $category = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->firstOrFail();

        $latestClosed = app(\App\Services\PeriodLockService::class)->getLatestClosedPeriod($user->tenant_id);
        $acquisitionDate = $latestClosed
            ? \Carbon\Carbon::createFromFormat('Y-m', $latestClosed)->addMonth()->startOfMonth()->toDateString()
            : '2026-11-30';

        $response = $this->post('/acquisitions', [
            'source_type' => 'cash',
            'invoice_no' => 'INV-UI-TEST-0001',
            'vendor_name' => 'PT Otomotif Nusantara',
            'acquisition_date' => $acquisitionDate,
            'items' => [[
                'item_type' => 'fixed_asset',
                'item_name' => 'Truk Logistik Test',
                'category_id' => $category->category_id,
                'quantity' => 1,
                'unit_cost' => '250000000',
            ]],
        ]);

        $response->assertRedirect();
        $location = $response->headers->get('Location');

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('invoice_no', 'INV-UI-TEST-0001')
            ->firstOrFail();

        $this->assertSame('cash', $acquisition->source_type);
        $this->assertSame('paid', $acquisition->payment_status);
        $this->assertSame('250000000.00', $acquisition->total_amount);
        $this->assertStringStartsWith('ACQ-', $acquisition->journal->no_ref);

        $item = $acquisition->items()->firstOrFail();
        $this->assertSame('fixed_asset', $item->item_type);
        $this->assertSame(1, $item->quantity);
        $this->assertSame(0, $item->converted_qty);

        // Aset fisik belum terbentuk sampai unit dikonversi.
        $this->assertSame(0, Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->count());

        $this->post('/acquisitions/' . $item->acquisition_item_id . '/convert', [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => $acquisitionDate,
        ])->assertRedirect();

        $asset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('asset_name', 'Truk Logistik Test')
            ->firstOrFail();

        $item->refresh();
        $this->assertSame(1, $item->converted_qty);
        $year = substr($acquisitionDate, 0, 4);
        $this->assertMatchesRegularExpression("/^AST-[A-Z]{3}-{$year}-\d{4}$/", $asset->asset_code);
        $this->assertEquals('250000000.00', $asset->book_value);
        $this->assertSame('active', $asset->status);
        $this->assertSame($item->acquisition_item_id, $asset->acquisition_item_id);

        $this->assertStringStartsWith('ACQ-', $acquisition->acquisition_code);

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $acquisition->journal_id,
            'debit' => '250000000.00',
            'kredit' => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $acquisition->journal_id,
            'debit' => '0.00',
            'kredit' => '250000000.00',
        ]);

        $this->get('/acquisitions')->assertOk()->assertSee('INV-UI-TEST-0001');
        $this->get($location)->assertOk()->assertSee('BALANCED')->assertSee('250.000.000,00');
    }
}
