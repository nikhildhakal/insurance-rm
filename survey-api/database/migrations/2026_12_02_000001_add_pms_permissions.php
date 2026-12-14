<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * One permission per PMS submenu. Only admin roles get them by default;
 * grant them to other roles from the role editor.
 */
return new class extends Migration
{
    private const GUARD = 'sanctum';

    private const PERMISSIONS = [
        'view pms stocks of the day',
        'view pms vpoc analysis',
        'view pms admin trading',
        'view pms backtest trend',
        'view pms price volume short',
        'view pms recurring high low history',
    ];

    private const ROLES = ['super_admin', 'admin'];

    public function up(): void
    {
        $permissions = collect(self::PERMISSIONS)
            ->map(fn (string $name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]));

        Role::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', self::ROLES)
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permissions));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('guard_name', self::GUARD)->whereIn('name', self::PERMISSIONS)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
