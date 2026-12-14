<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->foreignId('policy_id')->nullable()->after('product_id')->constrained('policies')->cascadeOnDelete();
            // Add the new unique first: MySQL refuses to drop the old one while a
            // foreign key (department_id) still relies on it as its backing index.
            $table->unique(
                ['department_id', 'product_id', 'year', 'policy_id', 'row_order'],
                'ri_calc_policy_scope_order_unique'
            );
        });

        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->dropUnique('ri_calc_scope_year_order_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->unique(
                ['department_id', 'product_id', 'year', 'row_order'],
                'ri_calc_scope_year_order_unique'
            );
        });

        Schema::table('reinsurance_calculations', function (Blueprint $table) {
            $table->dropUnique('ri_calc_policy_scope_order_unique');
            $table->dropConstrainedForeignId('policy_id');
        });
    }
};
