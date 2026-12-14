<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->string('passport_issue_date_bs')->nullable();
            $table->foreignId('passport_issue_district_id')->nullable()->constrained('districts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('passport_issue_district_id');
            $table->dropColumn('passport_issue_date_bs');
        });
    }
};
