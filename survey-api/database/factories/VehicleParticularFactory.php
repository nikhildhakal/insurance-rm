<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\VehicleParticular;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleParticular>
 */
class VehicleParticularFactory extends Factory
{
    protected $model = VehicleParticular::class;

    public function definition(): array
    {
        // Vehicle types
        $vehicleTypes = ['private', 'commercial', 'government', 'rental', 'tourist'];

        // Popular vehicle manufacturers in Nepal
        $manufacturers = [
            'Maruti Suzuki',
            'Hyundai',
            'Toyota',
            'Honda',
            'Mahindra',
            'Tata',
            'Kia',
            'Nissan',
            'Ford',
            'Mitsubishi',
            'Eicher',
            'Ashok Leyland',
            'Bajaj',
            'TVS',
            'Hero',
        ];

        // Vehicle models
        $models = [
            'Swift VXI',
            'Alto 800',
            'Wagon R LXI',
            'Baleno Zeta',
            'Creta SX',
            'i20 Sportz',
            'i10 Magna',
            'Venue S',
            'Tucson GL',
            'Fortuner 4x2',
            'Innova Crysta',
            'Hilux 4x4',
            'City ZX',
            'Civic Touring',
            'Amaze VX',
            'WR-V VX',
            'Scorpio S11',
            'Thar LX',
            'XUV700 AX7',
            'Bolero Power+',
            'Nexon XZ+',
            'Tiago XZ',
            'Punch Creative',
            'Harrier XZ+',
            'Sonet GTX+',
            'Seltos HTX',
            'Carens Luxury',
            'Magnite XV',
        ];

        // Vehicle uses
        $uses = ['personal', 'commercial', 'official', 'rental', 'tourism', 'cargo'];

        // Conditions
        $conditions = ['excellent', 'good', 'fair', 'poor'];

        // Generate chassis number (17 characters)
        $chassisNo = strtoupper($this->faker->bothify('????######???????'));

        // Generate engine number
        $engineNo = strtoupper($this->faker->bothify('??######'));

        // Nepali owner names
        $ownerNames = [
            'Ram Prasad Sharma',
            'Sita Devi Gupta',
            'Hari Bahadur Thapa',
            'Gita Kumari Rai',
            'Krishna Prasad Adhikari',
            'Bimala Joshi',
            'Dil Bahadur Magar',
            'Shanti Gurung',
            'Yadav Prasad Chaudhary',
            'Maya Tamang',
            'Bikram Singh Basnet',
            'Radha Poudel',
        ];

        // Generate Nepali vehicle registration numbers
        $provinceCodes = ['BA', 'JA', 'KA', 'LU', 'PA', 'GA', 'SA', 'MA', 'NA', 'RA', 'DH', 'BH', 'KO'];
        $vehicleClass = $this->faker->randomElement([1, 2, 3, 4]);
        $province = $this->faker->randomElement($provinceCodes);
        $vehicleNumber = sprintf(
            '%s %d%d %s %04d',
            $province,
            $vehicleClass,
            $this->faker->numberBetween(1, 9),
            $this->faker->randomElement(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'K']),
            $this->faker->numberBetween(1, 9999)
        );

        $registeredDate = $this->faker->dateTimeBetween('-10 years', '-1 year');
        $regdValidity = (clone $registeredDate)->modify('+20 years');

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? 1,
            'type' => $this->faker->randomElement(['OD', 'TP']),
            'vehicle_number' => $vehicleNumber,
            'manufactured_year' => $this->faker->numberBetween(2010, 2026),
            'registered_date' => $registeredDate,
            'owner_name' => $this->faker->randomElement($ownerNames),
            'ac' => $this->faker->optional(0.7)->randomElement($ownerNames),
            'manufacturing_company' => $this->faker->randomElement($manufacturers),
            'make_model' => $this->faker->randomElement($models),
            'chassis_no' => $chassisNo,
            'engine_no' => $engineNo,
            'no_of_cylinders' => $this->faker->randomElement([3, 4, 6]),
            'loading_capacity' => $this->faker->randomElement(['750 kg', '1000 kg', '1500 kg', '2500 kg', '3500 kg', 'N/A']),
            'horsepower' => $this->faker->numberBetween(50, 200) . ' HP',
            'use' => $this->faker->randomElement($uses),
            'condition' => $this->faker->randomElement($conditions),
            'regd_validity' => $regdValidity,
            'remarks' => $this->faker->optional(0.3)->sentence(6),
        ];
    }
}
