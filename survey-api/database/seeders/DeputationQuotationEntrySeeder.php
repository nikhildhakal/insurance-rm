<?php

namespace Database\Seeders;

use App\Models\DeputationQuotation;
use App\Models\DeputationQuotationEntry;
use App\Models\Workshop;
use Illuminate\Database\Seeder;


class DeputationQuotationEntrySeeder extends Seeder
{
    public function run(): void
    {
        $workshopIds = Workshop::pluck('id')->all();

        if ($workshopIds === []) {
            $this->command->warn('No workshops found. Skipping DeputationQuotationEntrySeeder.');
            return;
        }

        $quotations = DeputationQuotation::with(['entries', 'claim.damageType', 'claim.vehicleParticulars'])->get();

        foreach ($quotations as $quotation) {
            if ($quotation->entries->isNotEmpty()) {
                continue;
            }

            $claimType = strtolower((string) $quotation->claim?->damageType?->name);
            $types = $this->resolveEntryTypes($claimType);
            
            $tpVehicles = $quotation->claim?->vehicleParticulars?->where('type', 'TP')->values() ?? collect();
            $tpCount = $this->shouldSeedMultipleTpEntries($claimType) ? max(1, $tpVehicles->count()) : 1;

            $records = [];

            foreach (['quotation', 'invoice'] as $entryType) {
                foreach ($types as $type) {
                    if ($type === 'tp' && $tpVehicles->isNotEmpty()) {
                        foreach ($tpVehicles as $vehicle) {
                            $records[] = DeputationQuotationEntry::factory()->make([
                                'deputation_quotation_id' => $quotation->id,
                                'tp_vehicle_particular_id' => $vehicle->id,
                                'entry_type' => $entryType,
                                'claim_type' => 'tp',
                                'workshop_id' => $workshopIds[array_rand($workshopIds)],
                            ])->toArray();
                        }
                    } else {
                        $count = $type === 'tp' ? $tpCount : 1;
                        for ($i = 0; $i < $count; $i++) {
                            $records[] = DeputationQuotationEntry::factory()->make([
                                'deputation_quotation_id' => $quotation->id,
                                'tp_vehicle_particular_id' => null,
                                'entry_type' => $entryType,
                                'claim_type' => $type,
                                'workshop_id' => $workshopIds[array_rand($workshopIds)],
                            ])->toArray();
                        }
                    }
                }
            }

            if (! empty($records)) {
                $quotation->entries()->createMany($records);
                $quotation->syncComputedTotals();
            }
        }

        $this->command->info('✓ Deputation quotation entries seeded.');
    }

    private function resolveEntryTypes(string $claimType): array
    {
        return match ($claimType) {
            'tp' => ['tp'],
            'od_tp', 'od_&_tp' => ['od', 'tp'],
            default => ['od'],
        };
    }

    private function shouldSeedMultipleTpEntries(string $claimType): bool
    {
        return in_array($claimType, ['tp', 'od_tp', 'od_&_tp'], true);
    }
}
