<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One voucher number series per type code and day: PR-20261129-0001, JV-20261129-0001, ... */
    public function up(): void
    {
        Schema::table('accounting_voucher_sequences', function (Blueprint $table) {
            $table->string('prefix', 10)->default('TX')->first(); // existing rows are the old TX- series
        });

        Schema::table('accounting_voucher_sequences', function (Blueprint $table) {
            $table->dropPrimary();
            $table->primary(['prefix', 'voucher_date']);
        });
    }

    public function down(): void
    {
        Schema::table('accounting_voucher_sequences', function (Blueprint $table) {
            $table->dropPrimary();
        });

        \Illuminate\Support\Facades\DB::table('accounting_voucher_sequences')->where('prefix', '!=', 'TX')->delete();

        Schema::table('accounting_voucher_sequences', function (Blueprint $table) {
            $table->dropColumn('prefix');
            $table->primary('voucher_date');
        });
    }
};
