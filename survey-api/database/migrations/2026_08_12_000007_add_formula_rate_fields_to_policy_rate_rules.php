<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('policy_rate_rules', 'rate_formula_type')) {
                $table->string('rate_formula_type')->default('manual')->after('rate_type');
            }
            if (!Schema::hasColumn('policy_rate_rules', 'selected_formula_key')) {
                $table->string('selected_formula_key')->nullable()->after('rate_formula_type');
            }
            if (!Schema::hasColumn('policy_rate_rules', 'custom_formula_expression')) {
                $table->text('custom_formula_expression')->nullable()->after('selected_formula_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            foreach (['custom_formula_expression', 'selected_formula_key', 'rate_formula_type'] as $column) {
                if (Schema::hasColumn('policy_rate_rules', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
