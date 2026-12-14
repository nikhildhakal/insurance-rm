<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_main_losses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->foreignId('damage_id')->nullable()->constrained('damage_types')->nullOnDelete();
            $table->timestamps();
        });

        $odId = DB::table('damage_types')->where('name', 'od')->value('id');
        $tpId = DB::table('damage_types')->where('name', 'tp')->value('id');

        $mainEntries = [];
        $drivers = ['Driver Death', 'Driver Medical Expenses', 'Driver Permanent Disablement', 'Driver Temporary Disablement'];
        foreach ($drivers as $d) $mainEntries[] = ['name' => strtolower(str_replace(' ', '_', $d)), 'display_name' => $d, 'damage_id' => $odId, 'created_at' => now(), 'updated_at' => now()];

        $helpers = ['Helper Death', 'Helper Medical Expenses', 'Helper Permanent Disablement', 'Helper Temporary Disablement'];
        foreach ($helpers as $d) $mainEntries[] = ['name' => strtolower(str_replace(' ', '_', $d)), 'display_name' => $d, 'damage_id' => $odId, 'created_at' => now(), 'updated_at' => now()];

        $passengers = ['Passenger Death', 'Passenger Medical Expenses', 'Passenger Permanent Disablement', 'Passenger Temporary Disablement'];
        foreach ($passengers as $d) $mainEntries[] = ['name' => strtolower(str_replace(' ', '_', $d)), 'display_name' => $d, 'damage_id' => $odId, 'created_at' => now(), 'updated_at' => now()];

        $tpLists = [
            ['Pedestrain Death','Pedestrain Medical Expenses','Pedestrain Permanent Disablement','Pedestrain Temporary Disablement'],
            ['Rider Death','Rider Medical Expenses','Rider Permanent Disablement','Rider Temporary Disablement'],
            ['Pillion Rider Death','Pillion Rider Medical Expenses','Pillion Rider Permanent Disablement','Pillion Rider Temporary Disablement'],
            ['Cyclist Death','Cyclist Medical Expenses','Cyclist Permanent Disablement','Cyclist Temporary Disablement'],
        ];
        foreach ($tpLists as $list) {
            foreach ($list as $d) {
                $mainEntries[] = ['name' => strtolower(str_replace(' ', '_', $d)), 'display_name' => $d, 'damage_id' => $tpId, 'created_at' => now(), 'updated_at' => now()];
            }
        }

        DB::table('medical_main_losses')->insertOrIgnore($mainEntries);
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_main_losses');
    }
};