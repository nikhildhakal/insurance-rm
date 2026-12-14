<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'superadmindev@gmail.com'],
            [
                'name' => 'Super Admin Dev',
                'password' => Hash::make('pass@123'),
                'email_verified_at' => now(),
                'registration_status' => 'approved',
                'approved_at' => now(),
            ]
        );

        $user->assignRole('super_admin');
    }
}
