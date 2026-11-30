<?php

namespace Tests\Feature;

use App\Models\AssetCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcquisitionFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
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

        $response = $this->post('/acquisitions', [
            'asset_name' => 'Truk Logistik Test',
            'category_id' => $category->category_id,
            'acquisition_date' => '2026-11-30',
            'acquisition_cost' => '250000000',
            'vendor_name' => 'PT Otomotif Nusantara',
            'payment_method' => 'tunai',
        ]);

        $response->assertRedirect();
        $location = $response->headers->get('Location');

        $asset = \App\Models\Asset::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('asset_name', 'Truk Logistik Test')
            ->firstOrFail();

        $this->assertMatchesRegularExpression('/^AST-KND-2026-\d{4}$/', $asset->asset_code);
        $this->assertEquals('250000000.00', $asset->book_value);
        $this->assertEquals('active', $asset->status);

        $this->assertDatabaseHas('acquisitions', [
            'tenant_id' => $user->tenant_id,
            'asset_id' => $asset->asset_id,
            'vendor_name' => 'PT Otomotif Nusantara',
        ]);

        $this->assertDatabaseHas('journal_details', [
            'debit' => '250000000.00',
            'kredit' => '0.00',
        ]);

        $this->assertDatabaseHas('journal_details', [
            'debit' => '0.00',
            'kredit' => '250000000.00',
        ]);

        $this->get('/acquisitions')->assertOk()->assertSee($asset->asset_code);
        $this->get($location)->assertOk()->assertSee('BALANCED')->assertSee('250.000.000,00');
    }
}
