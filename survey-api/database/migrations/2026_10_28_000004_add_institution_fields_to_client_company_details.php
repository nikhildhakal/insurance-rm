<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_company_details', function (Blueprint $table) {
            $table->string('license_no')->nullable()->after('registration_address');
            $table->string('license_issued_by')->nullable()->after('license_no');
            $table->string('license_issue_date_bs')->nullable()->after('license_issued_by');
            $table->string('website')->nullable()->after('license_issue_date_bs');
        });
    }

    public function down(): void
    {
        Schema::table('client_company_details', function (Blueprint $table) {
            $table->dropColumn(['license_no', 'license_issued_by', 'license_issue_date_bs', 'website']);
        });
    }
};
