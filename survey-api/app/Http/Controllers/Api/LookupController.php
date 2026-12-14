<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LookupType;
use App\Models\LookupValue;
use App\Models\PropertyRate;
use App\Models\RiskNature;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LookupController extends Controller
{
    // GET /api/lookups/{type} - fetch dropdown options by type code (public, for forms)
    // Optional ?product=<product_code> keeps only values tagged for that product (untagged values apply to all).
    public function values(Request $request, string $type)
    {
        $lookupType = LookupType::where('code', $type)->where('is_active', true)->firstOrFail();

        abort_unless($lookupType->value_type === 'select', 422, 'This lookup contains a fixed value and cannot be used as a select list.');

        $values = $lookupType->values()->where('is_active', true)->orderBy('sort_order')->get();

        if ($request->filled('product')) {
            $product = (string) $request->query('product');
            $values = $values
                ->filter(fn (LookupValue $value) => empty($value->applies_to) || in_array($product, $value->applies_to, true))
                ->values();
        }

        return $values;
    }

    // GET /api/policy/fixed-lookups - active reusable scalar values for policy formulas/defaults
    public function fixedValues()
    {
        return LookupType::query()
            ->where('is_active', true)
            ->whereIn('value_type', ['number', 'percent', 'text'])
            ->orderBy('label')
            ->get(['id', 'code', 'label', 'value_type', 'fixed_value'])
            ->map(fn (LookupType $lookupType) => [
                'id' => $lookupType->id,
                'code' => $lookupType->code,
                'label' => $lookupType->label,
                'value_type' => $lookupType->value_type,
                'value' => in_array($lookupType->value_type, ['number', 'percent'], true)
                    ? (float) $lookupType->fixed_value
                    : $lookupType->fixed_value,
                'token' => '@lookup_'.$lookupType->code,
            ])
            ->values();
    }

    // GET /api/admin/lookup-types - superadmin: list all types
    public function types(\Illuminate\Http\Request $request)
    {
        try {
            if ($request->filled('id')) {
                return \App\Models\LookupValue::where('lookup_type_id', $request->id)
                    ->orderBy('sort_order')
                    ->get();
            }

            return LookupType::withCount('values')
                ->with(['values' => fn($q) => $q->orderBy('sort_order')])
                ->orderByDesc('created_at')
                ->get();
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Failed to fetch lookup types.'], 500);
        }
    }

    // POST /api/admin/lookup-types
    public function storeType(Request $request)
    {
        $request->merge(['value_type' => $request->input('value_type', 'select')]);
        $data = $this->validatedType($request);
        $data['use_nepali'] = $data['value_type'] === 'select'
            ? ($data['use_nepali'] ?? false)
            : false;
        $data['fixed_value'] = $data['value_type'] === 'select' ? null : trim((string) $data['fixed_value']);

        return LookupType::create($data);
    }

    private function validatedType(Request $request, ?LookupType $lookupType = null): array
    {
        $valueType = $request->input('value_type', $lookupType?->value_type ?? 'select');
        $fixedValueRules = ['nullable'];
        if ($valueType === 'text') {
            $fixedValueRules = ['required', 'string', 'max:65535'];
        } elseif ($valueType === 'number') {
            $fixedValueRules = ['required', 'numeric'];
        } elseif ($valueType === 'percent') {
            $fixedValueRules = ['required', 'numeric', 'between:0,100'];
        }

        return $request->validate([
            'code' => [
                'required',
                'string',
                Rule::unique('lookup_types', 'code')->ignore($lookupType?->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'value_type' => ['required', Rule::in(['select', 'number', 'percent', 'text'])],
            'fixed_value' => $fixedValueRules,
            'use_nepali' => 'nullable|boolean',
            'is_active' => 'sometimes|boolean',
        ]);
    }
    // PUT /api/admin/lookup-types/{lookupType}
    public function updateType(Request $request, LookupType $lookupType)
    {
        $request->merge([
            'code' => $lookupType->code,
            'label' => $request->input('label', $lookupType->label),
            'value_type' => $request->input('value_type', $lookupType->value_type),
            'fixed_value' => $request->input('fixed_value', $lookupType->fixed_value),
        ]);
        $data = $this->validatedType($request, $lookupType);
        unset($data['code']);

        $newType = $data['value_type'];
        if ($newType !== $lookupType->value_type) {
            if ($lookupType->value_type === 'select' && $lookupType->values()->exists()) {
                throw ValidationException::withMessages([
                    'value_type' => ['Remove all select values before changing this lookup type.'],
                ]);
            }
            if ($lookupType->value_type !== 'select' && filled($lookupType->fixed_value)) {
                throw ValidationException::withMessages([
                    'value_type' => ['A populated fixed lookup cannot change type.'],
                ]);
            }
        }

        $data['use_nepali'] = $newType === 'select'
            ? ($data['use_nepali'] ?? $lookupType->use_nepali)
            : false;
        $data['fixed_value'] = $newType === 'select' ? null : trim((string) $data['fixed_value']);
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $lookupType->update($data);

        return $lookupType;
    }

    // DELETE /api/admin/lookup-types/{lookupType}
    public function destroyType(LookupType $lookupType)
    {
        $lookupType->delete();

        return response()->noContent();
    }

    // POST /api/admin/lookup-values
    public function storeValue(Request $request)
    {
        $data = $request->validate([
            'lookup_type_id' => 'required|exists:lookup_types,id',
            'value_en' => 'required|string',
            'code' => 'nullable|string|max:30',
            'value_np' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'applies_to' => 'nullable|array',
            'applies_to.*' => 'string|max:191',
        ]);

        $this->ensureSelectLookup((int) $data['lookup_type_id']);

        return LookupValue::create($data);
    }

    // PUT /api/admin/lookup-values/{value}
    public function updateValue(Request $request, LookupValue $value)
    {
        $this->ensureSelectLookup((int) $value->lookup_type_id);

        $data = $request->validate([
            'value_en' => 'sometimes|string',
            'code' => 'nullable|string|max:30',
            'value_np' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'applies_to' => 'nullable|array',
            'applies_to.*' => 'string|max:191',
            'is_active' => 'sometimes|boolean',
        ]);

        $value->update($data);

        return $value;
    }

    // DELETE /api/admin/lookup-values/{value}
    public function destroyValue(LookupValue $value)
    {
        $value->delete();

        return response()->noContent();
    }


    public function getPropertyRate(Request $request)
    {
        try {
            $query = PropertyRate::with('riskNature');

            // Optional filter: /api/admin/property-rates?risk_nature_id={id}
            // Rates are related to a RiskNature via the `risk_group` column.
            if ($request->filled('risk_nature_id')) {
                $query->where('risk_group', $request->query('risk_nature_id'));
            }

            $propertyRates = $query->get();

            return response()->json([
                'success' => true,
                'data' => $propertyRates,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch property rates.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function findPropertyRate($id)
    {
        try {
            $propertyRate = PropertyRate::with('riskNature')->find($id);

            if (!$propertyRate) {
                return response()->json([
                    'success' => false,
                    'message' => 'Property rate not found.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $propertyRate,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch property rate.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getRiskNatures()
    {
        try {
            $riskNatures = RiskNature::with('propertyRates')->get();

            return response()->json([
                'success' => true,
                'data' => $riskNatures,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch risk natures.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function importValues(Request $request)
    {
        $data = $request->validate([
            'lookup_type_id' => 'required|exists:lookup_types,id',
            'values' => 'required|array|min:1',
            'values.*.value_en' => 'required|string',
            'values.*.code' => 'nullable|string|max:30',
            'values.*.value_np' => 'nullable|string',
            'values.*.sort_order' => 'nullable|integer',
            'values.*.applies_to' => 'nullable|array',
            'values.*.applies_to.*' => 'string|max:191',
        ]);

        $this->ensureSelectLookup((int) $data['lookup_type_id']);

        foreach ($data['values'] as $index => $row) {
            LookupValue::create([
                'lookup_type_id' => $data['lookup_type_id'],
                'value_en' => $row['value_en'],
                'code' => $row['code'] ?? null,
                'value_np' => $row['value_np'] ?? null,
                'sort_order' => $row['sort_order'] ?? $index + 1,
                'applies_to' => $row['applies_to'] ?? null,
                'is_active' => true,
            ]);
        }

        return response()->json(['message' => 'Values imported successfully']);
    }

    private function ensureSelectLookup(int $lookupTypeId): void
    {
        $lookupType = LookupType::findOrFail($lookupTypeId);
        if ($lookupType->value_type !== 'select') {
            throw ValidationException::withMessages([
                'lookup_type_id' => ['Values can only be added to Select lookups.'],
            ]);
        }
    }
}
