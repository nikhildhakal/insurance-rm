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
        Schema::create('vehicle_particulars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->string('type')->default('OD'); // OD or TP
            $table->string('vehicle_number')->nullable();
            $table->string('manufactured_year')->nullable();
            $table->date('registered_date')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('ac')->nullable();
            $table->string('manufacturing_company')->nullable();
            $table->string('make_model')->nullable();
            $table->string('chassis_no')->nullable();
            $table->string('engine_no')->nullable();
            $table->string('no_of_cylinders')->nullable();
            $table->string('loading_capacity')->nullable();
            $table->string('horsepower')->nullable();
            $table->string('use')->nullable();
            $table->string('condition')->nullable();
            $table->date('regd_validity')->nullable();
            $table->text('remarks')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['client_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_particulars');
    }
};
