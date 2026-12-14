<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Voucher lines get their own description; payment and bank receipt lines also carry a cheque number. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('description', 255)->nullable()->after('general_ledger');
            $table->string('cheque_number', 50)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['description', 'cheque_number']);
        });
    }
};
