<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Vehicle logbook permissions on the `sanctum` guard: "view logbooks" lists
 * entries, "manage logbooks" adds, edits and deletes them, and "submit logbook"
 * lets an employee add their own entry from the employee dashboard.
 * Vehicles themselves are set up in HR settings ("manage hr settings").
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const GRANTS = [
        'view logbooks' => ['super_admin', 'admin', 'hr_admin'],
        'manage logbooks' => ['super_admin', 'admin', 'hr_admin'],
        'submit logbook' => ['employee'],
    ];

    public function up(): void
    {
        foreach (self::GRANTS as $name => $roles) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            Role::query()
                ->where('guard_name', self::GUARD)
                ->whereIn('name', $roles)
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', array_keys(self::GRANTS))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
