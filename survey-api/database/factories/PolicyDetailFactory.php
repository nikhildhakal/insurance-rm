<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\PolicyDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PolicyDetail>
 */
class PolicyDetailFactory extends Factory
{
    protected $model = PolicyDetail::class;

    public function definition(): array
    {
        // Nepali insurers
        $insurers = [
            'Nepal Life Insurance',
            'Rastriya Beema Sansthan',
            'Himalayan General Insurance',
            'Siddhartha Insurance',
            'Prabhu Insurance',
            'Sanima General Insurance',
            'NLG Insurance',
            'Sagarmatha Insurance',
            'United Insurance',
            'Lumbini General Insurance',
            'Everest Insurance',
            'Neco Insurance',
            'Shikhar Insurance',
        ];

        // Policy types
        $policyTypes = [
            'Comprehensive',
            'Third Party',
            'Own Damage',
            'Theft Coverage',
            'Fire and Allied Perils',
            'Marine Cargo',
            'Marine Hull',
        ];

        // Risk coverage types
        $riskCovered = [
            'Vehicle Damage',
            'Third Party Liability',
            'Passenger Liability',
            'Driver Coverage',
            'Theft',
            'Fire Damage',
            'Natural Calamities',
            'Accident Benefits',
        ];

        // Generate Nepali format policy numbers (e.g., NLI-KTM-2024-12345)
        $insurerCode = $this->faker->randomElement(['NLI', 'RBS', 'HGI', 'SID', 'PRB', 'SNI', 'NLG', 'SGI', 'UI', 'LGI', 'EVR', 'NEC', 'SHK']);
        $year = $this->faker->numberBetween(2020, 2026);
        $policyNo = sprintf('%s-KTM-%d-%05d', $insurerCode, $year, $this->faker->numberBetween(1, 99999));

        // Generate Nepali vehicle registration numbers
        $provinceCodes = ['BA', 'JA', 'KA', 'LU', 'PA', 'GA', 'SA', 'MA', 'NA', 'RA', 'DH', 'BH', 'KO', 'ME', 'SE', 'KO'];
        $vehicleClass = $this->faker->randomElement([1, 2, 3, 4]);
        $province = $this->faker->randomElement($provinceCodes);
        $vehicleNumber = sprintf(
            '%s %d%d %s %04d',
            $province,
            $vehicleClass,
            $this->faker->numberBetween(1, 9),
            $this->faker->randomElement(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'K', 'L']),
            $this->faker->numberBetween(1, 9999)
        );

        $startDate = $this->faker->dateTimeBetween('-2 years', 'now');
        $endDate = (clone $startDate)->modify('+1 year');

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? Claim::factory(),
            'policy_no' => $policyNo,
            'vehicle_number' => $vehicleNumber,
            'policy_excess_mandatory_val' => $this->faker->randomFloat(2, 1000, 5000),
            'policy_excess_optional' => $this->faker->optional(0.5)->randomFloat(2, 500, 2000),
            'risk_covered' => $this->faker->randomElement($riskCovered),
            'period_cover_start' => $startDate,
            'period_cover_end' => $endDate,
            'sum_insured' => (string) $this->faker->numberBetween(100000, 10000000),
            'type_of_policy' => $this->faker->randomElement($policyTypes),
            'date_of_incident' => $this->faker->dateTimeBetween($startDate, 'now'),
            'remarks' => $this->faker->optional(0.3)->sentence(8),
        ];
    }
}
