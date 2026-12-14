<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_signatories', function (Blueprint $table) {
            $table->dropForeign(['citz_issue_district_id']);
            $table->dropColumn('citz_issue_district_id');
        });

        Schema::table('client_signatories', function (Blueprint $table) {
            $table->foreignId('citz_issue_district_id')->nullable()->after('citz_issue_date_ad')->constrained('districts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_signatories', function (Blueprint $table) {
            $table->dropForeign(['citz_issue_district_id']);
            $table->dropColumn('citz_issue_district_id');
        });
    }
};
