<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FieldOfficerTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FieldOfficerTargetController extends Controller
{
    public function index(Request $request)
    {
        return FieldOfficerTarget::with(['fieldOfficer:id,name_english', 'updatedBy:id,name'])
            ->latest('id')->paginate((int) $request->query('per_page', 100));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        $target = FieldOfficerTarget::updateOrCreate(
            ['field_officer_id' => $data['field_officer_id'], 'fiscal_year' => $data['fiscal_year']],
            $data,
        );
        return response()->json($target->fresh()->load(['fieldOfficer:id,name_english', 'updatedBy:id,name']), 201);
    }

    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'rows' => 'required|array|min:1',
            'rows.*.field_officer_id' => 'required|exists:field_officers,id',
            'rows.*.fiscal_year' => 'required|string|max:20',
            'rows.*.targets' => 'required|array',
            'rows.*.targets.*' => 'nullable|numeric|min:0',
        ]);

        $officerYears = [];
        foreach ($validated['rows'] as $index => $row) {
            $identity = json_encode([$row['field_officer_id'], $row['fiscal_year']]);
            if (isset($officerYears[$identity])) {
                throw ValidationException::withMessages([
                    "rows.$index.field_officer_id" => 'A field officer may only appear once per fiscal year in the submitted rows.',
                ]);
            }
            $officerYears[$identity] = true;
        }

        $saved = DB::transaction(function () use ($validated, $request) {
            $targets = [];
            foreach ($validated['rows'] as $row) {
                $targets[] = FieldOfficerTarget::updateOrCreate(
                    [
                        'field_officer_id' => $row['field_officer_id'],
                        'fiscal_year' => $row['fiscal_year'],
                    ],
                    [
                        'targets' => $row['targets'],
                        'updated_by' => $request->user()?->id,
                    ],
                );
            }

            return FieldOfficerTarget::with(['fieldOfficer:id,name_english', 'updatedBy:id,name'])
                ->whereIn('id', collect($targets)->pluck('id'))
                ->get();
        });

        return response()->json($saved);
    }

    public function destroy(FieldOfficerTarget $fieldOfficerTarget)
    {
        $fieldOfficerTarget->delete();
        return response()->json(null, 204);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'field_officer_id' => 'required|exists:field_officers,id',
            'fiscal_year' => 'required|string|max:20',
            'targets' => 'required|array',
            'targets.*' => 'nullable|numeric|min:0',
        ]);
    }
}
