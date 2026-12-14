<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\Client;
use App\Models\PolicyDetail;
use Illuminate\Database\Seeder;

class PolicyDetailSeeder extends Seeder
{
    public function run(): void
    {
        if (!Client::exists()) {
            $this->command->warn('No clients found. Run ClientClaimSeeder first.');
            return;
        }

        $insurers = [
            'Nepal Life Insurance Co. Ltd.',
            'Rastriya Beema Company Ltd.',
            'Himalayan Everest Insurance Ltd.',
            'Siddhartha Premier Insurance Ltd.',
            'Prabhu Insurance Ltd.',
            'Sanima GIC Insurance Ltd.',
            'NLG Insurance Company Ltd.',
            'Sagarmatha Lumbini Insurance Co. Ltd.',
            'United Ajod Insurance Ltd.',
            'Lumbini General Insurance Co. Ltd.',
        ];

        $policyTypes = ['Comprehensive', 'Third Party', 'Own Damage', 'Theft Coverage'];
        $riskCovered = ['Vehicle Damage', 'Third Party Liability', 'Passenger Liability', 'Theft', 'Fire Damage'];
        $branches = ['KTM', 'PKR', 'BRT', 'BUT', 'HET', 'BIR', 'JNK', 'NEP'];

        foreach (Claim::with('client')->orderBy('id')->get() as $claim) {
            $seed = (int) $claim->id;
            $start = now()->subMonths(($seed % 18) + 1)->startOfDay();
            $end = (clone $start)->addYear();
            $branch = $branches[$seed % count($branches)];

            PolicyDetail::firstOrCreate(
                ['claim_id' => $claim->id],
                [
                    'policy_no' => sprintf('%s/2081/82/PC/%05d', $branch, $seed),
                    'vehicle_number' => sprintf('%s %02d %s %04d', $branch, ($seed % 80) + 1, ['CHA', 'CH', 'KA', 'GA', 'JA'][$seed % 5], 1000 + $seed),
                    'policy_excess_mandatory_val' => 2000 + (($seed % 5) * 500),
                    'policy_excess_optional' => 1000 + (($seed % 4) * 250),
                    'risk_covered' => $riskCovered[$seed % count($riskCovered)],
                    'period_cover_start' => $start,
                    'period_cover_end' => $end,
                    'sum_insured' => (string) (800000 + ($seed * 25000)),
                    'type_of_policy' => $policyTypes[$seed % count($policyTypes)],
                    'date_of_incident' => $start->copy()->addDays(($seed % 120) + 1),
                    'remarks' => 'Policy issued for a standard private motor insurance cover.',
                ]
            );
        }

        $this->command->info('Created ' . PolicyDetail::count() . ' policy details');
    }
}
