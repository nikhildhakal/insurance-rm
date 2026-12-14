<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\LossAssessmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LossAssessmentItem>
 */
class LossAssessmentItemFactory extends Factory
{
    protected $model = LossAssessmentItem::class;

    public function definition(): array
    {
        // Item types
        $itemTypes = ['Metal', 'Rubber', 'Glass', 'Service', 'Others'];

        // Tax types in Nepal
        $taxTypes = ['VAT 13%', 'PAN'];

        // Common vehicle parts and items
        $itemNames = [
            'Front Bumper Assembly',
            'Rear Bumper',
            'Headlight Left',
            'Headlight Right',
            'Taillight Assembly',
            'Windshield Glass',
            'Side Mirror Left',
            'Fender Front Left',
            'Bonnet/Hood',
            'Boot Lid',
            'Front Door Left',
            'Radiator Assembly',
            'AC Condenser',
            'AC Compressor',
            'Alternator',
            'Battery 12V',
            'Brake Pad Set Front',
            'Brake Disc Front',
            'Clutch Kit',
            'Front Shock Absorber',
            'Steering Rack',
            'Engine Mounting',
            'Labor Charges',
            'Painting - Full Body',
            'Painting - Panel',
            'Towing Charges',
            'Windshield Washer Tank',
            'Wiper Blade Set',
            'Grille Assembly',
            'Quarter Panel',
            'Roof Panel',
            'Bumper Reinforcement',
            'Fog Lamp',
            'Turn Signal Lamp',
            'Wheel Rim',
            'Tire 195/65 R15',
            'Underbody Coating',
            'Dent Removal Labor',
            'Alignment & Balancing',
            'Electrical Repair',
            'Welding Work',
        ];

        $quantity = $this->faker->numberBetween(1, 2);
        $rate = $this->faker->randomFloat(2, 500, 25000);
        $discountPercentage = $this->faker->randomFloat(2, 0, 15);

        $claimedAmount = $quantity * $rate;
        $discountedAmount = $claimedAmount * (1 - $discountPercentage / 100);

        $depreciationPercentage = $this->faker->randomFloat(2, 0, 20);
        $depreciationAmount = $discountedAmount * ($depreciationPercentage / 100);

        $salvagePercentage = $this->faker->randomFloat(2, 0, 10);
        $salvageAmount = $discountedAmount * ($salvagePercentage / 100);

        $assessedAmount = $discountedAmount - $depreciationAmount - $salvageAmount;

        $taxType = $this->faker->randomElement($taxTypes);
        $taxAmount = $taxType === 'VAT 13%' ? $assessedAmount * 0.13 : 0;
        $totalAmount = $assessedAmount + $taxAmount;

        return [
            'claim_id' => \App\Models\Claim::inRandomOrder()->first()?->id ?? 1,
            'type' => 'OD',
            'tp_vehicle_particular_id' => null,
            'bill_no' => 'BILL-' . $this->faker->unique()->numberBetween(1000, 99999),
            'item_name' => $this->faker->randomElement($itemNames),
            'item_type' => $this->faker->randomElement($itemTypes),
            'quantity' => $quantity,
            'rate' => $rate,
            'discount_percentage' => $discountPercentage,
            'claimed_amount' => $claimedAmount,
            'assessed_amount' => $assessedAmount,
            'depreciation_percentage' => $depreciationPercentage,
            'depreciation_amount' => $depreciationAmount,
            'salvage_percentage' => $salvagePercentage,
            'salvage_amount' => $salvageAmount,
            'tax_type' => $taxType,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'remarks' => $this->faker->optional(0.3)->sentence(4),
        ];
    }
}
