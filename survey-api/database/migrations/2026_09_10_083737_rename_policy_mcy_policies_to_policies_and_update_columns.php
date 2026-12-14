<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('policy_mcy_policies') && !Schema::hasTable('policies')) {
            Schema::rename('policy_mcy_policies', 'policies');
        }

        if (Schema::hasTable('policies') && !Schema::hasColumn('policies', 'branch_id')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->foreignId('branch_id')->nullable()->after('product_id');
            });
        }

        if (Schema::hasTable('policies') && Schema::hasColumn('policies', 'warranties')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropColumn('warranties');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('policies') && Schema::hasColumn('policies', 'branch_id')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropColumn('branch_id');
                $table->text('warranties')->nullable();
            });
        }

        if (Schema::hasTable('policies') && !Schema::hasTable('policy_mcy_policies')) {
            Schema::rename('policies', 'policy_mcy_policies');
        }
    }
};
