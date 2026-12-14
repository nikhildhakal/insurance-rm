<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_surveyors', function (Blueprint $table) {
            $table->date('deputation_date')->nullable()->after('role');
            $table->string('deputation_time', 20)->nullable()->after('deputation_date');
        });

        DB::table('claim_surveyors')
            ->join('claims', 'claims.id', '=', 'claim_surveyors.claim_id')
            ->whereNull('claim_surveyors.deputation_date')
            ->update([
                'claim_surveyors.deputation_date' => DB::raw('claims.deputation_date'),
                'claim_surveyors.deputation_time' => DB::raw('claims.deputation_time'),
            ]);
    }

    public function down(): void
    {
        Schema::table('claim_surveyors', function (Blueprint $table) {
            $table->dropColumn(['deputation_date', 'deputation_time']);
        });
    }
};
