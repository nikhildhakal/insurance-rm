<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\ClaimType;
use App\Models\DamageType;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    protected $model = Claim::class;

    public function definition(): array
    {
        // Get faker instance safely
        $faker = $this->faker ?? \Faker\Factory::create();

        $lossReasons = [
            'Vehicle accident on highway',
            'Fire due to short circuit',
            'Flood damage',
            'Earthquake structural damage',
            'Theft of vehicle',
            'Marine cargo damaged during transit',
            'Building collapsed due to rain',
            'Goods damaged in warehouse fire'
        ];

        $remarks = [
            'Survey pending',
            'Documents submitted',
            'Waiting for police report',
            'Insurer approved',
            'Need additional documents',
            'Survey completed'
        ];

        $insurers = [
            'Nepal Life Insurance',
            'Rastriya Beema Sansthan',
            'Himalayan General Insurance',
            'Siddhartha Insurance',
            'Prabhu Insurance',
            'Sanima General Insurance'
        ];

        return [
            'client_id' => Client::inRandomOrder()->first()?->id ?? 1,
            'claim_type_id' => ClaimType::inRandomOrder()->first()?->id ?? 1,
            // pivot-based surveyor assignments are handled separately in seeders/tests
            'created_by' => User::inRandomOrder()->first()?->id ?? 1,

            'insurer' => $faker->randomElement($insurers),
            'claim_no' => 'CLM-' . strtoupper($faker->bothify('##?-##?-##?')),
            'claim_sub_type_id' => \App\Models\ClaimSubType::inRandomOrder()->first()?->id ?? 1,
            'damage_id' => DamageType::inRandomOrder()->first()?->id ?? 1,
            'stamp' => $faker->boolean(30),
            'estimated_loss' => $faker->randomFloat(2, 10000, 5000000),
            'loss_reason' => $faker->randomElement($lossReasons),
            'remarks' => $faker->randomElement($remarks),
            'other_loss_reason' => $faker->optional(0.3)->sentence(5),
            'deputation_date' => $faker->dateTimeBetween('-6 months', 'now'),
            'deputation_time' => $faker->time('H:i:s'),
            'policy_pdf' => $faker->optional(0.7)->url(),
            'signed_dv_client' => $faker->optional(0.8)->url(),
        ];
    }
}
