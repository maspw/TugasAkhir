<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_disposals', function (Blueprint $table) {
            $table->decimal('acquisition_cost_snapshot', 15, 2)->default(0)->after('proceeds_amount');
            $table->decimal('accumulated_depreciation_snapshot', 15, 2)->default(0)->after('acquisition_cost_snapshot');
            $table->decimal('accumulated_impairment_snapshot', 15, 2)->default(0)->after('accumulated_depreciation_snapshot');
            $table->decimal('book_value_snapshot', 15, 2)->default(0)->after('accumulated_impairment_snapshot');
            $table->decimal('gain_loss_amount', 15, 2)->default(0)->after('book_value_snapshot');
            $table->string('buyer_or_recipient', 150)->nullable()->after('gain_loss_amount');
            $table->string('reference_document_no', 100)->nullable()->after('buyer_or_recipient');
            $table->text('notes')->nullable()->after('reference_document_no');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users', 'user_id');
        });
    }

    public function down(): void
    {
        Schema::table('asset_disposals', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'acquisition_cost_snapshot',
                'accumulated_depreciation_snapshot',
                'accumulated_impairment_snapshot',
                'book_value_snapshot',
                'gain_loss_amount',
                'buyer_or_recipient',
                'reference_document_no',
                'notes',
                'created_by',
            ]);
        });
    }
};
