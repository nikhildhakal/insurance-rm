<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public holidays, and whether a leave type counts non-working days.
 *
 * A holiday with branch_id = null applies to every employee; otherwise only to
 * employees of that branch. Unpublished holidays are drafts and are ignored.
 *
 * Leave is counted in working days: the employee's office-shift days minus
 * published holidays. Leave types with counts_non_working_days = true (e.g.
 * maternity or mourning leave) count every calendar day instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });

        Schema::table('leave_types', function (Blueprint $table) {
            $table->boolean('counts_non_working_days')->default(false)->after('allocated_days');
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn('counts_non_working_days');
        });

        Schema::dropIfExists('holidays');
    }
};
