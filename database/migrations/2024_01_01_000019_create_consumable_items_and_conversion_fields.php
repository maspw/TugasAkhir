<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Baris persediaan tipis hasil konversi item consumable (tanpa modul stok keluar).
        Schema::create('consumable_items', function (Blueprint $table) {
            $table->id('consumable_id');
            $table->foreignId('tenant_id')->constrained('tenants', 'tenant_id')->cascadeOnDelete();
            $table->foreignId('acquisition_item_id')
                ->constrained('acquisition_items', 'acquisition_item_id')
                ->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 15, 2);
            $table->timestamps();
        });

        // Field penetapan per unit aset: akumulasi, umur ekonomis batch, dan kuncinya.
        Schema::table('assets', function (Blueprint $table) {
            $table->decimal('accumulated_depreciation', 15, 2)->default(0)->after('book_value');
            $table->unsignedSmallInteger('useful_life_months')->nullable()->after('depreciation_method');
            $table->boolean('useful_life_locked')->default(false)->after('useful_life_months');
            $table->string('useful_life_override_reason')->nullable()->after('useful_life_locked');
        });

        // Aset lama: akumulasi = harga perolehan - nilai buku.
        DB::table('assets')->update([
            'accumulated_depreciation' => DB::raw('GREATEST(acquisition_cost - book_value, 0)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'accumulated_depreciation',
                'useful_life_months',
                'useful_life_locked',
                'useful_life_override_reason',
            ]);
        });

        Schema::dropIfExists('consumable_items');
    }
};
