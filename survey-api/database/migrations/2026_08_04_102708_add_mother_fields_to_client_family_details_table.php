<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('client_family_details', function (Blueprint $table) {
            $table->string('mother_citizen_no')->nullable()->after('mothers_name');
            $table->unsignedBigInteger('mother_citz_district_id')->nullable()->after('mother_citizen_no');
        });
    }

    public function down()
    {
        Schema::table('client_family_details', function (Blueprint $table) {
            $table->dropColumn(['mother_citizen_no', 'mother_citz_district_id']);
        });
    }
};
