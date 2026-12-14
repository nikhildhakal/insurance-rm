<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\IncidentDetail;
use Illuminate\Database\Seeder;

class IncidentDetailSeeder extends Seeder
{
    public function run(): void
    {
        $claims = Claim::all();

        if ($claims->isEmpty()) {
            $this->command->warn('No claims found. Please run ClientClaimSeeder first.');
            return;
        }

        foreach ($claims as $claim) {
            if (IncidentDetail::where('claim_id', $claim->id)->exists()) {
                continue;
            }

            $incident = IncidentDetail::factory()->create([
                'claim_id' => $claim->id,
            ]);

            // Update the claim's created_at to match the incident date so that 
            // dashboard charts (which group by claims.created_at) show a 
            // realistic monthly distribution and trend.
            $claim->forceFill(['created_at' => $incident->date_of_incident])->save();
        }

        $this->command->info('Incident Details seeded for ' . $claims->count() . ' claims.');
    }
}
