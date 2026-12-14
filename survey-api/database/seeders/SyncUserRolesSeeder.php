<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class SyncUserRolesSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            $this->command->info('Skipping legacy users.role synchronization; roles are managed by Spatie Permission.');
            return;
        }

        User::whereNotNull('role')->chunk(100, function ($users) {
            foreach ($users as $user) {
                $roleName = $user->role;

                if (!Role::where('name', $roleName)->where('guard_name', 'sanctum')->exists()) {
                    $this->command->warn("Skipping user {$user->id}: role '{$roleName}' not found in roles table.");
                    continue;
                }

                if (!$user->hasRole($roleName)) {
                    $user->assignRole($roleName);
                    $this->command->info("Assigned '{$roleName}' to user {$user->id}");
                }
            }
        });
    }
}
