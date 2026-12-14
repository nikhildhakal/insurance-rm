<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class NewUserSeeder extends Seeder
{
    private function phoneNumber(int $seed): string
    {
        return '98' . str_pad((string) $seed, 8, '0', STR_PAD_LEFT);
    }

    private function frontendImg(string $file, ?string $fallback = null): string
    {
        $imgDir = dirname(base_path()) . '/survey-frontend/public/img/';
        $name = file_exists($imgDir . $file) ? $file : ($fallback ?? $file);

        return rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/') . '/img/' . ltrim($name, '/');
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $stamp = $this->frontendImg('digital-stamp.jpg');
        $signs = [
            $this->frontendImg('digital-sign.png'),
            $this->frontendImg('digital-sign2.webp'),
            $this->frontendImg('digital-sign3.jpg'),
        ];

        $roles = [
            'super_admin',
            'admin',
            'branch_office',
            'surveyor',
            'in_house_surveyor',
            'checker',
            'verifier',
            'approver',
            'accountant',
        ];

        $approvalMap = [
            'in_house_surveyor' => 50000,
            'checker'           => 150000,
            'verifier'          => 250000,
            'approver'          => 500000,
        ];

        foreach ($roles as $index => $role) {
            $user = User::updateOrCreate(
                ['email' => str_replace('_', '', $role) . '@gmail.com'],
                [
                    'name'                => ucwords(str_replace('_', ' ', $role)),
                    'password'            => Hash::make('pass@123'),
                    // 'approval_limit'   => $approvalMap[$role] ?? null,
                    'registration_status' => 'approved',
                    'email_verified_at'   => now(),
                    'approved_at'         => now(),
                    'company_name'        => config('app.name'),
                    'phone'               => $this->phoneNumber($index + 1),
                    'digital_stamp'       => $stamp,
                    'digital_signature'   => $signs[array_rand($signs)],
                ]
            );

            $spatieRole = Role::findOrCreate($role, 'sanctum');
            $user->syncRoles([$spatieRole]);
        }
    }
}
