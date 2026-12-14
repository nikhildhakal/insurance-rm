<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (DB::table('policies as p')->leftJoin('fiscal_years as fy', 'fy.id', '=', 'p.fiscal_year_id')->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')->select('p.*', 'fy.fiscal_year', 'b.branch_code')->whereNotNull('p.document_no')->get() as $policy) {
            preg_match('#/([^/]+)/([^/]+)$#', (string) $policy->policy_number, $parts);
            $sequence = $parts[1] ?? str_pad((string) $policy->id, 6, '0', STR_PAD_LEFT);
            $fiscalYear = $parts[2] ?? $policy->fiscal_year ?? '';
            $typeCode = ['draft' => 'DRAFT', 'debit_note' => 'DRNOTE'][$policy->document_type] ?? strtoupper((string) $policy->document_type);
            $documentNo = implode('/', array_filter([$typeCode, $policy->branch_code, $sequence, $fiscalYear], fn ($value) => $value !== ''));

            DB::table('policies')->where('id', $policy->id)->update(['document_no' => $documentNo]);
            DB::table('policy_documents')->where('policy_id', $policy->id)->update(['document_no' => $documentNo]);
        }
    }

    public function down(): void {}
};
