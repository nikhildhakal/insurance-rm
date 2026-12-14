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
        Schema::table('loss_assessment_items', function (Blueprint $table) {
            $table->foreignId('tp_vehicle_particular_id')
                ->nullable()
                ->after('type')
                ->constrained('vehicle_particulars')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loss_assessment_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tp_vehicle_particular_id');
        });
    }
};
