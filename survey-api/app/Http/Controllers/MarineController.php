<?php

namespace App\Http\Controllers;

use App\Models\MarineRate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarineController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');

        $query = MarineRate::query();

        if ($search) {
            $query->where('item_name', 'LIKE', "%{$search}%");
        }

        // Add orderBy to show newest first
        $rates = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $rates
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'item_name' => 'required|string|max:255|unique:marine_rates',
            'all_risk' => 'required|numeric|min:0',
            'basic' => 'required|numeric|min:0',
            'minimum' => 'required|numeric|min:0'
        ]);

        $rate = MarineRate::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Rate created successfully',
            'data' => $rate
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $rate = MarineRate::find($id);

        if (!$rate) {
            return response()->json([
                'success' => false,
                'message' => 'Rate not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $rate
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $rate = MarineRate::find($id);

        if (!$rate) {
            return response()->json([
                'success' => false,
                'message' => 'Rate not found'
            ], 404);
        }

        $validated = $request->validate([
            'item_name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('marine_rates')->ignore($id)
            ],
            'all_risk' => 'sometimes|numeric|min:0',
            'basic' => 'sometimes|numeric|min:0',
            'minimum' => 'sometimes|numeric|min:0'
        ]);

        $rate->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Rate updated successfully',
            'data' => $rate
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $rate = MarineRate::find($id);

        if (!$rate) {
            return response()->json([
                'success' => false,
                'message' => 'Rate not found'
            ], 404);
        }

        $rate->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rate deleted successfully'
        ]);
    }

    /**
     * Get rate by item name
     */
    public function getByItemName($itemName)
    {
        $rate = MarineRate::where('item_name', $itemName)->first();

        if (!$rate) {
            return response()->json([
                'success' => false,
                'message' => 'Rate not found for this item'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $rate
        ]);
    }

    /**
     * Search rates by item name
     */
    public function search(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:1'
        ]);

        $rates = MarineRate::where('item_name', 'LIKE', "%{$request->q}%")
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rates
        ]);
    }
}
