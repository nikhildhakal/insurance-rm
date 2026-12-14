<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        DB::table('branch_types')->insert(array_map(fn ($name) => [
            'name' => $name, 'created_at' => now(), 'updated_at' => now(),
        ], ['Regional Office', 'Branch Office', 'Sub-Branch Office']));
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_types');
    }
};
