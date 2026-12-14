<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('client_company_details', 'license_issued_by')) {
            Schema::table('client_company_details', function (Blueprint $table) {
                $table->string('license_issued_by')->nullable()->after('license_no');
            });
        }
    }

    public function down(): void
    {
        Schema::table('client_company_details', function (Blueprint $table) {
            $table->dropColumn('license_issued_by');
        });
    }
};
