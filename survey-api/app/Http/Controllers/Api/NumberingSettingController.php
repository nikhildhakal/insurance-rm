<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\NumberingSetting;
use App\Models\NumberingSequence;
use App\Models\Branch;
use App\Models\Department;
use App\Models\FiscalYear;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class NumberingSettingController extends Controller
{
    public function index()
    {
        $defaults = ['policy' => ['client_id', 'branch_code', 'department_code', 'class_code', 'policy_type_code', 'sequence', 'fiscal_year'], 'document' => ['department_code', 'class_code', 'document_type_code', 'branch_code', 'sequence', 'fiscal_year']];
        return collect(['policy', 'document'])->map(fn ($type) => NumberingSetting::firstOrCreate(['type' => $type], ['components' => $defaults[$type], 'codes' => [], 'separator' => '/', 'sequence_length' => 6])->fresh())->values();
    }
    public function update(Request $request, string $type)
    {
        abort_unless(in_array($type, ['policy', 'document'], true), 404);
        $data = $request->validate([
            'components' => 'required|array',
            'components.*' => 'string|in:client_id,document_type_code,branch_code,department_code,class_code,policy_type_code,sequence,fiscal_year,policy_number',
            'codes' => 'nullable|array',
            'codes.*' => 'nullable|string|max:30',
            'formats' => 'nullable|array',
            'formats.inward_facultative' => 'nullable|array',
            'formats.inward_facultative.components' => [
                'required_with:formats.inward_facultative',
                'array',
                'min:1',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && (!in_array('sequence', $value, true) || !in_array('document_type_code', $value, true))) {
                        $fail('The inward facultative format must include the document type code and auto number components.');
                    }
                },
            ],
            'formats.inward_facultative.components.*' => 'string|in:client_id,document_type_code,branch_code,department_code,class_code,policy_type_code,sequence,fiscal_year,policy_number',
            'formats.inward_facultative.separator' => 'required_with:formats.inward_facultative|string|in:-,/,none',
            'formats.inward_facultative.sequence_length' => 'required_with:formats.inward_facultative|integer|min:1|max:12',
            'separator' => 'required|string|in:-,/,none',
            'sequence_length' => 'required|integer|min:1|max:12',
        ]);
        return response()->json(NumberingSetting::updateOrCreate(['type' => $type], $data));
    }

    public function preview(Request $request)
    {
        $data = $request->validate(['type' => 'nullable|in:policy,document', 'policy_type' => 'nullable|in:fresh_policy,renewal_policy,endorsement', 'document_type' => 'nullable|in:draft,debit_note,inward_facultative', 'inward_document_type' => 'nullable|in:51,52,53,54,55,56', 'department_id' => 'required|exists:departments,id', 'product_id' => 'nullable|exists:products,id', 'branch_id' => 'nullable|exists:branches,id', 'fiscal_year_id' => 'nullable|exists:fiscal_years,id', 'client_id' => 'nullable|exists:clients,id']);
        $type = $data['type'] ?? 'policy';
        $setting = NumberingSetting::firstOrCreate(['type' => $type], ['components' => $type === 'document' ? ['department_code', 'class_code', 'document_type_code', 'branch_code', 'sequence', 'fiscal_year'] : ['client_id', 'branch_code', 'department_code', 'class_code', 'policy_type_code', 'sequence', 'fiscal_year'], 'codes' => [], 'separator' => '/', 'sequence_length' => 6]);
        $documentType = $type === 'document' ? ($data['document_type'] ?? 'draft') : 'draft';
        $sequenceKey = $type === 'document' ? 'document:' . $documentType . ':' : 'policy:';
        $sequence = !empty($data['fiscal_year_id']) ? (int) NumberingSequence::where('key', $sequenceKey . $data['department_id'] . ':' . ($data['product_id'] ?? 0) . ':' . $data['fiscal_year_id'])->value('current_value') + 1 : null;
        $policyType = $data['policy_type'] ?? 'fresh_policy';
        $policyTypeLabels = ['fresh_policy' => 'Fresh Policy', 'renewal_policy' => 'Renewal Policy', 'endorsement' => 'Endorsement'];
        $lookupCode = DB::table('lookup_types as lt')->join('lookup_values as lv', 'lv.lookup_type_id', '=', 'lt.id')->where('lt.code', 'policy_type_code')->where('lv.value_en', $policyTypeLabels[$policyType])->where('lv.is_active', true)->value('lv.code');
        $inwardCodeKeys = ['51' => 'inward_fresh', '52' => 'inward_renewal', '53' => 'inward_additional', '54' => 'inward_nill', '55' => 'inward_refund', '56' => 'inward_cancellation'];
        $documentCodeKey = $documentType === 'inward_facultative'
            ? ($inwardCodeKeys[$data['inward_document_type'] ?? ''] ?? 'inward_facultative')
            : $documentType;
        $defaultDocumentCodes = [
            'draft' => 'DRAFT', 'debit_note' => 'DRNOTE', 'inward_facultative' => 'IF',
            'inward_fresh' => '51', 'inward_renewal' => '52', 'inward_additional' => '53',
            'inward_nill' => '54', 'inward_refund' => '55', 'inward_cancellation' => '56',
        ];
        $documentFormat = $type === 'document' && $documentType === 'inward_facultative'
            ? (($setting->formats ?? [])['inward_facultative'] ?? [])
            : [];
        $components = $documentFormat['components'] ?? ($setting->components ?: []);
        $separator = $documentFormat['separator'] ?? $setting->separator;
        $sequenceLength = $documentFormat['sequence_length'] ?? $setting->sequence_length;
        $values = [
            'client_id' => $data['client_id'] ?? null,
            'branch_code' => !empty($data['branch_id']) ? Branch::find($data['branch_id'])?->branch_code : null,
            'department_code' => Department::find($data['department_id'])?->code,
            'class_code' => !empty($data['product_id']) ? Product::find($data['product_id'])?->short_form : null,
            'policy_type_code' => $lookupCode ?: ($setting->codes[$policyType] ?? ['fresh_policy' => '01', 'renewal_policy' => '02', 'endorsement' => '03'][$policyType]),
            'document_type_code' => $setting->codes[$documentCodeKey] ?? $defaultDocumentCodes[$documentCodeKey],
            'policy_number' => $data['policy_number'] ?? null,
            'sequence' => $sequence === null ? null : str_pad((string) $sequence, $sequenceLength, '0', STR_PAD_LEFT),
            'fiscal_year' => !empty($data['fiscal_year_id']) ? FiscalYear::find($data['fiscal_year_id'])?->fiscal_year : null,
        ];
        $parts = collect($components)->map(fn ($key) => $values[$key] ?? null)->filter(fn ($value) => $value !== null && $value !== '')->values()->all();
        $number = implode($separator === 'none' ? '' : $separator, $parts);
        return response()->json([$type === 'document' ? 'document_no' : 'policy_number' => $number]);
    }
}
