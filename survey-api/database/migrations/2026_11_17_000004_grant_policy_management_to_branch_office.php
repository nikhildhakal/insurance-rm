<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'manage policy',
            'guard_name' => 'sanctum',
        ]);

        $role = Role::where('name', 'branch_office')
            ->where('guard_name', 'sanctum')
            ->first();

        $role?->givePermissionTo($permission);
    }

    public function down(): void
    {
        $role = Role::where('name', 'branch_office')
            ->where('guard_name', 'sanctum')
            ->first();

        $permission = Permission::where('name', 'manage policy')
            ->where('guard_name', 'sanctum')
            ->first();

        if ($role && $permission) {
            $role->revokePermissionTo($permission);
        }
    }
};
