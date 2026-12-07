<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Selaraskan role ke aktor Use Case "Kelola User & Role"
     * (admin, staff_aset, teknisi, pimpinan) dan tambahkan status aktif akun.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('role');
        });

        // Perlebar enum dulu agar pemetaan nilai lama -> baru tidak melanggar constraint.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'akuntan', 'manajer', 'teknisi', 'staff_aset', 'pimpinan'])
                ->default('akuntan')
                ->change();
        });

        DB::table('users')->where('role', 'akuntan')->update(['role' => 'staff_aset']);
        DB::table('users')->where('role', 'manajer')->update(['role' => 'pimpinan']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'staff_aset', 'teknisi', 'pimpinan'])
                ->default('staff_aset')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'akuntan', 'manajer', 'teknisi', 'staff_aset', 'pimpinan'])
                ->default('staff_aset')
                ->change();
        });

        DB::table('users')->where('role', 'staff_aset')->update(['role' => 'akuntan']);
        DB::table('users')->where('role', 'pimpinan')->update(['role' => 'manajer']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'akuntan', 'manajer', 'teknisi'])
                ->default('akuntan')
                ->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
