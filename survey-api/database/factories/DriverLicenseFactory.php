<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\DriverLicense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverLicense>
 */
class DriverLicenseFactory extends Factory
{
    protected $model = DriverLicense::class;

    public function definition(): array
    {
        // License types in Nepal
        $licenseTypes = ['professional', 'non-professional', 'learner'];

        // License categories in Nepal
        $categories = [
            'A - Motorcycle, Scooter, Moped',
            'B - Car, Jeep, Delivery Van',
            'C - Tempo, Auto Rickshaw',
            'D - Power Tiller',
            'E - Tractor',
            'F - Minibus, Mini Truck',
            'G - Truck, Bus, Tanker',
            'H - Road Roller, Dozer',
            'I - Crane, Fire Brigade',
            'J - Excavator, Loader',
            'K - Motorcycle, Scooter (Small)',
        ];

        // Nepali driver names
        $driverNames = [
            'Bikram Gurung',
            'Sunita Sharma',
            'Dipesh Thapa',
            'Anita KC',
            'Ramesh Adhikari',
            'Pooja Rai',
            'Kiran Magar',
            'Nisha Tamang',
            'Prakash Limbu',
            'Sabina Ghimire',
            'Amit Shrestha',
            'Kamala Poudel',
        ];

        // Issued by (Nepali transport offices)
        $issuedBy = [
            'Bagmati Province Transport Office, Ekantakuna',
            'Kathmandu Valley Traffic Police Office',
            'Lalitpur Transport Office',
            'Bhaktapur Transport Office',
            'Pokhara Transport Office',
            'Biratnagar Transport Office',
            'Bharatpur Transport Office',
            'Butwal Transport Office',
            'Nepalgunj Transport Office',
            'Dharan Transport Office',
        ];

        // Generate Nepali license number format (01-01-123456)
        $zone = $this->faker->numberBetween(1, 7);
        $office = $this->faker->numberBetween(1, 9);
        $licenseNo = sprintf('%02d-%02d-%06d', $zone, $office, $this->faker->numberBetween(1, 999999));

        $dateOfIssue = $this->faker->dateTimeBetween('-10 years', '-1 year');
        $validity = (clone $dateOfIssue)->modify('+10 years');

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? Claim::factory(),
            'type' => $this->faker->randomElement(['OD', 'TP']),
            'name' => $this->faker->randomElement($driverNames),
            'license_no' => $licenseNo,
            'category' => $this->faker->randomElement($categories),
            'date_of_issue' => $dateOfIssue,
            'validity' => $validity,
            'issued_by' => $this->faker->randomElement($issuedBy),
            'remarks' => $this->faker->optional(0.3)->sentence(5),
        ];
    }
}
