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
        if (!Schema::hasColumn('transactions', 'code')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('code')->nullable()->after('id');
            });
        }

        if (!Schema::hasColumn('transactions', 'user_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('code')->constrained()->nullOnDelete();
            });
        }

        $transactions = DB::table('transactions')
            ->select('id', 'created_at')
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

        $hasIndex = collect(DB::select("SHOW INDEX FROM transactions WHERE Key_name = 'transactions_code_unique'"))->isNotEmpty();
        if (!$hasIndex) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unique('code');
            });
        }
    }

    public function down(): void
    {
        $hasIndex = collect(DB::select("SHOW INDEX FROM transactions WHERE Key_name = 'transactions_code_unique'"))->isNotEmpty();
        if ($hasIndex) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropUnique('transactions_code_unique');
            });
        }

        if (Schema::hasColumn('transactions', 'user_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        }

        if (Schema::hasColumn('transactions', 'code')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }

        if (Schema::hasColumn('transactions', 'user_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('user_id');
            });
        }
    }
};
