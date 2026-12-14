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
        Schema::table('policy_details', function (Blueprint $table) {
            $table->foreignId('district_id')
                ->nullable()
                ->after('claim_id')
                ->constrained('districts')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('policy_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
        });
    }
};
