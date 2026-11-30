<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replacement_recommendations', function (Blueprint $table) {
            $table->id('replacement_recommendation_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets', 'asset_id');
            $table->unsignedSmallInteger('forecast_year');
            $table->decimal('estimated_salvage_value', 15, 2);
            $table->decimal('eac_value', 15, 2);
            $table->string('recommendation'); // 'Pertahankan Aset' atau 'Ganti Aset'
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_recommendations');
    }
};
