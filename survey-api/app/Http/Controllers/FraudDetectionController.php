<?php

namespace App\Http\Controllers;

use App\Models\BlacklistedVehicle;
use App\Models\Claim;
use App\Models\PolicyDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FraudDetectionController extends Controller
{
    public function policyLevel(Request $request)
    {
        $search = $request->get('search');
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        $query = PolicyDetail::with([
            'claim.client',
            'claim.damageType',
        ])
            ->whereNotNull('date_of_incident')
            ->whereNotNull('period_cover_start')
            ->whereRaw('date_of_incident >= period_cover_start')
            ->whereRaw('date_of_incident <= DATE_ADD(period_cover_start, INTERVAL 30 DAY)');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('policy_no', 'like', "%{$search}%")
                    ->orWhereHas('claim', fn($q2) => $q2->where('claim_no', 'like', "%{$search}%"))
                    ->orWhereHas(
                        'claim.client',
                        fn($q2) => $q2
                            ->where('c_name', 'like', "%{$search}%")
                            ->orWhere('c_phone', 'like', "%{$search}%")
                    );
            });
        }

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        $data = $paginated->getCollection()->map(function ($policy) {
            $claim = $policy->claim;
            $diff = \Carbon\Carbon::parse($policy->period_cover_start)
                ->diffInDays(\Carbon\Carbon::parse($policy->date_of_incident));

            return [
                'claim_id'           => $claim->id,
                'claim_no'           => $claim->claim_no,
                'policy_no'          => $policy->policy_no,
                'insured_name'       => $claim->client?->c_name,
                'phone'              => $claim->client?->c_phone,
                'damage_type'        => $claim->damageType?->display_name,
                'date_of_incident'   => $policy->date_of_incident?->format('Y-m-d'),
                'period_cover_start' => $policy->period_cover_start?->format('Y-m-d'),
                'days_difference'    => $diff,
            ];
        });

        return response()->json([
            'success'      => true,
            'data'         => $data,
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'per_page'     => $paginated->perPage(),
        ]);
    }

    public function accidentLevel(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $flagType = strtolower(trim((string) $request->get('flag_type', 'all')));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'occurrence_count')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';

        $allowedFlagTypes = ['all', 'garage', 'driver', 'license', 'ratings'];
        if (! in_array($flagType, $allowedFlagTypes, true)) {
            $flagType = 'all';
        }

        $allowedSortFields = [
            'claim_id',
            'claim_no',
            'policy_no',
            'driver_name',
            'license_no',
            'garage_name',
            'flag_type',
            'flag_reason',
            'occurrence_count',
            'accident_date',
            'created_at',
            'avg_rating',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'occurrence_count';
        }

        if ($flagType === 'ratings') {
            $query = DB::table('surveyor_workshop_rates as swr')
                ->leftJoin('workshops as w', 'w.id', '=', 'swr.workshop_id')
                ->selectRaw('
                    swr.workshop_id,
                    COALESCE(w.name, swr.workshop_name) as garage_name,
                    AVG(swr.workshop_fairness) as avg_rating,
                    COUNT(*) as occurrence_count,
                    MAX(swr.created_at) as created_at
                ')
                ->whereNotNull('swr.workshop_fairness')
                ->groupBy('swr.workshop_id', 'w.name', 'swr.workshop_name');

            if ($search !== '') {
                $query->where(function ($builder) use ($search) {
                    $like = '%' . $search . '%';
                    $builder->where('w.name', 'like', $like)
                        ->orWhere('swr.workshop_name', 'like', $like);
                });
            }

            if ($sortBy === 'occurrence_count') {
                $query->orderBy('occurrence_count', $sortDirection);
            } elseif ($sortBy === 'avg_rating') {
                $query->orderBy('avg_rating', $sortDirection);
            } else {
                $query->orderBy('garage_name', 'asc');
            }

            $paginated = $query->paginate($perPage, ['*'], 'page', $page);

            $data = $paginated->getCollection()->map(function ($row) {
                $avgRating = round((float) $row->avg_rating, 2);

                if ($avgRating <= 20) {
                    $riskLevel = 'High Risk';
                } elseif ($avgRating <= 50) {
                    $riskLevel = 'Moderate';
                } elseif ($avgRating <= 80) {
                    $riskLevel = 'Normal';
                } else {
                    $riskLevel = 'Excellent';
                }

                return [
                    'workshop_id' => $row->workshop_id,
                    'garage_name' => $row->garage_name,
                    'avg_rating' => $avgRating,
                    'flag_type' => 'ratings',
                    'flag_type_label' => 'Rating',
                    'flag_reason' => $riskLevel,
                    'occurrence_count' => (int) $row->occurrence_count,
                    'created_at' => $row->created_at,
                ];
            });

            return response()->json([
                'success'      => true,
                'data'         => $data,
                'total'        => $paginated->total(),
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
            ]);
        }

        $query = $this->buildAccidentFlagQuery();

        if ($flagType !== 'all') {
            $query->where('flag_type', $flagType);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where('claim_no', 'like', $like)
                    ->orWhere('policy_no', 'like', $like)
                    ->orWhere('driver_name', 'like', $like)
                    ->orWhere('license_no', 'like', $like)
                    ->orWhere('garage_name', 'like', $like)
                    ->orWhere('flag_type', 'like', $like)
                    ->orWhere('flag_reason', 'like', $like);
            });
        }

        $query->orderBy($sortBy, $sortDirection)
            ->orderByDesc('occurrence_count')
            ->orderByDesc('accident_date')
            ->orderByDesc('claim_id');

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        $flagTypeLabels = [
            'garage' => 'Garage',
            'driver' => 'Driver',
            'license' => 'License',
        ];

        $data = $paginated->getCollection()->map(function ($row) use ($flagTypeLabels) {
            return [
                'claim_id' => $row->claim_id,
                'claim_no' => $row->claim_no,
                'policy_no' => $row->policy_no,
                'driver_name' => $row->driver_name,
                'license_no' => $row->license_no,
                'garage_name' => $row->garage_name,
                'flag_type' => $row->flag_type,
                'flag_type_label' => $flagTypeLabels[$row->flag_type] ?? ucfirst((string) $row->flag_type),
                'flag_reason' => $row->flag_reason,
                'occurrence_count' => (int) $row->occurrence_count,
                'accident_date' => $row->accident_date,
                'created_at' => $row->created_at,
            ];
        });

        return response()->json([
            'success'      => true,
            'data'         => $data,
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'per_page'     => $paginated->perPage(),
        ]);
    }

    public function highestClaims(Request $request)
    {
        $search = $request->get('search');
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        $query = Claim::with(['client', 'damageType', 'policyDetail'])
            ->whereNotNull('estimated_loss')
            ->where('estimated_loss', '>=', 100000)
            ->orderByDesc('estimated_loss');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('claim_no', 'like', "%{$search}%")
                    ->orWhereHas('policyDetail', fn($pq) => $pq->where('policy_no', 'like', "%{$search}%"))
                    ->orWhereHas('client', fn($cq) => $cq->where('c_name', 'like', "%{$search}%")->orWhere('c_phone', 'like', "%{$search}%"));
            });
        }

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        $data = $paginated->getCollection()->map(function ($claim) {
            return [
                'claim_id'     => $claim->id,
                'claim_no'     => $claim->claim_no,
                'policy_no'    => $claim->policyDetail?->policy_no,
                'insured_name' => $claim->client?->c_name,
                'phone'        => $claim->client?->c_phone,
                'damage_type'   => $claim->damageType?->display_name,
                'claim_amount'  => (float) $claim->estimated_loss,
            ];
        });

        return response()->json([
            'success'      => true,
            'data'         => $data,
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'per_page'     => $paginated->perPage(),
        ]);
    }

    public function multipleClaims(Request $request)
    {
        $search = $request->get('search');
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        $groupQuery = Claim::query()
            ->select('client_id', DB::raw('COUNT(*) as claim_count'), DB::raw('MIN(created_at) as first_claim_at'), DB::raw('MAX(created_at) as last_claim_at'))
            ->with('client')
            ->groupBy('client_id')
            ->havingRaw('COUNT(*) >= 2')
            ->havingRaw('TIMESTAMPDIFF(DAY, MIN(created_at), MAX(created_at)) <= 365')
            ->orderByRaw('COUNT(*) DESC')
            ->orderByRaw('MAX(created_at) DESC');

        if ($search) {
            $groupQuery->where(function ($q) use ($search) {
                $q->whereHas('client', fn($cq) => $cq->where('c_name', 'like', "%{$search}%")->orWhere('c_phone', 'like', "%{$search}%"));
            });
        }

        $paginated = $groupQuery->paginate($perPage, ['*'], 'page', $page);
        $clientIds = $paginated->getCollection()->pluck('client_id')->all();

        $claimsByClient = Claim::with(['client', 'policyDetail'])
            ->whereIn('client_id', $clientIds)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('client_id');

        $data = $paginated->getCollection()->map(function ($group) use ($claimsByClient) {
            $claims = $claimsByClient->get($group->client_id, collect());
            $first = $claims->first();
            $totalClaimed = $claims->sum(fn($claim) => (float) ($claim->estimated_loss ?? 0));
            $totalAssigned = $claims->sum(fn($claim) => (float) ($claim->policyDetail?->sum_insured ?? 0));

            return [
                'claim_no' => $first?->claim_no,
                'policy_no' => $first?->policyDetail?->policy_no,
                'insured_name' => $first?->client?->c_name,
                'phone' => $first?->client?->c_phone,
                'claim_count' => (int) $group->claim_count,
                'total_claimed_amount' => $totalClaimed,
                'total_assigned_amount' => $totalAssigned,
                'claims' => $claims->map(function ($claim) {
                    return [
                        'claim_id' => $claim->id,
                        'claim_no' => $claim->claim_no,
                        'policy_no' => $claim->policyDetail?->policy_no,
                        'incident_date' => $claim->policyDetail?->date_of_incident?->format('Y-m-d'),
                        'claimed_amount' => (float) ($claim->estimated_loss ?? 0),
                        'assigned_amount' => (float) ($claim->policyDetail?->sum_insured ?? 0),
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success'      => true,
            'data'         => $data,
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'per_page'     => $paginated->perPage(),
        ]);
    }

    private function buildAccidentFlagQuery()
    {
        $garageThreshold = max(1, (int) config('fraud.accident_level.garage_repeat_threshold', 2));
        $driverThreshold = max(1, (int) config('fraud.accident_level.driver_repeat_threshold', 2));
        $licenseThreshold = max(1, (int) config('fraud.accident_level.license_repeat_threshold', 2));

        $claimDetails = $this->buildClaimDetailsSubquery();

        $garageQuery = $this->buildRepeatedSignalBranch(
            sourceQuery: $this->buildGarageSignalRowsQuery(),
            claimDetailsQuery: $claimDetails,
            threshold: $garageThreshold,
            flagType: 'garage',
            signalLabel: 'Garage',
            scopeLabel: 'accident reports',
            occurrenceColumn: 'claim_id'
        );

        $driverQuery = $this->buildRepeatedSignalBranch(
            sourceQuery: $this->buildDriverSignalRowsQuery(),
            claimDetailsQuery: $claimDetails,
            threshold: $driverThreshold,
            flagType: 'driver',
            signalLabel: 'Driver',
            scopeLabel: 'accident reports',
            occurrenceColumn: 'claim_id'
        );

        $licenseQuery = $this->buildRepeatedSignalBranch(
            sourceQuery: $this->buildLicenseSignalRowsQuery(),
            claimDetailsQuery: $claimDetails,
            threshold: $licenseThreshold,
            flagType: 'license',
            signalLabel: 'License number',
            scopeLabel: 'accident reports',
            occurrenceColumn: 'claim_id'
        );

        $union = $garageQuery
            ->unionAll($driverQuery)
            ->unionAll($licenseQuery);

        return DB::query()->fromSub($union, 'accident_flags');
    }

    private function buildRepeatedSignalBranch(
        \Illuminate\Database\Query\Builder $sourceQuery,
        \Illuminate\Database\Query\Builder $claimDetailsQuery,
        int $threshold,
        string $flagType,
        string $signalLabel,
        string $scopeLabel,
        string $occurrenceColumn = 'claim_id'
    ) {
        $signalCounts = DB::query()
            ->fromSub($sourceQuery, 'signal_rows')
            ->selectRaw("signal_key, MIN(signal_value) as signal_value, COUNT(DISTINCT {$occurrenceColumn}) as occurrence_count")
            ->groupBy('signal_key')
            ->havingRaw("COUNT(DISTINCT {$occurrenceColumn}) >= ?", [$threshold]);

        return DB::query()
            ->fromSub($sourceQuery, 'signal_rows')
            ->joinSub($signalCounts, 'signal_counts', function ($join) {
                $join->on('signal_rows.signal_key', '=', 'signal_counts.signal_key');
            })
            ->joinSub($claimDetailsQuery, 'claim_details', function ($join) {
                $join->on('claim_details.claim_id', '=', 'signal_rows.claim_id');
            })
            ->selectRaw(
                "
                signal_rows.claim_id,
                claim_details.claim_no,
                claim_details.policy_no,
                claim_details.vehicle_number,
                CASE WHEN ? = 'driver' THEN signal_rows.signal_value ELSE claim_details.driver_name END as driver_name,
                CASE WHEN ? = 'license' THEN signal_rows.signal_value ELSE claim_details.license_no END as license_no,
                CASE WHEN ? = 'garage' THEN signal_rows.signal_value ELSE claim_details.garage_name END as garage_name,
                CASE WHEN ? = 'chassis' THEN signal_rows.signal_value ELSE claim_details.chassis_no END as chassis_no,
                CASE WHEN ? = 'engine' THEN signal_rows.signal_value ELSE claim_details.engine_no END as engine_no,
                NULL as quotation_amount,
                NULL as assessed_amount,
                NULL as difference_amount,
                NULL as difference_percent,
                ? as flag_type,
                CONCAT(?, ' repeated across ', signal_counts.occurrence_count, ' ', ?) as flag_reason,
                signal_counts.occurrence_count,
                claim_details.accident_date,
                claim_details.created_at
                ",
                [$flagType, $flagType, $flagType, $flagType, $flagType, $flagType, $signalLabel, $scopeLabel]
            );
    }

    public function documentLevel(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $flagType = strtolower(trim((string) $request->get('flag_type', 'all')));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'occurrence_count')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';

        $allowedFlagTypes = ['all', 'chassis', 'engine', 'quotation_gap'];
        if (! in_array($flagType, $allowedFlagTypes, true)) {
            $flagType = 'all';
        }

        $allowedSortFields = [
            'claim_id',
            'claim_no',
            'policy_no',
            'vehicle_number',
            'chassis_no',
            'engine_no',
            'quotation_amount',
            'assessed_amount',
            'difference_amount',
            'difference_percent',
            'flag_type',
            'flag_reason',
            'occurrence_count',
            'accident_date',
            'created_at',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'occurrence_count';
        }

        $query = $this->buildDocumentFlagQuery();

        if ($flagType !== 'all') {
            $query->where('flag_type', $flagType);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where('claim_no', 'like', $like)
                    ->orWhere('policy_no', 'like', $like)
                    ->orWhere('vehicle_number', 'like', $like)
                    ->orWhere('chassis_no', 'like', $like)
                    ->orWhere('engine_no', 'like', $like)
                    ->orWhere('flag_type', 'like', $like)
                    ->orWhere('flag_reason', 'like', $like);
            });
        }

        $query->orderBy($sortBy, $sortDirection)
            ->orderByDesc('occurrence_count')
            ->orderByDesc('accident_date')
            ->orderByDesc('claim_id');

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        $flagTypeLabels = [
            'chassis' => 'Chassis',
            'engine' => 'Engine',
            'quotation_gap' => 'Quotation Gap',
        ];

        $data = $paginated->getCollection()->map(function ($row) use ($flagTypeLabels) {
            $flagReason = $row->flag_reason;

            if ($row->flag_type === 'quotation_gap') {
                $quotationAmount = (float) ($row->quotation_amount ?? 0);
                $assessedAmount = (float) ($row->assessed_amount ?? 0);
                $differenceAmount = (float) ($row->difference_amount ?? 0);
                $differencePercent = $row->difference_percent !== null ? number_format((float) $row->difference_percent, 2) : null;

                $flagReason = 'Initial quotation ' . number_format($quotationAmount, 2)
                    . ' and Final quotation ' . number_format($assessedAmount, 2)
                    . ' differ by ' . number_format($differenceAmount, 2)
                    . ($differencePercent !== null ? ' (' . $differencePercent . '%)' : '')
                    . '.';
            }

            return [
                'claim_id' => $row->claim_id,
                'claim_no' => $row->claim_no,
                'policy_no' => $row->policy_no,
                'vehicle_number' => $row->vehicle_number,
                'chassis_no' => $row->chassis_no,
                'engine_no' => $row->engine_no,
                'quotation_amount' => $row->quotation_amount,
                'assessed_amount' => $row->assessed_amount,
                'difference_amount' => $row->difference_amount,
                'difference_percent' => $row->difference_percent,
                'flag_type' => $row->flag_type,
                'flag_type_label' => $flagTypeLabels[$row->flag_type] ?? ucfirst((string) $row->flag_type),
                'flag_reason' => $flagReason,
                'occurrence_count' => (int) $row->occurrence_count,
                'accident_date' => $row->accident_date,
                'created_at' => $row->created_at,
            ];
        });

        return response()->json([
            'success'      => true,
            'data'         => $data,
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'per_page'     => $paginated->perPage(),
        ]);
    }

    public function claimsByInvestigator(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'claim_count')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $threshold = max(1, (int) config('fraud.miscellaneous.claims_by_investigator_threshold', 3));

        $allowedSortFields = [
            'investigator_name',
            'claim_count',
            'total_claim_amount',
            'first_claim_at',
            'last_claim_at',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'claim_count';
        }

        $query = DB::query()
            ->fromSub($this->buildMiscellaneousClaimRowsQuery(), 'claim_rows')
            ->when($search !== '', function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where(function ($q) use ($like) {
                    $q->where('investigator_name', 'like', $like)
                        ->orWhere('insured_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('claim_no', 'like', $like)
                        ->orWhere('policy_no', 'like', $like);
                });
            })
            ->selectRaw('investigator_id, investigator_name, COUNT(DISTINCT claim_id) as claim_count, SUM(COALESCE(estimated_loss, 0)) as total_claim_amount, MIN(incident_at) as first_claim_at, MAX(incident_at) as last_claim_at')
            ->groupBy('investigator_id', 'investigator_name')
            ->havingRaw('COUNT(DISTINCT claim_id) >= ?', [$threshold]);

        $query->orderBy($sortBy, $sortDirection)
            ->orderByDesc('claim_count')
            ->orderByDesc('last_claim_at')
            ->orderByDesc('investigator_id');

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);
        $investigatorIds = $paginated->getCollection()->pluck('investigator_id')->filter()->unique()->values()->all();
        $claimsByInvestigator = $this->loadMiscellaneousClaimDetails($investigatorIds, 'investigator_id');

        $data = $paginated->getCollection()->map(function ($row) use ($claimsByInvestigator) {
            $claims = $claimsByInvestigator->get($row->investigator_id, collect());

            return [
                'investigator_id' => $row->investigator_id,
                'investigator_name' => $row->investigator_name,
                'claim_count' => (int) $row->claim_count,
                'total_claim_amount' => (float) $row->total_claim_amount,
                'first_claim_at' => $row->first_claim_at,
                'last_claim_at' => $row->last_claim_at,
                'claims' => $claims->map(function ($claim) {
                    return [
                        'claim_id' => $claim->claim_id,
                        'claim_no' => $claim->claim_no,
                        'policy_no' => $claim->policy_no,
                        'insured_name' => $claim->insured_name,
                        'phone' => $claim->phone,
                        'vehicle_number' => $claim->vehicle_number,
                        'estimated_loss' => (float) $claim->estimated_loss,
                        'incident_date' => $claim->incident_date,
                        'place_of_incident' => $claim->place_of_incident,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    public function highFrequencyZones(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'claim_count')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $threshold = max(1, (int) config('fraud.miscellaneous.high_frequency_zone_threshold', 3));

        $allowedSortFields = [
            'zone_name',
            'claim_count',
            'total_claim_amount',
            'first_incident_at',
            'last_incident_at',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'claim_count';
        }

        $query = DB::query()
            ->fromSub($this->buildMiscellaneousClaimRowsQuery(), 'claim_rows')
            ->when($search !== '', function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where(function ($q) use ($like) {
                    $q->where('zone_name', 'like', $like)
                        ->orWhere('insured_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('claim_no', 'like', $like)
                        ->orWhere('policy_no', 'like', $like);
                });
            })
            ->selectRaw('zone_name, COUNT(DISTINCT claim_id) as claim_count, SUM(COALESCE(estimated_loss, 0)) as total_claim_amount, MIN(incident_at) as first_incident_at, MAX(incident_at) as last_incident_at')
            ->groupBy('zone_name')
            ->havingRaw('COUNT(DISTINCT claim_id) >= ?', [$threshold]);

        $query->orderBy($sortBy, $sortDirection)
            ->orderByDesc('claim_count')
            ->orderByDesc('last_incident_at')
            ->orderBy('zone_name');

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);
        $zoneNames = $paginated->getCollection()->pluck('zone_name')->filter()->unique()->values()->all();
        $claimsByZone = $this->loadMiscellaneousClaimDetails($zoneNames, 'zone_name');

        $data = $paginated->getCollection()->map(function ($row) use ($claimsByZone) {
            $claims = $claimsByZone->get($row->zone_name, collect());

            return [
                'zone_name' => $row->zone_name,
                'claim_count' => (int) $row->claim_count,
                'total_claim_amount' => (float) $row->total_claim_amount,
                'first_incident_at' => $row->first_incident_at,
                'last_incident_at' => $row->last_incident_at,
                'claims' => $claims->map(function ($claim) {
                    return [
                        'claim_id' => $claim->claim_id,
                        'claim_no' => $claim->claim_no,
                        'policy_no' => $claim->policy_no,
                        'insured_name' => $claim->insured_name,
                        'phone' => $claim->phone,
                        'vehicle_number' => $claim->vehicle_number,
                        'estimated_loss' => (float) $claim->estimated_loss,
                        'incident_date' => $claim->incident_date,
                        'place_of_incident' => $claim->place_of_incident,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    public function repeatOffenders(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'claim_count')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $threshold = max(1, (int) config('fraud.miscellaneous.repeat_offender_threshold', 2));

        $allowedSortFields = [
            'insured_name',
            'claim_count',
            'total_claim_amount',
            'first_claim_at',
            'last_claim_at',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'claim_count';
        }

        $query = DB::query()
            ->fromSub($this->buildMiscellaneousClaimRowsQuery(), 'claim_rows')
            ->when($search !== '', function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where(function ($q) use ($like) {
                    $q->where('insured_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('claim_no', 'like', $like)
                        ->orWhere('policy_no', 'like', $like)
                        ->orWhere('vehicle_number', 'like', $like);
                });
            })
            ->selectRaw('client_id, insured_name, phone, COUNT(DISTINCT claim_id) as claim_count, SUM(COALESCE(estimated_loss, 0)) as total_claim_amount, MIN(incident_at) as first_claim_at, MAX(incident_at) as last_claim_at')
            ->groupBy('client_id', 'insured_name', 'phone')
            ->havingRaw('COUNT(DISTINCT claim_id) >= ?', [$threshold]);

        $query->orderBy($sortBy, $sortDirection)
            ->orderByDesc('claim_count')
            ->orderByDesc('last_claim_at')
            ->orderByDesc('client_id');

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);
        $clientIds = $paginated->getCollection()->pluck('client_id')->filter()->unique()->values()->all();
        $claimsByClient = $this->loadMiscellaneousClaimDetails($clientIds, 'client_id');

        $data = $paginated->getCollection()->map(function ($row) use ($claimsByClient) {
            $claims = $claimsByClient->get($row->client_id, collect());

            return [
                'insured_name' => $row->insured_name,
                'phone' => $row->phone,
                'claim_count' => (int) $row->claim_count,
                'total_claim_amount' => (float) $row->total_claim_amount,
                'first_claim_at' => $row->first_claim_at,
                'last_claim_at' => $row->last_claim_at,
                'claims' => $claims->map(function ($claim) {
                    return [
                        'claim_id' => $claim->claim_id,
                        'claim_no' => $claim->claim_no,
                        'policy_no' => $claim->policy_no,
                        'insured_name' => $claim->insured_name,
                        'phone' => $claim->phone,
                        'vehicle_number' => $claim->vehicle_number,
                        'estimated_loss' => (float) $claim->estimated_loss,
                        'incident_date' => $claim->incident_date,
                        'place_of_incident' => $claim->place_of_incident,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    public function duplicateAccidents(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'claim_count')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $threshold = max(1, (int) config('fraud.miscellaneous.duplicate_accident_threshold', 2));

        $allowedSortFields = [
            'vehicle_number',
            'incident_date',
            'claim_count',
            'total_claim_amount',
            'last_incident_at',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'claim_count';
        }

        $query = DB::query()
            ->fromSub($this->buildMiscellaneousClaimRowsQuery(), 'claim_rows')
            ->when($search !== '', function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where(function ($q) use ($like) {
                    $q->where('vehicle_number', 'like', $like)
                        ->orWhere('insured_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('claim_no', 'like', $like)
                        ->orWhere('policy_no', 'like', $like);
                });
            })
            ->selectRaw('duplicate_key, vehicle_number, incident_date, COUNT(DISTINCT claim_id) as claim_count, SUM(COALESCE(estimated_loss, 0)) as total_claim_amount, MIN(incident_at) as first_incident_at, MAX(incident_at) as last_incident_at')
            ->groupBy('duplicate_key', 'vehicle_number', 'incident_date')
            ->havingRaw('COUNT(DISTINCT claim_id) >= ?', [$threshold]);

        $query->orderBy($sortBy, $sortDirection)
            ->orderByDesc('claim_count')
            ->orderByDesc('last_incident_at')
            ->orderByDesc('duplicate_key');

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);
        $keys = $paginated->getCollection()->pluck('duplicate_key')->filter()->unique()->values()->all();
        $claimsByKey = $this->loadMiscellaneousClaimDetails($keys, 'duplicate_key');

        $data = $paginated->getCollection()->map(function ($row) use ($claimsByKey) {
            $claims = $claimsByKey->get($row->duplicate_key, collect());

            return [
                'duplicate_key' => $row->duplicate_key,
                'vehicle_number' => $row->vehicle_number,
                'incident_date' => $row->incident_date,
                'claim_count' => (int) $row->claim_count,
                'total_claim_amount' => (float) $row->total_claim_amount,
                'first_incident_at' => $row->first_incident_at,
                'last_incident_at' => $row->last_incident_at,
                'claims' => $claims->map(function ($claim) {
                    return [
                        'claim_id' => $claim->claim_id,
                        'claim_no' => $claim->claim_no,
                        'policy_no' => $claim->policy_no,
                        'insured_name' => $claim->insured_name,
                        'phone' => $claim->phone,
                        'vehicle_number' => $claim->vehicle_number,
                        'estimated_loss' => (float) $claim->estimated_loss,
                        'incident_date' => $claim->incident_date,
                        'place_of_incident' => $claim->place_of_incident,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    public function suspiciousClaimants(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'total_claim_amount')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $threshold = max(1, (int) config('fraud.miscellaneous.suspicious_claimant_threshold', 3));
        $lossThreshold = max(1, (float) config('fraud.miscellaneous.suspicious_claimant_loss_threshold', 100000));

        $allowedSortFields = [
            'insured_name',
            'claim_count',
            'total_claim_amount',
            'avg_claim_amount',
            'last_claim_at',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'total_claim_amount';
        }

        $query = DB::query()
            ->fromSub($this->buildMiscellaneousClaimRowsQuery(), 'claim_rows')
            ->when($search !== '', function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where(function ($q) use ($like) {
                    $q->where('insured_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('claim_no', 'like', $like)
                        ->orWhere('policy_no', 'like', $like)
                        ->orWhere('vehicle_number', 'like', $like);
                });
            })
            ->selectRaw('client_id, insured_name, phone, COUNT(DISTINCT claim_id) as claim_count, SUM(COALESCE(estimated_loss, 0)) as total_claim_amount, AVG(COALESCE(estimated_loss, 0)) as avg_claim_amount, MAX(incident_at) as last_claim_at')
            ->groupBy('client_id', 'insured_name', 'phone')
            ->havingRaw('COUNT(DISTINCT claim_id) >= ? AND SUM(COALESCE(estimated_loss, 0)) >= ?', [$threshold, $lossThreshold]);

        $query->orderBy($sortBy, $sortDirection)
            ->orderByDesc('total_claim_amount')
            ->orderByDesc('claim_count')
            ->orderByDesc('client_id');

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);
        $clientIds = $paginated->getCollection()->pluck('client_id')->filter()->unique()->values()->all();
        $claimsByClient = $this->loadMiscellaneousClaimDetails($clientIds, 'client_id');

        $data = $paginated->getCollection()->map(function ($row) use ($claimsByClient) {
            $claims = $claimsByClient->get($row->client_id, collect());

            return [
                'insured_name' => $row->insured_name,
                'phone' => $row->phone,
                'claim_count' => (int) $row->claim_count,
                'total_claim_amount' => (float) $row->total_claim_amount,
                'avg_claim_amount' => (float) $row->avg_claim_amount,
                'last_claim_at' => $row->last_claim_at,
                'claims' => $claims->map(function ($claim) {
                    return [
                        'claim_id' => $claim->claim_id,
                        'claim_no' => $claim->claim_no,
                        'policy_no' => $claim->policy_no,
                        'insured_name' => $claim->insured_name,
                        'phone' => $claim->phone,
                        'vehicle_number' => $claim->vehicle_number,
                        'estimated_loss' => (float) $claim->estimated_loss,
                        'incident_date' => $claim->incident_date,
                        'place_of_incident' => $claim->place_of_incident,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    public function blacklistedVehicles(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $perPage = max(1, min(100, (int) $request->get('per_page', 10)));
        $page = max(1, (int) $request->get('page', 1));
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'blacklisted_at')));
        $sortDirection = strtolower(trim((string) $request->get('sort_direction', 'desc'))) === 'asc' ? 'asc' : 'desc';

        $allowedSortFields = [
            'vehicle_number',
            'reason',
            'blacklisted_at',
            'created_at',
        ];
        if (! in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'blacklisted_at';
        }

        $query = BlacklistedVehicle::query()
            ->with('blacklistedBy:id,name')
            ->when($search !== '', function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where(function ($q) use ($like) {
                    $q->where('vehicle_number', 'like', $like)
                        ->orWhere('reason', 'like', $like)
                        ->orWhereHas('blacklistedBy', fn($userQuery) => $userQuery->where('name', 'like', $like));
                });
            });

        $query->orderBy($sortBy, $sortDirection);

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        $data = $paginated->getCollection()->map(function ($vehicle) {
            return [
                'id' => $vehicle->id,
                'vehicle_number' => $vehicle->vehicle_number,
                'reason' => $vehicle->reason,
                'blacklisted_by' => $vehicle->blacklisted_by,
                'blacklisted_by_name' => $vehicle->blacklistedBy?->name,
                'blacklisted_at' => $vehicle->blacklisted_at?->toDateTimeString(),
                'created_at' => $vehicle->created_at?->toDateTimeString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    public function storeBlacklistedVehicle(Request $request)
    {
        $vehicleNumber = strtoupper(trim((string) $request->input('vehicle_number', '')));
        $validated = $request->validate([
            'vehicle_number' => 'required|string|max:50|unique:blacklisted_vehicles,vehicle_number',
            'reason' => 'nullable|string|max:2000',
        ]);

        $vehicle = BlacklistedVehicle::create([
            'vehicle_number' => $vehicleNumber,
            'reason' => $validated['reason'] ?? null,
            'blacklisted_by' => $request->user()?->id,
            'blacklisted_at' => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $vehicle->id,
                'vehicle_number' => $vehicle->vehicle_number,
                'reason' => $vehicle->reason,
                'blacklisted_by' => $vehicle->blacklisted_by,
                'blacklisted_at' => $vehicle->blacklisted_at?->toDateTimeString(),
            ],
        ]);
    }

    public function destroyBlacklistedVehicle(BlacklistedVehicle $blacklistedVehicle)
    {
        $blacklistedVehicle->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    private function buildClaimDetailsSubquery()
    {
        return DB::table('claims as c')
            ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'c.id')
            ->leftJoinSub($this->buildPrimaryDriverSubquery(), 'driver_details', function ($join) {
                $join->on('driver_details.claim_id', '=', 'c.id');
            })
            ->leftJoinSub($this->buildPrimaryVehicleSubquery(), 'vehicle_details', function ($join) {
                $join->on('vehicle_details.claim_id', '=', 'c.id');
            })
            ->leftJoinSub($this->buildPrimaryGarageSubquery(), 'garage_details', function ($join) {
                $join->on('garage_details.claim_id', '=', 'c.id');
            })
            ->selectRaw(
                '
                c.id as claim_id,
                c.claim_no,
                pd.policy_no,
                driver_details.driver_name,
                driver_details.license_no,
                vehicle_details.vehicle_number,
                vehicle_details.chassis_no,
                vehicle_details.engine_no,
                garage_details.garage_name,
                COALESCE(pd.date_of_incident, DATE(c.created_at)) as accident_date,
                c.created_at
                '
            );
    }

    private function buildPrimaryDriverSubquery()
    {
        $driverIds = DB::table('driver_licenses')
            ->selectRaw('claim_id, MIN(id) as driver_license_id')
            ->whereNotNull('name')
            ->whereRaw("TRIM(name) <> ''")
            ->groupBy('claim_id');

        return DB::table('driver_licenses as dl')
            ->joinSub($driverIds, 'driver_ids', function ($join) {
                $join->on('driver_ids.driver_license_id', '=', 'dl.id');
            })
            ->selectRaw('dl.claim_id, dl.name as driver_name, dl.license_no');
    }

    private function buildPrimaryGarageSubquery()
    {
        $garageEntryIds = DB::table('deputation_quotation_entries as dqe')
            ->join('deputation_quotations as dq', 'dq.id', '=', 'dqe.deputation_quotation_id')
            ->whereNotNull('dqe.workshop_id')
            ->groupBy('dq.claim_id')
            ->selectRaw('dq.claim_id, MIN(dqe.id) as first_entry_id');

        return DB::table('deputation_quotation_entries as dqe')
            ->join('deputation_quotations as dq', 'dq.id', '=', 'dqe.deputation_quotation_id')
            ->join('workshops as w', 'w.id', '=', 'dqe.workshop_id')
            ->joinSub($garageEntryIds, 'garage_ids', function ($join) {
                $join->on('garage_ids.first_entry_id', '=', 'dqe.id');
            })
            ->selectRaw('dq.claim_id, w.name as garage_name');
    }

    private function buildGarageSignalRowsQuery()
    {
        return DB::table('deputation_quotation_entries as dqe')
            ->join('deputation_quotations as dq', 'dq.id', '=', 'dqe.deputation_quotation_id')
            ->join('workshops as w', 'w.id', '=', 'dqe.workshop_id')
            ->whereNotNull('dqe.workshop_id')
            ->whereNotNull('w.name')
            ->whereRaw("TRIM(w.name) <> ''")
            ->groupByRaw('dq.claim_id, LOWER(TRIM(w.name))')
            ->selectRaw('dq.claim_id, LOWER(TRIM(w.name)) as signal_key, MIN(TRIM(w.name)) as signal_value');
    }

    private function buildDriverSignalRowsQuery()
    {
        return DB::table('driver_licenses as dl')
            ->whereNotNull('dl.name')
            ->whereRaw("TRIM(dl.name) <> ''")
            ->groupByRaw('dl.claim_id, LOWER(TRIM(dl.name))')
            ->selectRaw('dl.claim_id, LOWER(TRIM(dl.name)) as signal_key, MIN(TRIM(dl.name)) as signal_value');
    }

    private function buildLicenseSignalRowsQuery()
    {
        return DB::table('driver_licenses as dl')
            ->whereNotNull('dl.license_no')
            ->whereRaw("TRIM(dl.license_no) <> ''")
            ->groupByRaw('dl.claim_id, LOWER(TRIM(dl.license_no))')
            ->selectRaw('dl.claim_id, LOWER(TRIM(dl.license_no)) as signal_key, MIN(TRIM(dl.license_no)) as signal_value');
    }

    private function buildDocumentFlagQuery()
    {
        $chassisThreshold = max(1, (int) config('fraud.document_level.chassis_repeat_threshold', 2));
        $engineThreshold = max(1, (int) config('fraud.document_level.engine_repeat_threshold', 2));
        $quotationGapAmountThreshold = max(1, (float) config('fraud.document_level.quotation_gap_amount_threshold', 10000));
        $quotationGapPercentageThreshold = max(1, (float) config('fraud.document_level.quotation_gap_percentage_threshold', 30));

        $claimDetails = $this->buildDocumentClaimDetailsSubquery();

        $chassisQuery = $this->buildRepeatedSignalBranch(
            sourceQuery: $this->buildChassisSignalRowsQuery(),
            claimDetailsQuery: $claimDetails,
            threshold: $chassisThreshold,
            flagType: 'chassis',
            signalLabel: 'Chassis number',
            scopeLabel: 'policies',
            occurrenceColumn: 'policy_key'
        );

        $engineQuery = $this->buildRepeatedSignalBranch(
            sourceQuery: $this->buildEngineSignalRowsQuery(),
            claimDetailsQuery: $claimDetails,
            threshold: $engineThreshold,
            flagType: 'engine',
            signalLabel: 'Engine number',
            scopeLabel: 'policies',
            occurrenceColumn: 'policy_key'
        );

        $quotationGapQuery = $this->buildQuotationGapFlagQuery(
            claimDetailsQuery: $claimDetails,
            amountThreshold: $quotationGapAmountThreshold,
            percentageThreshold: $quotationGapPercentageThreshold
        );

        $union = $chassisQuery
            ->unionAll($engineQuery)
            ->unionAll($quotationGapQuery);

        return DB::query()->fromSub($union, 'document_flags');
    }

    private function buildQuotationGapFlagQuery(
        \Illuminate\Database\Query\Builder $claimDetailsQuery,
        float $amountThreshold,
        float $percentageThreshold
    ) {
        $quotationTotals = DB::table('deputation_quotation_entries as dqe')
            ->join('deputation_quotations as dq', 'dq.id', '=', 'dqe.deputation_quotation_id')
            ->where('dqe.entry_type', '=', 'quotation')
            ->whereNotNull('dqe.amount')
            ->groupBy('dq.claim_id')
            ->selectRaw('dq.claim_id, SUM(COALESCE(dqe.amount, 0)) as quotation_amount');

        $differenceAmountExpression = 'ABS(COALESCE(claim_details.estimated_loss, 0) - COALESCE(quotation_totals.quotation_amount, 0))';
        $differencePercentExpression = 'CASE WHEN COALESCE(claim_details.estimated_loss, 0) > 0 THEN ROUND((' . $differenceAmountExpression . ' / COALESCE(claim_details.estimated_loss, 0)) * 100, 2) ELSE NULL END';

        $baseQuery = DB::query()
            ->fromSub($claimDetailsQuery, 'claim_details')
            ->leftJoinSub($quotationTotals, 'quotation_totals', function ($join) {
                $join->on('quotation_totals.claim_id', '=', 'claim_details.claim_id');
            })
            ->selectRaw(
                '
                claim_details.claim_id,
                claim_details.claim_no,
                claim_details.policy_no,
                claim_details.vehicle_number,
                claim_details.driver_name,
                claim_details.license_no,
                claim_details.garage_name,
                claim_details.chassis_no,
                claim_details.engine_no,
                COALESCE(claim_details.estimated_loss, 0) as quotation_amount,
                COALESCE(quotation_totals.quotation_amount, 0) as assessed_amount,
                ' . $differenceAmountExpression . ' as difference_amount,
                ' . $differencePercentExpression . ' as difference_percent,
                \'quotation_gap\' as flag_type,
                NULL as flag_reason,
                1 as occurrence_count,
                claim_details.accident_date,
                claim_details.created_at
                '
            )
            ->whereRaw(
                '(COALESCE(claim_details.estimated_loss, 0) > 0 OR COALESCE(quotation_totals.quotation_amount, 0) > 0) AND (' . $differenceAmountExpression . ' >= ? OR COALESCE(' . $differencePercentExpression . ', 0) >= ?)',
                [$amountThreshold, $percentageThreshold]
            );

        return $baseQuery;
    }

    private function buildDocumentClaimDetailsSubquery()
    {
        return DB::table('claims as c')
            ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'c.id')
            ->leftJoinSub($this->buildPrimaryDriverSubquery(), 'driver_details', function ($join) {
                $join->on('driver_details.claim_id', '=', 'c.id');
            })
            ->leftJoinSub($this->buildPrimaryVehicleSubquery(), 'vehicle_details', function ($join) {
                $join->on('vehicle_details.claim_id', '=', 'c.id');
            })
            ->leftJoinSub($this->buildPrimaryGarageSubquery(), 'garage_details', function ($join) {
                $join->on('garage_details.claim_id', '=', 'c.id');
            })
            ->selectRaw(
                '
                c.id as claim_id,
                c.claim_no,
                c.estimated_loss,
                pd.policy_no,
                driver_details.driver_name,
                driver_details.license_no,
                garage_details.garage_name,
                vehicle_details.vehicle_number,
                vehicle_details.chassis_no,
                vehicle_details.engine_no,
                COALESCE(pd.date_of_incident, DATE(c.created_at)) as accident_date,
                c.created_at
                '
            );
    }

    private function buildPrimaryVehicleSubquery()
    {
        $vehicleIds = DB::table('vehicle_particulars')
            ->selectRaw('claim_id, MIN(id) as vehicle_particular_id')
            ->where(function ($query) {
                $query->whereNotNull('vehicle_number')
                    ->orWhereNotNull('chassis_no')
                    ->orWhereNotNull('engine_no');
            })
            ->groupBy('claim_id');

        return DB::table('vehicle_particulars as vp')
            ->joinSub($vehicleIds, 'vehicle_ids', function ($join) {
                $join->on('vehicle_ids.vehicle_particular_id', '=', 'vp.id');
            })
            ->selectRaw('vp.claim_id, vp.vehicle_number, vp.chassis_no, vp.engine_no');
    }

    private function buildChassisSignalRowsQuery()
    {
        return DB::table('vehicle_particulars as vp')
            ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'vp.claim_id')
            ->whereNotNull('vp.chassis_no')
            ->whereRaw("TRIM(vp.chassis_no) <> ''")
            ->groupByRaw('vp.claim_id, LOWER(TRIM(vp.chassis_no)), COALESCE(NULLIF(TRIM(pd.policy_no), \'\'), CONCAT(\'claim-\', vp.claim_id)), pd.policy_no')
            ->selectRaw('vp.claim_id, COALESCE(NULLIF(TRIM(pd.policy_no), \'\'), CONCAT(\'claim-\', vp.claim_id)) as policy_key, LOWER(TRIM(vp.chassis_no)) as signal_key, MIN(TRIM(vp.chassis_no)) as signal_value');
    }

    private function buildEngineSignalRowsQuery()
    {
        return DB::table('vehicle_particulars as vp')
            ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'vp.claim_id')
            ->whereNotNull('vp.engine_no')
            ->whereRaw("TRIM(vp.engine_no) <> ''")
            ->groupByRaw('vp.claim_id, LOWER(TRIM(vp.engine_no)), COALESCE(NULLIF(TRIM(pd.policy_no), \'\'), CONCAT(\'claim-\', vp.claim_id)), pd.policy_no')
            ->selectRaw('vp.claim_id, COALESCE(NULLIF(TRIM(pd.policy_no), \'\'), CONCAT(\'claim-\', vp.claim_id)) as policy_key, LOWER(TRIM(vp.engine_no)) as signal_key, MIN(TRIM(vp.engine_no)) as signal_value');
    }

    private function buildMiscellaneousClaimRowsQuery()
    {
        return DB::table('claims as c')
            ->leftJoin('clients as cl', 'cl.id', '=', 'c.client_id')
            ->leftJoin('users as investigator', 'investigator.id', '=', 'c.created_by')
            ->leftJoin('claim_policy_details as pd', 'pd.claim_id', '=', 'c.id')
            ->leftJoin('incident_details as id', 'id.claim_id', '=', 'c.id')
            ->leftJoinSub($this->buildPrimaryVehicleSubquery(), 'vehicle_details', function ($join) {
                $join->on('vehicle_details.claim_id', '=', 'c.id');
            })
            ->whereNull('id.deleted_at')
            ->selectRaw(
                "
                c.id as claim_id,
                c.client_id,
                c.created_by as investigator_id,
                COALESCE(NULLIF(TRIM(investigator.name), ''), CONCAT('User #', c.created_by)) as investigator_name,
                c.claim_no,
                cl.c_name as insured_name,
                cl.c_phone as phone,
                pd.policy_no,
                COALESCE(c.estimated_loss, 0) as estimated_loss,
                vehicle_details.vehicle_number,
                COALESCE(NULLIF(TRIM(id.place_of_incident), ''), NULLIF(TRIM(id.survey_place), ''), 'Unknown') as zone_name,
                CONCAT(COALESCE(NULLIF(TRIM(vehicle_details.vehicle_number), ''), 'Unknown'), '|', DATE_FORMAT(COALESCE(id.date_of_incident, pd.date_of_incident, c.created_at), '%Y-%m-%d')) as duplicate_key,
                COALESCE(NULLIF(TRIM(id.place_of_incident), ''), NULLIF(TRIM(id.survey_place), '')) as place_of_incident,
                COALESCE(id.date_of_incident, pd.date_of_incident, c.created_at) as incident_at,
                DATE_FORMAT(COALESCE(id.date_of_incident, pd.date_of_incident, c.created_at), '%Y-%m-%d') as incident_date,
                c.created_at
                "
            );
    }

    private function loadMiscellaneousClaimDetails(array $groupValues, string $groupColumn)
    {
        if (empty($groupValues)) {
            return collect();
        }

        return DB::query()
            ->fromSub($this->buildMiscellaneousClaimRowsQuery(), 'claim_rows')
            ->whereIn($groupColumn, $groupValues)
            ->orderByDesc('incident_at')
            ->get()
            ->groupBy($groupColumn);
    }
}
