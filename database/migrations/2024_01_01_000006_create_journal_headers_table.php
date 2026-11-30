<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_headers', function (Blueprint $table) {
            $table->id('journal_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->string('no_ref')->unique();
            $table->date('transaction_date');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_headers');
    }
};
