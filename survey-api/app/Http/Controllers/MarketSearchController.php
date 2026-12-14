<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Item;
use App\Models\VehicleModel;
use App\Models\WorkshopRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Workshop;

class MarketSearchController extends Controller
{
    /**
     * GET /api/companies
     * Returns all companies for the Company Name dropdown.
     */
    public function companies(): JsonResponse
    {
        $companies = Company::orderBy('name')->get(['id', 'name']);
        return response()->json($companies);
    }

    /**
     * GET /api/models?company_id=1
     * Returns models filtered by company, for the Model Name dropdown.
     */
    public function models(Request $request): JsonResponse
    {
        $query = VehicleModel::orderBy('name');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        $models = $query->get(['id', 'company_id', 'name', 'year']);
        return response()->json($models);
    }

    /**
     * GET /api/years?model_id=1
     * Returns distinct years for the selected model.
     */
    public function years(Request $request): JsonResponse
    {
        $query = VehicleModel::whereNotNull('year');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('model_id')) {
            $query->where('id', $request->model_id);
        }

        $years = $query->distinct()->orderByDesc('year')->pluck('year');
        return response()->json($years);
    }

    /**
     * GET /api/items
     * Returns all items for the Item Name dropdown.
     */
    public function items(Request $request): JsonResponse
    {
        $query = Item::query()->orderBy('name');

        $query->whereHas('workshopRecords', function ($records) use ($request) {
            if ($request->filled('company_id')) {
                $records->where('company_id', $request->company_id);
            }

            if ($request->filled('model_id')) {
                $records->where('model_id', $request->model_id);
            }

            if ($request->filled('year')) {
                $records->whereHas('vehicleModel', function ($models) use ($request) {
                    $models->where('year', $request->year);
                });
            }
        });

        $items = $query->get(['id', 'name']);
        return response()->json($items);
    }

    /**
     * GET /api/workshop-records?company_id=&model_id=&year=&item_id=
     * Main search — returns workshop records with eager-loaded relations.
     */
    public function records(Request $request): JsonResponse
    {
        $query = WorkshopRecord::with([
            'workshop:id,name,type,location',
            'company:id,name',
            'vehicleModel:id,name,year',
            'item:id,name',
        ]);

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('model_id')) {
            $query->where('model_id', $request->model_id);
        }

        if ($request->filled('year')) {
            $query->whereHas(
                'vehicleModel',
                fn($q) => $q->where('year', $request->year)
            );
        }

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('location')) {
            $query->whereHas(
                'workshop',
                fn($q) => $q->where('location', $request->location)
            );
        }

        $records = $query->orderBy('date', 'desc')->get();

        return response()->json($records);
    }

    // fillText item name search
    public function suggest(Request $request): JsonResponse
    {
        $request->validate(['query' => 'required|string|min:2|max:100']);

        $results = Item::searchSimilar($request->query('query'));

        return response()->json($results->map(fn($item) => [
            'id'               => $item->id,
            'name'             => $item->name,
            'workshop_name'    => $item->workshop_name,
            'workshop_type'    => $item->workshop_type,
            'latest_rate'      => $item->latest_rate,
            'quantity'         => $item->quantity,
            'quotation_amount' => $item->quotation_amount,
            'assessed_amount'  => $item->assessed_amount,
            'bill_type'        => $item->bill_type,
            'remarks'          => $item->remarks,
            'latest_date'      => $item->latest_date,
        ]));
    }
    /**
     * GET /api/market/locations
     * Returns distinct workshop locations for the Location dropdown.
     */
    public function locations(Request $request): JsonResponse
    {
        $query = Workshop::whereNotNull('location')->orderBy('location');

        $locations = $query->distinct()->pluck('location');
        return response()->json($locations);
    }
}
