<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\DeputationQuotation;
use App\Models\Workshop;
use Illuminate\Database\Seeder;

class DeputationQuotationSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::with('latestClaim.damageType')->get();

        if ($clients->isEmpty()) {
            $this->command->warn('No clients found. Please run ClientClaimSeeder first.');
            return;
        }

        if (!Workshop::exists()) {
            $this->command->warn('No workshops found. Skipping DeputationQuotationSeeder.');
            return;
        }

        foreach ($clients as $index => $client) {
            $claimId = \App\Models\Claim::where('client_id', $client->id)->value('id');
            $deputationQuotation = DeputationQuotation::where('claim_id', $claimId)->first();

            if (!$deputationQuotation) {
                DeputationQuotation::factory()->create([
                    'claim_id' => $claimId,
                ]);
            }

            if (($index + 1) % 10 === 0) {
                $this->command->info('Processed ' . ($index + 1) . '/' . $clients->count() . ' clients...');
            }
        }

        $totalCreated = DeputationQuotation::count();
        $this->command->info("✓ Deputation Quotations seeded for {$totalCreated} clients.");
    }
}
