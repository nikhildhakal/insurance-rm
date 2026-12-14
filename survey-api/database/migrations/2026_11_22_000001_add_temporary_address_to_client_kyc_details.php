<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->unsignedTinyInteger('temporary_province_id')->nullable();
            $table->foreignId('temporary_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('temporary_local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('temporary_ward_no')->nullable();
            $table->string('temporary_tole')->nullable();
            $table->string('temporary_tole_np')->nullable();
            $table->string('temporary_house_no')->nullable();
            $table->decimal('temporary_latitude', 10, 7)->nullable();
            $table->decimal('temporary_longitude', 10, 7)->nullable();
            $table->string('temporary_location_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->dropForeign(['temporary_district_id']);
            $table->dropForeign(['temporary_local_level_id']);
            $table->dropColumn([
                'temporary_province_id', 'temporary_district_id', 'temporary_local_level_id',
                'temporary_ward_no', 'temporary_tole', 'temporary_tole_np', 'temporary_house_no',
                'temporary_latitude', 'temporary_longitude', 'temporary_location_name',
            ]);
        });
    }
};
