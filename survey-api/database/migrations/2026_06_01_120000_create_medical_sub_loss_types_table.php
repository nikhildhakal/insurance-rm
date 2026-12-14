<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_sub_loss_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->foreignId('damage_id')->nullable()->constrained('damage_types')->nullOnDelete();
            $table->timestamps();
        });

        $odId = DB::table('damage_types')->where('name', 'od')->value('id');
        $tpId = DB::table('damage_types')->where('name', 'tp')->value('id');

        DB::table('medical_sub_loss_types')->insertOrIgnore([
            ['name' => 'driver', 'display_name' => 'DRIVER', 'damage_id' => $odId, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'helper', 'display_name' => 'Helper', 'damage_id' => $odId, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'passenger', 'display_name' => 'Passenger', 'damage_id' => $odId, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'pedestrian', 'display_name' => 'Pedestrain', 'damage_id' => $tpId, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'rider', 'display_name' => 'Rider', 'damage_id' => $tpId, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'pillion_rider', 'display_name' => 'Pillion Rider', 'damage_id' => $tpId, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'cyclist', 'display_name' => 'Cyclist', 'damage_id' => $tpId, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_sub_loss_types');
    }
};