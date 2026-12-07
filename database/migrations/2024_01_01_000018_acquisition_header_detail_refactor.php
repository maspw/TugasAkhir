<?php

use App\Support\LegacyAcquisitionBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Detail item per dokumen perolehan.
        Schema::create('acquisition_items', function (Blueprint $table) {
            $table->id('acquisition_item_id');
            $table->foreignId('acquisition_id')
                ->constrained('acquisitions', 'acquisition_id')
                ->cascadeOnDelete();
            $table->enum('item_type', ['fixed_asset', 'consumable']);
            $table->string('item_name');
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('asset_categories', 'category_id');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_cost', 15, 2);
            $table->unsignedInteger('converted_qty')->default(0);
            $table->timestamps();
        });

        // 2. Aset tetap menunjuk ke baris detailnya (tanpa kolom quantity di assets).
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('acquisition_item_id')
                ->nullable()
                ->after('category_id')
                ->constrained('acquisition_items', 'acquisition_item_id')
                ->nullOnDelete();
        });

        // 3. Kolom header baru (nullable dulu agar backfill aman).
        Schema::table('acquisitions', function (Blueprint $table) {
            $table->string('invoice_no')->nullable()->after('vendor_name');
            $table->enum('source_type', ['cash', 'credit', 'grant', 'gift'])->nullable()->after('journal_id');
            $table->date('acquisition_date')->nullable()->after('source_type');
            $table->decimal('total_amount', 15, 2)->nullable()->after('acquisition_date');
            $table->enum('payment_status', ['paid', 'unpaid', 'not_applicable'])->nullable()->after('total_amount');
            $table->enum('valuation_basis', ['appraisal', 'market_price'])->nullable()->after('payment_status');
            $table->string('valuation_reference')->nullable()->after('valuation_basis');
            $table->string('reference_document_no')->nullable()->after('valuation_reference');
        });

        // 4a. Backfill header dari data unit lama.
        $legacyHeaders = DB::table('acquisitions as a')
            ->leftJoin('assets as s', 's.asset_id', '=', 'a.asset_id')
            ->select(
                'a.acquisition_id',
                'a.invoice_number',
                'a.payment_method',
                'a.created_at',
                's.acquisition_date',
                's.acquisition_cost'
            )
            ->get();

        foreach ($legacyHeaders as $row) {
            $sourceType = match ($row->payment_method) {
                'kredit' => 'credit',
                'hibah'  => 'grant',
                default  => 'cash',
            };

            $paymentStatus = match ($sourceType) {
                'cash'   => 'paid',
                'credit' => 'unpaid',
                default  => 'not_applicable',
            };

            DB::table('acquisitions')
                ->where('acquisition_id', $row->acquisition_id)
                ->update([
                    'invoice_no'       => $row->invoice_number,
                    'source_type'      => $sourceType,
                    'acquisition_date' => $row->acquisition_date
                        ?? date('Y-m-d', strtotime((string) $row->created_at)),
                    'total_amount'     => $row->acquisition_cost ?? 0,
                    'payment_status'   => $paymentStatus,
                ]);
        }

        // 4b. Backfill detail + tautkan aset lama ke baris detailnya.
        (new LegacyAcquisitionBackfill)->backfillItemsAndLinks();

        // 5. Header wajib terisi setelah backfill.
        Schema::table('acquisitions', function (Blueprint $table) {
            $table->enum('source_type', ['cash', 'credit', 'grant', 'gift'])
                ->default('cash')->nullable(false)->change();
            $table->date('acquisition_date')->nullable(false)->change();
            $table->decimal('total_amount', 15, 2)->default(0)->nullable(false)->change();
            $table->enum('payment_status', ['paid', 'unpaid', 'not_applicable'])
                ->default('paid')->nullable(false)->change();
        });

        // 6. Drop kolom level-unit dari header.
        Schema::table('acquisitions', function (Blueprint $table) {
            $table->dropForeign(['asset_id']);
        });

        Schema::table('acquisitions', function (Blueprint $table) {
            $table->dropColumn(['asset_id', 'invoice_number', 'payment_method']);
        });

        // 7. Akun perlengkapan/bahan habis pakai untuk item consumable.
        foreach (DB::table('tenants')->pluck('tenant_id') as $tenantId) {
            $exists = DB::table('chart_of_accounts')
                ->where('tenant_id', $tenantId)
                ->where('account_code', 'like', '1-14%')
                ->exists();

            if (! $exists) {
                DB::table('chart_of_accounts')->insert([
                    'tenant_id'    => $tenantId,
                    'account_code' => '1-1400',
                    'account_name' => 'Perlengkapan & Bahan Habis Pakai',
                    'account_type' => 'Aset Lancar',
                    'normal_balance' => 'debit',
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Kembalikan kolom level-unit pada header.
        Schema::table('acquisitions', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->after('tenant_id');
            $table->string('invoice_number')->nullable()->after('vendor_name');
            $table->string('payment_method')->nullable()->after('invoice_number');
        });

        foreach (DB::table('acquisitions')->get() as $row) {
            $item = DB::table('acquisition_items')
                ->where('acquisition_id', $row->acquisition_id)
                ->orderBy('acquisition_item_id')
                ->first();

            $assetId = $item
                ? DB::table('assets')
                    ->where('acquisition_item_id', $item->acquisition_item_id)
                    ->value('asset_id')
                : null;

            $paymentMethod = match ($row->source_type) {
                'credit'        => 'kredit',
                'grant', 'gift' => 'hibah',
                default         => 'tunai',
            };

            DB::table('acquisitions')
                ->where('acquisition_id', $row->acquisition_id)
                ->update([
                    'asset_id'        => $assetId,
                    'invoice_number'  => $row->invoice_no,
                    'payment_method'  => $paymentMethod,
                ]);
        }

        Schema::table('assets', function (Blueprint $table) {
            $table->dropForeign(['acquisition_item_id']);
            $table->dropColumn('acquisition_item_id');
        });

        Schema::dropIfExists('acquisition_items');

        Schema::table('acquisitions', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_no',
                'source_type',
                'acquisition_date',
                'total_amount',
                'payment_status',
                'valuation_basis',
                'valuation_reference',
                'reference_document_no',
            ]);
        });

        // Hapus akun perlengkapan bila tidak pernah dipakai jurnal.
        DB::table('chart_of_accounts')
            ->where('account_code', '1-1400')
            ->whereNotIn('account_id', function ($query) {
                $query->select('account_id')->from('journal_details');
            })
            ->delete();
    }
};
