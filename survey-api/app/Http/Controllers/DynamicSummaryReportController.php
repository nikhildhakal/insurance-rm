<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DynamicSummaryReportController extends Controller
{
    /**
     * Handle the dynamic summary/investigative report request.
     * Returns matching claims count, SQL financial summaries, and a paginated claims list (JSON).
     */
    public function getSummary(Request $request)
    {
        // 1. Validate filter inputs strictly to avoid 500 parse exceptions
        $validated = $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'incident_date' => 'nullable|date',
            'claim_no' => 'nullable|string|max:255',
            'client_name' => 'nullable|string|max:255',
            'policy_no' => 'nullable|string|max:255',
            'vehicle_no' => 'nullable|string|max:255',
            'vehicle_type' => ['nullable', Rule::in(['private', 'public', 'government', 'others'])],
            'workshop_type' => ['nullable', Rule::in(['authorized', 'local', 'others'])],
            'workshop_name' => 'nullable|string|max:255',
            'workshop_location' => 'nullable|string|max:255',
            'make_model' => 'nullable|string|max:255',
            'manufactured_year' => 'nullable|integer|min:1900|max:' . (date('Y') + 2),
            'chassis_no' => 'nullable|string|max:255',
            'engine_no' => 'nullable|string|max:255',
            'license_no' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
            'place_of_incident' => 'nullable|string|max:255',
            'client_email' => 'nullable|string|max:255',
            'damage_type' => ['nullable', Rule::in(['od', 'tp', 'od_tp'])],
            'surveyor_name' => 'nullable|string|max:255',
            'insurer_name' => 'nullable|string|max:255',
            'owner_name' => 'nullable|string|max:255',
            'driver_name' => 'nullable|string|max:255',
            'license_category' => 'nullable|string|max:255',
            'reason_of_loss' => 'nullable|string|max:255',
            'survey_place' => 'nullable|string|max:255',
            'loading_capacity' => 'nullable|string|max:255',
            'horsepower' => 'nullable|string|max:255',
            'condition' => 'nullable|string|max:255',
            'no_of_cylinders' => 'nullable|integer|min:0|max:100',
            'risk_covered' => 'nullable|string|max:255',
            'claimed_amount_min' => 'nullable|numeric|min:0',
            'claimed_amount_max' => 'nullable|numeric|min:0',
            'quotation_amount_min' => 'nullable|numeric|min:0',
            'quotation_amount_max' => 'nullable|numeric|min:0',
            'settled_amount_min' => 'nullable|numeric|min:0',
            'settled_amount_max' => 'nullable|numeric|min:0',
            'assessed_amount_min' => 'nullable|numeric|min:0',
            'assessed_amount_max' => 'nullable|numeric|min:0',
            'per_page' => ['nullable', 'string', 'regex:/^(all|[1-9][0-9]*)$/'],
        ]);

        $query = Claim::query()
            ->with([
                'client',
                'status',
                'policyDetail.district',
                'surveyors',
                'lossAssessmentItems',
                'incidentDetail',
                'driverLicenses',
                'vehicleParticulars',
                // Load all deputation entries once; we will scope invoice/quotation usage in-memory.
                'deputationQuotation.entries.workshop',
                'damageType',
                'surveyVisits'
            ]);

        // 2. Uniform Tenancy Scoping applied identically to list and export paths
        $query->forUser($request->user());

        // Apply advanced filters
        $this->applyFilters($query, $request);

        // 3. SQL Query Aggregation (cloning query builder to sum total financials)
        $claimsTable = (new Claim())->getTable();
        $summaryQuery = clone $query;

        /*
         * Business Logic Fallback:
         * If a claim has no loss assessment items registered yet, or if their values sum to zero,
         * we fall back to the initial 'estimated_loss' estimate to determine totals.
         */
        $totals = $summaryQuery->selectRaw("
            COUNT(*) as total_claims,
            COALESCE(SUM(
                COALESCE((SELECT COALESCE(SUM(claimed_amount), 0) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = {$claimsTable}.id HAVING COUNT(*) > 0), estimated_loss, 0)
            ), 0) as total_claimed,
            COALESCE(SUM(
                COALESCE(
                    NULLIF((SELECT SUM(COALESCE(assessed_amount, total_amount, claimed_amount)) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = {$claimsTable}.id), 0),
                    estimated_loss,
                    0
                )
            ), 0) as total_assessed,
            COALESCE(SUM(
                CASE WHEN EXISTS (SELECT 1 FROM claim_statuses WHERE claim_statuses.claim_id = {$claimsTable}.id AND claim_settlement = 1) THEN
                    COALESCE(
                        NULLIF((SELECT SUM(COALESCE(assessed_amount, total_amount, claimed_amount)) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = {$claimsTable}.id), 0),
                        estimated_loss,
                        0
                    )
                ELSE 0 END
            ), 0) as total_paid
        ")->first();

        // 4. Handle optional unpaginated export requests or paginated queries
        $perPageVal = $request->input('per_page');
        if ($perPageVal === 'all') {
            // HARD CAP: Prevent memory bloat/crashes by restricting unpaginated eager-load returns
            $exportLimit = config('reports.export_limit', 2000);
            if ($totals->total_claims > $exportLimit) {
                return response()->json([
                    'message' => "Export limit exceeded. Please narrow your filters to return {$exportLimit} or fewer records."
                ], 422);
            }
            $claims = $query->get();
        } else {
            $perPage = is_numeric($perPageVal) ? (int) $perPageVal : 25;
            $claims = $query->paginate($perPage);
        }

        // Map claims rows
        $mappedData = collect($perPageVal === 'all' ? $claims : $claims->items())->map(function ($claim) {
            $odVehicle = $claim->vehicleParticulars->where('type', 'OD')->first();
            $tpVehicles = $claim->vehicleParticulars->where('type', 'TP');
            $primaryVehicle = $odVehicle ?? $tpVehicles->first();

            $odVehNum = $odVehicle?->vehicle_number;
            $tpVehNums = $tpVehicles->pluck('vehicle_number')->filter()->implode(', ');

            $vehicleNumber = 'N/A';
            if ($odVehNum || $tpVehNums) {
                $parts = [];
                if ($odVehNum) $parts[] = 'OD: ' . $odVehNum;
                elseif ($tpVehNums) $parts[] = 'OD: N/A';

                if ($tpVehNums) $parts[] = 'TP: ' . $tpVehNums;

                $vehicleNumber = implode(' | ', $parts);
            }

            $odDriver = $claim->driverLicenses->where('type', 'OD')->first();
            $tpDrivers = $claim->driverLicenses->where('type', 'TP');
            $primaryDriver = $odDriver ?? $tpDrivers->first();

            $odLicNum = $odDriver?->license_no;
            $tpLicNums = $tpDrivers->pluck('license_no')->filter()->implode(', ');

            $licenseNumber = 'N/A';
            if ($odLicNum || $tpLicNums) {
                $parts = [];
                if ($odLicNum) $parts[] = 'OD: ' . $odLicNum;
                elseif ($tpLicNums) $parts[] = 'OD: N/A';

                if ($tpLicNums) $parts[] = 'TP: ' . $tpLicNums;

                $licenseNumber = implode(' | ', $parts);
            }

            // Compute financial metrics
            $claimedAmt = (float) $claim->lossAssessmentItems->sum('claimed_amount');
            if ($claimedAmt <= 0) {
                $claimedAmt = (float) ($claim->estimated_loss ?? 0.0);
            }

            $quotationAmt = (float) $claim->deputationQuotation?->entries?->where('entry_type', 'quotation')->sum('amount');
            $invoiceEntries = $claim->deputationQuotation?->entries?->where('entry_type', 'invoice') ?? collect();
            $invoiceWorkshopTypes = $invoiceEntries->map(fn($entry) => $entry->workshop?->type)->filter()->unique()->values();
            $invoiceWorkshopNames = $invoiceEntries->map(fn($entry) => $entry->workshop?->name)->filter()->unique()->values();
            $invoiceWorkshopLocations = $invoiceEntries->map(fn($entry) => $entry->workshop?->location)->filter()->unique()->values();

            $assessedAmt = (float) $claim->lossAssessmentItems->sum(function ($item) {
                return (float) ($item->assessed_amount ?? $item->total_amount ?? $item->claimed_amount ?? 0.0);
            });
            if ($assessedAmt <= 0) {
                $assessedAmt = (float) ($claim->estimated_loss ?? 0.0);
            }
            $isSettled = (bool) ($claim->status->claim_settlement ?? false);
            $paidAmt = $isSettled ? $assessedAmt : 0.0;

            // Resolve Place of Survey correctly from visits or incident details
            $surveyPlaceVal = $claim->surveyVisits->first()?->place_of_survey
                ?? $claim->incidentDetail?->survey_place
                ?? 'N/A';

            return [
                'id' => $claim->id,
                'claim_no' => $claim->claim_no ?? 'CLM-' . str_pad($claim->id, 6, '0', STR_PAD_LEFT),
                'client_name' => $claim->client?->c_name ?? 'N/A',
                'client_phone' => $claim->client?->c_phone ?? 'N/A',
                'policy_no' => $claim->policyDetail?->policy_no ?? 'N/A',
                'vehicle_no' => $vehicleNumber,
                'vehicle_type' => $primaryVehicle?->use ?? 'N/A',
                'workshop_type' => $invoiceWorkshopTypes->implode(', ') ?: 'N/A',
                'workshop_name' => $invoiceWorkshopNames->implode(' | ') ?: 'N/A',
                'workshop_location' => $invoiceWorkshopLocations->implode(' | ') ?: 'N/A',
                'make_model' => $primaryVehicle?->make_model ?? 'N/A',
                'manufactured_year' => $primaryVehicle?->manufactured_year ?? 'N/A',
                'chassis_no' => $primaryVehicle?->chassis_no ?? 'N/A',
                'engine_no' => $primaryVehicle?->engine_no ?? 'N/A',
                'license_no' => $licenseNumber,
                'district' => $claim->policyDetail?->district?->name ?? 'N/A',
                'place_of_incident' => $claim->incidentDetail?->place_of_incident ?? 'N/A',
                'client_email' => $claim->client?->email ?? 'N/A',
                'damage_type' => $claim->damageType?->display_name ?? 'N/A',
                'surveyor_name' => $claim->surveyors->pluck('name')->implode(', ') ?: 'Unassigned',
                'insurer_name' => $claim->insurer ?? 'N/A',
                'owner_name' => $primaryVehicle?->owner_name ?? 'N/A',
                'driver_name' => $primaryDriver?->name ?? 'N/A',
                'license_category' => $primaryDriver?->category ?? 'N/A',
                'reason_of_loss' => $claim->incidentDetail?->reason_of_loss ?? 'N/A',
                'survey_place' => $surveyPlaceVal,
                'loading_capacity' => $primaryVehicle?->loading_capacity ?? 'N/A',
                'horsepower' => $primaryVehicle?->horsepower ?? 'N/A',
                'condition' => $primaryVehicle?->condition ?? 'N/A',
                'no_of_cylinders' => $primaryVehicle?->no_of_cylinders ?? 'N/A',
                'risk_covered' => $claim->policyDetail?->risk_covered ?? 'N/A',
                'incident_date' => $claim->incidentDetail?->date_of_incident
                    ? Carbon::parse($claim->incidentDetail->date_of_incident)->format('Y-m-d')
                    : 'N/A',
                'claimed_amount' => $claimedAmt,
                'quotation_amount' => $quotationAmt,
                'settled_amount' => $paidAmt,
                'assessed_amount' => $assessedAmt,
            ];
        });

        if ($perPageVal === 'all') {
            return response()->json([
                'count' => $totals->total_claims,
                'summary' => [
                    'total_claims' => (int) $totals->total_claims,
                    'total_claimed' => (float) $totals->total_claimed,
                    'total_assessed' => (float) $totals->total_assessed,
                    'total_paid' => (float) $totals->total_paid,
                ],
                'data' => $mappedData
            ]);
        }

        return response()->json([
            'count' => $totals->total_claims,
            'summary' => [
                'total_claims' => (int) $totals->total_claims,
                'total_claimed' => (float) $totals->total_claimed,
                'total_assessed' => (float) $totals->total_assessed,
                'total_paid' => (float) $totals->total_paid,
            ],
            'data' => $mappedData,
            'meta' => [
                'current_page' => $claims->currentPage(),
                'last_page' => $claims->lastPage(),
                'per_page' => $claims->perPage(),
                'total' => $claims->total(),
            ]
        ]);
    }

    /**
     * Apply customized investigative filters.
     * Fixed Falsy values bug (e.g. 0 cylinders / 0 limits) using $request->filled().
     */
    private function applyFilters($query, Request $request)
    {
        // 1. Date range — filters on claim_statuses.claim_registration_at
        if ($request->filled('from_date') || $request->filled('to_date')) {
            $query->whereHas('status', function ($q) use ($request) {
                if ($request->filled('from_date')) {
                    $q->where('claim_registration_at', '>=', Carbon::parse($request->input('from_date'))->startOfDay());
                }
                if ($request->filled('to_date')) {
                    $q->where('claim_registration_at', '<=', Carbon::parse($request->input('to_date'))->endOfDay());
                }
            });
        }

        // 1b. Exact incident date (single-day filter from the dropdown card)
        if ($request->filled('incident_date')) {
            $query->whereHas('incidentDetail', function ($q) use ($request) {
                $q->whereDate('date_of_incident', Carbon::parse($request->input('incident_date'))->toDateString());
            });
        }

        // 2. Claim Number (B-Tree indexed prefix match)
        if ($request->filled('claim_no')) {
            $query->where('claim_no', 'like', $request->input('claim_no') . '%');
        }

        // 3. Client Name
        if ($request->filled('client_name')) {
            $clientName = $request->input('client_name');
            $query->whereHas('client', function ($q) use ($clientName) {
                $q->where('c_name', 'like', "%{$clientName}%");
            });
        }

        // 4. Policy Number (B-Tree indexed prefix match)
        if ($request->filled('policy_no')) {
            $policyNo = $request->input('policy_no');
            $query->whereHas('policyDetail', function ($q) use ($policyNo) {
                $q->where('policy_no', 'like', $policyNo . '%');
            });
        }

        // 5. Vehicle Type (private, public, government, others)
        if ($request->filled('vehicle_type')) {
            $vehicleType = $request->input('vehicle_type');
            $query->whereHas('vehicleParticulars', function ($q) use ($vehicleType) {
                if ($vehicleType === 'private') {
                    $q->where('use', 'like', '%private%');
                } elseif ($vehicleType === 'public') {
                    $q->where(fn($sq) => $sq->where('use', 'like', '%public%')->orWhere('use', 'like', '%commercial%'));
                } elseif ($vehicleType === 'government') {
                    $q->where('use', 'like', '%government%');
                } else {
                    $q->whereNotIn('use', ['Private', 'Commercial', 'Public', 'Government']);
                }
            });
        }

        // 6. Workshop Type — scoped to invoice entries only
        // DB enum on workshops.type is: 'Authorized', 'Local' (title-cased)
        if ($request->filled('workshop_type')) {
            $workshopType = $request->input('workshop_type');
            $query->whereHas('deputationQuotation.entries', function ($q) use ($workshopType) {
                $q->where('entry_type', 'invoice')
                    ->whereHas('workshop', function ($workshopQuery) use ($workshopType) {
                        if ($workshopType === 'authorized') {
                            $workshopQuery->where('type', 'Authorized');
                        } elseif ($workshopType === 'local') {
                            $workshopQuery->where('type', 'Local');
                        } else {
                            $workshopQuery->whereNotIn('type', ['Authorized', 'Local']);
                        }
                    });
            });
        }

        // 7. Workshop Name — exact match against invoice entries only
        if ($request->filled('workshop_name')) {
            $workshopName = trim((string) $request->input('workshop_name'));
            $query->whereHas('deputationQuotation.entries', function ($q) use ($workshopName) {
                $q->where('entry_type', 'invoice')
                    ->whereHas('workshop', function ($workshopQuery) use ($workshopName) {
                        $workshopQuery->whereRaw('TRIM(name) = ?', [$workshopName]);
                    });
            });
        }

        // 8. Workshop Location — exact match against invoice entries only
        if ($request->filled('workshop_location')) {
            $workshopLoc = trim((string) $request->input('workshop_location'));
            $query->whereHas('deputationQuotation.entries', function ($q) use ($workshopLoc) {
                $q->where('entry_type', 'invoice')
                    ->whereHas('workshop', function ($workshopQuery) use ($workshopLoc) {
                        $workshopQuery->whereRaw('TRIM(location) = ?', [$workshopLoc]);
                    });
            });
        }

        // 9. Vehicle Make / Model
        if ($request->filled('make_model')) {
            $makeModel = $request->input('make_model');
            $query->whereHas('vehicleParticulars', function ($q) use ($makeModel) {
                $q->where(fn($sq) => $sq->where('make_model', 'like', "%{$makeModel}%")
                    ->orWhere('manufacturing_company', 'like', "%{$makeModel}%"));
            });
        }

        // 10. Vehicle Manufacturing Year (exact match, supports 0 fallback verification)
        if ($request->filled('manufactured_year')) {
            $query->whereHas('vehicleParticulars', function ($q) {
                $q->where('manufactured_year', (int) request()->input('manufactured_year'));
            });
        }

        // 11. License Number
        if ($request->filled('license_no')) {
            $licenseNo = $request->input('license_no');
            $query->whereHas('driverLicenses', function ($q) use ($licenseNo) {
                $q->where('license_no', 'like', "%{$licenseNo}%");
            });
        }

        // 12. Policy District / Municipality Name
        if ($request->filled('district')) {
            $district = $request->input('district');
            $query->where(function ($q) use ($district) {
                $q->whereHas('policyDetail.district', function ($sq) use ($district) {
                    $sq->where('name', 'like', "%{$district}%");
                })->orWhereHas('client', function ($sq) use ($district) {
                    $sq->where('c_address', 'like', "%{$district}%");
                });
            });
        }

        // 13. Incident Place / Location
        if ($request->filled('place_of_incident')) {
            $incidentPlace = $request->input('place_of_incident');
            $query->whereHas('incidentDetail', function ($q) use ($incidentPlace) {
                $q->where('place_of_incident', 'like', "%{$incidentPlace}%");
            });
        }

        // 14. Damage Type (OD, TP, OD & TP)
        if ($request->filled('damage_type')) {
            $damageType = $request->input('damage_type');
            $query->whereHas('damageType', function ($q) use ($damageType) {
                $q->where('name', strtolower($damageType));
            });
        }

        // 15. Surveyor Name — exact match from searchable dropdown
        if ($request->filled('surveyor_name')) {
            $surveyorName = trim((string) $request->input('surveyor_name'));
            $query->whereHas('surveyors', function ($q) use ($surveyorName) {
                $q->whereRaw('TRIM(name) = ?', [$surveyorName]);
            });
        }

        // 16. Insurer Name (simple text search)
        if ($request->filled('insurer_name')) {
            $query->where('insurer', 'like', "%{$request->input('insurer_name')}%");
        }

        // 17. Chassis Number (Contains matching as requested)
        if ($request->filled('chassis_no')) {
            $chassisNo = $request->input('chassis_no');
            $query->whereHas('vehicleParticulars', function ($q) use ($chassisNo) {
                $q->where('chassis_no', 'like', "%{$chassisNo}%");
            });
        }

        // 18. Engine Number
        if ($request->filled('engine_no')) {
            $engineNo = $request->input('engine_no');
            $query->whereHas('vehicleParticulars', function ($q) use ($engineNo) {
                $q->where('engine_no', 'like', "%{$engineNo}%");
            });
        }

        // 19. Vehicle Registration Number (Contains matching as requested)
        if ($request->filled('vehicle_no')) {
            $vehicleNo = $request->input('vehicle_no');
            $query->where(function ($q) use ($vehicleNo) {
                $q->whereHas('vehicleParticulars', function ($sq) use ($vehicleNo) {
                    $sq->where('vehicle_number', 'like', "%{$vehicleNo}%");
                })->orWhereHas('policyDetail', function ($sq) use ($vehicleNo) {
                    $sq->where('vehicle_number', 'like', "%{$vehicleNo}%");
                });
            });
        }

        // 20. Client Email
        if ($request->filled('client_email')) {
            $clientEmail = $request->input('client_email');
            $query->whereHas('client', function ($q) use ($clientEmail) {
                $q->where('email', 'like', "%{$clientEmail}%");
            });
        }

        // 21. Owner Name
        if ($request->filled('owner_name')) {
            $ownerName = $request->input('owner_name');
            $query->whereHas('vehicleParticulars', function ($q) use ($ownerName) {
                $q->where('owner_name', 'like', "%{$ownerName}%");
            });
        }

        // 22. Driver Name
        if ($request->filled('driver_name')) {
            $driverName = $request->input('driver_name');
            $query->whereHas('driverLicenses', function ($q) use ($driverName) {
                $q->where('name', 'like', "%{$driverName}%");
            });
        }

        // 23. License Category
        if ($request->filled('license_category')) {
            $licenseCategory = $request->input('license_category');
            $query->whereHas('driverLicenses', function ($q) use ($licenseCategory) {
                $q->where('category', 'like', "%{$licenseCategory}%");
            });
        }

        // 24. Reason of Loss
        if ($request->filled('reason_of_loss')) {
            $reasonOfLoss = $request->input('reason_of_loss');
            $query->whereHas('incidentDetail', function ($q) use ($reasonOfLoss) {
                $q->where('reason_of_loss', 'like', "%{$reasonOfLoss}%");
            });
        }

        // 25. Place of Survey (survey_place) - checks both visits and incident_details
        if ($request->filled('survey_place')) {
            $surveyPlace = $request->input('survey_place');
            $query->where(function ($q) use ($surveyPlace) {
                $q->whereHas('surveyVisits', function ($sq) use ($surveyPlace) {
                    $sq->where('place_of_survey', 'like', "%{$surveyPlace}%");
                })->orWhereHas('incidentDetail', function ($sq) use ($surveyPlace) {
                    $sq->where('survey_place', 'like', "%{$surveyPlace}%");
                });
            });
        }

        // 26. Loading Capacity
        if ($request->filled('loading_capacity')) {
            $loadingCapacity = $request->input('loading_capacity');
            $query->whereHas('vehicleParticulars', function ($q) use ($loadingCapacity) {
                $q->where('loading_capacity', 'like', "%{$loadingCapacity}%");
            });
        }

        // 27. Horsepower
        if ($request->filled('horsepower')) {
            $horsepower = $request->input('horsepower');
            $query->whereHas('vehicleParticulars', function ($q) use ($horsepower) {
                $q->where('horsepower', 'like', "%{$horsepower}%");
            });
        }

        // 28. Vehicle Condition
        if ($request->filled('condition')) {
            $condition = $request->input('condition');
            $query->whereHas('vehicleParticulars', function ($q) use ($condition) {
                $q->where('condition', 'like', "%{$condition}%");
            });
        }

        // 29. No of Cylinders (exact match, supports 0 fallback verification)
        if ($request->filled('no_of_cylinders')) {
            $query->whereHas('vehicleParticulars', function ($q) {
                $q->where('no_of_cylinders', (int) request()->input('no_of_cylinders'));
            });
        }

        // 30. Risk Covered
        if ($request->filled('risk_covered')) {
            $riskCovered = $request->input('risk_covered');
            $query->whereHas('policyDetail', function ($q) use ($riskCovered) {
                $q->where('risk_covered', 'like', "%{$riskCovered}%");
            });
        }

        // 31. Claimed Amount (Min / Max range)
        if ($request->filled('claimed_amount_min')) {
            $minClaimed = $request->input('claimed_amount_min');
            $query->whereRaw('(COALESCE((SELECT COALESCE(SUM(claimed_amount), 0) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = claims.id HAVING COUNT(*) > 0), estimated_loss, 0)) >= ?', [$minClaimed]);
        }
        if ($request->filled('claimed_amount_max')) {
            $maxClaimed = $request->input('claimed_amount_max');
            $query->whereRaw('(COALESCE((SELECT COALESCE(SUM(claimed_amount), 0) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = claims.id HAVING COUNT(*) > 0), estimated_loss, 0)) <= ?', [$maxClaimed]);
        }

        // 32. Quotation Amount (Min / Max range)
        if ($request->filled('quotation_amount_min')) {
            $minQuotation = $request->input('quotation_amount_min');
            $query->whereRaw('(select coalesce(sum(amount), 0) from deputation_quotation_entries 
                join deputation_quotations on deputation_quotations.id = deputation_quotation_entries.deputation_quotation_id 
                where deputation_quotations.claim_id = claims.id and entry_type = "quotation") >= ?', [$minQuotation]);
        }
        if ($request->filled('quotation_amount_max')) {
            $maxQuotation = $request->input('quotation_amount_max');
            $query->whereRaw('(select coalesce(sum(amount), 0) from deputation_quotation_entries 
                join deputation_quotations on deputation_quotations.id = deputation_quotation_entries.deputation_quotation_id 
                where deputation_quotations.claim_id = claims.id and entry_type = "quotation") <= ?', [$maxQuotation]);
        }

        // 33. Settled Amount (Min / Max range)
        if ($request->filled('settled_amount_min')) {
            $minSettled = $request->input('settled_amount_min');
            $query->whereHas('status', fn($q) => $q->where('claim_settlement', 1))
                ->whereRaw('(COALESCE(NULLIF((SELECT SUM(COALESCE(assessed_amount, total_amount, claimed_amount)) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = claims.id), 0), estimated_loss, 0)) >= ?', [$minSettled]);
        }
        if ($request->filled('settled_amount_max')) {
            $maxSettled = $request->input('settled_amount_max');
            $query->whereHas('status', fn($q) => $q->where('claim_settlement', 1))
                ->whereRaw('(COALESCE(NULLIF((SELECT SUM(COALESCE(assessed_amount, total_amount, claimed_amount)) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = claims.id), 0), estimated_loss, 0)) <= ?', [$maxSettled]);
        }

        // 34. Assessed Amount (Min / Max range)
        if ($request->filled('assessed_amount_min')) {
            $minAssessed = $request->input('assessed_amount_min');
            $query->whereRaw('(COALESCE(NULLIF((SELECT SUM(COALESCE(assessed_amount, total_amount, claimed_amount)) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = claims.id), 0), estimated_loss, 0)) >= ?', [$minAssessed]);
        }
        if ($request->filled('assessed_amount_max')) {
            $maxAssessed = $request->input('assessed_amount_max');
            $query->whereRaw('(COALESCE(NULLIF((SELECT SUM(COALESCE(assessed_amount, total_amount, claimed_amount)) FROM loss_assessment_items WHERE loss_assessment_items.claim_id = claims.id), 0), estimated_loss, 0)) <= ?', [$maxAssessed]);
        }
    }
}
