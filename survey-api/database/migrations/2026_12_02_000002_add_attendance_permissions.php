<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Attendance permissions on the `sanctum` guard.
 *
 *  - clock attendance       employees check themselves in/out (location + camera photo)
 *  - view attendances       see every employee's attendance records
 *  - manage attendances     add, correct or delete records on an employee's behalf
 *  - manage ip settings     maintain the office IPs allowed to check in
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const PERMISSIONS = [
        'clock attendance' => ['employee'],
        'view attendances' => ['super_admin', 'admin', 'hr_admin'],
        'manage attendances' => ['super_admin', 'admin', 'hr_admin'],
        'manage ip settings' => ['super_admin', 'admin', 'hr_admin'],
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
