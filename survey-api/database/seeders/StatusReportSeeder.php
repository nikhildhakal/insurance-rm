<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\StatusReport;
use Illuminate\Database\Seeder;

class StatusReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clients = Client::all();

        if ($clients->isEmpty()) {
            $this->command->warn('No clients found. Please run ClientClaimSeeder first.');
            return;
        }

        foreach ($clients as $client) {
            // Derive a claim_id for this client; skip if none
            $claimId = $client->claims()->latest('id')->value('id');
            if (!$claimId) {
                continue;
            }

            // Create 1-2 status reports per client linked to a claim
            StatusReport::factory()->count(rand(1, 2))->create([
                'claim_id' => $claimId,
            ]);
        }

        $this->command->info('Status Reports seeded for ' . $clients->count() . ' clients.');
    }
}
