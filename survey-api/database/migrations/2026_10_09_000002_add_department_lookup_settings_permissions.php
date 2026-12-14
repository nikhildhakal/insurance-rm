<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'view department lookup settings',
        'add department setting',
        'edit department setting',
        'delete department setting',
    ];

    public function up(): void
    {
        $permissions = collect(self::PERMISSIONS)->map(fn (string $name) =>
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'sanctum'])
        );

        Role::query()
            ->where('guard_name', 'sanctum')
            ->whereIn('name', ['super_admin', 'admin'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permissions));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'sanctum')
            ->whereIn('name', self::PERMISSIONS)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
