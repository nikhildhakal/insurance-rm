<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Company vehicles and their logbook: each trip with its purpose, location,
 * odometer readings and the fuel filled.
 *
 * A vehicle that has log entries cannot be deleted (mark it inactive instead).
 * The employee is optional, and an entry outlives a deleted employee.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle_no', 50)->unique();
            $table->string('name', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vehicle_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('purpose_of_visit', 191);
            $table->string('visit_location', 191);
            $table->decimal('starting_km', 12, 2);
            $table->decimal('ending_km', 12, 2)->nullable();
            $table->date('log_date');
            $table->decimal('fuel_quantity', 10, 2);
            $table->decimal('fuel_amount', 14, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vehicle_id', 'log_date']);
            $table->index(['employee_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_logs');
        Schema::dropIfExists('vehicles');
    }
};
