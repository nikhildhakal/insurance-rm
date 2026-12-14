<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeStatus;
use App\Models\HrDepartment;
use App\Models\OfficeShift;
use App\Models\QualificationEducationLevel;
use App\Models\QualificationLanguage;
use App\Models\QualificationSkill;
use App\Models\RelationType;
use App\Models\Role;
use App\Models\Travel;
use App\Models\TravelType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo HR data for local development. Safe to re-run (matches on name/email).
 *
 *   php artisan db:seed --class=HrDemoSeeder
 *
 * Demo users get the `employee` role, `@demo-hr.test` emails and a random
 * password, so they cannot be used to sign in.
 */
class HrDemoSeeder extends Seeder
{
    private const DEPARTMENTS = [
        'Claims' => ['Claims Officer', 'Claims Manager'],
        'Underwriting' => ['Underwriter', 'Senior Underwriter'],
        'Finance' => ['Accountant'],
        'Human Resources' => ['HR Officer'],
    ];

    /** [first, last, gender, department, designation, joined days ago, exit in days (null = none), active] */
    private const EMPLOYEES = [
        ['Ram', 'Shrestha', 'Male', 'Claims', 'Claims Manager', 900, null, true],
        ['Sita', 'Gurung', 'Female', 'Claims', 'Claims Officer', 400, null, true],
        ['Hari', 'Adhikari', 'Male', 'Claims', 'Claims Officer', 10, null, true],
        ['Gita', 'Tamang', 'Female', 'Underwriting', 'Senior Underwriter', 1200, 20, true],
        ['Bikash', 'Rai', 'Male', 'Underwriting', 'Underwriter', 5, null, true],
        ['Anita', 'Karki', 'Female', 'Finance', 'Accountant', 650, null, true],
        ['Suman', 'Thapa', 'Male', 'Finance', 'Accountant', 300, 7, false],
        ['Puja', 'Magar', 'Female', 'Human Resources', 'HR Officer', 2, null, true],
        ['Kiran', 'Bhandari', null, null, null, 120, null, true],
    ];

    public function run(): void
    {
        $designationIds = [];
        foreach (self::DEPARTMENTS as $deptName => $designations) {
            $dept = HrDepartment::firstOrCreate(['name' => $deptName], ['is_active' => true]);
            foreach ($designations as $title) {
                $designationIds[$title] = Designation::firstOrCreate(
                    ['name' => $title, 'hr_department_id' => $dept->id],
                    ['is_active' => true]
                )->id;
            }
        }
        $departmentIds = HrDepartment::pluck('id', 'name');

        $statusId = EmployeeStatus::firstOrCreate(['title' => 'Permanent'])->id;
        EmployeeStatus::firstOrCreate(['title' => 'Probation']);

        $profileLookups = [
            RelationType::class => ['Father', 'Mother', 'Spouse', 'Son', 'Daughter', 'Brother', 'Sister', 'Other'],
            QualificationEducationLevel::class => ['SEE / SLC', '+2 / Intermediate', 'Diploma', 'Bachelor', 'Master', 'PhD'],
            QualificationLanguage::class => ['Nepali', 'English', 'Hindi', 'Maithili', 'Newari'],
            QualificationSkill::class => ['Computer Operation', 'Accounting', 'Driving', 'Customer Service', 'Loss Assessment'],
        ];
        foreach ($profileLookups as $model => $names) {
            foreach ($names as $name) {
                $model::firstOrCreate(['name' => $name]);
            }
        }

        $shift = ['shift_name' => 'Office Hours', 'is_default' => true];
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            $shift["{$day}_in"] = '10:00';
            $shift["{$day}_out"] = '17:00';
        }
        $shiftId = OfficeShift::firstOrCreate(['shift_name' => 'Office Hours'], $shift)->id;

        // Spread employees over up to three existing branches; null if none exist.
        $branchIds = Branch::query()->orderBy('id')->limit(3)->pluck('id')->all();

        // Roles live on the sanctum guard; the CLI default guard is web.
        $employeeRole = Role::findByName('employee', 'sanctum');

        foreach (self::EMPLOYEES as $i => [$first, $last, $gender, $dept, $designation, $joinedAgo, $exitIn, $active]) {
            $user = User::firstOrCreate(
                ['email' => strtolower("{$first}.{$last}@demo-hr.test")],
                [
                    'name' => "{$first} {$last}",
                    'password' => Str::random(40),
                    'registration_status' => 'approved',
                    'approved_at' => now(),
                ]
            );
            $user->assignRole($employeeRole);

            Employee::updateOrCreate(['id' => $user->id], [
                'first_name' => $first,
                'last_name' => $last,
                'staff_id' => sprintf('EMP-%03d', $i + 1),
                'email' => $user->email,
                'gender' => $gender,
                'branch_id' => $branchIds ? $branchIds[$i % count($branchIds)] : null,
                'hr_department_id' => $dept ? $departmentIds[$dept] : null,
                'designation_id' => $designation ? $designationIds[$designation] : null,
                'office_shift_id' => $shiftId,
                'employee_status_id' => $statusId,
                'joining_date' => now()->subDays($joinedAgo)->toDateString(),
                'exit_date' => $exitIn ? now()->addDays($exitIn)->toDateString() : null,
                'is_active' => $active,
            ]);
        }

        $this->seedTravels();
    }

    /** A few trips in different states, keyed by staff ID and purpose. */
    private function seedTravels(): void
    {
        $typeIds = TravelType::pluck('id', 'name');
        $employeeIds = Employee::pluck('id', 'staff_id');

        // [staff ID, purpose, place, arrangement, mode, starts in days, length in days, expected, actual, status]
        $travels = [
            ['EMP-001', 'Claim site inspection', 'Pokhara Branch', 'Company Arranged', 'plane', -30, 3, 25000, 23850, Travel::STATUS_APPROVED],
            ['EMP-002', 'Surveyor training', 'Biratnagar Regional Office', 'Company Arranged', 'bus', 10, 2, 8000, null, Travel::STATUS_FIRST_LEVEL_APPROVAL],
            ['EMP-004', 'Reinsurer meeting', 'Kathmandu Head Office', 'Self Arranged', 'taxi', 5, 1, 3000, null, Travel::STATUS_PENDING],
            ['EMP-006', 'Audit visit', 'Butwal Branch', 'Company Arranged', 'rental_car', -12, 2, 15000, null, Travel::STATUS_REJECTED],
        ];

        foreach ($travels as [$staffId, $purpose, $place, $type, $mode, $startsIn, $days, $expected, $actual, $status]) {
            if (! isset($employeeIds[$staffId])) {
                continue;
            }

            $start = now()->addDays($startsIn);
            Travel::updateOrCreate(
                ['employee_id' => $employeeIds[$staffId], 'purpose_of_visit' => $purpose],
                [
                    'travel_type_id' => $typeIds[$type] ?? null,
                    'place_of_visit' => $place,
                    'start_date' => $start->toDateString(),
                    'end_date' => $start->copy()->addDays($days - 1)->toDateString(),
                    'expected_budget' => $expected,
                    'actual_budget' => $actual,
                    'travel_mode' => $mode,
                    'status' => $status,
                ]
            );
        }
    }
}
