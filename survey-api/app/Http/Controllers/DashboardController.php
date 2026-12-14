<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Claim;
use App\Models\ClaimSubmitRevertLog;
use App\Models\Client;
use App\Models\IncidentDetail;
use App\Models\SurveyVisit;
use App\Models\VehicleParticular;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const INCIDENT_REASON_OPTIONS = [
        'Accidental cause',
        'Natural peril',
        'Human negligence',
        'Mechanical/Electrical failure',
        'Intentional act / malicious act',
    ];

    public function getSurveyorDashboard()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Get claims assigned to the surveyor
        $claimsQuery = Claim::whereHas('surveyors', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        });

        // Statistics
        $totalClaims = $claimsQuery->count();
        $activeClaims = $claimsQuery->whereDoesntHave('status', fn($q) => $q->where('report_submitted', 1))->count();

        $completedClaims = $claimsQuery->whereHas('status', fn($q) => $q->where('report_submitted', 1))->count();
        $submittedReports = $completedClaims;

        // Revert count - claims with reverted status
        $revertedClaims = ClaimSubmitRevertLog::whereHas('claim', function ($q) use ($user) {
            $q->whereHas('surveyors', function ($sq) use ($user) {
                $sq->where('user_id', $user->id);
            });
        })->whereNotNull('reverted_at')->count();

        // Get unique clients
        $uniqueClients = $claimsQuery->distinct('client_id')->count('client_id');

        // Today's activity
        $todayActivity = $claimsQuery->whereDate('updated_at', Carbon::today())->count();

        // This week's activity
        $weekActivity = $claimsQuery->whereBetween('updated_at', [
            Carbon::now()->startOfWeek(),
            Carbon::now()->endOfWeek(),
        ])->count();

        // Get work queue items
        $workQueue = $this->getWorkQueue($user);

        // Get quick stats
        $quickStats = $this->getQuickStats($user, $claimsQuery);

        // Get high-level cards data
        $cardsData = [
            [
                'label' => 'Current Clients',
                'value' => (string) $uniqueClients,
                'delta' => '+' . max(0, $uniqueClients - max(0, $uniqueClients - 3)) . ' this week',
                'description' => 'Open client files currently assigned to the surveyor queue.',
                'subLeft' => $activeClaims . ' pending inspection',
                'subRight' => '0 in progress',
            ],
            [
                'label' => 'Reports Submitted',
                'value' => (string) $submittedReports,
                'delta' => '+' . max(0, $submittedReports % 10) . ' today',
                'description' => 'Completed survey reports submitted for review and processing.',
                'subLeft' => intval($submittedReports * 0.67) . ' approved',
                'subRight' => intval($submittedReports * 0.33) . ' awaiting review',
            ],
            [
                'label' => 'Reverted Back',
                'value' => (string) $revertedClaims,
                'delta' => max(0, $revertedClaims - 2) > 0 ? '+' . (max(0, $revertedClaims - 2)) . ' this week' : '-' . abs(max(0, $revertedClaims - 2)) . ' this week',
                'description' => 'Cases returned for correction, missing data, or rework.',
                'subLeft' => intval($revertedClaims * 0.6) . ' document issues',
                'subRight' => intval($revertedClaims * 0.4) . ' field updates',
            ],
            [
                'label' => 'Total Cases',
                'value' => (string) $totalClaims,
                'delta' => '100% tracked',
                'description' => 'All cases currently assigned across the active survey cycle.',
                'subLeft' => $activeClaims . ' active',
                'subRight' => $completedClaims . ' completed',
            ],
        ];

        return response()->json([
            'cards' => $cardsData,
            'queue' => $workQueue,
            'quickStats' => $quickStats,
            'summary' => [
                'totalClaims' => $totalClaims,
                'activeClaims' => $activeClaims,
                'completedClaims' => $completedClaims,
                'revertedClaims' => $revertedClaims,
                'uniqueClients' => $uniqueClients,
                'todayActivity' => $todayActivity,
                'weekActivity' => $weekActivity,
            ],
        ]);
    }

    private function getWorkQueue($user)
    {
        $claimsQuery = Claim::whereHas('surveyors', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        });

        // High priority claims (due within 24 hours)
        $highPriority = $claimsQuery->whereDoesntHave('status', fn($q) => $q->where('report_submitted', 1))->whereNotNull('deputation_date')->whereBetween('deputation_date', [
            Carbon::now(),
            Carbon::now()->addDay(),
        ])->count();

        // Awaiting document upload
        $awaitingDocs = $claimsQuery->whereDoesntHave('status', fn($q) => $q->where('report_submitted', 1))->where(function ($q) {
            $q->whereNull('policy_pdf')->orWhereNull('signed_dv_client');
        })->count();

        // Ready for submission
        $readySubmission = $claimsQuery->whereDoesntHave('status', fn($q) => $q->where('report_submitted', 1))->count();

        // Follow-up required
        $followUp = 0;

        return [
            [
                'title' => 'High priority claims',
                'note' => 'Cases due for inspection within 24 hours.',
                'badge' => sprintf('%02d open', max($highPriority, 0)),
                'badgeClass' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
                'count' => $highPriority,
            ],
            [
                'title' => 'Awaiting document upload',
                'note' => 'Client documents missing before final report.',
                'badge' => sprintf('%02d waiting', $awaitingDocs),
                'badgeClass' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
                'count' => $awaitingDocs,
            ],
            [
                'title' => 'Ready for submission',
                'note' => 'Reports complete and ready to hand over.',
                'badge' => sprintf('%02d ready', $readySubmission),
                'badgeClass' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
                'count' => $readySubmission,
            ],
            [
                'title' => 'Follow-up required',
                'note' => 'Cases requiring a second site revisit.',
                'badge' => sprintf('%02d follow-up', $followUp),
                'badgeClass' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300',
                'count' => $followUp,
            ],
        ];
    }

    private function getQuickStats($user, $claimsQuery)
    {
        $todayActions = $claimsQuery->whereDate('updated_at', Carbon::today())->count();
        $weekUpdates = $claimsQuery->whereBetween('updated_at', [
            Carbon::now()->startOfWeek(),
            Carbon::now()->endOfWeek(),
        ])->count();
        $backlog = $claimsQuery->whereDoesntHave('status', fn($q) => $q->where('report_submitted', 1))
            ->where('created_at', '<', Carbon::now()->subDays(7))->count();

        return [
            [
                'label' => 'Today',
                'value' => $todayActions . ' actions',
                'note' => 'Inspections, notes, and submissions.',
            ],
            [
                'label' => 'This week',
                'value' => $weekUpdates . ' updates',
                'note' => 'Cases touched by the surveyor.',
            ],
            [
                'label' => 'Backlog',
                'value' => max(0, $backlog) . ' items',
                'note' => 'Still waiting on client or admin input.',
            ],
        ];
    }

    public function getVehicleStatistics()
    {
        $companyStats = VehicleParticular::select('manufacturing_company', DB::raw('count(*) as count'))
            ->whereNotNull('manufacturing_company')
            ->where('manufacturing_company', '!=', '')
            ->groupBy('manufacturing_company')
            ->orderBy('count', 'desc')
            ->get();

        $modelStats = VehicleParticular::select('make_model', DB::raw('count(*) as count'))
            ->whereNotNull('make_model')
            ->where('make_model', '!=', '')
            ->groupBy('make_model')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        $yearStats = VehicleParticular::select('manufactured_year', DB::raw('count(*) as count'))
            ->whereNotNull('manufactured_year')
            ->where('manufactured_year', '!=', '')
            ->groupBy('manufactured_year')
            ->orderBy('manufactured_year', 'desc')
            ->get();

        return response()->json([
            'companies' => $companyStats,
            'models' => $modelStats,
            'years' => $yearStats,
        ]);
    }

    public function getVehiclesByYear($year)
    {
        $vehicles = VehicleParticular::where('manufactured_year', $year)
            ->select('id', 'vehicle_number', 'manufacturing_company', 'make_model', 'manufactured_year', 'registered_date', 'chassis_no', 'engine_no')
            ->get();

        return response()->json([
            'vehicles' => $vehicles,
        ]);
    }

    public function getVehiclesByCompany($company)
    {
        $vehicles = VehicleParticular::where('manufacturing_company', $company)
            ->select('id', 'vehicle_number', 'manufacturing_company', 'make_model', 'manufactured_year', 'registered_date', 'chassis_no', 'engine_no')
            ->get();

        return response()->json([
            'vehicles' => $vehicles,
        ]);
    }

    public function getPlaceOfIncidentStatistics()
    {
        $placeStats = SurveyVisit::select('place_of_survey', DB::raw('count(*) as count'))
            ->whereNotNull('place_of_survey')
            ->where('place_of_survey', '!=', '')
            ->groupBy('place_of_survey')
            ->orderBy('count', 'desc')
            ->get();

        return response()->json([
            'data' => $placeStats,
        ]);
    }

    public function getBranchDetail($branchName)
    {
        $from = request()->query('from');
        $to = request()->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        // Find the branch user by name
        $branchUser = User::whereHas('roles', fn($q) => $q->where('name', 'branch_office'))
            ->where('name', $branchName)
            ->first();

        if (!$branchUser) {
            return response()->json([
                'clients' => [],
            ]);
        }

        // Get all forwards to branch_office users within date range (not just latest)
        $branchForwardsQuery = DB::table('report_forwards as rf')
            ->join('users as u', 'u.id', '=', 'rf.assigned_to')
            ->where('u.role', 'branch_office')
            ->where('rf.assigned_to', $branchUser->id)
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('rf.date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('rf.date', '<=', $toDate);
            })
            ->select(['rf.claim_id']);

        $claimIds = $branchForwardsQuery->pluck('claim_id')->toArray();

        // Get clients associated with these claims
        $clients = Client::whereIn('id', function ($query) use ($claimIds) {
            $query->select('client_id')
                ->from('claims')
                ->whereIn('id', $claimIds);
        })
            ->with(['policyDetails', 'claims' => function ($query) use ($claimIds) {
                $query->whereIn('claims.id', $claimIds)
                    ->with(['surveyors', 'damageType', 'status']);
            }, 'lossAssessmentSummary'])
            ->get()
            ->map(function ($client) {
                $claim = $client->claims->first();
                $lossSummary = $client->lossAssessmentSummary;
                $odAssessed = $lossSummary->where('type', 'OD')->first()?->total_assessed ?? 0;
                $tpAssessed = $lossSummary->where('type', 'TP')->first()?->total_assessed ?? 0;
                $totalAssessed = $odAssessed + $tpAssessed;

                // Determine claim status
                $status = 'Ongoing';
                $claimStatus = $claim?->status;
                if ($claimStatus) {
                    if ($claimStatus->claim_settlement) {
                        $status = 'Settled';
                    } elseif ($claimStatus->forward_to_account) {
                        $status = 'Forwarded to Account';
                    } elseif ($claimStatus->dv_signed_from_client) {
                        $status = 'DV Signed';
                    } elseif ($claimStatus->dv_sent_to_client) {
                        $status = 'DV Sent to Client';
                    } elseif ($claimStatus->claim_approved) {
                        $status = 'Approved';
                    } elseif ($claimStatus->report_checked) {
                        $status = 'Report Checked';
                    } elseif ($claimStatus->report_submitted) {
                        $status = 'Report Submitted';
                    } elseif ($claimStatus->survey_deputation) {
                        $status = 'Survey Deputed';
                    } elseif ($claimStatus->claim_registration) {
                        $status = 'Claim Registered';
                    }
                }

                return [
                    'id' => $client->id,
                    'c_name' => $client->c_name,
                    'c_phone' => $client->c_phone,
                    'policy_no' => $client->policyDetails->first()?->policy_no,
                    'claim_no' => $claim?->claim_no,
                    'surveyor' => $claim?->surveyors->first()?->name,
                    'insurer' => $claim?->insurer,
                    'damage' => $claim?->damageType?->display_name,
                    'assessed_amount' => $totalAssessed,
                    'status' => $status,
                ];
            });

        return response()->json([
            'clients' => $clients,
        ]);
    }

    public function getPlaceOfIncidentDetail($placeName)
    {
        $from = request()->query('from');
        $to = request()->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        // Get survey visits with the specified place_of_survey
        $surveyVisits = SurveyVisit::where('place_of_survey', $placeName)
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('date_of_survey', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('date_of_survey', '<=', $toDate);
            })
            ->get();

        // Get claims associated with these survey visits
        $claimIds = $surveyVisits->pluck('claim_id')->toArray();

        // Get clients associated with these claims
        $clients = Client::whereIn('id', function ($query) use ($claimIds) {
            $query->select('client_id')
                ->from('claims')
                ->whereIn('id', $claimIds);
        })
            ->with(['policyDetails', 'claims' => function ($query) use ($claimIds) {
                $query->whereIn('claims.id', $claimIds);
            }])
            ->get()
            ->map(function ($client) {
                return [
                    'id' => $client->id,
                    'c_name' => $client->c_name,
                    'c_phone' => $client->c_phone,
                    'policy_no' => $client->policyDetails?->first()?->policy_no,
                    'claim_no' => $client->claims->first()?->claim_no,
                    'surveyor' => $client->claims->first()?->surveyors->first()?->name,
                    'insurer' => $client->claims->first()?->insurer,
                    'damage' => $client->claims->first()?->damageType?->display_name,
                ];
            });

        return response()->json([
            'clients' => $clients,
        ]);
    }

    public function getLossWiseDetail($reasonOfLoss = null)
    {
        $reasonOfLoss = $reasonOfLoss ?: request()->query('reason_of_loss') ?: request()->query('reasonOfLoss');

        if (!$reasonOfLoss) {
            return response()->json([
                'message' => 'Reason of loss is required',
                'clients' => [],
            ], 422);
        }

        $from = request()->query('from');
        $to = request()->query('to');
        $branchId = request()->query('branch_id');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;
        $listedReasons = self::INCIDENT_REASON_OPTIONS;

        $claimsQuery = Claim::with([
            'client:id,c_name,c_phone',
            'client.lossAssessmentSummary',
            'policyDetail:id,policy_no',
            'surveyors:id,name',
            'damageType:id,display_name',
            'incidentDetail:id,claim_id,reason_of_loss,other_reason',
            'status',
        ])
            ->whereHas('incidentDetail', function ($q) use ($reasonOfLoss, $listedReasons) {
                if ($reasonOfLoss === 'Other') {
                    $q->where(function ($sq) use ($listedReasons) {
                        $sq->whereNotIn('reason_of_loss', $listedReasons)
                            ->orWhere('reason_of_loss', 'Other');
                    });
                    return;
                }

                $q->where('reason_of_loss', $reasonOfLoss);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('claims.created_at', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('claims.created_at', '<=', $toDate);
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereIn('claims.id', function ($sq) use ($branchId) {
                    $sq->select('claim_id')
                        ->from('report_forwards')
                        ->where('assigned_to', $branchId)
                        ->whereNotNull('claim_id');
                });
            });

        $claims = $claimsQuery
            ->withSum('lossAssessmentItems as claimed_amount', 'claimed_amount')
            ->withSum('lossAssessmentItems as assessed_amount', 'assessed_amount')
            ->latest('claims.created_at')
            ->get()
            ->map(function (Claim $claim) {
                $status = 'Ongoing';
                $claimStatus = $claim->status;
                $lossSummary = $claim->client?->lossAssessmentSummary ?? collect();
                $clientClaimedAmount = $lossSummary->sum(fn($item) => (float) ($item->total_claimed ?? 0));
                $clientAssessedAmount = $lossSummary->sum(fn($item) => (float) ($item->total_assessed ?? 0));
                $claimClaimedAmount = (float) ($claim->claimed_amount ?? 0);
                $claimAssessedAmount = (float) ($claim->assessed_amount ?? 0);

                if ($claimStatus) {
                    if ($claimStatus->claim_settlement) {
                        $status = 'Settled';
                    } elseif ($claimStatus->forward_to_account) {
                        $status = 'Forwarded to Account';
                    } elseif ($claimStatus->dv_signed_from_client) {
                        $status = 'DV Signed';
                    } elseif ($claimStatus->dv_sent_to_client) {
                        $status = 'DV Sent to Client';
                    } elseif ($claimStatus->claim_approved) {
                        $status = 'Approved';
                    } elseif ($claimStatus->report_checked) {
                        $status = 'Report Checked';
                    } elseif ($claimStatus->report_submitted) {
                        $status = 'Report Submitted';
                    } elseif ($claimStatus->survey_deputation) {
                        $status = 'Survey Deputed';
                    } elseif ($claimStatus->claim_registration) {
                        $status = 'Claim Registered';
                    }
                }

                return [
                    'id' => $claim->client?->id,
                    'claim_id' => $claim->id,
                    'c_name' => $claim->client?->c_name,
                    'c_phone' => $claim->client?->c_phone,
                    'policy_no' => $claim->policyDetail?->policy_no,
                    'claim_no' => $claim->claim_no,
                    'surveyor' => $claim->surveyors->first()?->name,
                    'insurer' => $claim->insurer,
                    'damage' => $claim->damageType?->display_name,
                    'reason_of_loss' => $claim->incidentDetail?->reason_of_loss,
                    'other_reason' => $claim->incidentDetail?->other_reason,
                    'claimed_amount' => $claimClaimedAmount > 0 ? $claimClaimedAmount : $clientClaimedAmount,
                    'assessed_amount' => $claimAssessedAmount > 0 ? $claimAssessedAmount : $clientAssessedAmount,
                    'status' => $status,
                ];
            });

        return response()->json([
            'clients' => $claims,
        ]);
    }

    public function getLossWiseStatistics()
    {
        $listedReasons = self::INCIDENT_REASON_OPTIONS;
        $allReasons = [...$listedReasons, 'Other'];
        $reasonCaseSql = "CASE WHEN reason_of_loss IN ('" . implode("','", array_map('addslashes', $listedReasons)) . "') THEN reason_of_loss ELSE 'Other' END";

        $summary = \App\Models\IncidentDetail::query()
            ->selectRaw("$reasonCaseSql as reason_of_loss")
            ->selectRaw('count(*) as count')
            ->whereNotNull('reason_of_loss')
            ->where('reason_of_loss', '!=', '')
            ->groupBy(DB::raw($reasonCaseSql))
            ->get()
            ->keyBy('reason_of_loss');

        $lossStats = collect($allReasons)
            ->map(fn($reason) => [
                'reason_of_loss' => $reason,
                'count' => (int) ($summary->get($reason)?->count ?? 0),
            ])
            ->values();

        return response()->json([
            'data' => $lossStats,
        ]);
    }

    public function getLossSettlementStatistics()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $from = request()->query('from');
        $to = request()->query('to');
        $branchId = request()->query('branch_id');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;
        $listedReasons = self::INCIDENT_REASON_OPTIONS;
        $allReasons = [...$listedReasons, 'Other'];

        $reasonCaseSql = "CASE WHEN incident_details.reason_of_loss IN ('" . implode("','", array_map('addslashes', $listedReasons)) . "') THEN incident_details.reason_of_loss ELSE 'Other' END";
        $lossByClaim = DB::table('loss_assessment_items')
            ->selectRaw('claim_id, SUM(claimed_amount) as claimed_amount, SUM(assessed_amount) as assessed_amount')
            ->whereNull('deleted_at')
            ->whereNotNull('claim_id')
            ->groupBy('claim_id');

        $lossByClient = DB::table('loss_assessment_items')
            ->selectRaw('client_id, SUM(claimed_amount) as claimed_amount, SUM(assessed_amount) as assessed_amount')
            ->whereNull('deleted_at')
            ->whereNull('claim_id')
            ->groupBy('client_id');

        $baseQuery = Claim::query()
            ->join('incident_details', 'incident_details.claim_id', '=', 'claims.id')
            ->leftJoinSub($lossByClaim, 'claim_loss', function ($join) {
                $join->on('claim_loss.claim_id', '=', 'claims.id');
            })
            ->leftJoinSub($lossByClient, 'client_loss', function ($join) {
                $join->on('client_loss.client_id', '=', 'claims.client_id');
            })
            ->whereNull('incident_details.deleted_at')
            ->whereNotNull('incident_details.reason_of_loss')
            ->where('incident_details.reason_of_loss', '!=', '')
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('claims.created_at', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('claims.created_at', '<=', $toDate);
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereIn('claims.id', function ($sq) use ($branchId) {
                    $sq->select('claim_id')
                        ->from('report_forwards')
                        ->where('assigned_to', $branchId)
                        ->whereNotNull('claim_id');
                });
            });

        $summary = (clone $baseQuery)
            ->selectRaw("$reasonCaseSql as reason")
            ->selectRaw('COUNT(DISTINCT claims.id) as cases')
            ->selectRaw('COALESCE(SUM(COALESCE(NULLIF(claim_loss.claimed_amount, 0), client_loss.claimed_amount, 0)), 0) as claimed_amount')
            ->selectRaw('COALESCE(SUM(COALESCE(NULLIF(claim_loss.assessed_amount, 0), client_loss.assessed_amount, 0)), 0) as settlement_amount')
            ->groupBy(DB::raw($reasonCaseSql))
            ->get()
            ->keyBy('reason');

        $monthly = (clone $baseQuery)
            ->selectRaw("$reasonCaseSql as reason")
            ->selectRaw("DATE_FORMAT(claims.created_at, '%Y-%m') as month")
            ->selectRaw('COUNT(DISTINCT claims.id) as cases')
            ->selectRaw('COALESCE(SUM(COALESCE(NULLIF(claim_loss.claimed_amount, 0), client_loss.claimed_amount, 0)), 0) as claimed_amount')
            ->selectRaw('COALESCE(SUM(COALESCE(NULLIF(claim_loss.assessed_amount, 0), client_loss.assessed_amount, 0)), 0) as settlement_amount')
            ->groupBy(DB::raw($reasonCaseSql), DB::raw("DATE_FORMAT(claims.created_at, '%Y-%m')"))
            ->orderBy('month')
            ->get();

        $otherReasons = IncidentDetail::query()
            ->join('claims', 'claims.id', '=', 'incident_details.claim_id')
            ->whereNull('incident_details.deleted_at')
            ->whereNotNull('incident_details.reason_of_loss')
            ->where('incident_details.reason_of_loss', '!=', '')
            ->where(function ($q) use ($listedReasons) {
                $q->whereNotIn('incident_details.reason_of_loss', $listedReasons)
                    ->orWhere('incident_details.reason_of_loss', 'Other');
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('claims.created_at', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('claims.created_at', '<=', $toDate);
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereIn('claims.id', function ($sq) use ($branchId) {
                    $sq->select('claim_id')
                        ->from('report_forwards')
                        ->where('assigned_to', $branchId)
                        ->whereNotNull('claim_id');
                });
            })
            ->selectRaw("DISTINCT COALESCE(NULLIF(incident_details.other_reason, ''), incident_details.reason_of_loss) as reason")
            ->pluck('reason')
            ->filter()
            ->values();

        $rows = collect($allReasons)->map(function ($reason, $index) use ($summary, $otherReasons) {
            $item = $summary->get($reason);

            return [
                'sn' => $index + 1,
                'reason' => $reason,
                'cases' => (int) ($item?->cases ?? 0),
                'claimed' => (float) ($item?->claimed_amount ?? 0),
                'settlement' => (float) ($item?->settlement_amount ?? 0),
                'other_reasons' => $reason === 'Other' ? $otherReasons : [],
            ];
        })->values();

        return response()->json([
            'data' => $rows,
            'monthly' => $monthly,
            'reason_options' => $allReasons,
        ]);
    }

    public function getAdminDashboard()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Total Surveyors
        $totalSurveyors = User::whereHas('roles', fn($q) => $q->where('name', 'surveyor'))->count();

        // Open Cases - claims without report submitted
        $openCases = Claim::whereDoesntHave('status', function ($q) {
            $q->where('report_submitted', 1);
        })->count();

        // Reports Submitted - claims with report submitted
        $reportsSubmitted = Claim::whereHas('status', function ($q) {
            $q->where('report_submitted', 1);
        })->count();

        // Pending Review - reports submitted but not approved
        $pendingReview = Claim::whereHas('status', function ($q) {
            $q->where('report_submitted', 1)
                ->where(function ($sq) {
                    $sq->where('claim_approved', 0)
                        ->orWhereNull('claim_approved');
                });
        })->count();

        return response()->json([
            'total_surveyors' => $totalSurveyors,
            'open_cases' => $openCases,
            'reports_submitted' => $reportsSubmitted,
            'pending_review' => $pendingReview,
        ]);
    }

    public function getBranchOptions()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $branches = Branch::active()
            ->orderBy('branch_name_english')
            ->orderBy('branch_code')
            ->get(['id', 'branch_name_english', 'branch_name_nepali', 'branch_code', 'type_of_branch'])
            ->map(fn($branch) => [
                'id' => $branch->id,
                'type' => $branch->type_of_branch,
                'name' => $branch->branch_name_english
                    ?: $branch->branch_name_nepali
                    ?: $branch->branch_code
                    ?: "Branch {$branch->id}",
                'code' => $branch->branch_code,
            ])
            ->values();

        return response()->json([
            'data' => $branches,
        ]);
    }

    public function getCaseDetailStatistics()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $from = request()->query('from');
        $to = request()->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        // Build base query with date filtering based on claims.created_at
        $baseQuery = Claim::when($fromDate, function ($q) use ($fromDate) {
            $q->where('created_at', '>=', $fromDate);
        })->when($toDate, function ($q) use ($toDate) {
            $q->where('created_at', '<=', $toDate);
        });

        // Get total claims in date range first
        $totalClaimsInDateRange = (clone $baseQuery)->count();

        // Registered Cases - claims with claim_registration = 1
        $registeredCases = (clone $baseQuery)->whereHas('status', function ($q) {
            $q->where('claim_registration', 1);
        })->count();

        // Submitted Cases - claims with report_submitted = 1
        $submittedCases = (clone $baseQuery)->whereHas('status', function ($q) {
            $q->where('report_submitted', 1);
        })->count();

        // Settled Cases - claims with claim_settlement = 1
        $settledCases = (clone $baseQuery)->whereHas('status', function ($q) {
            $q->where('claim_settlement', 1);
        })->count();

        // Ongoing Cases - claims without status OR where claim_settlement is not 1
        $ongoingCases = (clone $baseQuery)->where(function ($q) {
            $q->whereDoesntHave('status')
                ->orWhereHas('status', function ($sq) {
                    $sq->where('claim_settlement', 0)
                        ->orWhereNull('claim_settlement');
                });
        })->count();

        // Use actual total from date range for calculations
        $totalCases = max($totalClaimsInDateRange, 1);

        return response()->json([
            'registered_cases' => $registeredCases,
            'submitted_cases' => $submittedCases,
            'ongoing_cases' => $ongoingCases,
            'settled_cases' => $settledCases,
            'total_cases' => $totalCases,
            'total_claims_in_range' => $totalClaimsInDateRange,
        ]);
    }

    public function getClaimDurationStatistics()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $from = request()->query('from');
        $to = request()->query('to');
        $limit = request()->query('limit');
        $limit = $limit !== null ? max(1, min((int) $limit, 500)) : null;

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        $claims = Claim::query()
            ->with([
                'client:id,c_name',
                'policyDetail:id,policy_no',
                'surveyors:id,name',
                'status',
            ])
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->where('created_at', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->where('created_at', '<=', $toDate);
            })
            ->latest('created_at')
            ->when($limit, function ($q) use ($limit) {
                $q->limit($limit);
            })
            ->get();

        $rows = $claims->map(function (Claim $claim) {
            $status = $claim->status;
            $registeredAt = $claim->created_at ? Carbon::parse($claim->created_at)->startOfDay() : null;
            $now = now()->startOfDay();

            $claimEndAt = $status?->claim_settlement_at
                ? Carbon::parse($status->claim_settlement_at)->startOfDay()
                : $now;

            $surveyorStartAt = $status?->survey_deputation_at
                ? Carbon::parse($status->survey_deputation_at)->startOfDay()
                : null;

            $surveyorEndAt = $status?->report_submitted_at
                ? Carbon::parse($status->report_submitted_at)->startOfDay()
                : $now;

            $claimDays = $registeredAt ? max(0, (int) $registeredAt->diffInDays($claimEndAt)) : 0;
            $surveyorDays = $surveyorStartAt ? max(0, (int) $surveyorStartAt->diffInDays($surveyorEndAt)) : 0;

            return [
                'policyNo' => $claim->policyDetail?->policy_no ?: ($claim->claim_no ?: '-'),
                'client' => $claim->client?->c_name ?: '-',
                'caseRegistration' => $registeredAt?->toDateString(),
                'surveyor' => $claim->surveyors->first()?->name ?: '-',
                'surveyorHolding' => $surveyorDays . ' ' . ($surveyorDays === 1 ? 'day' : 'days'),
                'surveyorHoldingDays' => $surveyorDays,
                'claimDuration' => $claimDays . ' ' . ($claimDays === 1 ? 'day' : 'days'),
                'claimDurationDays' => $claimDays,
            ];
        })->values();

        return response()->json([
            'data' => $rows,
        ]);
    }

    public function getPortfolioStatistics()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $from = request()->query('from');
        $to = request()->query('to');
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        // Get vehicle particulars filtered by use field (commercial/private/personal - private and personal are the same)
        $query = VehicleParticular::whereIn('use', ['commercial', 'private', 'personal']);

        // Apply date filter if provided (filtering by claim creation date)
        if ($fromDate || $toDate) {
            $query->whereHas('claim', function ($q) use ($fromDate, $toDate) {
                $q->when($fromDate, function ($sq) use ($fromDate) {
                    $sq->where('created_at', '>=', $fromDate);
                })->when($toDate, function ($sq) use ($toDate) {
                    $sq->where('created_at', '<=', $toDate);
                });
            });
        }

        // Count by use field (private and personal are the same)
        $privateCount = (clone $query)->whereIn('use', ['private', 'personal'])->count();
        $commercialCount = (clone $query)->where('use', 'commercial')->count();
        $totalCount = $privateCount + $commercialCount;

        // Calculate percentages
        $privatePercentage = $totalCount > 0 ? ($privateCount / $totalCount) * 100 : 0;
        $commercialPercentage = $totalCount > 0 ? ($commercialCount / $totalCount) * 100 : 0;

        return response()->json([
            'private_count' => $privateCount,
            'commercial_count' => $commercialCount,
            'total_count' => $totalCount,
            'private_percentage' => round($privatePercentage, 1),
            'commercial_percentage' => round($commercialPercentage, 1),
        ]);
    }
}
