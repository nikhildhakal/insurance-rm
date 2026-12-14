<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\ClaimSubType;
use App\Models\Client;
use App\Models\PolicyDetail;
use Illuminate\Database\Seeder;

class MultipleClaimSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::orderBy('id')->limit(3)->get();

        if ($clients->count() < 2) {
            $this->command?->warn('Not enough clients found for multiple claim seeding.');
            return;
        }

        $damageIds = [1, 2, 3];
        $generalId = ClaimSubType::where('name', 'general')->value('id') ?? 1;

        foreach ($clients->values() as $index => $client) {
            $claimTotal = $index === 0 ? 2 : 3;
            $baseDate = now()->subDays(20 + ($index * 15));

            for ($i = 0; $i < $claimTotal; $i++) {
                $claim = Claim::create([
                    'client_id' => $client->id,
                    'created_by' => 1,
                    'insurer' => config('app.name'),
                    'damage_id' => $damageIds[($index + $i) % count($damageIds)],
                    'claim_sub_type_id' => $generalId,
                    'deputation_date' => $baseDate->copy()->addDays($i * 10)->toDateString(),
                    'deputation_time' => $baseDate->copy()->addDays($i * 10)->format('H:i'),
                    'estimated_loss' => 150000 + (($index + $i) * 50000),
                ]);

                $claim->forceFill([
                    'created_at' => $baseDate->copy()->addDays($i * 10),
                    'updated_at' => $baseDate->copy()->addDays($i * 10),
                ])->saveQuietly();

                PolicyDetail::updateOrCreate(
                    ['claim_id' => $claim->id],
                    [
                        'policy_no' => sprintf('MULTI/%04d/%02d', $client->id, $i + 1),
                        'vehicle_number' => sprintf('MULTI %02d %04d', $client->id, $claim->id),
                        'policy_excess_mandatory_val' => 2000,
                        'policy_excess_optional' => 1000,
                        'risk_covered' => 'Vehicle Damage',
                        'period_cover_start' => $baseDate->copy()->subMonth(),
                        'period_cover_end' => $baseDate->copy()->addYear(),
                        'sum_insured' => (string) (1000000 + ($i * 100000)),
                        'type_of_policy' => 'Comprehensive',
                        'date_of_incident' => $baseDate->copy()->addDays(($i * 10) + 2),
                        'remarks' => 'Seeded multiple-claim scenario.',
                    ]
                );
            }
        }

        $this->command?->info('Seeded multiple claim scenarios for ' . $clients->count() . ' clients.');
    }
}
