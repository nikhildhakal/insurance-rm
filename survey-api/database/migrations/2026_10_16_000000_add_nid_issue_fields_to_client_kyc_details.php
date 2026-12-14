<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->string('nid_issue_date_bs')->nullable()->after('national_id_no');
            $table->date('nid_issue_date_ad')->nullable()->after('nid_issue_date_bs');
            $table->foreignId('nid_issue_district_id')
                ->nullable()
                ->after('nid_issue_date_ad')
                ->constrained('lookup_values')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->dropForeign(['nid_issue_district_id']);
            $table->dropColumn(['nid_issue_date_bs', 'nid_issue_date_ad', 'nid_issue_district_id']);
        });
    }
};
