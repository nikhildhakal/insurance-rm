<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\SurveyVisit;
use Illuminate\Database\Seeder;

class SurveyVisitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $claims = Claim::all();

        if ($claims->isEmpty()) {
            $this->command->warn('No claims found. Please run ClientClaimSeeder first.');
            return;
        }

        foreach ($claims as $claim) {
            // Create 1-2 survey visits for OD
            SurveyVisit::factory()->count(rand(1, 2))->create([
                'claim_id' => $claim->id,
                'type' => 'OD'
            ]);

            // Create 0-1 survey visits for TP
            if (rand(0, 1)) {
                SurveyVisit::factory()->count(1)->create([
                    'claim_id' => $claim->id,
                    'type' => 'TP'
                ]);
            }
        }

        $this->command->info('Survey Visits seeded for ' . $claims->count() . ' claims.');
    }
}
