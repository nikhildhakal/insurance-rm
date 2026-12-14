<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\ExecutiveSummary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExecutiveSummary>
 */
class ExecutiveSummaryFactory extends Factory
{
    protected $model = ExecutiveSummary::class;

    public function definition(): array
    {
        return [
            'claim_id' => Claim::inRandomOrder()->first()?->id ?? Claim::factory(),
            'remarks' => 'Two vehicle were collided at the opposite of Kathmandu Metropolitan 32-Ward office. Incident was happened at the time of overtaking, both the vehicle were damaged and agreed to maintain from insured side on both the cases in presence of police office.',
        ];
    }
}
