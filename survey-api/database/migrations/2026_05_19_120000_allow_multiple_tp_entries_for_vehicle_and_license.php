<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicle_particulars', function (Blueprint $table) {
            if (! Schema::hasIndex('vehicle_particulars', 'vehicle_particulars_client_id_index')) {
                $table->index('client_id', 'vehicle_particulars_client_id_index');
            }
            if (Schema::hasIndex('vehicle_particulars', 'vehicle_particulars_client_id_type_unique', 'unique')) {
                $table->dropUnique('vehicle_particulars_client_id_type_unique');
            }
        });

        Schema::table('driver_licenses', function (Blueprint $table) {
            if (! Schema::hasIndex('driver_licenses', 'driver_licenses_client_id_index')) {
                $table->index('client_id', 'driver_licenses_client_id_index');
            }
            if (Schema::hasIndex('driver_licenses', 'driver_licenses_client_id_type_unique', 'unique')) {
                $table->dropUnique('driver_licenses_client_id_type_unique');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
