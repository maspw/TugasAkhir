<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VendorPayment;
use App\Services\DocumentNumberService;
use App\Services\VendorPaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcquisitionConversionPaymentControlsTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $staffUser;
    private AssetCategory $itCategory;
    private ChartOfAccount $cashCoa;
    private ChartOfAccount $payableCoa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name'            => 'PT Uji Kontrol Transaksi SIA',
            'subdomain'               => 'ctrl3-' . Str::lower(Str::random(6)),
            'status'                  => 'active',
            'depreciation_run_day'    => 28,
            'depreciation_cutoff_day' => 15,
        ]);

        $this->staffUser = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Staff Kontrol Uji',
            'email'     => 'staff-ctrl3-' . Str::lower(Str::random(6)) . '@uji.test',
            'password'  => 'password',
            'role'      => User::ROLE_STAFF_ASET,
            'is_active' => true,
        ]);

        $accCfg = config('accounting.accounts');

        $this->cashCoa = $this->makeCoa($accCfg['cash'], 'Kas / Bank', 'Aset Lancar', 'debit');
        $this->makeCoa($accCfg['consumable'], 'Perlengkapan & Bahan Habis Pakai', 'Aset Lancar', 'debit');
        $this->makeCoa($accCfg['unconverted_asset'], 'Aset Tetap Belum Dikonversi', 'Aset Tidak Lancar', 'debit');
        $this->makeCoa($accCfg['default_fixed_asset'], 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit');
        $this->makeCoa($accCfg['accumulated_depreciation'], 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit');
        $this->payableCoa = $this->makeCoa($accCfg['accounts_payable'], 'Utang Usaha', 'Liabilitas Jangka Pendek', 'kredit');
        $this->makeCoa($accCfg['depreciation_expense'], 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit');

        $this->itCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 5,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => $accCfg['default_fixed_asset'],
        ]);

        $this->actingAs($this->staffUser);
    }

    /**
     * 1. Setelah penyusutan 2026-10 (cutoff tgl 15) diposting:
     *    - Akuisisi baru 2026-10-29 berhasil, backdate 2026-09-15 & future-date besok ditolak.
     *    - Konversi 2026-10-29 (> cutoff 15) berhasil, backdate 2026-10-10 (<= cutoff 15) & 2026-09-20 ditolak.
     *    - Pembayaran vendor 2026-10-29 berhasil, backdate 2026-09-25 ditolak.
     */
    public function test_cutoff_boundaries_after_october_depreciation_posting(): void
    {
        // Siapkan 1 faktur kredit bulan September (2026-09-10) yang belum dikonversi & belum dibayar
        // sebelum penyusutan 2026-10 diposting, untuk menguji penolakan backdate konversi & bayar ke September.
        $this->post('/acquisitions', [
            'source_type'      => 'credit',
            'invoice_no'       => 'INV-SEP-OPEN-01',
            'vendor_name'      => 'PT Vendor September',
            'acquisition_date' => '2026-09-10',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Workstation Gudang September',
                'category_id' => $this->itCategory->category_id,
                'quantity'    => 2,
                'unit_cost'   => 12000000,
            ]],
        ])->assertSessionHasNoErrors();

        $sepAcquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('invoice_no', 'INV-SEP-OPEN-01')
            ->firstOrFail();
        $sepItem = $sepAcquisition->items()->firstOrFail();

        // Aset aktif yang sudah siap pakai sejak 2026-10-05 agar batch penyusutan 2026-10 dapat diposting
        Asset::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_id'         => $this->itCategory->category_id,
            'asset_code'          => 'AST-CTRL-' . Str::upper(Str::random(8)),
            'asset_name'          => 'Server Utama Oktober',
            'acquisition_date'    => '2026-10-01',
            'conversion_date'     => '2026-10-05',
            'acquisition_cost'    => 60000000.00,
            'book_value'          => 60000000.00,
            'residual_value'      => 0.00,
            'depreciation_method' => 'straight_line',
            'status'              => 'active',
        ]);

        // Posting penyusutan 2026-10 (cutoff = 2026-10-15)
        $this->post('/depreciations', [
            'period' => '2026-10',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $tomorrow = now()->addDay()->toDateString();

        // ─────────────────────────────────────────────────────────
        // A. AKUISISI: 2026-10-29 BERHASIL, 2026-09-15 & BESOK DITOLAK
        // ─────────────────────────────────────────────────────────
        $this->from('/acquisitions/create')
            ->post('/acquisitions', [
                'source_type'      => 'cash',
                'vendor_name'      => 'PT Backdate September',
                'acquisition_date' => '2026-09-15',
                'items'            => [[
                    'item_type'   => 'fixed_asset',
                    'item_name'   => 'Laptop Backdate Sept',
                    'category_id' => $this->itCategory->category_id,
                    'quantity'    => 1,
                    'unit_cost'   => 10000000,
                ]],
            ])
            ->assertRedirect('/acquisitions/create')
            ->assertSessionHasErrors('acquisition_date');

        $this->from('/acquisitions/create')
            ->post('/acquisitions', [
                'source_type'      => 'cash',
                'vendor_name'      => 'PT Masa Depan',
                'acquisition_date' => $tomorrow,
                'items'            => [[
                    'item_type'   => 'fixed_asset',
                    'item_name'   => 'Laptop Besok',
                    'category_id' => $this->itCategory->category_id,
                    'quantity'    => 1,
                    'unit_cost'   => 10000000,
                ]],
            ])
            ->assertRedirect('/acquisitions/create')
            ->assertSessionHasErrors('acquisition_date');

        // Akuisisi tanggal 2026-10-29 (bulan yang sama dengan penyusutan 2026-10) WAJIB BERHASIL
        $this->post('/acquisitions', [
            'source_type'      => 'credit',
            'invoice_no'       => 'INV-OCT-29',
            'vendor_name'      => 'PT Akhir Oktober',
            'acquisition_date' => '2026-10-29',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Laptop Akhir Oktober',
                'category_id' => $this->itCategory->category_id,
                'quantity'    => 1,
                'unit_cost'   => 15000000,
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $oct29Acq = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('invoice_no', 'INV-OCT-29')
            ->firstOrFail();

        $this->assertStringStartsWith('ACQ-202610-', $oct29Acq->acquisition_code);

        // ─────────────────────────────────────────────────────────
        // B. KONVERSI: 2026-10-10 & 2026-09-20 DITOLAK, 2026-10-29 BERHASIL
        // ─────────────────────────────────────────────────────────
        // Backdate ke 2026-09-20 (<= 2026-10-15) -> DITOLAK
        $this->from("/acquisitions/{$sepItem->acquisition_item_id}/convert")
            ->post("/acquisitions/{$sepItem->acquisition_item_id}/convert", [
                'quantity'        => 1,
                'condition'       => 'new',
                'conversion_date' => '2026-09-20',
            ])
            ->assertSessionHasErrors('conversion_date');

        // Backdate ke 2026-10-10 (<= cutoff 2026-10-15) -> DITOLAK
        $this->from("/acquisitions/{$sepItem->acquisition_item_id}/convert")
            ->post("/acquisitions/{$sepItem->acquisition_item_id}/convert", [
                'quantity'        => 1,
                'condition'       => 'new',
                'conversion_date' => '2026-10-10',
            ])
            ->assertSessionHasErrors('conversion_date');

        // Future-date besok -> DITOLAK
        $this->from("/acquisitions/{$sepItem->acquisition_item_id}/convert")
            ->post("/acquisitions/{$sepItem->acquisition_item_id}/convert", [
                'quantity'        => 1,
                'condition'       => 'new',
                'conversion_date' => $tomorrow,
            ])
            ->assertSessionHasErrors('conversion_date');

        $sepItem->refresh();
        $this->assertSame(0, $sepItem->converted_qty);

        // Konversi tanggal 2026-10-29 (> cutoff 15) -> BERHASIL
        $this->post("/acquisitions/{$sepItem->acquisition_item_id}/convert", [
            'quantity'        => 1,
            'condition'       => 'new',
            'conversion_date' => '2026-10-29',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $sepItem->refresh();
        $this->assertSame(1, $sepItem->converted_qty);

        $convertedAsset = Asset::withoutGlobalScopes()
            ->where('acquisition_item_id', $sepItem->acquisition_item_id)
            ->sole();
        $this->assertSame('2026-10-29', $convertedAsset->conversion_date->toDateString());

        // ─────────────────────────────────────────────────────────
        // C. PEMBAYARAN VENDOR: 2026-09-25 DITOLAK, 2026-10-29 BERHASIL
        // ─────────────────────────────────────────────────────────
        // Backdate ke 2026-09-25 (periode 2026-09 < 2026-10) -> DITOLAK
        $this->from('/vendor-payments')
            ->post('/vendor-payments', [
                'acquisition_id' => $sepAcquisition->acquisition_id,
                'payment_date'   => '2026-09-25',
                'amount'         => 10000000,
            ])
            ->assertSessionHasErrors('payment_date');

        // Pembayaran pada 2026-10-29 (bulan berjalan yang sama setelah tgl run penyusutan) -> BERHASIL
        $this->post('/vendor-payments', [
            'acquisition_id' => $sepAcquisition->acquisition_id,
            'payment_date'   => '2026-10-29',
            'amount'         => 10000000,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $payment = VendorPayment::withoutGlobalScopes()
            ->where('acquisition_id', $sepAcquisition->acquisition_id)
            ->sole();

        $this->assertStringStartsWith('PAY-202610-', $payment->journal->no_ref);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $payment->journal_id,
            'account_id' => $this->payableCoa->account_id,
            'debit'      => '10000000.00',
            'kredit'     => '0.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'journal_id' => $payment->journal_id,
            'account_id' => $this->cashCoa->account_id,
            'debit'      => '0.00',
            'kredit'     => '10000000.00',
        ]);
    }

    /**
     * 2. Pembayaran vendor dengan payment_date < acquisition_date ditolak
     *    dengan validation error pada field payment_date.
     */
    public function test_vendor_payment_before_acquisition_date_is_rejected(): void
    {
        $this->post('/acquisitions', [
            'source_type'      => 'credit',
            'invoice_no'       => 'INV-NOV-15',
            'vendor_name'      => 'PT Vendor November',
            'acquisition_date' => '2026-11-15',
            'items'            => [[
                'item_type'   => 'fixed_asset',
                'item_name'   => 'Printer Laser',
                'category_id' => $this->itCategory->category_id,
                'quantity'    => 1,
                'unit_cost'   => 6000000,
            ]],
        ])->assertSessionHasNoErrors();

        $acquisition = Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('invoice_no', 'INV-NOV-15')
            ->firstOrFail();

        // Uji via HTTP FormRequest
        $this->from('/vendor-payments')
            ->post('/vendor-payments', [
                'acquisition_id' => $acquisition->acquisition_id,
                'payment_date'   => '2026-11-10',
                'amount'         => 6000000,
            ])
            ->assertRedirect('/vendor-payments')
            ->assertSessionHasErrors('payment_date');

        // Uji langsung ke VendorPaymentService (lapis kedua)
        $serviceRejected = false;
        try {
            app(VendorPaymentService::class)->record([
                'acquisition_id' => $acquisition->acquisition_id,
                'payment_date'   => '2026-11-10',
                'amount'         => 6000000,
            ]);
        } catch (ValidationException $e) {
            $serviceRejected = array_key_exists('payment_date', $e->errors());
        }
        $this->assertTrue($serviceRejected, 'VendorPaymentService wajib menolak payment_date < acquisition_date.');

        $this->assertSame(0, VendorPayment::withoutGlobalScopes()
            ->where('acquisition_id', $acquisition->acquisition_id)
            ->count());
    }

    /**
     * 3. DocumentNumberService menghasilkan urutan ACQ, CNV, PAY, dan INV yang unik tanpa bentrok
     *    (termasuk tahan terhadap gap nomor / tidak memakai count() + 1).
     */
    public function test_document_number_service_generates_unique_sequences_without_collision(): void
    {
        $docService = app(DocumentNumberService::class);
        $tenantId = (int) $this->tenant->tenant_id;

        // Gunakan periode terisolasi (2019-03) karena journal_headers.no_ref bersifat unik global lintas tenant.
        // Simulasikan gap nomor: hanya 1 faktur berkode INV-201903-0005 (count()+1 akan salah menghasilkan 0002).
        $existingJournal = JournalHeader::create([
            'tenant_id'        => $tenantId,
            'no_ref'           => 'ACQ-201903-0001',
            'transaction_date' => '2019-03-05',
            'description'      => 'Jurnal Awal Maret 2019',
        ]);

        Acquisition::withoutGlobalScopes()->create([
            'tenant_id'        => $tenantId,
            'journal_id'       => $existingJournal->journal_id,
            'acquisition_code' => 'ACQ-201903-0003',
            'source_type'      => Acquisition::SOURCE_CASH,
            'invoice_no'       => 'INV-201903-0005',
            'vendor_name'      => 'PT Gap Nomor',
            'acquisition_date' => '2019-03-05',
            'total_amount'     => 5000000.00,
            'payment_status'   => Acquisition::PAYMENT_PAID,
        ]);

        // nextAcquisitionCode melanjutkan setelah 0003 -> 0004
        $this->assertSame('ACQ-201903-0004', $docService->nextAcquisitionCode($tenantId, '2019-03-10'));

        // nextInvoiceNumber memakai orderByDesc('invoice_no') -> 0006 (bukan count()+1 = 0002)
        $this->assertSame('INV-201903-0006', $docService->nextInvoiceNumber($tenantId, '2019-03-10'));

        // preferredRef yang belum dipakai dikembalikan apa adanya
        $this->assertSame('ACQ-201903-0004', $docService->nextJournalRef('ACQ', '2019-03-10', 'ACQ-201903-0004'));

        // preferredRef yang SUDAH terpakai wajib bergeser ke nomor unik berikutnya
        $this->assertSame('ACQ-201903-0002', $docService->nextJournalRef('ACQ', '2019-03-10', 'ACQ-201903-0001'));

        // CNV dan PAY berurutan tanpa bentrok
        $cnv1 = $docService->nextJournalRef('CNV', '2019-03-10');
        $this->assertSame('CNV-201903-0001', $cnv1);
        JournalHeader::create([
            'tenant_id'        => $tenantId,
            'no_ref'           => $cnv1,
            'transaction_date' => '2019-03-10',
            'description'      => 'Konversi 1',
        ]);
        $this->assertSame('CNV-201903-0002', $docService->nextJournalRef('CNV', '2019-03-11'));

        $pay1 = $docService->nextJournalRef('PAY', '2019-03-12');
        $this->assertSame('PAY-201903-0001', $pay1);
        JournalHeader::create([
            'tenant_id'        => $tenantId,
            'no_ref'           => $pay1,
            'transaction_date' => '2019-03-12',
            'description'      => 'Pembayaran 1',
        ]);
        $this->assertSame('PAY-201903-0002', $docService->nextJournalRef('PAY', '2019-03-13'));
    }

    private function makeCoa(string $code, string $name, string $type, string $normal): ChartOfAccount
    {
        return ChartOfAccount::withoutGlobalScopes()->create([
            'tenant_id'        => $this->tenant->tenant_id,
            'account_code'     => $code,
            'account_name'     => $name,
            'account_type'     => $type,
            'normal_balance'   => $normal,
            'is_system_locked' => true,
        ]);
    }
}
