<?php

namespace Database\Seeders;

use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data demo untuk keperluan bimbingan TA.
     *
     * Perintah:
     *   php artisan db:seed
     * atau fresh + seed sekaligus:
     *   php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        // ─────────────────────────────────────────────────────────
        // 1. TENANT DEMO
        // ─────────────────────────────────────────────────────────
        /** @var Tenant $tenant */
        $tenant = Tenant::create([
            'company_name' => 'PT Nusantara Logistik Tbk',
            'subdomain'    => 'nusantara',
            'status'       => 'active',
        ]);

        // ─────────────────────────────────────────────────────────
        // 2. USER AKUNTAN DEMO
        // ─────────────────────────────────────────────────────────
        User::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->tenant_id,
            'username'  => 'Akuntan Nusantara',
            'email'     => 'akuntan@nusantara.test',
            'password'  => Hash::make('password'),
            'role'      => 'akuntan',
        ]);

        // ─────────────────────────────────────────────────────────
        // 3. KATEGORI ASET (3 Standar)
        // ─────────────────────────────────────────────────────────
        $categories = [
            [
                'tenant_id'          => $tenant->tenant_id,
                'category_name'      => 'Kendaraan Operasional',
                'useful_life_years'  => 8,
                'depreciation_method' => 'straight_line',
            ],
            [
                'tenant_id'          => $tenant->tenant_id,
                'category_name'      => 'Peralatan IT',
                'useful_life_years'  => 4,
                'depreciation_method' => 'straight_line',
            ],
            [
                'tenant_id'          => $tenant->tenant_id,
                'category_name'      => 'Mesin Produksi',
                'useful_life_years'  => 10,
                'depreciation_method' => 'straight_line',
            ],
        ];

        AssetCategory::withoutGlobalScopes()->insert($categories);

        // ─────────────────────────────────────────────────────────
        // 4. CHART OF ACCOUNTS (COA) STANDAR ASET TETAP
        // ─────────────────────────────────────────────────────────
        $accounts = [
            // ── Aset (normal_balance: debit) ──────────────────────
            [
                'tenant_id'      => $tenant->tenant_id,
                'account_code'   => '1-1100',
                'account_name'   => 'Kas & Bank',
                'account_type'   => 'Asset',
                'normal_balance' => 'debit',
            ],
            [
                'tenant_id'      => $tenant->tenant_id,
                'account_code'   => '1-2100',
                'account_name'   => 'Aset Tetap - Kendaraan',
                'account_type'   => 'Asset',
                'normal_balance' => 'debit',
            ],
            [
                'tenant_id'      => $tenant->tenant_id,
                'account_code'   => '1-2200',
                'account_name'   => 'Aset Tetap - Peralatan IT',
                'account_type'   => 'Asset',
                'normal_balance' => 'debit',
            ],
            [
                'tenant_id'      => $tenant->tenant_id,
                'account_code'   => '1-2300',
                'account_name'   => 'Aset Tetap - Mesin',
                'account_type'   => 'Asset',
                'normal_balance' => 'debit',
            ],
            // ── Liabilitas (normal_balance: kredit) ───────────────
            [
                'tenant_id'      => $tenant->tenant_id,
                'account_code'   => '2-1100',
                'account_name'   => 'Utang Usaha / Pembelian Aset',
                'account_type'   => 'Liability',
                'normal_balance' => 'kredit',
            ],
            // ── Pendapatan (normal_balance: kredit) ───────────────
            [
                'tenant_id'      => $tenant->tenant_id,
                'account_code'   => '4-9100',
                'account_name'   => 'Pendapatan Hibah Aset',
                'account_type'   => 'Revenue',
                'normal_balance' => 'kredit',
            ],
        ];

        ChartOfAccount::withoutGlobalScopes()->insert($accounts);

        $this->command->info('✅ Seeder berhasil! Data demo:');
        $this->command->info("   Tenant  : PT Nusantara Logistik Tbk (subdomain: nusantara)");
        $this->command->info("   Login   : akuntan@nusantara.test / password");
        $this->command->info("   Kategori: 3 (Kendaraan, Peralatan IT, Mesin)");
        $this->command->info("   COA     : 6 akun standar aset tetap");
    }
}
