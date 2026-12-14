<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->string('suffix', 1)->nullable()->after('rate');
        });
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->dropColumn('suffix');
        });
    }
};
