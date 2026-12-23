<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\AcquisitionItem;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\ConsumableItem;
use App\Models\Depreciation;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AcquisitionConversionTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $user;
    private AssetCategory $it;
    private AssetCategory $tanah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Uji Konversi',
            'subdomain'    => 'kvs-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $this->user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Staf Konversi',
            'email'     => 'konversi-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        foreach ([
            ['1-1100', 'Kas / Bank', 'Aset Lancar', 'debit'],
            ['1-1400', 'Perlengkapan & Bahan Habis Pakai', 'Aset Lancar', 'debit'],
            ['1-2105', 'Aset Tetap Belum Dikonversi', 'Aset Tidak Lancar', 'debit'],
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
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

        $this->it = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 4,
            'depreciation_method' => 'declining_balance',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->tanah = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'TNH',
            'category_name'       => 'Tanah',
            'useful_life_years'   => 0,
            'depreciation_method' => null,
            'is_depreciable'      => false,
            'asset_account_code'  => '1-2100',
        ]);

        $this->actingAs($this->user);
    }

    public function test_fixed_asset_conversion_creates_one_asset_row_per_unit_and_posts_stage_two_cnv_journal(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->fixedItem('Laptop Uji', $this->it, 5, '10000000'),
        ]);

        $item = $acquisition->items()->firstOrFail();
        $this->assertSame(0, $item->converted_qty);
        $this->assertSame(0, $this->assetCount($item));

        $journalCount = JournalHeader::withoutGlobalScopes()->count();
        $detailCount = JournalDetail::withoutGlobalScopes()->count();

        $this->convert($item, ['quantity' => 5, 'condition' => 'new', 'conversion_date' => '2026-05-15'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('acquisitions.show', $acquisition->acquisition_id));

        $item->refresh();
        $this->assertSame(5, $item->converted_qty);

        $assets = Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->orderBy('asset_code')
            ->get();

        $this->assertCount(5, $assets);
        $this->assertSame(5, $assets->pluck('asset_code')->unique()->count());
        $this->assertSame(50000000.00, round((float) $assets->sum('acquisition_cost'), 2));

        foreach ($assets as $asset) {
            $this->assertEquals('10000000.00', $asset->acquisition_cost); // per unit, bukan 50 jt
            $this->assertEquals('10000000.00', $asset->book_value);
            $this->assertEquals('0.00', $asset->accumulated_depreciation);
            $this->assertSame('2026-05-15', $asset->conversion_date->toDateString());
            $this->assertSame('active', $asset->status);
            $this->assertSame('declining_balance', $asset->depreciation_method);
            $this->assertSame(48, $asset->useful_life_months);
            $this->assertTrue($asset->useful_life_locked);
            $this->assertSame($item->acquisition_item_id, $asset->acquisition_item_id);
        }

        // Konversi fixed_asset membentuk 1 jurnal tahap 2 (CNV-...) yang memindahkan 1-2105 -> 1-2100.
        $this->assertSame($journalCount + 1, JournalHeader::withoutGlobalScopes()->count());
        $this->assertSame($detailCount + 2, JournalDetail::withoutGlobalScopes()->count());

        $cnvJournal = JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('source_type', 'conversion')
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->sole();

        $this->assertStringStartsWith('CNV-202605-', $cnvJournal->no_ref);
        $this->assertSame($acquisition->acquisition_code, $cnvJournal->source_code);
    }

    public function test_over_conversion_is_rejected_and_only_remaining_units_can_be_converted(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->fixedItem('Printer Uji', $this->it, 2, '5000000'),
        ]);

        $item = $acquisition->items()->firstOrFail();

        $this->convert($item, ['quantity' => 3, 'condition' => 'new'])
            ->assertSessionHasErrors('quantity');

        $item->refresh();
        $this->assertSame(0, $item->converted_qty);
        $this->assertSame(0, $this->assetCount($item));

        $this->convert($item, ['quantity' => 2, 'condition' => 'new'])
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(2, $item->converted_qty);
        $this->assertSame(2, $this->assetCount($item));

        $this->convert($item, ['quantity' => 1, 'condition' => 'new'])
            ->assertSessionHasErrors('quantity');

        $item->refresh();
        $this->assertSame(2, $item->converted_qty);
        $this->assertSame(2, $this->assetCount($item));
    }

    public function test_consumable_conversion_records_stock_without_assets_or_depreciation(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->consumableItem('Oli Mesin Uji', 10, '25000'),
        ]);

        $item = $acquisition->items()->firstOrFail();

        $this->convert($item, ['quantity' => 10, 'condition' => 'new'])
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(10, $item->converted_qty);

        $this->assertDatabaseHas('consumable_items', [
            'tenant_id'           => $this->tenant->tenant_id,
            'acquisition_item_id' => $item->acquisition_item_id,
            'name'                => 'Oli Mesin Uji',
            'quantity'            => 10,
            'unit_cost'           => '25000.00',
        ]);

        $this->assertSame(1, ConsumableItem::withoutGlobalScopes()
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->count());

        // Consumable tidak pernah menjadi aset atau objek penyusutan.
        $this->assertSame(0, Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());

        $period = now()->format('Y-m');
        $preview = app(DepreciationService::class)->previewBatch($this->tenant->tenant_id, $period);

        $this->assertSame(0, $preview['eligible_count']);
        $this->assertSame(0.0, round((float) $preview['total_depreciation'], 2));

        try {
            app(DepreciationService::class)->postBatch($this->tenant->tenant_id, $period);
            $this->fail('Penyusutan tidak boleh memiliki objek dari consumable_items.');
        } catch (RuntimeException) {
            // expected: tidak ada aset untuk disusutkan
        }

        $this->assertSame(0, Depreciation::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());
    }

    public function test_used_condition_override_requires_reason_and_locks_useful_life(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->fixedItem('Mesin Bekas Uji', $this->it, 1, '30000000'),
        ]);

        $item = $acquisition->items()->firstOrFail();

        $this->convert($item, [
            'quantity'            => 1,
            'condition'           => 'used',
            'useful_life_months'  => 24,
        ])->assertSessionHasErrors('useful_life_reason');

        $this->assertSame(0, $this->assetCount($item));

        $this->convert($item, [
            'quantity'            => 1,
            'condition'           => 'used',
            'depreciation_method' => 'straight_line',
            'useful_life_months'  => 24,
            'useful_life_reason'  => 'Mesin bekas pakai 2 tahun',
        ])->assertSessionHasNoErrors();

        $asset = Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->sole();

        $this->assertSame(24, $asset->useful_life_months);
        $this->assertTrue($asset->useful_life_locked);
        $this->assertSame('Mesin bekas pakai 2 tahun', $asset->useful_life_override_reason);
        $this->assertSame('straight_line', $asset->depreciation_method);

        // Terkunci: edit master tidak dapat mengubah umur ekonomis hasil penetapan.
        try {
            $asset->useful_life_months = 36;
            $asset->save();
            $this->fail('Umur ekonomis aset yang sudah dikunci tidak boleh berubah.');
        } catch (RuntimeException) {
            // expected
        }

        $asset->refresh();
        $this->assertSame(24, $asset->useful_life_months);
    }

    public function test_new_condition_cannot_override_useful_life(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->fixedItem('Laptop Baru Uji', $this->it, 1, '15000000'),
        ]);

        $item = $acquisition->items()->firstOrFail();

        $this->convert($item, [
            'quantity'           => 1,
            'condition'          => 'new',
            'useful_life_months' => 24,
        ])->assertSessionHasErrors('useful_life_months');

        $this->assertSame(0, $this->assetCount($item));
    }

    public function test_non_depreciable_conversion_creates_asset_without_depreciation_fields(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->fixedItem('Tanah Uji', $this->tanah, 1, '500000000'),
        ]);

        $item = $acquisition->items()->firstOrFail();

        $this->convert($item, ['quantity' => 1, 'condition' => 'new'])
            ->assertSessionHasNoErrors();

        $asset = Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->sole();

        $this->assertNull($asset->depreciation_method);
        $this->assertNull($asset->useful_life_months);
        $this->assertFalse($asset->useful_life_locked);
        $this->assertEquals('500000000.00', $asset->acquisition_cost);
    }

    public function test_conversion_is_tenant_isolated(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->fixedItem('Laptop Tenant A', $this->it, 1, '10000000'),
        ]);

        $item = $acquisition->items()->firstOrFail();

        $otherTenant = Tenant::create([
            'company_name' => 'PT Tenant Lain',
            'subdomain'    => 'lain-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $otherUser = User::withoutGlobalScopes()->create([
            'tenant_id' => $otherTenant->tenant_id,
            'username'  => 'Staf Tenant Lain',
            'email'     => 'lain-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $this->actingAs($otherUser)
            ->post('/acquisitions/' . $item->acquisition_item_id . '/convert', [
                'quantity'        => 1,
                'condition'       => 'new',
                'conversion_date' => '2026-05-10',
            ])
            ->assertNotFound();

        $this->assertSame(0, $this->assetCount($item));
    }

    public function test_conversion_requires_admin_or_staff_asset_role(): void
    {
        $acquisition = $this->recordAcquisition([
            $this->fixedItem('Laptop Role Uji', $this->it, 1, '10000000'),
        ]);

        $item = $acquisition->items()->firstOrFail();

        foreach (['teknisi', 'pimpinan'] as $role) {
            $user = User::withoutGlobalScopes()->create([
                'tenant_id' => $this->tenant->tenant_id,
                'username'  => 'Uji ' . $role,
                'email'     => $role . '-' . Str::random(6) . '@uji.test',
                'password'  => 'password',
                'role'      => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)->get('/conversions')->assertForbidden();
            $this->actingAs($user)
                ->post('/acquisitions/' . $item->acquisition_item_id . '/convert', [
                    'quantity'        => 1,
                    'condition'       => 'new',
                    'conversion_date' => '2026-05-10',
                ])
                ->assertForbidden();
        }

        $this->assertSame(0, $this->assetCount($item));
    }

    private function recordAcquisition(array $items): Acquisition
    {
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'invoice_no'       => 'INV-KVS-' . Str::upper(Str::random(6)),
            'vendor_name'      => 'PT Vendor Konversi',
            'acquisition_date' => '2026-05-10',
            'items'            => $items,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->latest('acquisition_id')
            ->firstOrFail();
    }

    private function convert(AcquisitionItem $item, array $data)
    {
        if ($item->isFixedAsset() && ! array_key_exists('conversion_date', $data)) {
            $data['conversion_date'] = '2026-05-10';
        }

        return $this->post('/acquisitions/' . $item->acquisition_item_id . '/convert', $data);
    }

    private function assetCount(AcquisitionItem $item): int
    {
        return Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $item->acquisition_item_id)
            ->count();
    }

    private function fixedItem(string $name, AssetCategory $category, int $qty, string $unitCost): array
    {
        return [
            'item_type'   => 'fixed_asset',
            'item_name'   => $name,
            'category_id' => $category->category_id,
            'quantity'    => $qty,
            'unit_cost'   => $unitCost,
        ];
    }

    private function consumableItem(string $name, int $qty, string $unitCost): array
    {
        return [
            'item_type' => 'consumable',
            'item_name' => $name,
            'quantity'  => $qty,
            'unit_cost' => $unitCost,
        ];
    }
}
