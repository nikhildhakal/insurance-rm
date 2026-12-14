<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treaties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('treaty_type', 100);
            $table->string('year', 20);
            $table->decimal('amount_limit', 18, 2)->nullable();
            $table->decimal('percent_limit', 10, 4)->nullable();
            $table->string('calculation_type', 50)->nullable();
            $table->unsignedInteger('sequence');
            $table->string('distribution_type', 50)->nullable();
            $table->boolean('disabled')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['year', 'sequence']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treaties');
    }
};
