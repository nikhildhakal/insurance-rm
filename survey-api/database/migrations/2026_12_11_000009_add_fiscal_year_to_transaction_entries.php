<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each voucher belongs to the fiscal year its date falls in. Existing vouchers are
 * filled from their date; policy vouchers whose date is outside every fiscal year
 * fall back to their tax invoice's fiscal year.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->foreignId('fiscal_year_id')->nullable()->after('transaction_type_id')
                ->constrained('fiscal_years')->restrictOnDelete();
        });

        DB::table('transaction_entries as te')
            ->join('fiscal_years as fy', fn ($join) => $join
                ->whereColumn('te.transaction_date', '>=', 'fy.start_date')
                ->whereColumn('te.transaction_date', '<=', 'fy.end_date'))
            ->whereNull('te.fiscal_year_id')
            ->update(['te.fiscal_year_id' => DB::raw('fy.id')]);

        DB::table('transaction_entries as te')
            ->join('tax_invoices as ti', 'ti.policy_id', '=', 'te.policy_id')
            ->whereNull('te.fiscal_year_id')
            ->whereNotNull('ti.fiscal_year_id')
            ->update(['te.fiscal_year_id' => DB::raw('ti.fiscal_year_id')]);
    }

    public function down(): void
    {
        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fiscal_year_id');
        });
    }
};
