<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\LossAssessmentItem;
use Illuminate\Database\Seeder;

class LossAssessmentItemSeeder extends Seeder
{
    public function run(): void
    {
        LossAssessmentItem::unguard();//added for issue solving to seeding 25 claim client
        $clients = Client::with(['latestClaim.damageType', 'vehicleParticulars'])->get();

        if ($clients->isEmpty()) {
            $this->command->warn('No clients found. Please run ClientClaimSeeder first.');
            return;
        }

        foreach ($clients as $client) {
            $this->seedOdItems($client);
            $this->seedTpItems($client);
        }

        LossAssessmentItem::reguard();//added for issue solving to seeding 25 claim client
        $this->command->info('Loss Assessment Items seeded for ' . LossAssessmentItem::count() . ' records.');
    }

    // -------------------------------------------------------------------------
    // Type resolver
    // -------------------------------------------------------------------------

    private function resolveTypes(Client $client): array
    {
        return match (strtolower((string) $client->latestClaim?->damageType?->name)) {
            'tp'    => ['TP'],
            'od_tp' => ['OD', 'TP'],
            default => ['OD'],
        };
    }

    // -------------------------------------------------------------------------
    // OD seeding — one OD vehicle, all item types, ≥3 items each
    // -------------------------------------------------------------------------

    private function seedOdItems(Client $client): void
    {
        if (!in_array('OD', $this->resolveTypes($client), true)
            || LossAssessmentItem::where(['client_id' => $client->id, 'type' => 'OD'])->exists()) {
            return;
        }

        $claimId = $client->latestClaim?->id;
        
        foreach ($this->odItems() as $item) {
            $this->createLossAssessmentItem($client->id, 'OD', null, $claimId, $item);
        }
    }

    /**
     * OD items grouped by type — Metal, Rubber, Glass, Plastic, Service (≥3 each).
     */
    private function odItems(): array
    {
        return [
            // ── Metal (3) ──────────────────────────────────────────────────
            [
                'item_name'               => 'Front Bumper Assembly',
                'item_type'               => 'Metal',
                'quantity'                => 1,
                'rate'                    => 8500,
                'discount_percentage'     => 5,
                'depreciation_percentage' => 40,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'OD – Metal item.',
            ],
            [
                'item_name'               => 'Fender Front Left',
                'item_type'               => 'Metal',
                'quantity'                => 1,
                'rate'                    => 6000,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 40,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'OD – Metal item.',
            ],
            [
                'item_name'               => 'Hood Panel',
                'item_type'               => 'Metal',
                'quantity'                => 1,
                'rate'                    => 11000,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 35,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'OD – Metal item.',
            ],

            // ── Rubber (3) ─────────────────────────────────────────────────
            [
                'item_name'               => 'Tyre 195/65 R15',
                'item_type'               => 'Rubber',
                'quantity'                => 1,
                'rate'                    => 9500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 50,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Rubber item.',
            ],
            [
                'item_name'               => 'Door Weather Strip (Set)',
                'item_type'               => 'Rubber',
                'quantity'                => 1,
                'rate'                    => 2200,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 45,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Rubber item.',
            ],
            [
                'item_name'               => 'Engine Mount Rubber Pad',
                'item_type'               => 'Rubber',
                'quantity'                => 2,
                'rate'                    => 1800,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 50,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Rubber item.',
            ],

            // ── Glass (3) ──────────────────────────────────────────────────
            [
                'item_name'               => 'Windshield Glass',
                'item_type'               => 'Glass',
                'quantity'                => 1,
                'rate'                    => 12000,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 50,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Glass item.',
            ],
            [
                'item_name'               => 'Driver Side Window Glass',
                'item_type'               => 'Glass',
                'quantity'                => 1,
                'rate'                    => 5500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 50,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Glass item.',
            ],
            [
                'item_name'               => 'Rear Windshield Glass',
                'item_type'               => 'Glass',
                'quantity'                => 1,
                'rate'                    => 9000,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 50,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Glass item.',
            ],

            // ── Plastic (3) ────────────────────────────────────────────────
            [
                'item_name'               => 'Headlight Assembly (Left)',
                'item_type'               => 'Plastic',
                'quantity'                => 1,
                'rate'                    => 7200,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 30,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'OD – Plastic item.',
            ],
            [
                'item_name'               => 'Front Grille',
                'item_type'               => 'Plastic',
                'quantity'                => 1,
                'rate'                    => 3500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 30,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'OD – Plastic item.',
            ],
            [
                'item_name'               => 'Side Mirror Cover (Right)',
                'item_type'               => 'Plastic',
                'quantity'                => 1,
                'rate'                    => 1800,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 30,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'OD – Plastic item.',
            ],

            // ── Service (3) ────────────────────────────────────────────────
            [
                'item_name'               => 'Panel Beating & Dent Removal',
                'item_type'               => 'Service',
                'quantity'                => 1,
                'rate'                    => 5500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Service item.',
            ],
            [
                'item_name'               => 'Painting & Finishing',
                'item_type'               => 'Service',
                'quantity'                => 1,
                'rate'                    => 6000,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Service item.',
            ],
            [
                'item_name'               => 'General Labor Charges',
                'item_type'               => 'Service',
                'quantity'                => 1,
                'rate'                    => 4500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'OD – Service item.',
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // TP seeding — every TP vehicle gets its own full set of items (≥3 per type)
    // -------------------------------------------------------------------------

    private function seedTpItems(Client $client): void
    {
        if (!in_array('TP', $this->resolveTypes($client), true)
            || LossAssessmentItem::where(['client_id' => $client->id, 'type' => 'TP'])->exists()) {
            return;
        }

        $tpVehicles = $client->vehicleParticulars
            ->where('type', 'TP')
            ->values();

        if ($tpVehicles->isEmpty()) {
            $this->command->warn("Client {$client->id} has no TP vehicle particulars. Skipping TP items.");
            return;
        }

        $claimId = $client->latestClaim?->id;

        // Every TP vehicle gets a complete set of items — no conditional skipping
        foreach ($tpVehicles as $vehicle) {
            foreach ($this->tpItems() as $item) {
                $this->createLossAssessmentItem($client->id, 'TP', $vehicle->id, $claimId, $item);
            }
        }
    }

    /**
     * TP items grouped by type — Metal, Plastic, Glass, Service (≥3 each).
     */
    private function tpItems(): array
    {
        return [
            // ── Metal (3) ──────────────────────────────────────────────────
            [
                'item_name'               => 'Rear Bumper Assembly',
                'item_type'               => 'Metal',
                'quantity'                => 1,
                'rate'                    => 7500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 10,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Metal item.',
            ],
            [
                'item_name'               => 'Taillight Panel',
                'item_type'               => 'Metal',
                'quantity'                => 1,
                'rate'                    => 4200,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 10,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Metal item.',
            ],
            [
                'item_name'               => 'Boot Lid / Trunk Panel',
                'item_type'               => 'Metal',
                'quantity'                => 1,
                'rate'                    => 9500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 10,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Metal item.',
            ],

            // ── Plastic (3) ────────────────────────────────────────────────
            [
                'item_name'               => 'Taillight Assembly (Right)',
                'item_type'               => 'Plastic',
                'quantity'                => 1,
                'rate'                    => 3200,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 10,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Plastic item.',
            ],
            [
                'item_name'               => 'Rear Fog Light Cover',
                'item_type'               => 'Plastic',
                'quantity'                => 1,
                'rate'                    => 1500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 5,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Plastic item.',
            ],
            [
                'item_name'               => 'Rear Bumper Trim Strip',
                'item_type'               => 'Plastic',
                'quantity'                => 1,
                'rate'                    => 1200,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 5,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Plastic item.',
            ],

            // ── Glass (3) ──────────────────────────────────────────────────
            [
                'item_name'               => 'Rear Windshield Glass',
                'item_type'               => 'Glass',
                'quantity'                => 1,
                'rate'                    => 8800,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'TP – Glass item.',
            ],
            [
                'item_name'               => 'Passenger Side Rear Window',
                'item_type'               => 'Glass',
                'quantity'                => 1,
                'rate'                    => 4800,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'TP – Glass item.',
            ],
            [
                'item_name'               => 'Driver Side Rear Window',
                'item_type'               => 'Glass',
                'quantity'                => 1,
                'rate'                    => 4800,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'PAN',
                'remarks'                 => 'TP – Glass item.',
            ],

            // ── Service (3) ────────────────────────────────────────────────
            [
                'item_name'               => 'Dent Removal & Panel Beating',
                'item_type'               => 'Service',
                'quantity'                => 1,
                'rate'                    => 2500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Service item.',
            ],
            [
                'item_name'               => 'Rear Section Painting',
                'item_type'               => 'Service',
                'quantity'                => 1,
                'rate'                    => 3500,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Service item.',
            ],
            [
                'item_name'               => 'Wheel Alignment & Balancing',
                'item_type'               => 'Service',
                'quantity'                => 1,
                'rate'                    => 1800,
                'discount_percentage'     => 0,
                'depreciation_percentage' => 0,
                'salvage_percentage'      => 0,
                'tax_type'                => 'VAT (13%)',
                'remarks'                 => 'TP – Service item.',
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // Shared item creator (updated with client_id and claim_id)
    // -------------------------------------------------------------------------

    private function createLossAssessmentItem(int $clientId, string $type, ?int $tpVehicleId, ?int $claimId, array $attributes): void
    {
        $qty         = $attributes['quantity']                ?? 1;
        $rate        = $attributes['rate']                    ?? 0;
        $discountPct = $attributes['discount_percentage']     ?? 0;

        $claimed    = $qty * $rate;
        $discounted = $claimed * (1 - $discountPct / 100);

        $depreciationPct = $attributes['depreciation_percentage'] ?? 0;
        $depreciation    = $discounted * ($depreciationPct / 100);

        $salvagePct = $attributes['salvage_percentage'] ?? 0;
        $salvage    = $discounted * ($salvagePct / 100);

        $assessed = $discounted - $depreciation - $salvage;

        $taxType = $attributes['tax_type'] ?? 'PAN';
        $tax     = ($taxType === 'VAT (13%)') ? ($assessed * 0.13) : 0;

        $total = $assessed + $tax;

        LossAssessmentItem::create([
            'client_id'                => $clientId,  // Added client_id
            'claim_id'                 => $claimId,
            'type'                     => $type,
            'tp_vehicle_particular_id' => $tpVehicleId,
            'bill_no'                  => 'BILL-' . fake()->unique()->numberBetween(10000, 99999),
            'item_name'                => $attributes['item_name'],
            'item_type'                => $attributes['item_type'],
            'quantity'                 => $qty,
            'rate'                     => $rate,
            'discount_percentage'      => $discountPct,
            'claimed_amount'           => round($claimed, 2),
            'assessed_amount'          => round($assessed, 2),
            'depreciation_percentage'  => $depreciationPct,
            'depreciation_amount'      => round($depreciation, 2),
            'salvage_percentage'       => $salvagePct,
            'salvage_amount'           => round($salvage, 2),
            'tax_type'                 => $taxType,
            'tax_amount'               => round($tax, 2),
            'total_amount'             => round($total, 2),
            'remarks'                  => $attributes['remarks'] ?? '',
        ]);
    }
}