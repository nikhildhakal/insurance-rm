<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->string('policy_number')->nullable()->after('id');
            $table->unique('policy_number', 'policies_policy_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropUnique('policies_policy_number_unique');
            $table->dropColumn('policy_number');
        });
    }
};
