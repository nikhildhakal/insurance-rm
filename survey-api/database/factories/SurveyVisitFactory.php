<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\SurveyVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurveyVisit>
 */
class SurveyVisitFactory extends Factory
{
    protected $model = SurveyVisit::class;

    public function definition(): array
    {
        // Survey visit types
        $visitTypes = ['initial', 'follow-up', 'final', 're-inspection', 'spot'];

        // Survey places in Nepal
        $surveyPlaces = [
            'Client Residence - Kathmandu',
            'Workshop - Baneshwor',
            'Accident Site - Ring Road',
            'Parking Location - Lalitpur',
            'Garage - Bhaktapur',
            'Workshop - Pokhara',
            'Client Office - Biratnagar',
            'Highway Location - Prithvi Highway',
            'Towing Yard - Kathmandu',
            'Insurance Company Premises',
            'Police Station - Koteshwor',
            'Workshop - Hetauda',
            'Client Residence - Chitwan',
            'Accident Site - Narayangadh',
            'Survey Point - Butwal',
        ];

        $dateOfSurvey = $this->faker->dateTimeBetween('-3 months', 'now');

        // Generate times between 9 AM and 5 PM
        $startHour = $this->faker->numberBetween(9, 14);
        $startMinute = $this->faker->randomElement([0, 15, 30, 45]);
        $fromTime = sprintf('%02d:%02d:00', $startHour, $startMinute);

        // End time is 1-3 hours after start
        $endHour = $startHour + $this->faker->numberBetween(1, 3);
        $endMinute = $this->faker->randomElement([0, 15, 30, 45]);
        $toTime = sprintf('%02d:%02d:00', min($endHour, 18), $endMinute);

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? 1,
            'type' => 'OD',
            'place_of_survey' => $this->faker->randomElement($surveyPlaces),
            'date_of_survey' => $dateOfSurvey,
            'from_time' => $fromTime,
            'to_time' => $toTime,
            'remarks' => $this->faker->optional(0.3)->sentence(8),
        ];
    }
}
