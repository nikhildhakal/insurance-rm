<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class UserSeeder extends Seeder
{
    private function phoneNumber(int $seed): string
    {
        return '98' . str_pad((string) $seed, 8, '0', STR_PAD_LEFT);
    }

    private function licenseNumber(int $seed): string
    {
        return str_pad((string) (1000000 + $seed), 7, '0', STR_PAD_LEFT);
    }

    private function vatPanNumber(int $seed): string
    {
        return str_pad((string) (100000000 + $seed), 9, '0', STR_PAD_LEFT);
    }

    private function surveyorExpertise(int $seed): string
    {
        $areas = ['Automobile', 'Marine', 'Property', 'CAR', 'Engineering'];
        $picked = [$areas[$seed % count($areas)]];

        if ($seed % 2 === 0) {
            $picked[] = $areas[($seed + 1) % count($areas)];
        }
        if ($seed % 3 === 0) {
            $picked[] = $areas[($seed + 2) % count($areas)];
        }

        return implode(', ', array_values(array_unique($picked)));
    }

    private function surveyorClass(int $seed): string
    {
        return ['A', 'B', 'C'][$seed % 3];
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
                    'approval_limit'      => $approvalMap[$role] ?? null,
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

        // Surveyor 1
        $user = User::updateOrCreate(
            ['email' => 'surveyor@gmail.com'],
            [
                'name'                => 'Surveyor 1',
                'password'            => Hash::make('pass@123'),
                'registration_status' => 'approved',
                'email_verified_at'   => now(),
                'approved_at'         => now(),
                'company_name'        => config('app.name'),
                'phone'               => $this->phoneNumber(101),
                'license_no'          => $this->licenseNumber(1),
                'vat_pan_no'          => $this->vatPanNumber(1),
                'expertise'           => $this->surveyorExpertise(1),
                'class'               => $this->surveyorClass(1),
                'surveyor_type'       => 'individual',
                'digital_stamp'       => $stamp,
                'digital_signature'   => $signs[0],
            ]
        );
        $spatieRole = Role::findOrCreate('surveyor', 'sanctum');
        $user->syncRoles([$spatieRole]);

        // Surveyors 2–11
        for ($i = 2; $i <= 11; $i++) {
            $user = User::updateOrCreate(
                ['email' => "surveyor{$i}@gmail.com"],
                [
                    'name'              => "Surveyor {$i}",
                    'password'          => Hash::make('pass@123'),
                    'role'              => 'surveyor',
                    'company_name'      => config('app.name'),
                    'phone'             => $this->phoneNumber(100 + $i),
                    'license_no'        => $this->licenseNumber($i),
                    'vat_pan_no'        => $this->vatPanNumber($i),
                    'expertise'         => $this->surveyorExpertise($i),
                    'class'             => $this->surveyorClass($i),
                    'surveyor_type'     => 'individual',
                    'digital_stamp'     => $stamp,
                    'digital_signature' => $signs[($i - 2) % count($signs)],
                ]
            );
            $spatieRole = Role::findOrCreate('surveyor', 'sanctum');
            $user->syncRoles([$spatieRole]);
        }
    }
}
