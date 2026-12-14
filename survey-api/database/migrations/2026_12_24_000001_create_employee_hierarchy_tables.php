<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Employee hierarchy: ranked levels (CEO ... Staff) and incharge posts over an area.
 *
 * A level's scope says which area its incharges cover:
 *   company    the whole company (no area column set)
 *   department hierarchy_assignments.hr_department_id
 *   province   hierarchy_assignments.province ("1".."7", as in branches.province)
 *   branch     hierarchy_assignments.branch_id
 *   none       not assignable (Staff, the default for everyone else)
 *
 * Leave approval walks these posts upwards from the employee (LeaveApproverResolver).
 * employees.leave_approver_id overrides that for one employee.
 */
return new class extends Migration
{
    private const LEVELS = [
        ['CEO', 1, 'company'],
        ['DCEO', 2, 'company'],
        ['Department Incharge', 3, 'department'],
        ['Province Incharge', 4, 'province'],
        ['Branch Incharge', 5, 'branch'],
        ['Staff', 6, 'none'],
    ];

    public function up(): void
    {
        Schema::create('hierarchy_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // 1 = top. A lower rank has more authority.
            $table->unsignedSmallInteger('rank')->unique();
            $table->string('scope', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hierarchy_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hierarchy_level_id')->constrained('hierarchy_levels')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('hr_department_id')->nullable()->constrained('hr_departments')->cascadeOnDelete();
            $table->string('province', 2)->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->timestamps();

            // NULLs are distinct in a unique index, so company-level uniqueness is checked in the controller.
            $table->unique(['hierarchy_level_id', 'hr_department_id', 'province', 'branch_id'], 'hierarchy_assignments_area_unique');
            $table->index('employee_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('leave_approver_id')->nullable()->after('employee_status_id')
                ->constrained('users')->nullOnDelete();
        });

        $now = now();
        DB::table('hierarchy_levels')->insert(array_map(fn ($level) => [
            'name' => $level[0], 'rank' => $level[1], 'scope' => $level[2],
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ], self::LEVELS));

        // Existing department heads become Department Incharges.
        $levelId = DB::table('hierarchy_levels')->where('name', 'Department Incharge')->value('id');
        $heads = DB::table('hr_departments')
            ->join('employees', 'employees.id', '=', 'hr_departments.department_head_id')
            ->get(['hr_departments.id as department_id', 'employees.id as employee_id']);

        foreach ($heads as $head) {
            DB::table('hierarchy_assignments')->insert([
                'hierarchy_level_id' => $levelId,
                'employee_id' => $head->employee_id,
                'hr_department_id' => $head->department_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('leave_approver_id');
        });
        Schema::dropIfExists('hierarchy_assignments');
        Schema::dropIfExists('hierarchy_levels');
    }
};
