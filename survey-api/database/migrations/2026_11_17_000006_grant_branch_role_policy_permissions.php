<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    private const PERMISSIONS = [
        'view dashboard',
        'view product',
        'view policy',
        'manage policy',
        'view user',
        'view reinsurance',
        'create client',
        'edit client',
        'manage client kyc',
    ];

    public function up(): void
    {
        $role = Role::where('name', 'branch')->where('guard_name', 'sanctum')->first();
        if (!$role) return;

        foreach (self::PERMISSIONS as $permission) {
            $role->givePermissionTo(Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'sanctum',
            ]));
        }
    }

    public function down(): void
    {
        $role = Role::where('name', 'branch')->where('guard_name', 'sanctum')->first();
        $role?->revokePermissionTo(self::PERMISSIONS);
    }
};
