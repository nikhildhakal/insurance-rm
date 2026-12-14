<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HR employee records.
 *
 * `employees.id` is the same value as `users.id` (shared primary key, 1:1).
 * Every employee is a login user; creating an employee means
 * creating the user first and inserting the employee with that id.
 *
 * Roles come from Spatie only, there is a single company, and location is
 * the employee's survey branch (branch_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->foreign('id')->references('id')->on('users')->cascadeOnDelete();

            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('staff_id')->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('contact_no', 30)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('marital_status', 30)->nullable();

            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('hr_department_id')->nullable()->constrained('hr_departments')->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->foreignId('office_shift_id')->nullable()->constrained('office_shifts')->nullOnDelete();
            $table->foreignId('employee_status_id')->nullable()->constrained('employee_statuses')->nullOnDelete();

            $table->date('joining_date')->nullable();
            $table->date('exit_date')->nullable();

            $table->text('address')->nullable();
            $table->string('city', 64)->nullable();
            $table->string('state', 64)->nullable();
            $table->string('country', 64)->nullable();
            $table->string('zip_code', 24)->nullable();
            $table->string('cv')->nullable();

            $table->decimal('basic_salary', 14, 2)->default(0);
            $table->string('payslip_type', 50)->nullable();
            $table->string('attendance_type', 50)->nullable();
            $table->string('pension_type', 50)->nullable();
            $table->decimal('pension_amount', 14, 2)->default(0);
            $table->unsignedInteger('total_leave')->default(0);
            $table->unsignedInteger('remaining_leave')->default(0);

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
