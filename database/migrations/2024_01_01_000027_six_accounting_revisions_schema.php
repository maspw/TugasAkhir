<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah acquisition_code pada acquisitions (nullable dulu untuk backfill)
        Schema::table('acquisitions', function (Blueprint $table) {
            $table->string('acquisition_code', 40)->nullable()->after('journal_id');
        });

        $usedCodes = [];
        $seqCounters = [];

        $acquisitions = DB::table('acquisitions')
            ->leftJoin('journal_headers', 'acquisitions.journal_id', '=', 'journal_headers.journal_id')
            ->select(
                'acquisitions.acquisition_id',
                'acquisitions.tenant_id',
                'acquisitions.acquisition_date',
                'journal_headers.no_ref'
            )
            ->orderBy('acquisitions.acquisition_id')
            ->get();

        foreach ($acquisitions as $acq) {
            $tenantId = (int) $acq->tenant_id;
            $ym = $acq->acquisition_date
                ? Carbon::parse($acq->acquisition_date)->format('Ym')
                : now()->format('Ym');

            $candidate = null;
            if (is_string($acq->no_ref) && str_starts_with($acq->no_ref, 'ACQ-')) {
                $key = "{$tenantId}:{$acq->no_ref}";
                if (! isset($usedCodes[$key])) {
                    $candidate = $acq->no_ref;
                }
            }

            if ($candidate === null) {
                $prefixKey = "{$tenantId}:{$ym}";
                $seq = ($seqCounters[$prefixKey] ?? 0) + 1;
                do {
                    $tryCode = sprintf('ACQ-%s-%04d', $ym, $seq);
                    $key = "{$tenantId}:{$tryCode}";
                    $seq++;
                } while (isset($usedCodes[$key]));
                $seqCounters[$prefixKey] = $seq - 1;
                $candidate = $tryCode;
            }

            $usedCodes["{$tenantId}:{$candidate}"] = true;

            DB::table('acquisitions')
                ->where('acquisition_id', $acq->acquisition_id)
                ->update(['acquisition_code' => $candidate]);
        }

        Schema::table('acquisitions', function (Blueprint $table) {
            $table->string('acquisition_code', 40)->nullable(false)->change();
            $table->unique(['tenant_id', 'acquisition_code'], 'acquisitions_tenant_acq_code_unique');
        });

        // 2. Rename journal_details -> journal_entries
        if (Schema::hasTable('journal_details') && ! Schema::hasTable('journal_entries')) {
            Schema::rename('journal_details', 'journal_entries');
        }

        // 3. Tambah kolom referensi eksplisit pada journal_headers
        Schema::table('journal_headers', function (Blueprint $table) {
            $table->string('source_type', 40)->nullable()->after('description');
            $table->string('source_code', 60)->nullable()->after('source_type');
            $table->foreignId('acquisition_id')
                ->nullable()
                ->after('source_code')
                ->constrained('acquisitions', 'acquisition_id')
                ->nullOnDelete();
            $table->string('depreciation_period', 7)->nullable()->after('acquisition_id');
            $table->index(['tenant_id', 'source_type', 'source_code'], 'jh_tenant_src_type_code_idx');
        });

        // Backfill journal_headers dari acquisitions
        $acqLinks = DB::table('acquisitions')
            ->whereNotNull('journal_id')
            ->get(['acquisition_id', 'acquisition_code', 'journal_id']);

        foreach ($acqLinks as $link) {
            DB::table('journal_headers')
                ->where('journal_id', $link->journal_id)
                ->update([
                    'source_type'    => 'acquisition',
                    'source_code'    => $link->acquisition_code,
                    'acquisition_id' => $link->acquisition_id,
                ]);
        }

        // Backfill journal_headers dari depreciations
        $depLinks = DB::table('depreciations')
            ->select('journal_id', DB::raw('MAX(period) as period'))
            ->groupBy('journal_id')
            ->get();

        foreach ($depLinks as $dep) {
            DB::table('journal_headers')
                ->where('journal_id', $dep->journal_id)
                ->update([
                    'source_type'         => 'depreciation',
                    'source_code'         => $dep->period,
                    'depreciation_period' => $dep->period,
                ]);
        }

        // Backfill sisa journal_headers berdasarkan prefix no_ref
        $remainingJournals = DB::table('journal_headers')
            ->whereNull('source_type')
            ->get(['journal_id', 'no_ref']);

        foreach ($remainingJournals as $j) {
            $ref = (string) $j->no_ref;
            $srcType = match (true) {
                str_starts_with($ref, 'CNV-')     => 'conversion',
                str_starts_with($ref, 'PAY-')     => 'vendor_payment',
                str_starts_with($ref, 'REV-IMP-') => 'impairment_reversal',
                str_starts_with($ref, 'IMP-')     => 'impairment',
                str_starts_with($ref, 'DISP-')    => 'disposal',
                str_starts_with($ref, 'MNT-'),
                str_starts_with($ref, 'CAP-'),
                str_starts_with($ref, 'OPEX-'),
                str_starts_with($ref, 'CAPEX-')   => 'post_acquisition',
                str_starts_with($ref, 'ACQ-'),
                str_starts_with($ref, 'JRN-ACQ-') => 'acquisition',
                str_starts_with($ref, 'JRN-DEP-'),
                str_starts_with($ref, 'DEP-')     => 'depreciation',
                default                           => null,
            };

            if ($srcType !== null) {
                DB::table('journal_headers')
                    ->where('journal_id', $j->journal_id)
                    ->update([
                        'source_type' => $srcType,
                        'source_code' => $ref,
                    ]);
            }
        }

        // 4. Tambah conversion_date pada assets (backfill dari acquisition_date lalu NOT NULL)
        Schema::table('assets', function (Blueprint $table) {
            $table->date('conversion_date')->nullable()->after('acquisition_date');
        });

        DB::table('assets')
            ->whereNull('conversion_date')
            ->update(['conversion_date' => DB::raw('acquisition_date')]);

        Schema::table('assets', function (Blueprint $table) {
            $table->date('conversion_date')->nullable(false)->change();
        });

        // 5. Tambah parameter tanggal penyusutan pada tenants
        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedTinyInteger('depreciation_run_day')->default(28)->after('status');
            $table->unsignedTinyInteger('depreciation_cutoff_day')->default(15)->after('depreciation_run_day');
        });

        // 6. Backfill akun COA perantara 1-2105 untuk seluruh tenant yang sudah ada
        $tenantIds = DB::table('tenants')->pluck('tenant_id');
        $now = now();

        foreach ($tenantIds as $tenantId) {
            $exists = DB::table('chart_of_accounts')
                ->where('tenant_id', $tenantId)
                ->where('account_code', '1-2105')
                ->exists();

            if (! $exists) {
                DB::table('chart_of_accounts')->insert([
                    'tenant_id'      => $tenantId,
                    'account_code'   => '1-2105',
                    'account_name'   => 'Aset Tetap Belum Dikonversi',
                    'account_type'   => 'Aset Tidak Lancar',
                    'normal_balance' => 'debit',
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['depreciation_run_day', 'depreciation_cutoff_day']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('conversion_date');
        });

        Schema::table('journal_headers', function (Blueprint $table) {
            $table->dropIndex('jh_tenant_src_type_code_idx');
            $table->dropForeign(['acquisition_id']);
            $table->dropColumn(['source_type', 'source_code', 'acquisition_id', 'depreciation_period']);
        });

        if (Schema::hasTable('journal_entries') && ! Schema::hasTable('journal_details')) {
            Schema::rename('journal_entries', 'journal_details');
        }

        Schema::table('acquisitions', function (Blueprint $table) {
            $table->dropUnique('acquisitions_tenant_acq_code_unique');
            $table->dropColumn('acquisition_code');
        });
    }
};
