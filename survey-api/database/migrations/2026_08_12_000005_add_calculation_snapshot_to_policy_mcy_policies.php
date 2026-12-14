<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            if (!Schema::hasColumn('policies', 'calculation_result')) {
                $table->json('calculation_result')->nullable()->after('risk_premium');
            }
            if (!Schema::hasColumn('policies', 'formula_setting_id')) {
                $table->foreignId('formula_setting_id')->nullable()->after('calculation_result')->constrained('policy_product_formula_settings')->nullOnDelete();
            }
            if (!Schema::hasColumn('policies', 'formula_settings_version')) {
                $table->unsignedInteger('formula_settings_version')->nullable()->after('formula_setting_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            if (Schema::hasColumn('policies', 'formula_setting_id')) {
                $table->dropConstrainedForeignId('formula_setting_id');
            }
            if (Schema::hasColumn('policies', 'formula_settings_version')) {
                $table->dropColumn('formula_settings_version');
            }
            if (Schema::hasColumn('policies', 'calculation_result')) {
                $table->dropColumn('calculation_result');
            }
        });
    }
};
