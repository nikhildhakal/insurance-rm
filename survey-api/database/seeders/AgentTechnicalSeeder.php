<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AgentTechnicalSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make(env('SEEDER_DEFAULT_PASSWORD', 'password'));
        $records = [
            ['role' => 'agent', 'name' => 'Sita Kumari Poudel', 'nepali_name' => 'सीता कुमारी पौडेल', 'email' => 'sita.agent@genericinsurance.com', 'profile' => ['agency_profile' => ['associated_field_officer' => 'Kathmandu', 'licence_expiry_date' => '2083-12-30']]],
            ['role' => 'agent', 'name' => 'Gita Devi Adhikari', 'nepali_name' => 'गीता देवी अधिकारी', 'email' => 'gita.agent@genericinsurance.com', 'profile' => ['agency_profile' => ['associated_field_officer' => 'Pokhara', 'licence_expiry_date' => '2083-12-30']]],
            ['role' => 'technician', 'name' => 'Bikash Thapa Magar', 'nepali_name' => 'बिकास थापा मगर', 'email' => 'bikash.technician@genericinsurance.com', 'profile' => ['technician_profile' => ['technician_type' => 'natural_person', 'licence_expiry_date' => '2083-12-30']]],
            ['role' => 'technician', 'name' => 'Anil Rai', 'nepali_name' => 'अनिल राई', 'email' => 'anil.technician@genericinsurance.com', 'profile' => ['technician_profile' => ['technician_type' => 'natural_person', 'licence_expiry_date' => '2083-12-30']]],
        ];

        foreach ($records as $record) {
            $user = User::updateOrCreate(['email' => $record['email']], [
                'name' => $record['name'], 'nepali_name' => $record['nepali_name'],
                'password' => $password, 'registration_status' => 'approved', 'company_name' => 'Generic Insurance Company',
                'disabled' => false, ...$record['profile'],
            ]);
            $role = Role::firstOrCreate(['name' => $record['role'], 'guard_name' => 'sanctum']);
            $user->syncRoles([$role]);
        }
    }
}
