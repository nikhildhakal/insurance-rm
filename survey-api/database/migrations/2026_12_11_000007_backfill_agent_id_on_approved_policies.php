<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fill policies.agent_id for policies approved before the agent snapshot existed,
 * using the same rules as approval:
 *  - fresh / renewal (or no parent): the client's agent (only the current one is known)
 *  - endorsement / refund / cancellation: the parent policy's agent, else the client's
 */
return new class extends Migration
{
    private const RENEWAL = 'renewal_policy';

    public function up(): void
    {
        // 1. Policies that stand on their own take the client's agent.
        DB::table('policies as p')
            ->join('clients as c', 'c.id', '=', 'p.client_id')
            ->whereNotNull('p.verified_at')
            ->whereNull('p.agent_id')
            ->whereNotNull('c.agent_id')
            ->where(fn ($q) => $q->whereNull('p.parent_policy_id')->orWhere('p.policy_type', self::RENEWAL))
            ->update(['p.agent_id' => DB::raw('c.agent_id')]);

        // 2. Endorsements inherit from their parent; repeat for endorsement chains.
        for ($depth = 0; $depth < 20; $depth++) {
            $updated = DB::table('policies as p')
                ->join('policies as parent', 'parent.id', '=', 'p.parent_policy_id')
                ->whereNotNull('p.verified_at')
                ->whereNull('p.agent_id')
                ->whereNotNull('parent.agent_id')
                ->where(fn ($q) => $q->whereNull('p.policy_type')->orWhere('p.policy_type', '!=', self::RENEWAL))
                ->update(['p.agent_id' => DB::raw('parent.agent_id')]);

            if ($updated === 0) {
                break;
            }
        }

        // 3. Endorsements whose parent has no agent fall back to the client's, as approval does.
        DB::table('policies as p')
            ->join('clients as c', 'c.id', '=', 'p.client_id')
            ->whereNotNull('p.verified_at')
            ->whereNull('p.agent_id')
            ->whereNotNull('c.agent_id')
            ->update(['p.agent_id' => DB::raw('c.agent_id')]);
    }

    public function down(): void
    {
        // Backfilled values can't be told apart from approval snapshots; leave them.
    }
};
