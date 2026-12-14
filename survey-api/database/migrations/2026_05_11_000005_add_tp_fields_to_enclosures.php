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
        Schema::table('enclosures', function (Blueprint $table) {
            // Add TP versions of OD fields
            $table->string('estimates_of_repair_tp', 255)->nullable()->after('estimates_of_repair_od');
            $table->string('final_bill_of_repair_tp', 255)->nullable()->after('final_bill_of_repair_od');
            $table->string('copy_of_bill_book_tp', 255)->nullable()->after('copy_of_bill_book_od');
            $table->string('copy_of_license_tp', 255)->nullable()->after('copy_of_license_od');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('enclosures', function (Blueprint $table) {
            $table->dropColumn([
                'estimates_of_repair_tp',
                'final_bill_of_repair_tp',
                'copy_of_bill_book_tp',
                'copy_of_license_tp',
            ]);
        });
    }
};
