<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('subtotal', 10, 2)->default(0)->after('id');
            $table->decimal('vat', 10, 2)->default(0)->after('subtotal');
            $table->decimal('discount', 10, 2)->default(0)->after('vat');
            $table->string('payment_type')->default('cash')->after('discount');
            $table->decimal('cash_tendered', 10, 2)->nullable()->after('payment_type');
            $table->decimal('change_due', 10, 2)->nullable()->after('cash_tendered');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'vat', 'discount', 'payment_type', 'cash_tendered', 'change_due']);
        });
    }
};
