<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\DeputationQuotation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeputationQuotation>
 */
class DeputationQuotationFactory extends Factory
{
    protected $model = DeputationQuotation::class;

    public function definition(): array
    {
        $deputationDate = $this->faker->dateTimeBetween('-6 months', '-3 months');
        $documentReceivedDate = $this->faker->dateTimeBetween($deputationDate, '-2 months');
        $reportSubmissionDate = $this->faker->optional(0.7)->dateTimeBetween($documentReceivedDate, 'now');

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? Claim::factory(),
            'deputation_date' => $deputationDate,
            'document_received_date' => $documentReceivedDate,
            'report_submission_date' => $reportSubmissionDate,
            'reason_of_delay' => $reportSubmissionDate ? null : $this->faker->randomElement([
                'Client documents pending - awaiting police report',
                'Workshop capacity issue - heavy backlog',
                'Parts import delay from international supplier',
                'Insurance company approval pending review',
                'Additional assessment required due to hidden damages',
            ]),
            'remarks' => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
