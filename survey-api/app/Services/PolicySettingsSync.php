<?php

namespace App\Services;

use App\Http\Controllers\Api\PolicyController;
use App\Models\Department;
use App\Models\DepartmentLookupSetting;
use App\Models\LookupType;
use App\Models\LookupValue;
use App\Models\PolicyFormulaRule;
use App\Models\PolicyRateRule;
use App\Models\PolicyWarrantyTemplate;
use App\Models\Product;
use App\Support\SyncKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Export/import of all underwriting settings, matched by immutable sync_key
 * (never by id or name). Merge never deletes; replace also prunes rows missing
 * from the file, unless something else still references them.
 */
class PolicySettingsSync
{
    private const SKIP = ['id', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'enabled_disabled_by'];
    private const OWNED = [
        'policy_rate_rules', 'policy_formula_rules', 'policy_product_formula_settings',
        'policy_warranty_templates', 'department_lookup_settings', 'policy_warranty_template_endorsement_numbers',
    ];
    private const PIVOT = 'policy_warranty_template_endorsement_numbers';

    /** Tabs of Underwriting > Settings stored in plain tables, matched by natural keys (refs exported as *_key). */
    private const SIMPLE = [
        'fiscal_years' => ['match' => ['fiscal_year'], 'refs' => []],
        'quarters' => ['match' => ['fiscal_year_id', 'quarter'], 'refs' => ['fiscal_year_id' => ['fiscal_years', 'fiscal_year']], 'prune' => true],
        'currencies' => ['match' => ['code'], 'refs' => []],
        'currency_exchange_rates' => ['match' => ['currency_id'], 'refs' => ['currency_id' => ['currencies', 'code']]],
        'endorsement_numbers' => ['match' => ['code'], 'refs' => []],
        'numbering_settings' => ['match' => ['type'], 'refs' => []],
        'branches' => ['match' => ['branch_code'], 'refs' => []],
        'classwise_vat_settings' => ['match' => ['fiscal_year', 'department_id', 'product_id'], 'prune' => true,
            'refs' => ['department_id' => ['departments', 'sync_key'], 'product_id' => ['products', 'sync_key']]],
        'commission_tds_settings' => ['match' => ['fiscal_year', 'department_id', 'agency_type'], 'prune' => true,
            'refs' => ['department_id' => ['departments', 'sync_key']]],
        'branch_product_sum_insured_limits' => ['match' => ['branch_id', 'product_id', 'fiscal_year_id'], 'prune' => true,
            'refs' => ['branch_id' => ['branches', 'branch_code'], 'product_id' => ['products', 'sync_key'], 'fiscal_year_id' => ['fiscal_years', 'fiscal_year']]],
    ];
    /** Import order: independent setup first, then lookups, departments/products + their settings, then per-class tabs. */
    private const PRE = ['fiscal_years', 'quarters', 'currencies', 'currency_exchange_rates', 'endorsement_numbers', 'numbering_settings', 'branches'];
    private const POST = ['classwise_vat_settings', 'commission_tds_settings', 'branch_product_sum_insured_limits'];

    private array $maps = [];
    private array $r = [];
    private array $keep = [];
    private array $refs = [];
    private array $prod = [];

    private function cols(string $table, array $skip = []): array
    {
        return array_values(array_diff(Schema::getColumnListing($table), self::SKIP, $skip));
    }

    private function row(Model $m, array $skip = []): array
    {
        return Arr::only($m->toArray(), $this->cols($m->getTable(), $skip));
    }

    private function refName(string $col): string
    {
        return preg_replace('/_id$/', '_key', $col);
    }

    /** id => key (export) or key => id (import) for a referenced table; cached per run. */
    private function refMap(string $table, string $col, bool $flip): array
    {
        $k = "$table.$col." . (int) $flip;
        return $this->maps[$k] ??= ($flip ? DB::table($table)->pluck('id', $col) : DB::table($table)->pluck($col, 'id'))->all();
    }

    private function simpleExport(string $name): array
    {
        $c = self::SIMPLE[$name];
        $q = DB::table($name);
        if (Schema::hasColumn($name, 'deleted_at')) $q->whereNull('deleted_at');
        $dead = isset($c['refs']['product_id']) ? Product::onlyTrashed()->pluck('id')->flip() : collect();
        return $q->orderBy('id')->get()->reject(fn ($row) => $dead->has($row->product_id ?? 0))->map(function ($row) use ($c) {
            $o = [];
            foreach ((array) $row as $k => $v) {
                if (in_array($k, self::SKIP, true)) continue;
                if (isset($c['refs'][$k])) {
                    $o[$this->refName($k)] = $v === null ? null : ($this->refMap($c['refs'][$k][0], $c['refs'][$k][1], false)[$v] ?? null);
                } else {
                    $o[$k] = $v;
                }
            }
            return $o;
        })->all();
    }

    private function simpleImport(string $name, array $rows): void
    {
        $c = self::SIMPLE[$name];
        $cols = Schema::getColumnListing($name);
        $stamps = [in_array('created_at', $cols), in_array('updated_at', $cols)];
        $byName = [];
        foreach ($c['refs'] as $col => $_) $byName[$this->refName($col)] = $col;

        foreach ($rows as $x) {
            $vals = [];
            $bad = null;
            foreach ($x as $k => $v) {
                if (isset($byName[$k])) {
                    $col = $byName[$k];
                    $id = $v === null ? null : ($this->refMap($c['refs'][$col][0], $c['refs'][$col][1], true)[$v] ?? false);
                    if ($id === false) { $bad = "$k=$v not found"; break; }
                    $vals[$col] = $id;
                } elseif (in_array($k, $cols, true) && !in_array($k, self::SKIP, true)) {
                    $vals[$k] = $v;
                }
            }
            $label = implode('/', array_map(fn ($m) => (string) ($x[$this->refName($m)] ?? $x[$m] ?? '?'), $c['match']));
            if ($bad) { $this->block($name, "$label: $bad"); continue; }

            $q = DB::table($name);
            foreach (Arr::only($vals, $c['match']) as $col => $v) $v === null ? $q->whereNull($col) : $q->where($col, $v);
            $ex = $q->first();
            try {
                if ($ex) {
                    $diff = array_filter($vals, fn ($v, $k) => !($ex->$k === $v || (is_scalar($ex->$k) && is_scalar($v) && (string) $ex->$k === (string) $v)), ARRAY_FILTER_USE_BOTH);
                    if ($diff) {
                        DB::table($name)->where('id', $ex->id)->update($diff + ($stamps[1] ? ['updated_at' => now()] : []));
                        $this->bump($name, 'updated');
                    } else {
                        $this->bump($name, 'unchanged');
                    }
                    $this->keep[$name][] = $ex->id;
                } else {
                    $this->keep[$name][] = DB::transaction(fn () => DB::table($name)->insertGetId($vals + ($stamps[0] ? ['created_at' => now()] : []) + ($stamps[1] ? ['updated_at' => now()] : [])));
                    $this->bump($name, 'created');
                }
            } catch (QueryException $e) {
                $this->block($name, $label . ': ' . Str::limit($e->errorInfo[2] ?? $e->getMessage(), 140));
            }
        }
    }

    private function ensureKeys(): void
    {
        foreach ([Department::query(), Product::withTrashed(), PolicyRateRule::query(), PolicyWarrantyTemplate::query(), LookupValue::query()] as $q) {
            $q->whereNull('sync_key')->each(fn ($m) => DB::table($m->getTable())->where('id', $m->id)->update(['sync_key' => SyncKey::random()]));
        }
    }

    public function export(): array
    {
        $this->ensureKeys();
        $this->maps = [];
        $dKey = Department::pluck('sync_key', 'id');
        $pKey = Product::withTrashed()->pluck('sync_key', 'id');
        $links = DB::table(self::PIVOT . ' as l')->join('endorsement_numbers as e', 'e.id', '=', 'l.endorsement_number_id')
            ->get(['l.policy_warranty_template_id as t', 'e.code'])->groupBy('t');
        $live = Product::pluck('id');
        $scoped = fn ($m, $extra = null) => ['product_key' => $pKey[$m->product_id] ?? null] + $this->row($m, ['department_id', 'product_id']) + (is_array($extra) ? $extra : []);

        return [
            'meta' => [
                'format' => 2,
                'exported_at' => now()->toIso8601String(),
                'import_order' => [...self::PRE, 'lookups', 'departments', 'products', 'rate_rules', 'formula_rules', 'templates', 'department_settings', ...self::POST],
            ],
            ...collect(self::PRE)->mapWithKeys(fn ($n) => [$n => $this->simpleExport($n)])->all(),
            'lookups' => LookupType::with('values')->orderBy('code')->get()->map(fn ($t) => $this->row($t) + [
                'values' => $t->values->sortBy('sort_order')->map(fn ($v) => $this->row($v, ['lookup_type_id']))->values()->all(),
            ])->all(),
            'departments' => Department::orderBy('id')->get()->map(fn ($d) => $this->row($d))->all(),
            'products' => Product::orderBy('id')->get()->map(fn ($p) => ['department_key' => $dKey[$p->department_id] ?? null] + $this->row($p, ['department_id']))->all(),
            'rate_rules' => PolicyRateRule::whereIn('product_id', $live)->orderBy('product_id')->orderBy('sort_order')->orderBy('id')->get()->map($scoped)->all(),
            'formula_rules' => PolicyFormulaRule::whereIn('product_id', $live)->orderBy('product_id')->orderBy('sort_order')->orderBy('id')->get()->map($scoped)->all(),
            'templates' => PolicyWarrantyTemplate::whereIn('product_id', $live)->orderBy('product_id')->orderBy('id')->get()
                ->map(fn ($t) => $scoped($t, ['endorsement_codes' => ($links[$t->id] ?? collect())->pluck('code')->all()]))->all(),
            'department_settings' => DepartmentLookupSetting::orderBy('department_id')->orderBy('key')->get()
                ->map(fn ($s) => ['department_key' => $dKey[$s->department_id] ?? null] + $this->row($s, ['department_id']))->all(),
            ...collect(self::POST)->mapWithKeys(fn ($n) => [$n => $this->simpleExport($n)])->all(),
        ];
    }

    /** @return array<string,array> per-section counts: created/updated/unchanged/pruned/blocked[] */
    public function import(array $p, string $mode, bool $dry, ?int $userId = null): array
    {
        if (($p['meta']['format'] ?? 1) < 2) {
            throw new \InvalidArgumentException('Unsupported settings file. Re-export it from the updated server (format 2).');
        }
        // One import at a time (previews included): concurrent transactions on the same unique keys deadlock.
        return Cache::lock('policy-settings-import', 300)->block(60, function () use ($p, $mode, $dry, $userId) {
            $this->r = $this->keep = $this->prod = $this->maps = [];
            DB::beginTransaction();
            try {
                $this->apply($p, $mode === 'replace', $userId);
                $dry ? DB::rollBack() : DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
            return $this->r;
        });
    }

    private function bump(string $s, string $k): void
    {
        $this->r[$s] ??= ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'pruned' => 0, 'blocked' => []];
        $this->r[$s][$k]++;
    }

    private function block(string $s, string $msg): void
    {
        $this->bump($s, 'pruned');
        $this->r[$s]['pruned']--;
        $this->r[$s]['blocked'][] = $msg;
    }

    private function upsert(string $s, ?Model $existing, string $class, array $attrs, string $label): ?Model
    {
        $m = $existing ?? new $class;
        $m->forceFill($attrs);
        $new = !$m->exists;
        if (!$new && !$m->isDirty()) {
            $this->bump($s, 'unchanged');
        } else {
            try {
                DB::transaction(fn () => $m->save());
                $this->bump($s, $new ? 'created' : 'updated');
            } catch (QueryException $e) {
                $this->block($s, $label . ': ' . Str::limit($e->errorInfo[2] ?? $e->getMessage(), 140));
            }
        }
        if ($m->exists) $this->keep[$s][] = $m->id;
        return $m->exists ? $m : null;
    }

    private function find(string $class, ?string $key, array $natural = []): ?Model
    {
        $q = fn () => method_exists($class, 'withTrashed') ? $class::withTrashed() : $class::query();
        return ($key ? $q()->where('sync_key', $key)->first() : null)
            ?? ($natural ? $q()->whereNull('sync_key')->where($natural)->first() : null);
    }

    private function productOf(?string $key): ?Product
    {
        return $key ? ($this->prod[$key] ??= Product::withTrashed()->where('sync_key', $key)->first()) : null;
    }

    private function apply(array $p, bool $replace, ?int $uid): void
    {
        foreach (self::PRE as $n) $this->simpleImport($n, $p[$n] ?? []);

        $typeIds = [];
        foreach ($p['lookups'] ?? [] as $x) {
            $type = LookupType::updateOrCreate(['code' => $x['code']], Arr::only($x, $this->cols('lookup_types', ['code'])));
            $this->bump('lookups', $type->wasRecentlyCreated ? 'created' : ($type->wasChanged() ? 'updated' : 'unchanged'));
            $typeIds[] = $type->id;
            foreach ($x['values'] ?? [] as $v) {
                $this->upsert('lookup_values',
                    $this->find(LookupValue::class, $v['sync_key'] ?? null, ['lookup_type_id' => $type->id, 'value_en' => $v['value_en']]),
                    LookupValue::class, Arr::only($v, $this->cols('lookup_values', ['lookup_type_id'])) + ['lookup_type_id' => $type->id], $v['value_en']);
            }
        }

        $touched = [];
        $deptIds = [];
        foreach ($p['departments'] ?? [] as $x) {
            $m = $this->upsert('departments', $this->find(Department::class, $x['sync_key'] ?? null, ['name' => $x['name']]),
                Department::class, Arr::only($x, $this->cols('departments')), $x['name']);
            if ($m) $deptIds[$m->sync_key] = $m->id;
        }

        foreach ($p['products'] ?? [] as $x) {
            $did = $deptIds[$x['department_key'] ?? ''] ?? Department::where('sync_key', $x['department_key'] ?? '')->value('id');
            $label = $x['product_name'] ?? '?';
            if (!$did) { $this->block('products', "$label: department missing/blocked"); continue; }
            $m = $this->upsert('products',
                $this->find(Product::class, $x['sync_key'] ?? null, ['department_id' => $did, 'product_name' => $label]),
                Product::class, Arr::only($x, $this->cols('products', ['department_id'])) + ['department_id' => $did, 'deleted_at' => null], $label);
            if ($m) { $this->prod[$m->sync_key] = $m; $touched[$m->id] = $did; }
        }

        foreach ($p['rate_rules'] ?? [] as $x) {
            if (!($pr = $this->productOf($x['product_key'] ?? null))) { $this->block('rate_rules', ($x['field_key'] ?? '?') . ': product missing'); continue; }
            $this->upsert('rate_rules', $this->find(PolicyRateRule::class, $x['sync_key'] ?? null), PolicyRateRule::class,
                Arr::only($x, $this->cols('policy_rate_rules', ['department_id', 'product_id'])) + ['department_id' => $pr->department_id, 'product_id' => $pr->id], $x['field_key'] ?? '?');
        }

        foreach ($p['formula_rules'] ?? [] as $x) {
            if (!($pr = $this->productOf($x['product_key'] ?? null))) { $this->block('formula_rules', ($x['field_key'] ?? '?') . ': product missing'); continue; }
            $this->upsert('formula_rules', PolicyFormulaRule::where(['product_id' => $pr->id, 'field_key' => $x['field_key']])->first(), PolicyFormulaRule::class,
                Arr::only($x, $this->cols('policy_formula_rules', ['department_id', 'product_id'])) + ['department_id' => $pr->department_id, 'product_id' => $pr->id], $x['field_key']);
        }

        foreach ($p['templates'] ?? [] as $x) {
            if (!($pr = $this->productOf($x['product_key'] ?? null))) { $this->block('templates', ($x['label'] ?? '?') . ': product missing'); continue; }
            $ex = $this->find(PolicyWarrantyTemplate::class, $x['sync_key'] ?? null, ['product_id' => $pr->id, 'field_key' => $x['field_key'], 'label' => $x['label']] + (isset($x['language']) ? ['language' => $x['language']] : []));
            $m = $this->upsert('templates', $ex, PolicyWarrantyTemplate::class,
                Arr::only($x, $this->cols('policy_warranty_templates', ['department_id', 'product_id'])) + ['department_id' => $pr->department_id, 'product_id' => $pr->id] + ($ex ? [] : ['created_by' => $uid]), $x['label']);
            if ($m && array_key_exists('endorsement_codes', $x)) {
                DB::table(self::PIVOT)->where('policy_warranty_template_id', $m->id)->delete();
                foreach (DB::table('endorsement_numbers')->whereIn('code', $x['endorsement_codes'] ?? [])->pluck('id') as $eid) {
                    DB::table(self::PIVOT)->insert(['policy_warranty_template_id' => $m->id, 'endorsement_number_id' => $eid]);
                }
            }
        }

        foreach ($p['department_settings'] ?? [] as $x) {
            $did = $deptIds[$x['department_key'] ?? ''] ?? Department::where('sync_key', $x['department_key'] ?? '')->value('id');
            if (!$did) { $this->block('department_settings', ($x['key'] ?? '?') . ': department missing'); continue; }
            $ex = DepartmentLookupSetting::where(['department_id' => $did, 'key' => $x['key']])->first();
            $this->upsert('department_settings', $ex, DepartmentLookupSetting::class,
                Arr::only($x, $this->cols('department_lookup_settings', ['department_id'])) + ['department_id' => $did] + ($ex ? [] : ['updated_by' => $uid]), $x['key']);
        }

        foreach (self::POST as $n) $this->simpleImport($n, $p[$n] ?? []);

        if ($replace) {
            foreach (array_merge(self::PRE, self::POST) as $n) {
                if (!empty(self::SIMPLE[$n]['prune']) && empty($this->r[$n]['blocked'])) {
                    $this->bump($n, 'pruned');
                    $this->r[$n]['pruned'] = DB::table($n)->whereNotIn('id', $this->keep[$n] ?? [])->delete();
                }
            }
            $this->prune('templates', PolicyWarrantyTemplate::query());
            $this->prune('rate_rules', PolicyRateRule::query());
            $this->prune('formula_rules', PolicyFormulaRule::query());
            $this->prune('department_settings', DepartmentLookupSetting::query());
            $this->prune('lookup_values', LookupValue::whereIn('lookup_type_id', $typeIds));
            if (empty($this->r['products']['blocked'])) $this->prune('products', Product::withTrashed());
            if (empty($this->r['departments']['blocked'])) $this->prune('departments', Department::query());
        }

        $ctl = app(PolicyController::class);
        foreach ($touched as $pid => $did) {
            $ctl->syncProductFormulaSetting($did, $pid, $uid);
        }
    }

    private function prune(string $s, $query): void
    {
        foreach ($query->whereNotIn('id', $this->keep[$s] ?? [])->get() as $m) {
            if ($this->referenced($m->getTable(), $m->id)) {
                $this->block($s, "#{$m->id} not in file but still in use (kept)");
                continue;
            }
            method_exists($m, 'forceDelete') ? $m->forceDelete() : $m->delete();
            $this->bump($s, 'pruned');
        }
    }

    /** True if any non-settings table holds a foreign key to this row (policies, clients, VAT, limits...). */
    private function referenced(string $table, int $id): bool
    {
        $this->refs[$table] ??= DB::table('information_schema.key_column_usage')
            ->whereRaw('table_schema = database()')->where('referenced_table_name', $table)->whereNotIn('table_name', self::OWNED)
            ->get(['table_name as t', 'column_name as c']);
        foreach ($this->refs[$table] as $ref) {
            if (DB::table($ref->t)->where($ref->c, $id)->exists()) return true;
        }
        return false;
    }
}
