<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\IncidentDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentDetail>
 */
class IncidentDetailFactory extends Factory
{
    protected $model = IncidentDetail::class;

    public function definition(): array
    {
        // Loss reasons common in Nepal
        $lossReasons = [
            'Accidental cause',
            'Natural peril',
            'Human negligence',
            'Mechanical/Electrical failure',
            'Intentional act / malicious act',
            'Other'
        ];

        $surveyPlaces = [
            'Kathmandu, Bagmati',
            'Lalitpur, Patan',
            'Bhaktapur, Durbar Square',
            'Pokhara, Kaski',
            'Biratnagar, Morang',
            'Bharatpur, Chitwan',
        ];

        // Nepali contact persons
        $contactPersons = [
            'Ram Bahadur Thapa',
            'Sita Sharma',
            'Hari Prasad KC',
            'Gita Devi Rai',
            'Krishna Bahadur Magar',
            'Maya Gurung',
            'Dilip Singh Basnet',
            'Rita Poudel',
            'Bishnu Tamang',
            'Anita Shrestha',
        ];

        $dateOfInstruction = $this->faker->dateTimeBetween('-6 months', 'now');
        $dateOfIncident = $this->faker->dateTimeBetween('-1 year', $dateOfInstruction);

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? 1,
            'date_of_instruction' => $dateOfInstruction,
            'contact_person' => $this->faker->randomElement($contactPersons),
            'phone_number' => '98' . $this->faker->numerify('########'),
            'date_of_incident' => $dateOfIncident,
            'place_of_incident' => $this->faker->randomElement($surveyPlaces),
            'reason_of_loss' => $this->faker->randomElement($lossReasons),
            'other_reason' => $this->faker->optional(0.2)->sentence(4),
            'survey_place' => $this->faker->randomElement($surveyPlaces),
            'remarks' => $this->faker->optional(0.3)->sentence(6),
        ];
    }
}
