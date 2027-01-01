<?php

namespace Database\Seeders;

use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data master lengkap per tenant (idempotent dengan updateOrCreate).
     */
    public function run(): void
    {
        $accCfg = config('accounting.accounts');
        $lockedCodes = config('accounting.system_locked_codes', []);

        // ─────────────────────────────────────────────────────────
        // 1. TENANT DEMO
        // ─────────────────────────────────────────────────────────
        /** @var Tenant $tenant */
        $tenant = Tenant::updateOrCreate(
            ['subdomain' => 'nusantara'],
            [
                'company_name' => 'PT Nusantara Logistik Tbk',
                'status'       => 'active',
            ]
        );

        // ─────────────────────────────────────────────────────────
        // 2. USER DEMO: ADMIN, STAFF ASET, PIMPINAN, TEKNISI
        // ─────────────────────────────────────────────────────────
        User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'admin@nusantara.test'],
            [
                'tenant_id' => $tenant->tenant_id,
                'username'  => 'Admin Nusantara',
                'password'  => Hash::make('password'),
                'role'      => 'admin',
                'is_active' => true,
            ]
        );

        User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'akuntan@nusantara.test'],
            [
                'tenant_id' => $tenant->tenant_id,
                'username'  => 'Akuntan Nusantara',
                'password'  => Hash::make('password'),
                'role'      => 'staff_aset',
                'is_active' => true,
            ]
        );

        User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'pimpinan@nusantara.test'],
            [
                'tenant_id' => $tenant->tenant_id,
                'username'  => 'Pimpinan Nusantara',
                'password'  => Hash::make('password'),
                'role'      => 'pimpinan',
                'is_active' => true,
            ]
        );

        User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'teknisi@nusantara.test'],
            [
                'tenant_id' => $tenant->tenant_id,
                'username'  => 'Teknisi Nusantara',
                'password'  => Hash::make('password'),
                'role'      => 'teknisi',
                'is_active' => true,
            ]
        );

        // ─────────────────────────────────────────────────────────
        // 3. CHART OF ACCOUNTS STANDAR (TERMASUK TANAH 1-2130)
        // ─────────────────────────────────────────────────────────
        $accounts = [
            ['account_code' => $accCfg['cash'], 'account_name' => 'Kas / Bank', 'account_type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['disposal_receivable'], 'account_name' => 'Piutang Pelepasan Aset', 'account_type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['consumable'], 'account_name' => 'Perlengkapan & Bahan Habis Pakai', 'account_type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['default_fixed_asset'], 'account_name' => 'Aset Tetap – Peralatan dan Mesin', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['unconverted_asset'], 'account_name' => 'Aset Tetap Belum Dikonversi', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['vehicle_asset'], 'account_name' => 'Aset Tetap – Kendaraan Operasional', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['building_asset'], 'account_name' => 'Aset Tetap – Bangunan', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['land_asset'], 'account_name' => 'Aset Tetap – Tanah', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['accumulated_depreciation'], 'account_name' => 'Akumulasi Penyusutan Aset Tetap', 'account_type' => 'Kontra-Aset', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['accumulated_impairment'], 'account_name' => 'Akumulasi Penurunan Nilai Aset Tetap', 'account_type' => 'Kontra-Aset', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['accounts_payable'], 'account_name' => 'Utang Usaha', 'account_type' => 'Liabilitas Jangka Pendek', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['deferred_grant_income'], 'account_name' => 'Pendapatan Hibah Ditangguhkan', 'account_type' => 'Liabilitas', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['opening_equity'], 'account_name' => 'Ekuitas / Saldo Awal Migrasi', 'account_type' => 'Ekuitas', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['disposal_gain'], 'account_name' => 'Laba Pelepasan Aset Tetap', 'account_type' => 'Pendapatan', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['grant_income'], 'account_name' => 'Pendapatan Hibah', 'account_type' => 'Pendapatan', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['gift_income'], 'account_name' => 'Pendapatan Sumbangan', 'account_type' => 'Pendapatan', 'normal_balance' => 'kredit'],
            ['account_code' => $accCfg['depreciation_expense'], 'account_name' => 'Beban Penyusutan Aset Tetap', 'account_type' => 'Beban Operasional', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['maintenance_expense'], 'account_name' => 'Beban Pemeliharaan dan Perbaikan Aset', 'account_type' => 'Beban Operasional', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['disposal_loss'], 'account_name' => 'Rugi Pelepasan Aset Tetap', 'account_type' => 'Beban Operasional', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['impairment_loss'], 'account_name' => 'Rugi Penurunan Nilai', 'account_type' => 'Beban Lain-Lain', 'normal_balance' => 'debit'],
            ['account_code' => $accCfg['impairment_reversal_income'], 'account_name' => 'Pendapatan Pembalikan Rugi Penurunan Nilai', 'account_type' => 'Pendapatan Lain-Lain', 'normal_balance' => 'kredit'],
            ['account_code' => '7-1400', 'account_name' => 'Beban Sumbangan Keluar', 'account_type' => 'Beban Lain-Lain', 'normal_balance' => 'debit'],
        ];

        foreach ($accounts as $acc) {
            $acc['is_system_locked'] = in_array($acc['account_code'], $lockedCodes, true);

            ChartOfAccount::withoutGlobalScopes()->updateOrCreate(
                [
                    'tenant_id'    => $tenant->tenant_id,
                    'account_code' => $acc['account_code'],
                ],
                $acc
            );
        }

        // Bersihkan akun duplikat pelepasan aset lama (7-1200 & 7-1300) hanya bila belum direferensikan journal_entries
        $duplicateCodes = ['7-1200', '7-1300'];
        $duplicateCoas = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->whereIn('account_code', $duplicateCodes)
            ->get();

        foreach ($duplicateCoas as $dup) {
            $isReferenced = JournalEntry::withoutGlobalScopes()
                ->where('account_id', $dup->account_id)
                ->exists();

            if (! $isReferenced) {
                $dup->delete();
            }
        }

        // ─────────────────────────────────────────────────────────
        // 4. KATEGORI ASET (5 KATEGORI MULTI-METODE)
        // ─────────────────────────────────────────────────────────
        AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->where('category_name', 'Mesin Produksi')
            ->update(['category_name' => 'Peralatan dan Mesin']);

        $categories = [
            [
                'category_code'       => 'TNH',
                'category_name'       => 'Tanah',
                'useful_life_years'   => 0,
                'depreciation_method' => null,
                'is_depreciable'      => false,
                'asset_account_code'  => $accCfg['land_asset'],
            ],
            [
                'category_code'       => 'BNG',
                'category_name'       => 'Bangunan',
                'useful_life_years'   => 20,
                'depreciation_method' => 'straight_line',
                'is_depreciable'      => true,
                'asset_account_code'  => $accCfg['building_asset'],
            ],
            [
                'category_code'       => 'MSN',
                'category_name'       => 'Peralatan dan Mesin',
                'useful_life_years'   => 5,
                'depreciation_method' => 'straight_line',
                'is_depreciable'      => true,
                'asset_account_code'  => $accCfg['default_fixed_asset'],
            ],
            [
                'category_code'       => 'IT',
                'category_name'       => 'Peralatan IT',
                'useful_life_years'   => 4,
                'depreciation_method' => 'declining_balance',
                'is_depreciable'      => true,
                'asset_account_code'  => $accCfg['default_fixed_asset'],
            ],
            [
                'category_code'       => 'KND',
                'category_name'       => 'Kendaraan Operasional',
                'useful_life_years'   => 8,
                'depreciation_method' => 'declining_balance',
                'is_depreciable'      => true,
                'asset_account_code'  => $accCfg['vehicle_asset'],
            ],
        ];

        foreach ($categories as $cat) {
            $existing = AssetCategory::withoutGlobalScopes()
                ->where('tenant_id', $tenant->tenant_id)
                ->where(function ($q) use ($cat) {
                    $q->where('category_code', $cat['category_code'])
                      ->orWhere('category_name', $cat['category_name']);
                })
                ->first();

            if ($existing) {
                $existing->update($cat);
            } else {
                AssetCategory::withoutGlobalScopes()->create(array_merge($cat, [
                    'tenant_id' => $tenant->tenant_id,
                ]));
            }
        }

        $this->command?->info('✅ Seeder Master Data Lengkap berhasil:');
        $this->command?->info('   Tenant   : PT Nusantara Logistik Tbk (nusantara)');
        $this->command?->info('   COA      : 22 akun standar tersinkron config/accounting.php (termasuk Tanah 1-2130)');
        $this->command?->info('   Kategori : 5 kategori multi-metode (TNH, BNG, MSN, IT, KND)');
    }
}
