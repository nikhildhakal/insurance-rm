<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_company_details', function (Blueprint $table) {
            $table->string('pan_vat_no')->nullable()->after('website');
            $table->string('pan_vat_registration_date_bs')->nullable()->after('pan_vat_no');
        });
    }

    public function down(): void
    {
        Schema::table('client_company_details', function (Blueprint $table) {
            $table->dropColumn(['pan_vat_no', 'pan_vat_registration_date_bs']);
        });
    }
};
