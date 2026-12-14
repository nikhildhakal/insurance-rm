<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('policies', 'policy_summary')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->json('policy_summary')->nullable()->after('calculation_result');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('policies', 'policy_summary')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropColumn('policy_summary');
            });
        }
    }
};
