<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('replacement_recommendations', function (Blueprint $table) {
            $table->date('analysis_date')->nullable()->after('asset_id');
            $table->decimal('discount_rate', 6, 4)->default(0.1000)->after('analysis_date');
            $table->decimal('defender_current_value', 15, 2)->default(0)->after('discount_rate');
            $table->decimal('defender_terminal_salvage', 15, 2)->default(0)->after('defender_current_value');
            $table->integer('defender_remaining_years')->default(1)->after('defender_terminal_salvage');
            $table->decimal('defender_annual_opex', 15, 2)->default(0)->after('defender_remaining_years');
            $table->decimal('defender_eac', 15, 2)->default(0)->after('defender_annual_opex');
            $table->string('challenger_name', 150)->nullable()->after('defender_eac');
            $table->decimal('challenger_cost', 15, 2)->default(0)->after('challenger_name');
            $table->decimal('challenger_salvage', 15, 2)->default(0)->after('challenger_cost');
            $table->integer('challenger_life_years')->default(1)->after('challenger_salvage');
            $table->decimal('challenger_annual_opex', 15, 2)->default(0)->after('challenger_life_years');
            $table->decimal('challenger_eac', 15, 2)->default(0)->after('challenger_annual_opex');
            $table->decimal('annual_savings', 15, 2)->default(0)->after('challenger_eac');
            $table->enum('recommendation_status', ['replace_now', 'monitor', 'retain'])
                ->default('retain')
                ->after('annual_savings');
            $table->text('notes')->nullable()->after('recommendation_status');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users', 'user_id');
        });
    }

    public function down(): void
    {
        Schema::table('replacement_recommendations', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'analysis_date',
                'discount_rate',
                'defender_current_value',
                'defender_terminal_salvage',
                'defender_remaining_years',
                'defender_annual_opex',
                'defender_eac',
                'challenger_name',
                'challenger_cost',
                'challenger_salvage',
                'challenger_life_years',
                'challenger_annual_opex',
                'challenger_eac',
                'annual_savings',
                'recommendation_status',
                'notes',
                'created_by',
            ]);
        });
    }
};
