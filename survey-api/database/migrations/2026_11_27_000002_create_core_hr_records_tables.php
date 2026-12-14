<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core HR records: awards, transfers, resignations, complaints, warnings and
 * terminations, plus their type lookups.
 *
 * There is no company_id (survey runs a single company), and an employee's
 * department is read from the employee rather than repeated on each record.
 * Records are removed with the employee. A type that is in use cannot be
 * deleted, so history is never lost or orphaned.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('award_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('warning_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('termination_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('award_type_id')->nullable()->constrained('award_types')->restrictOnDelete();
            $table->date('award_date');
            $table->string('gift', 191)->nullable();
            $table->decimal('cash', 14, 2)->nullable();
            $table->text('award_information')->nullable();
            // Storage path of an optional photo.
            $table->string('award_photo')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'award_date']);
        });

        // Moves between departments and/or branches; the "from" side is the employee's
        // placement at transfer time, kept so history survives later changes.
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('from_hr_department_id')->nullable()->constrained('hr_departments')->nullOnDelete();
            $table->foreignId('to_hr_department_id')->nullable()->constrained('hr_departments')->nullOnDelete();
            $table->foreignId('from_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('to_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->date('transfer_date');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'transfer_date']);
        });

        Schema::create('resignations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('notice_date')->nullable();
            // Last working day.
            $table->date('resignation_date');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'resignation_date']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_from')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('complaint_against')->constrained('employees')->cascadeOnDelete();
            $table->string('complaint_title', 191);
            $table->text('description')->nullable();
            $table->date('complaint_date');
            $table->string('status', 20)->default('unsolved'); // unsolved | solved
            $table->timestamps();

            $table->index('complaint_against');
            $table->index('status');
        });

        Schema::create('warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('warning_type_id')->nullable()->constrained('warning_types')->restrictOnDelete();
            $table->string('subject', 191);
            $table->text('description')->nullable();
            $table->date('warning_date');
            $table->string('status', 20)->default('unsolved'); // unsolved | solved
            $table->timestamps();

            $table->index(['employee_id', 'warning_date']);
            $table->index('status');
        });

        Schema::create('terminations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('termination_type_id')->nullable()->constrained('termination_types')->restrictOnDelete();
            $table->date('notice_date');
            $table->date('termination_date');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'termination_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terminations');
        Schema::dropIfExists('warnings');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('resignations');
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('awards');
        Schema::dropIfExists('termination_types');
        Schema::dropIfExists('warning_types');
        Schema::dropIfExists('award_types');
    }
};
