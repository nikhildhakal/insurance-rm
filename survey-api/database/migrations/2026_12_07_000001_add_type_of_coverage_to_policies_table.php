<?php

use App\Models\Policy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->string('type_of_coverage')->nullable()->after('type_of_insurance');
        });

        // Backfill Motor department policies; the JSON value stays in place.
        $motorIds = DB::table('departments')->where('code', Policy::MOTOR_DEPARTMENT_CODE)->pluck('id');

        DB::table('policies')
            ->whereIn('department_id', $motorIds)
            ->select('id', 'policy_data')
            ->chunkById(500, function ($policies) {
                foreach ($policies as $policy) {
                    $coverage = Policy::typeOfCoverageFrom(json_decode($policy->policy_data ?? '', true) ?: []);

                    if ($coverage !== null) {
                        DB::table('policies')->where('id', $policy->id)->update(['type_of_coverage' => $coverage]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropColumn('type_of_coverage');
        });
    }
};
