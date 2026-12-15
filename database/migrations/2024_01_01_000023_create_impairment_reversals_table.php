<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impairment_reversals', function (Blueprint $table) {
            $table->id('reversal_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets', 'asset_id');
            $table->foreignId('journal_id')->constrained('journal_headers', 'journal_id');
            $table->date('reversal_date');
            $table->decimal('carrying_amount_before', 15, 2);
            $table->decimal('fair_value_less_costs', 15, 2)->nullable();
            $table->decimal('value_in_use', 15, 2)->nullable();
            $table->decimal('recoverable_amount', 15, 2);
            $table->decimal('hypothetical_carrying_amount', 15, 2);
            $table->decimal('reversal_amount', 15, 2);
            $table->decimal('carrying_amount_after', 15, 2);
            $table->text('reason');
            $table->foreignId('created_by')->constrained('users', 'user_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impairment_reversals');
    }
};
