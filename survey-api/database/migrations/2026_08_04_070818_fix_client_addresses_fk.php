<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_addresses', function (Blueprint $table) {
            $table->dropForeign(['district_id']);
            $table->dropForeign(['local_level_id']);
        });

        Schema::table('client_addresses', function (Blueprint $table) {
            $table->foreign('district_id')->references('id')->on('districts')->nullOnDelete();
            $table->foreign('local_level_id')->references('id')->on('municipalities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_addresses', function (Blueprint $table) {
            $table->dropForeign(['district_id']);
            $table->dropForeign(['local_level_id']);
        });

        Schema::table('client_addresses', function (Blueprint $table) {
            $table->foreign('district_id')->references('id')->on('lookup_values')->nullOnDelete();
            $table->foreign('local_level_id')->references('id')->on('lookup_values')->nullOnDelete();
        });
    }
};
