<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id('account_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->string('account_code');
            $table->string('account_name');
            $table->string('account_type'); // Asset, Liability, Expense, Revenue, Equity
            $table->enum('normal_balance', ['debit', 'kredit']);
            $table->timestamps();

            $table->unique(['tenant_id', 'account_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
