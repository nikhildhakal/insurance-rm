<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class WorkshopFactory extends Factory
{
    public function definition(): array
    {
        // Match enum values defined in the migrations: Local, Authorized
        $types = ['Local', 'Authorized'];

        return [
            'name' => $this->faker->company() . ' Workshop',
            'type' => $this->faker->randomElement($types),
            'location' => $this->faker->city(),
        ];
    }
}
