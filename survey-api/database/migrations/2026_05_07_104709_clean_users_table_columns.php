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
        Schema::table('users', function (Blueprint $table) {
            // Remove duplicates
            $table->dropColumn(['phone_number', 'surveyor_class']);

            // Rename for clarity if they exist
            $table->renameColumn('license', 'license_no');
            $table->renameColumn('vat', 'vat_pan_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number')->nullable();
            $table->string('surveyor_class')->nullable();
            $table->renameColumn('license_no', 'license');
            $table->renameColumn('vat_pan_no', 'vat');
        });
    }
};
