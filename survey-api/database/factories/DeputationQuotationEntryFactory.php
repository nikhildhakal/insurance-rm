<?php

namespace Database\Factories;

use App\Models\DeputationQuotation;
use App\Models\DeputationQuotationEntry;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeputationQuotationEntry>
 */
class DeputationQuotationEntryFactory extends Factory
{
    protected $model = DeputationQuotationEntry::class;

    public function definition(): array
    {
        return [
            'deputation_quotation_id' => DeputationQuotation::factory(),
            'tp_vehicle_particular_id' => null,
            'entry_type' => $this->faker->randomElement(['quotation', 'invoice']),
            'claim_type' => $this->faker->randomElement(['od', 'tp']),
            'workshop_id' => Workshop::query()->inRandomOrder()->value('id'),
            'amount' => $this->faker->randomFloat(2, 5000, 500000),
        ];
    }
}
