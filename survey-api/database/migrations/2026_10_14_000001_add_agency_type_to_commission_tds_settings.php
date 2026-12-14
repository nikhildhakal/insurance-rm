<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commission_tds_settings', function (Blueprint $table) {
            $table->string('agency_type', 30)->nullable()->after('department_id');
        });

        // Preserve existing settings under the first agency type.
        DB::table('commission_tds_settings')->whereNull('agency_type')->update([
            'agency_type' => 'institutional',
        ]);

        Schema::table('commission_tds_settings', function (Blueprint $table) {
            $table->dropUnique('commission_tds_scope_unique');
            $table->unique(['fiscal_year', 'department_id', 'agency_type'], 'commission_tds_scope_agency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('commission_tds_settings', function (Blueprint $table) {
            $table->dropUnique('commission_tds_scope_agency_unique');
            $table->unique(['fiscal_year', 'department_id'], 'commission_tds_scope_unique');
            $table->dropColumn('agency_type');
        });
    }
};
