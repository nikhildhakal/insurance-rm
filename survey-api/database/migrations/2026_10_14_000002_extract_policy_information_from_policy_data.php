<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const JSON_FIELDS = [
        'type_of_insurance',
        'co_insured_company',
        'co_insured_percentage',
        'proposal_date',
        'issue_date_ad',
        'policy_period_from',
        'policy_period_to',
    ];

    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->string('type_of_insurance')->nullable()->after('policy_number');
            $table->string('co_insured_company')->nullable()->after('type_of_insurance');
            $table->decimal('co_insured_percentage', 5, 2)->nullable()->after('co_insured_company');
            $table->date('proposal_date')->nullable()->after('co_insured_percentage');
            $table->date('issue_date_ad')->nullable()->after('proposal_date');
            $table->date('policy_period_from')->nullable()->after('issue_date_ad');
            $table->date('policy_period_to')->nullable()->after('policy_period_from');
        });

        DB::table('policies')
            ->orderBy('id')
            ->chunkById(500, function ($policies) {
                foreach ($policies as $policy) {
                    $policyData = json_decode($policy->policy_data ?? '', true);
                    if (! is_array($policyData)) {
                        continue;
                    }

                    $hasPolicyInformation = collect(self::JSON_FIELDS)
                        ->contains(fn (string $field) => array_key_exists($field, $policyData));

                    if (! $hasPolicyInformation) {
                        continue;
                    }

                    $updates = [
                        'type_of_insurance' => $this->stringValue($policyData['type_of_insurance'] ?? null),
                        'co_insured_company' => $this->stringValue($policyData['co_insured_company'] ?? null),
                        'co_insured_percentage' => $this->percentageValue($policyData['co_insured_percentage'] ?? null),
                        'proposal_date' => $this->dateValue($policyData['proposal_date'] ?? null),
                        'issue_date_ad' => $this->dateValue($policyData['issue_date_ad'] ?? null),
                        'policy_period_from' => $this->dateValue($policyData['policy_period_from'] ?? null),
                        'policy_period_to' => $this->dateValue($policyData['policy_period_to'] ?? null),
                    ];

                    foreach (self::JSON_FIELDS as $field) {
                        unset($policyData[$field]);
                    }

                    $updates['policy_data'] = json_encode($policyData);

                    DB::table('policies')
                        ->where('id', $policy->id)
                        ->update($updates);
                }
            });
    }

    public function down(): void
    {
        DB::table('policies')
            ->orderBy('id')
            ->chunkById(500, function ($policies) {
                foreach ($policies as $policy) {
                    $policyData = json_decode($policy->policy_data ?? '', true);
                    $policyData = is_array($policyData) ? $policyData : [];

                    foreach (self::JSON_FIELDS as $field) {
                        if ($policy->{$field} !== null) {
                            $policyData[$field] = $policy->{$field};
                        }
                    }

                    DB::table('policies')
                        ->where('id', $policy->id)
                        ->update(['policy_data' => json_encode($policyData)]);
                }
            });

        Schema::table('policies', function (Blueprint $table) {
            $table->dropColumn(self::JSON_FIELDS);
        });
    }

    private function stringValue(mixed $value): ?string
    {
        if (! is_scalar($value) && $value !== null) {
            return null;
        }

        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function percentageValue(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $value = (float) $value;

        return $value >= 0 && $value <= 100 ? $value : null;
    }

    private function dateValue(mixed $value): ?string
    {
        if (! is_scalar($value) && $value !== null) {
            return null;
        }

        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);

            return $date->format('Y-m-d') === $value ? $date->format('Y-m-d') : null;
        } catch (\Throwable) {
            return null;
        }
    }
};
