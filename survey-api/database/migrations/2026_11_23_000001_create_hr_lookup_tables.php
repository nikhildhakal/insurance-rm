<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HR lookup tables.
 *
 * Table names avoid survey's existing `departments` (insurance lines) and
 * `companies` tables. Employee locations use survey `branches`, and there is
 * no `company_id` because survey runs a single company.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            // Employee who heads the department (employees.id == users.id).
            $table->foreignId('department_head_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('hr_department_id')->nullable()->constrained('hr_departments')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hr_department_id', 'name']);
        });

        Schema::create('employee_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->timestamps();
        });

        Schema::create('office_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('shift_name')->unique();
            $table->boolean('is_default')->default(false);
            foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
                $table->time("{$day}_in")->nullable();
                $table->time("{$day}_out")->nullable();
            }
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_shifts');
        Schema::dropIfExists('employee_statuses');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('hr_departments');
    }
};
