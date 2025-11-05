<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ Safely add columns if missing
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'code')) {
                $table->string('code')->nullable()->after('id');
            }

            if (!Schema::hasColumn('transactions', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('code')->constrained()->nullOnDelete();
            }
        });

        // ✅ Assign unique codes to existing transactions
        $transactions = DB::table('transactions')
            ->select('id', 'created_at', 'code')
            ->orderBy('id')
            ->get();

        $usedCodes = DB::table('transactions')
            ->whereNotNull('code')
            ->pluck('code')
            ->toArray();

        foreach ($transactions as $transaction) {
            if (!empty($transaction->code)) {
                continue;
            }

            $date = $transaction->created_at
                ? Carbon::parse($transaction->created_at)
                : Carbon::now();

            do {
                $code = 'TRX-' . $date->format('Ymd') . '-' . strtoupper(Str::random(4));
            } while (in_array($code, $usedCodes));

            DB::table('transactions')
                ->where('id', $transaction->id)
                ->update(['code' => $code]);

            $usedCodes[] = $code;
        }

        // ✅ Add unique index safely depending on database driver
        if (DB::getDriverName() === 'mysql') {
            // MySQL: use information_schema to check existing index
            $hasIndex = collect(DB::select("
                SELECT COUNT(1) AS count
                FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                AND table_name = 'transactions'
                AND index_name = 'transactions_code_unique'
            "))->first()->count ?? 0;

            if ($hasIndex == 0) {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->unique('code', 'transactions_code_unique');
                });
            }
        } else {
            // SQLite (and others): try/catch method since SHOW INDEX doesn’t exist
            try {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->unique('code', 'transactions_code_unique');
                });
            } catch (\Exception $e) {
                // Ignore if unique constraint already exists
            }
        }
    }

    public function down(): void
    {
        // ✅ Drop unique index only if it exists and DB supports it
        if (DB::getDriverName() === 'mysql') {
            $hasIndex = collect(DB::select("
                SELECT COUNT(1) AS count
                FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                AND table_name = 'transactions'
                AND index_name = 'transactions_code_unique'
            "))->first()->count ?? 0;

            if ($hasIndex > 0) {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->dropUnique('transactions_code_unique');
                });
            }
        } else {
            try {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->dropUnique('transactions_code_unique');
                });
            } catch (\Exception $e) {
                // Skip if index doesn’t exist
            }
        }

        // ✅ Drop foreign + columns safely
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }

            if (Schema::hasColumn('transactions', 'code')) {
                $table->dropColumn('code');
            }
        });
    }
};
