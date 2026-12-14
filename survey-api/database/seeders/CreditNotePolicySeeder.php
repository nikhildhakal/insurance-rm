<?php

namespace Database\Seeders;

use App\Models\Policy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Creates one approved refund and one approved cancellation endorsement from an existing approved fresh policy. */
class CreditNotePolicySeeder extends Seeder
{
    public function run(): void
    {
        $parent = DB::table('policies')->whereNull('deleted_at')->whereNotNull('verified_at')
            ->where(fn ($q) => $q->whereNull('policy_type')->orWhere('policy_type', Policy::POLICY_TYPE_FRESH))
            ->orderBy('id')->first();
        if (! $parent) {
            $this->command?->warn('No approved fresh policy found; approve one first, then run this seeder.');

            return;
        }

        $summary = json_decode($parent->policy_summary ?? 'null', true) ?: [];
        $negate = function ($node) use (&$negate) {
            if (is_array($node)) {
                foreach ($node as $k => $v) {
                    $node[$k] = $k === 'amount' && is_numeric($v) ? -abs((float) $v) : $negate($v);
                }
            }

            return $node;
        };

        foreach ([[Policy::POLICY_TYPE_REFUND, 'REF'], ['cancellation_policy', 'CAN']] as [$type, $code]) {
            $docNo = $parent->document_no.'/'.$code.'-SEED';
            if (DB::table('policies')->where('document_no', $docNo)->exists()) {
                continue;
            }
            $row = (array) $parent;
            unset($row['id']);
            DB::table('policies')->insert(array_merge($row, [
                'document_no' => $docNo,
                'parent_policy_id' => $parent->id,
                'policy_type' => $type,
                'policy_summary' => json_encode($negate($summary)),
                'tax_invoice_generated_at' => null,
                'status' => 1,
                'verified_at' => now(), 'approved_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]));
        }
        $this->command?->info('Refund and cancellation policies seeded.');
    }
}
