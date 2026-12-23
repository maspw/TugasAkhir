<?php

namespace Database\Seeders;

use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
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
        // 2. USER DEMO: ADMIN & STAFF ASET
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
        // 3. CHART OF ACCOUNTS (17 AKUN STANDAR — IDENTIK TABEL 2.2)
        // ─────────────────────────────────────────────────────────
        $accounts = [
            ['account_code' => '1-1100', 'account_name' => 'Kas / Bank', 'account_type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['account_code' => '1-1200', 'account_name' => 'Piutang Pelepasan Aset', 'account_type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['account_code' => '1-1400', 'account_name' => 'Perlengkapan & Bahan Habis Pakai', 'account_type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['account_code' => '1-2100', 'account_name' => 'Aset Tetap – Peralatan dan Mesin', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => '1-2105', 'account_name' => 'Aset Tetap Belum Dikonversi', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => '1-2110', 'account_name' => 'Aset Tetap – Kendaraan Operasional', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => '1-2120', 'account_name' => 'Aset Tetap – Bangunan', 'account_type' => 'Aset Tidak Lancar', 'normal_balance' => 'debit'],
            ['account_code' => '1-2190', 'account_name' => 'Akumulasi Penyusutan Aset Tetap', 'account_type' => 'Kontra-Aset', 'normal_balance' => 'kredit'],
            ['account_code' => '1-2195', 'account_name' => 'Akumulasi Penurunan Nilai Aset Tetap', 'account_type' => 'Kontra-Aset', 'normal_balance' => 'kredit'],
            ['account_code' => '2-1100', 'account_name' => 'Utang Usaha', 'account_type' => 'Liabilitas Jangka Pendek', 'normal_balance' => 'kredit'],
            ['account_code' => '2-2100', 'account_name' => 'Pendapatan Hibah Ditangguhkan', 'account_type' => 'Liabilitas', 'normal_balance' => 'kredit'],
            ['account_code' => '4-1100', 'account_name' => 'Laba Pelepasan Aset Tetap', 'account_type' => 'Pendapatan', 'normal_balance' => 'kredit'],
            ['account_code' => '4-1200', 'account_name' => 'Pendapatan Hibah', 'account_type' => 'Pendapatan', 'normal_balance' => 'kredit'],
            ['account_code' => '4-1300', 'account_name' => 'Pendapatan Sumbangan', 'account_type' => 'Pendapatan', 'normal_balance' => 'kredit'],
            ['account_code' => '5-1100', 'account_name' => 'Beban Penyusutan Aset Tetap', 'account_type' => 'Beban Operasional', 'normal_balance' => 'debit'],
            ['account_code' => '5-1200', 'account_name' => 'Beban Pemeliharaan dan Perbaikan Aset', 'account_type' => 'Beban Operasional', 'normal_balance' => 'debit'],
            ['account_code' => '5-1300', 'account_name' => 'Rugi Pelepasan Aset Tetap', 'account_type' => 'Beban Operasional', 'normal_balance' => 'debit'],
            ['account_code' => '7-1100', 'account_name' => 'Rugi Penurunan Nilai', 'account_type' => 'Beban Lain-Lain', 'normal_balance' => 'debit'],
            ['account_code' => '7-1200', 'account_name' => 'Keuntungan Pelepasan Aset Tetap', 'account_type' => 'Pendapatan Lain-Lain', 'normal_balance' => 'kredit'],
            ['account_code' => '7-1300', 'account_name' => 'Kerugian Pelepasan Aset Tetap', 'account_type' => 'Beban Lain-Lain', 'normal_balance' => 'debit'],
            ['account_code' => '7-1400', 'account_name' => 'Beban Sumbangan Keluar', 'account_type' => 'Beban Lain-Lain', 'normal_balance' => 'debit'],
        ];

        foreach ($accounts as $acc) {
            ChartOfAccount::withoutGlobalScopes()->updateOrCreate(
                [
                    'tenant_id'    => $tenant->tenant_id,
                    'account_code' => $acc['account_code'],
                ],
                $acc
            );
        }

        // Hapus akun 1-2130 (Tanah) yang tidak lagi termasuk 17 akun Tabel 2.2.
        // Akun yang sudah direferensikan jurnal posted tetap dipertahankan demi integritas.
        $legacyTanah = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenant->tenant_id)
            ->where('account_code', '1-2130')
            ->first();

        if ($legacyTanah) {
            $isReferenced = JournalDetail::withoutGlobalScopes()
                ->where('account_id', $legacyTanah->account_id)
                ->exists();

            if (! $isReferenced) {
                $legacyTanah->delete();
            }
        }

        // ─────────────────────────────────────────────────────────
        // 4. KATEGORI ASET (5 KATEGORI MULTI-METODE)
        // ─────────────────────────────────────────────────────────
        // Sinkronisasi nama kategori lama jika ada sebelum updateOrCreate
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
                'asset_account_code'  => '1-2130',
            ],
            [
                'category_code'       => 'BNG',
                'category_name'       => 'Bangunan',
                'useful_life_years'   => 20,
                'depreciation_method' => 'straight_line',
                'is_depreciable'      => true,
                'asset_account_code'  => '1-2120',
            ],
            [
                'category_code'       => 'MSN',
                'category_name'       => 'Peralatan dan Mesin',
                'useful_life_years'   => 5,
                'depreciation_method' => 'straight_line',
                'is_depreciable'      => true,
                'asset_account_code'  => '1-2100',
            ],
            [
                'category_code'       => 'IT',
                'category_name'       => 'Peralatan IT',
                'useful_life_years'   => 4,
                'depreciation_method' => 'declining_balance',
                'is_depreciable'      => true,
                'asset_account_code'  => '1-2100',
            ],
            [
                'category_code'       => 'KND',
                'category_name'       => 'Kendaraan Operasional',
                'useful_life_years'   => 8,
                'depreciation_method' => 'declining_balance',
                'is_depreciable'      => true,
                'asset_account_code'  => '1-2110',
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

        $this->command->info('✅ Seeder Master Data Lengkap berhasil:');
        $this->command->info("   Tenant   : PT Nusantara Logistik Tbk (nusantara)");
        $this->command->info("   COA      : 18 akun standar (17 Tabel 2.2 + akun perlengkapan 1-1400)");
        $this->command->info("   Kategori : 5 kategori multi-metode (TNH, BNG, MSN, IT, KND)");
    }
}
