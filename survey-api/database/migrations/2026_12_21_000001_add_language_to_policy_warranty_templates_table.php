<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Warranty templates are kept per language ("en" / "ne"), so a policy can carry
     * English and Nepali warranty text for the matching schedule.
     */
    public function up(): void
    {
        Schema::table('policy_warranty_templates', function (Blueprint $table) {
            $table->string('language', 2)->default('ne')->after('field_key')->index();
        });

        // Marine and aviation schedules print in English, so their existing templates are English.
        $englishDepartmentIds = DB::table('departments')
            ->where(fn ($q) => $q->where('name', 'like', '%marine%')->orWhere('name', 'like', '%aviation%'))
            ->pluck('id');

        if ($englishDepartmentIds->isNotEmpty()) {
            DB::table('policy_warranty_templates')
                ->whereIn('department_id', $englishDepartmentIds)
                ->update(['language' => 'en']);
        }
    }

    public function down(): void
    {
        Schema::table('policy_warranty_templates', function (Blueprint $table) {
            $table->dropIndex(['language']);
            $table->dropColumn('language');
        });
    }
};
