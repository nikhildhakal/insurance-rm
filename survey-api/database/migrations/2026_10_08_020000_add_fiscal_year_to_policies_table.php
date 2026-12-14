<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('policies', 'fiscal_year_id')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->foreignId('fiscal_year_id')
                    ->nullable()
                    ->after('branch_id')
                    ->constrained('fiscal_years')
                    ->nullOnDelete();
            });
        }

        DB::table('fiscal_years')
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->orderBy('start_date')
            ->get(['id', 'start_date', 'end_date'])
            ->each(function ($fiscalYear) {
                DB::table('policies')
                    ->whereNull('fiscal_year_id')
                    ->whereDate('created_at', '>=', $fiscalYear->start_date)
                    ->whereDate('created_at', '<=', $fiscalYear->end_date)
                    ->update(['fiscal_year_id' => $fiscalYear->id]);
            });

        $fallbackFiscalYearId = DB::table('fiscal_years')
            ->where('is_default', true)
            ->value('id')
            ?? DB::table('fiscal_years')->latest('id')->value('id');

        if ($fallbackFiscalYearId) {
            DB::table('policies')
                ->whereNull('fiscal_year_id')
                ->update(['fiscal_year_id' => $fallbackFiscalYearId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('policies', 'fiscal_year_id')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropConstrainedForeignId('fiscal_year_id');
            });
        }
    }
};
