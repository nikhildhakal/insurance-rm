<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workshop_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained('workshops')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies');
            $table->foreignId('model_id')->constrained('vehicle_models');
            $table->foreignId('item_id')->constrained('items');
            $table->decimal('rate', 15, 2)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('quotation_amount', 15, 2)->nullable();
            $table->decimal('assessed_amount', 15, 2)->nullable();
            $table->date('date');
            $table->enum('bill_type', ['pan', 'vat'])->nullable();
            $table->string('remarks', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_records');
    }
};
