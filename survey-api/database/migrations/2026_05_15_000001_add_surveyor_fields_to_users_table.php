<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('surveyor_type')->default('individual')->after('class');
            $table->string('registration_type')->nullable()->after('surveyor_type');
            $table->string('surveyor_station')->nullable()->after('registration_type');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['surveyor_type', 'registration_type', 'surveyor_station']);
        });
    }
};
