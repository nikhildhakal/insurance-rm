<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    private function frontendImg(string $file): string
    {
        return rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/') . '/img/' . ltrim($file, '/');
    }

    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'name'         => 'Super Admin',
                'password'     => Hash::make('pass@123'),
                'company_name' => config('app.name'),
                'phone' => '9800000000',
                'email_verified_at' => now(),
                'registration_status' => 'approved',
                'approved_at' => now(),
                'digital_signature' => $this->frontendImg('digital-sign.png'),
                'digital_stamp' => $this->frontendImg('digital-stamp.jpg'),
            ]
        );

        $user->syncRoles(['super_admin']);
    }
}
