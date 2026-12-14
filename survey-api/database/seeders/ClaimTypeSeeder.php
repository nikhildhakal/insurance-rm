<?php

namespace Database\Seeders;

use App\Models\ClaimType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ClaimTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'automobile', 'display_name' => 'Automobile', 'description' => 'Vehicle accidents, theft, damage', 'is_active' => true],
            ['name' => 'marine', 'display_name' => 'Marine', 'description' => 'Ship, cargo, freight claims', 'is_active' => true],
            ['name' => 'property', 'display_name' => 'Property', 'description' => 'Building, equipment, asset damage', 'is_active' => true],
            ['name' => 'fire', 'display_name' => 'Fire', 'description' => 'Fire damage claims', 'is_active' => true],
        ];

        foreach ($types as $type) {
            ClaimType::firstOrCreate(
                ['name' => $type['name']],
                $type
            );
        }
    }
}
