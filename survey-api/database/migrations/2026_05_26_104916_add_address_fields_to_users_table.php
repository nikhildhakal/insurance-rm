<?php

use App\Models\District;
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
            $table->foreignId('district_id')
                ->nullable()
                ->after('surveyor_station')
                ->constrained()
                ->nullOnDelete();
            $table->foreignId('municipality_id')
                ->nullable()
                ->after('district_id')
                ->constrained()
                ->nullOnDelete();
            $table->string('ward_no', 100)->nullable()->after('municipality_id');
            $table->string('street')->nullable()->after('ward_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['district_id', 'municipality_id', 'ward_no', 'street']);
        });
    }
};
