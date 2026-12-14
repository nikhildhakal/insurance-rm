<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee training: training types, the trainers who run sessions and the
 * trainings themselves, each with the employees who attend.
 *
 * A type or trainer used by a training cannot be deleted (mark the trainer
 * inactive instead). Deleting a training or an employee removes the attendance rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('contact_no', 20)->nullable();
            $table->string('expertise', 500)->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_type_id')->nullable()->constrained('training_types')->restrictOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('training_cost', 14, 2)->nullable();
            // pending | started | completed | terminated
            $table->string('status', 20)->default('pending');
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('start_date');
            $table->index('status');
        });

        Schema::create('employee_training', function (Blueprint $table) {
            $table->foreignId('training_id')->constrained('trainings')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            $table->primary(['training_id', 'employee_id']);
            $table->index('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_training');
        Schema::dropIfExists('trainings');
        Schema::dropIfExists('trainers');
        Schema::dropIfExists('training_types');
    }
};
