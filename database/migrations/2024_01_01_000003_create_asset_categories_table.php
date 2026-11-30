<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id('category_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->string('category_name');
            $table->unsignedTinyInteger('useful_life_years');
            $table->string('depreciation_method'); // e.g. 'straight_line', 'declining_balance'
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_categories');
    }
};
