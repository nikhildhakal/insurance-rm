<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Department;
use App\Models\FiscalYear;
use App\Models\NumberingSequence;
use App\Models\NumberingSetting;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /** Endorsement settings key => default prefix. */
    private const ENDORSEMENT_PREFIXES = [
        'additional_endorsement' => 'ADD',
        'refund_endorsement' => 'REF',
        'cancellation_endorsement' => 'CAN',
        'ownership_transfer_endorsement' => 'OWN',
        'nil_endorsement' => 'NIL',
    ];

    /** Policy type => endorsement settings key. */
    private const ENDORSEMENT_TYPES = [
        'additional_policy' => 'additional_endorsement',
        'refund_policy' => 'refund_endorsement',
        'cancellation_policy' => 'cancellation_endorsement',
        'ownership_transfer' => 'ownership_transfer_endorsement',
        'nil_endorsement' => 'nil_endorsement',
    ];

    /**
     * Numbers an approved policy. Endorsements get an endorsement number; their draft document_no is
     * kept because screens look records up by it. Other policies take the policy number as document number.
     * Safe to run again. Returns the policy columns that changed.
     */
    public function applyApprovalNumbers(object $policy): array
    {
        $type = $policy->policy_type ?? null;
        $endorsementKey = self::ENDORSEMENT_TYPES[$type]
            ?? ($type === 'endorsement' ? ($policy->endorsement_type ?? null) : null);

        if (isset(self::ENDORSEMENT_PREFIXES[$endorsementKey])) {
            $number = ($policy->endorsement_no ?? null) ?: $this->nextEndorsementNumber($policy, $endorsementKey);
            // Credit notes issued before approval numbering carry their own endorsement number.
            DB::table('policy_documents')->where('policy_id', $policy->id)->where('document_type', 'endorsement')->update(['document_no' => $number]);
            if ($number === ($policy->endorsement_no ?? null)) {
                return [];
            }
            DB::table('policies')->where('id', $policy->id)->update(['endorsement_no' => $number]);

            return ['endorsement_no' => $number];
        }

        $number = $policy->policy_number ?? null;
        $old = $policy->document_no ?? null;
        if (!in_array($type, [null, '', 'fresh_policy', 'renewal_policy'], true) || !$number || $number === $old
            || DB::table('policies')->where('document_no', $number)->where('id', '!=', $policy->id)->exists()) {
            return [];
        }
        DB::table('policies')->where('id', $policy->id)->update(['document_no' => $number]);
        if ($old) {
            foreach (['policy_documents', 'tax_invoices'] as $table) {
                DB::table($table)->where('policy_id', $policy->id)->where('document_no', $old)->update(['document_no' => $number]);
            }
        }

        return ['document_no' => $number];
    }

    /** <branch>/<department>/<class>/<prefix>/03/<sequence>/<fiscal year> */
    private function nextEndorsementNumber(object $policy, string $endorsementKey): string
    {
        $setting = $this->setting();
        $codes = $setting->codes ?: [];
        $scope = ($policy->department_id ?? 0).':'.($policy->product_id ?? 0).':'.($policy->fiscal_year_id ?? 0);
        do {
            $number = $this->join($setting, [
                Branch::find($policy->branch_id ?? null)?->branch_code,
                Department::find($policy->department_id ?? null)?->code,
                Product::find($policy->product_id ?? null)?->short_form,
                $codes[$endorsementKey.'_prefix'] ?? self::ENDORSEMENT_PREFIXES[$endorsementKey],
                ($codes[$endorsementKey] ?? null) ?: '03',
                $this->pad($setting, $this->increment('endorsement_no:'.$scope)),
                FiscalYear::find($policy->fiscal_year_id ?? null)?->fiscal_year,
            ]);
        } while (DB::table('policies')->where('endorsement_no', $number)->exists());

        return $number;
    }

    /** Builds "<code><sep><branch_code><sep><sequence><sep><fiscal_year>" from the Document No numbering settings. */
    public function next(string $codeKey, string $default, ?int $branchId, ?int $fiscalYearId): string
    {
        $setting = $this->setting();

        return $this->join($setting, [
            ($setting->codes ?: [])[$codeKey] ?? $default,
            $branchId ? Branch::find($branchId)?->branch_code : null,
            $this->pad($setting, $this->increment("$codeKey:".($fiscalYearId ?? 0))),
            $fiscalYearId ? FiscalYear::find($fiscalYearId)?->fiscal_year : null,
        ]);
    }

    private function setting(): NumberingSetting
    {
        return NumberingSetting::firstOrCreate(
            ['type' => 'document'],
            ['components' => ['department_code', 'class_code', 'document_type_code', 'branch_code', 'sequence', 'fiscal_year'], 'codes' => [], 'separator' => '/', 'sequence_length' => 6],
        );
    }

    private function increment(string $key): int
    {
        return DB::transaction(function () use ($key) {
            $row = NumberingSequence::firstOrCreate(['key' => $key], ['current_value' => 0]);
            $row = NumberingSequence::whereKey($row->id)->lockForUpdate()->first();
            $row->increment('current_value');

            return $row->current_value;
        });
    }

    private function pad(NumberingSetting $setting, int $sequence): string
    {
        return str_pad((string) $sequence, (int) $setting->sequence_length, '0', STR_PAD_LEFT);
    }

    private function join(NumberingSetting $setting, array $parts): string
    {
        return implode($setting->separator === 'none' ? '' : $setting->separator, array_filter($parts, fn ($v) => $v !== null && $v !== ''));
    }
}
