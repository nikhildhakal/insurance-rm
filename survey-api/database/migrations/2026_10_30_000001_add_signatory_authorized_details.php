<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_signatories', function (Blueprint $table) {
            $table->string('pan_no')->nullable()->after('email');
            $table->string('passport_no')->nullable()->after('pan_no');
            $table->string('passport_issue_country')->nullable()->after('passport_no');
            $table->string('passport_issue_date_bs')->nullable()->after('passport_issue_country');
        });
    }

    public function down(): void
    {
        Schema::table('client_signatories', function (Blueprint $table) {
            $table->dropColumn(['pan_no', 'passport_no', 'passport_issue_country', 'passport_issue_date_bs']);
        });
    }
};
