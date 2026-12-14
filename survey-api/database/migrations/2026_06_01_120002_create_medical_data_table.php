<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('claims')->cascadeOnDelete();
            $table->foreignId('damage_id')->nullable()->constrained('damage_types')->nullOnDelete();
            $table->foreignId('sub_loss_type_id')->nullable()->constrained('medical_sub_loss_types')->nullOnDelete();
            $table->foreignId('main_loss_id')->nullable()->constrained('medical_main_losses')->nullOnDelete();
            $table->decimal('amount', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_data');
    }
};
