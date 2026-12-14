<?php

namespace App\Http\Controllers;

use App\Http\Resources\ClaimNoteResource;
use App\Models\Claim;
use App\Models\Client;
use App\Models\LookupValue;
use App\Models\ClaimStatus;
use App\Models\ClaimSubmitRevertLog;
use App\Models\DamageType;
use App\Models\ReportForward;
use App\Models\UploadedDocument;
use App\Models\User;
use App\Models\SetupHistory;
use App\Models\ClaimSubType;
use App\Notifications\ReportForwardedToSurveyorNotification;
use App\Notifications\ReportSubmittedNotification;
use App\Repositories\ClaimRepository;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    private const NO_CLAIM_TYPE = 'No Claim';
    protected ClaimRepository $claimRepo;
    public function __construct(ClaimRepository $claimRepo)
    {
        $this->claimRepo = $claimRepo;
    }

    public function storeUnderwriting(Request $request)
    {
        $data = $request->validate([
            'c_name' => 'required|string|max:255',
            'c_phone' => 'required|string|max:20',
            'email' => 'nullable|email',
            'name_en' => 'nullable|string|max:255',
            'name_np' => 'nullable|string|max:255',
            'honour' => 'nullable|string|max:255',
            'c_address' => 'required|string|max:255',
        ]);

        $client = Client::create($data + [
            'created_by' => $request->user()?->id,
        ]);

        if ($request->filled('name_en') || $request->filled('name_np') || $request->filled('honour')) {
            $honour = trim((string) $request->input('honour'));
            $client->kycDetail()->create([
                'kyc_no' => 'KYC-' . str_pad((string) $client->id, 8, '0', STR_PAD_LEFT),
                'name_en' => $request->input('name_en'),
                'name_np' => $request->input('name_np'),
                'honour_id' => $honour === '' ? null : LookupValue::whereHas('type', fn ($query) => $query->where('code', 'honour'))
                    ->where(fn ($query) => $query->where('value_en', $honour)->orWhere('value_np', $honour))->value('id'),
            ]);
        }

        SetupHistory::create([
            'user_id' => $request->user()?->id, 'module' => 'Client KYC', 'action' => 'created',
            'subject_type' => Client::class, 'subject_id' => $client->id,
            'new_values' => $data, 'ip_address' => $request->ip(),
        ]);

        return response()->json($client, 201);
    }

    public function updateUnderwriting(Request $request, $id)
    {
        $data = $request->validate([
            'c_name' => 'required|string|max:255',
            'c_address' => 'nullable|string|max:255',
            'c_phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'name_en' => 'nullable|string|max:255',
            'name_np' => 'nullable|string|max:255',
            'honour' => 'nullable|string|max:255',
        ]);

        $client = Client::findOrFail($id);
        $client->update(collect($data)->only(['c_name', 'c_address', 'c_phone', 'email'])->all());

        if (array_key_exists('name_en', $data) && trim((string) $data['name_en']) !== '') {
            $client->update(['c_name' => trim($data['name_en'])]);
        }

        $kyc = $client->kycDetail;
        if ($kyc) {
            $kyc->fill(collect($data)->only(['name_en', 'name_np'])->all());
            if (array_key_exists('honour', $data)) {
                $honour = trim((string) $data['honour']);
                $kyc->honour_id = $honour === ''
                    ? null
                    : LookupValue::whereHas('type', fn ($query) => $query->where('code', 'honour'))
                        ->where(function ($query) use ($honour) {
                            $query->where('value_en', $honour)->orWhere('value_np', $honour);
                        })->value('id');
            }
            $kyc->save();
        }

        SetupHistory::create([
            'user_id' => $request->user()?->id, 'module' => 'Client KYC', 'action' => 'updated',
            'subject_type' => Client::class, 'subject_id' => $client->id,
            'new_values' => $data, 'ip_address' => $request->ip(),
        ]);

        return response()->json($client->fresh()->load('kycDetail.honour'));
    }

    public function getClaims(Request $request)
    {
        $user = auth()->user();
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $debugSurveyors = filter_var($request->query('debug_surveyors', false), FILTER_VALIDATE_BOOLEAN);

        $search = trim((string) $request->query('search', ''));
        $subTypeFilter = trim((string) $request->query('sub_type', $request->query('type', '')));
        $normalizedSubType = strtolower(str_replace(['-', ' '], '_', $subTypeFilter));
        $excludeSpecialSubTypes = function ($query) {
            $query->where(function ($builder) {
                $specialIds = DB::table('claim_sub_types')
                    ->whereIn('name', ['no_claims', 'knock_for_knock', 'auto_plus'])
                    ->pluck('id')
                    ->toArray();
                $builder->whereNull('claim_sub_type_id')
                    ->orWhereNotIn('claim_sub_type_id', $specialIds);
            });
        };
        $applySubTypeScope = function ($query) use ($subTypeFilter, $normalizedSubType, $excludeSpecialSubTypes) {
            if ($subTypeFilter !== '') {
                $mappedFilter = match ($subTypeFilter) {
                    'no_claim', 'no_claims', 'no-claims' => 'no_claims',
                    'knock_for_knock', 'knock-for-knock' => 'knock_for_knock',
                    'auto_plus', 'auto-plus' => 'auto_plus',
                    default => $subTypeFilter,
                };
                $subTypeId = DB::table('claim_sub_types')->where('name', $mappedFilter)->value('id');
                $query->where('claim_sub_type_id', $subTypeId);
                return;
            }
        };
        $applySearch = function ($query) use ($search) {
            if ($search === '') {
                return;
            }

            $like = '%' . strtolower($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(c_name) like ?', [$like])
                    ->orWhereRaw('LOWER(c_phone) like ?', [$like])
                    ->orWhereHas('claims', fn($cq) => $cq->whereRaw('LOWER(claim_no) like ?', [$like]))
                    ->orWhereHas('policyDetails', fn($pq) => $pq->whereRaw('LOWER(policy_no) like ?', [$like]));
            });
        };

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $approvedOnly = filter_var($request->query('approved_only'), FILTER_VALIDATE_BOOLEAN);
        $excludeFinanceForwarded = filter_var($request->query('exclude_finance_forwarded'), FILTER_VALIDATE_BOOLEAN);

        // Check if this is a request for forwarded finance cases
        $isFinanceOnly = $request->query('finance_only') === 'true';
        $isForwarded = $request->query('status') === 'forwarded';

        // Handle finance-only forwarded cases
        if ($isFinanceOnly && $isForwarded) {
            $userId = $user->id;
            $role = strtolower((string) ($user->role ?? ''));
            $isSuperAdmin = $role === 'super_admin' || ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin']));

            // Get the latest forward for each claim
            $latestForwardByClaim = ReportForward::query()
                ->selectRaw('claim_id, MAX(id) as latest_id')
                ->whereNotNull('claim_id')
                ->groupBy('claim_id');

            $query = ReportForward::with([
                'client',
                'claim.damageType',
                'claim.policyDetail',
            ])
                ->joinSub($latestForwardByClaim, 'lrf', function ($join) {
                    $join->on('lrf.latest_id', '=', 'report_forwards.id');
                })
                ->whereNotNull('report_forwards.claim_id')
                ->whereNotNull('report_forwards.forwarded_by');

            // Filter for finance-related forwards
            $query->where(function ($q) {
                $q->where('report_forwards.status', 'like', '%finance%')
                    ->orWhere('report_forwards.status', 'like', '%accountant%');
            });

            $forwardedByMe = filter_var($request->query('forwarded_by_me', false), FILTER_VALIDATE_BOOLEAN);
            $isAdmin = $role === 'admin' || ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['admin']));
            $isPrivileged = $isSuperAdmin || $isAdmin;

            $isFinanceOrAccountant = in_array($role, ['accountant', 'financer', 'finance'], true)
                || ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['accountant', 'financer', 'finance']));

            // Admin/super_admin can see all finance/accountant forwards.
            // Finance/accountant see only cases currently assigned to them (inbox view).
            // Other users (e.g. surveyor/branch_office) see cases they forwarded (outbox view),
            // so they can track what they sent to finance/accountant.
            if (!$isPrivileged) {
                if ($isFinanceOrAccountant && !$forwardedByMe) {
                    $query->where('report_forwards.assigned_to', $userId);
                } else {
                    $query->where('report_forwards.forwarded_by', $userId);
                }
            }

            $forwards = $query->latest('report_forwards.id')->get();

            // Get unique client IDs from these forwards
            $clientIds = $forwards->pluck('client_id')->unique()->values()->toArray();
            $forwardedClaimIds = $forwards->pluck('claim_id')->filter()->unique()->values();

            // Exclude forwarded claims that already have at least one receipt uploaded.
            // Keep backward-compatibility for legacy receipt category names.
            $receiptClaimIds = UploadedDocument::query()
                ->whereIn('claim_id', $forwardedClaimIds)
                ->whereIn('category', ['receipt_upload', 'uploaded_document'])
                ->pluck('claim_id')
                ->unique();

            $visibleClaimIds = $forwardedClaimIds->diff($receiptClaimIds)->values();

            // Fetch clients with their claims
            $clients = Client::whereIn('id', $clientIds)
                ->whereHas('claims', function ($q) use ($visibleClaimIds) {
                    $q->whereIn('id', $visibleClaimIds);
                })
                ->when($search !== '', function ($query, $_) use ($applySearch) {
                    $applySearch($query);
                })
                ->with([
                    'claims' => function ($query) use ($visibleClaimIds) {
                        $query->with('damageType', 'policyDetail', 'status')
                            ->whereIn('id', $visibleClaimIds)
                            ->orderByDesc('id');
                    },
                    'policyDetails'
                ])
                ->get()
                ->sortBy(function ($client) use ($clientIds) {
                    return array_search($client->id, $clientIds);
                })
                ->values();

            return response()->json($this->compactClaimsPayload($clients, $debugSurveyors));
        }

        // Approved Reports: show only claims where claim_approved = 1 AND claim_approved_at is set.
        if ($approvedOnly) {
            $financeForwardedClaimIds = [];

            if ($excludeFinanceForwarded) {
                $latestForwardByClaim = ReportForward::query()
                    ->selectRaw('claim_id, MAX(id) as latest_id')
                    ->whereNotNull('claim_id')
                    ->groupBy('claim_id');

                $financeForwardedClaimIds = ReportForward::query()
                    ->joinSub($latestForwardByClaim, 'lrf', function ($join) {
                        $join->on('lrf.latest_id', '=', 'report_forwards.id');
                    })
                    ->whereNotNull('report_forwards.claim_id')
                    ->where(function ($q) {
                        $q->where('report_forwards.status', 'like', '%finance%')
                            ->orWhere('report_forwards.status', 'like', '%accountant%');
                    })
                    ->pluck('report_forwards.claim_id')
                    ->unique()
                    ->values()
                    ->toArray();
            }

            $applyApprovedStatus = function ($q) use ($financeForwardedClaimIds) {
                $q->whereHas('status', function ($sq) {
                    $sq->where('claim_approved', 1)
                        ->whereNotNull('claim_approved_at');
                });

                if (!empty($financeForwardedClaimIds)) {
                    $q->whereNotIn('id', $financeForwardedClaimIds);
                }
            };

            $claimsQuery = function ($query) use ($applyApprovedStatus, $applySubTypeScope) {
                $query->with([
                    'damageType',
                    'status',
                    'policyDetail',
                    'surveyors:id,name,role,surveyor_station,digital_stamp,digital_signature',
                ]);

                $applyApprovedStatus($query);
                $query->where(function ($builder) use ($applySubTypeScope) {
                    $applySubTypeScope($builder);
                });
                $query->orderByDesc('id');
            };

            $with = [
                'claims'        => $claimsQuery,
                'policyDetails',
            ];

            if ($user->hasAnyRole(['super_admin', 'admin', 'branch_office', 'accountant', 'checker', 'verifier', 'approver'])) {
                $clients = Client::whereHas('claims', function ($query) use ($applyApprovedStatus, $applySubTypeScope) {
                    $applySubTypeScope($query);
                    $applyApprovedStatus($query);
                })
                    ->when($search !== '', function ($query, $_) use ($applySearch) {
                        $applySearch($query);
                    })
                    ->with($with)
                    ->latest()
                    ->paginate($perPage)
                    ->withQueryString();
            } else {
                $clients = Client::whereHas('claims', function ($q) use ($user, $applyApprovedStatus, $applySubTypeScope) {
                    $q->where(function ($inner) use ($user) {
                        $inner->whereHas('surveyors', function ($sq) use ($user) {
                            $sq->where('user_id', $user->id);
                        });
                    });

                    $applySubTypeScope($q);
                    $applyApprovedStatus($q);
                })
                    ->when($search !== '', function ($query, $_) use ($applySearch) {
                        $applySearch($query);
                    })
                    ->with($with)
                    ->latest()
                    ->paginate($perPage)
                    ->withQueryString();
            }

            return response()->json($debugSurveyors ? $this->compactClaimsPayload($clients, true) : $clients);
        }

        $approvedOnly = filter_var($request->query('approved_only', false), FILTER_VALIDATE_BOOLEAN);
        $excludeFinanceForwarded = filter_var($request->query('exclude_finance_forwarded', false), FILTER_VALIDATE_BOOLEAN);
        // ── Reusable pending-status constraint as a plain method call ──────────
        $applyPendingStatus = function ($q) {
            $q->where(function ($statusQuery) {
                $statusQuery->whereDoesntHave('status')
                    ->orWhereHas('status', function ($sq) {
                        $sq->where('report_submitted', 0)
                            ->orWhereNull('report_submitted');
                    });
            });
        };

        $applyApprovedStatus = function ($q) use ($excludeFinanceForwarded) {
            $q->whereHas('status', function ($sq) {
                $sq->where('claim_approved', 1);
            });

            if ($excludeFinanceForwarded) {
                $q->whereNotIn(
                    'id',
                    ReportForward::query()
                        ->select('claim_id')
                        ->whereNotNull('claim_id')
                        ->where(function ($sq) {
                            $sq->where('status', 'like', '%finance%')
                                ->orWhere('status', 'like', '%accountant%');
                        })
                );
            }
        };

        // ── Eager-load query ───────────────────────────────────────────────────
        $claimsQuery = function ($query) use ($applySubTypeScope) {
            $query->with([
                'damageType',
                'status',
                'surveyors:id,name,role,surveyor_station,digital_stamp,digital_signature',
            ])
                ->where(function ($builder) use ($applySubTypeScope) {
                    $applySubTypeScope($builder);
                })
                ->where(function ($q) {
                    $q->where(function ($statusQuery) {
                        $statusQuery->whereDoesntHave('status')
                            ->orWhereHas('status', function ($sq) {
                                $sq->where('report_submitted', 0)
                                    ->orWhereNull('report_submitted');
                            });
                    });
                })
                ->orderByDesc('id');
        };

        $with = [
            'claims'        => $claimsQuery,
            'policyDetails',
        ];

        $claimFilter = $approvedOnly ? $applyApprovedStatus : $applyPendingStatus;

        if ($user->hasAnyRole(['super_admin', 'admin', 'branch_office', 'accountant', 'checker', 'verifier', 'approver'])) {
            $clients = Client::whereHas('claims', function ($q) use ($claimFilter, $applySubTypeScope) {
                $applySubTypeScope($q);
                $q->where(function ($builder) use ($claimFilter) {
                    $claimFilter($builder);
                });
            })
                ->when($search !== '', function ($query, $_) use ($applySearch) {
                    $applySearch($query);
                })
                ->with($with)
                ->latest()
                ->paginate($perPage)
                ->withQueryString();
        } else {
            $clients = Client::whereHas('claims', function ($q) use ($user, $claimFilter, $applySubTypeScope) {
                $q->where(function ($inner) use ($user) {
                    $inner->whereHas('surveyors', function ($sq) use ($user) {
                        $sq->where('user_id', $user->id);
                    });
                })
                    ->where(function ($builder) use ($applySubTypeScope) {
                        $applySubTypeScope($builder);
                    })
                    ->where(function ($builder) use ($claimFilter) {
                        $claimFilter($builder);
                    });
            })
                ->when($search !== '', function ($query, $_) use ($applySearch) {
                    $applySearch($query);
                })
                ->with($with)
                ->latest()
                ->paginate($perPage)
                ->withQueryString();
        }

        return response()->json($this->compactClaimsPayload($clients, $debugSurveyors));
    }

    /**
     * Return all claims directly without applying approval/status filters.
     */
    public function getClaimsOnly(Request $request)
    {
        $user = auth()->user();
        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Get pagination parameters from request
        $perPage = $request->input('per_page', 20);
        $page = $request->input('page', 1);
        $search = $request->input('search', '');

        // Build the query
        $query = Claim::with([
            'client:id,c_name,code,c_address,c_phone,email',
            'damageType:id,display_name',
            'policyDetail',
            'status',
            'surveyors:id,name,surveyor_station,digital_stamp,digital_signature',
        ])->orderByDesc('id');

        // Apply search if provided
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('claim_no', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($clientQuery) use ($search) {
                        $clientQuery->where('c_name', 'like', "%{$search}%")
                            ->orWhere('c_phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('policyDetail', function ($policyQuery) use ($search) {
                        $policyQuery->where('policy_no', 'like', "%{$search}%")
                            ->orWhere('vehicle_number', 'like', "%{$search}%");
                    });
            });
        }
        // Apply withdraw filter if provided
        if ($request->has('withdraw')) {
            $query->where('withdraw', filter_var($request->input('withdraw'), FILTER_VALIDATE_BOOLEAN));
        }

        // Apply pagination
        $claims = $query->paginate($perPage, ['*'], 'page', $page);

        // === Debug: Log sample before filling policy_detail_id ===
        if ($claims instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $sampleBefore = $claims->getCollection()->take(10)->map(fn($c) => [
                'id'                => $c->id,
                'policy_detail_id'  => $c->policy_detail_id ?? null,
                'relation_loaded'   => $c->relationLoaded('policyDetail'),
                'policyDetail_id'   => $c->relationLoaded('policyDetail') && $c->policyDetail
                    ? $c->policyDetail->id
                    : null,
            ])->values()->all();

            // Log policy_details rows referencing these claims
            $sampleIds = collect($sampleBefore)->pluck('id')->values()->all();
            if (!empty($sampleIds)) {
                $pdRows = DB::table('claim_policy_details')
                    ->whereIn('claim_id', $sampleIds)
                    ->select('id', 'claim_id')
                    ->get();
            }
        }

        // Ensure `policy_detail_id` is filled when related PolicyDetail exists
        if ($claims instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $claims->setCollection($claims->getCollection()->map(function ($c) {
                if (empty($c->policy_detail_id)) {
                    if ($c->relationLoaded('policyDetail') && $c->policyDetail) {
                        $c->policy_detail_id = $c->policyDetail->id;
                    } else {
                        try {
                            $pd = DB::table('claim_policy_details')
                                ->where('claim_id', $c->id)
                                ->orderByDesc('id')
                                ->first();

                            if ($pd) {
                                $c->policy_detail_id = $pd->id;
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                }
                return $c;
            }));

            // Re-load policyDetail relation from filled IDs
            try {
                $pdIds = $claims->getCollection()
                    ->pluck('policy_detail_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (!empty($pdIds)) {
                    $pdModels = \App\Models\PolicyDetail::whereIn('id', $pdIds)
                        ->get()
                        ->keyBy('id');

                    $claims->setCollection($claims->getCollection()->map(function ($c) use ($pdModels) {
                        $pid = $c->policy_detail_id ?? null;
                        if ($pid && (!$c->relationLoaded('policyDetail') || $c->policyDetail === null)) {
                            if (isset($pdModels[$pid])) {
                                $c->setRelation('policyDetail', $pdModels[$pid]);
                            }
                        }
                        return $c;
                    }));
                }

                // Final sample after fix
                $sampleAfter = $claims->getCollection()->take(10)->map(fn($c) => [
                    'id'                => $c->id,
                    'policy_detail_id'  => $c->policy_detail_id ?? null,
                    'relation_loaded'   => $c->relationLoaded('policyDetail'),
                    'policyDetail_id'   => $c->relationLoaded('policyDetail') && $c->policyDetail
                        ? $c->policyDetail->id
                        : null,
                ])->values()->all();
            } catch (\Throwable $e) {
            }
        }

        // Optional pivot debug
        if ($request->input('debug', false)) {
            $claimIds = $claims->pluck('id')->filter()->values()->all();
            $pivotTables = ['claim_surveyors', 'claims_surveyors'];
            $pivotSummary = [];

            foreach ($pivotTables as $table) {
                try {
                    if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
                        $pivotSummary[$table] = ['exists' => false];
                        continue;
                    }

                    $rows = DB::table($table)
                        ->whereIn('claim_id', $claimIds)
                        ->select(['claim_id', 'user_id', 'role', 'deputation_date', 'deputation_time'])
                        ->get()
                        ->groupBy('claim_id');

                    $pivotSummary[$table] = [
                        'exists' => true,
                        'total_pivot_rows' => $rows->flatten(1)->count(),
                        'claims_with_pivot_rows' => $rows->keys()->values()->all(),
                    ];
                } catch (\Throwable $e) {
                    $pivotSummary[$table] = ['exists' => false, 'error' => $e->getMessage()];
                }
            }
        }

        return response()->json($claims);
    }

    private function compactClaimsPayload($payload, bool $debugSurveyors = false)
    {
        $claimIds = collect($payload instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
            ? $payload->getCollection()
            : $payload)
            ->flatMap(fn($client) => $client->claims?->pluck('id') ?? collect())
            ->filter()
            ->unique()
            ->values();

        $surveyorsByClaimId = DB::table('claim_surveyors as cs')
            ->join('users as u', 'u.id', '=', 'cs.user_id')
            ->whereIn('cs.claim_id', $claimIds)
            ->select([
                'cs.claim_id',
                'u.id',
                'u.name',
                'u.email',
                'u.role',
                'u.surveyor_station',
                'cs.role as pivot_role',
                'cs.deputation_date',
                'cs.deputation_time',
            ])
            ->orderBy('cs.id')
            ->get()
            ->groupBy('claim_id');



        $compactClaim = function ($claim) use ($surveyorsByClaimId, $debugSurveyors) {
            $claim->setAttribute('damage_type', $claim->damageType?->display_name ?: $claim->damageType?->name);
            $surveyors = $claim->relationLoaded('surveyors') && $claim->surveyors->isNotEmpty()
                ? $claim->surveyors
                : collect();

            if ($surveyors->isEmpty() && isset($surveyorsByClaimId[$claim->id])) {
                $surveyors = $surveyorsByClaimId[$claim->id]->map(function ($row) {
                    return (object) [
                        'id' => $row->id,
                        'name' => $row->name,
                        'email' => $row->email,
                        'role' => $row->role,
                        'surveyor_station' => $row->surveyor_station,
                        'deputation_date' => $row->deputation_date,
                        'deputation_time' => $row->deputation_time,
                    ];
                });
            } else {
                $surveyors = $surveyors->map(function ($surveyor) {
                    $surveyor->setAttribute('deputation_date', $surveyor->pivot?->deputation_date ? \Illuminate\Support\Carbon::parse($surveyor->pivot->deputation_date)->toDateString() : null);
                    $surveyor->setAttribute('deputation_time', $surveyor->pivot?->deputation_time);
                    return $surveyor->makeHidden(['pivot']);
                });
            }

            $claim->setRelation('surveyors', $surveyors->values());

            if ($debugSurveyors) {
                $claim->setAttribute('__debug_surveyors', [
                    'claim_id' => $claim->id,
                    'relation_loaded' => $claim->relationLoaded('surveyors'),
                    'surveyors_count' => $claim->surveyors->count(),
                    'pivot_rows_count' => isset($surveyorsByClaimId[$claim->id]) ? $surveyorsByClaimId[$claim->id]->count() : 0,
                    'pivot_user_ids' => isset($surveyorsByClaimId[$claim->id]) ? $surveyorsByClaimId[$claim->id]->pluck('id')->values() : [],
                ]);
            }

            Log::warning('claims.surveyors.claim', [
                'claim_id' => $claim->id,
                'relation_loaded' => $claim->relationLoaded('surveyors'),
                'surveyors_count' => $claim->surveyors->count(),
                'pivot_rows_count' => isset($surveyorsByClaimId[$claim->id]) ? $surveyorsByClaimId[$claim->id]->count() : 0,
                'pivot_user_ids' => isset($surveyorsByClaimId[$claim->id]) ? $surveyorsByClaimId[$claim->id]->pluck('id')->values()->all() : [],
            ]);

            return $claim->makeHidden(['claim', 'claim_id', 'damageType'])->setAppends([
                'report_submitted',
                'report_submitted_at',
                'sub_type',
            ]);
        };

        if ($payload instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $payload->setCollection(
                $payload->getCollection()->map(function ($client) use ($compactClaim) {
                    $client->setRelation('claims', $client->claims->map($compactClaim)->values());
                    return $client;
                })
            );
            return $payload;
        }

        return $payload->map(function ($client) use ($compactClaim) {
            $client->setRelation('claims', $client->claims->map($compactClaim)->values());
            return $client;
        });
    }

    public function getAssignedClaims(Request $request)
    {
        $user = auth()->user();
        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $search = trim((string) $request->query('search', ''));
        $subTypeId = (int) $request->query('sub_type', 1);



        $query = Claim::with([
            'client:id,c_name,c_address,c_phone,email',
            'client.policyDetails',
            'damageType:id,display_name',
            'policyDetail',
            'status',
            'surveyors:id,name,surveyor_station',
        ]);

        // Soft-deleted clients should not appear in the assigned claims tables.
        // Without this guard, the claim survives but `client` eager loading returns null,
        // which renders blank rows in the frontend.
        $query->whereHas('client');

        // ✅ Include empty claim_sub_type_id when filtering for type 1 (general)
        if ($subTypeId === 1) {
            $query->where(function ($q) {
                $q->where('claim_sub_type_id', 1)
                    ->orWhereNull('claim_sub_type_id')
                    ->orWhere('claim_sub_type_id', '');
            });
        } else if ($subTypeId > 0) {
            $query->where('claim_sub_type_id', $subTypeId);
        }

        // Check how many claims exist before status filter
        $beforeStatusFilter = $query->count();

        // Only claims with survey_deputation = 1 AND report_submitted = 0
        $query->whereHas('status', function ($q) {
            $q->where('survey_deputation', 1)
                ->where('report_submitted', 0);
        });

        $afterStatusFilter = $query->count();

        // Check actual status values in database
        $sampleStatus = \App\Models\ClaimStatus::select('claim_id', 'survey_deputation', 'report_submitted')
            ->where('survey_deputation', 1)
            ->where('report_submitted', 0)
            ->limit(5)
            ->get();

        // Surveyors, and anyone without 'view claim', only see claims assigned to them.
        if ($user->hasRole('surveyor') || !$user->can('view claim')) {
            $query->whereHas('surveyors', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        } else {
            $query->whereHas('surveyors');
        }

        $afterSurveyorFilter = $query->count();

        // Check if claims have surveyors
        $claimsWithSurveyors = \App\Models\Claim::whereHas('surveyors')->limit(5)->pluck('id');

        // Check if our matching claims are in the surveyors list
        $matchingClaimIds = \App\Models\ClaimStatus::where('survey_deputation', 1)
            ->where('report_submitted', 0)
            ->pluck('claim_id');

        $hasSurveyors = \App\Models\Claim::whereIn('id', $matchingClaimIds)->whereHas('surveyors')->pluck('id');

        // Apply search
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('claim_no', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('c_name', 'like', "%{$search}%")
                            ->orWhere('c_phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('policyDetail', function ($pq) use ($search) {
                        $pq->where('policy_no', 'like', "%{$search}%");
                    });
            });
        }

        $claims = $query->orderByDesc('id')->paginate($perPage);



        return response()->json($claims);
    }
    public function getSurveyorAssignedClaims(Request $request)
    {
        $user = auth()->user();
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $search = trim((string) $request->query('search', ''));
        $subTypeFilter = trim((string) $request->query('sub_type', $request->query('type', '')));
        $normalizedSubType = strtolower(str_replace(['-', ' '], '_', $subTypeFilter));

        $excludeSpecialSubTypes = function ($query) {
            $query->where(function ($builder) {
                $builder->whereHas('claimSubType', function ($subBuilder) {
                    $subBuilder->whereNotIn('name', ['no_claims', 'knock_for_knock', 'auto_plus']);
                });
            });
        };

        $applySubTypeScope = function ($query) use ($subTypeFilter, $normalizedSubType, $excludeSpecialSubTypes) {
            if ($subTypeFilter !== '') {
                $mappedFilter = match ($normalizedSubType) {
                    'no_claim', 'no_claims' => 'no_claims',
                    'knock_for_knock' => 'knock_for_knock',
                    'auto_plus' => 'auto_plus',
                    'general_claims', 'general', '' => 'general',
                    default => $normalizedSubType,
                };
                $query->whereHas('claimSubType', function ($subBuilder) use ($mappedFilter) {
                    $subBuilder->where('name', $mappedFilter);
                });
                return;
            }

            $excludeSpecialSubTypes($query);
        };
        $applySearch = function ($query) use ($search) {
            if ($search === '') {
                return;
            }

            $like = '%' . strtolower($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(c_name) like ?', [$like])
                    ->orWhereRaw('LOWER(c_phone) like ?', [$like])
                    ->orWhereHas('claims', fn($cq) => $cq->whereRaw('LOWER(claim_no) like ?', [$like]))
                    ->orWhereHas('policyDetails', fn($pq) => $pq->whereRaw('LOWER(policy_no) like ?', [$like]));
            });
        };

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $approvedOnly = filter_var($request->query('approved_only', false), FILTER_VALIDATE_BOOLEAN);
        $excludeFinanceForwarded = filter_var($request->query('exclude_finance_forwarded', false), FILTER_VALIDATE_BOOLEAN);

        $applyPendingStatus = function ($q) {
            $q->where(function ($statusQuery) {
                $statusQuery->whereDoesntHave('status')
                    ->orWhereHas('status', function ($sq) {
                        $sq->where('report_submitted', 0)
                            ->orWhereNull('report_submitted');
                    });
            });
        };

        $applyApprovedStatus = function ($q) use ($excludeFinanceForwarded) {
            $q->whereHas('status', function ($sq) {
                $sq->where('claim_approved', 1);
            });

            if ($excludeFinanceForwarded) {
                $q->whereNotIn(
                    'id',
                    ReportForward::query()
                        ->select('claim_id')
                        ->whereNotNull('claim_id')
                        ->where(function ($sq) {
                            $sq->where('status', 'like', '%finance%')
                                ->orWhere('status', 'like', '%accountant%');
                        })
                );
            }
        };

        $claimsQuery = function ($query) use ($applySubTypeScope) {
            $query->with([
                'damageType',
                'status',
                'surveyors:id,name,role,surveyor_station',
            ])
                ->where(function ($builder) use ($applySubTypeScope) {
                    $applySubTypeScope($builder);
                })
                ->where(function ($q) {
                    $q->where(function ($statusQuery) {
                        $statusQuery->whereDoesntHave('status')
                            ->orWhereHas('status', function ($sq) {
                                $sq->where('report_submitted', 0)
                                    ->orWhereNull('report_submitted');
                            });
                    });
                })
                ->orderByDesc('id');
        };

        $with = [
            'claims'        => $claimsQuery,
            'policyDetails',
        ];

        $claimFilter = $approvedOnly ? $applyApprovedStatus : $applyPendingStatus;

        if ($user->hasAnyRole(['super_admin', 'admin', 'branch_office', 'accountant', 'checker', 'verifier', 'approver'])) {
            $clients = Client::whereHas('claims', function ($q) use ($claimFilter, $applySubTypeScope) {
                $applySubTypeScope($q);
                $q->where(function ($builder) use ($claimFilter) {
                    $claimFilter($builder);
                });
                $q->where(function ($inner) {
                    $inner->whereHas('surveyors');
                });
            })
                ->when($search !== '', function ($query, $_) use ($applySearch) {
                    $applySearch($query);
                })
                ->with($with)
                ->latest()
                ->paginate($perPage)
                ->withQueryString();
        } else {
            $clients = Client::whereHas('claims', function ($q) use ($user, $claimFilter, $applySubTypeScope) {
                $q->where(function ($inner) use ($user) {
                    $inner->whereHas('surveyors', function ($sq) use ($user) {
                        $sq->where('user_id', $user->id);
                    });
                })
                    ->where(function ($builder) use ($applySubTypeScope) {
                        $applySubTypeScope($builder);
                    })
                    ->where(function ($builder) use ($claimFilter) {
                        $claimFilter($builder);
                    });
                $q->where(function ($inner) {
                    $inner->whereHas('surveyors');
                });
            })
                ->when($search !== '', function ($query, $_) use ($applySearch) {
                    $applySearch($query);
                })
                ->with($with)
                ->latest()
                ->paginate($perPage)
                ->withQueryString();
        }

        return response()->json($clients);
    }


    public function getApprovedClaims(Request $request)
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $excludeFinanceForwarded = filter_var($request->query('exclude_finance_forwarded', false), FILTER_VALIDATE_BOOLEAN);
        $search = $request->query('search', '');
        $page = (int)$request->query('page', 1);
        $perPage = (int)$request->query('per_page', 10);

        $approvedClaimIds = ClaimStatus::query()
            ->where('claim_approved', 1)
            ->where(function ($q) {
                $q->whereNull('claim_settlement')->orWhere('claim_settlement', 0);
            })
            ->pluck('claim_id');

        if ($excludeFinanceForwarded) {
            $financeForwardedIds = ReportForward::query()
                ->whereNotNull('claim_id')
                ->where(fn($q) => $q->where('status', 'like', '%finance%')->orWhere('status', 'like', '%accountant%'))
                ->pluck('claim_id');
            $approvedClaimIds = $approvedClaimIds->diff($financeForwardedIds);
        }

        $query = Client::whereHas('claims', function ($q) use ($approvedClaimIds) {
            $q->whereIn('id', $approvedClaimIds);
        });

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('c_name', 'like', "%$search%")
                    ->orWhere('c_phone', 'like', "%$search%")
                    ->orWhere('c_address', 'like', "%$search%")
                    ->orWhereHas('claims', fn($cq) => $cq->where('claim_no', 'like', "%$search%"));
            });
        }

        $total = $query->count();

        $clients = $query->with([
            'claims' => function ($query) use ($approvedClaimIds) {
                $query->with(['damageType', 'policyDetail', 'status'])
                    ->whereIn('id', $approvedClaimIds)
                    ->orderByDesc('id');
            },
            'policyDetails',
            'surveyor:id,name,license_no',
        ])
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        // Add __unviewed_approved_report flag based on unread notifications
        $unviewedApprovedClaimIds = $user->unreadNotifications()
            ->where('data->type', 'report_approved')
            ->get(['data'])
            ->map(fn($notification) => (int) ($notification->data['claim_id'] ?? 0))
            ->filter()
            ->unique()
            ->values();

        $clients->setCollection($clients->getCollection()->map(function ($client) use ($unviewedApprovedClaimIds) {
            $client->claims = $client->claims->map(function ($claim) use ($unviewedApprovedClaimIds) {
                $claim->__unviewed_approved_report = $unviewedApprovedClaimIds->contains((int) $claim->id);
                return $claim;
            });
            return $client;
        }));

        return response()->json([
            'data' => $clients->items(),
            'total' => $total,
            'current_page' => $clients->currentPage(),
            'per_page' => $clients->perPage(),
        ]);
    }

    public function getSettledClaims(Request $request)
    {
        $user = auth()->user();
        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $excludeFinanceForwarded = filter_var($request->query('exclude_finance_forwarded', false), FILTER_VALIDATE_BOOLEAN);
        $perPage = (int) $request->query('per_page', 20);
        $page = (int) $request->query('page', 1);
        $search = $request->query('search', '');

        $settledClaimIds = ClaimStatus::query()
            ->where('claim_registration', 1)
            ->where('survey_deputation', 1)
            ->where('report_submitted', 1)
            ->where('report_checked', 1)
            ->where('claim_approved', 1)
            ->where('dv_sent_to_client', 1)
            ->where('dv_signed_from_client', 1)
            ->where('forward_to_account', 1)
            ->where('claim_settlement', 1)
            ->pluck('claim_id');

        if ($excludeFinanceForwarded) {
            $financeForwardedIds = ReportForward::query()
                ->whereNotNull('claim_id')
                ->where(function ($q) {
                    $q->where('status', 'like', '%finance%')
                        ->orWhere('status', 'like', '%accountant%');
                })
                ->pluck('claim_id');

            $settledClaimIds = $settledClaimIds->diff($financeForwardedIds);
        }

        $specialSubTypeIds = DB::table('claim_sub_types')
            ->whereIn('name', ['no_claims', 'knock_for_knock', 'auto_plus'])
            ->pluck('id')
            ->toArray();

        $clientsQuery = Client::whereHas('claims', function ($q) use ($settledClaimIds, $specialSubTypeIds) {
            $q->whereIn('id', $settledClaimIds)
                ->where(function ($builder) use ($specialSubTypeIds) {
                    $builder->whereNull('claim_sub_type_id')
                        ->orWhereNotIn('claim_sub_type_id', $specialSubTypeIds);
                });
        });

        if ($search !== '') {
            $clientsQuery->where(function ($q) use ($search) {
                $q->where('c_name', 'like', "%$search%")
                    ->orWhere('c_phone', 'like', "%$search%")
                    ->orWhere('c_address', 'like', "%$search%")
                    ->orWhereHas('claims', fn($cq) => $cq->where('claim_no', 'like', "%$search%"));
            });
        }

        $total = $clientsQuery->count();

        $clients = $clientsQuery
            ->with([
                'claims' => function ($query) use ($settledClaimIds, $specialSubTypeIds) {
                    $query->with(['damageType', 'policyDetail', 'status'])
                        ->whereIn('id', $settledClaimIds)
                        ->where(function ($builder) use ($specialSubTypeIds) {
                            $builder->whereNull('claim_sub_type_id')
                                ->orWhereNotIn('claim_sub_type_id', $specialSubTypeIds);
                        })
                        ->orderByDesc('id');
                },
                'policyDetails',
                'surveyor:id,name,license_no',
            ])
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $clients->items(),
            'total' => $total,
            'current_page' => $clients->currentPage(),
            'per_page' => $clients->perPage(),
        ]);
    }
    public function getSubmittedReports(Request $request)
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $typeFilter = strtolower(trim((string) $request->query('type', '')));
        $specialSubTypeIds = DB::table('claim_sub_types')
            ->whereIn('name', ['no_claims', 'knock_for_knock', 'auto_plus'])
            ->pluck('id')
            ->toArray();

        $applyTypeFilter = function ($query) use ($typeFilter, $specialSubTypeIds) {
            if ($typeFilter === '' || $typeFilter === 'all' || $typeFilter === 'submitted_reports') {
                return;
            }

            $mappedType = match ($typeFilter) {
                'no_claim', 'no_claims', 'no-claims' => 'no_claims',
                'knock_for_knock', 'knock-for-knock' => 'knock_for_knock',
                'auto_plus', 'auto-plus' => 'auto_plus',
                'general_claims', 'general', 'general-claims' => 'general',
                default => $typeFilter,
            };

            if ($mappedType === 'general') {
                $query->where(function ($builder) use ($specialSubTypeIds) {
                    $builder->whereNull('claim_sub_type_id')
                        ->orWhereNotIn('claim_sub_type_id', $specialSubTypeIds);
                });
                return;
            }

            $subTypeId = DB::table('claim_sub_types')->where('name', $mappedType)->value('id');
            if ($subTypeId) {
                $query->where('claim_sub_type_id', $subTypeId);
            }
        };

        $query = Client::whereHas('claims', function ($q) use ($applyTypeFilter) {
            $q->whereHas('status', fn($sq) => $sq->where('report_submitted', 1));
            $applyTypeFilter($q);
        })->with([
            'claims' => function ($query) use ($applyTypeFilter) {
                $query->with(['damageType', 'policyDetail', 'status'])
                    ->whereHas('status', fn($sq) => $sq->where('report_submitted', 1));
                $applyTypeFilter($query);
                $query->orderByDesc('id');
            },
            'policyDetails',
            'surveyor:id,name,license_no'
        ])->latest();

        if (!$user->hasAnyRole(['super_admin', 'admin'])) {
            $query->where('surveyor_id', $user->id);
        }

        return response()->json($query->get());
    }

    public function getNoClaims()
    {
        $user = auth()->user();

        if (!$user || !($user instanceof \App\Models\User)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $noClaimsSubTypeId = DB::table('claim_sub_types')->where('name', 'no_claims')->value('id');

        $query = Claim::where('claim_sub_type_id', $noClaimsSubTypeId)
            ->with([
                'client:id,c_name,c_address,c_phone',
                'status',
                'damageType',
                'surveyors:id,name,license_no',
            ])->latest();

        if (!$user->hasAnyRole(['super_admin', 'admin'])) {
            $query->where(function ($builder) use ($user) {
                $builder
                    ->whereHas('surveyors', function ($sq) use ($user) {
                        $sq->where('user_id', $user->id);
                    })
                    ->orWhere('created_by', $user->id);
            });
        }

        $claims = $query->get();

        $data = $claims->map(function ($claim) {
            return [
                'id' => $claim->id,
                'claim_id' => $claim->id,
                'claim_type' => 'No Claim',
                'insurer' => $claim->insurer,
                'ac' => $claim->ac,
                'created_by' => $claim->created_by,
                'damage_id' => $claim->damage_id,
                'created_at' => $claim->created_at,
                'updated_at' => $claim->updated_at,
                'claim' => $claim,
                'client' => $claim->client,
                'damage_type' => $claim->damageType,
                'surveyor_id' => $claim->surveyors->first()?->id ?? null,
                'surveyor' => $claim->surveyors->first() ?? null,
            ];
        });

        return response()->json($data);
    }

    public function storeNoClaim(Request $request)
    {
        $validated = $request->validate([
            'c_name' => 'required|string|max:255',
            'c_address' => 'required|string|max:255',
            'c_phone' => 'required|string|max:20',
            'claim_type' => 'nullable|string|max:255',
            'damage' => 'required|string|max:255',
            'insurer' => 'required|string|max:255',
        ]);

        $damageId = DamageType::where('name', $validated['damage'])
            ->orWhere('display_name', $validated['damage'])
            ->value('id');

        $client = Client::create([
            'c_name' => $validated['c_name'],
            'c_address' => $validated['c_address'],
            'c_phone' => $validated['c_phone'],
            'created_by' => auth()->id(),
            'surveyor_id' => auth()->user()?->hasRole('surveyor') ? auth()->id() : null,
        ]);

        $noClaimsSubTypeId = DB::table('claim_sub_types')->where('name', 'no_claims')->value('id');

        $claim = $client->claims()->create([
            'created_by' => auth()->id(),
            'insurer' => $validated['insurer'],
            'damage_id' => $damageId,
            'claim_sub_type_id' => $noClaimsSubTypeId,
            'claim_no' => 'NCL-' . str_pad((string) $client->id, 6, '0', STR_PAD_LEFT),
        ]);

        // If creator is a surveyor, record pivot association for compatibility
        if (auth()->user()?->hasRole('surveyor')) {
            $claim->surveyors()->attach(auth()->id(), ['role' => 'surveyor']);
        }

        $claim->load([
            'client:id,c_name,c_address,c_phone',
            'status',
            'damageType',
            'surveyors:id,name,license_no',
        ]);

        $responseData = [
            'id' => $claim->id,
            'claim_id' => $claim->id,
            'claim_type' => 'No Claim',
            'insurer' => $claim->insurer,
            'ac' => $claim->ac,
            'created_by' => $claim->created_by,
            'surveyor_id' => $claim->surveyors->first()?->id ?? null,
            'damage_id' => $claim->damage_id,
            'created_at' => $claim->created_at,
            'updated_at' => $claim->updated_at,
            'claim' => $claim,
            'client' => $claim->client,
            'damage_type' => $claim->damageType,
            'surveyor' => $claim->surveyors->first() ?? null,
        ];

        return response()->json([
            'success' => true,
            'message' => 'No claim added successfully',
            'data' => $responseData,
        ], 201);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'c_name' => 'required|string|max:255',
            'c_address' => 'required|string|max:255',
            'c_phone' => 'required|string|max:20',
            'damage' => 'required|string',
            'insurer' => 'nullable|string',
            'sub_type' => 'nullable|string|max:255',
        ]);

        $client = Client::create([
            'c_name' => $validated['c_name'],
            'c_address' => $validated['c_address'],
            'c_phone' => $validated['c_phone'],
            'created_by' => auth()->id(),
        ]);

        // Resolve damage_id from name or display_name
        $damageId = DamageType::where('name', $validated['damage'])
            ->orWhere('display_name', $validated['damage'])
            ->value('id');

        // Create initial claim for this client
        $subType = $validated['sub_type'] ?? null;
        $claimNo = match ($subType) {
            'knock_for_knock' => 'KFK-' . str_pad((string) $client->id, 6, '0', STR_PAD_LEFT),
            default => null,
        };

        $client->claims()->create([
            'damage_id' => $damageId,
            'insurer' => $validated['insurer'] ?? 'Volcussoft Insurance',
            'created_by' => auth()->id(),
            'sub_type' => $subType,
            'claim_no' => $claimNo,
        ]);

        return response()->json($client, 201);
    }

    public function show($id)
    {
        $client = Client::with([
            'claims' => function ($query) {
                $query->with([
                    'damageType',
                    'performaInvoice',
                    'vehicleParticulars',
                    'vehicleParticularsByType',
                    'executiveSummary',
                    'status',
                    'surveyors:id,name,license_no,digital_stamp,digital_signature',
                ])->orderByDesc('id');
            },
            'lossAssessmentSummary',
            'enclosures',
            'vehicleParticulars',
            'vehicleParticularsByType',
            'driverLicenses',
            'driverLicensesByType',
            // FIXED: Use claim relationship with proper select
            'claims.uploadedDocuments' => function ($query) {
                $query->select(
                    'uploaded_documents.id',
                    'uploaded_documents.claim_id',
                    'uploaded_documents.category',
                    'uploaded_documents.original_name',
                    'uploaded_documents.document_title',
                    'uploaded_documents.file_path',
                    'uploaded_documents.file_type',
                    'uploaded_documents.image_width',
                    'uploaded_documents.image_height',
                    'uploaded_documents.uploaded_at'
                )->orderBy('uploaded_documents.id');
            },
            'uploadedPhotos' => function ($query) {
                $query->select('uploaded_photos.id', 'uploaded_photos.claim_id', 'uploaded_photos.original_name', 'uploaded_photos.file_path', 'uploaded_photos.bill_no')
                    ->with('photoMetadata')
                    ->orderBy('uploaded_photos.id', 'asc');
            },
            'deputationQuotation',
            'lossAssessmentItems.tpVehicleParticular',
            'noClaims' => function ($query) {
                $query->with([
                    'damageType',
                    'executiveSummary',
                    'status',
                    'surveyors:id,name,license_no,digital_stamp,digital_signature',
                    'uploadedDocuments' => function ($query) {
                        $query->select(
                            'uploaded_documents.id',
                            'uploaded_documents.claim_id',
                            'uploaded_documents.category',
                            'uploaded_documents.original_name',
                            'uploaded_documents.document_title',
                            'uploaded_documents.file_path',
                            'uploaded_documents.file_type',
                            'uploaded_documents.image_width',
                            'uploaded_documents.image_height',
                            'uploaded_documents.uploaded_at'
                        );
                    }
                ]);
            }
        ])->findOrFail($id);

        return response()->json($client);
    }

    public function publicShow($id, $token = null)
    {
        try {
            // Validate token
            if (!$token || !$this->validateUploadToken($id, $token)) {
                return response()->json([
                    'message' => 'Invalid or expired link',
                    'error' => 'invalid_token'
                ], 403);
            }

            $client = Client::with([
                'claims' => function ($query) {
                    $query->with('damageType')->orderByDesc('id');
                },
                'surveyor:id,name,license_no'
            ])->findOrFail($id);

            // Return only basic information needed for public upload page
            return response()->json([
                'id' => $client->id,
                'c_name' => $client->c_name,
                'c_address' => $client->c_address,
                'c_phone' => $client->c_phone,
                'email' => $client->email,
                'claims' => $client->claims,
                'surveyor' => $client->surveyor,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Client not found',
                'error' => 'invalid_client_id'
            ], 404);
        }
    }

    /**
     * Generate a secure upload token for a client
     */
    public function generateUploadToken($clientId)
    {
        $secret = config('app.key') . '-upload-secret';
        $timestamp = now()->timestamp;
        // Reduce time resolution to minutes to shorten token length
        $timeChunk = intdiv($timestamp, 60);
        // Use first 8 chars of MD5 hash for a shorter but still collision-resistant token
        $hash = substr(hash_hmac('sha256', $clientId . '|' . $timeChunk, $secret), 0, 16);
        // Hex-encode the minute-based timestamp (shorter than full seconds)
        $hexTime = dechex($timeChunk);
        return $hash . $hexTime;
    }

    /**
     * Validate an upload token
     */
    private function isHmacToken($clientId, string $token): bool
    {
        // Try the 16-char-hash interpretation; the hash check in validateUploadToken decides validity.
        $hexTime = substr($token, 16);
        if ($hexTime === '' || !ctype_xdigit($hexTime)) {
            return false;
        }
        $secret = config('app.key') . '-upload-secret';
        $expected = substr(hash_hmac('sha256', $clientId . '|' . hexdec($hexTime), $secret), 0, 16);
        return hash_equals($expected, substr($token, 0, 16));
    }

    private function validateUploadToken($clientId, $token)
    {
        try {
            // Parse: first 8 chars = hash, rest = hex-encoded minute-based timestamp
            // New tokens: 16-char HMAC. Legacy tokens (8-char md5) are still accepted until they expire (7 days).
            $hashLen = (strlen($token) > 8 && ctype_xdigit($token) && $this->isHmacToken($clientId, $token)) ? 16 : 8;
            $hash = substr($token, 0, $hashLen);
            $hexTime = substr($token, $hashLen);
            if ($hexTime === '' || !ctype_xdigit($hexTime)) {
                return false;
            }
            $timeChunk = hexdec($hexTime);
            // Convert back to seconds
            $timestamp = $timeChunk * 60;

            // Check if token is older than 7 days
            $tokenAge = now()->timestamp - $timestamp;
            if ($tokenAge > 604800) { // 7 days in seconds
                return false;
            }

            $secret = config('app.key') . '-upload-secret';
            $expectedHash = $hashLen === 16
                ? substr(hash_hmac('sha256', $clientId . '|' . $timeChunk, $secret), 0, 16)
                : substr(md5($clientId . $secret . $timeChunk), 0, 8);

            return hash_equals($expectedHash, $hash);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Generate upload link for a client
     */
    public function generateUploadLink($id)
    {
        try {
            $client = Client::findOrFail($id);
            $token = $this->generateUploadToken($id);

            // Return only the token, let frontend construct the URL
            return response()->json([
                'success' => true,
                'token' => $token
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Client not found'
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'c_name' => 'required|string|max:255',
            'c_address' => 'required|string|max:255',
            'c_phone' => 'required|string|max:20',
            'c_email' => 'nullable|email',
            'damage' => 'required|string',
            'insurer' => 'nullable|string'
        ]);

        $client = Client::findOrFail($id);
        $client->update([
            'c_name' => $validated['c_name'],
            'c_address' => $validated['c_address'],
            'c_phone' => $validated['c_phone'],
            'email' => $validated['c_email'] ?? $client->email,
        ]);

        // Resolve damage_id from name or display_name
        $damageId = DamageType::where('name', $validated['damage'])
            ->orWhere('display_name', $validated['damage'])
            ->value('id');

        // Update the latest claim
        $claim = $client->claims()->latest()->first();
        if ($claim) {
            $claim->update([
                'damage_id' => $damageId,
                'insurer' => $validated['insurer'] ?? $claim->insurer,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Client updated successfully',
            'client' => $client->load(['claims' => function ($q) {
                $q->with('damageType')->latest()->limit(1);
            }])
        ]);
    }
    public function destroy($id)
    {
        try {
            $client = Client::findOrFail($id);
            $client->delete();
            return response()->json([
                'success' => true,
                'message' => 'Client deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete client: ' . $e->getMessage()
            ], 500);
        }
    }



    public function updateClaim(Request $request, $id)
    {
        $request->validate([
            'c_name' => 'required|string',
            'code' => 'nullable|string|max:255',
            'c_phone' => 'required|digits:10',
            'c_address' => 'required|string',
            'email' => 'required|email',
            'insurer' => 'required|string',
            'damage' => 'required|string',
            'estimated_loss' => 'nullable|numeric',
            'loss_reason' => 'nullable|string'
        ]);

        $claim = Claim::findOrFail($id);

        // Update client data
        $client = $claim->client;
        $client->update([
            'c_name' => $request->c_name,
            'code' => $request->code,
            'c_phone' => $request->c_phone,
            'c_address' => $request->c_address,
            'email' => $request->email
        ]);

        // Update claim data
        $damageId = DamageType::where('name', $request->damage)->orWhere('display_name', $request->damage)->value('id');

        $claim->update([
            'insurer' => $request->insurer,
            'damage_id' => $damageId,
            'estimated_loss' => $request->estimated_loss,
            'loss_reason' => $request->loss_reason
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Claim updated successfully',
            'claim' => $claim->load('client')
        ]);
    }

    public function withdrawClaim(Request $request, $id)
    {
        $validated = $request->validate([
            'withdraw_reason' => 'required|string|max:1000',
        ]);
        $claim = Claim::findOrFail($id);
        $claim->update([
            'withdraw' => true,
            'withdraw_reason' => $validated['withdraw_reason'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Claim withdrawn successfully',
            'claim' => $claim
        ]);
    }

    public function restoreClaim(Request $request, $id)
    {
        $claim = Claim::findOrFail($id);
        $claim->update(['withdraw' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Claim restored successfully',
            'claim' => $claim
        ]);
    }

    public function storeClaim(Request $request)
    {
        $request->validate([
            'c_name' => 'required|string',
            'c_phone' => 'required|string',
            'c_address' => 'required|string',
            'email' => 'required|email',
            'insurer' => 'required|string',
            'damage' => 'required|string',
            'estimated_loss' => 'required|numeric',
            'loss_reason' => 'required|string',
            'claim_type_id' => 'required|exists:claim_types,id'
        ]);

        $damageId = DamageType::where('name', $request->damage)->orWhere('display_name', $request->damage)->value('id');

        // Create client
        $client = Client::create([
            'c_name' => $request->c_name,
            'c_phone' => $request->c_phone,
            'c_address' => $request->c_address,
            'email' => $request->email,
            'created_by' => auth()->id()
        ]);

        // Create claim
        $claim = Claim::create([
            'client_id' => $client->id,
            'claim_type_id' => $request->claim_type_id,
            'insurer' => $request->insurer,
            'damage_id' => $damageId,
            'estimated_loss' => $request->estimated_loss,
            'loss_reason' => $request->loss_reason,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Claim created successfully',
            'claim' => $claim->load('client')
        ], 201);
    }

    public function reportSubmission(Request $request, $id)
    {
        try {
            $claim = Claim::findOrFail($id);

            $validated = $request->validate([
                'stamp' => 'sometimes|boolean',
                'estimated_loss' => 'sometimes|numeric',
                'loss_reason' => 'sometimes|string',
                'remarks' => 'sometimes|string',
                'other_loss_reason' => 'sometimes|string',
                'deputation_date' => 'sometimes|date',
                'deputation_time' => 'sometimes|nullable|string',
                'insurer' => 'sometimes|string|max:255',
                'sub_type' => 'sometimes|string|max:255',
                'report_submitted_at' => 'sometimes|date',
                // Optional PDFs auto-generated on submission (multipart/form-data)
                'report_pdf' => 'sometimes|file|max:20480|mimes:pdf',
                'annex_pdf' => 'sometimes|file|max:20480|mimes:pdf',
                'photos_pdf' => 'sometimes|file|max:20480|mimes:pdf',
            ]);

            $claimData = $validated;
            unset($claimData['report_submitted_at']);
            unset($claimData['report_pdf'], $claimData['annex_pdf'], $claimData['photos_pdf']);
            $claim->update($claimData);

            $claimStatus = ClaimStatus::firstOrCreate(['claim_id' => $claim->id]);
            $claimStatus->update([
                'report_submitted' => 1,
                'report_submitted_at' => $request->report_submitted_at ?: $request->submitted_at ?: now(),
                'report_submitted_by' => auth()->id(),
            ]);

            $user = auth()->user();
            $log = null;
            if ($user) {
                DB::transaction(function () use ($request, $claim, $user, &$log) {
                    // Always create a new row for submission
                    $log = ClaimSubmitRevertLog::create([
                        'claim_id' => $claim->id,
                        'submitted_by' => $user->id,
                        'submitted_by_role' => $user->role ?? null,
                        'submitted_at' => $request->report_submitted_at ?: $request->submitted_at ?: now(),
                        'reverted_at' => null,
                        'reverted_reason' => null,
                        'report_pdf_path' => null,
                        'annex_pdf_path' => null,
                        'photos_pdf_path' => null,
                    ]);

                    $clientId = (int) $claim->client_id;
                    $clientName = (string) ($claim->client?->c_name ?? $claim->loadMissing('client')->client?->c_name ?? 'survey');
                    $clientSlug = Str::slug($clientName ?: 'survey');

                    // Version increments per claim submission log row (including the row we just created).
                    $version = ClaimSubmitRevertLog::where('claim_id', $claim->id)->count();
                    $version = max(1, $version);

                    if ($request->hasFile('report_pdf')) {
                        $log->report_pdf_path = FileUploadService::uploadDocumentAs(
                            $request->file('report_pdf'),
                            $clientId,
                            'survey_report_pdf',
                            "{$clientSlug}_survey_report_v{$version}"
                        );
                    }

                    if ($request->hasFile('annex_pdf')) {
                        $log->annex_pdf_path = FileUploadService::uploadDocumentAs(
                            $request->file('annex_pdf'),
                            $clientId,
                            'annex_pdf',
                            "{$clientSlug}_annex_v{$version}"
                        );
                    }

                    if ($request->hasFile('photos_pdf')) {
                        $log->photos_pdf_path = FileUploadService::uploadDocumentAs(
                            $request->file('photos_pdf'),
                            $clientId,
                            'photos_pdf',
                            "{$clientSlug}_photos_v{$version}"
                        );
                    }

                    if ($log->isDirty(['report_pdf_path', 'annex_pdf_path', 'photos_pdf_path'])) {
                        $log->save();
                    }
                });
            }

            // $currentUserId = auth()->id();
            // $users = User::whereHas('roles', fn($q) => $q->whereIn('name', ['super_admin', 'admin']))
            //     ->where('id', '!=', $currentUserId)
            //     ->get();
            $users = User::query()->whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'super_admin', 'branch_office']))->get();
            if ($users->isNotEmpty()) {
                $client = $claim->client ?: $claim->loadMissing('client')->client;
                Notification::send($users, new ReportSubmittedNotification(
                    $client,
                    $claim,
                    $user?->name ?? ''
                ));
            }

            return response()->json([
                'success' => true,
                'message' => 'Claim updated successfully',
                'claim' => $claim,
                'submission_log' => $log,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Claim not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update claim: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getRevertData($id)
    {
        try {
            $latestLog = ClaimSubmitRevertLog::where('claim_id', $id)->latest('id')->first();

            if (!$latestLog || !$latestLog->reverted_at || !$latestLog->reverted_reason) {
                return response()->json([
                    'success' => true,
                    'data' => null
                ]);
            }

            $submitter = $latestLog->submitter;

            return response()->json([
                'success' => true,
                'data' => [
                    'reverted_at' => $latestLog->reverted_at,
                    'reverted_reason' => $latestLog->reverted_reason,
                    'submitted_by' => $submitter ? $submitter->name : null,
                    'submitted_by_role' => $latestLog->submitted_by_role
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch revert data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function revertClaim(Request $request, $id)
    {
        try {
            $claim = Claim::findOrFail($id);

            $validated = $request->validate([
                'reason' => 'required|string|max:1000'
            ]);

            // Create or update claim status with revert data
            $claimStatus = ClaimStatus::firstOrCreate(['claim_id' => $claim->id]);
            $claimStatus->update([
                'reverted_at' => now(),
                'reverted_reason' => $validated['reason']
            ]);

            $claimStatus->update([
                'report_submitted' => 0,
                'report_submitted_at' => null,
                'report_submitted_by' => auth()->id(),
            ]);

            $user = auth()->user();
            if ($user) {
                // Check if the same user previously submitted this claim (without revert)
                $existingLog = ClaimSubmitRevertLog::where('claim_id', $claim->id)
                    ->where('submitted_by', $user->id)
                    ->whereNotNull('submitted_at')
                    ->whereNull('reverted_at')
                    ->first();

                if ($existingLog) {
                    // Same user submitted before, now reverting - update that row
                    $existingLog->update([
                        'submitted_by_role' => $user->role ?? null,
                        'reverted_at' => now(),
                        'reverted_reason' => $validated['reason'],
                    ]);
                } else {
                    // Different user or no submission found - create new row
                    ClaimSubmitRevertLog::create([
                        'claim_id' => $claim->id,
                        'submitted_by' => $user->id,
                        'submitted_by_role' => $user->role ?? null,
                        'submitted_at' => null,
                        'reverted_at' => now(),
                        'reverted_reason' => $validated['reason'],
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Claim reverted to surveyor successfully',
                'claim_status' => $claimStatus
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Claim not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to revert claim: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getForwardData($id)
    {
        try {
            // When multiple forwards exist for the same claim, return the latest one.
            $reportForward = ReportForward::where('claim_id', $id)->orderByDesc('id')->first();

            if (!$reportForward) {
                return response()->json([
                    'success' => true,
                    'data' => null
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'forwarded_at' => $reportForward->date,
                    'assigned_to' => $reportForward->assigned_to,
                    'remarks' => $reportForward->remarks
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch forward data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function forwardClaim(Request $request, $id)
    {
        try {
            $claim = Claim::with([
                'client',
                'surveyors',
            ])->findOrFail($id);

            $validated = $request->validate([
                'remarks' => 'nullable|string|max:1000',
                'date' => 'nullable|date',
                'assignTo' => 'nullable|exists:users,id'
            ]);

            $status = null;
            if (!empty($validated['assignTo'])) {
                $fromRole = strtolower((string) (auth()->user()?->role ?? ''));
                $assignedUser = User::find($validated['assignTo']);
                $toRole = strtolower((string) ($assignedUser?->role ?? ''));

                if ($fromRole && $toRole) {
                    $status = "{$fromRole} to {$toRole}";
                } elseif ($toRole) {
                    $status = "forwarded to {$toRole}";
                }
            }

            // Always create a new forward row so we keep full routing history
            // (who forwarded to whom, and when) instead of overwriting.
            $reportForward = ReportForward::create([
                'claim_id' => $claim->id,
                'client_id' => $claim->client_id,
                'forwarded_by' => auth()->id(),
                'remarks' => $validated['remarks'] ?? null,
                'date' => $validated['date'] ?? now(),
                'assigned_to' => $validated['assignTo'] ?? null,
                'status' => $status,
            ]);

            // Update claim_status if the current user is checker or verifier and they assigned to another user
            if (in_array($fromRole, ['checker', 'verifier']) && !empty($validated['assignTo'])) {
                ClaimStatus::updateOrCreate(
                    ['claim_id' => $claim->id],
                    [
                        'report_checked' => 1,
                        'report_checked_at' => now(),
                        'report_checked_by' => auth()->id(),
                    ]
                );
            }

            // Update claim_status if forwarded to finance or accountant user
            if (in_array($toRole, ['finance', 'accountant']) && !empty($validated['assignTo'])) {
                ClaimStatus::updateOrCreate(
                    ['claim_id' => $claim->id],
                    [
                        'forward_to_account' => 1,
                        'forward_to_account_at' => now(),
                        'forwarded_to_account_by' => auth()->id(),
                    ]
                );
            }

            $reportForward->loadMissing(['assignedUser', 'forwardedByUser', 'client', 'claim']);

            $recipients = collect();

            if (!empty($validated['assignTo'])) {
                $assignedUser = User::find($validated['assignTo']);
                if ($assignedUser instanceof User) {
                    $recipients->push($assignedUser);
                }
            }

            $currentUserId = auth()->id();
            $recipients = $recipients
                ->concat($claim->surveyors)
                ->when(
                    $claim->surveyors->first(),
                    fn($collection) => $collection->push($claim->surveyors->first())
                )
                ->filter(fn($user) => $user instanceof User && $user->id !== $currentUserId)
                ->unique('id')
                ->values();

            if ($recipients->isEmpty() && $claim->client?->surveyor_id) {
                $fallbackSurveyor = User::where('id', $claim->client->surveyor_id)
                    ->whereHas('roles', fn($q) => $q->where('name', 'surveyor'))
                    ->where('id', '!=', $currentUserId)
                    ->first();

                if ($fallbackSurveyor) {
                    $recipients = collect([$fallbackSurveyor]);
                }
            }

            if ($recipients->isNotEmpty()) {
                try {
                    Notification::send(
                        $recipients,
                        new ReportForwardedToSurveyorNotification($claim->client, $claim, $reportForward)
                    );
                } catch (\Throwable $mailException) {
                }
            } else {
            }

            return response()->json([
                'success' => true,
                'message' => 'Claim forwarded successfully',
                'report_forward' => $reportForward
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Claim not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to forward claim', [
                'claim_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to forward claim: ' . $e->getMessage()
            ], 500);
        }
    }
    public function getClaimNote($id)
    {
        try {
            $claim = $this->claimRepo->getClaimForNote($id);

            return response()->json([
                'success' => true,
                'data' => new ClaimNoteResource($claim)
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Claim not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch claim note: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getClaimNoteDocument($id)
    {
        return $this->getClaimNote($id);
    }

    public function approveClaim(Request $request, $id)
    {
        try {
            $claim = Claim::findOrFail($id);

            $validated = $request->validate([
                'approve_remark' => 'nullable|string|max:1000',
                'remarks' => 'nullable|string|max:1000',
                'date' => 'nullable|date',
                'status' => 'nullable|string',
                'claim_approved' => 'nullable|boolean',
                'claim_approved_at' => 'nullable|date'
            ]);

            // Create or update claim status with approve data
            $claimStatus = ClaimStatus::firstOrCreate(['claim_id' => $claim->id]);

            // If claim_approved is explicitly provided, use it; otherwise default to 1 (approved)
            $claimApproved = $validated['claim_approved'] ?? true;
            $claimApprovedAt = $validated['claim_approved_at'] ?? ($validated['date'] ?? now());

            $claimStatus->update([
                'approve_remark' => $validated['approve_remark'] ?? null,
                'claim_approved' => $claimApproved ? 1 : 0,
                'claim_approved_at' => $claimApproved ? $claimApprovedAt : null,

                // 'report_checked' => $claimApproved ? 1 : ($claimStatus->report_checked ?? 0),
                // 'report_checked_at' => $claimApproved ? ($claimStatus->report_checked_at ?? now()) : $claimStatus->report_checked_at,
                // 'report_checked_by' => $claimApproved ? ($claimStatus->report_checked_by ?? auth()->id()) : $claimStatus->report_checked_by,

                'approved_by' => $claimApproved ? auth()->id() : $claimStatus->approved_by,
                'report_checked' => $claimApproved ? 1 : ($claimStatus->report_checked ?? 0),
                'report_checked_at' => $claimApproved ? now() : $claimStatus->report_checked_at,
                'report_checked_by' => $claimApproved ? auth()->id() : $claimStatus->report_checked_by,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Claim approved successfully',
                'claim_status' => $claimStatus
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Claim not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve claim: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getApproveData($id)
    {
        try {
            $claimStatus = ClaimStatus::where('claim_id', $id)->first();

            if (!$claimStatus) {
                return response()->json([
                    'success' => true,
                    'data' => null
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'approved_at' => $claimStatus->claim_approved_at,
                    'claim_approved' => $claimStatus->claim_approved,
                    'approve_remark' => $claimStatus->approve_remark
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch approve data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function kycList(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 500), 1000));
        $search = trim((string) $request->query('search', ''));

        $clients = Client::select('id', 'c_name', 'c_phone', 'c_address', 'email', 'kyc_status', 'active_status', 'customer_status', 'kyc_verified_at')
            ->with([
                'kycDetail:id,client_id,name_np,pan_vat_no,customer_type_id,citizenship_no,national_id_no,email_id,province_id,district_id,local_level_id,ward_no',
                'kycDetail.customerType:id,value_en',
                'kycDetail.district:id,name',
                'kycDetail.localLevel:id,name',
            ])
            ->withCount(['kycDetail', 'familyDetail', 'companyDetail', 'branches', 'directors', 'signatories', 'policies'])
            ->withCount(['policies as effective_policies_count' => fn ($query) => $query
                ->whereNotNull('verified_at')
                ->whereNull('credit_note_generated_at')
                ->whereDate('policy_period_from', '<=', now())
                ->whereDate('policy_period_to', '>=', now())
            ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(function ($builder) use ($like) {
                    $builder->where('c_name', 'like', $like)
                        ->orWhere('c_phone', 'like', $like)
                        ->orWhereHas('kycDetail', fn ($kyc) => $kyc->where('name_np', 'like', $like));
                });
            })
            ->latest('id')
            ->paginate($perPage);

        $clients->getCollection()->transform(function (Client $client) {
            $client->name_np = $client->kycDetail?->name_np;
            $client->pan_vat_no = $client->kycDetail?->pan_vat_no;
            $client->customer_type = $client->kycDetail?->customerType?->value_en;
            $client->email_id = $client->kycDetail?->email_id;
            $client->citizenship_number = $client->kycDetail?->citizenship_no;
            $client->national_id = $client->kycDetail?->national_id_no;
            $kyc = $client->kycDetail;
            $addressParts = array_filter([
                $kyc?->localLevel?->name && $kyc?->ward_no
                    ? $kyc->localLevel->name . '-' . $kyc->ward_no
                    : ($kyc?->localLevel?->name),
                $kyc?->district?->name,
                $kyc?->province_id ? Client::getProvinceName((int) $kyc->province_id, 'en') : null,
            ]);
            $client->c_address = implode(', ', $addressParts);
            $client->active_status = $client->effective_policies_count > 0 ? 'active' : 'deactive';
            if ($client->kyc_status === 'verified' || $client->kyc_verified_at) {
                $client->kyc_status_label = 'Verified';
            } elseif (!$client->kyc_detail_count) {
                $client->kyc_status_label = 'Remaining';
            } elseif (
                $client->family_detail_count > 0 &&
                $client->company_detail_count > 0 &&
                $client->branches_count > 0 &&
                $client->directors_count > 0 &&
                $client->signatories_count > 0
            ) {
                $client->kyc_status_label = 'Completed';
            } elseif (
                $client->family_detail_count > 0 ||
                $client->company_detail_count > 0 ||
                $client->branches_count > 0 ||
                $client->directors_count > 0 ||
                $client->signatories_count > 0
            ) {
                $client->kyc_status_label = 'Pending';
            } else {
                $client->kyc_status_label = 'Started';
            }

            return $client;
        });

        return response()->json($clients);
    }
}
