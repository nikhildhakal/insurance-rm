<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * HR roles and permissions on the survey `sanctum` guard.
 *
 * Access is checked through named Spatie roles and permissions, never
 * hardcoded role ids. Existing survey roles are only granted
 * the new HR permissions; nothing about them is changed or removed.
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const ROLES = [
        'hr_admin' => ['display_name' => 'HR Admin', 'description' => 'Manages employees and HR settings'],
        'employee' => ['display_name' => 'Employee', 'description' => 'Staff member with an HR employee record'],
    ];

    private const PERMISSIONS = [
        'view employees' => ['super_admin', 'admin', 'hr_admin'],
        'manage employees' => ['super_admin', 'admin', 'hr_admin'],
        'manage hr settings' => ['super_admin', 'admin', 'hr_admin'],
        'view own employee profile' => ['employee'],
    ];

    /** role => roles it may assign to users (survey role_assignable table). */
    private const ASSIGNABLE = [
        'super_admin' => ['hr_admin', 'employee'],
        'admin' => ['hr_admin', 'employee'],
        'hr_admin' => ['employee'],
    ];

    public function up(): void
    {
        foreach (self::ROLES as $name => $attributes) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD], $attributes);
        }

        foreach (self::PERMISSIONS as $name => $roleNames) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            Role::query()
                ->where('guard_name', self::GUARD)
                ->whereIn('name', $roleNames)
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        if (Schema::hasTable('role_assignable')) {
            $ids = Role::query()->where('guard_name', self::GUARD)->pluck('id', 'name');

            foreach (self::ASSIGNABLE as $role => $assignable) {
                foreach ($assignable as $target) {
                    if (isset($ids[$role], $ids[$target])) {
                        DB::table('role_assignable')->insertOrIgnore([
                            'role_id' => $ids[$role],
                            'assignable_role_id' => $ids[$target],
                        ]);
                    }
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', array_keys(self::PERMISSIONS))
            ->delete();

        // Cascades remove role_assignable and model_has_roles rows for these roles.
        Role::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', array_keys(self::ROLES))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
