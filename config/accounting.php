<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sistem Kode Bagan Akun (Chart of Accounts) Inti — AsetTrack SIA
    |--------------------------------------------------------------------------
    | Single Source of Truth untuk seluruh kode akun buku besar yang digunakan
    | oleh service transaksi, seeder, migrasi, dan pengendalian mutasi master.
    */
    'accounts' => [
        'cash'                       => '1-1100', // Kas / Bank
        'disposal_receivable'        => '1-1200', // Piutang Pelepasan Aset
        'consumable_prefix'          => '1-14',
        'consumable'                 => '1-1400', // Perlengkapan & Bahan Habis Pakai
        'default_fixed_asset'        => '1-2100', // Aset Tetap – Peralatan dan Mesin
        'unconverted_asset'          => '1-2105', // Aset Tetap Belum Dikonversi
        'vehicle_asset'              => '1-2110', // Aset Tetap – Kendaraan Operasional
        'building_asset'             => '1-2120', // Aset Tetap – Bangunan
        'land_asset'                 => '1-2130', // Aset Tetap – Tanah
        'accumulated_depreciation'   => '1-2190', // Akumulasi Penyusutan Aset Tetap
        'accumulated_impairment'     => '1-2195', // Akumulasi Penurunan Nilai Aset Tetap
        'accounts_payable'           => '2-1100', // Utang Usaha
        'deferred_grant_income'      => '2-2100', // Pendapatan Hibah Ditangguhkan
        'opening_equity'             => '3-1100', // Ekuitas / Saldo Awal Migrasi
        'disposal_gain'              => '4-1100', // Laba Pelepasan Aset Tetap
        'grant_income'               => '4-1200', // Pendapatan Hibah
        'gift_income'                => '4-1300', // Pendapatan Sumbangan
        'depreciation_expense'       => '5-1100', // Beban Penyusutan Aset Tetap
        'maintenance_expense'        => '5-1200', // Beban Pemeliharaan dan Perbaikan Aset
        'disposal_loss'              => '5-1300', // Rugi Pelepasan Aset Tetap
        'impairment_loss'            => '7-1100', // Rugi Penurunan Nilai
        'impairment_reversal_income' => '7-1150', // Pendapatan Pembalikan Rugi Penurunan Nilai
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar Kode Akun Inti yang Dikunci Sistem (is_system_locked = true)
    |--------------------------------------------------------------------------
    */
    'system_locked_codes' => [
        '1-1100',
        '1-1200',
        '1-1400',
        '1-2100',
        '1-2105',
        '1-2110',
        '1-2120',
        '1-2130',
        '1-2190',
        '1-2195',
        '2-1100',
        '2-2100',
        '3-1100',
        '4-1100',
        '4-1200',
        '4-1300',
        '5-1100',
        '5-1200',
        '5-1300',
        '7-1100',
        '7-1150',
    ],
];
