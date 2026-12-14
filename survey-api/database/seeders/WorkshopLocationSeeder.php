<?php

namespace Database\Seeders;

use App\Models\Workshop;
use Illuminate\Database\Seeder;

class WorkshopLocationSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Assigning Nepali locations to existing workshops...');

        $workshops = Workshop::whereNull('location')
            ->orWhere('location', '')
            ->get();

        if ($workshops->isEmpty()) {
            $this->command->info('All workshops already have locations. Skipping...');
            return;
        }

        $this->command->info("Found {$workshops->count()} workshops without location.");

        // Weighted location distribution (Nepal context)
        $locationPool = [];

        // Kathmandu Valley - Highest concentration
        $locationPool = array_merge($locationPool, array_fill(0, 30, 'Kathmandu'));
        $locationPool = array_merge($locationPool, array_fill(0, 20, 'Bhaktapur'));
        $locationPool = array_merge($locationPool, array_fill(0, 20, 'Lalitpur'));

        // Major cities
        $locationPool = array_merge($locationPool, array_fill(0, 10, 'Birgunj'));
        $locationPool = array_merge($locationPool, array_fill(0, 5, 'Pokhara'));
        $locationPool = array_merge($locationPool, array_fill(0, 5, 'Chitwan'));
        $locationPool = array_merge($locationPool, array_fill(0, 3, 'Biratnagar'));
        $locationPool = array_merge($locationPool, array_fill(0, 3, 'Butwal'));
        $locationPool = array_merge($locationPool, array_fill(0, 2, 'Dharan'));
        $locationPool = array_merge($locationPool, array_fill(0, 2, 'Nepalgunj'));

        // Shuffle for randomness
        shuffle($locationPool);

        $updated = 0;
        $i = 0;

        foreach ($workshops as $workshop) {
            $location = $locationPool[$i % count($locationPool)];

            $workshop->update([
                'location' => $location,
                'type'     => $workshop->type ?? 'general', // fallback if type is empty
            ]);

            $updated++;
            $i++;
        }

        $this->command->info("✅ Successfully assigned locations to {$updated} workshops.");
    }
}
