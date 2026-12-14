<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('branch_product_sum_insured_limits', 'fiscal_year_id')) {
            Schema::table('branch_product_sum_insured_limits', function (Blueprint $table) {
                $table->foreignId('fiscal_year_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('fiscal_years')
                    ->restrictOnDelete();
            });
        }

        $fiscalYearId = DB::table('fiscal_years')
            ->where('is_default', true)
            ->value('id')
            ?? DB::table('fiscal_years')->latest('id')->value('id');

        if ($fiscalYearId) {
            DB::table('branch_product_sum_insured_limits')
                ->whereNull('fiscal_year_id')
                ->update(['fiscal_year_id' => $fiscalYearId]);
        }

        if (! Schema::hasIndex('branch_product_sum_insured_limits', 'branch_product_fiscal_year_sum_insured_unique')) {
            Schema::table('branch_product_sum_insured_limits', function (Blueprint $table) {
                $table->unique(
                    ['branch_id', 'product_id', 'fiscal_year_id'],
                    'branch_product_fiscal_year_sum_insured_unique',
                );
            });
        }

        if (Schema::hasIndex('branch_product_sum_insured_limits', 'branch_product_sum_insured_unique', 'unique')) {
            Schema::table('branch_product_sum_insured_limits', function (Blueprint $table) {
                $table->dropUnique('branch_product_sum_insured_unique');
            });
        }
    }

    public function down(): void
    {
        DB::table('branch_product_sum_insured_limits')
            ->select('branch_id', 'product_id', DB::raw('MAX(id) as keep_id'))
            ->groupBy('branch_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->each(function ($duplicate) {
                DB::table('branch_product_sum_insured_limits')
                    ->where('branch_id', $duplicate->branch_id)
                    ->where('product_id', $duplicate->product_id)
                    ->where('id', '!=', $duplicate->keep_id)
                    ->delete();
            });

        if (! Schema::hasIndex('branch_product_sum_insured_limits', 'branch_product_sum_insured_unique')) {
            Schema::table('branch_product_sum_insured_limits', function (Blueprint $table) {
                $table->unique(['branch_id', 'product_id'], 'branch_product_sum_insured_unique');
            });
        }

        if (Schema::hasIndex('branch_product_sum_insured_limits', 'branch_product_fiscal_year_sum_insured_unique', 'unique')) {
            Schema::table('branch_product_sum_insured_limits', function (Blueprint $table) {
                $table->dropUnique('branch_product_fiscal_year_sum_insured_unique');
            });
        }

        if (Schema::hasColumn('branch_product_sum_insured_limits', 'fiscal_year_id')) {
            Schema::table('branch_product_sum_insured_limits', function (Blueprint $table) {
                $table->dropConstrainedForeignId('fiscal_year_id');
            });
        }
    }
};
