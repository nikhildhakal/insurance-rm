<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('policy_rate_rules', 'default_value')) {
                $table->decimal('default_value', 15, 4)->nullable()->after('custom_formula_expression');
            }
        });
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            if (Schema::hasColumn('policy_rate_rules', 'default_value')) {
                $table->dropColumn('default_value');
            }
        });
    }
};
