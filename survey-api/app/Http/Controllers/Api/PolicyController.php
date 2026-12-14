<?php

namespace App\Http\Controllers\Api;

use App\Support\PolicyWarranties;
use App\Http\Controllers\Controller;
use App\Models\Account\AccountHeadMapping;
use App\Services\Accounting\PolicyVoucherException;
use App\Services\Accounting\PremiumVoucherPoster;
use App\Services\Accounting\RefundPaymentPoster;
use App\Models\Client;
use App\Models\BranchProductLimit;
use App\Models\Product;
use App\Models\FiscalYear;
use App\Models\PolicyFormulaRule;
use App\Models\PolicyProductFormulaSetting;
use App\Models\PolicyRateRule;
use App\Models\Policy;
use App\Support\VehicleDepreciation;
use App\Models\ClasswiseVatSetting;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Department;
use App\Models\DepartmentLookupSetting;
use App\Models\NumberingSetting;
use App\Models\NumberingSequence;
use App\Models\PolicyDocument;
use App\Services\DocumentNumberService;
use App\Services\Rollup\PolicyRollupService;
use App\Models\CreditNotePrintHistory;
use App\Models\TaxInvoicePrintHistory;
use App\Models\Branch;
use App\Models\LookupType;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PolicyController extends Controller
{
    /** VAT % used when no classwise VAT setting exists for the product. */
    private const DEFAULT_VAT_RATE = 13.0;

    private const POLICY_INFORMATION_FIELDS = [
        'document_type',
        'policy_type',
        'endorsement_type',
        'type_of_insurance',
        'co_insured_company',
        'co_insured_percentage',
        'proposal_date',
        'issue_date_ad',
        'policy_period_from',
        'policy_period_to',
        'policy_period_from_bs',
        'policy_period_to_bs',
    ];

    /**
     * Agent commission and TDS % for a fiscal year, class and agent (agency). Read-only, so the
     * policy summary can show what the premium voucher will use.
     */
    public function agentCommissionRates(Request $request)
    {
        $data = $request->validate([
            'fiscal_year_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'agency' => ['nullable', 'integer'],
        ]);
        if (empty($data['agency'])) {
            return response()->json(['commission_percentage' => null, 'tds_percentage' => null, 'agency_type' => null, 'problem' => null]);
        }

        $agent = \App\Models\User::query()->find($data['agency']);
        $policy = (new Policy)->forceFill([
            'fiscal_year_id' => $data['fiscal_year_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
        ]);
        $policy->setRelation('agent', $agent);
        [$rates, $problem] = app(\App\Services\Accounting\PremiumComponentExtractor::class)->commissionRates($policy);

        return response()->json([
            'commission_percentage' => $rates['commission'] ?? null,
            'tds_percentage' => $rates['tds'] ?? null,
            'agency_type' => $agent?->agencyType(),
            'problem' => $problem,
        ]);
    }

    public function riskPremium(Request $request)
    {
        try {
            $validated = $request->validate([
                'department_id' => 'required|exists:departments,id',
                'product_id' => 'required|exists:products,id',
            ]);

            $rules = PolicyRateRule::where($validated)
                ->orderBy('sort_order')
                ->orderByRaw("CASE WHEN row_type = 'group' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->get();

            // $product = Product::find($validated['product_id']);
            // $isMotorcycleProduct = strcasecmp((string) $product?->department_name, 'Motor Insurance') === 0
            //     && str_contains(strtolower((string) $product?->product_name), 'motorcycle');
            // if (!$isMotorcycleProduct && $rules->contains(
            //     fn ($rule) => $rule->field_key === 'as_per_cc_of_motor_cycle_basic_premium'
            // )) {
            //     $rules = collect();

            $product = Product::with('department')->find($validated['product_id']);
            $departmentName = $product?->department?->name ?: $product?->department_name;
            $productName = $product?->product_name;
            $isMotorcycleProduct = str_contains(
                strtolower(trim((string) $departmentName)),
                'motor',
            ) && str_contains(
                strtolower(trim((string) $productName)),
                'motorcycle',
            );

            // Keep valid rate rows; hide only this motorcycle-specific row when needed.
            // if (!$isMotorcycleProduct) {
            //     $rules = $rules
            //         ->reject(fn($rule) => $rule->field_key === 'as_per_cc_of_motor_cycle_basic_premium')
            //         ->values();
            // }

            if ($rules->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'No rules found for the given criteria',
                    'data' => []
                ], 200);
            }

            return response()->json([
                'status' => 'success',
                'data' => $rules
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while fetching risk premium rules',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function storeRiskPremium(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'risk_premium' => 'required|array',
            'risk_premium.*.field_key' => 'required|string|max:255',
            'risk_premium.*.field_id' => 'nullable|string|max:255',
            'risk_premium.*.risk_description' => 'required|string|max:10000',
            'risk_premium.*.row_type' => 'nullable|in:group,field,subtotal',
            'risk_premium.*.group_key' => 'nullable|string|max:255',
            'risk_premium.*.group_label' => 'nullable|string|max:255',
            'risk_premium.*.linked_field' => 'nullable|string|max:255',
            'risk_premium.*.linked_sort_order' => 'nullable|integer',
            'risk_premium.*.rate' => 'nullable|numeric',
            'risk_premium.*.suffix' => ['nullable', 'regex:/^\p{L}\)?$/u'],
            'risk_premium.*.rate_type' => 'nullable|in:percent,fixed',
            'risk_premium.*.rate_formula_type' => 'nullable|in:manual,none,default_value,select_formula,custom_formula',
            'risk_premium.*.selected_formula_key' => 'nullable|string|max:255',
            'risk_premium.*.custom_formula_expression' => 'nullable|string|max:1000',
            'risk_premium.*.default_value' => 'nullable',
            'risk_premium.*.sort_order' => 'nullable|integer',
        ]);

        $riskPremiumRows = $this->normalizeRiskPremiumRows($data['risk_premium']);

        $fieldIds = collect($riskPremiumRows)
            ->map(fn($risk) => $risk['field_id'] ?? $risk['field_key'])
            ->filter()
            ->values();

        PolicyRateRule::where([
            'department_id' => $data['department_id'],
            'product_id' => $data['product_id'],
        ])->whereNotIn('field_id', $fieldIds)->delete();

        foreach ($riskPremiumRows as $risk) {
            $fieldId = $risk['field_id'] ?? $risk['field_key'];
            PolicyRateRule::updateOrCreate(
                ['product_id' => $data['product_id'], 'field_id' => $fieldId],
                [
                    'department_id' => $data['department_id'],
                    'field_key' => $risk['field_key'],
                    'risk_description' => $risk['risk_description'],
                    'row_type' => $risk['row_type'] ?? 'field',
                    'group_key' => $risk['group_key'] ?? null,
                    'group_label' => ($risk['row_type'] ?? 'field') === 'group'
                        ? ($risk['group_label'] ?? $risk['risk_description'])
                        : null,
                    'linked_field' => $risk['linked_field'] ?? null,
                    'linked_sort_order' => $risk['linked_sort_order'] ?? null,
                    'rate' => $risk['rate'] ?? null,
                    'suffix' => $risk['suffix'] ?? null,
                    'rate_type' => $risk['rate_type'] ?? 'percent',
                    'rate_formula_type' => $risk['rate_formula_type'] ?? 'none',
                    'selected_formula_key' => $risk['selected_formula_key'] ?? null,
                    'custom_formula_expression' => $risk['custom_formula_expression'] ?? null,
                    'default_value' => $risk['default_value'] ?? null,
                    'sort_order' => $risk['sort_order'],
                ]
            );
        }

        $this->syncProductFormulaSetting($data['department_id'], $data['product_id'], $request->user()?->id);

        return response()->json(['message' => 'Risk premium saved']);
    }

    public function formulaRules(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
        ]);

        return response()->json(PolicyFormulaRule::where($data)->orderBy('sort_order')->get());
    }

    public function productFormFields(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        return response()->json(Product::findOrFail($data['product_id'])->policy_form_fields ?? []);
    }

    public function productSumInsuredLimit(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'product_id' => 'required|integer|exists:products,id',
            'fiscal_year_id' => 'nullable|integer|exists:fiscal_years,id',
        ]);

        $fiscalYearId = ! empty($data['fiscal_year_id'])
            ? (int) $data['fiscal_year_id']
            : FiscalYear::query()->where('is_default', true)->value('id');
        $limit = $fiscalYearId
            ? BranchProductLimit::query()
            ->where('branch_id', $data['branch_id'])
            ->where('product_id', $data['product_id'])
            ->where('fiscal_year_id', $fiscalYearId)
            ->value('sum_insured_limit')
            : null;

        return response()->json([
            'sum_insured_limit' => $limit,
            'fiscal_year_id' => $fiscalYearId,
        ]);
    }

    public function storeProductFormFields(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'fields' => 'required|array',
            'fields.*.value' => 'required|string|max:255|distinct',
            'fields.*.label' => 'required|string|max:255',
            'fields.*.label_np' => 'nullable|string|max:255',
            'fields.*.control' => 'required|string|max:50',
            'fields.*.section_fields' => 'nullable|array',
            'fields.*.section_fields.*' => 'string|max:255',
            'fields.*.type' => 'nullable|string|max:50',
            'fields.*.defaultValue' => 'nullable',
            'fields.*.defaultValue.show_house_no' => 'nullable|boolean',
            'fields.*.numeric' => 'nullable|boolean',
            'fields.*.readonly' => 'nullable|boolean',
            'fields.*.disabled' => 'nullable|boolean',
            'fields.*.required' => 'nullable|boolean',
            'fields.*.hidden' => 'nullable|boolean',
            'fields.*.sum_insured_limit_field' => 'nullable|integer|in:0,1',
            'fields.*.visibleIf' => 'nullable|array',
            'fields.*.visibleIf.field' => 'nullable|string|max:255',
            'fields.*.visibleIf.value' => 'nullable|string|max:255',
            'fields.*.multi_view_fields' => 'nullable|integer|in:0,1',
            'fields.*.property_parent_fields' => 'nullable|integer|in:0,1',
            'fields.*.property_repeat_count' => 'nullable|integer|in:0,1',
            'fields.*.is_custom' => 'nullable|boolean',
            'fields.*.sort_order' => 'nullable|integer',
            'fields.*.col_span' => 'nullable|integer|in:10,12,15,20,30,60',
            'fields.*.options' => 'nullable|array',
            'fields.*.options.*.value' => 'nullable|string|max:255',
            'fields.*.options.*.label' => 'nullable|string|max:255',
            'fields.*.derivedFrom' => 'nullable|array',
            'fields.*.derivedFrom.*' => 'string|max:255',
            'fields.*.optionsSource' => 'nullable|array',
            'fields.*.optionsSource.fields' => 'nullable|array',
            'fields.*.optionsSource.fields.*' => 'string|max:255',
            'fields.*.optionsSource.map' => 'nullable|array',
            'fields.*.lookup_type_id' => 'nullable|integer',
            'fields.*.lookup_type_label' => 'nullable|string|max:255',
            'fields.*.lookup_language' => 'nullable|in:en,np,both',
            'fields.*.columns' => 'nullable|array',
            'fields.*.columns.*.value' => 'nullable|string|max:255',
            'fields.*.columns.*.label' => 'nullable|string|max:255',
            'fields.*.columns.*.label_np' => 'nullable|string|max:255',
            'fields.*.columns.*.control' => 'nullable|string|max:50',
            'fields.*.showFetchButton' => 'nullable|boolean',
            'fields.*.fetchComparisonField' => 'nullable|string|max:255',
            'fields.*.columns.*.type' => 'nullable|string|max:50',
            'fields.*.columns.*.defaultValue' => 'nullable',
            'fields.*.columns.*.numeric' => 'nullable|boolean',
            'fields.*.columns.*.readonly' => 'nullable|boolean',
            'fields.*.columns.*.disabled' => 'nullable|boolean',
            'fields.*.columns.*.required' => 'nullable|boolean',
            'fields.*.columns.*.hidden' => 'nullable|boolean',
            'fields.*.columns.*.sum_insured_limit_field' => 'nullable|integer|in:0,1',
            'fields.*.columns.*.visibleIf' => 'nullable|array',
            'fields.*.columns.*.visibleIf.field' => 'nullable|string|max:255',
            'fields.*.columns.*.visibleIf.value' => 'nullable|string|max:255',
            'fields.*.columns.*.multi_view_fields' => 'nullable|integer|in:0,1',
            'fields.*.columns.*.property_parent_fields' => 'nullable|integer|in:0,1',
            'fields.*.columns.*.is_custom' => 'nullable|boolean',
            'fields.*.columns.*.sort_order' => 'nullable|integer',
            'fields.*.columns.*.options' => 'nullable|array',
            'fields.*.columns.*.options.*.value' => 'nullable|string|max:255',
            'fields.*.columns.*.options.*.label' => 'nullable|string|max:255',
            'fields.*.columns.*.lookup_type_id' => 'nullable|integer',
            'fields.*.columns.*.lookup_type_label' => 'nullable|string|max:255',
            'fields.*.columns.*.lookup_language' => 'nullable|in:en,np,both',
            'fields.*.columns.*.derivedFrom' => 'nullable|array',
            'fields.*.columns.*.derivedFrom.*' => 'string|max:255',
            'fields.*.columns.*.width' => 'nullable|string|max:20',
            'fields.*.extraField' => 'nullable|array',
            'fields.*.extraField.label' => 'nullable|string|max:255',
            'fields.*.extraField.value' => 'nullable|string|max:255',
            'fields.*.extraField.key_locked' => 'nullable|boolean',
            'fields.*.extraField.control' => 'nullable|string|max:50',
            'fields.*.extraField.type' => 'nullable|string|max:50',
            'fields.*.extraField.defaultValue' => 'nullable',
            'fields.*.extraField.options' => 'nullable|array',
            'fields.*.extraField.options.*.value' => 'nullable|string|max:255',
            'fields.*.extraField.options.*.label' => 'nullable|string|max:255',
            'fields.*.columns.*.extraField' => 'nullable|array',
            'fields.*.columns.*.extraField.label' => 'nullable|string|max:255',
            'fields.*.columns.*.extraField.value' => 'nullable|string|max:255',
            'fields.*.columns.*.extraField.key_locked' => 'nullable|boolean',
            'fields.*.columns.*.extraField.control' => 'nullable|string|max:50',
            'fields.*.columns.*.extraField.type' => 'nullable|string|max:50',
            'fields.*.columns.*.extraField.defaultValue' => 'nullable',
            'fields.*.columns.*.extraField.options' => 'nullable|array',
            'fields.*.columns.*.extraField.options.*.value' => 'nullable|string|max:255',
            'fields.*.columns.*.extraField.options.*.label' => 'nullable|string|max:255',
            'fields.*.columns.*.extraFields' => 'nullable|array',
            'fields.*.columns.*.extraFields.*' => 'array',
            'fields.*.columns.*.extraFields.*.label' => 'nullable|string|max:255',
            'fields.*.columns.*.extraFields.*.value' => 'nullable|string|max:255',
            'fields.*.columns.*.extraFields.*.key_locked' => 'nullable|boolean',
            'fields.*.columns.*.extraFields.*.control' => 'nullable|string|max:50',
            'fields.*.columns.*.extraFields.*.type' => 'nullable|string|max:50',
            'fields.*.columns.*.extraFields.*.defaultValue' => 'nullable',
            'fields.*.columns.*.extraFields.*.options' => 'nullable|array',
            'fields.*.columns.*.extraFields.*.options.*.value' => 'nullable|string|max:255',
            'fields.*.columns.*.extraFields.*.options.*.label' => 'nullable|string|max:255',
            'fields.*.default_rows' => 'nullable|array',
            'fields.*.default_rows.*' => 'array',
            'fields.*.default_rows_formulas' => 'nullable|array',
            'fields.*.default_rows_formulas.*' => 'array',
            'fields.*.allowAddRow' => 'nullable|boolean',
            'fields.*.totalLabel' => 'nullable|string|max:255',
            'fields.*.totalFormulas' => 'nullable|array',
            'fields.*.totalFormulas.*' => 'nullable|string|max:2000',
            'fields.*.cellTypes' => 'nullable|array',
            'fields.*.cellOptions' => 'nullable|array',
            'fields.*.columnWidthEnabled' => 'nullable|boolean',
            'fields.*.nepaliLabelEnabled' => 'nullable|boolean',
            'fields.*.itemList' => 'nullable|array',
            'fields.*.itemList.enabled' => 'nullable|boolean',
            'fields.*.itemList.label' => 'nullable|string|max:255',
            'fields.*.itemList.totalColumn' => 'nullable|string|max:255',
            'fields.*.itemList.targetColumn' => 'nullable|string|max:255',
            'fields.*.itemList.columns' => 'nullable|array',
            'fields.*.itemList.columns.*.value' => 'required|string|max:255',
            'fields.*.itemList.columns.*.label' => 'required|string|max:255',
            'fields.*.itemList.columns.*.control' => 'nullable|string|in:input,select,date,nepaliDate',
            'fields.*.itemList.columns.*.type' => 'nullable|string|max:50',
            'fields.*.itemList.columns.*.numeric' => 'nullable|boolean',
            'fields.*.itemList.columns.*.sort_order' => 'nullable|integer',
            'fields.*.itemList.columns.*.options' => 'nullable|array',
            'fields.*.itemList.columns.*.options.*.value' => 'nullable|string|max:255',
            'fields.*.itemList.columns.*.options.*.label' => 'nullable|string|max:255',
        ]);

        $this->validateTableItemLists($data['fields']);

        $product = Product::query()->with('department:id,name')->findOrFail($data['product_id']);
        $currencyControls = ['currency', 'exchange_rate'];
        $configuredInputs = collect($data['fields'])->flatMap(function ($field) {
            $inputs = [$field];
            foreach (($field['columns'] ?? []) as $column) {
                $inputs[] = $column;
                foreach (($column['extraFields'] ?? []) as $extraField) {
                    $inputs[] = $extraField;
                }
            }

            return $inputs;
        });
        $usesSeparateCurrencyControls = $configuredInputs->contains(
            fn($field) => in_array($field['control'] ?? null, $currencyControls, true),
        );
        $isMarineProduct = (int) $product->department_id === 3
            || str_contains(strtolower((string) $product->department?->name), 'marine');

        if ($usesSeparateCurrencyControls && ! $isMarineProduct) {
            throw ValidationException::withMessages([
                'fields' => ['Separate Currency and Exchange Rate fields are available only for Marine policies.'],
            ]);
        }

        $currencyFieldKeys = $configuredInputs
            ->filter(fn($field) => ($field['control'] ?? null) === 'currency')
            ->pluck('value')
            ->filter()
            ->values();
        foreach ($configuredInputs->where('control', 'exchange_rate') as $exchangeRateField) {
            $reference = trim((string) ($exchangeRateField['defaultValue'] ?? ''));
            preg_match('/^@([a-zA-Z_][a-zA-Z0-9_]*)$/', $reference, $matches);
            if (! isset($matches[1]) || ! $currencyFieldKeys->contains($matches[1])) {
                $label = $exchangeRateField['label'] ?? 'Exchange Rate';
                throw ValidationException::withMessages([
                    'fields' => ["$label must reference one configured Currency field."],
                ]);
            }
        }

        $sumInsuredLimitFields = collect($data['fields'])
            ->flatMap(function ($field) {
                $selectedFields = [];

                if ((int) ($field['sum_insured_limit_field'] ?? 0) === 1) {
                    $selectedFields[] = ['field' => $field, 'table' => null];
                }

                foreach (($field['columns'] ?? []) as $column) {
                    if ((int) ($column['sum_insured_limit_field'] ?? 0) === 1) {
                        $selectedFields[] = ['field' => $column, 'table' => $field];
                    }
                }

                return $selectedFields;
            });

        if ($sumInsuredLimitFields->count() > 1) {
            throw ValidationException::withMessages([
                'fields' => ['Only one sum insured limit field can be selected.'],
            ]);
        }

        $sumInsuredLimitSelection = $sumInsuredLimitFields->first();
        $sumInsuredLimitField = $sumInsuredLimitSelection['field'] ?? null;
        $sumInsuredLimitTable = $sumInsuredLimitSelection['table'] ?? null;
        if ($sumInsuredLimitField && (
            ($sumInsuredLimitField['control'] ?? null) !== 'input'
            || ($sumInsuredLimitField['type'] ?? null) !== 'number'
            || (bool) ($sumInsuredLimitField['hidden'] ?? false)
            || ($sumInsuredLimitTable && (
                ($sumInsuredLimitTable['control'] ?? null) !== 'table'
                || (bool) ($sumInsuredLimitTable['hidden'] ?? false)
            ))
        )) {
            throw ValidationException::withMessages([
                'fields' => ['The sum insured limit field must be a visible numeric input field or table column.'],
            ]);
        }

        $product->update([
            'policy_form_fields' => collect($data['fields'])
                ->map(function ($field, $index) {
                    $field['sort_order'] = (int) ($field['sort_order'] ?? $index + 1);

                    if (isset($field['columns']) && is_array($field['columns'])) {
                        $field['columns'] = collect($field['columns'])
                            ->map(fn($column, $columnIndex) => array_merge($column, [
                                'sort_order' => (int) ($column['sort_order'] ?? $columnIndex + 1),
                            ]))
                            ->sortBy('sort_order')
                            ->values()
                            ->all();
                    }

                    return $field;
                })
                ->sortBy('sort_order')
                ->values()
                ->all(),
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json(['message' => 'Product form fields saved']);
    }

    /**
     * Validates the per-row item list config of table fields (Property tables).
     */
    private function validateTableItemLists(array $fields): void
    {
        foreach ($fields as $field) {
            $itemList = $field['itemList'] ?? null;
            if (($field['control'] ?? null) !== 'table' || ! is_array($itemList) || empty($itemList['enabled'])) {
                continue;
            }

            $label = $field['label'] ?? 'Table';
            $itemColumns = collect($itemList['columns'] ?? []);
            if ($itemColumns->isEmpty()) {
                throw ValidationException::withMessages([
                    'fields' => ["$label: the item list needs at least one column."],
                ]);
            }

            $itemKeys = $itemColumns->pluck('value');
            if ($itemKeys->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'fields' => ["$label: item list column keys must be unique."],
                ]);
            }

            $isNumeric = fn($column) => ($column['control'] ?? 'input') === 'input'
                && ($column['type'] ?? null) === 'number';

            $totalColumn = $itemList['totalColumn'] ?? '';
            if ($totalColumn !== '' && ! $itemColumns->contains(
                fn($column) => ($column['value'] ?? null) === $totalColumn && $isNumeric($column),
            )) {
                throw ValidationException::withMessages([
                    'fields' => ["$label: the item total must come from a numeric item column."],
                ]);
            }

            $targetColumn = $itemList['targetColumn'] ?? '';
            if ($targetColumn === '') {
                continue;
            }

            $target = collect($field['columns'] ?? [])->firstWhere('value', $targetColumn);
            $targetIsNumeric = $target
                && (($target['type'] ?? null) === 'number' || ! empty($target['numeric']))
                && empty($target['hidden']);
            if ($totalColumn === '' || ! $targetIsNumeric) {
                throw ValidationException::withMessages([
                    'fields' => ["$label: the item total must go to a visible numeric column of the same table."],
                ]);
            }
        }
    }

    public function productScheduleSettings(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        return response()->json(Product::findOrFail($data['product_id'])->schedule_settings ?? []);
    }

    public function productSummarySettings(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $product = Product::findOrFail($data['product_id']);

        return response()->json($this->normalizedProductSummarySettings($product));
    }

    public function classwiseVatDefault(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'fiscal_year_id' => 'nullable|integer|exists:fiscal_years,id',
        ]);

        $fiscalYear = ! empty($data['fiscal_year_id'])
            ? FiscalYear::find($data['fiscal_year_id'])
            : FiscalYear::where('is_default', true)->first();

        $setting = $fiscalYear
            ? ClasswiseVatSetting::where('fiscal_year', $fiscalYear->fiscal_year)
                ->where('department_id', $data['department_id'])
                ->where('product_id', $data['product_id'])
                ->where('is_default', true)
                ->latest('id')
                ->first()
            : null;

        return response()->json([
            'fiscal_year_id' => $fiscalYear?->id,
            'fiscal_year' => $fiscalYear?->fiscal_year,
            'setting' => $setting,
        ]);
    }

    public function storeProductSummarySettings(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'summary_settings' => 'required|array',
            'summary_settings.schema_version' => 'nullable|integer',
            'summary_settings.dynamic_rows' => 'present|array',
            'summary_settings.dynamic_rows.*.source_field_id' => 'required|string|max:255',
            'summary_settings.dynamic_rows.*.description_override' => 'nullable|string|max:10000',
            'summary_settings.dynamic_rows.*.category' => ['nullable', Rule::in(array_keys(AccountHeadMapping::PREMIUM_CATEGORIES))],
            'summary_settings.dynamic_rows.*.commissionable' => 'nullable|boolean',
            'summary_settings.premium_total' => 'required|array',
            'summary_settings.premium_total.description' => 'required|string|max:255',
            'summary_settings.premium_total.source_field_id' => 'nullable|string|max:255',
            'summary_settings.vat' => 'required|array',
            'summary_settings.vat.description' => 'required|string|max:255',
            'summary_settings.vat.source' => 'required|in:classwise_vat_default',
            'summary_settings.vat.require_default' => 'required|boolean',
            'summary_settings.vat.base_source_field_id' => 'nullable|string|max:255',
            'summary_settings.stamp_duty' => 'required|array',
            'summary_settings.stamp_duty.description' => 'required|string|max:255',
            'summary_settings.stamp_duty.formula' => 'nullable|string|max:1000',
            'summary_settings.age_group_rate' => 'nullable|array',
            'summary_settings.age_group_rate.enabled' => 'nullable|boolean',
            'summary_settings.age_group_rate.table_field_key' => 'nullable|string|max:255',
            'summary_settings.age_group_rate.age_field_key' => 'nullable|string|max:255',
            'summary_settings.age_group_rate.sum_insured_field_key' => 'nullable|string|max:255',
            'summary_settings.age_group_rate.bands' => 'nullable|array',
            'summary_settings.age_group_rate.bands.*.label' => 'nullable|string|max:255',
            'summary_settings.age_group_rate.bands.*.min_age' => 'nullable|array',
            'summary_settings.age_group_rate.bands.*.min_age.years' => 'nullable|integer|min:0|max:100',
            'summary_settings.age_group_rate.bands.*.min_age.months' => 'nullable|integer|min:0|max:1200',
            'summary_settings.age_group_rate.bands.*.min_age.days' => 'nullable|integer|min:0|max:365',
            'summary_settings.age_group_rate.bands.*.max_age' => 'nullable|array',
            'summary_settings.age_group_rate.bands.*.max_age.years' => 'nullable|integer|min:0|max:100',
            'summary_settings.age_group_rate.bands.*.max_age.months' => 'nullable|integer|min:0|max:1200',
            'summary_settings.age_group_rate.bands.*.max_age.days' => 'nullable|integer|min:0|max:365',
            'summary_settings.age_group_rate.bands.*.rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $product = Product::findOrFail($data['product_id']);
        $summarySettings = $this->validateAndNormalizeProductSummarySettings(
            $data['summary_settings'],
            $product,
        );

        $product->update([
            'summary_settings' => $summarySettings,
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Product summary settings saved',
            'summary_settings' => $summarySettings,
        ]);
    }

    public function storeProductScheduleSettings(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'policy_form_fields' => 'nullable|array',
            'policy_form_fields.*.title' => 'nullable|string|max:255',
            'policy_form_fields.*.content' => 'nullable|string',
            'schedule4_notes' => 'nullable|array',
            'schedule4_notes.*' => 'nullable|string',
            'schedule5_questionnaire_rows' => 'nullable|array',
            'schedule5_questionnaire_rows.*.sn' => 'nullable',
            'schedule5_questionnaire_rows.*.question' => 'nullable|string',
            'schedule5_questionnaire_rows.*.answer' => 'nullable|string',
            'schedule5_notes' => 'nullable|string',
            'schedule6_notes' => 'nullable|array',
            'schedule6_notes.*' => 'nullable|string',
            'allow_installment' => 'nullable|boolean',
            'allow_endorsement_manual_calculation' => 'nullable|boolean',
            'installment_schedule' => 'nullable|array',
            'installment_schedule.row_count_field' => 'nullable|string',
            'installment_schedule.premium_source_field' => 'nullable|string',
            'installment_schedule.show_exchange_rate' => 'nullable|boolean',
            'installment_schedule.type_installment_field' => 'nullable|string',
        ]);

        Product::findOrFail($data['product_id'])->update([
            'schedule_settings' => [
                'policy_form_fields' => $data['policy_form_fields'] ?? [],
                'schedule4_notes' => array_values($data['schedule4_notes'] ?? []),
                'schedule5_questionnaire_rows' => array_values($data['schedule5_questionnaire_rows'] ?? []),
                'schedule5_notes' => $data['schedule5_notes'] ?? '',
                'schedule6_notes' => array_values($data['schedule6_notes'] ?? []),
                'allow_installment' => $data['allow_installment'] ?? false,
                'allow_endorsement_manual_calculation' => $data['allow_endorsement_manual_calculation'] ?? true,
                'installment_schedule' => $data['installment_schedule'] ?? [
                    'row_count_field' => '',
                    'premium_source_field' => '',
                    'show_exchange_rate' => false,
                    'type_installment_field' => '',
                ],
            ],
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json(['message' => 'Product schedule settings saved']);
    }

    public function storeFormulaRules(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'formula_rules' => 'present|array',
            'formula_rules.*.field_key' => 'required|string|max:255',
            'formula_rules.*.particular' => 'required|string|max:255',
            'formula_rules.*.input_key' => 'nullable|string|max:255',
            'formula_rules.*.section' => 'nullable|in:comprehensive,third_party',
            'formula_rules.*.rule_type' => 'nullable|in:tier,fixed,lookup,multi_condition',
            'formula_rules.*.formula_config' => 'required|array',
            'formula_rules.*.sort_order' => 'nullable|integer',
            'formula_rules.*.is_active' => 'nullable|boolean',
        ]);

        $formulaRules = collect($data['formula_rules'])
            ->values()
            ->map(fn($rule, $index) => array_merge($rule, ['sort_order' => $index + 1]))
            ->all();

        $fieldKeys = collect($formulaRules)->pluck('field_key')->filter()->values();

        PolicyFormulaRule::where([
            'department_id' => $data['department_id'],
            'product_id' => $data['product_id'],
        ])->whereNotIn('field_key', $fieldKeys)->delete();

        foreach ($formulaRules as $index => $rule) {
            PolicyFormulaRule::updateOrCreate(
                ['product_id' => $data['product_id'], 'field_key' => $rule['field_key']],
                [
                    'department_id' => $data['department_id'],
                    'particular' => $rule['particular'],
                    'input_key' => $rule['input_key'],
                    'section' => $rule['section'] ?? 'comprehensive',
                    'rule_type' => $rule['rule_type'] ?? 'tier',
                    'formula_config' => $rule['formula_config'],
                    'sort_order' => $index + 1,
                    'is_active' => $rule['is_active'] ?? true,
                ]
            );
        }

        $this->syncProductFormulaSetting($data['department_id'], $data['product_id'], $request->user()?->id);

        return response()->json(['message' => 'Formula rules saved']);
    }
    public function listBackups(Request $request)
    {
        $files = collect(Storage::disk('local')->files('policy-backups'))
            ->map(fn($path) => [
                'filename' => basename($path),
                'size' => Storage::disk('local')->size($path),
                'modified_at' => Storage::disk('local')->lastModified($path),
            ])
            ->sortByDesc('modified_at')
            ->values();

        return response()->json($files);
    }

    public function downloadBackup(Request $request, string $filename)
    {
        $path = "policy-backups/{$filename}";
        if (
            !preg_match('/^all-products-policy-backup-\d{4}-\d{2}-\d{2}\.json$/', $filename) ||
            !Storage::disk('local')->exists($path)
        ) {
            abort(404);
        }
        return response()->streamDownload(function () use ($path) {
            $stream = Storage::disk('local')->readStream($path);
            if ($stream === false) {
                abort(404);
            }

            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function exportAllSettings(Request $request)
    {
        return response()->json(app(\App\Services\PolicySettingsSync::class)->export());
    }

    //export and import product settings
    public function exportProductSettings(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
        ]);

        $product = Product::findOrFail($data['product_id']);

        return response()->json([
            'meta' => [
                'exported_at' => now()->toIso8601String(),
                'department_id' => (int) $data['department_id'],
                'product_id' => (int) $data['product_id'],
            ],
            'policy_form_fields' => $product->policy_form_fields ?? [],
            'summary_settings' => $product->summary_settings,
            'risk_premium' => PolicyRateRule::where([
                'department_id' => $data['department_id'],
                'product_id' => $data['product_id'],
            ])->orderBy('sort_order')->get(),
            'formula_rules' => PolicyFormulaRule::where([
                'department_id' => $data['department_id'],
                'product_id' => $data['product_id'],
            ])->orderBy('sort_order')->get(),
            'templates' => DB::table('policy_warranty_templates')->where([
                'department_id' => $data['department_id'],
                'product_id' => $data['product_id'],
            ])->get(),
        ]);
    }

    public function importAllSettings(Request $request)
    {
        $data = $request->validate([
            'payload' => 'required|array',
            'mode' => 'required|in:merge,replace',
            'dry_run' => 'boolean',
            'confirm' => 'nullable|string',
        ]);
        $dry = (bool) ($data['dry_run'] ?? false);
        $sync = app(\App\Services\PolicySettingsSync::class);

        if ($data['mode'] === 'replace' && !$dry) {
            abort_if(app()->isProduction() && !config('app.allow_settings_replace'), 403, 'Replace import is disabled in production.');
            abort_unless(($data['confirm'] ?? null) === 'REPLACE', 422, 'Type REPLACE to confirm.');
            Storage::disk('local')->put(
                'policy-backups/pre-import-' . now()->format('Ymd-His') . '.json',
                json_encode($sync->export()),
            );
        }

        try {
            $report = $sync->import($data['payload'], $data['mode'], $dry, $request->user()?->id);
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            abort(409, 'Another settings import is still running. Try again in a moment.');
        }

        return response()->json(['dry_run' => $dry, 'report' => $report]);
    }

    public function importProductSettings(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'policy_form_fields' => 'nullable|array',
            'summary_settings' => 'nullable|array',
            'risk_premium' => 'nullable|array',
            'formula_rules' => 'nullable|array',
            'templates' => 'nullable|array',
        ]);

        DB::transaction(function () use ($data, $request) {
            $departmentId = $data['department_id'];
            $productId = $data['product_id'];

            if (array_key_exists('policy_form_fields', $data)) {
                Product::findOrFail($productId)->update([
                    'policy_form_fields' => $data['policy_form_fields'] ?? [],
                    'updated_by' => $request->user()?->id,
                ]);
            }

            if (array_key_exists('risk_premium', $data)) {
                PolicyRateRule::where([
                    'department_id' => $departmentId,
                    'product_id' => $productId,
                ])->delete();

                foreach (($data['risk_premium'] ?? []) as $row) {
                    PolicyRateRule::create(array_merge($row, [
                        'department_id' => $departmentId,
                        'product_id' => $productId,
                        'id' => null,
                    ]));
                }
            }

            if (array_key_exists('summary_settings', $data)) {
                $product = Product::findOrFail($productId);
                $summarySettings = $this->validateAndNormalizeProductSummarySettings(
                    $data['summary_settings'] ?? [],
                    $product,
                );
                $product->update([
                    'summary_settings' => $summarySettings,
                    'updated_by' => $request->user()?->id,
                ]);
            }

            if (array_key_exists('formula_rules', $data)) {
                PolicyFormulaRule::where([
                    'department_id' => $departmentId,
                    'product_id' => $productId,
                ])->delete();

                foreach (($data['formula_rules'] ?? []) as $row) {
                    PolicyFormulaRule::create(array_merge($row, [
                        'department_id' => $departmentId,
                        'product_id' => $productId,
                        'id' => null,
                    ]));
                }
            }

            if (array_key_exists('templates', $data)) {
                DB::table('policy_warranty_templates')->where([
                    'department_id' => $departmentId,
                    'product_id' => $productId,
                ])->delete();

                foreach (($data['templates'] ?? []) as $row) {
                    DB::table('policy_warranty_templates')->insert([
                        'field_key' => $row['field_key'],
                        'language' => in_array($row['language'] ?? null, ['en', 'ne'], true) ? $row['language'] : 'ne',
                        'label' => $row['label'],
                        'text' => $row['text'],
                        'department_id' => $departmentId,
                        'product_id' => $productId,
                        'created_by' => $request->user()?->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $this->syncProductFormulaSetting($departmentId, $productId, $request->user()?->id);
        });

        return response()->json(['message' => 'Product settings imported']);
    }

    public function calculate(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'policy_data' => 'required|array',
        ]);

        $rules = PolicyRateRule::where([
            'department_id' => $data['department_id'],
            'product_id' => $data['product_id'],
        ])
            ->orderBy('sort_order')
            ->orderByRaw("CASE WHEN row_type = 'group' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        return response()->json($rules->values());
    }

    private function calculateRule(PolicyFormulaRule $rule, mixed $value): float
    {
        if ($rule->rule_type === 'fixed') {
            return round((float) ($rule->formula_config['amount'] ?? 0), 0);
        }

        $numeric = (float) $value;
        foreach (($rule->formula_config['tiers'] ?? []) as $tier) {
            $min = $tier['min'] ?? null;
            $max = $tier['max'] ?? null;
            if (($min === null || $numeric >= $min) && ($max === null || $numeric <= $max)) {
                return round((float) ($tier['amount'] ?? 0), 0);
            }
        }

        return 0;
    }

    private function resolveRuleValue(PolicyFormulaRule $rule, array $policyData): mixed
    {
        if (!in_array($rule->input_key, ['vehicle_age', 'age_of_vehicle'], true)) {
            return $this->policyValue($policyData, $rule->input_key);
        }

        $displayAge = data_get($policyData, 'vehicle_age_display.years');
        if ($displayAge !== null && is_numeric($displayAge)) {
            return max(0, (int) $displayAge);
        }

        $registrationDate = $this->policyValue($policyData, 'registration_date_ad') ?: $this->policyValue($policyData, 'registration_date');
        if ($registrationDate) {
            try {
                $date = Carbon::parse($registrationDate);
                return $date->greaterThan(now()) ? 0 : $date->diffInYears(now());
            } catch (\Throwable) {
                // Fall back to manufacture year for legacy records or non-parseable dates.
            }
        }

        $manufactureYear = (int) $this->policyValue($policyData, 'year_of_manufacture');
        if ($manufactureYear <= 0) {
            return null;
        }

        return max(0, now()->year - $manufactureYear);
    }

    private function policyValue(array $policyData, ?string $key): mixed
    {
        if (!$key) {
            return null;
        }

        $value = data_get($policyData, $key);
        if ($value !== null && $value !== '') {
            return $value;
        }

        $formField = data_get($policyData, "policy_form_fields.$key");
        if (is_array($formField)) {
            return $formField['value'] ?? $formField['content'] ?? null;
        }

        if ($formField !== null && $formField !== '') {
            return $formField;
        }

        $aliases = [
            'passengers' => ['total_number_of_seats'],
            'total_number_of_seats' => ['passengers'],
        ];

        foreach ($aliases[$key] ?? [] as $alias) {
            $aliasValue = data_get($policyData, $alias);
            if ($aliasValue !== null && $aliasValue !== '') {
                return $aliasValue;
            }
        }

        return null;
    }

    public function templates(Request $request)
    {
        $query = DB::table('policy_warranty_templates');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('language')) {
            $query->where('language', $request->language);
        }

        $templates = $query->orderBy('field_key')->orderBy('label')->get();
        $endorsementNumbersByTemplate = DB::table('policy_warranty_template_endorsement_numbers as template_endorsements')
            ->join('endorsement_numbers', 'endorsement_numbers.id', '=', 'template_endorsements.endorsement_number_id')
            ->whereIn('policy_warranty_template_id', $templates->pluck('id'))
            ->orderBy('endorsement_numbers.code')
            ->get([
                'template_endorsements.policy_warranty_template_id',
                'endorsement_numbers.id',
                'endorsement_numbers.code',
                'endorsement_numbers.name',
            ])
            ->groupBy('policy_warranty_template_id');

        return response()->json($templates->map(function ($template) use ($endorsementNumbersByTemplate) {
            $endorsementNumbers = $endorsementNumbersByTemplate->get($template->id, collect());
            $template->endorsement_number_ids = $endorsementNumbers->pluck('id')->map(fn ($id) => (int) $id)->values();
            $template->endorsement_numbers = $endorsementNumbers->map(fn ($endorsementNumber) => [
                'id' => (int) $endorsementNumber->id,
                'code' => (int) $endorsementNumber->code,
                'name' => $endorsementNumber->name,
            ])->values();

            return $template;
        }));
    }

    public function endorsementNumbers()
    {
        return DB::table('endorsement_numbers')
            ->orderBy('code')
            ->get(['id', 'code', 'name'])
            ->map(fn ($endorsementNumber) => [
                'value' => $endorsementNumber->id,
                'label' => $endorsementNumber->code.' - '.$endorsementNumber->name,
            ]);
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'field_key' => 'required|in:general_template,warranty_template,risk_and_situation',
            'language' => 'sometimes|in:en,ne',
            'label' => 'required|string|max:255',
            'text' => 'required|string',
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'endorsement_number_ids' => 'exclude_unless:field_key,warranty_template|sometimes|array',
            'endorsement_number_ids.*' => 'integer|distinct|exists:endorsement_numbers,id',
        ]);

        $endorsementNumberIds = $data['endorsement_number_ids'] ?? [];
        unset($data['endorsement_number_ids']);

        $id = DB::transaction(function () use ($data, $endorsementNumberIds, $request) {
            $id = DB::table('policy_warranty_templates')->insertGetId($data + [
                'created_by' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->syncTemplateEndorsementNumbers($id, $endorsementNumberIds);

            return $id;
        });

        return response()->json(['id' => $id, 'message' => 'Template saved'], 201);
    }

    public function updateTemplate(Request $request, int $id)
    {
        $data = $request->validate([
            'field_key' => 'required|in:general_template,warranty_template,risk_and_situation',
            'language' => 'sometimes|in:en,ne',
            'label' => 'required|string|max:255',
            'text' => 'required|string',
            'endorsement_number_ids' => 'exclude_unless:field_key,warranty_template|sometimes|array',
            'endorsement_number_ids.*' => 'integer|distinct|exists:endorsement_numbers,id',
        ]);

        $endorsementNumberIds = $data['endorsement_number_ids'] ?? [];
        $syncEndorsementNumbers = $data['field_key'] !== 'warranty_template'
            || array_key_exists('endorsement_number_ids', $data);
        unset($data['endorsement_number_ids']);

        DB::transaction(function () use ($data, $endorsementNumberIds, $syncEndorsementNumbers, $id) {
            DB::table('policy_warranty_templates')->where('id', $id)->update($data + ['updated_at' => now()]);
            if ($syncEndorsementNumbers) {
                $this->syncTemplateEndorsementNumbers($id, $endorsementNumberIds);
            }
        });

        return response()->json(['message' => 'Template updated']);
    }

    public function destroyTemplate(int $id)
    {
        DB::table('policy_warranty_templates')->where('id', $id)->delete();

        return response()->json(null, 204);
    }

    private function syncTemplateEndorsementNumbers(int $templateId, array $endorsementNumberIds): void
    {
        DB::table('policy_warranty_template_endorsement_numbers')
            ->where('policy_warranty_template_id', $templateId)
            ->delete();

        if ($endorsementNumberIds) {
            DB::table('policy_warranty_template_endorsement_numbers')->insert(
                collect($endorsementNumberIds)
                    ->unique()
                    ->map(fn ($endorsementNumberId) => [
                        'policy_warranty_template_id' => $templateId,
                        'endorsement_number_id' => $endorsementNumberId,
                    ])
                    ->all(),
            );
        }
    }

    public function latestPolicy(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'required_without:document_no|nullable|exists:clients,id',
            'policy_id' => 'nullable|integer|exists:policies,id',
            'department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|exists:products,id',
            'fiscal_year_id' => 'nullable|integer|exists:fiscal_years,id',
            'document_no' => 'nullable|string|max:255',
        ]);

        $fiscalYearId = null;
        if (! empty($data['fiscal_year_id'])) {
            $fiscalYearId = $this->isAdmin($request)
                ? (int) $data['fiscal_year_id']
                : FiscalYear::query()->where('is_default', true)->value('id');
        }

        $policy = DB::table('policies as p')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->leftJoin('policies as parent_policy', 'parent_policy.id', '=', 'p.parent_policy_id')
            ->when(!empty($data['client_id']), fn($query) => $query->where('p.client_id', $data['client_id']), fn($query) => $query->whereNull('p.client_id'))
            ->when(!empty($data['policy_id']), fn($query) => $query->where('p.id', $data['policy_id']))
            ->when(!empty($data['department_id']), fn($query) => $query->where('p.department_id', $data['department_id']))
            ->when(!empty($data['product_id']), fn($query) => $query->where('p.product_id', $data['product_id']))
            ->when($fiscalYearId, fn($query) => $query->where('p.fiscal_year_id', $fiscalYearId))
            ->when(!empty($data['document_no']), fn($query) => $query->where('p.document_no', $data['document_no']))
            ->when(empty($data['document_no']) && empty($data['policy_id']), fn($query) => $query->where('p.is_pending', false))
            ->select([
                'p.*',
                'b.branch_name_english as branch_name',
                'b.branch_name_nepali',
                'b.branch_code',
                'parent_policy.policy_number as parent_policy_number',
                'parent_policy.policy_data as parent_policy_data',
            ])
            ->latest('p.id')
            ->first();

        if (!$policy) {
            return response()->json(null);
        }

        $policy->policy_data = $this->policyDataWithPolicyInformation($policy);
        $policy->parent_policy_data = json_decode($policy->parent_policy_data ?: '', true) ?: null;
        // risk_premium is the canonical current snapshot. Fall back to the
        // legacy calculation_result column for older records only.
        $policy->risk_premium = json_decode($policy->risk_premium, true)
            ?: (json_decode($policy->calculation_result, true) ?: []);
        $policy->calculation_result = $policy->risk_premium;
        $policy->policy_summary = json_decode($policy->policy_summary, true) ?: null;
        $policy->warranties = PolicyWarranties::normalize($policy->warranties);
        $policy->schedule_reference = $this->endorsementScheduleReference($policy);

        // Keep the client balance available to the calculation UI. Refunds
        // reduce the balance; all policy types are included in the average.
        $clientPolicies = DB::table('policies')
            ->where('client_id', $policy->client_id)
            ->where('product_id', $policy->product_id)
            ->where('policy_type', '!=', Policy::POLICY_TYPE_OWNERSHIP_TRANSFER)
            ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('id', $policy->is_pending ? $policy->id : 0))
            ->get(['policy_type', 'policy_data']);
        $signedSums = $clientPolicies->map(function ($item) {
            $data = json_decode($item->policy_data ?: '{}', true) ?: [];
            $sum = is_numeric($data['sum_insured'] ?? null)
                ? (float) $data['sum_insured']
                : collect($data)
                    ->filter(fn ($value, $key) => str_starts_with((string) $key, 'total_sum_insured') && is_numeric($value))
                    ->sum();
            return $item->policy_type === Policy::POLICY_TYPE_REFUND ? -abs($sum) : $sum;
        });
        $policy->client_policy_total_sum_insured = round($signedSums->sum(), 2);
        $policy->client_policy_average_sum_insured = $signedSums->count()
            ? round($signedSums->avg(), 2)
            : 0;

        $currentFormulaSetting = (!empty($policy->department_id) && !empty($policy->product_id))
            ? $this->activeFormulaSetting((int) $policy->department_id, (int) $policy->product_id)
            : null;
        $policy->current_formula_settings_version = $currentFormulaSetting?->version;
        $policy->calculation_is_stale = $currentFormulaSetting?->version !== null
            && (int) $policy->formula_settings_version < (int) $currentFormulaSetting->version;

        return response()->json($policy);
    }

    public function fiscalYears(Request $request)
    {
        $fiscalYears = FiscalYear::query()
            ->select('id', 'fiscal_year', 'start_date', 'end_date', 'is_default')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $fiscalYears,
            'default_fiscal_year_id' => $fiscalYears->firstWhere('is_default', true)?->id,
            'can_select_fiscal_year' => $this->isAdmin($request),
        ]);
    }

    public function templateData(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|exists:products,id',
            'document_no' => 'nullable|string|max:255',
        ]);

        // Load the policy that is open in the editor. Without a document
        // number this falls back to the client's latest policy for the product.
        $policy = DB::table('policies as p')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->where('p.client_id', $data['client_id'])
            ->when(!empty($data['document_no']), fn($query) => $query->where('p.document_no', $data['document_no']))
            ->when(!empty($data['department_id']), fn($query) => $query->where('p.department_id', $data['department_id']))
            ->when(!empty($data['product_id']), fn($query) => $query->where('p.product_id', $data['product_id']))
            ->when(empty($data['document_no']), fn($query) => $query->where('p.is_pending', false))
            ->select('p.*', 'b.branch_name_english', 'b.branch_name_nepali', 'b.branch_name_english', 'b.branch_code')
            ->latest('p.id')
            ->first();

        if (!$policy) {
            return response()->json(['message' => 'No saved policy data found for this client.'], 404);
        }

        $policyData = $this->policyDataWithPolicyInformation($policy);
        $policyData['branch_name_nepali'] = $policy->branch_name_nepali;
        $policyData['branch_name_english'] = $policy->branch_name_english;
        $policyData['branch_code'] = $policy->branch_code;
        $riskPremium = json_decode($policy->risk_premium, true)
            ?: (json_decode($policy->calculation_result, true) ?: []);
        $calculationResult = $riskPremium;
        $warranties = PolicyWarranties::normalize($policy->warranties);
        $client = Client::query()
            ->with(['kycDetail.honour', 'kycDetail.occupation', 'kycDetail.localLevel', 'kycDetail.district'])
            ->select(['id', 'c_name', 'c_address', 'c_phone', 'email'])
            ->find($policy->client_id);
        $proposerClient = !empty($policyData['proposer_client_id'])
            ? Client::query()
                ->with(['kycDetail.honour', 'kycDetail.occupation', 'kycDetail.localLevel', 'kycDetail.district'])
                ->select(['id', 'c_name', 'c_address', 'c_phone', 'email'])
                ->find($policyData['proposer_client_id'])
            : null;
        $careOfClient = !empty($policyData['care_of'])
            ? Client::query()
                ->with(['kycDetail.honour', 'kycDetail.localLevel', 'kycDetail.district'])
                ->select(['id', 'c_name', 'c_address'])
                ->find($policyData['care_of'])
            : null;
        $bankFinanceClient = !empty($policyData['bank_finance_client_id'])
            ? Client::query()
                ->with(['kycDetail.honour', 'kycDetail.localLevel', 'kycDetail.district'])
                ->select(['id', 'c_name', 'c_address'])
                ->find($policyData['bank_finance_client_id'])
            : null;
        $careOfBranch = $careOfClient && !empty($policyData['care_of_branch_id'])
            ? $careOfClient->branches()->find($policyData['care_of_branch_id'])
            : null;
        $siteSettings = SiteSetting::query()
            ->whereIn('key', ['site_logo', 'company_stamp'])
            ->get()
            ->keyBy('key');
        $rateRows = PolicyRateRule::where([
            'department_id' => $policy->department_id,
            'product_id' => $policy->product_id,
        ])->get()->keyBy('field_key');
        $scheduleSettings = Product::find($policy->product_id)?->schedule_settings ?? [];
        $premiumCollection = DB::table('premium_collections')
            ->where('policy_id', $policy->id)
            ->latest('id')
            ->first(['receipt_no', 'collection_date', 'created_at']);
        // An invoice number is only issued once the tax invoice has been generated.
        $taxInvoiceNo = $policy->tax_invoice_generated_at
            ? DB::table('tax_invoices')->where('policy_id', $policy->id)->value('invoice_no')
            : null;

        return response()->json([
            'policy_id' => $policy->id,
            'policy_data' => $policyData,
            'risk_premium' => $riskPremium,
            'calculation_result' => $calculationResult,
            'policy_summary' => json_decode($policy->policy_summary, true) ?: null,
            'warranties' => $warranties,
            'schedule_settings' => $scheduleSettings,
            'client' => $client,
            'proposer_client' => $proposerClient,
            'care_of_client' => $careOfClient,
            'bank_finance_client' => $bankFinanceClient,
            'care_of_branch' => $careOfBranch,
            'insurer' => [
                'logo_url' => $siteSettings->get('site_logo')?->value,
                'stamp_url' => $siteSettings->get('company_stamp')?->value,
            ],
            'calculation_summary' => $this->templateCalculationSummary($policyData, $riskPremium, $rateRows),
            'premium_collection' => $premiumCollection ? [
                'receipt_no' => $premiumCollection->receipt_no,
                'collection_date' => $premiumCollection->collection_date,
                'collected_at' => $premiumCollection->created_at
                    ? Carbon::parse($premiumCollection->created_at)->toIso8601String()
                    : null,
            ] : null,
            'tax_invoice' => $taxInvoiceNo ? [
                'invoice_no' => $taxInvoiceNo,
                'generated_at' => Carbon::parse($policy->tax_invoice_generated_at)->toIso8601String(),
            ] : null,
        ]);
    }

    private function templateCalculationSummary(array $policyData, array $riskPremium, $rateRows): array
    {
        $rows = collect($riskPremium)->keyBy('field_key');
        $number = static function (mixed $value): float {
            $numeric = str_replace(',', '', (string) ($value ?? 0));

            return is_numeric($numeric) ? (float) $numeric : 0;
        };
        $premiumAmount = static fn(?array $row): float => $number($row['premium_amount'] ?? $row['amount'] ?? 0);
        $fallbackRates = [
            'as_per_cc_of_motor_cycle_basic_premium' => 1.5,
            'direct_discount' => 2.5,
            'rsd_of_sum_insured' => 0.1,
            'sabotage_terrorism_sum_insured' => 0.1,
        ];
        $rate = static fn(string $key): float => $rateRows->has($key)
            ? $number($rateRows->get($key)?->rate)
            : ($fallbackRates[$key] ?? 0);

        $sumInsured = $number(data_get($policyData, 'declared_price_excluding_others_goods'))
            + $number(data_get($policyData, 'declared_value_of_others_property'));
        $basicPremium = $sumInsured * ($rate('as_per_cc_of_motor_cycle_basic_premium') / 100);
        $ageLoadingPercent = abs($premiumAmount($rows->get('additional_premium_for_vehicle_years_old')));
        $voluntaryDiscountPercent = abs($premiumAmount($rows->get('discount_on_voluntary_excess')));
        $noClaimDiscountPercent = abs($premiumAmount($rows->get('no_claim_discount_for_years')));

        $subtotalAfterAge = $basicPremium + ($basicPremium * ($ageLoadingPercent / 100));
        $subtotalAfterVoluntary = $subtotalAfterAge - ($subtotalAfterAge * ($voluntaryDiscountPercent / 100));
        $subtotalAfterNcd = $subtotalAfterVoluntary - ($subtotalAfterVoluntary * ($noClaimDiscountPercent / 100));
        $directDiscountPercent = data_get($policyData, 'type_of_insurance') === 'co_insurance'
            ? 0
            : abs($rate('direct_discount'));
        $subtotalAfterDirect = $subtotalAfterNcd - ($subtotalAfterNcd * ($directDiscountPercent / 100));
        $ownDamagePremium = max($subtotalAfterDirect, 1000);

        $thirdPartyBase = $premiumAmount($rows->get('cc_of_motorcycle'));
        $thirdPartyDiscount = - ($thirdPartyBase * ($noClaimDiscountPercent / 100));
        $thirdPartyPremium = $thirdPartyBase + $thirdPartyDiscount;

        $hasRsdCover = strcasecmp((string) data_get($policyData, 'rsd_terrorism_cover'), 'Yes') === 0;
        $rsdPremium = $hasRsdCover ? $sumInsured * ($rate('rsd_of_sum_insured') / 100) : 0;
        $sabotagePremium = $hasRsdCover ? $sumInsured * ($rate('sabotage_terrorism_sum_insured') / 100) : 0;
        $riderPremium = $hasRsdCover ? 250 : 0;
        $riskGroupPremium = $rsdPremium + $sabotagePremium;
        $ownershipTransferCharge = $number(data_get($policyData, 'ownership_transfer_charge'));

        // NOTE: premium_subtotal, stamp_duty, vat_rate, vat_amount, and grand_total
        // are no longer computed here — the frontend derives these from the
        // component premiums below via premiumSubtotalFromLines()/totalPremium
        // in motorcycleScheduleRelations.js, so they stay in sync with what's
        // actually displayed in the schedule's premium line items.
        return [
            'own_damage_premium' => round($ownDamagePremium, 2),
            'third_party_base' => round($thirdPartyBase, 2),
            'third_party_discount_percent' => round($noClaimDiscountPercent, 2),
            'third_party_discount' => round($thirdPartyDiscount, 2),
            'third_party_premium' => round($thirdPartyPremium, 2),
            'risk_group_premium' => round($riskGroupPremium, 2),
            'rider_premium' => round($riderPremium, 2),
            'ownership_transfer_charge' => round($ownershipTransferCharge, 2),
        ];
    }

    public function uploadFieldDocument(Request $request)
    {
        $request->validate(['file' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,webp,gif,bmp,heic,doc,docx,xls,xlsx']);
        $file = $request->file('file');
        $path = $file->store('policy-documents', 'public');

        return response()->json([
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'size' => $file->getSize(),
        ]);
    }

    public function fetchPolicyByNumber(Request $request)
    {
        $data = $request->validate([
            'policy_number' => 'required|string|max:255',
            'comparison_field' => 'nullable|string',
        ]);

        $policyNumber = trim($data['policy_number']);
        $comparisonField = isset($data['comparison_field']) ? trim($data['comparison_field']) : null;

        // Reference fetches must never use an unapproved draft, including an
        // endorsement draft that carries the original policy number.
        $query = DB::table('policies')
            ->whereNull('deleted_at')
            ->whereNotNull('verified_at');

        if ($comparisonField) {
            // Use the specified comparison field (e.g., @policy_number)
            $fieldName = ltrim($comparisonField, '@');
            if (in_array($fieldName, ['policy_number', 'policy_no'], true)) {
                $query->where(function ($builder) use ($policyNumber) {
                    $builder->where('policy_number', $policyNumber)
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$.policy_number')) = ?", [$policyNumber])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$.policy_no')) = ?", [$policyNumber]);
                });
            } else {
                $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$." . $fieldName . "')) = ?", [$policyNumber]);
            }
        } else {
            // Keep the JSON fallbacks until all installations have run PolicyNumberSeeder.
            $query->where(function ($q) use ($policyNumber) {
                $q->where('policy_number', $policyNumber)
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$.policy_number')) = ?", [$policyNumber])
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$.policy_no')) = ?", [$policyNumber])
                    ->orWhereRaw("JSON_SEARCH(policy_data, 'one', ?) IS NOT NULL", [$policyNumber]);
            });
        }

        $policy = $query->latest('id')->first();

        if (!$policy) {
            return response()->json(['message' => 'Policy not found with this policy number'], 404);
        }

        $policyData = $this->policyDataWithPolicyInformation($policy);

        return response()->json([
            'policy_id' => $policy->id,
            'policy_number' => $policy->policy_number,
            'policy_data' => $policyData,
        ]);
    }

    public function storePolicy(Request $request)
    {
        $data = $request->validate([
            'policy_id' => 'nullable|integer',
            'parent_policy_id' => 'nullable|integer|exists:policies,id',
            'department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|exists:products,id',
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'fiscal_year_id' => 'nullable|integer|exists:fiscal_years,id',
            'policy_number' => 'nullable|string|max:255',
            'document_no' => 'nullable|string|max:255',
            'document_type' => ['sometimes', 'string', 'max:255', Rule::in([
                Policy::DOCUMENT_TYPE_DRAFT,
                Policy::DOCUMENT_TYPE_DEBIT_NOTE,
            ])],
            'policy_type' => ['sometimes', 'string', 'max:255', Rule::in([
                Policy::POLICY_TYPE_FRESH,
                Policy::POLICY_TYPE_RENEWAL,
                Policy::POLICY_TYPE_ADDITIONAL,
                Policy::POLICY_TYPE_REFUND,
                'cancellation_policy',
                Policy::POLICY_TYPE_ENDORSEMENT,
                Policy::POLICY_TYPE_NIL_ENDORSEMENT,
                Policy::POLICY_TYPE_OWNERSHIP_TRANSFER,
            ])],
            'endorsement_type' => ['sometimes', 'nullable', 'string', 'max:255', Rule::in(Policy::ENDORSEMENT_TYPES)],
            'type_of_insurance' => 'nullable|string|max:255',
            'co_insured_company' => 'nullable|string|max:255',
            'co_insured_percentage' => 'nullable|numeric|between:0,100',
            'proposal_date' => 'nullable|date',
            'issue_date_ad' => 'nullable|date',
            'policy_period_from' => 'nullable|date',
            'policy_period_to' => 'nullable|date',
            'policy_period_from_bs' => 'nullable|string|max:10',
            'policy_period_to_bs' => 'nullable|string|max:10',
            'policy_data' => 'required|array',
            'risk_premium' => 'nullable|array',
            'policy_summary' => 'nullable|array',
            'client_id' => 'nullable|exists:clients,id',
            'warranties' => 'nullable|array',
        ]);

        // Keep nested checks separate so Laravel does not strip the other dynamic policy fields
        // from the validated policy_data array.
        $request->validate([
            'policy_data.care_of' => 'sometimes|nullable|integer|exists:clients,id',
            'policy_data.proposer_client_id' => 'sometimes|nullable|integer|exists:clients,id',
            'policy_data.proposer_branch_id' => 'sometimes|nullable|integer|exists:client_branches,id',
            // Legacy bank IDs remain in policy data, but the banks lookup table was removed.
            'policy_data.bank_finance_id' => 'sometimes|nullable|integer',
            'policy_data.bank_finance_client_id' => 'sometimes|nullable|integer|exists:clients,id',
            'policy_data.insured_branch_id' => 'sometimes|nullable|integer|exists:client_branches,id',
            'policy_data.bank_finance_branch_id' => 'sometimes|nullable|integer|exists:client_branches,id',
            'policy_data.care_of_branch_id' => 'sometimes|nullable|integer|exists:client_branches,id',
        ]);

        $this->ensureOwnBranch($request, $data['branch_id'] ?? null);

        // Drafts may be saved without a client; policy number is assigned once a client is attached.
        $clientId = $data['client_id'] ?? null;
        $client = $clientId ? Client::query()
            ->with(['kycDetail.occupation', 'kycDetail.localLevel', 'kycDetail.district'])
            ->findOrFail($clientId) : null;
        $clientScope = fn ($q) => $clientId
            ? $q->where(fn ($w) => $w->where('client_id', $clientId)->orWhereNull('client_id'))
            : $q->whereNull('client_id');

        $setting = (!empty($data['department_id']) && !empty($data['product_id']))
            ? $this->activeFormulaSetting($data['department_id'], $data['product_id'])
            : null;

        $scopeFiscalYearId = empty($data['policy_id'])
            ? $this->resolvePolicyFiscalYearId($request, $data['fiscal_year_id'] ?? null)
            : null;

        // Live policies, plus new endorsements waiting for their first save.
        $savable = fn ($q) => $q->where(fn ($w) => $w->whereNull('deleted_at')->orWhere('is_pending', true));

        $existingPolicy = !empty($data['policy_id'])
            ? DB::table('policies')
            ->where('id', $data['policy_id'])
            // Draft policies (no policy number yet) may have their insured changed, so the
            // incoming client_id can differ from the stored one.
            ->when(
                true,
                fn ($q) => $q->where(fn ($w) => $w->whereNull('policy_number')->orWhere('policy_number', '')->orWhere($clientScope)
                    // Unapproved ownership transfers may still change the insured.
                    ->orWhere(fn ($t) => $t->whereNull('verified_at')->where(fn ($o) => $o
                        ->where('policy_type', Policy::POLICY_TYPE_OWNERSHIP_TRANSFER)
                        ->orWhere('endorsement_type', 'ownership_transfer_endorsement'))))
            )
            ->where($savable)
            ->first()
            : (!empty($data['document_no']) ? DB::table('policies')->where('document_no', $data['document_no'])->where($clientScope)->where($savable)->first() : null);

        if (!empty($data['policy_id']) && !$existingPolicy) {
            abort(404, 'The policy being updated was not found for this client.');
        }

        $this->ensureOwnBranch($request, $existingPolicy?->branch_id);

        // Credit note issued: the cancellation policy is locked for everyone, including super admins.
        abort_if($existingPolicy && ($existingPolicy->credit_note_generated_at || ($existingPolicy->policy_number && DB::table('policies')->whereNull('deleted_at')->where('policy_number', $existingPolicy->policy_number)->whereNotNull('credit_note_generated_at')->exists())), 423, 'A credit note has been generated for this policy; it is locked and cannot be modified.');

        $nilTypes = [Policy::POLICY_TYPE_ENDORSEMENT, Policy::POLICY_TYPE_NIL_ENDORSEMENT];
        $endorsementParent = $existingPolicy && in_array($data['policy_type'] ?? null, $nilTypes, true)
            && !(!$existingPolicy->verified_at && in_array($existingPolicy->policy_type, $nilTypes, true))
            ? $existingPolicy
            : null;
        if ($endorsementParent) {
            $data['parent_policy_id'] = $endorsementParent->id;
            $data['branch_id'] ??= $endorsementParent->branch_id;
            $data['department_id'] ??= $endorsementParent->department_id;
            $data['product_id'] ??= $endorsementParent->product_id;
            $data['fiscal_year_id'] ??= $endorsementParent->fiscal_year_id;
            $data['policy_data'] = array_merge(
                json_decode($endorsementParent->policy_data, true) ?? [],
                $data['policy_data'],
            );
            $data['risk_premium'] ??= json_decode($endorsementParent->risk_premium, true);
            $data['policy_summary'] ??= json_decode($endorsementParent->policy_summary, true);
            $existingPolicy = null;
        }
        // Approved policies are final for everyone; changes are made through an endorsement or renewal.
        abort_if($existingPolicy && $existingPolicy->verified_at, 423, 'This policy is approved and can no longer be edited.');

        if ($existingPolicy) {
            $data['parent_policy_id'] ??= $existingPolicy->parent_policy_id;
        }

        $incomingPolicyData = $data['policy_data'];
        $existingPolicyData = $existingPolicy ? (json_decode($existingPolicy->policy_data, true) ?? []) : [];
        $policyInformation = $this->policyInformationForStorage(
            $data,
            $incomingPolicyData,
            $existingPolicy,
            $existingPolicyData,
        );
        // Policy numbers are issued only when the policy is approved. A draft
        // may receive a client_id after the insured name is selected, but that
        // must never cause a policy number to be reserved or displayed.
        // Endorsement drafts carry the original policy's number.
        $isEndorsementDraft = $existingPolicy && $existingPolicy->parent_policy_id
            && !in_array($existingPolicy->policy_type, [null, '', Policy::POLICY_TYPE_FRESH, Policy::POLICY_TYPE_RENEWAL], true);
        $policyNumber = $existingPolicy?->verified_at || $isEndorsementDraft
            ? trim((string) ($existingPolicy->policy_number ?? '')) ?: null
            : null;

        if (!$existingPolicy) {
            $this->ensurePolicyCreationEnabled(
                $data['department_id'] ?? null,
                $data['product_id'] ?? null,
            );
            if (!Department::whereKey($data['department_id'] ?? null)->value('code')) {
                throw ValidationException::withMessages([
                    'department_id' => 'Update the department code before creating a policy.',
                ]);
            }
        }

        $fiscalYearId = $this->resolvePolicyFiscalYearId(
            $request,
            $data['fiscal_year_id'] ?? null,
            $existingPolicy,
        );

        // Do not generate a policy number while saving a draft. The approval
        // workflow assigns it in PolicyApprovalController::doApprove().
        if (!$existingPolicy && !$endorsementParent && ($data['policy_type'] ?? null) !== Policy::POLICY_TYPE_RENEWAL) {
            validator(['policy_number' => $policyNumber], ['policy_number' => ['nullable', 'string', 'max:255', Rule::unique('policies', 'policy_number')->ignore($existingPolicy?->id)]])->validate();
        }

        $existingRiskPremium = $existingPolicy
            ? (json_decode($existingPolicy->risk_premium, true)
                ?: (json_decode($existingPolicy->calculation_result, true) ?: []))
            : [];
        $existingWarranties = $existingPolicy ? PolicyWarranties::normalize($existingPolicy->warranties) : [];
        $existingPolicySummary = $existingPolicy
            ? (json_decode($existingPolicy->policy_summary, true) ?? [])
            : [];

        unset(
            $existingPolicyData['policy_number'],
            $existingPolicyData['policy_no'],
            $incomingPolicyData['policy_number'],
            $incomingPolicyData['policy_no'],
        );
        foreach (self::POLICY_INFORMATION_FIELDS as $field) {
            unset($existingPolicyData[$field], $incomingPolicyData[$field]);
        }

        $mergedPolicyData = array_merge($existingPolicyData, $incomingPolicyData, $client ? $this->resolvePolicyClientData($client) : []);
        $this->ensurePolicySumInsuredWithinLimit(
            (int) ($data['branch_id'] ?? $existingPolicy?->branch_id ?? 0),
            (int) ($data['product_id'] ?? $existingPolicy?->product_id ?? 0),
            $fiscalYearId,
            $mergedPolicyData,
        );
        // A policy save contains the complete, freshly calculated snapshot.
        // Do not preserve rows absent from it: doing so leaves old formula
        // results visible through /policies/latest after the UI has changed.
        $mergedRiskPremium = array_key_exists('risk_premium', $data)
            ? $this->normalizeRiskPremiumRows($data['risk_premium'] ?? [])
            : $existingRiskPremium;
        // Other endorsements carry no stamp duty; ownership transfers do.
        $stampExempt = (new Policy([
            'policy_type' => $data['policy_type'] ?? $existingPolicy?->policy_type,
            'endorsement_type' => $data['endorsement_type'] ?? $existingPolicy?->endorsement_type,
        ]))->isStampExempt();
        $mergedPolicySummary = array_key_exists('policy_summary', $data)
            ? $this->normalizePolicySummarySnapshot(
                $data['policy_summary'] ?? [],
                (int) ($data['department_id'] ?? $existingPolicy?->department_id ?? 0),
                (int) ($data['product_id'] ?? $existingPolicy?->product_id ?? 0),
                $fiscalYearId,
                $stampExempt,
            )
            : $existingPolicySummary;
        $incomingWarranties = PolicyWarranties::normalize($data['warranties'] ?? []);
        $mergedWarranties = $incomingWarranties ? array_merge($existingWarranties, $incomingWarranties) : $existingWarranties;

        $policyValues = [
            ...$policyInformation,
            // Keep this after policyInformation so a stale/incoming draft
            // policy_number cannot overwrite the approval-only value.
            'policy_number' => $policyNumber,
            'client_id' => $data['client_id'] ?? null,
            'parent_policy_id' => $data['parent_policy_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'product_id' => $data['product_id'] ?? null,
            'branch_id' => $data['branch_id'] ?? $existingPolicy?->branch_id,
            'fiscal_year_id' => $fiscalYearId,
            'type_of_coverage' => Department::whereKey($data['department_id'] ?? null)->value('code') === Policy::MOTOR_DEPARTMENT_CODE
                ? Policy::typeOfCoverageFrom($mergedPolicyData)
                : null,
            'policy_data' => json_encode($mergedPolicyData),
            'risk_premium' => json_encode($mergedRiskPremium),
            'calculation_result' => json_encode($mergedRiskPremium),
            'policy_summary' => json_encode($mergedPolicySummary ?: null),
            'formula_setting_id' => $setting?->id,
            'formula_settings_version' => $setting?->version,
            'warranties' => json_encode($mergedWarranties),
            'status' => 0,
            'verified_at' => null,
            'tax_invoice_generated_at' => null, 'tax_invoice_viewed_at' => null, 'tax_invoice_downloaded_at' => null,
            'rejection_remarks' => null,
            'rejected_by' => null,
            'rejected_at' => null,
            'is_pending' => false,
            'deleted_at' => null,
            'updated_by' => $request->user()?->id,
            'updated_at' => now(),
        ];

        if ($existingPolicy) {
            unset($policyValues['created_at'], $policyValues['created_by']);
            DB::table('policies')->where('id', $existingPolicy->id)->update($policyValues);
            $id = $existingPolicy->id;
        } else {
            $policyValues['created_by'] = $request->user()?->id;
            $policyValues['created_at'] = now();
            $id = DB::table('policies')->insertGetId($policyValues);
        }

        $policy = DB::table('policies')->where('id', $id)->first();
        $documentNo = $existingPolicy?->document_no ?: $this->generateDocumentNumber($data, $fiscalYearId, $policyNumber);
        if (!$existingPolicy || !$existingPolicy->document_no) {
            DB::table('policies')->where('id', $id)->update(['document_no' => $documentNo]);
        }
        PolicyDocument::updateOrCreate(
            ['policy_id' => $id],
            [
                'client_id' => $clientId,
                'policy_number' => $policyNumber,
                'document_no' => $documentNo,
                'document_type' => $data['document_type'] ?? Policy::DOCUMENT_TYPE_DRAFT,
                'policy_type' => $data['policy_type'] ?? Policy::POLICY_TYPE_FRESH,
                'endorsement_type' => $data['endorsement_type'] ?? null,
                'document_data' => $incomingPolicyData,
                'created_by' => $request->user()?->id,
            ],
        );

        return response()->json(
            ['id' => $id, 'policy_number' => $policyNumber, 'document_no' => $documentNo, 'message' => 'Policy saved'],
            $existingPolicy ? 200 : 201,
        );
    }

    public function duplicatePolicy(Request $request, int $id)
    {
        $created = DB::transaction(function () use ($request, $id) {
            $source = DB::table('policies')->where('id', $id)->whereNull('deleted_at')->firstOrFail();
            $this->ensureOwnBranch($request, $source->branch_id);
            abort_unless($source->policy_type === Policy::POLICY_TYPE_FRESH, 422, 'Only fresh policies can be duplicated.');

            $values = (array) $source;
            unset($values['id'], $values['created_at'], $values['updated_at'], $values['deleted_at']);
            $policyData = json_decode($source->policy_data ?: '{}', true) ?: [];
            unset($policyData['policy_number'], $policyData['policy_no']);
            $duplicateDate = Carbon::today();
            $periodTo = null;
            if ($source->policy_period_from && $source->policy_period_to) {
                $duration = Carbon::parse($source->policy_period_from)->diffInDays(Carbon::parse($source->policy_period_to));
                $periodTo = $duplicateDate->copy()->addDays($duration)->toDateString();
            }
            $values['issue_date_ad'] = $duplicateDate->toDateString();
            $values['policy_period_from'] = $duplicateDate->toDateString();
            $values['policy_period_to'] = $periodTo;
            $policyData['issue_date_ad'] = $duplicateDate->toDateString();
            $policyData['policy_period_from'] = $duplicateDate->toDateString();
            $policyData['policy_period_to'] = $periodTo;
            $values['policy_number'] = null;
            $values['document_no'] = null;
            $values['endorsement_no'] = null;
            $values['document_type'] = Policy::DOCUMENT_TYPE_DRAFT;
            $values['policy_data'] = json_encode($policyData);
            $values['status'] = 0;
            $values['verified_at'] = null;
            $values['is_pending'] = false;
            $values['credit_note_generated_at'] = null;
            $values['tax_invoice_generated_at'] = null;
            $values['tax_invoice_viewed_at'] = null;
            $values['tax_invoice_downloaded_at'] = null;
            $values['rejection_remarks'] = null;
            $values['rejected_by'] = null;
            $values['rejected_at'] = null;
            $values['created_by'] = $request->user()?->id;
            $values['updated_by'] = $request->user()?->id;
            $values['created_at'] = now();
            $values['updated_at'] = now();

            $newId = DB::table('policies')->insertGetId($values);
            $new = DB::table('policies')->where('id', $newId)->first();
            $documentNo = $this->generateDocumentNumber((array) $new, (int) $new->fiscal_year_id, null);
            DB::table('policies')->where('id', $newId)->update(['document_no' => $documentNo]);
            PolicyDocument::create([
                'policy_id' => $newId, 'client_id' => $new->client_id, 'policy_number' => null,
                'document_no' => $documentNo, 'document_type' => Policy::DOCUMENT_TYPE_DRAFT,
                'policy_type' => $new->policy_type, 'endorsement_type' => $new->endorsement_type,
                'document_data' => $policyData, 'created_by' => $request->user()?->id,
            ]);

            return ['id' => $newId, 'document_no' => $documentNo, 'client_id' => $new->client_id,
                'department_id' => $new->department_id, 'product_id' => $new->product_id,
                'branch_id' => $new->branch_id, 'fiscal_year_id' => $new->fiscal_year_id];
        });

        return response()->json($created, 201);
    }

    /** The vehicle's sum insured (motor, key `sum_insured`), otherwise the first sum insured on the policy. */
    private function listingSumInsured(array $data): ?float
    {
        if (!array_key_exists('sum_insured', $data)) {
            $data = array_filter($data, fn ($key) => preg_match('/sum_?insured/i', (string) $key), ARRAY_FILTER_USE_KEY);
        } else {
            $data = [$data['sum_insured']];
        }
        foreach ($data as $value) {
            $value = is_string($value) ? str_replace(',', '', $value) : $value;
            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    public function renewPolicy(Request $request, int $id)
    {
        $dates = $request->validate([
            'effective_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:effective_date'],
            'policy_type' => ['sometimes', Rule::in([
                Policy::POLICY_TYPE_ADDITIONAL,
                Policy::POLICY_TYPE_REFUND,
                'cancellation_policy',
                Policy::POLICY_TYPE_ENDORSEMENT,
                Policy::POLICY_TYPE_NIL_ENDORSEMENT,
                Policy::POLICY_TYPE_OWNERSHIP_TRANSFER,
            ])],
            'endorsement_type' => [
                'required_if:policy_type,' . Policy::POLICY_TYPE_ENDORSEMENT . ',' . Policy::POLICY_TYPE_NIL_ENDORSEMENT . ',' . Policy::POLICY_TYPE_OWNERSHIP_TRANSFER,
                Rule::in(['nil_endorsement', 'ownership_transfer_endorsement']),
            ],
        ]);
        $renewed = DB::transaction(function () use ($request, $id, $dates) {
            $source = DB::table('policies')->where('id', $id)->whereNull('deleted_at')->firstOrFail();
            $this->ensureOwnBranch($request, $source->branch_id);
            if (!$source->verified_at) {
                throw ValidationException::withMessages(['policy' => 'Only approved policies can be renewed or endorsed.']);
            }
            $historyRoot = $source;
            $visitedAncestorIds = [];
            while ($historyRoot->parent_policy_id && !isset($visitedAncestorIds[$historyRoot->id])) {
                $visitedAncestorIds[$historyRoot->id] = true;
                $parent = DB::table('policies')
                    ->whereNull('deleted_at')
                    ->where('id', $historyRoot->parent_policy_id)
                    ->first();
                if (!$parent) {
                    break;
                }
                $historyRoot = $parent;
            }

            $policyNumber = $historyRoot->policy_number ?: $source->policy_number;
            if ($policyNumber && DB::table('policies')->whereNull('deleted_at')->whereNotNull('verified_at')
                ->where('policy_type', 'cancellation_policy')->where('policy_number', $policyNumber)->exists()) {
                throw ValidationException::withMessages(['policy' => 'This policy has an approved cancellation endorsement and cannot be endorsed or renewed.']);
            }

            $latestOwnershipTransferId = $historyRoot->policy_type === Policy::POLICY_TYPE_OWNERSHIP_TRANSFER
                ? $historyRoot->id
                : null;
            $latestPolicyId = $historyRoot->id;
            $pendingParentIds = [$historyRoot->id];
            $visitedDescendantIds = [$historyRoot->id => true];
            while ($pendingParentIds) {
                $children = DB::table('policies')
                    ->whereIn('parent_policy_id', $pendingParentIds)
                    ->whereNull('deleted_at')
                    ->get(['id', 'parent_policy_id', 'policy_type']);
                $pendingParentIds = [];
                foreach ($children as $child) {
                    if (isset($visitedDescendantIds[$child->id])) {
                        continue;
                    }
                    $visitedDescendantIds[$child->id] = true;
                    if ($child->id > $latestPolicyId) {
                        $latestPolicyId = $child->id;
                    }
                    if (
                        $child->policy_type === Policy::POLICY_TYPE_OWNERSHIP_TRANSFER
                        && ($latestOwnershipTransferId === null || $child->id > $latestOwnershipTransferId)
                    ) {
                        $latestOwnershipTransferId = $child->id;
                    }
                    $pendingParentIds[] = $child->id;
                }
            }
            $isNilEndorsementRequest = in_array($request->input('policy_type'), [
                Policy::POLICY_TYPE_ENDORSEMENT,
                Policy::POLICY_TYPE_NIL_ENDORSEMENT,
            ], true) && ($dates['endorsement_type'] ?? null) === 'nil_endorsement';
            $sourcePolicyId = $isNilEndorsementRequest
                ? $latestPolicyId
                : $latestOwnershipTransferId;
            if ($sourcePolicyId !== null && $sourcePolicyId !== $source->id) {
                $source = DB::table('policies')
                    ->where('id', $sourcePolicyId)
                    ->whereNull('deleted_at')
                    ->firstOrFail();
            }

            $values = (array) $source;
            unset($values['id'], $values['created_at'], $values['updated_at'], $values['deleted_at']);
            $values['parent_policy_id'] = $source->id;
            $isAdditional = $request->boolean('reset_sum_insured');
            $selectedPolicyType = $request->input('policy_type');
            $endorsementType = $dates['endorsement_type'] ?? null;
            $isOwnershipTransfer = in_array($selectedPolicyType, [
                Policy::POLICY_TYPE_ENDORSEMENT,
                Policy::POLICY_TYPE_OWNERSHIP_TRANSFER,
            ], true) && $endorsementType === 'ownership_transfer_endorsement';
            $isNilEndorsement = in_array($selectedPolicyType, [
                Policy::POLICY_TYPE_ENDORSEMENT,
                Policy::POLICY_TYPE_NIL_ENDORSEMENT,
            ], true) && $endorsementType === 'nil_endorsement';
            // A cancellation copies the policy's values unchanged; the credit note is raised later.
            $isCancellation = $selectedPolicyType === 'cancellation_policy';
            $isEndorsement = $isOwnershipTransfer || $isNilEndorsement;
            $isZeroValue = !$isOwnershipTransfer && !$isCancellation && ($isAdditional || in_array($selectedPolicyType, [
                Policy::POLICY_TYPE_ADDITIONAL,
                Policy::POLICY_TYPE_REFUND,
            ], true));
            if (!$isAdditional && !$isEndorsement && !$isCancellation && (!$source->policy_period_to || now()->startOfDay()->diffInDays(Carbon::parse($source->policy_period_to)->startOfDay(), false) > 60)) {
                throw ValidationException::withMessages(['policy' => 'This policy can be renewed only when 60 or fewer days remain.']);
            }
            $values['policy_type'] = match (true) {
                $isOwnershipTransfer => Policy::POLICY_TYPE_OWNERSHIP_TRANSFER,
                $isNilEndorsement => Policy::POLICY_TYPE_NIL_ENDORSEMENT,
                $isCancellation => 'cancellation_policy',
                $isZeroValue => $selectedPolicyType ?: Policy::POLICY_TYPE_ADDITIONAL,
                default => Policy::POLICY_TYPE_RENEWAL,
            };
            if ($isEndorsement) {
                $values['endorsement_type'] = $endorsementType;
            }
            if ($isOwnershipTransfer) {
                $values['client_id'] = null;
            }
            if (!$isZeroValue && !$isEndorsement && !$isCancellation) {
                $values['policy_period_from'] = $dates['effective_date'];
                $values['policy_period_to'] = $dates['expiry_date'];
            }
            if (!$isEndorsement && !$isCancellation) {
                $values['warranties'] = json_encode([]);
            }
            $values['document_no'] = null;
            $values['endorsement_no'] = null;
            $values['status'] = 0;
            $values['verified_at'] = null;
            $values['created_by'] = $request->user()?->id;
            $values['updated_by'] = $request->user()?->id;
            $values['created_at'] = now();
            $values['updated_at'] = now();
            $policyData = json_decode($values['policy_data'] ?? '{}', true) ?: [];
            $rollup = app(PolicyRollupService::class);
            $rolled = null;
            $warnings = [];
            // Renewals and ownership transfers carry the net values of this policy's own chain.
            if (!$isZeroValue && !$isCancellation && (!$isEndorsement || $isOwnershipTransfer)) {
                $rolled = $rollup->rollUp($source);
                if ($rolled) {
                    $policyData = $rolled['data'];
                    $warnings = $rolled['warnings'];
                } else {
                    $warnings[] = 'This class has no form fields to calculate. '
                        . 'Values were copied without adding or deducting endorsements; please review them.';
                }
                if (!$isOwnershipTransfer) {
                    $policyData['policy_period_from'] = $dates['effective_date'];
                    $policyData['policy_period_to'] = $dates['expiry_date'];
                }
            }
            // A saved No Claim Year gains a year after a claim-free, transfer-free term, else resets to 0.
            if ($values['policy_type'] === Policy::POLICY_TYPE_RENEWAL
                && is_numeric($policyData['no_claim_year'] ?? null)) {
                $policyData['no_claim_year'] = $this->earnsNoClaimYear($source)
                    ? (int) $policyData['no_claim_year'] + 1
                    : 0;
            }
            if ($values['policy_type'] === Policy::POLICY_TYPE_RENEWAL
                && Department::whereKey($source->department_id)->value('code') === Policy::MOTOR_DEPARTMENT_CODE) {
                [$policyData, $note] = VehicleDepreciation::apply($policyData, $dates['effective_date']);
                $policyData['sum_insured_depreciation_note'] = $note;
                $warnings[] = $note;
            } else {
                unset($policyData['sum_insured_depreciation_note']);
            }
            $policyData['policy_type'] = $values['policy_type'];
            if ($isEndorsement) {
                $policyData['endorsement_type'] = $endorsementType;
            }
            if ($isZeroValue) {
                $policyData['declared_price_excluding_others_goods'] = 0;
                $policyData['declared_value_of_others_property'] = 0;
                $policyData['sum_insured'] = 0;
                foreach (['drivers', 'conductor_helper', 'passengers'] as $field) {
                    if (array_key_exists($field, $policyData)) {
                        $policyData[$field] = 0;
                    }
                }
                $configuredFields = Product::find($source->product_id)?->policy_form_fields ?? [];
                foreach ($configuredFields as $field) {
                    $label = strtolower((string) ($field['label'] ?? ''));
                    $label = preg_replace('/\s+/', '', $label);
                    if (
                        isset($field['value']) &&
                        preg_match('/^(driver|drivers|conductor\/helper|passenger|passengers)$/', $label) &&
                        array_key_exists($field['value'], $policyData)
                    ) {
                        $policyData[$field['value']] = 0;
                    }
                }
            }
            if ($isOwnershipTransfer) {
                foreach ([
                    'insured_name',
                    'insured_name_np',
                    'insured_address',
                    'insured_address_np',
                    'insured_phone',
                    'insured_mobile_number',
                    'insured_occupation',
                    'insured_client_id',
                    'insured_branch_id',
                    'insured_branch_name',
                    'client_id',
                    'c_name',
                    'c_address',
                    'c_phone',
                    'kyc_name_en',
                    'kyc_name_np',
                    'kyc_honour',
                    'honour',
                    'name_en',
                    'name_english',
                    'name_nepali',
                    'name_np',
                    'phone_no',
                    'mobile_number',
                    'occupation',
                    'permanent_address',
                    'permanent_address_np',
                    'branch_name',
                ] as $field) {
                    $policyData[$field] = null;
                }
            }
            // Additional and refund endorsements start empty: staff enter only the change.
            $isChangeEndorsement = in_array($values['policy_type'], [
                Policy::POLICY_TYPE_ADDITIONAL,
                Policy::POLICY_TYPE_REFUND,
            ], true);
            if ($isChangeEndorsement && $rollup->published((int) $source->product_id)) {
                $policyData = $rollup->calculator((int) $source->product_id, (int) $source->department_id)
                    ->blank($policyData);
            }
            if (!$isEndorsement && !$isCancellation) {
                $policyData['warranties'] = [];
            }
            $values['policy_data'] = json_encode($policyData);
            $isPending = $values['policy_type'] !== Policy::POLICY_TYPE_RENEWAL;
            $values['is_pending'] = $isPending;
            $values['deleted_at'] = $isPending ? now() : null;
            $newId = DB::table('policies')->insertGetId($values);
            $new = DB::table('policies')->where('id', $newId)->first();
            $documentNo = $this->generateDocumentNumber((array) $new, (int) $new->fiscal_year_id, $new->policy_number);
            DB::table('policies')->where('id', $newId)->update(['document_no' => $documentNo]);
            if ($rolled) {
                $rollup->storeTrace($newId, $rolled['version'], $rolled['trace']);
            }
            PolicyDocument::create([
                'policy_id' => $newId,
                'client_id' => $new->client_id,
                'policy_number' => $new->policy_number,
                'document_no' => $documentNo,
                'document_type' => $new->document_type ?: Policy::DOCUMENT_TYPE_DRAFT,
                'policy_type' => $new->policy_type,
                'endorsement_type' => $new->endorsement_type,
                'document_data' => json_decode($new->policy_data, true),
                'created_by' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return ['id' => $newId, 'document_no' => $documentNo, 'policy_number' => $new->policy_number,
                'client_id' => $new->client_id, 'department_id' => $new->department_id, 'product_id' => $new->product_id,
                'branch_id' => $new->branch_id, 'fiscal_year_id' => $new->fiscal_year_id, 'warnings' => $warnings];
        });
        return response()->json($renewed, 201);
    }

    /** True when the expiring term of this policy number has no claim and no ownership transfer. */
    private function earnsNoClaimYear(object $source): bool
    {
        if (!$source->policy_number || !$source->policy_period_from || !$source->policy_period_to) {
            return false;
        }
        $from = Carbon::parse($source->policy_period_from)->toDateString();
        $to = Carbon::parse($source->policy_period_to)->toDateString();
        $term = DB::table('policies')
            ->where('policy_number', $source->policy_number)
            ->whereNull('deleted_at')
            ->whereDate('policy_period_from', $from);

        if ((clone $term)->where(fn ($q) => $q
            ->where('policy_type', Policy::POLICY_TYPE_OWNERSHIP_TRANSFER)
            ->orWhere('endorsement_type', 'ownership_transfer_endorsement'))->exists()) {
            return false;
        }

        return !DB::table('claim_policy_details as d')
            ->join('claims as c', 'c.id', '=', 'd.claim_id')
            ->whereNull('d.deleted_at')
            ->where(fn ($q) => $q->whereNull('c.withdraw')->orWhere('c.withdraw', false))
            ->where(fn ($q) => $q
                ->where('d.policy_no', $source->policy_number)
                ->orWhereIn('d.policy_id', (clone $term)->pluck('id')))
            ->where(fn ($q) => $q
                ->whereNull('d.date_of_incident')
                ->orWhere(fn ($q) => $q
                    ->whereDate('d.date_of_incident', '>=', $from)
                    ->whereDate('d.date_of_incident', '<=', $to)))
            ->exists();
    }

    public function createPolicyClient(Request $request)
    {
        $data = $request->validate([
            'c_name' => 'required|string|max:255',
            'c_phone' => 'required|string|max:20',
            'c_address' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'fiscal_year_id' => 'nullable|integer|exists:fiscal_years,id',
        ]);

        $this->ensurePolicyCreationEnabled($data['department_id'], $data['product_id']);
        $fiscalYearId = $this->resolvePolicyFiscalYearId(
            $request,
            $data['fiscal_year_id'] ?? null,
        );

        $client = Client::create([
            'c_name' => $data['c_name'],
            'c_phone' => $data['c_phone'],
            'c_address' => $data['c_address'],
            'created_by' => $request->user()?->id,
        ]);
        $client->loadMissing(['kycDetail.occupation', 'kycDetail.localLevel', 'kycDetail.district']);

        DB::table('policies')->insert([
            'client_id' => $client->id,
            'department_id' => $data['department_id'],
            'product_id' => $data['product_id'],
            'fiscal_year_id' => $fiscalYearId,
            'policy_data' => json_encode(array_merge([
                'department_id' => $data['department_id'],
                'product_id' => $data['product_id'],
            ], $this->resolvePolicyClientData($client))),
            'risk_premium' => json_encode([]),
            'calculation_result' => json_encode([]),
            'warranties' => json_encode([]),
            'status' => 0,
            'verified_at' => null,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json($client, 201);
    }

    /**
     * What an endorsement schedule is attached to: the latest approved endorsement
     * issued before it on the same policy, else the original policy.
     */
    private function endorsementScheduleReference(object $policy): ?array
    {
        if (!$policy->parent_policy_id || in_array($policy->policy_type, [
            Policy::POLICY_TYPE_FRESH,
            Policy::POLICY_TYPE_RENEWAL,
        ], true)) {
            return null;
        }

        $original = DB::table('policies')->where('id', $policy->parent_policy_id)->first();
        $visited = [];
        while ($original && $original->parent_policy_id && !isset($visited[$original->id])
            && !in_array($original->policy_type, [null, '', Policy::POLICY_TYPE_FRESH, Policy::POLICY_TYPE_RENEWAL], true)) {
            $visited[$original->id] = true;
            $original = DB::table('policies')->where('id', $original->parent_policy_id)->first();
        }

        $policyNumber = $policy->policy_number ?: $original?->policy_number;
        $previous = $policyNumber
            ? DB::table('policies')
                ->where('policy_number', $policyNumber)
                ->where('product_id', $policy->product_id)
                ->where('id', '<', $policy->id)
                ->whereNotNull('verified_at')
                ->whereNotNull('endorsement_no')
                ->whereNull('deleted_at')
                ->latest('id')
                ->first(['endorsement_no', 'approved_at', 'verified_at', 'issue_date_ad'])
            : null;

        return [
            'previous_endorsement' => $previous ? [
                'endorsement_no' => $previous->endorsement_no,
                'approved_at' => $previous->approved_at ?: $previous->verified_at,
                'issue_date_ad' => $previous->issue_date_ad,
            ] : null,
            'original_policy' => $original ? [
                'policy_number' => $original->policy_number,
                'approved_at' => $original->approved_at ?: $original->verified_at,
                'issue_date_ad' => $original->issue_date_ad,
            ] : null,
        ];
    }

    private function policyDataWithPolicyInformation(object $policy): array
    {
        $policyData = json_decode($policy->policy_data, true) ?: [];

        foreach (self::POLICY_INFORMATION_FIELDS as $field) {
            $policyData[$field] = $policy->{$field} ?? null;
        }

        if ($policy->policy_number) {
            $policyData['policy_number'] = $policy->policy_number;
        }

        return $policyData;
    }

    private function policyInformationForStorage(
        array $data,
        array $incomingPolicyData,
        ?object $existingPolicy,
        array $existingPolicyData,
    ): array
    {
        $values = [];

        foreach (self::POLICY_INFORMATION_FIELDS as $field) {
            $values[$field] = match (true) {
                array_key_exists($field, $data) => $data[$field],
                array_key_exists($field, $incomingPolicyData) => $incomingPolicyData[$field],
                $existingPolicy !== null
                    && property_exists($existingPolicy, $field)
                    && $existingPolicy->{$field} !== null => $existingPolicy->{$field},
                default => $existingPolicyData[$field] ?? match ($field) {
                    'document_type' => Policy::DOCUMENT_TYPE_DRAFT,
                    'policy_type' => Policy::POLICY_TYPE_FRESH,
                    default => null,
                },
            };
        }

        return $values;
    }

    private function ensurePolicyCreationEnabled(?int $departmentId, ?int $productId): void
    {
        if (!$departmentId || !$productId) {
            return;
        }

        $department = Department::findOrFail($departmentId);
        $product = Product::findOrFail($productId);

        if ((int) $product->department_id !== $departmentId) {
            abort(422, 'The selected class does not belong to the selected department.');
        }

        if (!$department->is_enabled) {
            $reason = trim((string) $department->remarks);
            abort(
                422,
                "Policy creation is disabled for department {$department->name}."
                    . ($reason !== '' ? " Reason: {$reason}" : ''),
            );
        }

        if (!$product->is_enabled) {
            $reason = trim((string) $product->remarks);
            abort(
                422,
                "Policy creation is disabled for class {$product->product_name}."
                    . ($reason !== '' ? " Reason: {$reason}" : ''),
            );
        }
    }

    private function ensurePolicySumInsuredWithinLimit(
        int $branchId,
        int $productId,
        ?int $fiscalYearId,
        array $policyData,
    ): void {
        if (! $branchId || ! $productId || ! $fiscalYearId) {
            return;
        }

        $limit = BranchProductLimit::query()
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->where('fiscal_year_id', $fiscalYearId)
            ->value('sum_insured_limit');

        if ($limit === null) {
            return;
        }

        $fields = Product::find($productId)?->policy_form_fields ?? [];
        $sources = collect($fields)->flatMap(function ($field) {
            $selected = [];
            if ((int) ($field['sum_insured_limit_field'] ?? 0) === 1) {
                $selected[] = [
                    'field' => $field,
                    'table' => null,
                ];
            }
            foreach (($field['columns'] ?? []) as $column) {
                if ((int) ($column['sum_insured_limit_field'] ?? 0) === 1) {
                    $selected[] = [
                        'field' => $column,
                        'table' => $field,
                    ];
                }
            }

            return $selected;
        })->values();

        if ($sources->isEmpty()) {
            return;
        }
        if ($sources->count() > 1) {
            throw ValidationException::withMessages([
                'policy_data' => 'Multiple sum insured limit fields are configured for this class.',
            ]);
        }

        $source = $sources->first();
        $field = $source['field'];
        $table = $source['table'];
        $fieldKey = $field['value'] ?? null;
        if (! $fieldKey) {
            return;
        }

        $isFloatingProperty = collect($fields)->contains(
            fn($configuredField) => in_array(
                $configuredField['property_repeat_count'] ?? 0,
                [1, true, '1', 'true'],
                true,
            ),
        );
        $sumInsured = $isFloatingProperty
            ? ($table
                ? $this->floatingPropertyTableColumnMaximum(
                    $policyData,
                    $table['value'] ?? null,
                    $fieldKey,
                )
                : $this->floatingPropertyFieldMaximum($policyData, $fieldKey))
            : ($table
                ? $this->policyTableColumnTotal($policyData, $table['value'] ?? null, $fieldKey)
                : $this->policyFieldTotal($policyData, $fieldKey));
        $numericLimit = $this->policyNumericAmount($limit);

        if ($sumInsured <= $numericLimit) {
            return;
        }

        $label = trim((string) ($field['label'] ?? $fieldKey));
        $formattedTotal = number_format($sumInsured, 2);
        $formattedLimit = number_format($numericLimit, 2);
        $comparisonLabel = $isFloatingProperty ? 'highest property value' : 'total sum insured';
        throw ValidationException::withMessages([
            "policy_data.$fieldKey" => "$label $comparisonLabel of NPR $formattedTotal exceeds the branch/class limit of NPR $formattedLimit.",
        ]);
    }

    private function floatingPropertyFieldMaximum(array $policyData, string $fieldKey): float
    {
        $values = collect($policyData['properties'] ?? [])
            ->filter(fn($property) => is_array($property) && array_key_exists($fieldKey, $property))
            ->map(fn($property) => $this->policyNumericAmount($property[$fieldKey]));

        return $values->isNotEmpty()
            ? (float) $values->max()
            : $this->policyNumericAmount(data_get($policyData, $fieldKey));
    }

    private function floatingPropertyTableColumnMaximum(
        array $policyData,
        ?string $tableKey,
        string $columnKey,
    ): float {
        if (! $tableKey) {
            return 0;
        }

        $propertyTotals = collect($policyData['properties'] ?? [])
            ->filter(fn($property) => is_array(data_get($property, $tableKey)))
            ->map(function ($property) use ($tableKey, $columnKey) {
                return collect(data_get($property, $tableKey, []))->sum(
                    fn($row) => $this->policyNumericAmount(data_get($row, $columnKey)),
                );
            });

        if ($propertyTotals->isNotEmpty()) {
            return (float) $propertyTotals->max();
        }

        return collect(data_get($policyData, $tableKey, []))->sum(
            fn($row) => $this->policyNumericAmount(data_get($row, $columnKey)),
        );
    }

    private function policyFieldTotal(array $policyData, string $fieldKey): float
    {
        $value = data_get($policyData, $fieldKey);
        if ($value !== null && $value !== '') {
            return $this->policyNumericAmount($value);
        }

        return collect($policyData['properties'] ?? [])->sum(
            fn($property) => $this->policyNumericAmount(data_get($property, $fieldKey)),
        );
    }

    private function policyTableColumnTotal(array $policyData, ?string $tableKey, string $columnKey): float
    {
        if (! $tableKey) {
            return 0;
        }

        $rows = data_get($policyData, $tableKey);
        if (is_array($rows) && $rows !== []) {
            return collect($rows)->sum(
                fn($row) => $this->policyNumericAmount(data_get($row, $columnKey)),
            );
        }

        return collect($policyData['properties'] ?? [])->sum(function ($property) use ($tableKey, $columnKey) {
            return collect(data_get($property, $tableKey, []))->sum(
                fn($row) => $this->policyNumericAmount(data_get($row, $columnKey)),
            );
        });
    }

    private function policyNumericAmount(mixed $value): float
    {
        $normalized = str_replace(',', '', trim((string) ($value ?? '')));

        return is_numeric($normalized) ? (float) $normalized : 0;
    }

    public function generatePolicyNumber(array $data, int $fiscalYearId): string
    {
        $setting = NumberingSetting::firstOrCreate(
            ['type' => 'policy'],
            ['components' => ['client_id', 'branch_code', 'department_code', 'class_code', 'policy_type_code', 'sequence', 'fiscal_year'], 'codes' => [], 'separator' => '/', 'sequence_length' => 6],
        );
        // Separate sequence per department + class, reset every fiscal year.
        $scopeKey = ($data['department_id'] ?? 0) . ':' . ($data['product_id'] ?? 0) . ':' . $fiscalYearId;
        $sequence = DB::transaction(function () use ($scopeKey) {
            $row = NumberingSequence::firstOrCreate(['key' => 'policy:' . $scopeKey], ['current_value' => 0]);
            $row = NumberingSequence::whereKey($row->id)->lockForUpdate()->first();
            $row->increment('current_value');
            return $row->current_value;
        });
        $parts = [];
        $policyType = $data['policy_type'] ?? Policy::POLICY_TYPE_FRESH;
        $numberingPolicyType = in_array($policyType, [
            Policy::POLICY_TYPE_NIL_ENDORSEMENT,
            Policy::POLICY_TYPE_OWNERSHIP_TRANSFER,
        ], true)
            ? Policy::POLICY_TYPE_ENDORSEMENT
            : $policyType;
        $branch = !empty($data['branch_id']) ? Branch::find($data['branch_id']) : null;
        $department = !empty($data['department_id']) ? Department::find($data['department_id']) : null;
        $product = !empty($data['product_id']) ? Product::find($data['product_id']) : null;
        $components = $setting->components ?: [];
        foreach (['department_code', 'class_code'] as $component) {
            if (!in_array($component, $components, true)) {
                $documentIndex = array_search('document_type_code', $components, true);
                array_splice($components, $documentIndex === false ? 0 : $documentIndex, 0, [$component]);
            }
        }
        $values = [
            'client_id' => $data['client_id'] ?? null,
            'branch_code' => $branch?->branch_code,
            'department_code' => $department?->code,
            'class_code' => $product?->short_form,
            'policy_type_code' => $this->lookupCode('policy_type_code', ['fresh_policy' => 'Fresh Policy', 'renewal_policy' => 'Renewal Policy', 'endorsement' => 'Endorsement'][$numberingPolicyType])
                ?? ($setting->codes ?: [])[$numberingPolicyType]
                ?? ['fresh_policy' => '01', 'renewal_policy' => '02', 'endorsement' => '03'][$numberingPolicyType]
                ?? '01',
            'sequence' => str_pad((string) $sequence, (int) $setting->sequence_length, '0', STR_PAD_LEFT),
            'fiscal_year' => FiscalYear::find($fiscalYearId)?->fiscal_year,
        ];
        foreach ($setting->components ?: [] as $component) if (($values[$component] ?? null) !== null && $values[$component] !== '') $parts[] = $values[$component];
        $number = implode($setting->separator === 'none' ? '' : $setting->separator, $parts);
        // Skip numbers already issued under the old shared sequence.
        return DB::table('policies')->where('policy_number', $number)->exists()
            ? $this->generatePolicyNumber($data, $fiscalYearId)
            : $number;
    }

    private function generateDocumentNumber(array $data, int $fiscalYearId, ?string $policyNumber): string
    {
        $setting = NumberingSetting::firstOrCreate(
            ['type' => 'document'],
            ['components' => ['department_code', 'class_code', 'document_type_code', 'branch_code', 'sequence', 'fiscal_year'], 'codes' => [], 'separator' => '/', 'sequence_length' => 6],
        );
        $documentType = $data['document_type'] ?? Policy::DOCUMENT_TYPE_DRAFT;
        $documentFormat = $documentType === 'inward_facultative'
            ? (($setting->formats ?? [])['inward_facultative'] ?? [])
            : [];
        $components = $documentFormat['components'] ?? ($setting->components ?: []);
        $separator = $documentFormat['separator'] ?? $setting->separator;
        $sequenceLength = $documentFormat['sequence_length'] ?? $setting->sequence_length;
        $scopeKey = ($data['department_id'] ?? 0) . ':' . ($data['product_id'] ?? 0) . ':' . $fiscalYearId;
        $sequence = DB::transaction(function () use ($scopeKey, $documentType) {
            $key = 'document:' . $documentType . ':' . $scopeKey;
            $row = NumberingSequence::firstOrCreate(['key' => $key], ['current_value' => 0]);
            $row = NumberingSequence::whereKey($row->id)->lockForUpdate()->first();
            $row->increment('current_value');
            return $row->current_value;
        });
        if ($documentType === 'inward_facultative') {
            $inwardCodeKeys = ['51' => 'inward_fresh', '52' => 'inward_renewal', '53' => 'inward_additional', '54' => 'inward_nill', '55' => 'inward_refund', '56' => 'inward_cancellation'];
            $codeKey = $inwardCodeKeys[$data['inward_document_type'] ?? ''] ?? 'inward_facultative';
            $defaultCodes = [
                'inward_facultative' => 'IF', 'inward_fresh' => '51', 'inward_renewal' => '52',
                'inward_additional' => '53', 'inward_nill' => '54', 'inward_refund' => '55', 'inward_cancellation' => '56',
            ];
            $typeCode = ($setting->codes ?: [])[$codeKey] ?? $defaultCodes[$codeKey];
        } else {
            $typeCode = $this->lookupCode('document_type_code', ['draft' => 'Draft Policy', 'debit_note' => 'Debit Note'][$documentType] ?? $documentType)
                ?: ($setting->codes ?: [])[$documentType]
                ?? ['draft' => 'DRAFT', 'debit_note' => 'DRNOTE'][$documentType]
                ?? strtoupper($documentType);
        }
        $branch = !empty($data['branch_id']) ? Branch::find($data['branch_id']) : null;
        $department = !empty($data['department_id']) ? Department::find($data['department_id']) : null;
        $product = !empty($data['product_id']) ? Product::find($data['product_id']) : null;
        $values = [
            'document_type_code' => $typeCode,
            'client_id' => $data['client_id'] ?? null,
            'department_code' => $department?->code,
            'class_code' => $product?->short_form,
            'branch_code' => $branch?->branch_code,
            'policy_number' => $policyNumber,
            'sequence' => str_pad((string) $sequence, (int) $sequenceLength, '0', STR_PAD_LEFT),
            'fiscal_year' => FiscalYear::find($fiscalYearId)?->fiscal_year,
        ];
        $parts = collect($components)
            ->map(fn ($key) => $values[$key] ?? null)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->values()->all();
        $number = implode($separator === 'none' ? '' : $separator, $parts);
        return DB::table('policies')->where('document_no', $number)->exists()
            || DB::table('policy_documents')->where('document_no', $number)->exists()
            ? $this->generateDocumentNumber($data, $fiscalYearId, $policyNumber)
            : $number;
    }

    public function generateInwardDocumentNumber(array $data, int $fiscalYearId, ?string $policyNumber, string $inwardDocumentType): string
    {
        $data['document_type'] = 'inward_facultative';
        $data['inward_document_type'] = $inwardDocumentType;

        return $this->generateDocumentNumber($data, $fiscalYearId, $policyNumber);
    }

    private function lookupCode(string $type, string $label): ?string
    {
        return DB::table('lookup_types as lt')
            ->join('lookup_values as lv', 'lv.lookup_type_id', '=', 'lt.id')
            ->where('lt.code', $type)
            ->where('lv.value_en', $label)
            ->where('lv.is_active', true)
            ->value('lv.code');
    }

    private function resolvePolicyFiscalYearId(
        Request $request,
        mixed $requestedFiscalYearId,
        ?object $existingPolicy = null,
    ): ?int {
        if ($existingPolicy && ! $this->isAdmin($request) && $existingPolicy->fiscal_year_id) {
            return (int) $existingPolicy->fiscal_year_id;
        }

        if ($this->isAdmin($request) && $requestedFiscalYearId) {
            return (int) $requestedFiscalYearId;
        }

        if ($existingPolicy?->fiscal_year_id) {
            return (int) $existingPolicy->fiscal_year_id;
        }

        $defaultFiscalYearId = FiscalYear::query()
            ->where('is_default', true)
            ->value('id');

        if (! $defaultFiscalYearId && ! $existingPolicy) {
            throw ValidationException::withMessages([
                'fiscal_year_id' => 'A default fiscal year must be configured before creating a policy.',
            ]);
        }

        return $defaultFiscalYearId ? (int) $defaultFiscalYearId : null;
    }

    private function ensureOwnBranch(Request $request, mixed $branchId): void
    {
        $pinned = $request->user()?->pinnedBranchId();

        abort_if($pinned && $branchId && (int) $branchId !== $pinned, 403, 'You can only manage policies of your own branch.');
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

    public function resolvePolicyClientData(Client $client): array
    {
        $client->loadMissing(['kycDetail.occupation', 'kycDetail.localLevel', 'kycDetail.district']);

        $kycDetail = $client->kycDetail;
        $occupation = $kycDetail?->occupation;

        return [
            'name_np' => $kycDetail?->name_np ?: $client->c_name,
            'phone_no' => $kycDetail?->phone_no ?: $client->c_phone,
            'mobile_number' => $kycDetail?->mobile_number ?: $client->c_phone,
            'occupation' => $occupation?->value_np ?: $occupation?->value_en ?: '',
            'permanent_address_np' => $client->permanentAddressNp ?: $client->c_address,
        ];
    }

    private function activeFormulaSetting(int $departmentId, int $productId): ?PolicyProductFormulaSetting
    {
        return PolicyProductFormulaSetting::where([
            'department_id' => $departmentId,
            'product_id' => $productId,
            'is_active' => true,
        ])->latest('version')->first();
    }

    public function syncProductFormulaSetting(int $departmentId, int $productId, ?int $userId = null): void
    {
        $rateRows = PolicyRateRule::where([
            'department_id' => $departmentId,
            'product_id' => $productId,
        ])
            ->orderBy('sort_order')
            ->orderByRaw("CASE WHEN row_type = 'group' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get()
            ->values();
        $formulaRules = PolicyFormulaRule::where([
            'department_id' => $departmentId,
            'product_id' => $productId,
        ])->orderBy('sort_order')->get()->values();

        $groups = $rateRows->where('row_type', 'group')->map(function ($group) use ($rateRows) {
            return [
                'key' => $group->group_key,
                'label' => $group->group_label ?: $group->risk_description,
                'sort_order' => $group->sort_order,
                'members' => $rateRows
                    ->where('group_key', $group->group_key)
                    ->where('row_type', '!=', 'group')
                    ->map(fn($row) => $row->field_id ?: $row->field_key)
                    ->values(),
            ];
        })->values();

        $settings = [
            'schema_version' => 1,
            'rate_rows' => $rateRows->toArray(),
            'groups' => $groups->toArray(),
            'formula_rules' => $formulaRules->toArray(),
        ];

        $existing = $this->activeFormulaSetting($departmentId, $productId);
        if ($existing && $existing->settings_json == $settings) {
            return;
        }

        if ($existing) {
            PolicyProductFormulaSetting::where('product_id', $productId)
                ->where('department_id', $departmentId)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        PolicyProductFormulaSetting::create([
            'department_id' => $departmentId,
            'product_id' => $productId,
            'version' => ($existing?->version ?? 0) + 1,
            'settings_json' => $settings,
            'is_active' => true,
            'created_by' => $existing?->created_by ?? $userId,
            'updated_by' => $userId,
        ]);
    }

    private function normalizedProductSummarySettings(Product $product): array
    {
        $settings = is_array($product->summary_settings) ? $product->summary_settings : null;
        if (!$settings) {
            $eligibleRows = PolicyRateRule::where('product_id', $product->id)
                ->whereIn('row_type', ['field', 'subtotal'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['field_id', 'field_key', 'row_type']);
            $premiumRow = $eligibleRows->where('row_type', 'subtotal')->last() ?: $eligibleRows->last();

            return [
                'schema_version' => 1,
                'dynamic_rows' => [],
                'age_group_rate' => [
                    'enabled' => false,
                    'table_field_key' => '',
                    'age_field_key' => '',
                    'sum_insured_field_key' => '',
                    'bands' => [],
                ],
                'premium_total' => [
                    'description' => 'Total Premium',
                    'source_field_id' => $premiumRow
                        ? (string) ($premiumRow->field_id ?: $premiumRow->field_key)
                        : null,
                ],
                'vat' => [
                    'description' => 'VAT',
                    'source' => 'classwise_vat_default',
                    'require_default' => true,
                    'base_source_field_id' => $premiumRow
                        ? (string) ($premiumRow->field_id ?: $premiumRow->field_key)
                        : null,
                ],
                'stamp_duty' => [
                    'description' => 'Stamp Duty',
                    'formula' => '',
                ],
            ];
        }

        return $this->validateAndNormalizeProductSummarySettings($settings, $product, false);
    }

    private function validateAndNormalizeProductSummarySettings(
        array $settings,
        Product $product,
        bool $validateRows = true,
    ): array {
        $eligibleRows = PolicyRateRule::where('product_id', $product->id)
            ->whereIn('row_type', ['field', 'subtotal'])
            ->orderBy('sort_order')
            ->orderBy('id')
                ->get(['id', 'field_id', 'field_key', 'sort_order', 'row_type']);
        $eligibleById = $eligibleRows->flatMap(function ($row) {
            return collect([
                (string) $row->field_id,
                (string) $row->field_key,
            ])->filter();
        })->flip();

        $seen = [];
        $seenCategories = [];
        $configuredRows = collect($settings['dynamic_rows'] ?? [])
            ->map(function (array $row) use ($eligibleById, &$seen, &$seenCategories, $validateRows) {
                $source = (string) ($row['source_field_id'] ?? '');
                if ($validateRows && !$source) {
                    throw ValidationException::withMessages([
                        'summary_settings.dynamic_rows' => 'Every summary row must reference a rate row.',
                    ]);
                }
                if ($validateRows && !$eligibleById->has($source)) {
                    throw ValidationException::withMessages([
                        'summary_settings.dynamic_rows' => "Summary row '{$source}' is not an eligible row for this product.",
                    ]);
                }
                if ($source && isset($seen[$source])) {
                    throw ValidationException::withMessages([
                        'summary_settings.dynamic_rows' => "Summary row '{$source}' is selected more than once.",
                    ]);
                }
                if ($source) $seen[$source] = true;

                $category = $this->premiumCategory($row['category'] ?? null);
                // One row per category, so each ledger head gets a single amount.
                if ($validateRows && $category && isset($seenCategories[$category])) {
                    $label = AccountHeadMapping::PREMIUM_CATEGORIES[$category];
                    throw ValidationException::withMessages([
                        'summary_settings.dynamic_rows' => "Category '{$label}' is used on more than one summary row.",
                    ]);
                }
                if ($category) $seenCategories[$category] = true;

                return [
                    'source_field_id' => $source,
                    'description_override' => array_key_exists('description_override', $row)
                        && $row['description_override'] !== null
                        ? (string) $row['description_override']
                        : null,
                    'category' => $category,
                    // Agency commission is paid on this row's amount. Defaults to base premium only.
                    'commissionable' => isset($row['commissionable'])
                        ? (bool) $row['commissionable']
                        : $category === AccountHeadMapping::COMPONENT_PREMIUM,
                ];
            })
            ->values()
            ->keyBy('source_field_id');

        $dynamicRows = $eligibleRows
            ->filter(fn ($row) => $configuredRows->has((string) $row->field_id)
                || $configuredRows->has((string) $row->field_key))
            ->map(function ($row) use ($configuredRows) {
                return $configuredRows->get((string) $row->field_id)
                    ?: $configuredRows->get((string) $row->field_key);
            })
            ->values()
            ->all();

        $premiumTotal = $settings['premium_total'] ?? [];
        $vat = $settings['vat'] ?? [];
        $legacyPremiumSources = array_key_exists('source_field_ids', $premiumTotal)
            ? (array) $premiumTotal['source_field_ids']
            : [];
        $requestedPremiumSource = array_key_exists('source_field_id', $premiumTotal)
            ? trim((string) ($premiumTotal['source_field_id'] ?? ''))
            : '';
        if (!$requestedPremiumSource && $legacyPremiumSources) {
            $requestedPremiumSource = trim((string) ($vat['base_source_field_id'] ?? end($legacyPremiumSources)));
        }
        if ($validateRows && $requestedPremiumSource && !$eligibleById->has($requestedPremiumSource)) {
            throw ValidationException::withMessages([
                'summary_settings.premium_total.source_field_id' => "Total Premium row '{$requestedPremiumSource}' is not an eligible row for this product.",
            ]);
        }
        if (!$requestedPremiumSource && !array_key_exists('premium_total', $settings)) {
            $premiumRow = $eligibleRows->where('row_type', 'subtotal')->last() ?: $eligibleRows->last();
            $requestedPremiumSource = $premiumRow
                ? (string) ($premiumRow->field_id ?: $premiumRow->field_key)
                : '';
        }
        $premiumSourceId = $requestedPremiumSource ?: null;

        $stampDuty = $settings['stamp_duty'] ?? [];
        $requestedBaseSource = trim((string) ($vat['base_source_field_id'] ?? ''));
        if ($validateRows && $requestedBaseSource && !$eligibleById->has($requestedBaseSource)) {
            throw ValidationException::withMessages([
                'summary_settings.vat.base_source_field_id' => "VAT base row '{$requestedBaseSource}' is not an eligible row for this product.",
            ]);
        }
        return [
            'schema_version' => 1,
            'dynamic_rows' => $dynamicRows,
            'age_group_rate' => $this->normalizeAgeGroupRateSettings(
                is_array($settings['age_group_rate'] ?? null) ? $settings['age_group_rate'] : [],
                $product,
            ),
            'premium_total' => [
                'description' => trim((string) ($premiumTotal['description'] ?? 'Total Premium')) ?: 'Total Premium',
                'source_field_id' => $premiumSourceId,
            ],
            'vat' => [
                'description' => trim((string) ($vat['description'] ?? 'VAT')) ?: 'VAT',
                'source' => 'classwise_vat_default',
                'require_default' => true,
                'base_source_field_id' => $this->normalizeSummaryBaseSource(
                    $requestedBaseSource ?: null,
                    $eligibleRows,
                ),
            ],
            'stamp_duty' => [
                'description' => trim((string) ($stampDuty['description'] ?? 'Stamp Duty')) ?: 'Stamp Duty',
                'formula' => (string) ($stampDuty['formula'] ?? ''),
            ],
        ];
    }

    /** A known premium category key, or null (untagged rows can't post a premium voucher). */
    private function premiumCategory(mixed $category): ?string
    {
        $category = is_string($category) ? trim($category) : '';

        return array_key_exists($category, AccountHeadMapping::PREMIUM_CATEGORIES) ? $category : null;
    }

    private function normalizeAgeGroupRateSettings(array $config, Product $product): array
    {
        $normalized = [
            'enabled' => (bool) ($config['enabled'] ?? false),
            'table_field_key' => trim((string) ($config['table_field_key'] ?? '')),
            'age_field_key' => trim((string) ($config['age_field_key'] ?? '')),
            'sum_insured_field_key' => trim((string) ($config['sum_insured_field_key'] ?? '')),
            'bands' => [],
        ];
        $bands = is_array($config['bands'] ?? null) ? array_values($config['bands']) : [];

        if ($normalized['enabled']) {
            $fields = is_array($product->policy_form_fields) ? $product->policy_form_fields : [];
            $table = collect($fields)->first(fn ($field) =>
                is_array($field)
                && ($field['control'] ?? null) === 'table'
                && (string) ($field['value'] ?? '') === $normalized['table_field_key']
            );
            $columns = is_array($table['columns'] ?? null) ? $table['columns'] : [];
            $ageColumn = collect($columns)->first(fn ($column) =>
                is_array($column)
                && ($column['control'] ?? null) === 'age'
                && (string) ($column['value'] ?? '') === $normalized['age_field_key']
            );
            $sumInsuredColumn = collect($columns)->first(fn ($column) =>
                is_array($column)
                && (string) ($column['value'] ?? '') === $normalized['sum_insured_field_key']
                && ($column['control'] ?? null) === 'input'
                && (($column['type'] ?? null) === 'number' || ($column['numeric'] ?? false))
            );

            if (!$table || !$ageColumn || !$sumInsuredColumn || !$bands) {
                throw ValidationException::withMessages([
                    'summary_settings.age_group_rate' => 'Select a valid table, age column, sum insured column, and at least one age band.',
                ]);
            }

            foreach ($bands as $index => $band) {
                if (!is_array($band)) {
                    throw ValidationException::withMessages([
                        "summary_settings.age_group_rate.bands.{$index}" => 'Invalid age band.',
                    ]);
                }
                $min = $this->summaryAgeDays($band['min_age'] ?? null);
                $max = $this->summaryAgeDays($band['max_age'] ?? null);
                $rate = $band['rate'] ?? null;
                if ($min === null || $max === null || $min > $max || !is_numeric($rate) || $rate < 0 || $rate > 100) {
                    throw ValidationException::withMessages([
                        "summary_settings.age_group_rate.bands.{$index}" => 'Age bands need valid inclusive age limits and a rate from 0 to 100%.',
                    ]);
                }
                $normalized['bands'][] = [
                    'label' => trim((string) ($band['label'] ?? '')),
                    'min_age' => $this->normalizeSummaryAge($band['min_age']),
                    'max_age' => $this->normalizeSummaryAge($band['max_age']),
                    'rate' => (float) $rate,
                    '_min_days' => $min,
                    '_max_days' => $max,
                ];
            }

            $sorted = $normalized['bands'];
            usort($sorted, fn ($a, $b) => $a['_min_days'] <=> $b['_min_days']);
            foreach ($sorted as $index => $band) {
                if ($index > 0 && $band['_min_days'] <= $sorted[$index - 1]['_max_days']) {
                    throw ValidationException::withMessages([
                        'summary_settings.age_group_rate.bands' => 'Age ranges must not overlap.',
                    ]);
                }
            }
            $normalized['bands'] = array_map(function ($band) {
                unset($band['_min_days'], $band['_max_days']);
                return $band;
            }, $normalized['bands']);
        } else {
            $normalized['bands'] = $bands;
        }

        return $normalized;
    }

    private function summaryAgeDays($age): ?int
    {
        if (!is_array($age)) return null;
        $values = [];
        $hasValue = false;
        foreach (['years', 'months', 'days'] as $unit) {
            $raw = $age[$unit] ?? null;
            if ($raw === null || $raw === '') {
                $values[$unit] = 0;
                continue;
            }
            if (!is_numeric($raw) || (int) $raw != $raw || (int) $raw < 0) return null;
            $values[$unit] = (int) $raw;
            $hasValue = true;
        }
        if (!$hasValue || $values['years'] > 100 || $values['months'] > 1200 || $values['days'] > 365) return null;

        return $values['years'] * 365 + $values['months'] * 30 + $values['days'];
    }

    private function normalizeSummaryAge(array $age): array
    {
        return collect(['years', 'months', 'days'])
            ->mapWithKeys(fn ($unit) => [$unit => isset($age[$unit]) && $age[$unit] !== '' ? (int) $age[$unit] : null])
            ->all();
    }

    private function normalizeSummaryBaseSource(?string $source, $eligibleRows): ?string
    {
        $eligibleIds = $eligibleRows->flatMap(fn ($row) => collect([
            (string) $row->field_id,
            (string) $row->field_key,
        ])->filter())->values();

        $requested = trim((string) ($source ?? ''));
        if ($requested && $eligibleIds->contains($requested)) return $requested;

        $last = $eligibleRows->last();
        return $last ? (string) ($last->field_id ?: $last->field_key) : null;
    }

    private function normalizePolicySummarySnapshot(
        array $summary,
        int $departmentId,
        int $productId,
        ?int $fiscalYearId,
        bool $stampExempt = false,
    ): array {
        if (!$departmentId || !$productId) {
            throw ValidationException::withMessages([
                'policy_summary' => 'Department and product are required for a policy summary.',
            ]);
        }

        $product = Product::findOrFail($productId);
        $settings = $this->normalizedProductSummarySettings($product);
        $eligibleRows = PolicyRateRule::where('product_id', $productId)
            ->where('department_id', $departmentId)
            ->whereIn('row_type', ['field', 'subtotal'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'field_id', 'field_key', 'sort_order']);
        $eligibleIds = $eligibleRows->flatMap(fn ($row) => collect([
            (string) $row->field_id,
            (string) $row->field_key,
        ])->filter())->flip();

        // Category and commission flag come from the product's summary settings, never from the request.
        $settingsBySource = collect($settings['dynamic_rows'] ?? [])
            ->keyBy(fn ($row) => (string) ($row['source_field_id'] ?? ''));
        $seenSources = [];
        $incomingDynamicRows = collect($summary['dynamic_rows'] ?? [])->map(function ($row) use ($eligibleIds, &$seenSources, $settingsBySource) {
            if (!is_array($row)) {
                throw ValidationException::withMessages(['policy_summary.dynamic_rows' => 'Invalid summary row.']);
            }
            $source = (string) ($row['source_field_id'] ?? '');
            if (!$source || !$eligibleIds->has($source)) {
                throw ValidationException::withMessages([
                    'policy_summary.dynamic_rows' => "Summary row '{$source}' is not valid for this product.",
                ]);
            }
            if (isset($seenSources[$source])) {
                throw ValidationException::withMessages([
                    'policy_summary.dynamic_rows' => "Summary row '{$source}' is duplicated.",
                ]);
            }
            $seenSources[$source] = true;

            return [
                'source_field_id' => $source,
                'description' => trim((string) ($row['description'] ?? '')) ?: $source,
                'premium_amount' => round((float) ($row['premium_amount'] ?? 0), 2),
                'category' => $settingsBySource->get($source)['category'] ?? null,
                'commissionable' => (bool) ($settingsBySource->get($source)['commissionable'] ?? false),
            ];
        })->keyBy('source_field_id');
        $ageGroupRows = collect($summary['age_group_rows'] ?? [])->map(function ($row, $index) {
            if (!is_array($row) || !is_numeric($row['sum_insured'] ?? null) || !is_numeric($row['premium_amount'] ?? null)) {
                throw ValidationException::withMessages([
                    "policy_summary.age_group_rows.{$index}" => 'Invalid age-group premium summary row.',
                ]);
            }
            $goatCount = $row['goat_count'] ?? 0;
            if (!is_numeric($goatCount) || (int) $goatCount != $goatCount || $goatCount < 0) {
                throw ValidationException::withMessages([
                    "policy_summary.age_group_rows.{$index}.goat_count" => 'The goat count must be a non-negative integer.',
                ]);
            }
            $rate = $row['rate'] ?? null;
            if ($rate !== null && (!is_numeric($rate) || $rate < 0 || $rate > 100)) {
                throw ValidationException::withMessages([
                    "policy_summary.age_group_rows.{$index}.rate" => 'The age-group rate must be between 0 and 100%.',
                ]);
            }

            return [
                'description' => trim((string) ($row['description'] ?? '')) ?: 'Age group',
                'sum_insured' => round((float) $row['sum_insured'], 2),
                'goat_count' => (int) $goatCount,
                'rate' => $rate === null ? null : (float) $rate,
                'premium_amount' => round((float) $row['premium_amount'], 2),
                'unmatched' => (bool) ($row['unmatched'] ?? false),
            ];
        })->values()->all();
        $dynamicRows = $eligibleRows
            ->sortBy(fn ($row) => [(int) ($row->sort_order ?? 0), (int) ($row->id ?? 0)])
            ->filter(fn ($row) => $incomingDynamicRows->has((string) $row->field_id)
                || $incomingDynamicRows->has((string) $row->field_key))
            ->map(fn ($row) => $incomingDynamicRows->get((string) $row->field_id)
                ?: $incomingDynamicRows->get((string) $row->field_key))
            ->values()
            ->all();

        $fiscalYear = $fiscalYearId ? FiscalYear::find($fiscalYearId) : FiscalYear::where('is_default', true)->first();
        $vatSetting = $fiscalYear
            ? ClasswiseVatSetting::where('fiscal_year', $fiscalYear->fiscal_year)
                ->where('department_id', $departmentId)
                ->where('product_id', $productId)
                ->where('is_default', true)
                ->latest('id')
                ->first()
            : null;

        if (!$vatSetting && $fiscalYear) {
            $vatSetting = ClasswiseVatSetting::where('fiscal_year', $fiscalYear->fiscal_year)
                ->where('department_id', $departmentId)
                ->where('product_id', $productId)
                ->latest('id')
                ->first();
        }

        $incomingVat = is_array($summary['vat'] ?? null) ? $summary['vat'] : [];
        $incomingStamp = is_array($summary['stamp_duty'] ?? null) ? $summary['stamp_duty'] : [];
        $incomingPremiumTotal = is_array($summary['premium_total'] ?? null) ? $summary['premium_total'] : [];
        $incomingTotal = is_array($summary['total'] ?? null) ? $summary['total'] : [];
        $legacyPremiumSources = array_key_exists('source_field_ids', $incomingPremiumTotal)
            ? (array) $incomingPremiumTotal['source_field_ids']
            : [];
        $premiumSourceId = array_key_exists('source_field_id', $incomingPremiumTotal)
            ? trim((string) ($incomingPremiumTotal['source_field_id'] ?? ''))
            : trim((string) (
                collect($legacyPremiumSources)->first(fn ($source) => (string) $source === (string) ($incomingVat['base_source_field_id'] ?? ''))
                    ?? ($legacyPremiumSources[0] ?? data_get($settings, 'premium_total.source_field_id', ''))
            ));
        if ($premiumSourceId && !$eligibleIds->has($premiumSourceId)) {
            throw ValidationException::withMessages([
                'policy_summary.premium_total.source_field_id' => "Total Premium row '{$premiumSourceId}' is not valid for this product.",
            ]);
        }
        $baseSource = (string) ($incomingVat['base_source_field_id'] ?? $settings['vat']['base_source_field_id'] ?? '');
        if ($baseSource && !$eligibleIds->has($baseSource)) {
            throw ValidationException::withMessages([
                'policy_summary.vat.base_source_field_id' => "VAT base row '{$baseSource}' is not valid for this product.",
            ]);
        }

        $premiumTotalAmount = round((float) (
            $legacyPremiumSources
                ? ($incomingVat['base_amount'] ?? 0)
                : ($incomingPremiumTotal['amount'] ?? $incomingVat['base_amount'] ?? 0)
        ), 2);
        $vatRate = $vatSetting ? (float) $vatSetting->vat_percentage : self::DEFAULT_VAT_RATE;
        // Travel Insurance always charges 13% VAT regardless of the classwise setting.
        if ($eligibleRows->contains(fn ($row) => str_starts_with((string) $row->field_key, 'travel_benefit_'))) {
            $vatRate = 13.0;
        }
        $vatAmount = round($premiumTotalAmount * $vatRate / 100, 2);
        $stampAmount = $stampExempt ? 0.0 : round((float) ($incomingStamp['amount'] ?? 0), 2);

        return [
            'schema_version' => 1,
            'dynamic_rows' => $dynamicRows,
            'age_group_rows' => $ageGroupRows,
            'premium_total' => [
                'description' => trim((string) ($incomingPremiumTotal['description'] ?? $settings['premium_total']['description'] ?? 'Total Premium')) ?: 'Total Premium',
                'source_field_id' => $premiumSourceId ?: null,
                'amount' => $premiumTotalAmount,
            ],
            'vat' => [
                'description' => trim((string) ($incomingVat['description'] ?? $settings['vat']['description'] ?? 'VAT')) ?: 'VAT',
                'source' => 'classwise_vat_default',
                'fiscal_year' => $fiscalYear?->fiscal_year,
                'rate' => $vatRate,
                'base_source_field_id' => $baseSource,
                'base_amount' => $premiumTotalAmount,
                'amount' => $vatAmount,
            ],
            'stamp_duty' => [
                'description' => trim((string) ($incomingStamp['description'] ?? $settings['stamp_duty']['description'] ?? 'Stamp Duty')) ?: 'Stamp Duty',
                'formula' => (string) ($incomingStamp['formula'] ?? $settings['stamp_duty']['formula'] ?? ''),
                'amount' => $stampAmount,
                // Endorsements: no stamp duty, whatever the formula or default says.
                'exempt' => $stampExempt,
            ],
            'total' => [
                'description' => trim((string) ($incomingTotal['description'] ?? 'Total')) ?: 'Total',
                'amount' => round(
                    $premiumTotalAmount + $vatAmount + $stampAmount,
                    2,
                ),
            ],
        ];
    }

    private function normalizeRiskPremiumRows(array $rows): array
    {
        $nextSort = 1;

        return collect($rows)
            ->values()
            ->map(function (array $risk) use (&$nextSort) {
                $rowType = $risk['row_type'] ?? 'field';
                $risk['sort_order'] = $rowType === 'group' ? $nextSort : $nextSort++;

                return $risk;
            })
            ->all();
    }

    public function policies(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 500), 1000));
        $data = $request->validate([
            'search' => 'nullable|string|max:255',
            'client_id' => 'nullable|exists:clients,id',
            'fiscal_year_id' => 'nullable|exists:fiscal_years,id',
            'department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|exists:products,id',
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'collected' => 'nullable|boolean',
            'policy_type' => 'nullable|string|in:fresh_policy,renewal_policy,additional_policy,refund_policy,cancellation_policy,endorsement,nil_endorsement,ownership_transfer',
            'status' => 'nullable|string|in:draft,approved,rejected',
        ]);
        // Policy type and status filters are admin-only for now.
        if (! $this->isAdmin($request)) {
            unset($data['policy_type'], $data['status']);
        }
        $search = trim((string) ($data['search'] ?? ''));
        $policyNumberSql = "COALESCE(NULLIF(p.policy_number, ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.policy_number')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.policy_no')), 'null'))";

        $query = DB::table('policies as p')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('products as pr', 'pr.id', '=', 'p.product_id')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->leftJoin('fiscal_years as fy', 'fy.id', '=', 'p.fiscal_year_id')
            ->leftJoin('users as creator', 'creator.id', '=', 'p.created_by')
            ->whereNotNull('p.product_id')
            ->whereNull('p.deleted_at')
            ->whereNotIn('p.document_type', ['inward', '51', '52', '53', '54', '55', '56'])
            ->select([
                'p.id',
                'p.client_id',
                'p.department_id',
                'p.product_id',
                'p.branch_id',
                'p.fiscal_year_id',
                'p.status',
                'p.verified_at',
                'p.credit_note_generated_at',
                'p.rejection_remarks',
                'p.policy_summary',
                'p.policy_data',
                'p.issue_date_ad',
                'p.policy_type',
                'p.endorsement_type',
                'p.document_type',
                'p.document_no',
                'p.endorsement_no',
                'p.policy_period_from',
                'p.policy_period_to',
                'p.created_at',
                'p.updated_at',
                DB::raw("$policyNumberSql as policy_number"),
                'c.c_name as client_name',
                'c.code as client_code',
                'c.c_phone as client_phone',
                'c.c_address as client_address',
                'd.name as department_name',
                'pr.product_name',
                'pr.product_code',
                'b.branch_name_english as branch_name',
                'b.branch_name_nepali',
                'b.branch_code',
                'fy.fiscal_year',
                'creator.name as created_by_name',
            ]);

        // Only super admins may browse other branches. Everyone else is pinned to their own branch.
        if ($pinnedBranchId = $request->user()?->pinnedBranchId()) {
            $data['branch_id'] = $pinnedBranchId;
        }

        if ($search !== '') {
            $like = '%' . $search . '%';

            $query->where(function ($builder) use ($like, $policyNumberSql) {
                $builder
                    ->where('c.c_name', 'like', $like)
                    ->orWhere('c.c_phone', 'like', $like)
                    ->orWhere('c.c_address', 'like', $like)
                    ->orWhere('d.name', 'like', $like)
                    ->orWhere('pr.product_name', 'like', $like)
                    ->orWhere('b.branch_name_english', 'like', $like)
                    ->orWhere('b.branch_name_nepali', 'like', $like)
                    ->orWhere('b.branch_code', 'like', $like)
                    ->orWhere('p.document_no', 'like', $like)
                    ->orWhere('p.policy_number', 'like', $like)
                    ->orWhere('p.endorsement_no', 'like', $like)
                    ->orWhere('fy.fiscal_year', 'like', $like)
                    ->orWhereRaw("$policyNumberSql like ?", [$like]);
            });
        }

        if (!empty($data['department_id'])) {
            $query->where('p.department_id', $data['department_id']);
        }

        if (!empty($data['client_id'])) {
            $query->where('p.client_id', $data['client_id']);
        }

        if (!empty($data['product_id'])) {
            $query->where('p.product_id', $data['product_id']);
        }

        if (!empty($data['fiscal_year_id'])) {
            $query->where('p.fiscal_year_id', $data['fiscal_year_id']);
        }

        if (!empty($data['branch_id'])) {
            $query->where('p.branch_id', $data['branch_id']);
        }

        if (!empty($data['policy_type'])) {
            $query->where('p.policy_type', $data['policy_type']);
        }

        match ($data['status'] ?? null) {
            'approved' => $query->whereNotNull('p.verified_at'),
            'rejected' => $query->whereNull('p.verified_at')->where('p.status', 2),
            'draft' => $query->whereNull('p.verified_at')->where(fn ($q) => $q->where('p.status', 0)->orWhereNull('p.status')),
            default => null,
        };

        if (!empty($data['collected'])) {
            $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('tax_invoices as ti')->join('premium_collections as pc', 'pc.tax_invoice_id', '=', 'ti.id')->whereColumn('ti.policy_id', 'p.id'));
        }

        if (!empty($data['from'])) {
            $query->whereDate('p.created_at', '>=', $data['from']);
        }

        if (!empty($data['to'])) {
            $query->whereDate('p.created_at', '<=', $data['to']);
        }

        $policies = $query->orderByDesc('p.id')->paginate($perPage);

        $pageNumbers = $policies->getCollection()->pluck('policy_number')->filter()->unique()->values()->all();
        $cancelledNumbers = $pageNumbers
            ? DB::table('policies')->whereNull('deleted_at')->whereNotNull('credit_note_generated_at')->whereIn('policy_number', $pageNumbers)->pluck('policy_number')->flip()->all()
            : [];
        $verifiedCancellationNumbers = $pageNumbers
            ? DB::table('policies')->whereNull('deleted_at')->whereNotNull('verified_at')
                ->where('policy_type', 'cancellation_policy')->whereIn('policy_number', $pageNumbers)
                ->pluck('policy_number')->flip()->all()
            : [];

        $policies->getCollection()->transform(function ($policy) use ($cancelledNumbers, $verifiedCancellationNumbers) {
            $policy->policy_cancelled = (bool) $policy->credit_note_generated_at || ($policy->policy_number && isset($cancelledNumbers[$policy->policy_number]));
            $policy->has_verified_cancellation = (bool) ($policy->policy_number && isset($verifiedCancellationNumbers[$policy->policy_number]));
            $status = (int) ($policy->status ?? 0);
            $summary = json_decode($policy->policy_summary ?? 'null', true) ?: [];
            $policy->premium_amount = (float) ($summary['premium_total']['amount'] ?? $summary['total']['amount'] ?? 0);
            $total = $summary['total']['amount'] ?? null;
            // Stamp duty is left out of the total on endorsements other than ownership transfers.
            $stampExempt = (new Policy(['policy_type' => $policy->policy_type, 'endorsement_type' => $policy->endorsement_type]))->isStampExempt();
            if ($total !== null && $stampExempt) {
                $total -= (float) ($summary['stamp_duty']['amount'] ?? 0);
            }
            $policy->total_premium = $total === null ? null : round((float) $total, 2);
            $policyData = json_decode($policy->policy_data ?? 'null', true) ?: [];
            $vehicleNumber = $policyData['vehicle_registration_no'] ?? null;
            $policy->vehicle_number = is_array($vehicleNumber) ? ($vehicleNumber['display'] ?? null) : $vehicleNumber;
            $policy->sum_insured = $this->listingSumInsured($policyData);
            unset($policy->policy_summary, $policy->policy_data);
            $policy->status_label = $policy->verified_at
                ? 'Approved'
                : ($status === 2 ? 'Rejected' : ($status === 0 ? 'Draft' : 'Status ' . $status));
            $policy->verified_at_display = $policy->verified_at
                ? Carbon::parse($policy->verified_at)->format('Y-m-d H:i')
                : null;

            return $policy;
        });

        return response()->json($policies);
    }

    /**
     * Approved policy documents are the source of generated tax invoices.
     * Keeping this query on policies means approval and invoice listing cannot
     * drift apart while invoice-specific fields are still stored in policy_data.
     */
    public function taxInvoices(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 25), 100));
        $data = $request->validate([
            'search' => 'nullable|string|max:255',
            'fiscal_year_id' => 'nullable|exists:fiscal_years,id',
            'department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|exists:products,id',
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where(fn ($q) => $q->where('disabled', false))],
            'policy_type' => 'nullable|string|max:255',
            'generation_status' => ['nullable', Rule::in(['generated', 'remaining'])],
            'collection_status' => ['nullable', Rule::in(['collected', 'remaining'])],
            'credit_note_status' => ['nullable', Rule::in(['generated', 'remaining'])],
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);
        $search = trim((string) ($data['search'] ?? ''));
        $policyNumberSql = "COALESCE(NULLIF(p.policy_number, ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.policy_number')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.policy_no')), 'null'))";
        $invoiceNumberSql = "COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.invoice_number')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.invoice_no')), 'null'))";

        $query = DB::table('policies as p')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('products as pr', 'pr.id', '=', 'p.product_id')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->leftJoin('users as a', 'a.id', '=', 'p.approved_by')
            ->whereNull('p.deleted_at')
            ->whereNotNull('p.verified_at')
            ->when($request->boolean('credit_notes'), fn ($q) => $q->whereIn('p.policy_type', [Policy::POLICY_TYPE_REFUND, 'cancellation_policy']), fn ($q) => $q->where(fn ($w) => $w->whereNull('p.policy_type')->orWhereNotIn('p.policy_type', [Policy::POLICY_TYPE_REFUND, 'cancellation_policy'])))
            ->select([
                'p.credit_note_generated_at', 'p.policy_type', 'p.endorsement_type',
                'p.id', 'p.client_id', 'p.branch_id', 'p.fiscal_year_id', 'p.policy_number', 'p.document_no', 'p.document_type', 'p.policy_summary as raw_summary',
                'p.policy_period_from', 'p.policy_period_to', 'p.verified_at', 'p.approved_at',
                'p.tax_invoice_generated_at', 'p.tax_invoice_viewed_at', 'p.tax_invoice_downloaded_at',
                'p.policy_data', 'p.policy_summary',
                'c.c_name as client_name', 'c.c_phone as client_phone',
                'd.name as department_name', 'pr.product_name', 'pr.product_code',
                'b.branch_name_english as branch_name', 'b.branch_code',
                'a.name as approved_by_name',
                DB::raw("$policyNumberSql as resolved_policy_number"),
            ]);

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($builder) use ($like, $policyNumberSql, $invoiceNumberSql) {
                $builder->whereRaw("$invoiceNumberSql like ?", [$like])
                    ->orWhere('p.document_no', 'like', $like)
                    ->orWhereRaw("$policyNumberSql like ?", [$like])
                    ->orWhere('c.c_name', 'like', $like)
                    ->orWhere('c.c_phone', 'like', $like)
                    ->orWhere('pr.product_name', 'like', $like)
                    ->orWhere('b.branch_name_english', 'like', $like)
                    ->orWhere('b.branch_code', 'like', $like);
            });
        }

        if (($data['generation_status'] ?? null) === 'generated') {
            $query->whereNotNull('p.tax_invoice_generated_at');
        } elseif (($data['generation_status'] ?? null) === 'remaining') {
            $query->whereNull('p.tax_invoice_generated_at');
        }

        if (($data['collection_status'] ?? null) === 'collected') {
            $query->whereExists(fn ($q) => $q->selectRaw('1')
                ->from('premium_collections as pc')
                ->whereColumn('pc.policy_id', 'p.id'));
        } elseif (($data['collection_status'] ?? null) === 'remaining') {
            $query->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('premium_collections as pc')
                ->whereColumn('pc.policy_id', 'p.id'));
        }

        if ($request->boolean('credit_notes')) {
            if (($data['credit_note_status'] ?? null) === 'generated') {
                $query->whereNotNull('p.credit_note_generated_at');
            } elseif (($data['credit_note_status'] ?? null) === 'remaining') {
                $query->whereNull('p.credit_note_generated_at');
            }
        }

        if ($pinnedBranchId = $request->user()?->pinnedBranchId()) {
            $data['branch_id'] = $pinnedBranchId;
        }
        foreach (['fiscal_year_id', 'department_id', 'product_id', 'branch_id'] as $filter) {
            if (!empty($data[$filter])) {
                $query->where("p.{$filter}", $data[$filter]);
            }
        }

        if (!empty($data['policy_type'])) {
            // Policies created before policy_type existed are fresh policies.
            $data['policy_type'] === Policy::POLICY_TYPE_FRESH
                ? $query->where(fn ($q) => $q->whereNull('p.policy_type')->orWhere('p.policy_type', Policy::POLICY_TYPE_FRESH))
                : $query->where('p.policy_type', $data['policy_type']);
        }

        if (!empty($data['from'])) {
            $query->whereDate('p.created_at', '>=', $data['from']);
        }

        if (!empty($data['to'])) {
            $query->whereDate('p.created_at', '<=', $data['to']);
        }

        $invoices = $query->orderByDesc('p.approved_at')->paginate($perPage);
        $creditNotes = $request->boolean('credit_notes');
        $invoices->getCollection()->transform(function ($invoice) use ($creditNotes) {
            $data = json_decode($invoice->policy_data ?: '{}', true) ?: [];
            $summary = json_decode($invoice->policy_summary ?: '{}', true) ?: [];
            unset($invoice->policy_data, $invoice->policy_summary);
            if ($creditNotes) {
                unset($invoice->raw_summary);
                $invoice->premium_amount = $summary['premium_total']['amount'] ?? $summary['total']['amount'] ?? 0;
                $invoice->total_amount = $summary['total']['amount'] ?? 0;
                $invoice->status_label = $invoice->credit_note_generated_at ? 'Generated' : 'Approved';

                return $invoice;
            }
            // Lookup only: the number is allocated by generateTaxInvoice(), never by listing.
            $ti = DB::table('tax_invoices')->where('policy_id', $invoice->id)->first();
            unset($invoice->raw_summary);
            $invoice->tax_invoice_number = $invoice->tax_invoice_generated_at ? $ti?->invoice_no : null;
            $pc = $ti ? DB::table('premium_collections')->where('tax_invoice_id', $ti->id)->first() : null;
            $invoice->receipt_no = $pc?->receipt_no;
            $dep = $pc ? DB::table('deposit_collections')->where('premium_collection_id', $pc->id)->first() : null;
            $invoice->premium_collection = $pc ? (array) $pc + [
                'date' => $pc->collection_date, 'deposit_receipt_no' => $dep?->receipt_no, 'deposit' => $dep,
                'payments' => DB::table('premium_collection_payments')->where('premium_collection_id', $pc->id)->get(),
                'misc_adjustment' => (float) DB::table('premium_collection_misc_adjustments')->where('premium_collection_id', $pc->id)->value('amount'),
                'adjust_amount' => (float) DB::table('deposit_adjustments')->where('premium_collection_id', $pc->id)->value('amount'),
            ] : null;
            $invoice->premium_amount = $summary['premium_total']['amount'] ?? $summary['total']['amount'] ?? 0;
            $invoice->total_amount = $summary['total']['amount'] ?? 0;
            $invoice->status_label = $invoice->receipt_no ? 'Collected' : 'Yet to Collect';
            return $invoice;
        });

        return response()->json($invoices);
    }

    public function markTaxInvoiceActivity(Request $request, int $id, string $activity)
    {
        abort_unless(in_array($activity, ['viewed', 'downloaded'], true), 404);

        $column = "tax_invoice_{$activity}_at";
        $updated = DB::table('policies')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->whereNotNull('verified_at')
            ->update([$column => now(), 'updated_at' => now()]);

        abort_unless($updated, 404, 'Approved tax invoice not found.');
        return response()->json(['message' => "Tax invoice marked as {$activity}."]);
    }

    public function printTaxInvoice(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $policy = Policy::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($policy->verified_at, 404, 'Approved tax invoice not found.');

            $priorPrintCount = $policy->taxInvoicePrintHistories()->count();
            $printedAt = now();

            TaxInvoicePrintHistory::create([
                'policy_id' => $policy->id,
                'printed_by' => $request->user()->id,
                'printed_at' => $printedAt,
            ]);

            DB::table('policies')->where('id', $policy->id)->update([
                'tax_invoice_downloaded_at' => $printedAt,
                'updated_at' => $printedAt,
            ]);

            return response()->json([
                'first_print' => $priorPrintCount === 0,
                'copy_number' => $priorPrintCount > 0 ? $priorPrintCount : null,
                'printed_at' => $printedAt,
            ]);
        });
    }

    public function printCreditNote(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $policy = Policy::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($policy->credit_note_generated_at, 404, 'Saved credit note not found.');

            $priorPrintCount = $policy->creditNotePrintHistories()->count();
            $printedAt = now();

            CreditNotePrintHistory::create([
                'policy_id' => $policy->id,
                'printed_by' => $request->user()->id,
                'printed_at' => $printedAt,
            ]);

            return response()->json([
                'first_print' => $priorPrintCount === 0,
                'copy_number' => $priorPrintCount > 0 ? $priorPrintCount : null,
                'printed_at' => $printedAt,
            ]);
        });
    }

    public function policyHistory(int $id)
    {
        $base = DB::table('policies')->where('id', $id)->whereNull('deleted_at')->first();
        abort_if(!$base, 404, 'Policy not found');
        $ids = [$id];
        $queue = [$id];
        while ($queue) { // walk the parent/child chain both ways
            $next = DB::table('policies')->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereIn('parent_policy_id', $queue)->orWhereIn('id', DB::table('policies')->whereIn('id', $queue)->whereNotNull('parent_policy_id')->pluck('parent_policy_id')))
                ->whereNotIn('id', $ids)->pluck('id')->all();
            $ids = array_merge($ids, $next);
            $queue = $next;
        }
        $rows = DB::table('policies as p')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('products as pr', 'pr.id', '=', 'p.product_id')
            ->whereIn('p.id', $ids)
            ->orderBy('p.created_at')->orderBy('p.id')
            ->get(['p.id', 'p.document_no', 'p.policy_number', 'p.policy_type', 'p.endorsement_type', 'p.created_at', 'p.verified_at', 'p.credit_note_generated_at',
                'c.c_name as client_name', 'd.name as department_name', 'pr.product_name']);

        return response()->json(['data' => $rows, 'total_sum_insured' => $this->cumulativeSumInsured($id, $ids)]);
    }

    /** Fresh/renewal sum insured plus additional minus refund policies of the same policy number, up to this policy. */
    private function cumulativeSumInsured(int $id, array $chainIds): float
    {
        $number = DB::table('policies')->where('id', $id)->value('policy_number');
        $policies = DB::table('policies')
            ->whereNull('deleted_at')
            ->where(fn ($q) => $number ? $q->where('policy_number', $number) : $q->whereIn('id', $chainIds))
            ->where('id', '<=', $id)
            ->where(fn ($q) => $q->whereNotNull('verified_at')->orWhere('id', $id))
            ->orderBy('id')
            ->get(['id', 'policy_type', 'policy_data']);
        // A renewal starts a new cover period, so older records no longer count.
        $baseId = $policies->whereIn('policy_type', [Policy::POLICY_TYPE_FRESH, Policy::POLICY_TYPE_RENEWAL])->max('id') ?? 0;

        return round($policies->where('id', '>=', $baseId)->sum(function ($item) {
            $data = json_decode($item->policy_data ?: '{}', true) ?: [];
            $amount = fn (string $key) => (float) str_replace(',', '', (string) ($data[$key] ?? 0));
            // Fresh and renewal motor policies save only the declared values, not sum_insured.
            $sum = ($data['sum_insured'] ?? '') !== ''
                ? $amount('sum_insured')
                : $amount('declared_price_excluding_others_goods') + $amount('declared_value_of_others_property');

            return match ($item->policy_type) {
                Policy::POLICY_TYPE_FRESH, Policy::POLICY_TYPE_RENEWAL, Policy::POLICY_TYPE_ADDITIONAL => $sum,
                Policy::POLICY_TYPE_REFUND => -abs($sum),
                default => 0,
            };
        }), 2);
    }

    public function generateCreditNote(Request $request, int $id)
    {
        // The bank the refund is paid from: needed when the customer is owed a refund.
        $payment = $request->validate([
            'bank_account_id' => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $id, $payment) {
            $policy = DB::table('policies')->where('id', $id)->whereNull('deleted_at')->whereNotNull('verified_at')
                ->whereIn('policy_type', [Policy::POLICY_TYPE_REFUND, 'cancellation_policy'])->lockForUpdate()->first();
            abort_unless($policy, 404, 'Approved refund/cancellation policy not found.');
            $this->issueCreditNoteNumbers($policy, $request->user()?->id);
            DB::table('policies')->where('id', $id)->update(['credit_note_generated_at' => $policy->credit_note_generated_at ?: now(), 'updated_at' => now()]);

            // Refund / cancellation premium voucher (premium mapping reversed); can't build → nothing is saved.
            $creditNoteNo = PolicyDocument::where('policy_id', $id)->where('document_type', 'credit_note')->value('document_no');
            try {
                app(PremiumVoucherPoster::class)->postCreditNote($id, $request->user()?->id, now()->format('Y-m-d'), $creditNoteNo);
            } catch (PolicyVoucherException $e) {
                throw ValidationException::withMessages([
                    'premium_voucher' => array_map(fn ($problem) => "Refund voucher: {$problem}", $e->problems),
                ]);
            }

            // Refund payment (PV): pays out what the refund voucher credited to the customer.
            try {
                app(RefundPaymentPoster::class)->post(
                    $id,
                    isset($payment['bank_account_id']) ? (int) $payment['bank_account_id'] : null,
                    $request->user()?->id,
                    now()->format('Y-m-d'),
                    $creditNoteNo,
                    $payment['payment_reference'] ?? null,
                );
            } catch (PolicyVoucherException $e) {
                throw ValidationException::withMessages([
                    'bank_account_id' => array_map(fn ($problem) => "Refund payment: {$problem}", $e->problems),
                ]);
            }
        });

        return response()->json(['message' => 'Credit note generated.']);
    }

    /** Adds the endorsement and credit note numbers as policy_documents rows; numbers already issued are kept. */
    public function issueCreditNoteNumbers(object $policy, ?int $userId = null): void
    {
        $fiscalYearId = (int) ($policy->fiscal_year_id ?: FiscalYear::where('is_default', true)->value('id'));
        $documents = app(DocumentNumberService::class);
        // Normally issued at approval; this covers policies approved before that.
        $endorsementNo = $documents->applyApprovalNumbers($policy)['endorsement_no'] ?? $policy->endorsement_no;
        $numbers = [
            'endorsement' => fn () => $endorsementNo,
            'credit_note' => fn () => app(DocumentNumberService::class)->next('credit_note', 'CN', $policy->branch_id, $fiscalYearId),
        ];
        foreach ($numbers as $documentType => $generate) {
            if (PolicyDocument::where('policy_id', $policy->id)->where('document_type', $documentType)->exists()) {
                continue;
            }
            PolicyDocument::create([
                'policy_id' => $policy->id,
                'client_id' => $policy->client_id,
                'policy_number' => $policy->policy_number,
                'document_no' => $generate(),
                'document_type' => $documentType,
                'policy_type' => $policy->policy_type,
                'endorsement_type' => $policy->endorsement_type,
                'created_by' => $userId,
            ]);
        }
    }

    public function generateTaxInvoice(Request $request, int $id)
    {
        DB::transaction(function () use ($id) {
            $policy = DB::table('policies')->where('id', $id)->whereNull('deleted_at')->whereNotNull('verified_at')->lockForUpdate()->first();
            abort_unless($policy, 404, 'Approved policy not found.');
            PremiumCollectionController::ensureTaxInvoice($policy);
            DB::table('policies')->where('id', $id)->update(['tax_invoice_generated_at' => now(), 'updated_at' => now()]);
        });

        return response()->json(['message' => 'Tax invoice generated.']);
    }

    public function taxInvoiceSource(Request $request)
    {
        $data = $request->validate(['document_no' => 'required|string|max:255']);
        $policy = DB::table('policies as p')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('client_kyc_details as ckd', 'ckd.client_id', '=', 'c.id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('products as pr', 'pr.id', '=', 'p.product_id')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->whereNull('p.deleted_at')
            ->where('p.document_no', trim($data['document_no']))
            ->select('p.*', 'c.c_name as client_name', 'c.c_phone as client_phone', 'c.c_address as client_address',
                'ckd.pan_vat_no as client_pan_vat_no',
                'd.name as department_name', 'pr.product_name', 'pr.product_code',
                'b.branch_name_english as branch_name', 'b.branch_code')
            ->first();

        abort_unless($policy, 404, 'Debit note not found.');

        $client = Client::with(['kycDetail.localLevel', 'kycDetail.district', 'kycDetail.province'])
            ->find($policy->client_id);
        $policyData = json_decode($policy->policy_data ?: '{}', true) ?: [];
        $summary = json_decode($policy->policy_summary ?: '{}', true) ?: [];
        $riskPremium = json_decode($policy->risk_premium ?: '[]', true) ?: [];
        $siteSettings = SiteSetting::query()
            ->whereIn('key', ['site_logo', 'company_stamp'])
            ->get()
            ->keyBy('key');

        $taxInvoiceNo = $policy->tax_invoice_generated_at
            ? DB::table('tax_invoices')->where('policy_id', $policy->id)->value('invoice_no')
            : null;

        $creditNoteNumbers = DB::table('policy_documents')->where('policy_id', $policy->id)
            ->whereIn('document_type', ['endorsement', 'credit_note'])->pluck('document_no', 'document_type');

        return response()->json([
            'id' => $policy->id,
            'endorsement_no' => $creditNoteNumbers->get('endorsement'),
            'credit_note_no' => $creditNoteNumbers->get('credit_note'),
            'document_no' => $policy->document_no,
            'policy_number' => $policy->policy_number,
            'document_type' => $policy->document_type,
            'is_approved' => (bool) $policy->verified_at,
            'tax_invoice_generated_at' => $policy->tax_invoice_generated_at,
            'vat_bill_number' => $taxInvoiceNo,
            'approved_at' => $policy->approved_at,
            'client' => [
                'id' => $policy->client_id,
                'name' => $policy->client_name,
                'phone' => $policy->client_phone,
                'address' => $policy->client_address,
                'kyc_detail' => ['pan_vat_no' => $policy->client_pan_vat_no],
                'permanentAddressNp' => $client?->permanentAddressNp,
            ],
            'policy' => array_merge($policyData, [
                'document_no' => $policy->document_no,
                'invoice_number' => $taxInvoiceNo,
                'policy_number' => $policy->policy_number ?: ($policyData['policy_number'] ?? null),
                'policy_period_from' => $policy->policy_period_from,
                'policy_period_to' => $policy->policy_period_to,
                'is_approved' => (bool) $policy->verified_at,
            ]),
            'summary' => $summary,
            'risk_premium' => $riskPremium,
            'insurer' => [
                'logo_url' => $siteSettings->get('site_logo')?->value,
                'stamp_url' => $siteSettings->get('company_stamp')?->value,
            ],
            'department_name' => $policy->department_name,
            'product_name' => $policy->product_name,
            'product_code' => $policy->product_code,
            'branch_name' => $policy->branch_name,
            'branch_code' => $policy->branch_code,
        ]);
    }

    public function destroyPolicy(Request $request, int $id)
    {
        $roles = array_map('strtolower', array_filter([
            $request->user()?->role,
            ...($request->user()?->role_names ?? []),
        ]));
        abort_unless(array_intersect($roles, ['admin', 'super_admin']), 403);

        $policy = DB::table('policies')->where('id', $id)->first();
        abort_if(!$policy, 404, 'Policy not found');
        abort_unless(($policy->status === null || (int) $policy->status === 0) && !$policy->verified_at, 422, 'Only draft policies can be deleted');

        DB::table('policies')->where('id', $id)->update(['deleted_at' => now()]);
        return response()->json(['message' => 'Draft policy deleted']);
    }

    public function clients(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 500), 1000));
        $search = trim((string) $request->query('search', ''));
        $savedDepartment = "COALESCE(department_id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$.department_id')), 'null'))";
        $savedProduct = "COALESCE(product_id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$.product_id')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(policy_data, '$.class_id')), 'null'))";
        $policyDepartment = "COALESCE(p.department_id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.department_id')), 'null'))";
        $policyProduct = "COALESCE(p.product_id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.product_id')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p.policy_data, '$.class_id')), 'null'))";
        $latestAssociatedPolicy = DB::table('policies')
            ->selectRaw('client_id, MAX(id) as latest_id')
            ->whereNull('deleted_at')
            ->whereRaw("$savedDepartment IS NOT NULL")
            ->whereRaw("$savedProduct IS NOT NULL")
            ->groupBy('client_id');

        return Client::query()
            ->select([
                'clients.id',
                'clients.c_name',
                'clients.code',
                'clients.c_phone',
                'clients.c_address',
                'clients.email',
                'ck.name_en as kyc_name_en',
                'ck.name_np as kyc_name_np',
                'hv.value_en as kyc_honour',
                DB::raw("$policyDepartment as department_id"),
                DB::raw("$policyProduct as product_id"),
                'd.name as department_name',
                'pr.product_name',
                'pr.product_code',
                DB::raw("(CASE WHEN $policyDepartment IS NOT NULL AND $policyProduct IS NOT NULL THEN 1000000000 ELSE 0 END + clients.id) as policy_sort"),
            ])
            ->leftJoinSub($latestAssociatedPolicy, 'lp', function ($join) {
                $join->on('lp.client_id', '=', 'clients.id');
            })
            ->leftJoin('policies as p', 'p.id', '=', 'lp.latest_id')
            ->leftJoin('client_kyc_details as ck', 'ck.client_id', '=', 'clients.id')
            ->leftJoin('lookup_values as hv', 'hv.id', '=', 'ck.honour_id')
            ->leftJoin('departments as d', 'd.id', '=', DB::raw($policyDepartment))
            ->leftJoin('products as pr', 'pr.id', '=', DB::raw($policyProduct))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';
                $query->whereRaw('LOWER(clients.c_name) like ?', [$like])
                    ->orWhereRaw('LOWER(clients.code) like ?', [$like])
                    ->orWhereRaw('LOWER(ck.name_en) like ?', [$like])
                    ->orWhereRaw('LOWER(clients.c_phone) like ?', [$like]);
            })
            ->orderByRaw("CASE WHEN $policyDepartment IS NOT NULL AND $policyProduct IS NOT NULL THEN 0 ELSE 1 END")
            ->orderByDesc('clients.id')
            ->paginate($perPage);
    }
}
