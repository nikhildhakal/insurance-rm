<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchProductLimit;
use App\Models\Department;
use App\Models\FiscalYear;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class BranchProductSumInsuredLimitController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'fiscal_year_id' => 'nullable|integer|exists:fiscal_years,id',
        ]);

        $fiscalYears = FiscalYear::query()
            ->select('id', 'fiscal_year', 'is_default', 'start_date', 'end_date')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();
        $canSelectFiscalYear = $this->isAdmin($request);
        $defaultFiscalYearId = $fiscalYears->firstWhere('is_default', true)?->id;
        $fiscalYearId = $canSelectFiscalYear && ! empty($validated['fiscal_year_id'])
            ? (int) $validated['fiscal_year_id']
            : $defaultFiscalYearId;

        $limits = collect();
        if (! empty($validated['branch_id']) && $fiscalYearId) {
            $limits = BranchProductLimit::query()
                ->with('updatedByUser:id,name')
                ->where('branch_id', $validated['branch_id'])
                ->where('fiscal_year_id', $fiscalYearId)
                ->orderBy('product_id')
                ->get();
        }

        return response()->json([
            'branches' => Branch::active()
                ->select('id', 'branch_name_english', 'branch_name_nepali', 'branch_code')
                ->orderBy('branch_name_english')
                ->get(),
            'departments' => Department::query()
                ->select('id', 'name', 'name_np', 'is_enabled')
                ->orderBy('name')
                ->get(),
            'fiscal_years' => $fiscalYears,
            'selected_fiscal_year_id' => $fiscalYearId,
            'can_select_fiscal_year' => $canSelectFiscalYear,
            'products' => Product::query()
                ->with('department:id,name,name_np,is_enabled')
                ->select(
                    'id',
                    'department_id',
                    'department_name',
                    'product_code',
                    'product_name',
                    'product_name_np',
                    'is_enabled',
                )
                ->orderBy('department_name')
                ->orderBy('product_name')
                ->get(),
            'limits' => $limits,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'fiscal_year_id' => 'nullable|integer|exists:fiscal_years,id',
            'product_limits' => 'present|array',
            'product_limits.*.product_id' => 'required|integer|distinct|exists:products,id',
            'product_limits.*.sum_insured_limit' => 'required|numeric|decimal:0,2|gt:0|max:9999999999999999.99',
        ]);

        $branch = Branch::findOrFail($validated['branch_id']);
        $userId = $request->user()?->id;
        $fiscalYearId = $this->resolveFiscalYearId($request, $validated['fiscal_year_id'] ?? null);

        DB::transaction(function () use ($branch, $validated, $userId, $fiscalYearId) {
            $limits = $validated['product_limits'];
            $productIds = collect($limits)->pluck('product_id')->map(fn ($id) => (int) $id);
            $fiscalYearLimits = $branch->productSumInsuredLimits()
                ->where('fiscal_year_id', $fiscalYearId);

            if ($productIds->isEmpty()) {
                $fiscalYearLimits->delete();
            } else {
                $fiscalYearLimits->whereNotIn('product_id', $productIds)->delete();
            }

            foreach ($limits as $limit) {
                $record = $branch->productSumInsuredLimits()->firstOrNew([
                    'product_id' => $limit['product_id'],
                    'fiscal_year_id' => $fiscalYearId,
                ]);
                $record->sum_insured_limit = $limit['sum_insured_limit'];

                if (! $record->exists) {
                    $record->created_by = $userId;
                    $record->updated_by = $userId;
                    $record->save();
                } elseif ($record->isDirty('sum_insured_limit')) {
                    $record->updated_by = $userId;
                    $record->save();
                }
            }
        });

        return response()->json([
            'message' => 'Branch class sum insured limits updated successfully.',
            'limits' => $branch->productSumInsuredLimits()
                ->with('updatedByUser:id,name')
                ->where('fiscal_year_id', $fiscalYearId)
                ->orderBy('product_id')
                ->get(),
        ]);
    }

    private function resolveFiscalYearId(Request $request, mixed $requestedFiscalYearId): int
    {
        $fiscalYearId = $this->isAdmin($request) && $requestedFiscalYearId
            ? (int) $requestedFiscalYearId
            : FiscalYear::query()->where('is_default', true)->value('id');

        if (! $fiscalYearId) {
            throw ValidationException::withMessages([
                'fiscal_year_id' => 'A default fiscal year must be configured before saving branch class limits.',
            ]);
        }

        return (int) $fiscalYearId;
    }

    private function isAdmin(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        return in_array(strtolower((string) $user->role), ['super_admin', 'admin'], true)
            || $user->hasAnyRole(['super_admin', 'admin']);
    }
}
