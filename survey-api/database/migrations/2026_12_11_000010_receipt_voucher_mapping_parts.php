<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Receipt vouchers debit the collection's deposit bank ledger, so the per-method
 * revenue parts are no longer mapped; applying a client deposit is a debit.
 * The Revenue Cash / Cheque / Bank Advice ledger heads themselves are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('account_head_mappings')
            ->where('voucher_type', 'collection')
            ->whereIn('component', ['cash', 'cheque', 'bank_advice'])
            ->delete();

        DB::table('account_head_mappings')
            ->where('voucher_type', 'collection')
            ->where('component', 'client_deposit')
            ->update(['side' => 'debit', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('account_head_mappings')
            ->where('voucher_type', 'collection')
            ->where('component', 'client_deposit')
            ->update(['side' => 'credit', 'updated_at' => now()]);
    }
};
