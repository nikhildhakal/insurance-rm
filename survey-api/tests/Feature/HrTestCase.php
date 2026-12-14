<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * In-memory SQLite with the minimal survey tables the HR migrations depend on,
 * plus helpers shared by the HR feature tests.
 */
abstract class HrTestCase extends TestCase
{
    protected const HR_MIGRATIONS = [
        '2026_11_23_000001_create_hr_lookup_tables.php',
        '2026_11_23_000002_create_employees_table.php',
        '2026_11_23_000003_add_hr_roles_and_permissions.php',
        '2026_11_24_000001_use_structured_address_on_employees.php',
        '2026_11_25_000001_create_leave_tables.php',
        '2026_11_25_000002_add_leave_permissions.php',
        '2026_11_26_000001_create_holidays_table.php',
        '2026_11_27_000001_create_promotions_table.php',
        '2026_11_27_000002_create_core_hr_records_tables.php',
        '2026_11_27_000003_add_core_hr_permissions.php',
        '2026_11_28_000001_create_employee_profile_tables.php',
        '2026_11_29_000001_create_travel_tables.php',
        '2026_11_29_000002_add_travel_permissions_and_types.php',
        '2026_11_30_000001_add_request_travel_permission.php',
        '2026_12_02_000001_create_attendance_tables.php',
        '2026_12_02_000002_add_attendance_permissions.php',
        '2026_12_03_000001_add_edited_by_to_attendances_table.php',
        '2026_12_03_000002_add_soft_deletes_to_attendances_table.php',
        '2026_12_04_000001_create_vehicle_logbook_tables.php',
        '2026_12_04_000002_add_logbook_permissions.php',
        '2026_12_05_000001_create_training_tables.php',
        '2026_12_05_000002_add_training_permissions.php',
        '2026_12_24_000001_create_employee_hierarchy_tables.php',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for the in-memory HR schema test.');
        }

        config([
            'database.default' => 'hr_schema_test',
            'database.connections.hr_schema_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
        ]);
        DB::purge('hr_schema_test');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('disabled')->default(false);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('registration_status')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('phone')->nullable();
            $table->string('designation')->nullable();
            $table->timestamps();
        });
        Schema::create('surveyor_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('district_id')->nullable();
            $table->unsignedBigInteger('municipality_id')->nullable();
            $table->string('ward_no')->nullable();
            $table->string('street')->nullable();
            $table->timestamps();
        });
        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year', 20)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('province_id')->nullable();
            $table->timestamps();
        });
        Schema::create('municipalities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('district_id')->nullable();
            $table->timestamps();
        });
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 3)->nullable()->unique();
            $table->timestamps();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('branch_name_english')->nullable();
            $table->string('type_of_branch')->nullable();
            $table->string('province')->nullable();
            $table->boolean('disabled')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        // Survey's real roles / Spatie / role_assignable migrations, in order.
        foreach ([
            '2026_05_06_064947_create_roles.php',
            '2026_05_12_064446_create_role_assignable_table.php',
            '2026_05_17_060209_create_permission_tables.php',
            '2026_05_17_061318_add_spatie_fields_to_roles_table.php',
        ] as $file) {
            $this->migration($file)->up();
        }

        // Existing survey roles that must stay untouched.
        foreach (['super_admin', 'admin', 'surveyor', 'client'] as $name) {
            Role::create(['name' => $name, 'guard_name' => 'sanctum']);
        }
    }

    protected function migration(string $file): object
    {
        return require database_path("migrations/{$file}");
    }

    protected function runHrMigrations(): void
    {
        foreach (self::HR_MIGRATIONS as $file) {
            $this->migration($file)->up();
        }
    }

    protected function actingAsHrAdmin(): User
    {
        $hr = User::query()->forceCreate(['name' => 'HR', 'email' => 'hr-admin@example.test', 'password' => 'x']);
        $hr->assignRole(Role::findByName('hr_admin', 'sanctum'));
        Sanctum::actingAs($hr, ['*'], 'sanctum');

        return $hr;
    }

    protected function makeEmployee(string $first, string $last, array $attributes = []): Employee
    {
        $user = User::query()->forceCreate([
            'name' => "{$first} {$last}",
            'email' => strtolower("{$first}.{$last}@example.test"),
            'password' => 'x',
        ]);

        return Employee::create(['id' => $user->id, 'first_name' => $first, 'last_name' => $last] + $attributes);
    }
}
