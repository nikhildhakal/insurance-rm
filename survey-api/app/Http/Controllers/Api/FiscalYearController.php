<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FiscalYear;
use App\Services\FiscalYearSettingsTransferService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FiscalYearController extends Controller
{
    public function index(Request $request)
    {
        return FiscalYear::with('updatedBy:id,name')->latest('id')->paginate((int) $request->query('per_page', 20));
    }

    public function store(Request $request, FiscalYearSettingsTransferService $settingsTransfer)
    {
        $transferOptions = $request->validate([
            'transfer_settings' => 'sometimes|boolean',
            'transfer_from_fiscal_year' => 'required_if:transfer_settings,true|nullable|string|max:20',
        ]);
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;
        $transferSettings = (bool) ($transferOptions['transfer_settings'] ?? false);
        $sourceFiscalYear = $transferOptions['transfer_from_fiscal_year'] ?? null;

        $year = DB::transaction(function () use ($data, $transferSettings, $sourceFiscalYear, $request, $settingsTransfer) {
            $source = null;
            if ($transferSettings) {
                $source = FiscalYear::where('is_default', true)->lockForUpdate()->first();
                if (!$source || $source->fiscal_year !== $sourceFiscalYear) {
                    throw ValidationException::withMessages([
                        'transfer_from_fiscal_year' => 'The default fiscal year changed. Reload fiscal years and try again.',
                    ]);
                }
            }

            if (!empty($data['is_default'])) FiscalYear::where('is_default', true)->update(['is_default' => false]);
            $year = FiscalYear::create($data);

            if ($source) {
                $settingsTransfer->transfer($source, $year, $request->user()?->id);
            }

            return $year;
        });
        return response()->json($year->load('updatedBy:id,name'), 201);
    }

    public function update(Request $request, FiscalYear $fiscalYear)
    {
        $data = $this->validated($request, $fiscalYear);
        $data['updated_by'] = $request->user()?->id;
        DB::transaction(function () use ($data, $fiscalYear) {
            if (!empty($data['is_default'])) FiscalYear::where('id', '!=', $fiscalYear->id)->where('is_default', true)->update(['is_default' => false]);
            $fiscalYear->update($data);
        });
        return $fiscalYear->fresh()->load('updatedBy:id,name');
    }

    public function destroy(FiscalYear $fiscalYear)
    {
        if (DB::table('transaction_entries')->where('fiscal_year_id', $fiscalYear->id)->exists()) {
            throw ValidationException::withMessages([
                'fiscal_year' => 'This fiscal year has accounting vouchers and cannot be deleted.',
            ]);
        }
        $fiscalYear->delete();
        return response()->json(null, 204);
    }

    private function validated(Request $request, ?FiscalYear $year = null): array
    {
        return $request->validate([
            'fiscal_year' => ['nullable', 'string', 'max:20', Rule::unique('fiscal_years', 'fiscal_year')->ignore($year?->id)],
            'start_date' => 'nullable|date', 'start_date_bs' => 'nullable|string|max:20',
            'end_date' => 'nullable|date|after_or_equal:start_date', 'end_date_bs' => 'nullable|string|max:20',
            'year_of_operation' => 'nullable|string|max:20', 'report_year' => 'nullable|string|max:10',
            'is_default' => 'nullable|boolean',
        ]);
    }
}
