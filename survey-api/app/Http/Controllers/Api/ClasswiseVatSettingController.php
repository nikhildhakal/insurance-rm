<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClasswiseVatSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClasswiseVatSettingController extends Controller
{
    private function relations(): array
    {
        return ['department:id,name', 'product:id,product_name', 'updatedBy:id,name'];
    }

    public function index(Request $request)
    {
        return ClasswiseVatSetting::with($this->relations())->latest('id')->paginate((int) $request->query('per_page', 20));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        return response()->json(ClasswiseVatSetting::create($data)->load($this->relations()), 201);
    }

    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'rows' => 'required|array|min:1',
            'rows.*.fiscal_year' => 'required|string|max:20',
            'rows.*.department_id' => 'required|exists:departments,id',
            'rows.*.product_id' => 'required|exists:products,id',
            'rows.*.vat_percentage' => 'required|numeric|min:0|max:100',
            'rows.*.is_default' => 'sometimes|boolean',
        ]);

        $identities = [];
        foreach ($validated['rows'] as $index => $row) {
            $identity = json_encode([$row['fiscal_year'], $row['department_id'], $row['product_id']]);
            if (isset($identities[$identity])) {
                throw ValidationException::withMessages([
                    "rows.$index.product_id" => 'The product must be unique within each fiscal year and department in the submitted rows.',
                ]);
            }
            $identities[$identity] = true;
        }

        $saved = DB::transaction(function () use ($validated, $request) {
            $settings = [];
            foreach ($validated['rows'] as $row) {
                $settings[] = ClasswiseVatSetting::updateOrCreate(
                    [
                        'fiscal_year' => $row['fiscal_year'],
                        'department_id' => $row['department_id'],
                        'product_id' => $row['product_id'],
                    ],
                    [
                        'vat_percentage' => $row['vat_percentage'],
                        'is_default' => $row['is_default'] ?? null,
                        'updated_by' => $request->user()?->id,
                    ],
                );
            }

            return ClasswiseVatSetting::with($this->relations())
                ->whereIn('id', collect($settings)->pluck('id'))
                ->get();
        });

        return response()->json($saved);
    }

    public function update(Request $request, ClasswiseVatSetting $classwiseVatSetting)
    {
        $data = $this->validated($request, $classwiseVatSetting);
        $data['updated_by'] = $request->user()?->id;
        $classwiseVatSetting->update($data);
        return $classwiseVatSetting->fresh()->load($this->relations());
    }

    public function destroy(ClasswiseVatSetting $classwiseVatSetting)
    {
        $classwiseVatSetting->delete();
        return response()->json(null, 204);
    }

    private function validated(Request $request, ?ClasswiseVatSetting $setting = null): array
    {
        return $request->validate([
            'fiscal_year' => 'required|string|max:20',
            'department_id' => 'required|exists:departments,id',
            'product_id' => [
                'required', 'exists:products,id',
                Rule::unique('classwise_vat_settings')->where(fn ($query) => $query
                    ->where('fiscal_year', $request->fiscal_year)
                    ->where('department_id', $request->department_id))->ignore($setting?->id),
            ],
            'vat_percentage' => 'required|numeric|min:0|max:100',
            'is_default' => 'sometimes|boolean',
        ]);
    }
}
