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
            if (!Schema::hasColumn('policy_rate_rules', 'field_id')) {
                $table->string('field_id')->nullable()->after('field_key');
            }
        });

        DB::table('policy_rate_rules')
            ->whereNull('field_id')
            ->orderBy('id')
            ->get()
            ->each(function ($row) {
                DB::table('policy_rate_rules')
                    ->where('id', $row->id)
                    ->update(['field_id' => $row->field_key]);
            });
    }

    public function down(): void
    {
        Schema::table('policy_rate_rules', function (Blueprint $table) {
            if (Schema::hasColumn('policy_rate_rules', 'field_id')) {
                $table->dropColumn('field_id');
            }
        });
    }
};
