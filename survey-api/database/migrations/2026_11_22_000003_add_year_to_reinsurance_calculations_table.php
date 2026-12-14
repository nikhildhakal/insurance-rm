<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->string('year', 20)->nullable()->after('product_id');
            // New unique (leading with department_id) must exist first so the foreign keys keep a backing index.
            $table->unique(['department_id', 'product_id', 'year', 'row_order'], 'ri_calc_scope_year_order_unique');
        });
        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->dropUnique('ri_calc_scope_order_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->unique(['department_id', 'product_id', 'row_order'], 'ri_calc_scope_order_unique');
        });
        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->dropUnique('ri_calc_scope_year_order_unique');
            $table->dropColumn('year');
        });
    }
};
