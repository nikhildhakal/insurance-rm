<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Policy;
use App\Models\PolicyDocument;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Notifications\PolicyApprovalRequestedNotification;
use App\Notifications\PolicyRejectedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PolicyApprovalController extends Controller
{
    private function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    private function premium(object $policy): float
    {
        $summary = json_decode($policy->policy_summary ?? 'null', true) ?: [];
        return (float) ($summary['premium_total']['amount'] ?? $summary['total']['amount'] ?? 0);
    }

    private function assertPremiumSet(object $policy): void
    {
        $fresh = in_array($policy->policy_type ?? null, [null, '', Policy::POLICY_TYPE_FRESH], true);
        abort_if($fresh && $this->premium($policy) <= 0, 422, 'Premium cannot be 0 for a fresh policy. Calculate the premium before requesting approval or approving.');
    }

    private function findPolicy(int $id): object
    {
        return DB::table('policies')->where('id', $id)->whereNull('deleted_at')->firstOrFail();
    }

    public function request(Request $request, int $id)
    {
        $policy = $this->findPolicy($id);
        abort_if($policy->verified_at, 422, 'Policy is already approved.');
        $this->assertPremiumSet($policy);
        $user = $request->user();

        $existing = DB::table('policy_approval_requests')->where('policy_id', $id)->where('status', 'pending')->first();
        if ($existing) {
            return response()->json(['id' => $existing->id, 'message' => 'Approval request already pending.']);
        }

        $amount = $this->premium($policy);
        $requestId = DB::table('policy_approval_requests')->insertGetId([
            'policy_id' => $id,
            'requested_by' => $user->id,
            'premium_amount' => $amount,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        User::query()
            ->where(fn ($q) => $q->where('role', 'super_admin')->orWhereHas('roles', fn ($r) => $r->where('name', 'super_admin')))
            ->get()
            ->each->notify(new PolicyApprovalRequestedNotification($requestId, $user->name, (string) $policy->document_no, $amount));

        return response()->json(['id' => $requestId, 'message' => 'Approval request sent.'], 201);
    }

    public function approve(Request $request, int $id)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id']);
        $policy = $this->findPolicy($id);
        $user = $request->user();

        if (!$this->isSuperAdmin($user)) {
            abort_unless($user->can('policy approval'), 403, "You don't have permission to approve policies.");
        }

        return $this->doApprove($policy, $user, $data['client_id'] ?? null);
    }

    public function reject(Request $request, int $id)
    {
        $data = $request->validate(['remarks' => 'required|string|max:2000']);
        $policy = $this->findPolicy($id);
        $user = $request->user();
        abort_unless($this->isSuperAdmin($user) || $user->can('policy approval'), 403, "You don't have permission to reject policies.");
        abort_if($policy->verified_at || (int) ($policy->status ?? 0) === 1, 422, 'Approved policies cannot be rejected.');
        abort_if((int) ($policy->status ?? 0) === 2, 422, 'Policy is already rejected.');

        $now = now();
        $updated = DB::table('policies')->where('id', $id)
            ->whereNull('verified_at')
            ->where(function ($query) {
                $query->whereNull('status')->orWhere('status', 0);
            })
            ->update([
                'status' => 2,
                'rejection_remarks' => trim($data['remarks']),
                'rejected_by' => $request->user()->id,
                'rejected_at' => $now,
                'updated_at' => $now,
            ]);
        abort_unless($updated, 422, 'Policy status changed before it could be rejected.');

        $creator = User::find($policy->created_by);
        $creator?->notify(new PolicyRejectedNotification(
            $id,
            (string) ($policy->document_no ?: $policy->id),
            trim($data['remarks']),
        ));

        return response()->json(['message' => 'Policy rejected.', 'status' => 2]);
    }

    private function doApprove(object $policy, User $user, ?int $clientId)
    {
        abort_if($policy->verified_at, 422, 'Policy is already approved.');
        $this->assertPremiumSet($policy);
        $clientId = $policy->client_id ?: $clientId;
        if (!$clientId) {
            return response()->json(['message' => 'Select a client before approving.', 'code' => 'client_required'], 422);
        }

        $controller = app(PolicyController::class);
        $fiscalYearId = (int) $policy->fiscal_year_id;
        $numberingData = [
            'client_id' => $clientId,
            'department_id' => $policy->department_id,
            'product_id' => $policy->product_id,
            'branch_id' => $policy->branch_id,
            'policy_type' => $policy->policy_type ?? null,
        ];

        DB::transaction(function () use ($policy, $user, $clientId, $controller, $numberingData, $fiscalYearId) {
            $parentPolicyNumber = null;
            $parentAgentId = null;
            if ($policy->parent_policy_id && $policy->policy_type !== Policy::POLICY_TYPE_RENEWAL) {
                $parent = DB::table('policies')
                    ->where('id', $policy->parent_policy_id)
                    ->lockForUpdate()
                    ->first();
                $parentPolicyNumber = trim((string) ($parent->policy_number ?? ''));
                $parentAgentId = $parent->agent_id ?? null;
                if ($parentPolicyNumber === '') {
                    throw ValidationException::withMessages([
                        'policy_number' => 'The parent policy must have a policy number before this policy can be approved.',
                    ]);
                }
            }

            $policyNumber = $parentPolicyNumber !== null
                ? $parentPolicyNumber
                : ($policy->policy_number ?: $controller->generatePolicyNumber($numberingData, $fiscalYearId));

            $policyData = json_decode($policy->policy_data, true) ?: [];
            if (!$policy->client_id) {
                $client = Client::with(['kycDetail.occupation', 'kycDetail.localLevel', 'kycDetail.district'])->findOrFail($clientId);
                $policyData = array_merge($policyData, $controller->resolvePolicyClientData($client));
            }

            // Agent snapshot for commission: endorsements keep the original policy's agent so
            // refunds claw back from whoever earned it; otherwise the agent user picked on the policy.
            $agency = $policyData['agency'] ?? null;
            $ownAgentId = is_numeric($agency) && DB::table('users')->where('id', (int) $agency)->exists()
                ? (int) $agency
                : null;
            $agentId = $parentAgentId ?? $ownAgentId;

            DB::table('policies')->where('id', $policy->id)->update([
                'client_id' => $clientId,
                'agent_id' => $agentId,
                'policy_number' => $policyNumber,
                'policy_data' => json_encode($policyData),
                'status' => 1,
                'rejection_remarks' => null,
                'verified_at' => now(),
                'approved_by' => $user->id,
                'approved_at' => now(),
                'updated_at' => now(),
            ]);
            PolicyDocument::where('policy_id', $policy->id)->update(['client_id' => $clientId, 'policy_number' => $policyNumber]);
            app(DocumentNumberService::class)->applyApprovalNumbers(DB::table('policies')->where('id', $policy->id)->first());
            DB::table('policy_approval_requests')->where('policy_id', $policy->id)->where('status', 'pending')->update([
                'status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now(), 'updated_at' => now(),
            ]);
        });

        $fresh = DB::table('policies')->where('id', $policy->id)->first();
        return response()->json(['message' => 'Policy approved.', 'policy_number' => $fresh->policy_number, 'client_id' => $fresh->client_id]);
    }

    private function baseQuery()
    {
        return DB::table('policy_approval_requests as r')
            ->join('policies as p', 'p.id', '=', 'r.policy_id')
            ->leftJoin('users as u', 'u.id', '=', 'r.requested_by')
            ->leftJoin('users as a', 'a.id', '=', 'r.approved_by')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('products as pr', 'pr.id', '=', 'p.product_id')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->select([
                'r.id', 'r.policy_id', 'r.status', 'r.premium_amount', 'r.created_at', 'r.approved_at',
                'u.name as requested_by_name', 'a.name as approved_by_name',
                'p.document_no', 'p.policy_number', 'p.client_id', 'p.department_id', 'p.product_id',
                'p.policy_period_from', 'p.policy_period_to',
                'c.c_name as client_name', 'c.c_phone as client_phone',
                'd.name as department_name', 'pr.product_name', 'b.branch_name_english as branch_name',
            ]);
    }

    public function index(Request $request)
    {
        abort_unless($this->isSuperAdmin($request->user()), 403);
        return response()->json(['data' => $this->baseQuery()->orderByDesc('r.id')->get()]);
    }

    public function show(Request $request, int $id)
    {
        abort_unless($this->isSuperAdmin($request->user()), 403);
        $row = $this->baseQuery()->where('r.id', $id)->first();
        abort_unless($row, 404);
        $policy = DB::table('policies')->where('id', $row->policy_id)->first();
        $row->policy_summary = json_decode($policy->policy_summary ?? 'null', true);
        $row->risk_premium = json_decode($policy->risk_premium ?? 'null', true);
        return response()->json($row);
    }

    public function approveRequest(Request $request, int $id)
    {
        $user = $request->user();
        abort_unless($this->isSuperAdmin($user), 403);
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id']);
        $req = DB::table('policy_approval_requests')->where('id', $id)->firstOrFail();
        return $this->doApprove($this->findPolicy($req->policy_id), $user, $data['client_id'] ?? null);
    }
}
