<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\DriverLicense;
use Illuminate\Database\Seeder;

class DriverLicenseSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::with('latestClaim.damageType')->get();

        if ($clients->isEmpty()) {
            $this->command->warn('No clients found. Please run ClientClaimSeeder first.');
            return;
        }

        foreach ($clients as $client) {
            $claimId = \App\Models\Claim::where('client_id', $client->id)->value('id');
            foreach ($this->resolveTypes($client) as $type) {
                $existingCount = DriverLicense::where('claim_id', $claimId)
                    ->where('type', $type)
                    ->count();

                $missingCount = max(0, 1 - $existingCount);

                if ($missingCount > 0) {
                    DriverLicense::factory()
                        ->count($missingCount)
                        ->create([
                            'claim_id' => $claimId,
                            'type' => $type,
                        ]);
                }
            }
        }

        $this->command->info('Driver Licenses seeded for ' . DriverLicense::count() . ' records.');
    }

    private function resolveTypes(Client $client): array
    {
        return match (strtolower((string) $client->latestClaim?->damageType?->name)) {
            'tp' => ['TP'],
            'od_tp' => ['OD', 'TP'],
            default => ['OD'],
        };
    }
}
