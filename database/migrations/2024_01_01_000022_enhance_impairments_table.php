<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('impairments', function (Blueprint $table) {
            $table->decimal('fair_value_less_costs', 15, 2)->nullable()->after('carrying_amount');
            $table->decimal('value_in_use', 15, 2)->nullable()->after('fair_value_less_costs');
            $table->decimal('carrying_amount_after', 15, 2)->nullable()->after('impairment_loss');
            $table->text('reason')->nullable()->after('carrying_amount_after');
        });
    }

    public function down(): void
    {
        Schema::table('impairments', function (Blueprint $table) {
            $table->dropColumn([
                'fair_value_less_costs',
                'value_in_use',
                'carrying_amount_after',
                'reason',
            ]);
        });
    }
};
