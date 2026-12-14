<?php

namespace Database\Factories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    public function definition(): array
    {
        // Workshop items/parts for vehicle repair
        $workshopItems = [
            'Front Bumper',
            'Rear Bumper',
            'Headlight Assembly',
            'Taillight Assembly',
            'Windshield',
            'Side Mirror',
            'Fender',
            'Bonnet',
            'Boot Lid',
            'Door Assembly',
            'Radiator',
            'Condenser',
            'AC Compressor',
            'Alternator',
            'Starter Motor',
            'Battery',
            'Brake Pad',
            'Brake Disc',
            'Clutch Plate',
            'Pressure Plate',
            'Shock Absorber',
            'Strut Assembly',
            'Steering Rack',
            'Power Steering Pump',
            'Engine Mount',
            'Timing Belt',
            'Serpentine Belt',
            'Spark Plug',
            'Fuel Pump',
            'Oxygen Sensor',
            'Catalytic Converter',
            'Exhaust Muffler',
            'Wheel Rim',
            'Tire',
            'Wiper Blade',
            'Grille',
            'Hood',
            'Quarter Panel',
            'Roof Panel',
            'Pillar',
            'Chassis Frame',
        ];

        return [
            'name' => $this->faker->randomElement($workshopItems),
        ];
    }
}
