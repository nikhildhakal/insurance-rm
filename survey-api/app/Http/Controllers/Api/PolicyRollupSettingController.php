<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SetupHistory;
use App\Services\Rollup\FormFieldAnalyzer;
use App\Services\Rollup\PolicyRollupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Underwriting > Settings > Endorsement & Renewal (super admin). */
class PolicyRollupSettingController extends Controller
{
    public function __construct(private PolicyRollupService $rollup)
    {
    }

    public function classes(Request $request)
    {
        $data = $request->validate(['department_id' => 'required|integer|exists:departments,id']);
        $settings = DB::table('policy_rollup_settings')->whereIn('status', ['draft', 'published'])->get()->groupBy('product_id');

        return Product::where('department_id', $data['department_id'])->orderBy('product_name')
            ->get(['id', 'product_name'])
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->product_name,
                'status' => $settings->get($product->id)?->contains('status', 'draft') ? 'draft' : 'published',
            ]);
    }

    public function show(int $productId)
    {
        $product = Product::findOrFail($productId);
        $analysis = $this->rollup->analysis($productId);
        // The draft being edited wins over the published version.
        $setting = DB::table('policy_rollup_settings')->where('product_id', $productId)
            ->whereIn('status', ['draft', 'published'])->orderByDesc('version')->first();
        $saved = $setting
            ? DB::table('policy_rollup_field_rules')->where('setting_id', $setting->id)->get()
                ->keyBy(fn ($row) => "{$row->table_key}|{$row->field_key}")
            : collect();
        $labels = [];
        foreach ($analysis['fields'] as $info) {
            $labels[$info['field_key']] = trim($info['label']);
        }

        $fields = [];
        foreach ($analysis['fields'] as $id => $info) {
            if (!$info['numeric'] && !$saved->has($id) && !in_array($info['control'] ?? null, ['vehicle_registration', 'districts', 'address'], true)) {
                continue;
            }
            $fields[] = [
                'field_key' => $info['field_key'],
                'table_key' => $info['table_key'],
                'table_label' => $analysis['tables'][$info['table_key']]['label'] ?? null,
                'label' => $info['label'],
                'calculated' => $info['calculated'],
                'formula' => $info['calculated'] ? $this->readableFormula($info, $labels, $analysis) : null,
                'inputs' => FormFieldAnalyzer::references($info),
                'sum_insured' => $info['sum_insured'],
                'rule' => $saved->get($id)?->rule ?? $info['default_rule'],
                'show_on_expiry' => (bool) ($saved->get($id)?->show_on_expiry ?? $info['show_on_expiry']),
            ];
        }

        return [
            'product' => ['id' => $product->id, 'name' => $product->product_name],
            'version' => $setting?->version,
            'status' => $setting?->status === 'draft' ? 'draft' : 'published',
            'fields' => $fields,
            'sample_policies' => DB::table('policies')->where('product_id', $productId)->whereNull('deleted_at')
                ->whereNotNull('verified_at')->whereIn('policy_type', ['fresh_policy', 'renewal_policy'])
                ->orderByDesc('id')->limit(50)->get(['id', 'policy_number']),
        ];
    }

    public function save(Request $request, int $productId)
    {
        Product::findOrFail($productId);
        [$rules, $rows] = $this->validatedRules($request, $productId);
        $publish = $request->boolean('publish');

        $version = DB::transaction(function () use ($productId, $rows, $publish, $request) {
            $draftIds = DB::table('policy_rollup_settings')->where('product_id', $productId)->where('status', 'draft')->pluck('id');
            DB::table('policy_rollup_field_rules')->whereIn('setting_id', $draftIds)->delete();
            DB::table('policy_rollup_settings')->whereIn('id', $draftIds)->delete();
            $version = (int) DB::table('policy_rollup_settings')->where('product_id', $productId)->max('version') + 1;
            if ($publish) {
                DB::table('policy_rollup_settings')->where('product_id', $productId)->where('status', 'published')
                    ->update(['status' => 'archived', 'updated_at' => now()]);
            }
            $settingId = DB::table('policy_rollup_settings')->insertGetId([
                'product_id' => $productId, 'version' => $version, 'status' => $publish ? 'published' : 'draft',
                'published_by' => $publish ? $request->user()->id : null, 'published_at' => $publish ? now() : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('policy_rollup_field_rules')->insert(array_map(
                fn ($row, $index) => $row + ['setting_id' => $settingId, 'sort_order' => $index],
                $rows, array_keys($rows),
            ));

            return $version;
        });

        SetupHistory::create([
            'user_id' => $request->user()->id, 'module' => 'PolicyRollupSetting',
            'action' => $publish ? 'updated' : 'created', 'subject_type' => Product::class, 'subject_id' => $productId,
            'old_values' => null, 'new_values' => ['version' => $version, 'published' => $publish, 'rules' => $rules],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => $publish ? 'Rules published.' : 'Draft saved.', 'version' => $version]);
    }

    /** Shows what a renewal would produce with the (unsaved) rules on a real policy. */
    public function preview(Request $request, int $productId)
    {
        $data = $request->validate(['policy_id' => 'required|integer']);
        [$rules] = $this->validatedRules($request, $productId);
        $policy = DB::table('policies')->where('id', $data['policy_id'])->where('product_id', $productId)
            ->whereNull('deleted_at')->firstOrFail();
        $chain = $this->rollup->chain($policy);
        $base = PolicyRollupService::document($chain['base']);
        $changes = array_map(PolicyRollupService::document(...), $chain['changes']);
        $result = $this->rollup->calculator($productId, (int) $policy->department_id, $rules)
            ->combine($base['data'], $base, $changes);
        $analysis = $this->rollup->analysis($productId);

        $values = [];
        foreach ($analysis['fields'] as $id => $info) {
            if ($info['table_key'] !== '' || !in_array($rules[$id] ?? null, ['add_deduct', 'recalculate'], true)) {
                continue;
            }
            $key = $info['field_key'];
            $values[] = [
                'label' => trim($info['label']),
                'documents' => array_map(fn ($document) => $document['data'][$key] ?? null, array_merge([$base], $changes)),
                'renewal' => $result['data'][$key] ?? null,
            ];
        }

        return [
            'documents' => array_map(fn ($policy) => [
                'id' => $policy->id, 'type' => $policy->policy_type, 'document_no' => $policy->document_no,
            ], array_merge([$chain['base']], $chain['changes'])),
            'values' => $values,
            'warnings' => $result['warnings'],
        ];
    }

    /** @return array{0: array<string,string>, 1: array[]} rules by field id, rows to store */
    private function validatedRules(Request $request, int $productId): array
    {
        $data = $request->validate([
            'rules' => 'required|array',
            'rules.*.field_key' => 'required|string|max:191',
            'rules.*.table_key' => 'nullable|string|max:191',
            'rules.*.rule' => ['required', Rule::in(FormFieldAnalyzer::RULES)],
            'rules.*.show_on_expiry' => 'nullable|boolean',
        ]);
        $analysis = $this->rollup->analysis($productId);
        // Fields not sent keep their proposed rule, so a published set always covers the form.
        $rows = [];
        foreach ($analysis['fields'] as $id => $info) {
            $rows[$id] = [
                'table_key' => $info['table_key'], 'field_key' => $info['field_key'],
                'rule' => $info['default_rule'], 'show_on_expiry' => $info['show_on_expiry'],
            ];
        }
        foreach ($data['rules'] as $row) {
            $id = ($row['table_key'] ?? '') . '|' . $row['field_key'];
            $info = $analysis['fields'][$id] ?? null;
            if (!$info) {
                throw ValidationException::withMessages(['rules' => "Field {$row['field_key']} is not in this class form."]);
            }
            if (($row['rule'] === 'recalculate') !== $info['calculated']) {
                throw ValidationException::withMessages(['rules' => "'{$info['label']}': only calculated fields use Recalculate."]);
            }
            $rows[$id]['rule'] = $row['rule'];
            $rows[$id]['show_on_expiry'] = $info['table_key'] === '' && !empty($row['show_on_expiry']);
        }

        return [array_map(fn ($row) => $row['rule'], $rows), array_values($rows)];
    }

    private function readableFormula(array $info, array $labels, array $analysis): string
    {
        if ($info['table_total']) {
            return 'Total of table column "' . trim($analysis['fields'][implode('|', $info['table_total'])]['label']) . '"';
        }
        if ($info['derived_from']) {
            return implode(' + ', array_map(fn ($key) => $labels[$key] ?? $key, $info['derived_from']));
        }

        return preg_replace_callback('/@([A-Za-z_][A-Za-z0-9_]*)/', fn ($match) => '[' . ($labels[$match[1]]
            ?? trim(str_replace('_', ' ', preg_replace('/^settings_|_\d{6,}/', '', $match[1])))) . ']', (string) $info['formula']);
    }
}
