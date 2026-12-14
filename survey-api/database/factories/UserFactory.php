<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        // Get faker instance safely
        $faker = $this->faker ?? \Faker\Factory::create();

        // Nepali names array
        $nepaliNames = [
            'Rajesh Sharma',
            'Sita Gautam',
            'Bikram Thapa',
            'Priya Koirala',
            'Hari Prasad Dahal',
            'Gita Adhikari',
            'Sagar Neupane',
            'Rita Poudel',
            'Krishna Bahadur KC',
            'Sunita Rana',
            'Maheshwor Bhattarai',
            'Binita Shrestha'
        ];

        // Nepali insurance companies
        $insuranceCompanies = [
            'Nepal Life Insurance',
            'Rastriya Beema Sansthan',
            'Himalayan General Insurance',
            'Siddhartha Insurance',
            'Prabhu Insurance',
            'Sanima General Insurance',
            'NLG Insurance',
            'Sagarmatha Insurance',
            'United Insurance',
            'Lumbini General Insurance'
        ];

        // Surveyor expertise areas
        $expertise = ['Automobile', 'Marine', 'Property', 'Fire'];

        // Surveyor classes
        $surveyorClasses = ['A', 'B', 'C'];

        return [
            // Basic info
            'name' => $faker->randomElement($nepaliNames),
            'email' => $faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),

            // Role (70% surveyor, 30% admin/insurer)

            // Company details (for admin/insurer users)
            'company_name' => $faker->optional(0.7)->randomElement($insuranceCompanies),
            'logo' => $faker->optional(0.3)->imageUrl(200, 200, 'business', true, 'logo'),
            'phone' => '98' . $faker->randomNumber(8, true),

            // Surveyor specific fields
            'class' => $faker->randomElement($surveyorClasses),
            'license_no' => 'LIC-' . strtoupper($faker->bothify('??###')),
            'expertise' => implode(', ', $faker->randomElements($expertise, rand(1, 3))),
            'vat_pan_no' => $faker->optional(0.5)->numberBetween(100000000, 999999999),

            'created_by' => 1,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function surveyor(): static
    {
        return $this->state(fn(array $attributes) => [
            // 'role' removed
        ])->afterCreating(function (\App\Models\User $user) {
            $user->assignRole('surveyor');
        });
    }


    public function admin(): static
    {
        $faker = $this->faker ?? \Faker\Factory::create();
        return $this->state(fn(array $attributes) => [
            'company_name' => $faker->randomElement([
                'Nepal A Insurance',
                'Nepal B Sansthan',
                'Nepal C Insurance'
            ]),
        ])->afterCreating(function (\App\Models\User $user) {
            $user->assignRole('admin');
        });
    }
}
