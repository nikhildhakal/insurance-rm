<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Client;
use App\Models\ClaimStatus;
use App\Models\UploadedDocument;
use App\Models\ReportForward;
use App\Models\PolicyDetail;
use App\Services\PaginationService;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function currentReport(Request $request)
    {
        $user = auth()->user();
        $userId = $user?->id;
        $role = strtolower((string) ($user?->role ?? ''));
        $privilegedRoles = ['super_admin', 'admin', 'branch_office'];

        if ($user && method_exists($user, 'hasAnyRole')) {
            $canSeeUnassigned = $user->hasAnyRole($privilegedRoles);
        } else {
            $canSeeUnassigned = in_array($role, $privilegedRoles, true);
        }

        $isSuperAdmin = in_array($role, ['super_admin', 'admin'], true)
            || ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'admin']));
        $isAdminOrBranchOffice = in_array($role, ['admin', 'branch_office'], true) || ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['admin', 'branch_office']));

        // Show submitted reports in the receiver's inbox until they are forwarded onward:
        // - unforwarded submitted reports are visible to admin/super_admin/branch_office, OR
        // - reports whose latest forward is assigned to the logged-in user are visible to that user.
        $latestForwardByClaim = ReportForward::query()
            ->selectRaw('claim_id, MAX(id) as latest_id')
            ->whereNotNull('claim_id')
            ->groupBy('claim_id');

        $latestForwardedClaimIds = ReportForward::query()
            ->joinSub($latestForwardByClaim, 'lrf', function ($join) {
                $join->on('lrf.latest_id', '=', 'report_forwards.id');
            })
            ->whereNotNull('report_forwards.claim_id')
            ->pluck('report_forwards.claim_id')
            ->unique()
            ->values()
            ->toArray();

        $assignedClaimIds = ReportForward::query()
            ->joinSub($latestForwardByClaim, 'lrf', function ($join) {
                $join->on('lrf.latest_id', '=', 'report_forwards.id');
            })
            ->whereNotNull('report_forwards.claim_id')
            ->where('report_forwards.assigned_to', $userId)
            ->pluck('report_forwards.claim_id')
            ->unique()
            ->values()
            ->toArray();

        $claimsQuery = Claim::query()
            ->select('claims.*')
            ->join('claim_statuses as cs', 'cs.claim_id', '=', 'claims.id')
            ->where(function ($q) {
                // Include reports that are submitted OR have been reverted to surveyor
                $q->where('cs.report_submitted', 1)->orWhereNotNull('cs.reverted_at');
            })
            ->where(function ($q) {
                $q->whereNull('cs.claim_approved')
                    ->orWhere('cs.claim_approved', 0);
            });

        if ($isSuperAdmin || $isAdminOrBranchOffice) {
            $claimsQuery->where(function ($q) use ($latestForwardedClaimIds, $assignedClaimIds) {
                if (!empty($latestForwardedClaimIds)) {
                    $q->whereNotIn('claims.id', $latestForwardedClaimIds);
                }

                if (!empty($assignedClaimIds)) {
                    $q->orWhereIn('claims.id', $assignedClaimIds);
                }
            });
        } else {
            $claimsQuery->whereIn('claims.id', $assignedClaimIds ?: [-1]);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $like = "%{$search}%";
            $claimsQuery->where(function ($q) use ($like) {
                $q->where('claims.id', 'like', $like)
                    ->orWhere('claims.claim_no', 'like', $like)
                    ->orWhere('claims.insurer', 'like', $like)
                    ->orWhereHas('client', function ($cq) use ($like) {
                        $cq->where('c_name', 'like', $like)
                            ->orWhere('c_phone', 'like', $like)
                            ->orWhereHas('surveyor', function ($sq) use ($like) {
                                $sq->where('name', 'like', $like);
                            });
                    })
                    ->orWhereHas('damageType', function ($dq) use ($like) {
                        $dq->where('display_name', 'like', $like)
                            ->orWhere('name', 'like', $like);
                    })
                    ->orWhereHas('policyDetail', function ($pq) use ($like) {
                        $pq->where('policy_no', 'like', $like);
                    });
            });
        }

        // Filter by client_id if provided (for notification filtering)
        $clientId = $request->query('client_id');
        if ($clientId) {
            $claimsQuery->where('claims.client_id', (int) $clientId);
        }

        $perPage = max(1, (int) $request->query('per_page', 20));
        $unviewedReportClaimIds = $user->unreadNotifications()
            ->where('data->type', 'report_submitted')
            ->get(['data'])
            ->map(fn ($notification) => (int) ($notification->data['claim_id'] ?? 0))
            ->filter()
            ->unique()
            ->values();
        $unviewedForwardedClaimIds = $user->unreadNotifications()
            ->where('data->type', 'report_forwarded')
            ->get(['data'])
            ->map(fn ($notification) => (int) ($notification->data['claim_id'] ?? 0))
            ->filter()
            ->unique()
            ->values();

        $claims = $claimsQuery
            ->with(['client.surveyor', 'damageType', 'status'])
            // Order by submission or revert date so active cases stay at top
            ->orderByRaw('COALESCE(cs.report_submitted_at, cs.reverted_at) DESC')
            ->orderByDesc('claims.id')
            ->paginate($perPage)
            ->withQueryString();

        $claims->setCollection($claims->getCollection()->map(function ($claim) use ($unviewedReportClaimIds, $unviewedForwardedClaimIds) {
            $client = $claim->client;
            $status = $claim->status;
            $policy = $claim ? PolicyDetail::where('claim_id', $claim->id)->latest('id')->first() : null;

            return [
                'claim_id'    => $claim->id,
                '__unviewed_report' => $unviewedReportClaimIds->contains((int) $claim->id),
                '__unviewed_forwarded_report' => $unviewedForwardedClaimIds->contains((int) $claim->id),
                'client_name' => $client?->c_name,
                'surveyor'    => $client?->surveyor?->name,
                'phone'       => $client?->c_phone,
                'c_address'   => $client?->c_address,
                'policy_no'   => $policy?->policy_no,
                'claim_no'    => $claim?->claim_no,
                'reg_date'    => ($status?->claim_registration_at ? \Carbon\Carbon::parse($status->claim_registration_at)->toDateString() : null)
                    ?? ($status?->report_submitted_at ? \Carbon\Carbon::parse($status->report_submitted_at)->toDateString() : null)
                    ?? ($claim?->created_at ? \Carbon\Carbon::parse($claim->created_at)->toDateString() : null),
                'insurer'     => $claim?->insurer,
                'damage'      => $claim?->damageType?->display_name ?? $claim?->damageType?->name,
                'claim_status' => $status?->claim_settlement ? 1 : 0,
                'claim_status_detail' => [
                    'claim_registration' => (bool) ($status?->claim_registration ?? false),
                    'claim_registration_at' => $status?->claim_registration_at ? \Carbon\Carbon::parse($status->claim_registration_at)->toDateString() : null,
                    'survey_deputation' => (bool) ($status?->survey_deputation ?? false),
                    'survey_deputation_at' => $status?->survey_deputation_at ? \Carbon\Carbon::parse($status->survey_deputation_at)->toDateString() : null,
                    'report_submitted' => (bool) ($status?->report_submitted ?? false),
                    'report_submitted_at' => $status?->report_submitted_at ? \Carbon\Carbon::parse($status->report_submitted_at)->toDateString() : null,
                    'report_checked' => (bool) ($status?->report_checked ?? false),
                    'report_checked_at' => $status?->report_checked_at ? \Carbon\Carbon::parse($status->report_checked_at)->toDateString() : null,
                    'claim_approved' => (bool) ($status?->claim_approved ?? false),
                    'claim_approved_at' => $status?->claim_approved_at ? \Carbon\Carbon::parse($status->claim_approved_at)->toDateString() : null,
                    'dv_sent_to_client' => (bool) ($status?->dv_sent_to_client ?? false),
                    'dv_sent_to_client_at' => $status?->dv_sent_to_client_at ? \Carbon\Carbon::parse($status->dv_sent_to_client_at)->toDateString() : null,
                    'dv_signed_from_client' => (bool) ($status?->dv_signed_from_client ?? false),
                    'dv_signed_from_client_at' => $status?->dv_signed_from_client_at ? \Carbon\Carbon::parse($status->dv_signed_from_client_at)->toDateString() : null,
                    'forward_to_account' => (bool) ($status?->forward_to_account ?? false),
                    'forward_to_account_at' => $status?->forward_to_account_at ? \Carbon\Carbon::parse($status->forward_to_account_at)->toDateString() : null,
                    'claim_settlement' => (bool) ($status?->claim_settlement ?? false),
                    'claim_settlement_at' => $status?->claim_settlement_at ? \Carbon\Carbon::parse($status->claim_settlement_at)->toDateString() : null,
                ],
            ];
        }));

        return response()->json($claims);
    }

    public function dvCases(Request $request)
    {
        return $this->forwardedReports($request);
    }

    public function claimStatusNew()
    {
        $claims = Claim::query()
            ->with(['client.surveyor', 'status', 'damageType'])
            ->orderByDesc('id')
            ->get();

        $data = $claims->map(function ($claim) {
            $client = $claim->client;

            // ✅ Explicitly load status if not loaded
            $status = $claim->relationLoaded('status') ? $claim->status : $claim->status()->first();

            $policy = PolicyDetail::where('claim_id', $claim->id)->latest('id')->first();

            return [
                'claim_id' => $claim->id,
                'client_id' => $claim->client_id,
                'client_name' => $client?->c_name,
                'surveyor' => $client?->surveyor?->name,
                'phone' => $client?->c_phone,
                'c_address' => $client?->c_address,
                'policy_no' => $policy?->policy_no,
                'claim_no' => $claim?->claim_no,
                'reg_date' => $claim->created_at?->toDateString(),
                'claim_created_at' => $claim->created_at?->toIso8601String(),
                'insurer' => $claim->insurer,
                'damage' => $claim->damageType?->display_name ?? $claim->damageType?->name,
                'claim_status_detail' => [
                    'claim_registration' => (bool) ($status?->claim_registration ?? false),
                    'claim_registration_at' => $status?->claim_registration_at ? \Carbon\Carbon::parse($status->claim_registration_at)->toIso8601String() : null,
                    'survey_deputation' => (bool) ($status?->survey_deputation ?? false),
                    'survey_deputation_at' => $status?->survey_deputation_at ? \Carbon\Carbon::parse($status->survey_deputation_at)->toIso8601String() : null,
                    'report_submitted' => (bool) ($status?->report_submitted ?? false),
                    'report_submitted_at' => $status?->report_submitted_at ? \Carbon\Carbon::parse($status->report_submitted_at)->toIso8601String() : null,
                    'report_checked' => (bool) ($status?->report_checked ?? false),
                    'report_checked_at' => $status?->report_checked_at ? \Carbon\Carbon::parse($status->report_checked_at)->toIso8601String() : null,
                    'claim_approved' => (bool) ($status?->claim_approved ?? false),
                    'claim_approved_at' => $status?->claim_approved_at ? \Carbon\Carbon::parse($status->claim_approved_at)->toIso8601String() : null,
                    'approve_remark' => $status?->approve_remark,
                    'dv_sent_to_client' => (bool) ($status?->dv_sent_to_client ?? false),
                    'dv_sent_to_client_at' => $status?->dv_sent_to_client_at ? \Carbon\Carbon::parse($status->dv_sent_to_client_at)->toIso8601String() : null,
                    'dv_signed_from_client' => (bool) ($status?->dv_signed_from_client ?? false),
                    'dv_signed_from_client_at' => $status?->dv_signed_from_client_at ? \Carbon\Carbon::parse($status->dv_signed_from_client_at)->toIso8601String() : null,
                    'forward_to_account' => (bool) ($status?->forward_to_account ?? false),
                    'forward_to_account_at' => $status?->forward_to_account_at ? \Carbon\Carbon::parse($status->forward_to_account_at)->toIso8601String() : null,
                    'claim_settlement' => (bool) ($status?->claim_settlement ?? false),
                    'claim_settlement_at' => $status?->claim_settlement_at ? \Carbon\Carbon::parse($status->claim_settlement_at)->toIso8601String() : null,
                    'reverted_at' => $status?->reverted_at ? \Carbon\Carbon::parse($status->reverted_at)->toIso8601String() : null,
                ],
            ];
        });

        return response()->json($data);
    }

    public function forwardedReports(Request $request)
    {
        $user = auth()->user();
        $approvalLimit = (float) ($user->approval_limit ?? 0);
        $userId = $user?->id;
        $role = strtolower((string) ($user?->role ?? ''));
        $isSuperAdmin = in_array($role, ['super_admin', 'admin'], true)
            || ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'admin']));

        // Get claim IDs that are approved (to exclude from forwarded reports)
        $approvedClaimIds = Claim::query()
            ->select('claims.id')
            ->join('claim_statuses as cs', 'cs.claim_id', '=', 'claims.id')
            ->where('cs.claim_approved', 1)
            ->whereNotNull('cs.claim_approved_at')
            ->pluck('claims.id')
            ->unique()
            ->values()
            ->toArray();

        // Get the latest forward for each claim
        $latestForwardByClaim = ReportForward::query()
            ->selectRaw('claim_id, MAX(id) as latest_id')
            ->whereNotNull('claim_id')
            ->groupBy('claim_id');

        $query = ReportForward::with([
            'client.surveyor',
            'claim.damageType',
            'claim.status',
            'claim.lossAssessmentSummary',
            'assignedUser',
        ])
            ->joinSub($latestForwardByClaim, 'lrf', function ($join) {
                $join->on('lrf.latest_id', '=', 'report_forwards.id');
            })
            ->whereNotNull('report_forwards.claim_id')
            ->whereNotNull('report_forwards.forwarded_by')
            ->whereHas('claim.status', function ($sq) {
                $sq->where(function ($q) {
                    $q->whereNull('claim_approved')
                        ->orWhere('claim_approved', 0);
                });
            });

        // Exclude approved claims from forwarded reports
        if (!empty($approvedClaimIds)) {
            $query->whereNotIn('report_forwards.claim_id', $approvedClaimIds);
        }

        if (!$isSuperAdmin) {
            $query->where(function ($q) {
                $q->whereNull('report_forwards.status')
                    ->orWhereRaw('LOWER(report_forwards.status) NOT LIKE ?', ['%finance%']);
            });
        }

        // Admin and super admin see all forwarded reports.
        // Other users only see reports they forwarded.
        if (!$isSuperAdmin) {
            $query->where('report_forwards.forwarded_by', $userId);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('report_forwards.status', 'like', $like)
                    ->orWhereHas('client', function ($cq) use ($like) {
                        $cq->where('c_name', 'like', $like)
                            ->orWhere('c_phone', 'like', $like)
                            ->orWhereHas('surveyor', function ($sq) use ($like) {
                                $sq->where('name', 'like', $like);
                            });
                    })
                    ->orWhereHas('claim', function ($clq) use ($like) {
                        $clq->where('claim_no', 'like', $like)
                            ->orWhere('insurer', 'like', $like)
                            ->orWhereHas('damageType', function ($dq) use ($like) {
                                $dq->where('display_name', 'like', $like)
                                    ->orWhere('name', 'like', $like);
                            })
                            ->orWhereHas('policyDetail', function ($pq) use ($like) {
                                $pq->where('policy_no', 'like', $like);
                            });
                    })
                    ->orWhereHas('assignedUser', function ($uq) use ($like) {
                        $uq->where('name', 'like', $like)
                            ->orWhere('role', 'like', $like);
                    });
            });
        }

        // Filter by client_id if provided (for notification filtering)
        $clientId = $request->query('client_id');
        if ($clientId) {
            $query->where('report_forwards.client_id', (int) $clientId);
        }

        $unviewedForwardedClaimIds = $user->unreadNotifications()
            ->where('data->type', 'report_forwarded')
            ->get(['data'])
            ->map(fn ($notification) => (int) ($notification->data['claim_id'] ?? 0))
            ->filter()
            ->unique()
            ->values();

        $data = (new PaginationService())->paginate($query->latest('report_forwards.id'), 20);

        $data->setCollection($data->getCollection()->map(function ($forward) use ($approvalLimit, $unviewedForwardedClaimIds) {
            $client = $forward->client;
            $claim = $forward->claim;
            $status = $claim?->status;
            $policy = $claim ? PolicyDetail::where('claim_id', $claim->id)->latest('id')->first() : null;

            // Get total assessed amount from loss assessment summary
            $totalAssessed = (float) ($claim?->total_assessed ?? 0);

            // ✅ can_approve is true if approval_limit >= total_assessed
            $canApprove = $approvalLimit >= $totalAssessed;

            return [
                'claim_id'    => $claim?->id,
                '__unviewed_forwarded_report' => $claim ? $unviewedForwardedClaimIds->contains((int) $claim->id) : false,
                'client_name' => $client?->c_name,
                'surveyor'    => $client?->surveyor?->name,
                'phone'       => $client?->c_phone,
                'c_address'   => $client?->c_address,
                'policy_no'   => $policy?->policy_no,
                'claim_no'    => $claim?->claim_no,
                'reg_date'    => ($status?->claim_registration_at ? \Carbon\Carbon::parse($status->claim_registration_at)->toDateString() : null)
                    ?? ($status?->report_submitted_at ? \Carbon\Carbon::parse($status->report_submitted_at)->toDateString() : null)
                    ?? ($claim?->created_at ? \Carbon\Carbon::parse($claim->created_at)->toDateString() : null),
                'insurer'     => $claim?->insurer,
                'damage'      => $claim?->damageType?->display_name ?? $claim?->damageType?->name,
                'forwarded_to' => $forward->assignedUser
                    ? ($forward->assignedUser->name . ' - ' . $forward->assignedUser->role)
                    : null,
                'status'      => $forward->status,
                'claim_status' => $status?->claim_settlement ? 1 : 0,
                'total_assessed' => $totalAssessed,
                'can_approve' => $canApprove, // ✅ true/false boolean
                'claim_status_detail' => [
                    'claim_registration' => (bool) ($status?->claim_registration ?? false),
                    'claim_registration_at' => $status?->claim_registration_at ? \Carbon\Carbon::parse($status->claim_registration_at)->toDateString() : null,
                    'survey_deputation' => (bool) ($status?->survey_deputation ?? false),
                    'survey_deputation_at' => $status?->survey_deputation_at ? \Carbon\Carbon::parse($status->survey_deputation_at)->toDateString() : null,
                    'report_submitted' => (bool) ($status?->report_submitted ?? false),
                    'report_submitted_at' => $status?->report_submitted_at ? \Carbon\Carbon::parse($status->report_submitted_at)->toDateString() : null,
                    'report_checked' => (bool) ($status?->report_checked ?? false),
                    'report_checked_at' => $status?->report_checked_at ? \Carbon\Carbon::parse($status->report_checked_at)->toDateString() : null,
                    'claim_approved' => (bool) ($status?->claim_approved ?? false),
                    'claim_approved_at' => $status?->claim_approved_at ? \Carbon\Carbon::parse($status->claim_approved_at)->toDateString() : null,
                    'dv_sent_to_client' => (bool) ($status?->dv_sent_to_client ?? false),
                    'dv_sent_to_client_at' => $status?->dv_sent_to_client_at ? \Carbon\Carbon::parse($status->dv_sent_to_client_at)->toDateString() : null,
                    'dv_signed_from_client' => (bool) ($status?->dv_signed_from_client ?? false),
                    'dv_signed_from_client_at' => $status?->dv_signed_from_client_at ? \Carbon\Carbon::parse($status->dv_signed_from_client_at)->toDateString() : null,
                    'forward_to_account' => (bool) ($status?->forward_to_account ?? false),
                    'forward_to_account_at' => $status?->forward_to_account_at ? \Carbon\Carbon::parse($status->forward_to_account_at)->toDateString() : null,
                    'claim_settlement' => (bool) ($status?->claim_settlement ?? false),
                    'claim_settlement_at' => $status?->claim_settlement_at ? \Carbon\Carbon::parse($status->claim_settlement_at)->toDateString() : null,
                ],
            ];
        }));

        return response()->json($data);
    }
}
