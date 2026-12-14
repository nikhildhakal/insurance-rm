<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    private const PERMISSIONS = [
        'view user',
        'view reinsurance',
        'create client',
        'edit client',
        'manage client kyc',
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            $permissionModel = Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'sanctum',
            ]);

            $role = Role::where('name', 'branch_office')
                ->where('guard_name', 'sanctum')
                ->first();

            $role?->givePermissionTo($permissionModel);
        }
    }

    public function down(): void
    {
        $role = Role::where('name', 'branch_office')
            ->where('guard_name', 'sanctum')
            ->first();

        $role?->revokePermissionTo(self::PERMISSIONS);
    }
};
