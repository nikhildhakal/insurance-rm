<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Enclosure;
use Illuminate\Database\Seeder;

class EnclosureSeeder extends Seeder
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
            $claimId = \App\Models\Claim::where('client_id', $client->id)->value('id');
            // Check if enclosure already exists for this client
            if (!Enclosure::where('claim_id', $claimId)->exists()) {
                Enclosure::factory()->create([
                    'claim_id' => $claimId,
                ]);
            }
        }

        $this->command->info('Enclosures seeded for ' . $clients->count() . ' clients.');
    }
}
