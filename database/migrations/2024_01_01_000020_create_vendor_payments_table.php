<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_payments', function (Blueprint $table) {
            $table->id('payment_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->foreignId('acquisition_id')->constrained('acquisitions', 'acquisition_id')->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->foreignId('payment_account_id')->constrained('chart_of_accounts', 'account_id');
            $table->foreignId('journal_id')->constrained('journal_headers', 'journal_id');
            $table->timestamps();

            $table->index(['tenant_id', 'acquisition_id']);
        });

        DB::statement(
            "ALTER TABLE acquisitions MODIFY payment_status ENUM('paid', 'unpaid', 'partial', 'not_applicable') NOT NULL DEFAULT 'paid'"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_payments');

        DB::statement(
            "ALTER TABLE acquisitions MODIFY payment_status ENUM('paid', 'unpaid', 'not_applicable') NOT NULL DEFAULT 'paid'"
        );
    }
};
