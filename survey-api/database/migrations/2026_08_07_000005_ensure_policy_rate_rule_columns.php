<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('policy_rate_rules', 'risk_description')) {
                $table->string('risk_description')->after('field_key');
            }
            if (!Schema::hasColumn('policy_rate_rules', 'rate')) {
                $table->decimal('rate', 12, 4)->nullable()->after('risk_description');
            }
            if (!Schema::hasColumn('policy_rate_rules', 'rate_type')) {
                $table->string('rate_type')->default('percent')->after('rate');
            }
            if (!Schema::hasColumn('policy_rate_rules', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('rate_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            foreach (['sort_order', 'rate_type', 'rate', 'risk_description'] as $column) {
                if (Schema::hasColumn('policy_rate_rules', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
