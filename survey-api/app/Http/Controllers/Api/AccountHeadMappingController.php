<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\AccountHeadMappingRequest;
use App\Models\Account\AccountHeadMapping;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Which ledger head each policy voucher component posts to, per insurance class. */
class AccountHeadMappingController extends Controller
{
    private const RELATIONS = [
        'department:id,name',
        'chartOfAccount:id,code,account_name',
        'updatedBy:id,name',
    ];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'voucher_type' => ['nullable', 'string', Rule::in(AccountHeadMapping::VOUCHER_TYPES)],
            'department_id' => ['nullable', 'integer'],
        ]);

        $mappings = AccountHeadMapping::with(self::RELATIONS)
            ->when($filters['voucher_type'] ?? null, fn ($q, $type) => $q->where('voucher_type', $type))
            ->when($filters['department_id'] ?? null, fn ($q, $departmentId) => $q->where('department_id', $departmentId))
            ->orderBy('voucher_type')
            ->orderBy('sort_order')
            ->orderByRaw('department_id IS NOT NULL')
            ->orderBy('department_id')
            ->get();

        return response()->json(['data' => $mappings]);
    }

    /** Voucher types, their components and the classes, for the mapping screen. */
    public function options(): JsonResponse
    {
        $voucherTypes = collect(AccountHeadMapping::COMPONENTS)
            ->map(fn (array $components, string $type) => [
                'value' => $type,
                'components' => collect($components)
                    ->map(fn (array $definition, string $component) => ['value' => $component] + $definition)
                    ->values(),
            ])
            ->values();

        return response()->json([
            'voucher_types' => $voucherTypes,
            'departments' => Department::orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function store(AccountHeadMappingRequest $request): JsonResponse
    {
        $mapping = AccountHeadMapping::create($request->mappingData());

        return response()->json($mapping->load(self::RELATIONS), 201);
    }

    public function show(AccountHeadMapping $accountHeadMapping): JsonResponse
    {
        return response()->json($accountHeadMapping->load(self::RELATIONS));
    }

    public function update(AccountHeadMappingRequest $request, AccountHeadMapping $accountHeadMapping): JsonResponse
    {
        $accountHeadMapping->update($request->mappingData());

        return response()->json($accountHeadMapping->fresh(self::RELATIONS));
    }

    public function destroy(AccountHeadMapping $accountHeadMapping): Response
    {
        $accountHeadMapping->delete();

        return response()->noContent();
    }
}
