<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_main_losses', function (Blueprint $table) {
            $table->foreignId('sub_loss_type_id')
                  ->nullable()
                  ->after('damage_id')
                  ->constrained('medical_sub_loss_types')
                  ->nullOnDelete();
        });

        // Backfill relationship for standard categories (Driver, Helper, etc.)
        // This aligns existing records with the front-end grouping logic.
        $mapping = [
            'driver'        => ['driver_death', 'driver_medical_expenses', 'driver_permanent_disablement', 'driver_temporary_disablement'],
            'helper'        => ['helper_death', 'helper_medical_expenses', 'helper_permanent_disablement', 'helper_temporary_disablement'],
            'passenger'     => ['passenger_death', 'passenger_medical_expenses', 'passenger_permanent_disablement', 'passenger_temporary_disablement'],
            'pedestrian'    => ['pedestrain_death', 'pedestrain_medical_expenses', 'pedestrain_permanent_disablement', 'pedestrain_temporary_disablement'],
            'rider'         => ['rider_death', 'rider_medical_expenses', 'rider_permanent_disablement', 'rider_temporary_disablement'],
            'pillion_rider' => ['pillion_rider_death', 'pillion_rider_medical_expenses', 'pillion_rider_permanent_disablement', 'pillion_rider_temporary_disablement'],
            'cyclist'       => ['cyclist_death', 'cyclist_medical_expenses', 'cyclist_permanent_disablement', 'cyclist_temporary_disablement'],
        ];

        foreach ($mapping as $subName => $mainNames) {
            $subId = DB::table('medical_sub_loss_types')->where('name', $subName)->value('id');
            if ($subId) {
                DB::table('medical_main_losses')
                    ->whereIn('name', $mainNames)
                    ->update(['sub_loss_type_id' => $subId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('medical_main_losses', function (Blueprint $table) {
            $table->dropForeign(['sub_loss_type_id']);
            $table->dropColumn('sub_loss_type_id');
        });
    }
};