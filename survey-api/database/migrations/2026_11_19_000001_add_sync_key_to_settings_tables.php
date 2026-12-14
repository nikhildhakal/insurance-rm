<?php

use App\Support\SyncKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['departments', 'products', 'policy_rate_rules', 'policy_warranty_templates', 'lookup_values'];

    public function up(): void
    {
        foreach ($this->tables as $t) {
            if (!Schema::hasColumn($t, 'sync_key')) {
                Schema::table($t, fn (Blueprint $b) => $b->uuid('sync_key')->nullable()->unique());
            }
        }

        $seen = [];
        $make = function (string $name, int $id) use (&$seen) {
            $k = SyncKey::from($name);
            if (isset($seen[$k])) {
                $k = SyncKey::from($name . '|#' . $id);
            }
            return $seen[$k] = $k;
        };
        $set = fn (string $t, int $id, string $k) => DB::table($t)->where('id', $id)->update(['sync_key' => $k]);

        $dKey = [];
        foreach (DB::table('departments')->get() as $d) {
            $k = $d->sync_key ?: $make('dept|' . ($d->code ?: $d->name), $d->id);
            $dKey[$d->id] = $k;
            if (!$d->sync_key) $set('departments', $d->id, $k);
        }

        $pKey = [];
        foreach (DB::table('products')->get() as $p) {
            $k = $p->sync_key ?: $make('prod|' . ($dKey[$p->department_id] ?? '') . '|' . ($p->product_code ?: $p->product_name), $p->id);
            $pKey[$p->id] = $k;
            if (!$p->sync_key) $set('products', $p->id, $k);
        }

        foreach (DB::table('policy_rate_rules')->whereNull('sync_key')->get() as $r) {
            $k = isset($pKey[$r->product_id])
                ? $make("rate|{$pKey[$r->product_id]}|{$r->field_key}|{$r->row_type}|{$r->group_key}|{$r->risk_description}", $r->id)
                : SyncKey::random();
            $set('policy_rate_rules', $r->id, $k);
        }

        foreach (DB::table('policy_warranty_templates')->whereNull('sync_key')->get() as $r) {
            $k = isset($pKey[$r->product_id])
                ? $make("tpl|{$pKey[$r->product_id]}|{$r->field_key}|{$r->label}", $r->id)
                : SyncKey::random();
            $set('policy_warranty_templates', $r->id, $k);
        }

        $types = DB::table('lookup_types')->pluck('code', 'id');
        foreach (DB::table('lookup_values')->whereNull('sync_key')->get() as $r) {
            $set('lookup_values', $r->id, $make('lv|' . ($types[$r->lookup_type_id] ?? '') . '|' . ($r->code ?: $r->value_en), $r->id));
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $t) {
            if (Schema::hasColumn($t, 'sync_key')) {
                Schema::table($t, fn (Blueprint $b) => $b->dropColumn('sync_key'));
            }
        }
    }
};
