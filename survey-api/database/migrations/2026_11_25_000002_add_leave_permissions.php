<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Leave permissions on the `sanctum` guard.
 *
 *  - request leave        employees apply for their own leave
 *  - view leaves          see every employee's leave and balances
 *  - manage leaves        apply on an employee's behalf, set balances
 *  - approve leaves       approve / reject / cancel approved leave (never one's own)
 *  - manage leave types   create and edit leave types
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const PERMISSIONS = [
        'request leave' => ['employee'],
        'view leaves' => ['super_admin', 'admin', 'hr_admin'],
        'manage leaves' => ['super_admin', 'admin', 'hr_admin'],
        'approve leaves' => ['super_admin', 'admin', 'hr_admin'],
        'manage leave types' => ['super_admin', 'admin', 'hr_admin'],
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $name => $roleNames) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            Role::query()
                ->where('guard_name', self::GUARD)
                ->whereIn('name', $roleNames)
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', array_keys(self::PERMISSIONS))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
