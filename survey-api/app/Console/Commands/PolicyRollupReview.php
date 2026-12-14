<?php

namespace App\Console\Commands;

use App\Services\Rollup\PolicyRollupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PolicyRollupReview extends Command
{
    protected $signature = 'policy:rollup-review';

    protected $description = 'List additional/refund endorsements that may hold values copied from the original (read-only)';

    public function handle(PolicyRollupService $rollup): int
    {
        $found = [];
        $endorsements = DB::table('policies')->whereNull('deleted_at')
            ->whereIn('policy_type', ['additional_policy', 'refund_policy'])->orderBy('id')->get();
        foreach ($endorsements as $policy) {
            $base = $rollup->chain($policy)['base'];
            if ($base->id === $policy->id) {
                continue;
            }
            $original = PolicyRollupService::document($base)['data'];
            $data = PolicyRollupService::document($policy)['data'];
            foreach ($rollup->analysis((int) $policy->product_id)['fields'] as $info) {
                $key = $info['field_key'];
                $value = $data[$key] ?? null;
                if ($info['table_key'] === '' && $info['default_rule'] === 'add_deduct'
                    && is_numeric($value) && (float) $value != 0 && (string) $value === (string) ($original[$key] ?? '')) {
                    $found[] = [$policy->id, $policy->document_no, $policy->policy_type, trim($info['label']), $value];
                }
            }
        }
        $found
            ? $this->table(['Policy ID', 'Document No', 'Type', 'Field', 'Same value as original'], $found)
            : $this->info('No suspicious endorsements found.');

        return self::SUCCESS;
    }
}
