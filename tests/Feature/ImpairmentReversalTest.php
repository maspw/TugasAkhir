<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\ImpairmentReversal;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ImpairmentReversalTest extends TestCase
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
            'company_name' => 'PT Reversal Test',
            'subdomain'    => 'rev-' . uniqid(),
            'status'       => 'active',
        ]);

        $this->staffAset = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'staff_rev',
            'email'     => 'staff-rev-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        $this->pimpinan = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'pimpinan_rev',
            'email'     => 'pimpinan-rev-' . uniqid() . '@test.local',
            'password'  => 'password',
            'role'      => 'pimpinan',
        ]);

        $coas = [
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['1-2195', 'Akumulasi Penurunan Nilai Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['4-1200', 'Pembalikan Rugi Penurunan Nilai Aset Tetap', 'Pendapatan', 'kredit'],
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

        // Mesin 5 tahun = 60 bulan, straight_line -> Rp 1.000.000/bulan untuk 60jt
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

    public function test_normal_reversal_posts_rev_imp_journal_and_updates_asset(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenant->tenant_id,
            'category_id'            => $this->msnCategory->category_id,
            'asset_code'             => 'AST-MSN-2026-6601',
            'asset_name'             => 'Mesin CNC Reversal',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 60000000.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'active',
        ]);

        // Impairment 15jt -> book_value = 45jt, accumulated_impairment = 15jt
        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $asset->asset_id,
                'impairment_date'       => '2026-10-15',
                'fair_value_less_costs' => 45000000,
                'reason'                => 'Penurunan nilai awal',
            ])
            ->assertRedirect();

        // Pembalikan normal: recoverable = 52jt (< hypothetical 60jt) -> reversal = 7jt
        $this->actingAs($this->staffAset)
            ->post('/impairment-reversals', [
                'asset_id'              => $asset->asset_id,
                'reversal_date'         => '2026-11-10',
                'fair_value_less_costs' => 52000000,
                'reason'                => 'Pemulihan nilai pasar',
            ])
            ->assertRedirect(route('impairment-reversals.index'));

        $asset->refresh();
        $this->assertEquals(52000000.00, (float) $asset->book_value);
        $this->assertEquals(8000000.00, (float) $asset->accumulated_impairment);

        $rev = ImpairmentReversal::withoutGlobalScopes()->where('asset_id', $asset->asset_id)->firstOrFail();
        $this->assertEquals(7000000.00, (float) $rev->reversal_amount);
        $this->assertStringStartsWith('REV-IMP-202611-', $rev->journal->no_ref);

        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $rev->journal_id,
            'debit'      => '7000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_details', [
            'journal_id' => $rev->journal_id,
            'debit'      => '0.00',
            'kredit'     => '7000000.00',
        ]);
    }

    public function test_psak_48_ceiling_guard_caps_reversal_at_hypothetical_carrying_amount(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenant->tenant_id,
            'category_id'            => $this->msnCategory->category_id,
            'asset_code'             => 'AST-MSN-2026-6602',
            'asset_name'             => 'Mesin Uji Ceiling Guard',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 60000000.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'active',
        ]);

        // Bulan 1 (2026-10): susut 1jt -> book_value = 59jt
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-10');

        // Impairment pada 2026-11 ke 29.5jt (loss = 29.5jt)
        $this->actingAs($this->staffAset)
            ->post('/impairments', [
                'asset_id'              => $asset->asset_id,
                'impairment_date'       => '2026-11-05',
                'fair_value_less_costs' => 29500000,
                'reason'                => 'Impairment berat',
            ])
            ->assertRedirect();

        // Bulan 2 (2026-11): susut 29.5jt / 59 bln = 500rb -> book_value = 29jt
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-11');

        // Tanpa impairment: setelah 2 bulan, hypothetical_carrying_amount = 60jt - (2 * 1jt) = 58jt!
        // Reversal pada 2026-12 dengan recoverable = 75jt (jauh di atas 58jt):
        // Batas maksimum = 58jt - 29jt = 29jt (bukan 29.5jt atau 46jt).
        $this->actingAs($this->staffAset)
            ->post('/impairment-reversals', [
                'asset_id'              => $asset->asset_id,
                'reversal_date'         => '2026-12-10',
                'fair_value_less_costs' => 75000000,
                'reason'                => 'Pemulihan nilai sangat tinggi',
            ])
            ->assertRedirect();

        $rev = ImpairmentReversal::withoutGlobalScopes()->where('asset_id', $asset->asset_id)->firstOrFail();
        $this->assertEquals(58000000.00, (float) $rev->hypothetical_carrying_amount);
        $this->assertEquals(29000000.00, (float) $rev->reversal_amount);

        $asset->refresh();
        $this->assertEquals(58000000.00, (float) $asset->book_value);
        $this->assertEquals(500000.00, (float) $asset->accumulated_impairment);
    }

    public function test_reversal_rejects_unimpaired_asset_closed_period_and_forbidden_role(): void
    {
        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'              => $this->tenant->tenant_id,
            'category_id'            => $this->msnCategory->category_id,
            'asset_code'             => 'AST-MSN-2026-6603',
            'asset_name'             => 'Mesin Belum Impaired',
            'acquisition_date'       => '2026-10-01',
            'acquisition_cost'       => 60000000.00,
            'book_value'             => 60000000.00,
            'residual_value'         => 0.00,
            'accumulated_impairment' => 0.00,
            'depreciation_method'    => 'straight_line',
            'status'                 => 'active',
        ]);

        // Pimpinan ditolak 403
        $this->actingAs($this->pimpinan)
            ->get('/impairment-reversals/create')
            ->assertForbidden();

        // Aset tanpa accumulated_impairment > 0 ditolak
        $this->actingAs($this->staffAset)
            ->post('/impairment-reversals', [
                'asset_id'              => $asset->asset_id,
                'reversal_date'         => '2026-10-15',
                'fair_value_less_costs' => 65000000,
                'reason'                => 'Tidak pernah impaired',
            ])
            ->assertSessionHasErrors('asset_id');

        // Tutup periode 2026-10
        app(DepreciationService::class)->postBatch($this->tenant->tenant_id, '2026-10');

        // Reversal di periode tertutup 2026-10 ditolak
        $this->actingAs($this->staffAset)
            ->post('/impairment-reversals', [
                'asset_id'              => $asset->asset_id,
                'reversal_date'         => '2026-10-20',
                'fair_value_less_costs' => 65000000,
                'reason'                => 'Backdate ke periode tertutup',
            ])
            ->assertSessionHasErrors('reversal_date');
    }
}
