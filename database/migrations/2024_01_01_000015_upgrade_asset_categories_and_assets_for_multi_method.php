<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_categories', function (Blueprint $table) {
            $table->string('category_code', 20)->nullable()->after('tenant_id');
            $table->enum('depreciation_method', ['straight_line', 'declining_balance'])->nullable()->change();
            $table->boolean('is_depreciable')->default(true)->after('depreciation_method');
            $table->string('asset_account_code', 20)->nullable()->after('is_depreciable');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->decimal('residual_value', 15, 2)->default(0)->after('book_value');
            $table->enum('depreciation_method', ['straight_line', 'declining_balance'])->nullable()->after('residual_value');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['residual_value', 'depreciation_method']);
        });

        Schema::table('asset_categories', function (Blueprint $table) {
            $table->dropColumn(['category_code', 'is_depreciable', 'asset_account_code']);
            $table->string('depreciation_method')->nullable(false)->change();
        });
    }
};
