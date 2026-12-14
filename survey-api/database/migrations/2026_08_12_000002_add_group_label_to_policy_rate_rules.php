<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->string('group_label')->nullable()->after('group_key');
        });

        DB::table('policy_rate_rules')
            ->where('row_type', 'group')
            ->update(['group_label' => DB::raw('risk_description')]);
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            $table->dropColumn('group_label');
        });
    }
};
