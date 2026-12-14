<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_family_details', function (Blueprint $table) {
            $table->dropForeign(['father_citz_district_id']);
            $table->dropForeign(['grandfather_citz_district_id']);
            $table->dropForeign(['spouse_citz_district_id']);
            $table->dropColumn(['father_citz_district_id', 'grandfather_citz_district_id', 'spouse_citz_district_id']);
        });

        Schema::table('client_family_details', function (Blueprint $table) {
            $table->foreignId('father_citz_district_id')->nullable()->after('fathers_citizenship_no')->constrained('districts')->nullOnDelete();
            $table->foreignId('grandfather_citz_district_id')->nullable()->after('grandfathers_citizenship_no')->constrained('districts')->nullOnDelete();
            $table->foreignId('spouse_citz_district_id')->nullable()->after('spouse_citizen_no')->constrained('districts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_family_details', function (Blueprint $table) {
            $table->dropForeign(['father_citz_district_id']);
            $table->dropForeign(['grandfather_citz_district_id']);
            $table->dropForeign(['spouse_citz_district_id']);
            $table->dropColumn(['father_citz_district_id', 'grandfather_citz_district_id', 'spouse_citz_district_id']);
        });
    }
};
