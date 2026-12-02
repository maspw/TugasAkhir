<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Role teknisi untuk Use Case "Catat Pengeluaran Pasca-Perolehan"
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'akuntan', 'manajer', 'teknisi'])
                ->default('akuntan')
                ->change();
        });

        // 2. Tanggal transaksi aktual (tanggal jurnal) untuk post-acquisition costs
        Schema::table('post_acquisition_costs', function (Blueprint $table) {
            $table->date('transaction_date')->nullable()->after('journal_id');
        });

        DB::table('post_acquisition_costs')
            ->whereNull('transaction_date')
            ->update(['transaction_date' => DB::raw('DATE(created_at)')]);

        // 3. Selaraskan cost_type ke enum('opex','capex') sesuai Tabel 3.4.
        //    Perlebar ke string dulu agar data lama bisa dipetakan tanpa melanggar enum.
        Schema::table('post_acquisition_costs', function (Blueprint $table) {
            $table->string('cost_type', 30)->change();
        });

        DB::table('post_acquisition_costs')
            ->where('cost_type', 'CAPITAL_EXPENDITURE')
            ->update(['cost_type' => 'capex']);

        DB::table('post_acquisition_costs')
            ->where('cost_type', 'REVENUE_EXPENDITURE')
            ->update(['cost_type' => 'opex']);

        Schema::table('post_acquisition_costs', function (Blueprint $table) {
            $table->enum('cost_type', ['opex', 'capex'])->change();
            $table->date('transaction_date')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('post_acquisition_costs', function (Blueprint $table) {
            $table->string('cost_type', 30)->change();
        });

        DB::table('post_acquisition_costs')
            ->where('cost_type', 'capex')
            ->update(['cost_type' => 'CAPITAL_EXPENDITURE']);

        DB::table('post_acquisition_costs')
            ->where('cost_type', 'opex')
            ->update(['cost_type' => 'REVENUE_EXPENDITURE']);

        Schema::table('post_acquisition_costs', function (Blueprint $table) {
            $table->enum('cost_type', ['CAPITAL_EXPENDITURE', 'REVENUE_EXPENDITURE'])->change();
            $table->dropColumn('transaction_date');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'akuntan', 'manajer'])
                ->default('akuntan')
                ->change();
        });
    }
};
