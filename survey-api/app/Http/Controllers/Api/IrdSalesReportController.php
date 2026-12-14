<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Reports\IrdSalesRegister;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IrdSalesReportController extends Controller
{
    public function index(Request $request, IrdSalesRegister $register): JsonResponse
    {
        $filters = $request->validate([
            'fiscal_year_id' => ['required', 'integer', Rule::exists('fiscal_years', 'id')],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'vat_bill' => ['nullable', Rule::in(['both', 'tax_invoice', 'credit_note'])],
            'policy_type' => ['nullable', Rule::in(['underwriting', 'inward', 'both'])],
            'person' => ['nullable', Rule::in(['all', 'customer', 'entered_by'])],
            'person_search' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        if ($pinnedBranchId = $request->user()?->pinnedBranchId()) {
            $filters['branch_id'] = $pinnedBranchId;
        }

        return response()->json(['rows' => $register->rows($filters)]);
    }
}
