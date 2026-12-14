<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regional_offices', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        DB::table('regional_offices')->insert(array_map(fn ($name) => [
            'name' => $name, 'created_at' => now(), 'updated_at' => now(),
        ], ['Koshi Regional Office', 'Madhesh Regional Office', 'Bagmati Regional Office',
            'Gandaki Regional Office', 'Lumbini Regional Office', 'Karnali Regional Office',
            'Sudur Paschim Regional Office']));
    }

    public function down(): void
    {
        Schema::dropIfExists('regional_offices');
    }
};
