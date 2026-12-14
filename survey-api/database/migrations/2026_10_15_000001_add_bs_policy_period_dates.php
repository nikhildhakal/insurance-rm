<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->string('policy_period_from_bs', 10)->nullable()->after('policy_period_from');
            $table->string('policy_period_to_bs', 10)->nullable()->after('policy_period_to');
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropColumn(['policy_period_from_bs', 'policy_period_to_bs']);
        });
    }
};
