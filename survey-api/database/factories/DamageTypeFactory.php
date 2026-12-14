<?php

namespace Database\Factories;

use App\Models\DamageType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DamageType>
 */
class DamageTypeFactory extends Factory
{
    protected $model = DamageType::class;

    public function definition(): array
    {
        $damageTypes = [
            ['name' => 'od', 'display_name' => 'OD'],
            ['name' => 'tp', 'display_name' => 'TP'],
            ['name' => 'od_tp', 'display_name' => 'OD & TP'],
        ];

        $type = $this->faker->randomElement($damageTypes);

        return [
            'name' => $type['name'],
            'display_name' => $type['display_name'],
        ];
    }
}
