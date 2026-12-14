<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReinsuranceSetting;
use Illuminate\Http\Request;

class ReinsuranceSettingController extends Controller
{
    public function index(Request $request)
    {
        $query = ReinsuranceSetting::with(['department:id,name', 'product:id,product_name']);

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->query('department_id'));
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->query('product_id'));
        }

        if ($request->filled('year')) {
            $query->where('year', $request->query('year'));
        }

        return $query
            ->latest()
            ->get();
    }

    public function years()
    {
        $years = ReinsuranceSetting::query()
            ->whereNotNull('year')
            ->where('year', '!=', '')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        return response()->json($years);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()?->id;
        $data['updated_by'] = $request->user()?->id;
        return response()->json(ReinsuranceSetting::create($data), 201);
    }

    public function bulkSave(Request $request)
    {
        $request->validate([
            'records'        => 'required|array',
            'records.*.department_id'                  => 'required|exists:departments,id',
            'records.*.product_id'                     => 'required|exists:products,id',
            'records.*.date'                          => 'nullable|date',
            'records.*.year'                          => 'nullable|string|max:20',
            'records.*.risk_type'                     => 'nullable|string|max:100',
            'records.*.direct_cession_percentage'     => 'nullable|numeric',
            'records.*.direct_cession_maximum_si_limit' => 'nullable|numeric',
            'records.*.retention_percentage'          => 'nullable|numeric',
            'records.*.retention_maximum_si_limit'    => 'nullable|numeric',
            'records.*.quota_share_percentage'        => 'nullable|numeric',
            'records.*.quota_share_maximum_si_limit'  => 'nullable|numeric',
            'records.*.surplus'                       => 'nullable|numeric',
            'records.*.total_treaty_limit'            => 'nullable|numeric',
        ]);

        $userId       = $request->user()?->id;
        $saved        = [];

        foreach ($request->input('records') as $row) {
            $fields = [
                'department_id'                     => $row['department_id'],
                'product_id'                        => $row['product_id'],
                'date'                              => $row['date'] ?? null,
                'year'                              => $row['year'] ?? null,
                'risk_type'                         => $row['risk_type'] ?? null,
                'direct_cession_percentage'         => $row['direct_cession_percentage'] ?? null,
                'direct_cession_maximum_si_limit'   => $row['direct_cession_maximum_si_limit'] ?? null,
                'retention_percentage'              => $row['retention_percentage'] ?? null,
                'retention_maximum_si_limit'        => $row['retention_maximum_si_limit'] ?? ($row['retention'] ?? null),
                'quota_share_percentage'            => $row['quota_share_percentage'] ?? null,
                'quota_share_maximum_si_limit'      => $row['quota_share_maximum_si_limit'] ?? null,
                'surplus'                           => $row['surplus'] ?? null,
                'total_treaty_limit'                => $row['total_treaty_limit'] ?? null,
                'updated_by'                        => $userId,
            ];

            if (!empty($row['id'])) {
                // Update existing record
                $record = ReinsuranceSetting::findOrFail($row['id']);
                $record->update($fields);
            } else {
                // Insert new record
                $fields['created_by'] = $userId;
                $record = ReinsuranceSetting::create($fields);
            }

            $saved[] = $record->fresh(['department:id,name', 'product:id,product_name']);
        }

        return response()->json($saved, 200);
    }

    public function update(Request $request, ReinsuranceSetting $reinsurance_setting)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        $reinsurance_setting->update($data);
        return $reinsurance_setting->fresh(['department:id,name', 'product:id,product_name']);
    }

    public function destroy(ReinsuranceSetting $reinsurance_setting)
    {
        $reinsurance_setting->delete();
        return response()->json(null, 204);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'date' => 'nullable|date',
            'year' => 'nullable|string|max:20',
            'risk_type' => 'nullable|string|max:100',
            'direct_cession_percentage' => 'nullable|numeric',
            'direct_cession_maximum_si_limit' => 'nullable|numeric',
            'retention_percentage' => 'nullable|numeric',
            'retention_maximum_si_limit' => 'nullable|numeric',
            'quota_share_percentage' => 'nullable|numeric',
            'quota_share_maximum_si_limit' => 'nullable|numeric',
            'surplus' => 'nullable|numeric',
            'total_treaty_limit' => 'nullable|numeric',
        ]);
    }
}
