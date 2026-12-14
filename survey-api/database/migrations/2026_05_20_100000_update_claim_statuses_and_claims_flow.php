<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('claim_statuses')) {
            Schema::table('claim_statuses', function (Blueprint $table) {
                $table->boolean('report_submitted')->default(0)->after('survey_deputation_at');
                $table->dateTime('report_submitted_at')->nullable()->after('report_submitted');
                $table->boolean('report_checked')->default(0)->after('report_submitted_at');
                $table->dateTime('report_checked_at')->nullable()->after('report_checked');
                $table->boolean('claim_approved')->default(0)->after('report_checked_at');
                $table->dateTime('claim_approved_at')->nullable()->after('claim_approved');
            });

            DB::statement('UPDATE claim_statuses cs INNER JOIN claims c ON c.id = cs.claim_id SET cs.report_submitted = IFNULL(c.submitted, 0), cs.report_submitted_at = c.submitted_at WHERE c.submitted = 1 OR c.submitted = 2');
            DB::statement('UPDATE claim_statuses SET report_submitted = IFNULL(report_submitted, 0), report_checked = IFNULL(report_checked, 0), claim_approved = IFNULL(claim_approved, 0)');
            DB::statement('UPDATE claim_statuses SET claim_approved = claim_approval, claim_approved_at = claim_approval_at');
            DB::statement('UPDATE claim_statuses SET report_checked = claim_approval, report_checked_at = claim_approval_at');
            DB::statement('UPDATE claim_statuses SET report_submitted = claim_process, report_submitted_at = claim_process_at');

            Schema::table('claim_statuses', function (Blueprint $table) {
                $table->dropColumn(['claim_process', 'claim_process_at', 'claim_approval', 'claim_approval_at']);
            });
        }

        if (Schema::hasTable('claims')) {
            Schema::table('claims', function (Blueprint $table) {
                $table->dropColumn(['submitted', 'submitted_at']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('claim_statuses')) {
            Schema::table('claim_statuses', function (Blueprint $table) {
                $table->boolean('claim_process')->default(0)->after('survey_deputation_at');
                $table->dateTime('claim_process_at')->nullable()->after('claim_process');
                $table->boolean('claim_approval')->default(0)->after('claim_process_at');
                $table->dateTime('claim_approval_at')->nullable()->after('claim_approval');
            });

            DB::statement('UPDATE claim_statuses SET claim_process = report_submitted, claim_process_at = report_submitted_at, claim_approval = claim_approved, claim_approval_at = claim_approved_at');

            Schema::table('claim_statuses', function (Blueprint $table) {
                $table->dropColumn(['report_submitted', 'report_submitted_at', 'report_checked', 'report_checked_at', 'claim_approved', 'claim_approved_at']);
            });
        }

        if (Schema::hasTable('claims')) {
            Schema::table('claims', function (Blueprint $table) {
                $table->enum('submitted', ['no', 'pending', 'submitted', 'approved', 'rejected'])->default('no');
                $table->dateTime('submitted_at')->nullable();
            });
        }
    }
};
