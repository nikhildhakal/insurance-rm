<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Copy any gps_* data into latitude/longitude if not already set
        DB::statement('
        UPDATE photo_metadata
        SET
            latitude = COALESCE(latitude, gps_latitude),
            longitude = COALESCE(longitude, gps_longitude)
        WHERE gps_latitude IS NOT NULL OR gps_longitude IS NOT NULL
    ');

        Schema::table('photo_metadata', function (Blueprint $table) {
            $table->dropColumn(['gps_latitude', 'gps_longitude']);
        });
    }

    public function down(): void
    {
        Schema::table('photo_metadata', function (Blueprint $table) {
            $table->decimal('gps_latitude', 10, 7)->nullable()->after('longitude');
            $table->decimal('gps_longitude', 10, 7)->nullable()->after('gps_latitude');
        });
    }
};
