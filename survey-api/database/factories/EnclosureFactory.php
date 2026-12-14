<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\Enclosure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Enclosure>
 */
class EnclosureFactory extends Factory
{
    protected $model = Enclosure::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $yesNo = fn() => $this->faker->randomElement(['yes', 'no']);

        return [
            'claim_id' => Claim::factory(),
            'final_survey_report' => $yesNo(),
            'concerned_submitted_documents' => $yesNo(),
            'photographs' => $yesNo(),
            'professional_fee_expenses_bill' => $yesNo(),
            'performance_service_fee_bill' => $yesNo(),
            'police_report' => $yesNo(),
            'estimates_of_repair_od' => $yesNo(),
            'final_bill_of_repair_od' => $yesNo(),
            'copy_of_bill_book_od' => $yesNo(),
            'copy_of_license_od' => $yesNo(),
            'estimates_of_repair_tp' => $yesNo(),
            'final_bill_of_repair_tp' => $yesNo(),
            'copy_of_bill_book_tp' => $yesNo(),
            'copy_of_license_tp' => $yesNo(),
            'claim_form' => $yesNo(),
            'drivers_letter' => $yesNo(),
            'number_of_pictures' => $this->faker->numberBetween(5, 50),
            'remarks' => $this->faker->sentence(),
            'incident_video' => null,
            'incident_video_original_name' => null,
            'incident_video_file_type' => null,
            'incident_video_file_size' => null,
            'incident_video_uploaded_at' => null,
        ];
    }
}
