<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalHeader;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DepreciationService;
use App\Services\LegacyAssetImportService;
use App\Support\Xlsx;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class LegacyAssetImportTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private User $user;
    private AssetCategory $category;
    private AssetCategory $vehicleCategory;
    private AssetCategory $landCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'company_name' => 'PT Uji Impor Aset',
            'subdomain'    => 'impor-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $this->user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->tenant_id,
            'username'  => 'Staf Impor',
            'email'     => 'impor-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $this->seedCoaForTenant($this->tenant->tenant_id);

        $this->category = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 4,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $this->vehicleCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'KND',
            'category_name'       => 'Kendaraan Operasional',
            'useful_life_years'   => 8,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2110',
        ]);

        $this->landCategory = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'TNH',
            'category_name'       => 'Tanah',
            'useful_life_years'   => 0,
            'depreciation_method' => null,
            'is_depreciable'      => false,
            'asset_account_code'  => '1-2130',
        ]);

        $this->actingAs($this->user);
    }

    public function test_valid_file_is_imported_with_balanced_opn_journal_and_readable_by_depreciation_service(): void
    {
        $codeA = 'LEGACY-' . Str::upper(Str::random(5));
        $codeB = 'LEGACY-' . Str::upper(Str::random(5));
        $codeC = 'LEGACY-' . Str::upper(Str::random(5));

        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$codeA, 'Server Rack Lama', 'IT', '2024-01-15', 10000000, 2500000, 500000, 7000000, 0, 60, 'straight_line', 'active', 15],
                [$codeB, 'Truk Box Lama', 'KND', '2024-02-01', 120000000, 30000000, 0, 90000000, 10000000, 96, 'straight_line', 'active', 24],
                [$codeC, 'Tanah Gudang Barat', 'TNH', '2024-02-10', 200000000, 0, 0, 200000000, 0, '', '', 'active', 0],
            ]),
        ]);

        $response->assertRedirect(route('assets.import.index'));
        $response->assertSessionHasNoErrors();

        $assets = Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->whereIn('asset_code', [$codeA, $codeB, $codeC])
            ->get()
            ->keyBy('asset_code');

        $this->assertCount(3, $assets);

        foreach ($assets as $asset) {
            $this->assertNull($asset->acquisition_item_id);
        }

        // Verifikasi penyimpanan initial_elapsed_months & useful_life_locked
        $this->assertSame(15, $assets[$codeA]->initial_elapsed_months);
        $this->assertTrue($assets[$codeA]->useful_life_locked);
        $this->assertSame(24, $assets[$codeB]->initial_elapsed_months);
        $this->assertTrue($assets[$codeB]->useful_life_locked);
        $this->assertSame(0, $assets[$codeC]->initial_elapsed_months);
        $this->assertFalse($assets[$codeC]->useful_life_locked);

        // Impor legacy tidak boleh membuat dokumen perolehan maupun jurnal ACQ.
        $this->assertSame(0, Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());
        $this->assertSame(0, JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('no_ref', 'like', 'ACQ-%')
            ->count());

        // Harus menghasilkan tepat 1 jurnal OPN seimbang bertanggal hari ini (bukan backdate ke 2024).
        $opnJournal = JournalHeader::withoutGlobalScopes()
            ->with('details.account')
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('source_type', 'opening_balance')
            ->sole();

        $this->assertStringStartsWith('OPN-' . now()->format('Ym') . '-', $opnJournal->no_ref);
        $this->assertSame($opnJournal->no_ref, $opnJournal->source_code);
        $this->assertSame(now()->toDateString(), $opnJournal->transaction_date->toDateString());

        $byCode = $opnJournal->details->keyBy(fn ($entry) => $entry->account->account_code);

        // Dr 1-2100 = 10.000.000, Dr 1-2110 = 120.000.000, Dr 1-2130 = 200.000.000 (Total Dr = 330.000.000)
        $this->assertEquals('10000000.00', $byCode['1-2100']->debit);
        $this->assertEquals('0.00', $byCode['1-2100']->kredit);
        $this->assertEquals('120000000.00', $byCode['1-2110']->debit);
        $this->assertEquals('200000000.00', $byCode['1-2130']->debit);

        // Cr 1-2190 = 32.500.000, Cr 1-2195 = 500.000, Cr 3-1100 = 297.000.000 (Total Cr = 330.000.000)
        $this->assertEquals('32500000.00', $byCode['1-2190']->kredit);
        $this->assertEquals('500000.00', $byCode['1-2195']->kredit);
        $this->assertEquals('297000000.00', $byCode['3-1100']->kredit);

        $totalDebit = round($opnJournal->details->sum(fn ($d) => (float) $d->debit), 2);
        $totalKredit = round($opnJournal->details->sum(fn ($d) => (float) $d->kredit), 2);
        $this->assertSame(330000000.0, $totalDebit);
        $this->assertSame($totalDebit, $totalKredit);

        // Filter laporan Jurnal Umum ?type=OPN mengenali jurnal saldo awal
        $this->get(route('accounting.journals', ['type' => 'OPN']))
            ->assertOk()
            ->assertSee($opnJournal->no_ref);

        $service = app(DepreciationService::class);
        $this->assertSame('2024-01', $service->minimumPeriod($this->tenant->tenant_id));

        $previewFeb = $service->previewBatch($this->tenant->tenant_id, '2024-02');
        $this->assertSame(2, $previewFeb['eligible_count']);
        $this->assertGreaterThan(0, $previewFeb['total_depreciation']);
    }

    public function test_non_depreciable_land_with_accumulated_depreciation_or_life_params_is_rejected(): void
    {
        $codeA = 'TNH-BAD-' . Str::upper(Str::random(4));
        $codeB = 'TNH-LIFE-' . Str::upper(Str::random(4));

        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$codeA, 'Tanah Susut Salah', 'TNH', '2023-05-01', 100000000, 5000000, 0, 95000000, 0, '', '', 'active', 0],
                [$codeB, 'Tanah Ada Umur', 'TNH', '2023-05-01', 100000000, 0, 0, 100000000, 0, 60, 'straight_line', 'active', 12],
            ]),
        ]);

        $response->assertSessionHasErrors('file');
        $messages = collect(session('errors')->get('file'));

        $this->assertTrue($messages->contains(
            fn (string $msg) => str_contains($msg, 'Baris 2') && str_contains($msg, 'accumulated_depreciation wajib 0')
        ));
        $this->assertTrue($messages->contains(
            fn (string $msg) => str_contains($msg, 'Baris 3')
                && str_contains($msg, 'useful_life_months wajib dikosongkan')
                && str_contains($msg, 'depreciation_method wajib dikosongkan')
                && str_contains($msg, 'initial_elapsed_months wajib 0')
        ));

        $this->assertSame(0, Asset::withoutGlobalScopes()->where('tenant_id', $this->tenant->tenant_id)->count());
        $this->assertSame(0, JournalHeader::withoutGlobalScopes()->where('tenant_id', $this->tenant->tenant_id)->count());
    }

    public function test_residual_value_status_consistency_and_elapsed_months_bounds_are_enforced(): void
    {
        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                // Baris 2: residual_value (8 jt) > book_value (7.5 jt)
                ['BAD-RES-1', 'Residu Melebihi NBV', 'IT', '2024-01-10', 10000000, 2500000, 0, 7500000, 8000000, 60, 'straight_line', 'active', 15],
                // Baris 3: fully_depreciated tapi book_value (2 jt) > residual_value (1 jt)
                ['BAD-STAT-1', 'Habis Susut Palsu', 'IT', '2024-01-10', 10000000, 8000000, 0, 2000000, 1000000, 60, 'straight_line', 'fully_depreciated', 60],
                // Baris 4: active pada aset depreciable tapi book_value == residual_value (sudah habis)
                ['BAD-STAT-2', 'Masih Aktif Padahal Habis', 'IT', '2024-01-10', 10000000, 9000000, 0, 1000000, 1000000, 60, 'straight_line', 'active', 60],
                // Baris 5: initial_elapsed_months (72) > useful_life_months (60)
                ['BAD-ELAP-1', 'Bulan Lewat Batas', 'IT', '2024-01-10', 10000000, 2500000, 0, 7500000, 0, 60, 'straight_line', 'active', 72],
                // Baris 6: status disposed diblokir
                ['BAD-DISP-1', 'Aset Sudah Dilepas', 'IT', '2024-01-10', 10000000, 10000000, 0, 0, 0, 60, 'straight_line', 'disposed', 60],
            ]),
        ]);

        $response->assertSessionHasErrors('file');
        $messages = collect(session('errors')->get('file'));

        $this->assertTrue($messages->contains(fn (string $m) => str_contains($m, 'Baris 2') && str_contains($m, 'residual_value tidak boleh melebihi book_value')));
        $this->assertTrue($messages->contains(fn (string $m) => str_contains($m, 'Baris 3') && str_contains($m, 'fully_depreciated')));
        $this->assertTrue($messages->contains(fn (string $m) => str_contains($m, 'Baris 4') && str_contains($m, 'ubah status menjadi fully_depreciated')));
        $this->assertTrue($messages->contains(fn (string $m) => str_contains($m, 'Baris 5') && str_contains($m, 'initial_elapsed_months tidak boleh melebihi useful_life_months')));
        $this->assertTrue($messages->contains(fn (string $m) => str_contains($m, 'Baris 6') && str_contains($m, 'disposed')));

        $this->assertSame(0, Asset::withoutGlobalScopes()->where('tenant_id', $this->tenant->tenant_id)->count());
    }

    public function test_different_tenants_can_import_identical_asset_code_while_same_tenant_duplicate_is_rejected(): void
    {
        $sharedCode = 'SHARED-LEGACY-' . Str::upper(Str::random(5));

        // Tenant A mengimpor $sharedCode -> berhasil
        $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$sharedCode, 'Laptop Tenant A', 'IT', '2024-03-01', 12000000, 3000000, 0, 9000000, 0, 48, 'straight_line', 'active', 12],
            ]),
        ])->assertSessionHasNoErrors();

        // Tenant A mengimpor ulang $sharedCode -> ditolak
        $dupSameTenant = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$sharedCode, 'Duplikat Tenant A', 'IT', '2024-03-01', 12000000, 3000000, 0, 9000000, 0, 48, 'straight_line', 'active', 12],
            ]),
        ]);
        $dupSameTenant->assertSessionHasErrors('file');

        // Siapkan Tenant B terpisah
        $tenantB = Tenant::create([
            'company_name' => 'PT Tenant Kedua',
            'subdomain'    => 'tenantb-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        $userB = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->tenant_id,
            'username'  => 'Staf Tenant B',
            'email'     => 'tenantb-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => 'staff_aset',
            'is_active' => true,
        ]);

        $this->seedCoaForTenant($tenantB->tenant_id);

        AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $tenantB->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT B',
            'useful_life_years'   => 4,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        // Tenant B mengimpor $sharedCode yang sama -> berhasil tanpa bocor/blokir lintas tenant
        $resB = $this->actingAs($userB)->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$sharedCode, 'Laptop Tenant B', 'IT', '2024-04-01', 16000000, 4000000, 0, 12000000, 0, 48, 'straight_line', 'active', 12],
            ]),
        ]);

        $resB->assertSessionHasNoErrors();

        $this->assertSame(2, Asset::withoutGlobalScopes()->where('asset_code', $sharedCode)->count());
    }

    public function test_one_unbalanced_row_rolls_back_the_entire_file(): void
    {
        $validCode = 'LEGACY-' . Str::upper(Str::random(5));
        $invalidCode = 'LEGACY-' . Str::upper(Str::random(5));

        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$validCode, 'Aset Valid', 'IT', '2024-01-15', 10000000, 2500000, 0, 7500000, 0, 60, 'straight_line', 'active', 15],
                [$invalidCode, 'Aset Tidak Seimbang', 'IT', '2024-01-15', 10000000, 2500000, 0, 7000000, 0, 60, 'straight_line', 'active', 15],
            ]),
        ]);

        $response->assertSessionHasErrors('file');

        $messages = collect(session('errors')->get('file'));

        $this->assertTrue($messages->contains(
            fn (string $message) => str_contains($message, 'Baris 3')
                && str_contains($message, 'tidak seimbang')
                && str_contains($message, 'Rp 500.000,00')
        ));

        $this->assertSame(0, Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->whereIn('asset_code', [$validCode, $invalidCode])
            ->count());

        $this->assertSame(0, JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());
    }

    public function test_category_from_another_tenant_is_rejected_with_row_number(): void
    {
        $otherTenant = Tenant::create([
            'company_name' => 'PT Tenant Lain',
            'subdomain'    => 'lain-' . Str::lower(Str::random(6)),
            'status'       => 'active',
        ]);

        AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $otherTenant->tenant_id,
            'category_code'       => 'EXT',
            'category_name'       => 'Kategori Tenant Lain',
            'useful_life_years'   => 4,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
            'asset_account_code'  => '1-2100',
        ]);

        $code = 'LEGACY-' . Str::upper(Str::random(5));

        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$code, 'Aset Kategori Asing', 'EXT', '2024-01-15', 1000000, 0, 0, 1000000, 0, 24, 'straight_line', 'active', 0],
            ]),
        ]);

        $response->assertSessionHasErrors('file');

        $messages = collect(session('errors')->get('file'));

        $this->assertTrue($messages->contains(
            fn (string $message) => str_contains($message, 'Baris 2')
                && str_contains($message, 'tidak ditemukan untuk tenant aktif')
        ));

        $this->assertSame(0, Asset::withoutGlobalScopes()
            ->where('asset_code', $code)
            ->count());
    }

    public function test_xlsx_file_is_supported(): void
    {
        $code = 'LEGACY-' . Str::upper(Str::random(5));
        $path = tempnam(sys_get_temp_dir(), 'legacy-test-') . '.xlsx';

        Xlsx::write($path, [[
            'name' => 'Aset Lama',
            'rows' => [
                LegacyAssetImportService::HEADERS,
                [$code, 'Aset dari Excel', 'IT', '2024-05-10', 8000000, 3000000, 500000, 4500000, 0, 48, 'straight_line', 'active', 18],
            ],
        ]]);

        $content = file_get_contents($path);
        @unlink($path);

        $response = $this->post('/assets/import', [
            'file' => UploadedFile::fake()->createWithContent('legacy.xlsx', $content),
        ]);

        $response->assertSessionHasNoErrors();

        $asset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('asset_code', $code)
            ->sole();

        $this->assertNull($asset->acquisition_item_id);
        $this->assertEquals('4500000.00', $asset->book_value);
        $this->assertEquals('500000.00', $asset->accumulated_impairment);
        $this->assertSame(18, $asset->initial_elapsed_months);
        $this->assertTrue($asset->useful_life_locked);
    }

    public function test_templates_are_downloadable_and_contain_the_expected_columns(): void
    {
        $csv = $this->get('/assets/import/template/csv');
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('asset_code,asset_name,category_code', $content);
        $this->assertStringContainsString('initial_elapsed_months', $content);

        $this->get('/assets/import/template/xlsx')
            ->assertOk()
            ->assertDownload('template-impor-aset-lama.xlsx');
    }

    public function test_non_privileged_roles_cannot_access_import_or_template(): void
    {
        foreach (['teknisi', 'pimpinan'] as $role) {
            $user = User::withoutGlobalScopes()->create([
                'tenant_id' => $this->tenant->tenant_id,
                'username'  => 'Uji ' . $role,
                'email'     => $role . '-' . Str::random(6) . '@uji.test',
                'password'  => 'password',
                'role'      => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)->get('/assets/import')->assertForbidden();
            $this->actingAs($user)->get('/assets/import/template/csv')->assertForbidden();
            $this->actingAs($user)->post('/assets/import', [
                'file' => $this->csvUpload([LegacyAssetImportService::HEADERS]),
            ])->assertForbidden();
        }
    }

    private function seedCoaForTenant(int $tenantId): void
    {
        // Sengaja tidak membuat 3-1100 terlebih dahulu agar turut memverifikasi auto-firstOrCreate opening_equity.
        $accounts = [
            ['1-2100', 'Aset Tetap – Peralatan dan Mesin', 'Aset Tidak Lancar', 'debit'],
            ['1-2110', 'Aset Tetap – Kendaraan Operasional', 'Aset Tidak Lancar', 'debit'],
            ['1-2130', 'Aset Tetap – Tanah', 'Aset Tidak Lancar', 'debit'],
            ['1-2190', 'Akumulasi Penyusutan Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['1-2195', 'Akumulasi Penurunan Nilai Aset Tetap', 'Kontra-Aset', 'kredit'],
            ['5-1100', 'Beban Penyusutan Aset Tetap', 'Beban Operasional', 'debit'],
        ];

        foreach ($accounts as [$code, $name, $type, $normal]) {
            ChartOfAccount::withoutGlobalScopes()->create([
                'tenant_id'        => $tenantId,
                'account_code'     => $code,
                'account_name'     => $name,
                'account_type'     => $type,
                'normal_balance'   => $normal,
                'is_system_locked' => true,
            ]);
        }
    }

    /**
     * @param array<int, array<int, mixed>> $rows
     */
    private function csvUpload(array $rows): UploadedFile
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return UploadedFile::fake()->createWithContent('legacy.csv', $content);
    }
}
