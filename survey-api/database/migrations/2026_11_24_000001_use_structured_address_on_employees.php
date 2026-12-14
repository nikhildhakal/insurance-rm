<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replace free-text employee address columns with the structured Nepal
 * address used by KYC (AddressFields): province, district, local level,
 * ward, tole, house no. and a map location.
 */
return new class extends Migration
{
    private const OLD_COLUMNS = ['address', 'city', 'state', 'country', 'zip_code'];

    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Province is 1-7, matching AddressFields' fixed province list.
            $table->unsignedTinyInteger('province_id')->nullable()->after('marital_status');
            $table->foreignId('district_id')->nullable()->after('province_id')->constrained('districts')->nullOnDelete();
            $table->foreignId('local_level_id')->nullable()->after('district_id')->constrained('municipalities')->nullOnDelete();
            $table->string('ward_no', 20)->nullable()->after('local_level_id');
            $table->string('tole')->nullable()->after('ward_no');
            $table->string('house_no', 50)->nullable()->after('tole');
            $table->decimal('latitude', 10, 7)->nullable()->after('house_no');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('location_name')->nullable()->after('longitude');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(self::OLD_COLUMNS);
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->text('address')->nullable();
            $table->string('city', 64)->nullable();
            $table->string('state', 64)->nullable();
            $table->string('country', 64)->nullable();
            $table->string('zip_code', 24)->nullable();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('local_level_id');
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn(['province_id', 'ward_no', 'tole', 'house_no', 'latitude', 'longitude', 'location_name']);
        });
    }
};
