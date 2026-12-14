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
        Schema::create('loss_assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->string('type')->default('OD'); // OD or TP
            $table->string('bill_no')->nullable();
            $table->string('item_name')->nullable();
            $table->string('item_type')->nullable(); // Metal, Rubber, Glass, Service, Others
            $table->decimal('quantity', 10, 2)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->decimal('claimed_amount', 15, 2)->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loss_assessment_items');
    }
};
