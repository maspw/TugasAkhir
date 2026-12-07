<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\PostAcquisitionCost;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostAcquisitionCostTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $akuntan;
    private User $teknisi;
    private User $manajer;
    private Asset $asset;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Uji Pasca Perolehan',
            'subdomain'    => 'uji-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $this->akuntan = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Akuntan Uji',
            'email'     => 'akuntan-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->teknisi = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Teknisi Uji',
            'email'     => 'teknisi-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'teknisi',
        ]);

        $this->manajer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Pimpinan Uji',
            'email'     => 'manajer-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'pimpinan',
        ]);

        foreach ([
            ['1-1100', 'Kas / Bank', 'Aset Lancar', 'debit'],
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['5-1200', 'Beban Pemeliharaan dan Perbaikan Aset', 'Beban Operasional', 'debit'],
            ['1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['5-1100', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit'],
        ] as [$code, $name, $type, $balance]) {
            ChartOfAccount::withoutGlobalScopes()->create([
                'tenant_id'      => $this->tenant->tenant_id,
                'account_code'   => $code,
                'account_name'   => $name,
                'account_type'   => $type,
                'normal_balance' => $balance,
            ]);
        }

        $category = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'MSN',
            'category_name'       => 'Peralatan dan Mesin',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $category->category_id,
            'asset_code'          => 'AST-MSN-2026-' . Str::upper(Str::random(4)),
            'asset_name'          => 'Mesin Produksi Uji',
            'acquisition_date'    => '2026-01-10',
            'acquisition_cost'    => '10000000.00',
            'book_value'          => '10000000.00',
            'residual_value'      => '0.00',
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);
    }

    public function test_opex_posts_expense_journal_and_keeps_book_value_unchanged(): void
    {
        $this->actingAs($this->akuntan)
            ->post('/post-acquisition-costs', [
                'asset_id'         => $this->asset->asset_id,
                'transaction_date' => '2026-02-15',
                'cost_type'        => 'opex',
                'amount'           => '500000',
                'description'      => 'Ganti oli dan filter mesin',
            ])
            ->assertRedirect();

        $cost = PostAcquisitionCost::withoutGlobalScopes()->latest('post_acquisition_id')->firstOrFail();

        $this->assertSame('opex', $cost->cost_type);
        $this->assertFalse($cost->isCapitalExpenditure());
        $this->assertStringStartsWith('MNT-', $cost->journal->no_ref);

        $expense = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '5-1200')
            ->firstOrFail();
        $cash = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '1-1100')
            ->firstOrFail();

        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $cost->journal_id,
            'account_id' => $expense->account_id,
            'debit'      => '500000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $cost->journal_id,
            'account_id' => $cash->account_id,
            'debit'      => '0.00',
            'kredit'     => '500000.00',
        ]);

        $this->asset->refresh();
        $this->assertSame('10000000.00', $this->asset->acquisition_cost);
        $this->assertSame('10000000.00', $this->asset->book_value);
    }

    public function test_capex_capitalizes_asset_and_is_reflected_on_asset_card(): void
    {
        $this->actingAs($this->akuntan)
            ->post('/post-acquisition-costs', [
                'asset_id'         => $this->asset->asset_id,
                'transaction_date' => '2026-03-05',
                'cost_type'        => 'capex',
                'amount'           => '2000000',
                'description'      => 'Overhaul mesin utama',
            ])
            ->assertRedirect();

        $cost = PostAcquisitionCost::withoutGlobalScopes()->latest('post_acquisition_id')->firstOrFail();

        $this->assertTrue($cost->isCapitalExpenditure());
        $this->assertStringStartsWith('CAP-', $cost->journal->no_ref);

        $assetAccount = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '1-2100')
            ->firstOrFail();
        $cash = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '1-1100')
            ->firstOrFail();

        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $cost->journal_id,
            'account_id' => $assetAccount->account_id,
            'debit'      => '2000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $cost->journal_id,
            'account_id' => $cash->account_id,
            'debit'      => '0.00',
            'kredit'     => '2000000.00',
        ]);

        $this->asset->refresh();
        $this->assertSame('12000000.00', $this->asset->acquisition_cost);
        $this->assertSame('12000000.00', $this->asset->book_value);

        $this->get('/reports/asset-card?asset_id=' . $this->asset->asset_id)
            ->assertOk()
            ->assertSee('Kapitalisasi Biaya: Overhaul mesin utama')
            ->assertSee('12.000.000');
    }

    public function test_teknisi_and_staff_aset_can_create_but_pimpinan_is_read_only(): void
    {
        $payload = [
            'asset_id'         => $this->asset->asset_id,
            'transaction_date' => '2026-04-01',
            'cost_type'        => 'opex',
            'amount'           => '750000',
            'description'      => 'Servis berkala',
        ];

        // Teknisi diizinkan mencatat
        $this->actingAs($this->teknisi)
            ->post('/post-acquisition-costs', $payload)
            ->assertRedirect();

        // Staff aset (akuntan) diizinkan mencatat
        $this->actingAs($this->akuntan)
            ->post('/post-acquisition-costs', array_merge($payload, ['amount' => '250000']))
            ->assertRedirect();

        $this->assertSame(
            2,
            PostAcquisitionCost::withoutGlobalScopes()
                ->where('tenant_id', $this->tenant->tenant_id)
                ->count()
        );

        // Pimpinan: boleh melihat daftar, tidak boleh membuat
        $this->actingAs($this->manajer)->get('/post-acquisition-costs')->assertOk();
        $this->actingAs($this->manajer)->get('/post-acquisition-costs/create')->assertForbidden();
        $this->actingAs($this->manajer)->post('/post-acquisition-costs', $payload)->assertForbidden();
    }

    public function test_validation_rejects_non_positive_amount_and_date_before_acquisition(): void
    {
        $this->actingAs($this->akuntan);

        $this->from('/post-acquisition-costs/create')
            ->post('/post-acquisition-costs', [
                'asset_id'         => $this->asset->asset_id,
                'transaction_date' => '2026-02-01',
                'cost_type'        => 'opex',
                'amount'           => '0',
                'description'      => 'Nominal nol',
            ])
            ->assertSessionHasErrors('amount');

        $this->from('/post-acquisition-costs/create')
            ->post('/post-acquisition-costs', [
                'asset_id'         => $this->asset->asset_id,
                'transaction_date' => '2025-12-31',
                'cost_type'        => 'opex',
                'amount'           => '100000',
                'description'      => 'Tanggal sebelum perolehan',
            ])
            ->assertSessionHasErrors('transaction_date');

        $this->assertSame(
            0,
            PostAcquisitionCost::withoutGlobalScopes()
                ->where('tenant_id', $this->tenant->tenant_id)
                ->count()
        );
    }
}
