<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\ExecutiveSummary;
use Illuminate\Database\Seeder;

class ExecutiveSummarySeeder extends Seeder
{
    public function run(): void
    {
        $claims = Claim::all();

        if ($claims->isEmpty()) {
            $this->command->warn('No claims found. Please run ClientClaimSeeder first.');
            return;
        }

        foreach ($claims as $claim) {
            ExecutiveSummary::firstOrCreate(
                ['claim_id' => $claim->id],
                ExecutiveSummary::factory()->make([
                    'claim_id' => $claim->id,
                ])->toArray()
            );
        }

        $this->command->info('Executive Summaries seeded for ' . ExecutiveSummary::count() . ' records.');
    }
}
