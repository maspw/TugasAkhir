<?php

namespace Tests\Feature;

use App\Models\Acquisition;
use App\Models\Asset;
use App\Models\AssetCategory;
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

        $this->category = AssetCategory::withoutGlobalScopes()->create([
            'tenant_id'           => $this->tenant->tenant_id,
            'category_code'       => 'IT',
            'category_name'       => 'Peralatan IT',
            'useful_life_years'   => 4,
            'depreciation_method' => 'straight_line',
            'is_depreciable'      => true,
        ]);

        $this->actingAs($this->user);
    }

    public function test_valid_file_is_imported_without_acquisition_journal_and_readable_by_depreciation_service(): void
    {
        $codeA = 'LEGACY-' . Str::upper(Str::random(5));
        $codeB = 'LEGACY-' . Str::upper(Str::random(5));

        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$codeA, 'Mesin Produksi Lama', 'IT', '2024-01-15', 10000000, 2500000, 0, 7500000, 0, 60, 'straight_line', 'active'],
                [$codeB, 'Kendaraan Lama', 'IT', '2024-02-01', 5000000, 0, 0, 5000000, 0, 24, 'straight_line', 'active'],
            ]),
        ]);

        $response->assertRedirect(route('assets.import.index'));
        $response->assertSessionHasNoErrors();

        $assets = Asset::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->whereIn('asset_code', [$codeA, $codeB])
            ->get()
            ->keyBy('asset_code');

        $this->assertCount(2, $assets);

        foreach ($assets as $asset) {
            $this->assertNull($asset->acquisition_item_id);
            $this->assertSame($this->category->category_id, $asset->category_id);
        }

        $this->assertEquals('10000000.00', $assets[$codeA]->acquisition_cost);
        $this->assertEquals('2500000.00', $assets[$codeA]->accumulated_depreciation);
        $this->assertEquals('0.00', $assets[$codeA]->accumulated_impairment);
        $this->assertEquals('7500000.00', $assets[$codeA]->book_value);

        // Impor legacy tidak boleh membuat dokumen perolehan maupun jurnal ACQ.
        $this->assertSame(0, Acquisition::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->count());
        $this->assertSame(0, JournalHeader::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->tenant_id)
            ->where('no_ref', 'like', 'ACQ-%')
            ->count());

        $service = app(DepreciationService::class);

        $this->assertSame('2024-01', $service->minimumPeriod($this->tenant->tenant_id));

        $previewJan = $service->previewBatch($this->tenant->tenant_id, '2024-01');
        $this->assertSame(1, $previewJan['eligible_count']);
        $this->assertTrue($previewJan['items']->contains(
            fn (array $item) => $item['asset']->asset_code === $codeA
        ));

        $previewFeb = $service->previewBatch($this->tenant->tenant_id, '2024-02');
        $this->assertSame(2, $previewFeb['eligible_count']);
        $this->assertGreaterThan(0, $previewFeb['total_depreciation']);
    }

    public function test_one_unbalanced_row_rolls_back_the_entire_file(): void
    {
        $validCode = 'LEGACY-' . Str::upper(Str::random(5));
        $invalidCode = 'LEGACY-' . Str::upper(Str::random(5));

        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$validCode, 'Aset Valid', 'IT', '2024-01-15', 10000000, 2500000, 0, 7500000, 0, 60, 'straight_line', 'active'],
                [$invalidCode, 'Aset Tidak Seimbang', 'IT', '2024-01-15', 10000000, 2500000, 0, 7000000, 0, 60, 'straight_line', 'active'],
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
        ]);

        $code = 'LEGACY-' . Str::upper(Str::random(5));

        $response = $this->post('/assets/import', [
            'file' => $this->csvUpload([
                LegacyAssetImportService::HEADERS,
                [$code, 'Aset Kategori Asing', 'EXT', '2024-01-15', 1000000, 0, 0, 1000000, 0, 24, 'straight_line', 'active'],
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
                [$code, 'Aset dari Excel', 'IT', '2024-05-10', 8000000, 3000000, 500000, 4500000, 0, 48, 'straight_line', 'active'],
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
    }

    public function test_templates_are_downloadable_and_contain_the_expected_columns(): void
    {
        $csv = $this->get('/assets/import/template/csv');
        $csv->assertOk();
        $this->assertStringContainsString('asset_code,asset_name,category_code', $csv->streamedContent());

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
