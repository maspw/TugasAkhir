<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salvage_predictions', function (Blueprint $table) {
            $table->integer('age_months_projected')->default(0)->after('prediction_date');
            $table->decimal('acquisition_cost_input', 15, 2)->default(0)->after('age_months_projected');
            $table->decimal('cumulative_opex_input', 15, 2)->default(0)->after('acquisition_cost_input');
            $table->decimal('net_impairment_input', 15, 2)->default(0)->after('cumulative_opex_input');
            $table->decimal('rmse', 15, 2)->default(0)->after('r_squared');
            $table->integer('sample_size')->default(0)->after('rmse');
            $table->enum('model_source', ['historical_ols', 'hybrid_benchmark'])
                ->default('hybrid_benchmark')
                ->after('sample_size');
            $table->json('coefficients_json')->nullable()->after('model_source');
            $table->foreignId('created_by')->nullable()->after('coefficients_json')->constrained('users', 'user_id');
        });
    }

    public function down(): void
    {
        Schema::table('salvage_predictions', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'age_months_projected',
                'acquisition_cost_input',
                'cumulative_opex_input',
                'net_impairment_input',
                'rmse',
                'sample_size',
                'model_source',
                'coefficients_json',
                'created_by',
            ]);
        });
    }
};
