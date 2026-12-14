<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_details', function (Blueprint $table) {
            $table->string('place_of_incident')->nullable()->after('date_of_incident');
        });
    }

    public function down(): void
    {
        Schema::table('incident_details', function (Blueprint $table) {
            $table->dropColumn('place_of_incident');
        });
    }
};
