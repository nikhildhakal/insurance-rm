<?php

namespace App\Services\Rollup;

use App\Models\DepartmentLookupSetting;
use App\Models\Policy;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Database side of the roll-up: published rules, department settings and policy chains. */
class PolicyRollupService
{
    private array $analyses = [];
    private array $settings = [];
    private array $published = [];
    private ?bool $installed = null;

    public function analysis(int $productId): array
    {
        return $this->analyses[$productId]
            ??= FormFieldAnalyzer::analyze(Product::find($productId)?->policy_form_fields ?? []);
    }

    /** @return array<string, float> "settings_<key>" => value */
    public function settings(int $departmentId): array
    {
        return $this->settings[$departmentId] ??= DepartmentLookupSetting::query()
            ->where('department_id', $departmentId)
            ->get(['key', 'value'])
            ->mapWithKeys(fn ($setting) => ["settings_{$setting->key}" => (float) $setting->value])
            ->all();
    }

    /**
     * Active rules: the proposed defaults (version 0), overridden by the latest published set.
     * Null only when the class has no form to work with.
     *
     * @return array{version:int, rules:array<string,string>, show:string[]}|null
     */
    public function published(int $productId): ?array
    {
        if (array_key_exists($productId, $this->published)) {
            return $this->published[$productId];
        }
        $analysis = $this->analysis($productId);
        if (!$analysis['fields']) {
            return $this->published[$productId] = null;
        }
        $rules = PolicyRollupCalculator::defaultRules($analysis);
        $show = array_map(fn ($info) => $info['show_on_expiry'], $analysis['fields']);

        $this->installed ??= Schema::hasTable('policy_rollup_settings');
        $setting = $this->installed ? DB::table('policy_rollup_settings')
            ->where('product_id', $productId)->where('status', 'published')
            ->orderByDesc('version')->first() : null;
        if ($setting) {
            foreach (DB::table('policy_rollup_field_rules')->where('setting_id', $setting->id)->get() as $row) {
                $id = "{$row->table_key}|{$row->field_key}";
                // Fields since removed from the form, or changed to or from calculated, keep the default.
                if (isset($rules[$id]) && ($row->rule === 'recalculate') === $analysis['fields'][$id]['calculated']) {
                    $rules[$id] = $row->rule;
                    $show[$id] = (bool) $row->show_on_expiry;
                }
            }
        }

        return $this->published[$productId] = [
            'version' => (int) ($setting->version ?? 0),
            'rules' => $rules,
            'show' => array_values(array_map(
                fn ($id) => $analysis['fields'][$id]['field_key'],
                array_keys(array_filter($show)),
            )),
        ];
    }

    public function calculator(int $productId, int $departmentId, ?array $rules = null): PolicyRollupCalculator
    {
        $analysis = $this->analysis($productId);

        return new PolicyRollupCalculator(
            $analysis,
            $rules ?? $this->published($productId)['rules'] ?? PolicyRollupCalculator::defaultRules($analysis),
            $this->settings($departmentId),
        );
    }

    /**
     * The policy's own chain: its fresh/renewal document plus the approved additional and
     * refund endorsements under it. A later renewal starts a new chain.
     *
     * @return array{base: object, changes: object[]}
     */
    public function chain(object $source): array
    {
        $base = $source;
        $visited = [];
        while (!in_array($base->policy_type, [null, '', Policy::POLICY_TYPE_FRESH, Policy::POLICY_TYPE_RENEWAL], true)
            && $base->parent_policy_id && !isset($visited[$base->id])) {
            $visited[$base->id] = true;
            $parent = DB::table('policies')->whereNull('deleted_at')->where('id', $base->parent_policy_id)->first();
            if (!$parent) {
                break;
            }
            $base = $parent;
        }

        $changes = [];
        $parentIds = [$base->id];
        $seen = [$base->id => true];
        while ($parentIds) {
            $children = DB::table('policies')->whereIn('parent_policy_id', $parentIds)->whereNull('deleted_at')->get();
            $parentIds = [];
            foreach ($children as $child) {
                if (isset($seen[$child->id]) || $child->policy_type === Policy::POLICY_TYPE_RENEWAL) {
                    continue;
                }
                $seen[$child->id] = true;
                $parentIds[] = $child->id;
                if ($child->verified_at && in_array($child->policy_type, [
                    Policy::POLICY_TYPE_ADDITIONAL, Policy::POLICY_TYPE_REFUND,
                ], true)) {
                    $changes[$child->id] = $child;
                }
            }
        }
        ksort($changes);

        return ['base' => $base, 'changes' => array_values($changes)];
    }

    /** @return array{policy_id:int, sign:int, data:array} */
    public static function document(object $policy): array
    {
        return [
            'policy_id' => (int) $policy->id,
            'sign' => $policy->policy_type === Policy::POLICY_TYPE_REFUND ? -1 : 1,
            'data' => json_decode($policy->policy_data ?: '{}', true) ?: [],
        ];
    }

    /**
     * Net policy data for a renewal (or ownership transfer) built from the source's chain.
     * Returns null when the class has no published rules: the caller keeps the source data.
     *
     * @return array{data: array, trace: array, warnings: string[], version: int}|null
     */
    public function rollUp(object $source): ?array
    {
        $published = $this->published((int) $source->product_id);
        if (!$published) {
            return null;
        }
        $chain = $this->chain($source);
        $sourceData = self::document($source)['data'];
        // An endorsement only holds the change, so Keep fields must come from the full document.
        $template = in_array($source->policy_type, [Policy::POLICY_TYPE_ADDITIONAL, Policy::POLICY_TYPE_REFUND], true)
            ? self::document($chain['base'])['data']
            : $sourceData;

        $result = $this->calculator((int) $source->product_id, (int) $source->department_id, $published['rules'])
            ->combine($template, self::document($chain['base']), array_map(self::document(...), $chain['changes']));

        return $result + ['version' => $published['version']];
    }

    public function storeTrace(int $policyId, int $version, array $trace): void
    {
        if ($trace && Schema::hasTable('policy_rollup_traces')) {
            DB::table('policy_rollup_traces')->insert(array_map(
                fn ($row) => $row + ['policy_id' => $policyId, 'setting_version' => $version, 'created_at' => now()],
                $trace,
            ));
        }
    }
}
