<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommissionTdsSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommissionTdsSettingController extends Controller
{
    private function relations(): array
    {
        return ['department:id,name', 'updatedBy:id,name'];
    }

    public function index(Request $request)
    {
        return CommissionTdsSetting::with($this->relations())->latest('id')
            ->paginate((int) $request->query('per_page', 100));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        return response()->json(CommissionTdsSetting::create($data)->load($this->relations()), 201);
    }

    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'rows' => 'required|array|min:1',
            'rows.*.fiscal_year' => 'required|string|max:20',
            'rows.*.department_id' => 'required|exists:departments,id',
            'rows.*.agency_type' => ['required', Rule::in(['institutional', 'natural_person'])],
            'rows.*.commission_percentage' => 'nullable|numeric|min:0|max:100',
            'rows.*.is_default' => 'nullable|boolean',
            'rows.*.commission_tax_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        $identities = [];
        foreach ($validated['rows'] as $index => $row) {
            $identity = json_encode([$row['fiscal_year'], $row['department_id'], $row['agency_type']]);
            if (isset($identities[$identity])) {
                throw ValidationException::withMessages([
                    "rows.$index.department_id" => 'The department and agency type must be unique within the submitted rows.',
                ]);
            }
            $identities[$identity] = true;
        }

        $saved = DB::transaction(function () use ($validated, $request) {
            $settings = [];
            foreach ($validated['rows'] as $row) {
                $setting = CommissionTdsSetting::updateOrCreate(
                    [
                        'fiscal_year' => $row['fiscal_year'],
                        'department_id' => $row['department_id'],
                        'agency_type' => $row['agency_type'],
                    ],
                    [
                        'commission_percentage' => $row['commission_percentage'] ?? null,
                        'is_default' => $row['is_default'] ?? null,
                        'commission_tax_percentage' => $row['commission_tax_percentage'] ?? null,
                        'updated_by' => $request->user()?->id,
                    ],
                );
                $settings[] = $setting;
            }

            return CommissionTdsSetting::with($this->relations())
                ->whereIn('id', collect($settings)->pluck('id'))
                ->get();
        });

        return response()->json($saved);
    }

    public function update(Request $request, CommissionTdsSetting $commissionTdsSetting)
    {
        $data = $this->validated($request, $commissionTdsSetting);
        $data['updated_by'] = $request->user()?->id;
        $commissionTdsSetting->update($data);
        return $commissionTdsSetting->fresh()->load($this->relations());
    }

    public function destroy(CommissionTdsSetting $commissionTdsSetting)
    {
        $commissionTdsSetting->delete();
        return response()->json(null, 204);
    }

    private function validated(Request $request, ?CommissionTdsSetting $setting = null): array
    {
        return $request->validate([
            'fiscal_year' => 'nullable|string|max:20',
            'department_id' => [
                'nullable', 'exists:departments,id',
                Rule::unique('commission_tds_settings')->where(fn ($query) => $query
                    ->where('fiscal_year', $request->fiscal_year)
                    ->where('agency_type', $request->agency_type))->ignore($setting?->id),
            ],
            'agency_type' => ['required', Rule::in(['institutional', 'natural_person'])],
            'commission_percentage' => 'nullable|numeric|min:0|max:100',
            'is_default' => 'nullable|boolean',
            'commission_tax_percentage' => 'nullable|numeric|min:0|max:100',
        ]);
    }
}
