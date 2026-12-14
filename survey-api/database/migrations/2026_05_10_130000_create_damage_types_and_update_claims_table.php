<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->timestamps();
        });

        DB::table('damage_types')->insert([
            ['name' => 'od', 'display_name' => 'OD', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'tp', 'display_name' => 'TP', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'od_tp', 'display_name' => 'OD & TP', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::table('claims', function (Blueprint $table) {
            $table->foreignId('damage_id')->nullable()->after('sub_type')->constrained('damage_types')->nullOnDelete();
        });

        $od = DB::table('damage_types')->where('name', 'od')->value('id');
        $tp = DB::table('damage_types')->where('name', 'tp')->value('id');
        $odtp = DB::table('damage_types')->where('name', 'od_tp')->value('id');

        DB::statement("UPDATE claims SET damage_id = CASE damage
            WHEN 'od' THEN {$od}
            WHEN 'tp' THEN {$tp}
            WHEN 'od_tp' THEN {$odtp}
            ELSE NULL
        END");

        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn('damage');
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('damage')->nullable()->after('sub_type');
        });

        DB::statement("UPDATE claims SET damage = CASE damage_id
            WHEN 1 THEN 'od'
            WHEN 2 THEN 'tp'
            WHEN 3 THEN 'od_tp'
            ELSE NULL
        END");

        Schema::table('claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('damage_id');
        });

        Schema::dropIfExists('damage_types');
    }
};
