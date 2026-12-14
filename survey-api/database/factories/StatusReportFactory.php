<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\StatusReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusReport>
 */
class StatusReportFactory extends Factory
{
    protected $model = StatusReport::class;

    public function definition(): array
    {
        // Report titles
        $reportTitles = [
            'Initial Damage Assessment',
            'Repair Status Update',
            'Parts Availability Report',
            'Work Completion Report',
            'Delay Reason Documentation',
            'Quality Check Report',
            'Final Inspection Report',
            'Pre-delivery Status',
            'Vehicle Condition Update',
            'Workshop Progress Report',
            'Estimation Revision Report',
            'Supplementary Damage Found',
        ];

        // Generate photo URLs
        $photos = [];
        $numPhotos = $this->faker->numberBetween(0, 5);
        for ($i = 0; $i < $numPhotos; $i++) {
            $photos[] = 'uploads/status_reports/' . $this->faker->uuid . '.jpg';
        }

        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? null,
            'title' => $this->faker->randomElement($reportTitles),
            'report_date' => $this->faker->dateTimeBetween('-3 months', 'now'),
            'remarks' => $this->faker->optional(0.5)->paragraph(2),
            'photos' => $photos,
        ];
    }
}
