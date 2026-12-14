<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee leave: leave types, yearly leave balances and leave requests.
 *
 * Balances are kept per employee, leave type and fiscal year. Remaining days
 * are allocated_days - used_days and are not stored, so they cannot drift.
 * Department and company come from the employee and are not repeated on leaves.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // Default days granted per fiscal year; null means no fixed allowance.
            $table->decimal('allocated_days', 5, 1)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->decimal('allocated_days', 5, 1)->default(0);
            $table->decimal('used_days', 5, 1)->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'leave_type_id', 'fiscal_year_id'], 'employee_leave_balances_unique');
        });

        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            // Restrict: a leave type with history cannot be deleted (deactivate it instead).
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            // The fiscal year whose balance this leave counts against.
            $table->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            // first_half | second_half for a half-day leave (start_date = end_date, 0.5 days); null = full days.
            $table->string('half_day', 12)->nullable();
            $table->decimal('total_days', 5, 1);
            $table->text('leave_reason')->nullable();
            $table->string('remarks')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | cancelled
            // Who submitted it: the employee themselves, or HR on their behalf.
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'start_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('employee_leave_balances');
        Schema::dropIfExists('leave_types');
    }
};
