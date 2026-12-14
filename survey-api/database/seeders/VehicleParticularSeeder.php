<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\VehicleParticular;
use Illuminate\Database\Seeder;

class VehicleParticularSeeder extends Seeder
{
    public function run(): void
    {
        $claims = Claim::with('damageType')->get();

        if ($claims->isEmpty()) {
            $this->command->warn('No claims found. Please run the claim seeder first.');
            return;
        }

        foreach ($claims as $claim) {
            // Fix: Change resolveTypes to resolveTypesWithCount
            foreach ($this->resolveTypesWithCount($claim) as $type => $count) {
                $existingCount = VehicleParticular::where('claim_id', $claim->id)
                    ->where('type', $type)
                    ->count();

                $missingCount = max(0, $count - $existingCount);

                if ($missingCount > 0) {
                    VehicleParticular::factory()
                        ->count($missingCount)
                        ->create([
                            'claim_id' => $claim->id,
                            'type'     => $type,
                        ]);
                }
            }
        }

        $this->command->info('Vehicle Particulars seeded for ' . VehicleParticular::count() . ' records.');
    }

    /**
     * Returns [ type => count ] based on damage type:
     *  - OD     → [ 'OD' => 1 ]
     *  - TP     → [ 'TP' => 1 ]
     *  - OD_TP  → [ 'OD' => 1, 'TP' => 2 ]
     */
    private function resolveTypesWithCount(Claim $claim): array
    {
        return match (strtolower((string) $claim->damageType?->name)) {
            'tp'    => ['TP' => 1],
            'od_tp' => ['OD' => 1, 'TP' => 1],
            default => ['OD' => 1],
        };
    }

    // Backwards-compatible wrapper expected by older code
    private function resolveTypes(Claim $claim): array
    {
        return $this->resolveTypesWithCount($claim);
    }
}
