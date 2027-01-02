<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('assets', 'initial_elapsed_months')) {
            Schema::table('assets', function (Blueprint $table) {
                if (Schema::hasColumn('assets', 'useful_life_months')) {
                    $table->unsignedSmallInteger('initial_elapsed_months')
                        ->default(0)
                        ->after('useful_life_months');
                } else {
                    $table->unsignedSmallInteger('initial_elapsed_months')
                        ->default(0);
                }
            });
        }

        // Expand-then-contract: tambahkan composite unique (tenant_id, asset_code) terlebih dahulu
        // agar constraint unik dan index FK tenant_id tetap terjaga tanpa celah sebelum melepas global unique lama.
        if (! Schema::hasIndex('assets', ['tenant_id', 'asset_code'], 'unique')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->unique(['tenant_id', 'asset_code'], 'assets_tenant_id_asset_code_unique');
            });
        }

        if (Schema::hasIndex('assets', 'assets_asset_code_unique')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropUnique('assets_asset_code_unique');
            });
        }
    }

    public function down(): void
    {
        $hasCrossTenantDuplicate = DB::table('assets')
            ->select('asset_code')
            ->groupBy('asset_code')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (! $hasCrossTenantDuplicate && ! Schema::hasIndex('assets', 'assets_asset_code_unique')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->unique('asset_code', 'assets_asset_code_unique');
            });
        }

        // Pastikan index single-column pada tenant_id tersedia untuk FK sebelum menghapus composite unique.
        if (! Schema::hasIndex('assets', 'assets_tenant_id_foreign') && ! Schema::hasIndex('assets', ['tenant_id'])) {
            Schema::table('assets', function (Blueprint $table) {
                $table->index('tenant_id', 'assets_tenant_id_index');
            });
        }

        if (Schema::hasIndex('assets', 'assets_tenant_id_asset_code_unique')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropUnique('assets_tenant_id_asset_code_unique');
            });
        }

        if (Schema::hasColumn('assets', 'initial_elapsed_months')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropColumn('initial_elapsed_months');
            });
        }
    }
};
