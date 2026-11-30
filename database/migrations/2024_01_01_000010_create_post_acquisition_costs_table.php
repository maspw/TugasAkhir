<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_acquisition_costs', function (Blueprint $table) {
            $table->id('post_acquisition_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets', 'asset_id');
            $table->foreignId('journal_id')->constrained('journal_headers', 'journal_id');
            $table->foreignId('created_by_user_id')->constrained('users', 'user_id');
            $table->enum('cost_type', ['CAPITAL_EXPENDITURE', 'REVENUE_EXPENDITURE']);
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_acquisition_costs');
    }
};
