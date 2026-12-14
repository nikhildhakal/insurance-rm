<?php

namespace Database\Factories;

use App\Models\ClaimType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClaimType>
 */
class ClaimTypeFactory extends Factory
{
    protected $model = ClaimType::class;

    public function definition(): array
    {
        $claimTypes = [
            [
                'name' => 'automobile',
                'display_name' => 'Automobile Insurance',
                'description' => 'Vehicle accidents, theft, fire, and damage claims',
                'is_active' => true,
            ],
            // [
            //     'name' => 'marine',
            //     'display_name' => 'Marine Insurance',
            //     'description' => 'Ship, cargo, and freight claims',
            //     'is_active' => true,
            // ],
            // [
            //     'name' => 'property',
            //     'display_name' => 'Property Insurance',
            //     'description' => 'Building, equipment, and asset damage',
            //     'is_active' => true,
            // ],
           
     
        ];

        $type = $this->faker->randomElement($claimTypes);

        return [
            'name' => $type['name'],
            'display_name' => $type['display_name'],
            'description' => $type['description'],
            'is_active' => $type['is_active'],
        ];
    }
}
