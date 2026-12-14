<?php

use App\Models\Role;
use App\Models\TravelType;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Travel permissions on the `sanctum` guard ("view travels" lists records,
 * "manage travels" adds, edits, deletes and approves them) and the default
 * arrangement types. More types can be added from HR settings.
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const PERMISSIONS = ['view travels', 'manage travels'];

    private const ROLES = ['super_admin', 'admin', 'hr_admin'];

    private const TYPES = ['Company Arranged', 'Self Arranged'];

    public function up(): void
    {
        $roles = Role::query()->where('guard_name', self::GUARD)->whereIn('name', self::ROLES)->get();

        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
            $roles->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::TYPES as $name) {
            TravelType::firstOrCreate(['name' => $name]);
        }
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', self::PERMISSIONS)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Keep types that travels already use; the FK would block deleting them anyway.
        TravelType::query()->whereIn('name', self::TYPES)->doesntHave('travels')->delete();
    }
};
