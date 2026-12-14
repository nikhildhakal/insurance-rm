<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The agent a policy uses is the agent *user* picked on the policy form
 * (policy_data.agency), not the unused agents table. Point the snapshot there and
 * fill it for approved policies: endorsements take their parent's agent (else their
 * own), fresh / renewal policies take their own agency.
 */
return new class extends Migration
{
    private const RENEWAL = 'renewal_policy';

    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropForeign(['agent_id']);
        });
        // Values pointed at agents rows; they mean nothing as user ids.
        DB::table('policies')->whereNotNull('agent_id')->update(['agent_id' => null]);
        Schema::table('policies', function (Blueprint $table) {
            $table->foreign('agent_id')->references('id')->on('users')->nullOnDelete();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropForeign(['agent_id']);
        });
        DB::table('policies')->whereNotNull('agent_id')->update(['agent_id' => null]);
        Schema::table('policies', function (Blueprint $table) {
            $table->foreign('agent_id')->references('id')->on('agents')->nullOnDelete();
        });
    }

    private function backfill(): void
    {
        $userIds = DB::table('users')->pluck('id')->flip();
        $policies = DB::table('policies')
            ->whereNotNull('verified_at')
            ->orderBy('id')
            ->get(['id', 'parent_policy_id', 'policy_type', 'policy_data'])
            ->keyBy('id');

        $agentOf = [];
        $resolve = function (int $id) use (&$resolve, &$agentOf, $policies, $userIds): ?int {
            if (array_key_exists($id, $agentOf)) {
                return $agentOf[$id];
            }
            $agentOf[$id] = null; // guards against parent loops
            $policy = $policies->get($id);
            if (!$policy) {
                return null;
            }

            $agency = data_get(json_decode((string) $policy->policy_data, true), 'agency');
            $own = is_numeric($agency) && $userIds->has((int) $agency) ? (int) $agency : null;
            $inherits = $policy->parent_policy_id && $policy->policy_type !== self::RENEWAL;

            return $agentOf[$id] = ($inherits ? $resolve((int) $policy->parent_policy_id) : null) ?? $own;
        };

        foreach ($policies->keys() as $id) {
            if ($agentId = $resolve($id)) {
                DB::table('policies')->where('id', $id)->update(['agent_id' => $agentId]);
            }
        }
    }
};
