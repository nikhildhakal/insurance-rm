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
        Schema::create('marine_rates', function (Blueprint $table) {
            $table->id();
            $table->string('item_name', 255)->unique();
            $table->decimal('all_risk', 8, 3);
            $table->decimal('all_risk_duplicate', 8, 3); // Second All Risk column
            $table->decimal('basic', 8, 3);
            $table->decimal('minimum', 8, 3);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marine_rates');
    }
};
