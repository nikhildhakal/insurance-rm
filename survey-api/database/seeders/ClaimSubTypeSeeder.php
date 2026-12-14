<?php

namespace Database\Seeders;

use App\Models\ClaimSubType;
use Illuminate\Database\Seeder;

class ClaimSubTypeSeeder extends Seeder
{
    public function run(): void
    {
        $subTypes = [
            [
                'name' => 'general',
                'display_name' => 'General',
                'description' => 'General / standard claims',
            ],
            [
                'name' => 'no_claims',
                'display_name' => 'No Claims',
                'description' => 'No claim verification',
            ],
            [
                'name' => 'knock_for_knock',
                'display_name' => 'Knock For Knock',
                'description' => 'Knock-for-knock handling',
            ],
            [
                'name' => 'auto_plus',
                'display_name' => 'Auto Plus',
                'description' => 'Auto plus policy coverage',
            ],
        ];

        foreach ($subTypes as $subType) {
            ClaimSubType::firstOrCreate(
                ['name' => $subType['name']],
                $subType
            );
        }
    }
}
