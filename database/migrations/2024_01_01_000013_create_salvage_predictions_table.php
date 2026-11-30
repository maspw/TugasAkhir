<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salvage_predictions', function (Blueprint $table) {
            $table->id('salvage_prediction_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets', 'asset_id');
            $table->date('prediction_date');
            $table->decimal('predicted_salvage_value', 15, 2);
            $table->decimal('r_squared', 8, 6)->nullable(); // Koefisien Determinasi R²
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salvage_predictions');
    }
};
