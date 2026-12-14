<?php

use App\Models\Role;
use App\Models\TrainingType;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Training permissions on the `sanctum` guard: "view trainings" / "view trainers"
 * list them and "manage trainings" / "manage trainers" add, edit and delete them.
 * Training types are set up in HR settings ("manage hr settings").
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const ROLES = ['super_admin', 'admin', 'hr_admin'];

    private const PERMISSIONS = ['view trainings', 'manage trainings', 'view trainers', 'manage trainers'];

    private const TYPES = ['Technical', 'Soft Skills', 'Safety', 'Orientation'];

    public function up(): void
    {
        $roles = Role::query()->where('guard_name', self::GUARD)->whereIn('name', self::ROLES)->get();

        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
            $roles->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::TYPES as $name) {
            TrainingType::firstOrCreate(['name' => $name]);
        }
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', self::PERMISSIONS)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
