<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee business travel and its arrangement types (e.g. company arranged,
 * self arranged).
 *
 * There is no company_id (survey runs a single company). Budgets are decimals
 * rather than strings so they can be summed. Travels are removed with the
 * employee; an arrangement type that is in use cannot be deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('travels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('travel_type_id')->nullable()->constrained('travel_types')->restrictOnDelete();
            $table->string('purpose_of_visit', 191);
            $table->string('place_of_visit', 191);
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('expected_budget', 14, 2)->nullable();
            $table->decimal('actual_budget', 14, 2)->nullable();
            // bus | train | plane | taxi | rental_car | other
            $table->string('travel_mode', 20)->nullable();
            // pending | first_level_approval | approved | rejected
            $table->string('status', 30)->default('pending');
            $table->timestamps();

            $table->index(['employee_id', 'start_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travels');
        Schema::dropIfExists('travel_types');
    }
};
