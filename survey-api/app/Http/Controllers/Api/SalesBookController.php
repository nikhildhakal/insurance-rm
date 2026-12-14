<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\Reports\SalesBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesBookController extends Controller
{
    public function index(Request $request, SalesBook $book): JsonResponse
    {
        $filters = $request->validate([
            'fiscal_year_id' => ['required', 'integer', Rule::exists('fiscal_years', 'id')],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        if ($pinnedBranchId = $request->user()?->pinnedBranchId()) {
            $filters['branch_id'] = $pinnedBranchId;
        }

        $rows = $book->rows($filters);
        $settings = SiteSetting::getValues(['company_name_nepali', 'company_name', 'company_pan_no', 'company_vat_no']);

        return response()->json([
            'company' => [
                'name' => $settings['company_name_nepali'] ?: $settings['company_name'],
                'pan' => $settings['company_pan_no'] ?: $settings['company_vat_no'],
            ],
            'rows' => $rows,
            'totals' => $book->totals($rows),
        ]);
    }
}
