<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reinsurance_companies', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('location_name')->nullable();
            $table->string('house_no')->nullable();
            $table->unsignedTinyInteger('temporary_province_id')->nullable();
            $table->foreignId('temporary_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('temporary_local_level_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->string('temporary_ward_no')->nullable();
            $table->string('temporary_tole')->nullable();
            $table->string('temporary_house_no')->nullable();
            $table->decimal('temporary_latitude', 10, 7)->nullable();
            $table->decimal('temporary_longitude', 10, 7)->nullable();
            $table->string('temporary_location_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reinsurance_companies', function (Blueprint $table) {
            $table->dropColumn([
                'latitude', 'longitude', 'location_name', 'house_no',
                'temporary_province_id', 'temporary_district_id', 'temporary_local_level_id',
                'temporary_ward_no', 'temporary_tole', 'temporary_house_no',
                'temporary_latitude', 'temporary_longitude', 'temporary_location_name',
            ]);
        });
    }
};
