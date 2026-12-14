<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class OfficerBranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ---------------------------------------------------------------
        // 1. Create roles (same shape as your existing roles table rows)
        // ---------------------------------------------------------------
        $roles = [
            [
                'name'         => 'dev_officer',
                'display_name' => 'Development Officer',
                'description'  => 'Business development officer attached to a branch',
                'guard_name'   => 'sanctum',
            ],

            [
                'name'         => 'agent',
                'display_name' => 'Agent',
                'description'  => 'Field/business agent',
                'guard_name'   => 'sanctum',
            ],
            [
                'name'         => 'branch',
                'display_name' => 'Branch',
                'description'  => 'Branch office user',
                'guard_name'   => 'sanctum',
            ],
            [
                'name'         => 'sub_dev_officer',
                'display_name' => 'Sub Development Officer',
                'description'  => 'Assists a development officer within a branch',
                'guard_name'   => 'sanctum',
            ],
        ];

        $roleModels = []; // name => Role instance, so we can assignRole($model) and avoid guard mismatches

        foreach ($roles as $roleData) {
            $roleModels[$roleData['name']] = Role::firstOrCreate(
                ['name' => $roleData['name'], 'guard_name' => $roleData['guard_name']],
                [
                    'display_name' => $roleData['display_name'],
                    'description'  => $roleData['description'],
                ]
            );
        }

        // ---------------------------------------------------------------
        // 2. Branches — major Nepal cities. code prefix -> district name
        // ---------------------------------------------------------------
        $branchCities = [
            'Kathmandu'   => 'ktm',
            'Pokhara'     => 'pkr',
            'Biratnagar'  => 'btr',
            'Butwal'      => 'btw',
            'Birgunj'     => 'brj',
        ];

        $companyName = 'Generic Insurance Company';
        $defaultPassword = 'password'; // change / override via env if needed

        $branchUsers = []; // district => created User, so dev_officers can attach

        $i = 1;
        foreach ($branchCities as $district => $prefix) {
            $branchCode = sprintf('%s_%04d', $prefix, 1); // one branch per city => _0001

            $email = strtolower($prefix) . '.branch@genericinsurance.com';

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name'                 => "{$district} Branch",
                    'nepali_name'          => null,
                    'email_verified_at'    => now(),
                    'password'             => $defaultPassword, // auto-hashed via 'hashed' cast
                    'registration_status'  => 'approved',
                    'company_name'         => $companyName,
                    'branch_code'          => $branchCode,
                    'location'             => $district,
                    'address'              => $district,
                    'designation'          => 'Branch Office',
                    'contact_person'       => "{$district} Branch",
                    'phone'                => null,
                    'approved_at'          => now(),
                ]
            );

            $user->assignRole($roleModels['branch']);

            $branchUsers[$district] = $user;
            $i++;
        }

        // ---------------------------------------------------------------
        // 3. Development Officers — 5, each attached to one branch above
        // ---------------------------------------------------------------
        $devOfficers = [
            ['name' => 'Ram Bahadur Thapa',    'nepali_name' => 'राम बहादुर थापा',    'district' => 'Kathmandu'],
            ['name' => 'Shyam Bahadur Karki',  'nepali_name' => 'श्याम बहादुर कार्की', 'district' => 'Pokhara'],
            ['name' => 'Hari Bahadur Gurung',  'nepali_name' => 'हरि बहादुर गुरुङ',    'district' => 'Biratnagar'],
            ['name' => 'Krishna Bahadur Rana', 'nepali_name' => 'कृष्ण बहादुर राणा',   'district' => 'Butwal'],
            ['name' => 'Gopal Bahadur Shrestha', 'nepali_name' => 'गोपाल बहादुर श्रेष्ठ', 'district' => 'Birgunj'],
        ];

        foreach ($devOfficers as $do) {
            $branch = $branchUsers[$do['district']];
            $emailSlug = Str::slug($do['name']);
            $email = "{$emailSlug}@genericinsurance.com";

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name'                 => $do['name'],
                    'nepali_name'          => $do['nepali_name'],
                    'email_verified_at'    => now(),
                    'password'             => $defaultPassword,
                    'registration_status'  => 'approved',
                    'company_name'         => $companyName,
                    'branch_code'          => $branch->branch_code,
                    'location'             => $do['district'],
                    'designation'          => 'Development Officer',
                    'approved_at'          => now(),
                ]
            );

            $user->assignRole($roleModels['dev_officer']);
        }

        // 3b. Sub Development Officers — one per branch
        $subDevOfficers = [
            ['name' => 'Bikash Thapa Magar',   'nepali_name' => 'बिकास थापा मगर',    'district' => 'Kathmandu'],
            ['name' => 'Suresh Karki Chettri', 'nepali_name' => 'सुरेश कार्की क्षेत्री', 'district' => 'Pokhara'],
            ['name' => 'Anil Rai',             'nepali_name' => 'अनिल राई',           'district' => 'Biratnagar'],
            ['name' => 'Dipak Rana Magar',     'nepali_name' => 'दिपक राना मगर',     'district' => 'Butwal'],
            ['name' => 'Nabin Shrestha',       'nepali_name' => 'नबिन श्रेष्ठ',        'district' => 'Birgunj'],
        ];

        foreach ($subDevOfficers as $sdo) {
            $branch = $branchUsers[$sdo['district']];

            $user = User::updateOrCreate(
                ['email' => Str::slug($sdo['name']) . '@genericinsurance.com'],
                [
                    'name'                => $sdo['name'],
                    'nepali_name'         => $sdo['nepali_name'],
                    'email_verified_at'   => now(),
                    'password'            => $defaultPassword,
                    'registration_status' => 'approved',
                    'company_name'        => $companyName,
                    'branch_code'         => $branch->branch_code,
                    'location'            => $sdo['district'],
                    'designation'         => 'Sub Development Officer',
                    'approved_at'         => now(),
                ]
            );

            $user->assignRole($roleModels['sub_dev_officer']);
        }

        // ---------------------------------------------------------------
        // 4. Agents — 5, no branch attached (blank)
        // ---------------------------------------------------------------
        $agents = [
            ['name' => 'Sita Kumari Poudel',  'nepali_name' => 'सीता कुमारी पौडेल'],
            ['name' => 'Gita Devi Adhikari',  'nepali_name' => 'गीता देवी अधिकारी'],
            ['name' => 'Maya Kumari Tamang',  'nepali_name' => 'माया कुमारी तामाङ'],
            ['name' => 'Radha Devi Sharma',   'nepali_name' => 'राधा देवी शर्मा'],
            ['name' => 'Kamala Devi Regmi',   'nepali_name' => 'कमला देवी रेग्मी'],
        ];

        foreach ($agents as $agent) {
            $emailSlug = Str::slug($agent['name']);
            $email = "{$emailSlug}@genericinsurance.com";

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name'                 => $agent['name'],
                    'nepali_name'          => $agent['nepali_name'],
                    'email_verified_at'    => now(),
                    'password'             => $defaultPassword,
                    'registration_status'  => 'approved',
                    'company_name'         => $companyName,
                    'branch_code'          => null, // intentionally blank per requirement
                    'approved_at'          => now(),
                ]
            );

            $user->assignRole($roleModels['agent']);
        }
    }
}
