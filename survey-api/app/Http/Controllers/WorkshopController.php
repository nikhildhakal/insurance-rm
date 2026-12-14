<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workshop;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkshopController extends Controller
{
    public function index(Request $request)
    {
        $query = Workshop::query()->orderBy('name');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        return response()->json([
            'data' => $query->get(['id', 'name', 'type', 'location']),
        ]);
    }

    public function getTopWorkshops(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;
        $limit = (int) $request->query('limit', 10);

        $latestSubmittedClaims = DB::table('claims as c')
            ->join('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
            ->select([
                'c.client_id',
                DB::raw('MAX(c.id) as id'),
            ])
            ->where('cs.report_submitted', 1)
            ->groupBy('c.client_id');

        $caseWorkshopSubquery = DB::table('deputation_quotation_entries as dqe')
            ->join('deputation_quotations as dq', 'dq.id', '=', 'dqe.deputation_quotation_id')
            ->joinSub($latestSubmittedClaims, 'lc', function ($join) {
                // latestSubmittedClaims provides the latest claim id per client as `id`.
                // Join that latest claim id to deputation_quotations.claim_id
                $join->on('lc.id', '=', 'dq.claim_id');
            })
            ->join('claims as c', 'c.id', '=', 'lc.id')
            ->leftJoin('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
            ->whereNotNull('dqe.workshop_id')
            ->when($fromDate, fn($q) => $q->whereDate('dq.deputation_date', '>=', $fromDate->toDateString()))
            ->when($toDate, fn($q) => $q->whereDate('dq.deputation_date', '<=', $toDate->toDateString()))
            ->distinct()
            ->select([
                'dqe.workshop_id',
                DB::raw('c.id as claim_id'),
                DB::raw(
                    'CASE WHEN ' .
                        'COALESCE(cs.claim_registration, 0) = 1 AND ' .
                        'COALESCE(cs.survey_deputation, 0) = 1 AND ' .
                        'COALESCE(cs.report_submitted, 0) = 1 AND ' .
                        'COALESCE(cs.report_checked, 0) = 1 AND ' .
                        'COALESCE(cs.claim_approved, 0) = 1 AND ' .
                        'COALESCE(cs.dv_sent_to_client, 0) = 1 AND ' .
                        'COALESCE(cs.dv_signed_from_client, 0) = 1 AND ' .
                        'COALESCE(cs.forward_to_account, 0) = 1 AND ' .
                        'COALESCE(cs.claim_settlement, 0) = 1 ' .
                        'THEN 1 ELSE 0 END as handled_flag'
                ),
            ]);

        $workshopCounts = DB::query()
            ->fromSub($caseWorkshopSubquery, 'x')
            ->select([
                'workshop_id',
                DB::raw('SUM(CASE WHEN handled_flag = 1 THEN 1 ELSE 0 END) as handled'),
                DB::raw('SUM(CASE WHEN handled_flag = 1 THEN 0 ELSE 1 END) as ongoing'),
            ])
            ->groupBy('workshop_id');

        $workshops = Workshop::query()
            ->leftJoinSub($workshopCounts, 'wc', function ($join) {
                $join->on('wc.workshop_id', '=', 'workshops.id');
            })
            ->select([
                'workshops.id',
                'workshops.name',
                DB::raw('COALESCE(wc.handled, 0) as handled'),
                DB::raw('COALESCE(wc.ongoing, 0) as ongoing'),
            ])
            ->when($fromDate || $toDate, function ($query) {
                $query->whereRaw('(COALESCE(wc.handled, 0) + COALESCE(wc.ongoing, 0)) > 0');
            })
            ->get()
            ->map(function ($workshop) {
                $handled = (int) ($workshop->handled ?? 0);
                $ongoing = (int) ($workshop->ongoing ?? 0);

                $avgFairness = \App\Models\SurveyorWorkshopRate::where('workshop_id', $workshop->id)
                    ->avg('workshop_fairness') ?? 0;

                $score = ($handled + $ongoing) > 0 ? round(($avgFairness / 100) * 100, 1) : 0;

                return [
                    'workshop' => $workshop->name,
                    'handled' => $handled,
                    'ongoing' => $ongoing,
                    'score' => $score . '%',
                ];
            })
            ->sortByDesc('handled');

        if ($limit > 0) {
            $workshops = $workshops->take($limit);
        }

        $workshops = $workshops->values();

        return response()->json([
            'data' => $workshops,
        ]);
    }

    public function getTopSurveyors(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;
        $limit = (int) $request->query('limit', 10);

        $surveyors = User::query()
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['surveyor', 'in_house_surveyor']))
            ->select('id', 'name')
            ->withCount([
                'assignedClaims as handled' => function ($query) use ($fromDate, $toDate) {
                    $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted', 1))
                        ->whereHas('status', function ($statusQuery) {
                            $statusQuery->where('claim_settlement', 1);
                        });
                    if ($fromDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '>=', $fromDate));
                    }
                    if ($toDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '<=', $toDate));
                    }
                },
                'assignedClaims as ongoing' => function ($query) use ($fromDate, $toDate) {
                    $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted', 1))
                        ->whereDoesntHave('status', function ($statusQuery) {
                            $statusQuery->where('claim_settlement', 1);
                        });
                    if ($fromDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '>=', $fromDate));
                    }
                    if ($toDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '<=', $toDate));
                    }
                },
            ])
            ->get()
            ->map(function ($surveyor) {
                $handled = (int) ($surveyor->handled ?? 0);
                $ongoing = (int) ($surveyor->ongoing ?? 0);
                $total = $handled + $ongoing;
                $score = $total > 0 ? round(($handled / $total) * 100, 1) : 0;

                return [
                    'surveyor' => $surveyor->name,
                    'handled'  => $handled,
                    'ongoing'  => $ongoing,
                    'score'    => $score . '%',
                    'score_value' => $score,
                ];
            })
            ->sortByDesc(fn($surveyor) => ($surveyor['score_value'] * 1000000) + ($surveyor['handled'] * 1000) + $surveyor['ongoing'])
            ->map(function ($surveyor) {
                unset($surveyor['score_value']);
                return $surveyor;
            });

        if ($limit > 0) {
            $surveyors = $surveyors->take($limit);
        }

        $surveyors = $surveyors->values();

        return response()->json([
            'data' => $surveyors,
        ]);
    }

    public function getNoClaimSurveyorSummary(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;
        $limit = (int) $request->query('limit', 10);
        $noClaimSubTypeIds = DB::table('claim_sub_types')
            ->whereIn('name', ['no_claim', 'no_claims'])
            ->pluck('id')
            ->toArray();

        $surveyors = User::query()
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['surveyor', 'in_house_surveyor']))
            ->select('id', 'name')
            ->withCount([
                'assignedClaims as handled' => function ($query) use ($fromDate, $toDate) {
                    $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted', 1))
                        ->whereHas('status', function ($statusQuery) {
                            $statusQuery->where('claim_settlement', 1);
                        });
                    if ($fromDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '>=', $fromDate));
                    }
                    if ($toDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '<=', $toDate));
                    }
                },
                'assignedClaims as ongoing' => function ($query) use ($fromDate, $toDate) {
                    $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted', 1))
                        ->whereDoesntHave('status', function ($statusQuery) {
                            $statusQuery->where('claim_settlement', 1);
                        });
                    if ($fromDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '>=', $fromDate));
                    }
                    if ($toDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '<=', $toDate));
                    }
                },
                'assignedClaims as noclaim' => function ($query) use ($fromDate, $toDate, $noClaimSubTypeIds) {
                    if (empty($noClaimSubTypeIds)) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereIn('claim_sub_type_id', $noClaimSubTypeIds);
                    }
                    if ($fromDate) {
                        $query->where('claims.created_at', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $query->where('claims.created_at', '<=', $toDate);
                    }
                },
            ])
            ->get()
            ->map(function ($surveyor) {
                return [
                    'surveyor' => $surveyor->name,
                    'ongoing' => (int) ($surveyor->ongoing ?? 0),
                    'handled' => (int) ($surveyor->handled ?? 0),
                    'noclaim' => (int) ($surveyor->noclaim ?? 0),
                ];
            })
            ->sortByDesc(fn($row) => ($row['noclaim'] * 1000000) + ($row['handled'] * 1000) + $row['ongoing']);

        if ($limit > 0) {
            $surveyors = $surveyors->take($limit);
        }

        $surveyors = $surveyors->values();

        return response()->json([
            'data' => $surveyors,
        ]);
    }

    public function getTopClaimStatusUsers(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;
        $limit = (int) $request->query('limit', 10);

        // Target roles for new report_forwards logic
        $targetRoles = ['accountant', 'checker', 'branch_office', 'verifier', 'approver', 'admin', 'in_house_surveyor'];

        // Get target role user IDs
        $targetUserIds = User::query()
            ->whereHas('roles', function ($q) use ($targetRoles) {
                $q->whereIn('name', $targetRoles);
            })
            ->pluck('id')
            ->toArray();

        // Get non-surveyor user IDs (for old logic)
        $nonSurveyorUserIds = User::query()
            ->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'surveyor');
            })
            ->pluck('id')
            ->toArray();

        // ===== NEW LOGIC: Use report_forwards for the 5 target roles =====
        // Get the latest forward for each claim
        $latestForwardByClaim = DB::table('report_forwards')
            ->select([
                'claim_id',
                DB::raw('MAX(id) as latest_id'),
            ])
            ->whereNotNull('claim_id')
            ->groupBy('claim_id');

        // Get all forwards to the target role users within date range
        $roleForwardsQuery = DB::table('report_forwards as rf')
            ->whereIn('rf.assigned_to', $targetUserIds)
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('rf.date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('rf.date', '<=', $toDate);
            })
            ->select([
                'rf.assigned_to as user_id',
                'rf.claim_id',
            ]);

        // Get claim status and latest forward info to determine if handled or ongoing
        $claimUserSubqueryNew = DB::table(DB::raw("({$roleForwardsQuery->toSql()}) as rf"))
            ->mergeBindings($roleForwardsQuery)
            ->join('claims as c', 'c.id', '=', 'rf.claim_id')
            ->leftJoinSub($latestForwardByClaim, 'lrf', function ($join) {
                $join->on('lrf.claim_id', '=', 'c.id');
            })
            ->leftJoin('report_forwards as rf_latest', 'rf_latest.id', '=', 'lrf.latest_id')
            ->distinct()
            ->select([
                'rf.user_id',
                DB::raw('c.id as claim_id'),
                DB::raw('CASE WHEN rf_latest.assigned_to IS NOT NULL AND rf_latest.assigned_to != rf.user_id THEN 1 ELSE 0 END as handled'),
            ]);

        $userCountsNew = DB::query()
            ->fromSub($claimUserSubqueryNew, 'x')
            ->select([
                'user_id',
                DB::raw('SUM(CASE WHEN handled = 1 THEN 1 ELSE 0 END) as handled'),
                DB::raw('SUM(CASE WHEN handled = 1 THEN 0 ELSE 1 END) as ongoing'),
            ])
            ->groupBy('user_id');

        // ===== ORIGINAL LOGIC: Use claim_submit_revert_logs for other non-surveyor roles =====
        // Latest action per claim (submit/revert)
        $latestLogByClaim = DB::table('claim_submit_revert_logs')
            ->select([
                'claim_id as latest_claim_id',
                DB::raw('MAX(id) as id'),
            ])
            ->groupBy('claim_id');

        $claimUserSubqueryOld = DB::table('claim_submit_revert_logs as l')
            ->joinSub($latestLogByClaim, 'mx', function ($join) {
                $join->on('mx.id', '=', 'l.id');
            })
            ->join('claims as c', 'c.id', '=', 'l.claim_id')
            ->leftJoin('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
            ->whereNotNull('l.submitted_by')
            ->whereNotIn('l.submitted_by', $targetUserIds) // Exclude target roles
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where(function ($t) use ($fromDate) {
                    $t->where('l.submitted_at', '>=', $fromDate)
                        ->orWhere('l.reverted_at', '>=', $fromDate);
                });
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where(function ($t) use ($toDate) {
                    $t->where('l.submitted_at', '<=', $toDate)
                        ->orWhere('l.reverted_at', '<=', $toDate);
                });
            })
            ->distinct()
            ->select([
                'l.submitted_by as user_id',
                DB::raw('c.id as claim_id'),
                DB::raw('CASE WHEN COALESCE(cs.claim_settlement, 0) = 1 THEN 1 ELSE 0 END as settled'),
            ]);

        $userCountsOld = DB::query()
            ->fromSub($claimUserSubqueryOld, 'x')
            ->select([
                'user_id',
                DB::raw('SUM(CASE WHEN settled = 1 THEN 1 ELSE 0 END) as handled'),
                DB::raw('SUM(CASE WHEN settled = 1 THEN 0 ELSE 1 END) as ongoing'),
            ])
            ->groupBy('user_id');

        // ===== COMBINE BOTH LOGICS =====
        // Get all non-surveyor users
        $users = User::query()
            ->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'surveyor');
            })
            ->with('roles:id,name')
            ->leftJoinSub($userCountsNew, 'uc_new', function ($join) {
                $join->on('uc_new.user_id', '=', 'users.id');
            })
            ->leftJoinSub($userCountsOld, 'uc_old', function ($join) {
                $join->on('uc_old.user_id', '=', 'users.id');
            })
            ->select([
                'users.id',
                'users.name',
                DB::raw('CASE WHEN uc_new.user_id IS NOT NULL THEN COALESCE(uc_new.handled, 0) ELSE COALESCE(uc_old.handled, 0) END as handled'),
                DB::raw('CASE WHEN uc_new.user_id IS NOT NULL THEN COALESCE(uc_new.ongoing, 0) ELSE COALESCE(uc_old.ongoing, 0) END as ongoing'),
            ])
            ->orderByDesc('handled')
            ->orderByDesc('ongoing')
            ->orderBy('users.name')
            ->when($limit > 0, fn($q) => $q->limit($limit))
            ->get()
            ->map(function ($u) {
                $roles = $u->roles->pluck('name')->toArray();
                return [
                    'user' => $u->name,
                    'role' => implode(', ', $roles),
                    'handled' => (int) ($u->handled ?? 0),
                    'ongoing' => (int) ($u->ongoing ?? 0),
                ];
            });

        return response()->json([
            'data' => $users,
        ]);
    }

    public function getAllAssigneeDetails(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;
        $limit = (int) $request->query('limit', 10);

        // ===== SURVEYORS LOGIC =====
        $surveyors = User::query()
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['surveyor', 'in_house_surveyor']))
            ->select('id', 'name')
            ->with('roles:id,name')
            ->withCount([
                'assignedClaims as handled' => function ($query) use ($fromDate, $toDate) {
                    $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted', 1))
                        ->whereHas('status', function ($statusQuery) {
                            $statusQuery->where('claim_settlement', 1);
                        });
                    if ($fromDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '>=', $fromDate));
                    }
                    if ($toDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '<=', $toDate));
                    }
                },
                'assignedClaims as ongoing' => function ($query) use ($fromDate, $toDate) {
                    $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted', 1))
                        ->whereDoesntHave('status', function ($statusQuery) {
                            $statusQuery->where('claim_settlement', 1);
                        });
                    if ($fromDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '>=', $fromDate));
                    }
                    if ($toDate) {
                        $query->whereHas('status', fn($statusQuery) => $statusQuery->where('report_submitted_at', '<=', $toDate));
                    }
                },
            ])
            ->get()
            ->map(function ($surveyor) {
                $roles = $surveyor->roles->pluck('name')->toArray();
                return [
                    'id'      => $surveyor->id,
                    'user' => $surveyor->name,
                    'role' => implode(', ', $roles),
                    'handled' => (int) ($surveyor->handled ?? 0),
                    'ongoing' => (int) ($surveyor->ongoing ?? 0),
                ];
            });

        // ===== NON-SURVEYOR LOGIC =====
        // Target roles for new report_forwards logic
        $targetRoles = ['accountant', 'checker', 'branch_office', 'verifier', 'approver', 'admin', 'in_house_surveyor'];

        // Get all non-surveyor users with their roles from Spatie
        $nonSurveyorUsers = User::query()
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['surveyor', 'in_house_surveyor']);
            })
            ->with('roles:id,name')
            ->select('id', 'name')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'roles' => $user->roles->pluck('name')->toArray(),
                ];
            })
            ->keyBy('id');

        // Get the latest forward for each claim
        $latestForwardByClaim = DB::table('report_forwards')
            ->select([
                'claim_id',
                DB::raw('MAX(id) as latest_id'),
            ])
            ->whereNotNull('claim_id')
            ->groupBy('claim_id');

        // Get user IDs with target roles
        $targetUserIds = User::query()
            ->whereHas('roles', function ($q) use ($targetRoles) {
                $q->whereIn('name', $targetRoles);
            })
            ->pluck('id')
            ->toArray();

        // Get role forwards for target role users
        $roleForwardsQuery = DB::table('report_forwards as rf')
            ->whereIn('rf.assigned_to', $targetUserIds)
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('rf.date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('rf.date', '<=', $toDate);
            })
            ->select([
                'rf.assigned_to as user_id',
                'rf.claim_id',
            ]);

        // Get claim status and latest forward info
        $claimUserSubqueryNew = DB::table(DB::raw("({$roleForwardsQuery->toSql()}) as rf"))
            ->mergeBindings($roleForwardsQuery)
            ->join('claims as c', 'c.id', '=', 'rf.claim_id')
            ->leftJoinSub($latestForwardByClaim, 'lrf', function ($join) {
                $join->on('lrf.claim_id', '=', 'c.id');
            })
            ->leftJoin('report_forwards as rf_latest', 'rf_latest.id', '=', 'lrf.latest_id')
            ->distinct()
            ->select([
                'rf.user_id',
                DB::raw('c.id as claim_id'),
                DB::raw('CASE WHEN rf_latest.assigned_to IS NOT NULL AND rf_latest.assigned_to != rf.user_id THEN 1 ELSE 0 END as handled'),
            ]);

        $userCountsNew = DB::query()
            ->fromSub($claimUserSubqueryNew, 'x')
            ->select([
                'user_id',
                DB::raw('SUM(CASE WHEN handled = 1 THEN 1 ELSE 0 END) as handled'),
                DB::raw('SUM(CASE WHEN handled = 1 THEN 0 ELSE 1 END) as ongoing'),
            ])
            ->groupBy('user_id');

        // Original logic for other non-surveyor roles
        $latestLogByClaim = DB::table('claim_submit_revert_logs')
            ->select([
                'claim_id as latest_claim_id',
                DB::raw('MAX(id) as id'),
            ])
            ->groupBy('claim_id');

        // Get non-target role users
        $nonTargetUserIds = User::query()
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['surveyor', 'in_house_surveyor']);
            })
            ->whereDoesntHave('roles', function ($q) use ($targetRoles) {
                $q->whereIn('name', $targetRoles);
            })
            ->pluck('id')
            ->toArray();

        $claimUserSubqueryOld = DB::table('claim_submit_revert_logs as l')
            ->joinSub($latestLogByClaim, 'mx', function ($join) {
                $join->on('mx.id', '=', 'l.id');
            })
            ->join('claims as c', 'c.id', '=', 'l.claim_id')
            ->leftJoin('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
            ->whereNotNull('l.submitted_by')
            ->whereIn('l.submitted_by', $nonTargetUserIds)
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where(function ($t) use ($fromDate) {
                    $t->where('l.submitted_at', '>=', $fromDate)
                        ->orWhere('l.reverted_at', '>=', $fromDate);
                });
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where(function ($t) use ($toDate) {
                    $t->where('l.submitted_at', '<=', $toDate)
                        ->orWhere('l.reverted_at', '<=', $toDate);
                });
            })
            ->distinct()
            ->select([
                'l.submitted_by as user_id',
                DB::raw('c.id as claim_id'),
                DB::raw('CASE WHEN COALESCE(cs.claim_settlement, 0) = 1 THEN 1 ELSE 0 END as settled'),
            ]);

        $userCountsOld = DB::query()
            ->fromSub($claimUserSubqueryOld, 'x')
            ->select([
                'user_id',
                DB::raw('SUM(CASE WHEN settled = 1 THEN 1 ELSE 0 END) as handled'),
                DB::raw('SUM(CASE WHEN settled = 1 THEN 0 ELSE 1 END) as ongoing'),
            ])
            ->groupBy('user_id');

        // Build non-surveyor results
        $nonSurveyors = collect();
        foreach ($nonSurveyorUsers as $userId => $userData) {
            $isTargetRole = !empty(array_intersect($userData['roles'], $targetRoles));

            if ($isTargetRole) {
                $counts = $userCountsNew->where('user_id', $userId)->first();
            } else {
                $counts = $userCountsOld->where('user_id', $userId)->first();
            }

            $nonSurveyors->push([
                'id'      => $userId,
                'user' => $userData['name'],
                'role' => implode(', ', $userData['roles']),
                'handled' => (int) ($counts->handled ?? 0),
                'ongoing' => (int) ($counts->ongoing ?? 0),
            ]);
        }

        // Combine surveyors and non-surveyors
        $allUsers = $surveyors->concat($nonSurveyors)
            ->sortByDesc(fn($row) => ($row['handled'] * 1000000) + ($row['ongoing'] * 1000))
            ->values();

        if ($limit > 0) {
            $allUsers = $allUsers->take($limit);
        }

        return response()->json([
            'data' => $allUsers,
        ]);
    }

    public function getBranchStatistics(Request $request)
    {
        $user = auth()->user();
        $userId = $user?->id;

        // Get user roles using Spatie
        $userRoles = $user?->roles->pluck('name')->map(fn($r) => strtolower($r))->toArray() ?? [];
        $isSuperAdmin = in_array('super_admin', $userRoles);
        $isAdmin = in_array('admin', $userRoles);

        $from = $request->query('from');
        $to = $request->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        // Get branch office user IDs using Spatie
        $branchUserIds = User::query()
            ->whereHas('roles', function ($q) {
                $q->where('name', 'branch_office');
            })
            ->pluck('id')
            ->toArray();

        // Get the latest forward for each claim
        $latestForwardByClaim = DB::table('report_forwards')
            ->select([
                'claim_id',
                DB::raw('MAX(id) as latest_id'),
            ])
            ->whereNotNull('claim_id')
            ->groupBy('claim_id');

        // Build query based on user role
        $branchForwardsQuery = DB::table('report_forwards as rf')
            ->whereIn('rf.assigned_to', $branchUserIds)
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('rf.date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('rf.date', '<=', $toDate);
            });

        // For non-admin users, only show cases forwarded to them
        if (!$isSuperAdmin && !$isAdmin) {
            $branchForwardsQuery->where('rf.assigned_to', $userId);
        }

        $branchForwardsQuery = $branchForwardsQuery
            ->select([
                'rf.assigned_to as user_id',
                'rf.claim_id',
            ]);

        // Get claim status and latest forward info
        $claimUserSubquery = DB::table(DB::raw("({$branchForwardsQuery->toSql()}) as bf"))
            ->mergeBindings($branchForwardsQuery)
            ->join('claims as c', 'c.id', '=', 'bf.claim_id')
            ->leftJoin('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
            ->leftJoinSub($latestForwardByClaim, 'lrf', function ($join) {
                $join->on('lrf.claim_id', '=', 'c.id');
            })
            ->leftJoin('report_forwards as rf_latest', 'rf_latest.id', '=', 'lrf.latest_id')
            ->distinct()
            ->select([
                'bf.user_id',
                DB::raw('c.id as claim_id'),
                DB::raw('c.client_id'),
                DB::raw('CASE WHEN COALESCE(cs.claim_settlement, 0) = 1 OR (rf_latest.assigned_to IS NOT NULL AND rf_latest.assigned_to != bf.user_id) THEN 1 ELSE 0 END as settled'),
            ]);

        $userCounts = DB::query()
            ->fromSub($claimUserSubquery, 'x')
            ->select([
                'user_id',
                DB::raw('SUM(CASE WHEN settled = 1 THEN 1 ELSE 0 END) as handled'),
                DB::raw('SUM(CASE WHEN settled = 1 THEN 0 ELSE 1 END) as ongoing'),
            ])
            ->groupBy('user_id');

        // Get assessed loss separately to avoid duplicate counting
        $assessedLossByUser = DB::table('loss_assessment_items as lai')
            ->join('claims as c', 'c.id', '=', 'lai.claim_id')
            ->joinSub($branchForwardsQuery, 'bf', function ($join) {
                $join->on('bf.claim_id', '=', 'c.id');
            })
            ->select([
                'bf.user_id',
                DB::raw('COALESCE(SUM(lai.assessed_amount), 0) as assessed_loss'),
            ])
            ->groupBy('user_id');

        // Get branch_office users
        $branchUsersQuery = User::query()
            ->whereHas('roles', function ($q) {
                $q->where('name', 'branch_office');
            });

        // For non-admin users, only show their own statistics
        if (!$isSuperAdmin && !$isAdmin) {
            $branchUsersQuery->where('id', $userId);
        }

        $branchUsersQuery = $branchUsersQuery
            ->leftJoinSub($userCounts, 'uc', function ($join) {
                $join->on('uc.user_id', '=', 'users.id');
            })
            ->leftJoinSub($assessedLossByUser, 'al', function ($join) {
                $join->on('al.user_id', '=', 'users.id');
            })
            ->select([
                'users.id',
                'users.name',
                DB::raw('COALESCE(uc.handled, 0) as handled'),
                DB::raw('COALESCE(uc.ongoing, 0) as ongoing'),
                DB::raw('COALESCE(al.assessed_loss, 0) as assessed_loss'),
            ])
            ->orderBy('users.name');

        $users = $branchUsersQuery->get()
            ->map(function ($u) {
                return [
                    'branch' => $u->name,
                    'handled' => (int) ($u->handled ?? 0),
                    'ongoing' => (int) ($u->ongoing ?? 0),
                    'assessed_loss' => (float) ($u->assessed_loss ?? 0),
                ];
            });

        return response()->json([
            'data' => $users,
        ]);
    }

    public function getAllAssigneeClaimDetails(Request $request, $userId)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        // Get user details
        $user = User::find($userId);
        if (!$user) {
            return response()->json([
                'user' => null,
                'claims' => [],
            ], 404);
        }

        $userRole = $user->role;
        $targetRoles = ['accountant', 'checker', 'branch_office', 'verifier', 'approver', 'admin', 'in_house_surveyor'];
        $surveyorRoles = ['surveyor', 'in_house_surveyor'];

        $claims = collect();

        // If user is a surveyor, get their assigned claims
        // NOTE: Align with dashboard counts: only include claims with report_submitted = 1
        if (in_array($userRole, $surveyorRoles)) {
            $claims = DB::table('claims as c')
                ->join('clients as cl', 'cl.id', '=', 'c.client_id')
                ->leftJoin('damage_types as dt', 'dt.id', '=', 'c.damage_id')
                ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'c.id')
                ->leftJoin('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
                ->where('c.assigned_surveyor_id', $userId)
                // Only consider claims where a report has been submitted (matches getTopSurveyors)
                ->where('cs.report_submitted', 1)
                ->when($fromDate, function ($q) use ($fromDate) {
                    $q->where(function ($sq) use ($fromDate) {
                        $sq->where('cs.report_submitted_at', '>=', $fromDate)->orWhere('c.updated_at', '>=', $fromDate);
                    });
                })
                ->when($toDate, function ($q) use ($toDate) {
                    $q->where(function ($sq) use ($toDate) {
                        $sq->where('cs.report_submitted_at', '<=', $toDate)->orWhere('c.updated_at', '<=', $toDate);
                    });
                })
                ->select([
                    'c.id',
                    'c.claim_no',
                    'cl.c_name as client_name',
                    'cl.c_phone',
                    'pd.policy_no',
                    'c.insurer',
                    'dt.display_name as claim_type',
                    DB::raw('CASE 
                        WHEN cs.claim_settlement = 1 THEN "Settled"
                        WHEN cs.forward_to_account = 1 THEN "Forwarded to Account"
                        WHEN cs.dv_signed_from_client = 1 THEN "DV Signed"
                        WHEN cs.dv_sent_to_client = 1 THEN "DV Sent to Client"
                        WHEN cs.claim_approved = 1 THEN "Approved"
                        WHEN cs.report_checked = 1 THEN "Report Checked"
                        WHEN cs.report_submitted = 1 THEN "Report Submitted"
                        WHEN cs.survey_deputation = 1 THEN "Survey Deputed"
                        WHEN cs.claim_registration = 1 THEN "Claim Registered"
                        ELSE "Ongoing"
                    END as activity_status'),
                    DB::raw('DATE(c.created_at) as activity_date'),
                    DB::raw('DATE(c.created_at) as deputation_date'),
                    'c.estimated_loss',
                ])
                ->get();
        }
        // If user is in target roles, get claims from report_forwards
        elseif (in_array($userRole, $targetRoles)) {
            $latestForwardByClaim = DB::table('report_forwards')
                ->select([
                    'claim_id',
                    DB::raw('MAX(id) as latest_id'),
                ])
                ->whereNotNull('claim_id')
                ->groupBy('claim_id');

            $claimUserSubquery = DB::table('report_forwards as rf')
                ->join('claims as c', 'c.id', '=', 'rf.claim_id')
                ->join('clients as cl', 'cl.id', '=', 'c.client_id')
                ->leftJoin('damage_types as dt', 'dt.id', '=', 'c.damage_id')
                ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'c.id')
                ->leftJoin('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
                ->leftJoinSub($latestForwardByClaim, 'lrf', function ($join) {
                    $join->on('lrf.claim_id', '=', 'c.id');
                })
                ->leftJoin('report_forwards as rf_latest', 'rf_latest.id', '=', 'lrf.latest_id')
                ->where('rf.assigned_to', $userId)
                ->when($fromDate, function ($q) use ($fromDate) {
                    $q->where('rf.date', '>=', $fromDate);
                })
                ->when($toDate, function ($q) use ($toDate) {
                    $q->where('rf.date', '<=', $toDate);
                })
                ->distinct()
                ->select([
                    'c.id',
                    'c.claim_no',
                    'cl.c_name as client_name',
                    'cl.c_phone',
                    'pd.policy_no',
                    'c.insurer',
                    'dt.display_name as claim_type',
                    DB::raw('CASE 
                        WHEN cs.claim_settlement = 1 THEN "Settled"
                        WHEN cs.forward_to_account = 1 THEN "Forwarded to Account"
                        WHEN cs.dv_signed_from_client = 1 THEN "DV Signed"
                        WHEN cs.dv_sent_to_client = 1 THEN "DV Sent to Client"
                        WHEN cs.claim_approved = 1 THEN "Approved"
                        WHEN cs.report_checked = 1 THEN "Report Checked"
                        WHEN cs.report_submitted = 1 THEN "Report Submitted"
                        WHEN cs.survey_deputation = 1 THEN "Survey Deputed"
                        WHEN cs.claim_registration = 1 THEN "Claim Registered"
                        ELSE "Ongoing"
                    END as activity_status'),
                    DB::raw('DATE(rf.date) as activity_date'),
                    DB::raw('DATE(c.created_at) as deputation_date'),
                    'c.estimated_loss',
                ])
                ->get();

            $claims = $claimUserSubquery;
        }
        // For other non-surveyor roles, get claims from claim_submit_revert_logs
        else {
            $latestLogByClaim = DB::table('claim_submit_revert_logs')
                ->select([
                    'claim_id',
                    DB::raw('MAX(id) as id'),
                ])
                ->groupBy('claim_id');

            $claims = DB::table('claim_submit_revert_logs as l')
                ->joinSub($latestLogByClaim, 'mx', function ($join) {
                    $join->on('mx.id', '=', 'l.id');
                })
                ->join('claims as c', 'c.id', '=', 'l.claim_id')
                ->leftJoin('damage_types as dt', 'dt.id', '=', 'c.damage_id')
                ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'c.id')
                ->join('clients as cl', 'cl.id', '=', 'c.client_id')
                ->leftJoin('claim_statuses as cs', 'cs.claim_id', '=', 'c.id')
                ->where('l.submitted_by', $userId)
                ->when($fromDate, function ($q) use ($fromDate) {
                    $q->where(function ($t) use ($fromDate) {
                        $t->where('l.submitted_at', '>=', $fromDate)
                            ->orWhere('l.reverted_at', '>=', $fromDate);
                    });
                })
                ->when($toDate, function ($q) use ($toDate) {
                    $q->where(function ($t) use ($toDate) {
                        $t->where('l.submitted_at', '<=', $toDate)
                            ->orWhere('l.reverted_at', '<=', $toDate);
                    });
                })
                ->distinct()
                ->select([
                    'c.id',
                    'c.claim_no',
                    'cl.c_name as client_name',
                    'cl.c_phone',
                    'pd.policy_no',
                    'c.insurer',
                    'dt.display_name as claim_type',
                    DB::raw('CASE 
                        WHEN cs.claim_settlement = 1 THEN "Settled"
                        WHEN cs.forward_to_account = 1 THEN "Forwarded to Account"
                        WHEN cs.dv_signed_from_client = 1 THEN "DV Signed"
                        WHEN cs.dv_sent_to_client = 1 THEN "DV Sent to Client"
                        WHEN cs.claim_approved = 1 THEN "Approved"
                        WHEN cs.report_checked = 1 THEN "Report Checked"
                        WHEN cs.report_submitted = 1 THEN "Report Submitted"
                        WHEN cs.survey_deputation = 1 THEN "Survey Deputed"
                        WHEN cs.claim_registration = 1 THEN "Claim Registered"
                        ELSE "Ongoing"
                    END as activity_status'),
                    DB::raw('COALESCE(DATE(l.submitted_at), DATE(c.created_at)) as activity_date'),
                    DB::raw('DATE(c.created_at) as deputation_date'),
                    'c.estimated_loss',
                ])
                ->get();
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
            'claims' => $claims,
        ]);
    }
}
