<?php

namespace App\Http\Controllers;

use App\Models\SurveyorWorkshopRate;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class SurveyorWorkshopRatingController extends Controller
{
    /**
     * Display a listing of surveyor workshop ratings.
     */
    public function index(): JsonResponse
    {
        $ratings = SurveyorWorkshopRate::with(['claim', 'surveyor', 'workshop'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $ratings
        ]);
    }

    /**
     * Store a newly created surveyor workshop rating.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'claim_no' => 'nullable|string|max:255',
            'client_name' => 'nullable|string|max:255',
            'client_remarks' => 'nullable|string|max:1000',
            'client_rating' => 'nullable|integer|min:0|max:100',
            'workshop_name' => 'nullable|string|max:255',
            'workshop_remarks' => 'nullable|string|max:1000',
            'workshop_fairness' => 'nullable|integer|min:0|max:100',
            'surveyor_name' => 'nullable|string|max:255',
            'surveyor_remarks' => 'nullable|string|max:1000',
            'surveyor_rating' => 'nullable|integer|min:0|max:100',
            'claim_id' => 'nullable|exists:claims,id',
            'surveyor_id' => 'nullable|exists:users,id',
            'workshop_id' => 'nullable|exists:workshops,id',
        ]);

        try {
            // Get client_id from claim if not provided
            if (!empty($validated['claim_id'])) {
                $claim = \App\Models\Claim::with('client')->find($validated['claim_id']);
                if ($claim) {
                    // The claim already has client_id as a field
                    // No need to set it separately as it's part of the claim
                    if (empty($validated['client_name']) && $claim->client) {
                        $validated['client_name'] = $claim->client->c_name;
                    }
                }
            }

            $rating = SurveyorWorkshopRate::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Rating saved successfully',
                'data' => $rating->load(['claim', 'surveyor', 'workshop'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save rating: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified surveyor workshop rating.
     */
    public function show(SurveyorWorkshopRate $surveyorWorkshopRate): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $surveyorWorkshopRate->load(['claim', 'surveyor', 'workshop'])
        ]);
    }

    /**
     * Update the specified surveyor workshop rating.
     */
    public function update(Request $request, SurveyorWorkshopRate $surveyorWorkshopRate): JsonResponse
    {
        $validated = $request->validate([
            'claim_no' => 'nullable|string|max:255',
            'client_name' => 'nullable|string|max:255',
            'client_remarks' => 'nullable|string|max:1000',
            'client_rating' => 'nullable|integer|min:0|max:100',
            'workshop_name' => 'nullable|string|max:255',
            'workshop_remarks' => 'nullable|string|max:1000',
            'workshop_fairness' => 'nullable|integer|min:0|max:100',
            'surveyor_name' => 'nullable|string|max:255',
            'surveyor_remarks' => 'nullable|string|max:1000',
            'surveyor_rating' => 'nullable|integer|min:0|max:100',
            'claim_id' => 'nullable|exists:claims,id',
            'surveyor_id' => 'nullable|exists:users,id',
            'workshop_id' => 'nullable|exists:workshops,id',
        ]);

        try {
            if (!empty($validated['claim_id'])) {
                $claim = \App\Models\Claim::with('client')->find($validated['claim_id']);
                if ($claim && empty($validated['client_name']) && $claim->client) {
                    $validated['client_name'] = $claim->client->c_name;
                }
            }

            $surveyorWorkshopRate->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Rating updated successfully',
                'data' => $surveyorWorkshopRate->load(['claim', 'surveyor', 'workshop'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update rating: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified surveyor workshop rating.
     */
    public function destroy(SurveyorWorkshopRate $surveyorWorkshopRate): JsonResponse
    {
        try {
            $surveyorWorkshopRate->delete();

            return response()->json([
                'success' => true,
                'message' => 'Rating deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete rating: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get ratings by claim ID.
     */
    public function getByClaimId($claimId): JsonResponse
    {
        $ratings = SurveyorWorkshopRate::where('claim_id', $claimId)
            ->with(['claim', 'surveyor', 'workshop'])
            ->latest()
            ->get();

        // If no ratings exist, fetch foreign key data automatically
        if ($ratings->isEmpty()) {
            $claim = \App\Models\Claim::with(['client', 'surveyors'])->find($claimId);

            if ($claim) {
                // Get client and its relationships
                $client = $claim->client;
                $surveyor = $claim->surveyors->first(); // Get first assigned surveyor
                $workshop = null;

                $claim->unsetRelation('client');
                $claim->unsetRelation('surveyors');

                // Try to get workshop from deputation quotation
                $deputation = \App\Models\DeputationQuotation::where('claim_id', $claimId)
                    ->with(['entries.workshop'])
                    ->first();

                if ($deputation) {
                    $invoiceEntry = $deputation->entries
                        ->where('entry_type', 'invoice')
                        ->first();
                    if ($invoiceEntry && $invoiceEntry->workshop) {
                        $workshop = $invoiceEntry->workshop;
                    }
                }

                // Also try to get workshop from vehicle particulars
                if (!$workshop) {
                    $vehicleParticular = \App\Models\VehicleParticular::where('claim_id', $claimId)
                        ->where('type', 'OD')
                        ->first();
                    // Workshop is not directly in vehicle_particulars, so we need to check other sources
                }

                // Create a mock rating response
                $mockRating = [
                    'id' => null,
                    'claim_no' => $claim->claim_no ?? null,
                    'client_name' => $client?->c_name ?? null,
                    'client_remarks' => null,
                    'client_rating' => null,
                    'workshop_name' => $workshop?->name ?? null,
                    'workshop_remarks' => null,
                    'workshop_fairness' => null,
                    'surveyor_name' => $surveyor?->name ?? null,
                    'surveyor_remarks' => null,
                    'surveyor_rating' => null,
                    'claim_id' => (int) $claimId,
                    'surveyor_id' => $surveyor?->id ?? null,
                    'workshop_id' => $workshop?->id ?? null,
                    'claim' => $claim,
                    'client' => $client,
                    'surveyor' => $surveyor,
                    'workshop' => $workshop,
                    'created_at' => null,
                    'updated_at' => null,
                ];

                return response()->json([
                    'success' => true,
                    'data' => [$mockRating]
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $ratings
        ]);
    }

    /**
     * Get ratings by surveyor ID.
     */
    public function getBySurveyorId($surveyorId): JsonResponse
    {
        $ratings = SurveyorWorkshopRate::where('surveyor_id', $surveyorId)
            ->with(['claim', 'surveyor', 'workshop'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $ratings
        ]);
    }

    /**
     * Get ratings by workshop ID.
     */
    public function getByWorkshopId($workshopId): JsonResponse
    {
        $ratings = SurveyorWorkshopRate::where('workshop_id', $workshopId)
            ->with(['claim', 'surveyor', 'workshop'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $ratings
        ]);
    }
}
