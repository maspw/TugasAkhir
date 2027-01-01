<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDisposal;
use App\Models\ChartOfAccount;
use App\Models\ConsumableItem;
use App\Models\Depreciation;
use App\Models\Impairment;
use App\Models\ImpairmentReversal;
use App\Models\JournalDetail;
use App\Models\JournalHeader;
use App\Models\PostAcquisitionCost;
use App\Models\ReplacementRecommendation;
use App\Models\SalvagePrediction;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VendorPayment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UatEndToEndLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_nine_step_chained_uat_lifecycle_executes_flawlessly(): void
    {
        // Pastikan tenant utama & akun Staff Aset + Pimpinan tersedia dari seeder
        $tenant = Tenant::where('subdomain', 'nusantara')->firstOrFail();
        $tenantId = (int) $tenant->tenant_id;

        $staffUser = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('email', 'akuntan@nusantara.test')
            ->firstOrFail();

        $pimpinanUser = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('email', 'pimpinan@nusantara.test')
            ->firstOrFail();

        // Bersihkan transaksi demo sebelumnya di dalam transaksi test (otomatis rollback setelah test selesai)
        // agar saldo buku besar & periode penyusutan tenant utama mulai bersih dari 2026-10-01.
        $this->cleanTenantTransactions($tenantId);

        $itCategory = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('category_code', 'IT')
            ->firstOrFail();

        $msnCategory = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('category_code', 'MSN')
            ->firstOrFail();

        $coa = fn (string $code): ChartOfAccount => ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('account_code', $code)
            ->firstOrFail();

        // ═══════════════════════════════════════════════════════════════
        // LOGIN SEBAGAI STAFF ASET DI TENANT UTAMA
        // ═══════════════════════════════════════════════════════════════
        $this->post('/login', [
            'email'    => $staffUser->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staffUser);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 1: Perolehan Kredit & Tunai Multi-Item
        // ═══════════════════════════════════════════════════════════════
        // Faktur A (INV-UAT-01, Tunai, 2026-10-01): 2x Server Rack Dell @15jt + 10x Kabel LAN @100rb = 31jt
        $this->post('/acquisitions', [
            'source_type'      => 'cash',
            'invoice_no'       => 'INV-UAT-01',
            'vendor_name'      => 'PT Dell Enterprise Nusantara',
            'acquisition_date' => '2026-10-01',
            'items'            => [
                [
                    'item_type'   => 'fixed_asset',
                    'item_name'   => 'Server Rack Dell',
                    'category_id' => $itCategory->category_id,
                    'quantity'    => 2,
                    'unit_cost'   => 15000000,
                ],
                [
                    'item_type' => 'consumable',
                    'item_name' => 'Kabel LAN & Konektor',
                    'quantity'  => 10,
                    'unit_cost' => 100000,
                ],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $fakturA = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('invoice_no', 'INV-UAT-01')
            ->firstOrFail();

        $this->assertEquals(31000000.00, (float) $fakturA->total_amount);
        $this->assertSame('paid', $fakturA->payment_status);
        $this->assertStringStartsWith('ACQ-202610-', $fakturA->journal->no_ref);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $fakturA->journal_id,
            'account_id' => $coa('1-2105')->account_id,
            'debit'      => '30000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $fakturA->journal_id,
            'account_id' => $coa('1-1400')->account_id,
            'debit'      => '1000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $fakturA->journal_id,
            'account_id' => $coa('1-1100')->account_id,
            'debit'      => '0.00',
            'kredit'     => '31000000.00',
        ]);

        // Faktur B (INV-UAT-02, Kredit, 2026-10-05): 1x Mesin Roasting Kopi Pro @60jt
        $this->post('/acquisitions', [
            'source_type'      => 'credit',
            'invoice_no'       => 'INV-UAT-02',
            'vendor_name'      => 'PT Mesin Kopi Presisi',
            'acquisition_date' => '2026-10-05',
            'items'            => [
                [
                    'item_type'   => 'fixed_asset',
                    'item_name'   => 'Mesin Roasting Kopi Pro',
                    'category_id' => $msnCategory->category_id,
                    'quantity'    => 1,
                    'unit_cost'   => 60000000,
                ],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $fakturB = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('invoice_no', 'INV-UAT-02')
            ->firstOrFail();

        $this->assertEquals(60000000.00, (float) $fakturB->total_amount);
        $this->assertSame('unpaid', $fakturB->payment_status);
        $this->assertStringStartsWith('ACQ-202610-', $fakturB->journal->no_ref);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $fakturB->journal_id,
            'account_id' => $coa('1-2105')->account_id,
            'debit'      => '60000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $fakturB->journal_id,
            'account_id' => $coa('2-1100')->account_id,
            'debit'      => '0.00',
            'kredit'     => '60000000.00',
        ]);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 2: Pelunasan Pemasok (INV-UAT-02 Rp 60.000.000, 2026-10-15)
        // ═══════════════════════════════════════════════════════════════
        $this->post('/vendor-payments', [
            'acquisition_id' => $fakturB->acquisition_id,
            'payment_date'   => '2026-10-15',
            'amount'         => 60000000,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $fakturB->refresh();
        $this->assertSame('paid', $fakturB->payment_status);

        $payment = VendorPayment::withoutGlobalScopes()
            ->where('acquisition_id', $fakturB->acquisition_id)
            ->firstOrFail();
        $this->assertStringStartsWith('PAY-202610-', $payment->journal->no_ref);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $payment->journal_id,
            'account_id' => $coa('2-1100')->account_id,
            'debit'      => '60000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $payment->journal_id,
            'account_id' => $coa('1-1100')->account_id,
            'debit'      => '0.00',
            'kredit'     => '60000000.00',
        ]);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 3: Konversi Unit Fisik
        // ═══════════════════════════════════════════════════════════════
        $itemServer = $fakturA->items()->where('item_type', 'fixed_asset')->firstOrFail();
        $itemKabel = $fakturA->items()->where('item_type', 'consumable')->firstOrFail();
        $itemRoasting = $fakturB->items()->where('item_type', 'fixed_asset')->firstOrFail();

        // Konversi 2 unit Server Rack Dell: Garis Lurus, 60 bulan, residu 0 (@Rp 250.000/bulan)
        $this->post("/acquisitions/{$itemServer->acquisition_item_id}/convert", [
            'quantity'            => 2,
            'conversion_date'     => '2026-10-01',
            'condition'           => 'used',
            'depreciation_method' => 'straight_line',
            'useful_life_months'  => 60,
            'useful_life_reason'  => 'Penetapan masa manfaat 60 bulan garis lurus sesuai skenario UAT',
        ])->assertSessionHasNoErrors()->assertRedirect();

        // Konversi 10 unit Kabel LAN & Konektor ke Bahan Habis Pakai
        $this->post("/acquisitions/{$itemKabel->acquisition_item_id}/convert", [
            'quantity'  => 10,
            'condition' => 'new',
        ])->assertSessionHasNoErrors()->assertRedirect();

        // Konversi 1 unit Mesin Roasting Kopi Pro: Garis Lurus, 60 bulan (default MSN 5 thn), residu 0 (@Rp 1.000.000/bulan)
        $this->post("/acquisitions/{$itemRoasting->acquisition_item_id}/convert", [
            'quantity'            => 1,
            'conversion_date'     => '2026-10-05',
            'condition'           => 'new',
            'depreciation_method' => 'straight_line',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $servers = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('acquisition_item_id', $itemServer->acquisition_item_id)
            ->orderBy('asset_id')
            ->get();
        $this->assertCount(2, $servers);
        $server1 = $servers[0];
        $server2 = $servers[1];

        $roasting = Asset::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('acquisition_item_id', $itemRoasting->acquisition_item_id)
            ->firstOrFail();

        $this->assertDatabaseHas('consumable_items', [
            'tenant_id'           => $tenantId,
            'acquisition_item_id' => $itemKabel->acquisition_item_id,
            'quantity'            => 10,
        ]);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 4: Biaya Pasca-Perolehan OpEx (2026-10-20, Rp 2.400.000)
        // ═══════════════════════════════════════════════════════════════
        $this->post('/post-acquisition-costs', [
            'asset_id'         => $roasting->asset_id,
            'transaction_date' => '2026-10-20',
            'cost_type'        => 'opex',
            'amount'           => 2400000,
            'description'      => 'Servis rutin Mesin Roasting Kopi Pro',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $roasting->refresh();
        $this->assertEquals(60000000.00, (float) $roasting->book_value);

        $opexRecord = PostAcquisitionCost::withoutGlobalScopes()
            ->where('asset_id', $roasting->asset_id)
            ->firstOrFail();
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $opexRecord->journal_id,
            'account_id' => $coa('5-1200')->account_id,
            'debit'      => '2400000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $opexRecord->journal_id,
            'account_id' => $coa('1-1100')->account_id,
            'debit'      => '0.00',
            'kredit'     => '2400000.00',
        ]);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 5: Posting Penyusutan Bulan ke-1 (2026-10)
        // ═══════════════════════════════════════════════════════════════
        $this->post('/depreciations', [
            'period' => '2026-10',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $server1->refresh();
        $server2->refresh();
        $roasting->refresh();

        $this->assertEquals(14750000.00, (float) $server1->book_value);
        $this->assertEquals(250000.00, (float) $server1->accumulated_depreciation);
        $this->assertEquals(14750000.00, (float) $server2->book_value);
        $this->assertEquals(250000.00, (float) $server2->accumulated_depreciation);
        $this->assertEquals(59000000.00, (float) $roasting->book_value);
        $this->assertEquals(1000000.00, (float) $roasting->accumulated_depreciation);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 6: Uji Penurunan Nilai PSAK 48 & Penyusutan 2026-11
        // ═══════════════════════════════════════════════════════════════
        $this->post('/impairments', [
            'asset_id'              => $roasting->asset_id,
            'impairment_date'       => '2026-11-05',
            'fair_value_less_costs' => 47200000,
            'value_in_use'          => 45000000,
            'reason'                => 'Komponen pemanas rusak akibat lonjakan tegangan listrik.',
        ])->assertSessionHasNoErrors()->assertRedirect(route('impairments.index'));

        $impairment = Impairment::withoutGlobalScopes()
            ->where('asset_id', $roasting->asset_id)
            ->firstOrFail();
        $this->assertEquals(47200000.00, (float) $impairment->recoverable_amount);
        $this->assertEquals(11800000.00, (float) $impairment->impairment_loss);
        $this->assertStringStartsWith('IMP-202611-', $impairment->journal->no_ref);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $impairment->journal_id,
            'account_id' => $coa('7-1100')->account_id,
            'debit'      => '11800000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $impairment->journal_id,
            'account_id' => $coa('1-2195')->account_id,
            'debit'      => '0.00',
            'kredit'     => '11800000.00',
        ]);

        // Eksekusi Penyusutan 2026-11: Mesin Roasting 47.200.000 / 59 bln = Rp 800.000 (NBV -> 46.400.000)
        $this->post('/depreciations', [
            'period' => '2026-11',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $roasting->refresh();
        $server1->refresh();
        $server2->refresh();

        $depNovRoasting = Depreciation::withoutGlobalScopes()
            ->where('asset_id', $roasting->asset_id)
            ->where('period', '2026-11')
            ->firstOrFail();

        $this->assertEquals(800000.00, (float) $depNovRoasting->depreciation_amount);
        $this->assertEquals(1800000.00, (float) $depNovRoasting->accumulated_depreciation);
        $this->assertEquals(46400000.00, (float) $roasting->book_value);
        $this->assertEquals(14500000.00, (float) $server2->book_value);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 7: Uji Pembalikan Kerugian PSAK 48 (Ceiling Guard) — 2026-12-05
        // ═══════════════════════════════════════════════════════════════
        $this->post('/impairment-reversals', [
            'asset_id'              => $roasting->asset_id,
            'reversal_date'         => '2026-12-05',
            'fair_value_less_costs' => 65000000,
            'reason'                => 'Penggantian modul kontrol & kenaikan harga pasar mesin roasting',
        ])->assertSessionHasNoErrors()->assertRedirect(route('impairment-reversals.index'));

        $reversal = ImpairmentReversal::withoutGlobalScopes()
            ->where('asset_id', $roasting->asset_id)
            ->firstOrFail();

        // Ceiling historis: 60.000.000 - (2 * 1.000.000) = 58.000.000 -> tertahan di 11.600.000 (bukan 11.800.000)
        $this->assertEquals(58000000.00, (float) $reversal->hypothetical_carrying_amount);
        $this->assertEquals(11600000.00, (float) $reversal->reversal_amount);
        $this->assertStringStartsWith('REV-IMP-202612-', $reversal->journal->no_ref);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $reversal->journal_id,
            'account_id' => $coa('1-2195')->account_id,
            'debit'      => '11600000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $reversal->journal_id,
            'account_id' => $coa('7-1150')->account_id,
            'debit'      => '0.00',
            'kredit'     => '11600000.00',
        ]);

        $roasting->refresh();
        $this->assertEquals(58000000.00, (float) $roasting->book_value);
        $this->assertEquals(200000.00, (float) $roasting->accumulated_impairment);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 8: Pelepasan Aset (Sale), Prediksi MLR Batch, & Simulasi EAC
        // ═══════════════════════════════════════════════════════════════
        // Jual Server Rack Dell #2 (NBV 14.500.000) tanggal 2026-12-10 seharga 15.200.000 -> Laba 700.000
        $this->post('/disposals', [
            'asset_id'              => $server2->asset_id,
            'disposal_date'         => '2026-12-10',
            'disposal_type'         => 'sale',
            'proceeds_amount'       => 15200000,
            'buyer_or_recipient'    => 'PT Mitra Data Center',
            'reference_document_no' => 'BA-SALE-UAT-01',
            'notes'                 => 'Penjualan unit Server Rack Dell #2',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $server2->refresh();
        $this->assertSame('disposed', $server2->status);
        $this->assertEquals(0.00, (float) $server2->book_value);

        $disposal = AssetDisposal::withoutGlobalScopes()
            ->where('asset_id', $server2->asset_id)
            ->firstOrFail();
        $this->assertEquals(700000.00, (float) $disposal->gain_loss_amount);
        $this->assertStringStartsWith('DISP-202612-', $disposal->journal->no_ref);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $disposal->journal_id,
            'account_id' => $coa('1-1100')->account_id,
            'debit'      => '15200000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $disposal->journal_id,
            'account_id' => $coa('1-2190')->account_id,
            'debit'      => '500000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $disposal->journal_id,
            'account_id' => $coa('1-2100')->account_id,
            'debit'      => '0.00',
            'kredit'     => '15000000.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $disposal->journal_id,
            'account_id' => $coa('4-1100')->account_id,
            'debit'      => '0.00',
            'kredit'     => '700000.00',
        ]);

        // Prediksi Nilai Sisa (MLR) — Hitung Semua Aset Aktif
        $this->post('/predictions/salvage', [
            'mode'            => 'batch',
            'prediction_date' => '2027-12-31',
        ])->assertSessionHasNoErrors()->assertRedirect(route('predictions.salvage.index'));

        $predServer1 = SalvagePrediction::withoutGlobalScopes()
            ->where('asset_id', $server1->asset_id)
            ->latest('salvage_prediction_id')
            ->firstOrFail();
        $predRoasting = SalvagePrediction::withoutGlobalScopes()
            ->where('asset_id', $roasting->asset_id)
            ->latest('salvage_prediction_id')
            ->firstOrFail();

        $this->assertGreaterThanOrEqual(0.0, (float) $predServer1->predicted_salvage_value);
        $this->assertGreaterThanOrEqual(0.0, (float) $predRoasting->predicted_salvage_value);
        $this->assertNotNull($predRoasting->r_squared);
        $this->assertNotNull($predRoasting->rmse);

        $this->get(route('predictions.salvage.index'))
            ->assertOk()
            ->assertSee($server1->asset_code)
            ->assertSee($roasting->asset_code);

        // Rekomendasi EAC untuk Mesin Roasting dengan kandidat baru lebih hemat biaya
        $this->post('/recommendations/eac', [
            'asset_id'                  => $roasting->asset_id,
            'analysis_date'             => '2026-12-15',
            'discount_rate_percent'     => 10,
            'defender_current_value'    => 58000000,
            'defender_terminal_salvage' => 0,
            'defender_remaining_years'  => 4,
            'defender_annual_opex'      => 18000000,
            'challenger_name'           => 'Mesin Roasting EcoSmart Gen-3',
            'challenger_cost'           => 65000000,
            'challenger_salvage'        => 10000000,
            'challenger_life_years'     => 6,
            'challenger_annual_opex'    => 4000000,
            'notes'                     => 'Simulasi penggantian UAT hemat listrik & servis',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $eacRec = ReplacementRecommendation::withoutGlobalScopes()
            ->where('asset_id', $roasting->asset_id)
            ->latest('replacement_recommendation_id')
            ->firstOrFail();
        $this->assertSame('replace_now', $eacRec->recommendation_status);
        $this->assertGreaterThan(0, (float) $eacRec->annual_savings);

        // ═══════════════════════════════════════════════════════════════
        // LANGKAH 9: Audit Akhir Lintas Laporan & Role Pimpinan
        // ═══════════════════════════════════════════════════════════════
        // 9a. Jurnal Umum seimbang penuh
        $this->get(route('accounting.journals'))
            ->assertOk()
            ->assertSee('BALANCED');

        // 9b. Buku Besar 5 akun kunci:
        // 1-2190 Akum. Penyusutan: Kredit 1.500.000 + Kredit 1.300.000 - Debit 500.000 = Rp 2.300.000,00
        $this->get(route('accounting.ledger', ['account_id' => $coa('1-2190')->account_id]))
            ->assertOk()
            ->assertSee('Rp 2.300.000,00');

        // 1-2195 Akum. Impairment: Kredit 11.800.000 - Debit 11.600.000 = Rp 200.000,00
        $this->get(route('accounting.ledger', ['account_id' => $coa('1-2195')->account_id]))
            ->assertOk()
            ->assertSee('Rp 200.000,00');

        // 4-1100 Laba Pelepasan: Kredit 700.000 = Rp 700.000,00
        $this->get(route('accounting.ledger', ['account_id' => $coa('4-1100')->account_id]))
            ->assertOk()
            ->assertSee('Rp 700.000,00');

        // 7-1150 Pendapatan Pembalikan Impairment: Kredit 11.600.000 = Rp 11.600.000,00
        $this->get(route('accounting.ledger', ['account_id' => $coa('7-1150')->account_id]))
            ->assertOk()
            ->assertSee('Rp 11.600.000,00');

        // 5-1200 Beban Pemeliharaan (OpEx murni): Debit 2.400.000 = Rp 2.400.000,00
        $this->get(route('accounting.ledger', ['account_id' => $coa('5-1200')->account_id]))
            ->assertOk()
            ->assertSee('Rp 2.400.000,00');

        // 7-1100 Rugi Penurunan Nilai (PSAK 48 murni): Debit 11.800.000 = Rp 11.800.000,00
        $this->get(route('accounting.ledger', ['account_id' => $coa('7-1100')->account_id]))
            ->assertOk()
            ->assertSee('Rp 11.800.000,00');

        // 9c. Kartu Aset Tetap: Mesin Roasting (NBV akhir 58.000.000) & Server Rack #2 (NBV akhir Rp 0)
        $this->get(route('reports.asset-card', ['asset_id' => $roasting->asset_id]))
            ->assertOk()
            ->assertSee('Pengujian Impairment (PSAK 48)')
            ->assertSee('Pembalikan Penurunan Nilai (PSAK 48)')
            ->assertSee('58.000.000');

        $cardServer2 = $this->get(route('reports.asset-card', ['asset_id' => $server2->asset_id]));
        $cardServer2->assertOk()
            ->assertSee('Pelepasan Aset (Sale)');
        $this->assertEquals(0.0, (float) $cardServer2->viewData('summary')['net_book_value']);

        // 9d. Logout -> Login sebagai Pimpinan
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', [
            'email'    => $pimpinanUser->email,
            'password' => 'password',
        ])->assertRedirect(route('executive.dashboard'));
        $this->assertAuthenticatedAs($pimpinanUser);

        // Buka Dasbor Eksekutif: Total NBV = 14.500.000 (Server #1) + 58.000.000 (Roasting) = Rp 72.500.000
        $execResp = $this->get(route('executive.dashboard', ['year' => 2026]));
        $execResp->assertOk()
            ->assertSee('Dashboard Eksekutif Manajemen Aset')
            ->assertSee('Rp 72.500.000')
            ->assertSee('Mesin Roasting Kopi Pro')
            ->assertSee('Impairment PSAK 48');

        // Pastikan seluruh endpoint tambah/ubah transaksi ditolak 403 untuk Pimpinan
        $this->get('/acquisitions/create')->assertForbidden();
        $this->post('/acquisitions', [])->assertForbidden();
        $this->get('/vendor-payments')->assertForbidden();
        $this->post('/vendor-payments', [])->assertForbidden();
        $this->get('/conversions')->assertForbidden();
        $this->get('/post-acquisition-costs/create')->assertForbidden();
        $this->post('/post-acquisition-costs', [])->assertForbidden();
        $this->get('/depreciations/create')->assertForbidden();
        $this->post('/depreciations', [])->assertForbidden();
        $this->get('/impairments/create')->assertForbidden();
        $this->post('/impairments', [])->assertForbidden();
        $this->get('/impairment-reversals/create')->assertForbidden();
        $this->post('/impairment-reversals', [])->assertForbidden();
        $this->get('/disposals/create')->assertForbidden();
        $this->post('/disposals', [])->assertForbidden();
        $this->post('/predictions/salvage', [])->assertForbidden();
        $this->get('/recommendations/eac/create')->assertForbidden();
        $this->post('/recommendations/eac', [])->assertForbidden();
        $this->put(route('assets.update', $roasting->asset_id), ['asset_name' => 'Hack'])->assertForbidden();
    }

    private function cleanTenantTransactions(int $tenantId): void
    {
        ReplacementRecommendation::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        SalvagePrediction::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        AssetDisposal::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        ImpairmentReversal::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        Impairment::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        PostAcquisitionCost::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        Depreciation::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        ConsumableItem::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        Asset::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();
        VendorPayment::withoutGlobalScopes()->where('tenant_id', $tenantId)->delete();

        $acqIds = Acquisition::withoutGlobalScopes()->where('tenant_id', $tenantId)->pluck('acquisition_id');
        if ($acqIds->isNotEmpty()) {
            DB::table('acquisition_items')->whereIn('acquisition_id', $acqIds)->delete();
            Acquisition::withoutGlobalScopes()->whereIn('acquisition_id', $acqIds)->delete();
        }

        $journalIds = JournalHeader::withoutGlobalScopes()->where('tenant_id', $tenantId)->pluck('journal_id');
        if ($journalIds->isNotEmpty()) {
            JournalDetail::whereIn('journal_id', $journalIds)->delete();
            JournalHeader::withoutGlobalScopes()->whereIn('journal_id', $journalIds)->delete();
        }
    }
}
