<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_group')
                ->constrained('risk_natures')
                ->cascadeOnDelete();
            $table->unsignedInteger('risk_signal_number');
            $table->text('property_detail');
            $table->text('property_detail_nepali')->nullable();
            $table->decimal('premium_rate', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_rates');
    }
};
