<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\ConsumableItem;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Support\LegacyAcquisitionBackfill;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AcquisitionHeaderDetailTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $user;
    private AssetCategory $mesin;
    private AssetCategory $kendaraan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Uji Header Detail',
            'subdomain'    => 'hdr-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $this->user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Staf Uji',
            'email'     => 'staf-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
        ]);

        foreach ([
            ['1-1100', 'Kas / Bank', 'Aset Lancar', 'debit'],
            ['1-1400', 'Perlengkapan & Bahan Habis Pakai', 'Aset Lancar', 'debit'],
            ['1-2105', 'Aset Tetap Belum Dikonversi', 'Aset Tidak Lancar', 'debit'],
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['1-2110', 'Aset Tetap – Kendaraan Operasional', 'Aset Tidak Lancar', 'debit'],
            ['2-1100', 'Utang Usaha', 'Liabilitas Jangka Pendek', 'kredit'],
            ['4-1200', 'Pendapatan Hibah', 'Pendapatan', 'kredit'],
            ['4-1300', 'Pendapatan Sumbangan', 'Pendapatan', 'kredit'],
        ] as [$code, $name, $type, $balance]) {
            ChartOfAccount::withoutGlobalScopes()->create([
                'tenant_id'      => $this->tenant->tenant_id,
                'account_code'   => $code,
                'account_name'   => $name,
                'account_type'   => $type,
                'normal_balance' => $balance,
            ]);
        }

        $this->mesin = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'MSN',
            'category_name'       => 'Peralatan dan Mesin',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->kendaraan = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'KND',
            'category_name'       => 'Kendaraan Operasional',
            'useful_life_years'   => 8,
            'depreciation_method' => 'declining_balance',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2110',
        ]);
    }

    public function test_schema_has_item_detail_and_no_unit_columns_on_header_or_assets(): void
    {
        $this->assertTrue(Schema::hasTable('acquisition_items'));
        $this->assertTrue(Schema::hasColumn('assets', 'acquisition_item_id'));
        $this->assertFalse(Schema::hasColumn('assets', 'quantity'));
        $this->assertFalse(Schema::hasColumn('acquisitions', 'asset_id'));
        $this->assertFalse(Schema::hasColumn('acquisitions', 'payment_method'));
    }

    public function test_multi_item_cash_acquisition_groups_debits_per_account_and_balances(): void
    {
        $this->actingAs($this->user)
            ->post('/acquisitions', $this->payload([
                $this->fixedItem('Mesin CNC', $this->mesin, 2, '1000000'),
                $this->fixedItem('Truk Box', $this->kendaraan, 1, '5000000'),
                [
                    'item_type' => 'consumable',
                    'item_name' => 'Oli Mesin',
                    'quantity'  => 10,
                    'unit_cost' => '25000',
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->latest('acquisition_id')
            ->firstOrFail();

        $this->assertSame('cash', $acquisition->source_type);
        $this->assertSame('paid', $acquisition->payment_status);
        $this->assertSame('7250000.00', $acquisition->total_amount);
        $this->assertSame(3, $acquisition->items()->count());
        $this->assertStringStartsWith('ACQ-', $acquisition->journal->no_ref);

        $details = JournalDetail::where('journal_id', $acquisition->journal_id)->get();
        $this->assertSame(7250000.00, round((float) $details->sum('debit'), 2));
        $this->assertSame(7250000.00, round((float) $details->sum('kredit'), 2));

        $byCode = $details->mapWithKeys(fn ($d) => [
            $d->account->account_code => round((float) $d->debit, 2) + round((float) $d->kredit, 2),
        ]);

        // Tahap 1 (Saat Akuisisi): seluruh item fixed_asset didebit ke akun perantara 1-2105 (2jt + 5jt = 7jt)
        $this->assertSame(7000000.00, $byCode['1-2105']);
        $this->assertSame(250000.00, $byCode['1-1400']);  // Consumable 10 x 25.000
        $this->assertSame(7250000.00, $byCode['1-1100']); // Kas

        $items = $acquisition->items();
        $this->assertSame(3, $items->count());

        // Aset fisik baru terbentuk saat konversi per item.
        $this->assertSame(0, Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());

        foreach ($acquisition->items as $item) {
            $this->post('/acquisitions/' . $item->acquisition_item_id . '/convert', [
                'quantity'        => $item->quantity,
                'condition'       => 'new',
                'conversion_date' => '2026-05-10',
            ])->assertSessionHasNoErrors();
        }

        $mesinItem = $acquisition->items->firstWhere('item_name', 'Mesin CNC');
        $trukItem = $acquisition->items->firstWhere('item_name', 'Truk Box');
        $consumable = $acquisition->items->firstWhere('item_type', 'consumable');

        $mesinAssets = Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $mesinItem->acquisition_item_id)
            ->get();

        $this->assertCount(2, $mesinAssets);
        $this->assertSame(2000000.00, round((float) $mesinAssets->sum('acquisition_cost'), 2));
        $mesinAssets->each(fn ($asset) => $this->assertEquals('1000000.00', $asset->acquisition_cost));

        $trukAsset = Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $trukItem->acquisition_item_id)
            ->sole();

        $this->assertEquals('5000000.00', $trukAsset->acquisition_cost);

        $this->assertSame(0, Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $consumable->acquisition_item_id)
            ->count());

        $consumable->refresh();
        $this->assertSame(10, $consumable->converted_qty);
        $this->assertDatabaseHas('consumable_items', [
            'tenant_id'           => $this->tenant->tenant_id,
            'acquisition_item_id' => $consumable->acquisition_item_id,
            'quantity'            => 10,
            'unit_cost'           => '25000.00',
        ]);
        $this->assertSame(1, ConsumableItem::withoutGlobalScopes()
            ->where('acquisition_item_id', $consumable->acquisition_item_id)
            ->count());
    }

    public function test_credit_acquisition_is_unpaid_and_credits_accounts_payable(): void
    {
        $this->actingAs($this->user)
            ->post('/acquisitions', $this->payload(
                [$this->fixedItem('Laptop', $this->mesin, 1, '12000000')],
                ['source_type' => 'credit']
            ))
            ->assertRedirect();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->latest('acquisition_id')
            ->firstOrFail();

        $this->assertSame('unpaid', $acquisition->payment_status);

        $utang = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '2-1100')
            ->firstOrFail();

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $acquisition->journal_id,
            'account_id' => $utang->account_id,
            'debit'      => '0.00',
            'kredit'     => '12000000.00',
        ]);
    }

    public function test_grant_and_gift_require_valuation_and_are_not_applicable(): void
    {
        $this->actingAs($this->user);

        // Grant tanpa valuation & dokumen referensi ditolak.
        $this->from('/acquisitions/create')
            ->post('/acquisitions', $this->payload(
                [$this->fixedItem('Server Hibah', $this->mesin, 1, '50000000')],
                ['source_type' => 'grant']
            ))
            ->assertSessionHasErrors([
                'valuation_basis',
                'valuation_reference',
                'reference_document_no',
            ]);

        // Gift hanya wajib valuation (tanpa nomor dokumen hibah).
        $this->from('/acquisitions/create')
            ->post('/acquisitions', $this->payload(
                [$this->fixedItem('Meja Sumbangan', $this->mesin, 1, '3000000')],
                ['source_type' => 'gift', 'valuation_basis' => 'appraisal']
            ))
            ->assertSessionHasErrors(['valuation_reference']);

        $this->assertSame(0, Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());

        // Grant valid.
        $this->post('/acquisitions', $this->payload(
            [$this->fixedItem('Server Hibah', $this->mesin, 1, '50000000')],
            [
                'source_type'           => 'grant',
                'valuation_basis'       => 'appraisal',
                'valuation_reference'   => 'Laporan Appraisal No. 12/2026',
                'reference_document_no' => 'BAST-HIBAH-001',
            ]
        ))->assertRedirect();

        $grant = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('source_type', 'grant')
            ->firstOrFail();

        $this->assertSame('not_applicable', $grant->payment_status);
        $this->assertSame('BAST-HIBAH-001', $grant->reference_document_no);

        $pendapatanHibah = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '4-1200')
            ->firstOrFail();

        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $grant->journal_id,
            'account_id' => $pendapatanHibah->account_id,
            'kredit'     => '50000000.00',
        ]);
    }

    public function test_gift_posts_to_sumbangan_revenue_account_and_balances(): void
    {
        $this->actingAs($this->user)
            ->post('/acquisitions', $this->payload(
                [$this->fixedItem('Printer Sumbangan', $this->mesin, 1, '2500000')],
                [
                    'source_type'         => 'gift',
                    'valuation_basis'     => 'market_price',
                    'valuation_reference' => 'Harga pasar Desember 2026',
                ]
            ))
            ->assertRedirect();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->latest('acquisition_id')
            ->firstOrFail();

        $this->assertSame('not_applicable', $acquisition->payment_status);

        $sumbangan = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('account_code', '4-1300')
            ->firstOrFail();

        $details = JournalDetail::where('journal_id', $acquisition->journal_id)->get();
        $this->assertSame(2500000.00, round((float) $details->sum('debit'), 2));
        $this->assertSame(2500000.00, round((float) $details->sum('kredit'), 2));
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $acquisition->journal_id,
            'account_id' => $sumbangan->account_id,
            'kredit'     => '2500000.00',
        ]);
    }

    public function test_header_level_direct_cost_fields_are_rejected(): void
    {
        $this->actingAs($this->user)
            ->from('/acquisitions/create')
            ->post('/acquisitions', $this->payload(
                [$this->fixedItem('Mesin', $this->mesin, 1, '1000000')],
                ['shipping_cost' => '50000', 'installation_cost' => '25000']
            ))
            ->assertSessionHasErrors(['shipping_cost', 'installation_cost']);

        $this->assertSame(0, Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());
    }

    public function test_legacy_row_backfill_creates_single_item_and_links_asset(): void
    {
        $journal = JournalHeader::create([
            'tenant_id'        => $this->tenant->tenant_id,
            'no_ref'           => 'ACQ-BACKFILL-' . Str::upper(Str::random(6)),
            'transaction_date' => '2026-01-01',
            'description'      => 'Legacy acquisition',
        ]);

        $asset = Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->mesin->category_id,
            'asset_code'          => 'AST-MSN-2026-' . Str::upper(Str::random(4)),
            'asset_name'          => 'Mesin Legacy',
            'acquisition_date'    => '2026-01-01',
            'acquisition_cost'    => '7500000.00',
            'book_value'          => '7500000.00',
            'residual_value'      => '0.00',
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        $acquisition = Acquisition::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'journal_id'       => $journal->journal_id,
            'source_type'      => 'cash',
            'invoice_no'       => 'LEGACY-0001',
            'vendor_name'      => 'Vendor Lama',
            'acquisition_date' => '2026-01-01',
            'total_amount'     => '7500000.00',
            'payment_status'   => 'paid',
        ]);

        $backfill = new LegacyAcquisitionBackfill();

        $this->assertSame(1, $backfill->backfillRow($acquisition->acquisition_id, $asset->asset_id));

        $item = $acquisition->items()->firstOrFail();
        $this->assertSame('fixed_asset', $item->item_type);
        $this->assertSame('Mesin Legacy', $item->item_name);
        $this->assertSame($this->mesin->category_id, $item->category_id);
        $this->assertSame(1, $item->quantity);
        $this->assertSame('7500000.00', $item->unit_cost);
        $this->assertSame(1, $item->converted_qty);

        $asset->refresh();
        $this->assertSame($item->acquisition_item_id, $asset->acquisition_item_id);

        // Idempotent: tidak menggandakan item.
        $this->assertSame(0, $backfill->backfillRow($acquisition->acquisition_id, $asset->asset_id));
        $this->assertSame(1, $acquisition->items()->count());
    }

    private function payload(array $items, array $overrides = []): array
    {
        return array_merge([
            'source_type'      => 'cash',
            'invoice_no'       => 'INV-UJI-' . Str::upper(Str::random(6)),
            'vendor_name'      => 'PT Vendor Uji',
            'acquisition_date' => '2026-05-10',
            'items'            => $items,
        ], $overrides);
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
}
