<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('chart_of_accounts', 'is_system_locked')) {
            Schema::table('chart_of_accounts', function (Blueprint $table) {
                $table->boolean('is_system_locked')
                    ->default(false)
                    ->after('normal_balance');
            });
        }

        $now = now();
        $tenantIds = DB::table('tenants')->pluck('tenant_id');

        // Pulihkan akun Tanah (1-2130), Ekuitas Migrasi (3-1100), dan Pendapatan Pembalikan Impairment (7-1150)
        // pada tenant eksisting yang sudah memiliki COA master (misal tenant demo nusantara).
        $requiredAccounts = [
            [
                'account_code'   => '1-2130',
                'account_name'   => 'Aset Tetap – Tanah',
                'account_type'   => 'Aset Tidak Lancar',
                'normal_balance' => 'debit',
            ],
            [
                'account_code'   => '3-1100',
                'account_name'   => 'Ekuitas / Saldo Awal Migrasi',
                'account_type'   => 'Ekuitas',
                'normal_balance' => 'kredit',
            ],
            [
                'account_code'   => '7-1150',
                'account_name'   => 'Pendapatan Pembalikan Rugi Penurunan Nilai',
                'account_type'   => 'Pendapatan Lain-Lain',
                'normal_balance' => 'kredit',
            ],
        ];

        foreach ($tenantIds as $tenantId) {
            $hasAnyCoa = DB::table('chart_of_accounts')
                ->where('tenant_id', $tenantId)
                ->exists();

            if (! $hasAnyCoa) {
                continue;
            }

            foreach ($requiredAccounts as $req) {
                $exists = DB::table('chart_of_accounts')
                    ->where('tenant_id', $tenantId)
                    ->where('account_code', $req['account_code'])
                    ->exists();

                if (! $exists) {
                    DB::table('chart_of_accounts')->insert([
                        'tenant_id'        => $tenantId,
                        'account_code'     => $req['account_code'],
                        'account_name'     => $req['account_name'],
                        'account_type'     => $req['account_type'],
                        'normal_balance'   => $req['normal_balance'],
                        'is_system_locked' => true,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
            }

            // Pastikan kategori TNH menunjuk ke 1-2130
            DB::table('asset_categories')
                ->where('tenant_id', $tenantId)
                ->where('category_code', 'TNH')
                ->update(['asset_account_code' => '1-2130', 'updated_at' => $now]);
        }

        // Hapus duplikat 7-1200 & 7-1300 yang belum direferensikan oleh journal_entries
        $entryTable = Schema::hasTable('journal_entries') ? 'journal_entries' : 'journal_details';
        $duplicates = DB::table('chart_of_accounts')
            ->whereIn('account_code', ['7-1200', '7-1300'])
            ->get(['account_id']);

        foreach ($duplicates as $dup) {
            $isReferenced = DB::table($entryTable)
                ->where('account_id', $dup->account_id)
                ->exists();

            if (! $isReferenced) {
                DB::table('chart_of_accounts')
                    ->where('account_id', $dup->account_id)
                    ->delete();
            }
        }

        // Backfill is_system_locked = true untuk seluruh akun inti sistem
        $lockedCodes = config('accounting.system_locked_codes', [
            '1-1100', '1-1200', '1-1400', '1-2100', '1-2105', '1-2110', '1-2120', '1-2130',
            '1-2190', '1-2195', '2-1100', '2-2100', '3-1100', '4-1100', '4-1200', '4-1300',
            '5-1100', '5-1200', '5-1300', '7-1100', '7-1150',
        ]);

        DB::table('chart_of_accounts')
            ->whereIn('account_code', $lockedCodes)
            ->update(['is_system_locked' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('chart_of_accounts', 'is_system_locked')) {
            Schema::table('chart_of_accounts', function (Blueprint $table) {
                $table->dropColumn('is_system_locked');
            });
        }
    }
};
