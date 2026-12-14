<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_statuses', function (Blueprint $table) {
            // Drop foreign keys first
            $table->dropForeign(['registered_by']);
            $table->dropForeign(['deputed_by']);
            $table->dropForeign(['report_submitted_by']);
            $table->dropForeign(['report_checked_by']);
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['dv_sent_by']);
            $table->dropForeign(['signed_dv_uploaded_by']);
            $table->dropForeign(['forwarded_to_account_by']);

            // Drop columns
            $table->dropColumn([
                'registered_by',
                'deputed_by',
                'report_submitted_by',
                'report_checked_by',
                'approved_by',
                'dv_sent_by',
                'signed_dv_uploaded_by',
                'forwarded_to_account_by',
            ]);
        });

        Schema::table('claim_statuses', function (Blueprint $table) {
            // Re-add in correct positions
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete()->after('claim_registration_at');
            $table->foreignId('deputed_by')->nullable()->constrained('users')->nullOnDelete()->after('survey_deputation_at');
            $table->foreignId('report_submitted_by')->nullable()->constrained('users')->nullOnDelete()->after('report_submitted_at');
            $table->foreignId('report_checked_by')->nullable()->constrained('users')->nullOnDelete()->after('report_checked_at');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()->after('claim_approved_at');
            $table->foreignId('dv_sent_by')->nullable()->constrained('users')->nullOnDelete()->after('dv_sent_to_client_at');
            $table->foreignId('signed_dv_uploaded_by')->nullable()->constrained('users')->nullOnDelete()->after('dv_signed_from_client_at');
            $table->foreignId('forwarded_to_account_by')->nullable()->constrained('users')->nullOnDelete()->after('forward_to_account_at');
        });
    }

    public function down(): void
    {
        // Not reversible meaningfully
    }
};