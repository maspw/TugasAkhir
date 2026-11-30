<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impairments', function (Blueprint $table) {
            $table->id('impairment_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets', 'asset_id');
            $table->foreignId('journal_id')->constrained('journal_headers', 'journal_id');
            $table->foreignId('assessed_by_user_id')->constrained('users', 'user_id');
            $table->date('assessment_date');
            $table->decimal('carrying_amount', 15, 2);
            $table->decimal('recoverable_amount', 15, 2);
            $table->decimal('impairment_loss', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impairments');
    }
};
