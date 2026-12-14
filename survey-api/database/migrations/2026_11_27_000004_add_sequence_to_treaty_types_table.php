<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\TreatyType;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treaty_types', function (Blueprint $table) {
            $table->unsignedInteger('sequence')->default(0)->after('id');
        });

        TreatyType::orderBy('name')->get()->each(function ($type, $index) {
            $type->update(['sequence' => $index + 1]);
        });
    }

    public function down(): void
    {
        Schema::table('treaty_types', fn (Blueprint $table) => $table->dropColumn('sequence'));
    }
};
