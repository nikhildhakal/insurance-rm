<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Core HR permissions on the `sanctum` guard: for each record type,
 * "view <type>" lists records and "manage <type>" adds, edits and deletes them.
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const TYPES = ['promotions', 'awards', 'transfers', 'resignations', 'complaints', 'warnings', 'terminations'];

    private const ROLES = ['super_admin', 'admin', 'hr_admin'];

    private function names(): array
    {
        return collect(self::TYPES)->flatMap(fn ($type) => ["view {$type}", "manage {$type}"])->all();
    }

    public function up(): void
    {
        $roles = Role::query()->where('guard_name', self::GUARD)->whereIn('name', self::ROLES)->get();

        foreach ($this->names() as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
            $roles->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', $this->names())
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
