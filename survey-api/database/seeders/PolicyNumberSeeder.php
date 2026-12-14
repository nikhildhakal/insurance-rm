<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PolicyNumberSeeder extends Seeder
{
    public function run(): void
    {
        $owners = [];

        DB::table('policies')
            ->orderBy('id')
            ->chunkById(500, function ($policies) use (&$owners) {
                foreach ($policies as $policy) {
                    $policyData = json_decode($policy->policy_data, true);
                    $policyData = is_array($policyData) ? $policyData : [];
                    $candidate = trim((string) (
                        $policy->policy_number
                        ?? $policyData['policy_number']
                        ?? $policyData['policy_no']
                        ?? ''
                    ));

                    if ($candidate === '' || strlen($candidate) > 255) {
                        continue;
                    }

                    $key = Str::lower($candidate);
                    $owners[$key] ??= (int) $policy->id;
                }
            });

        DB::table('policies')
            ->orderBy('id')
            ->chunkById(500, function ($policies) use (&$owners) {
                foreach ($policies as $policy) {
                    $policyData = json_decode($policy->policy_data, true);
                    $policyData = is_array($policyData) ? $policyData : [];

                    $candidate = trim((string) (
                        $policy->policy_number
                        ?? $policyData['policy_number']
                        ?? $policyData['policy_no']
                        ?? ''
                    ));
                    $key = Str::lower($candidate);

                    if (
                        $candidate === ''
                        || strlen($candidate) > 255
                        || (isset($owners[$key]) && $owners[$key] !== (int) $policy->id)
                    ) {
                        $candidate = $this->generatedNumber((int) $policy->id, $owners);
                        $key = Str::lower($candidate);
                    }

                    unset($policyData['policy_number'], $policyData['policy_no']);

                    DB::table('policies')
                        ->where('id', $policy->id)
                        ->update([
                            'policy_number' => $candidate,
                            'policy_data' => json_encode($policyData),
                        ]);

                    $owners[$key] = (int) $policy->id;
                }
            });
    }

    private function generatedNumber(int $policyId, array $owners): string
    {
        $base = 'POL-'.str_pad((string) $policyId, 8, '0', STR_PAD_LEFT);
        $candidate = $base;
        $suffix = 1;

        while (isset($owners[Str::lower($candidate)])) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }
}
