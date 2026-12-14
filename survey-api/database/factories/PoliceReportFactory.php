<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\PoliceReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PoliceReport>
 */
class PoliceReportFactory extends Factory
{
    protected $model = PoliceReport::class;

    public function definition(): array
    {
        // Nepali police stations
        $policeStations = [
            'Baneshwor Police Station',
            'Singha Durbar Police Station',
            'Lazimpat Police Station',
            'Thamel Police Station',
            'Kalimati Police Station',
            'Patan Police Station',
            'Bhaktapur Police Station',
            'Pokhara Police Station',
            'Biratnagar Police Station',
            'Bharatpur Police Station',
            'Butwal Police Station',
            'Nepalgunj Police Station',
            'Dharan Police Station',
            'Janakpur Police Station',
            'Hetauda Police Station',
            'Kirtipur Police Station',
            'Koteshwor Police Station',
            'Maharajgunj Police Station',
            'Ratnapark Police Station',
            'New Baneshwor Police Station',
        ];

        // Nepali police officer names
        $officerNames = [
            'Inspector Raj Kumar Sharma',
            'Sub-Inspector Hari Prasad Adhikari',
            'Assistant Sub-Inspector Bimal Gurung',
            'Head Constable Ram Bahadur Thapa',
            'Constable Sita Devi KC',
            'Inspector Krishna Singh',
            'Sub-Inspector Dilip Magar',
            'ASI Bishnu Prasad Poudel',
            'HC Ramesh Tamang',
            'Constable Anjali Shrestha',
        ];

        // Generate Nepali format police report number
        $stationCode = $this->faker->randomElement(['BAN', 'SIN', 'LAZ', 'THA', 'KAL', 'PAT', 'BHA', 'POK', 'BIR', 'BHA', 'BUT', 'NEP', 'DHA', 'JAN', 'HET']);
        $year = $this->faker->numberBetween(2020, 2026);
        $reportNo = sprintf('%s-%d-%05d', $stationCode, $year, $this->faker->numberBetween(1, 99999));

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? Claim::factory(),
            'police_station_name' => $this->faker->randomElement($policeStations),
            'report_no' => $reportNo,
            'report_date' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'police_officer_name' => $this->faker->randomElement($officerNames),
            'remarks' => $this->faker->optional(0.3)->sentence(6),
        ];
    }
}
