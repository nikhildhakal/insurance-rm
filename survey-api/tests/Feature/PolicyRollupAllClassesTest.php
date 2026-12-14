<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use App\Models\User;
use App\Services\Rollup\PolicyRollupCalculator;
use App\Services\Rollup\PolicyRollupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Support\PolicyRollupSchema;
use Tests\TestCase;

/**
 * Runs fresh -> additional -> refund -> renewal for EVERY class through the real renewal
 * endpoint and writes survey-api/result.md.
 *
 * Class forms come from tests/fixtures/policy-class-forms.json. Refresh it after changing
 * class forms or department settings:  php artisan policy:export-class-fixtures
 */
class PolicyRollupAllClassesTest extends TestCase
{
    use PolicyRollupSchema;

    private const FRESH = 40;
    private const ADD = 10;
    private const REFUND = 5;
    private const KEPT = 7;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootRollupDatabase();
        $this->admin = $this->makeUser(1, 1);
    }

    public function test_every_class_handles_additional_refund_and_renewal(): void
    {
        $fixture = json_decode(file_get_contents(base_path('tests/fixtures/policy-class-forms.json')), true);
        $this->assertNotEmpty($fixture['classes']);
        foreach (collect($fixture['classes'])->unique('department_id') as $class) {
            DB::table('departments')->insert(['id' => $class['department_id'], 'code' => 'D' . $class['department_id'], 'name' => $class['department']]);
        }
        DB::table('department_lookup_settings')->insert($fixture['settings']);

        $results = [];
        foreach ($fixture['classes'] as $class) {
            try {
                $results[] = $this->runClass($class);
            } catch (\Throwable $e) {
                $results[] = $this->classResult($class, [
                    'errors' => ['Crashed: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'],
                ]);
            }
        }

        $this->writeReport($results);
        $failed = array_values(array_filter($results, fn ($r) => $r['status'] === 'FAIL'));
        $this->assertSame([], array_map(fn ($r) => "{$r['product_id']} {$r['product']}: {$r['errors'][0]}", $failed),
            'Some classes failed; see survey-api/result.md');
    }

    private function runClass(array $class): array
    {
        $productId = (int) $class['product_id'];
        $departmentId = (int) $class['department_id'];
        DB::table('products')->insert([
            'id' => $productId, 'department_id' => $departmentId, 'product_name' => $class['product'],
            'short_form' => "P$productId", 'policy_form_fields' => json_encode($class['fields']),
        ]);
        $service = new PolicyRollupService();
        $analysis = $service->analysis($productId);
        $rules = PolicyRollupCalculator::defaultRules($analysis);
        $this->publishRules($productId, $analysis, $rules);
        $calculator = $service->calculator($productId, $departmentId, $rules);

        $scope = ['client_id' => $productId, 'product_id' => $productId, 'department_id' => $departmentId];
        $fresh = $this->filled($calculator, $analysis, $rules, [], self::FRESH, [['Fresh item', self::FRESH]]);
        $freshId = $this->insertPolicy($scope + ['policy_number' => "N$productId"], $fresh);
        // Must never be counted: another policy of the same client and class, and an unapproved endorsement.
        $this->insertPolicy($scope + ['policy_number' => "OTHER$productId"], $fresh);
        $this->insertPolicy($scope + ['parent_policy_id' => $freshId, 'policy_type' => 'additional_policy', 'verified_at' => null, 'status' => 0], $fresh);

        $errors = [];
        $documents = ['fresh' => $fresh];
        $changes = [
            'additional' => ['additional_policy', self::ADD, [['Item A', self::ADD], ['Item B', self::REFUND]]],
            'refund' => ['refund_policy', self::REFUND, [['Item B', self::REFUND]]],
        ];
        foreach ($changes as $name => [$type, $amount, $rows]) {
            $id = $this->renew($freshId, ['policy_type' => $type, 'reset_sum_insured' => true])['id'];
            $started = json_decode(DB::table('policies')->where('id', $id)->value('policy_data'), true);
            foreach ($this->additiveKeys($analysis, $rules) as $key => $label) {
                if (($started[$key] ?? 0) != 0) {
                    $errors[] = "$name: '$label' should start empty but holds {$started[$key]}";
                }
            }
            foreach ($analysis['tables'] as $key => $table) {
                if (!$table['fixed'] && !empty($started[$key])) {
                    $errors[] = "$name: table '{$table['label']}' should start empty";
                }
            }
            // Staff enter only the change, the form calculates, then it is approved.
            $documents[$name] = $this->filled($calculator, $analysis, $rules, $started, $amount, $rows);
            DB::table('policies')->where('id', $id)->update([
                'policy_data' => json_encode($documents[$name]), 'verified_at' => now(), 'status' => 1, 'deleted_at' => null,
            ]);
        }

        $response = $this->renew($freshId);
        $renewed = json_decode(DB::table('policies')->where('id', $response['id'])->value('policy_data'), true);
        $net = self::FRESH + self::ADD - self::REFUND;
        $checks = [];

        foreach ($this->additiveKeys($analysis, $rules) as $key => $label) {
            $checks[] = $label;
            if (abs((float) ($renewed[$key] ?? 0) - $net) > 0.01) {
                $errors[] = "renewal: '$label' expected $net (" . self::FRESH . '+' . self::ADD . '-' . self::REFUND . '), got ' . json_encode($renewed[$key] ?? null);
            }
        }
        foreach ($analysis['tables'] as $key => $table) {
            if (!isset($fresh[$key])) {
                continue;
            }
            $rows = array_values($renewed[$key] ?? []);
            if ($table['fixed']) {
                foreach ($table['columns'] as $column) {
                    if ($rules["$key|$column"] !== 'add_deduct') {
                        continue;
                    }
                    $checks[] = $column;
                    if (abs((float) ($rows[0][$column] ?? 0) - $net) > 0.01) {
                        $errors[] = "renewal: table '{$table['label']}' column '{$column}' expected $net, got " . json_encode($rows[0][$column] ?? null);
                    }
                }
            } elseif ($this->hasInput($analysis, $table)) {
                $checks[] = $table['label'];
                if (count($rows) !== 2) {
                    $errors[] = "renewal: table '{$table['label']}' expected 2 rows (fresh + Item A), got " . count($rows);
                }
            }
        }
        foreach ($analysis['fields'] as $id => $info) {
            if ($info['table_key'] === '' && $rules[$id] === 'keep' && isset($fresh[$info['field_key']])
                && ($renewed[$info['field_key']] ?? null) !== $fresh[$info['field_key']]) {
                $errors[] = "renewal: kept field '{$info['label']}' changed";
            }
        }

        $totals = [];
        foreach ($analysis['fields'] as $info) {
            if (!$info['show_on_expiry']) {
                continue;
            }
            $key = $info['field_key'];
            [$f, $a, $r] = array_map(fn ($name) => $calculator->documentValue($documents[$name], $key), ['fresh', 'additional', 'refund']);
            $actual = $calculator->documentValue($renewed, $key);
            $totals[] = trim($info['label']) . ": $f + $a - $r = $actual";
            if (abs($actual - ($f + $a - $r)) > 0.01) {
                $errors[] = "sum insured '{$info['label']}': fresh $f + additional $a - refund $r = " . ($f + $a - $r) . ", renewal shows $actual";
            } elseif ($f == 0.0) {
                $errors[] = "sum insured '{$info['label']}' stays 0: no input feeds it. Check its formula or rule";
            }
        }
        if ($response['warnings']) {
            array_push($errors, ...array_map(fn ($w) => "renewal warning: $w", $response['warnings']));
        }

        $review = array_values(array_map(
            fn ($info) => $info['label'],
            array_filter($analysis['fields'], fn ($info) => $info['needs_review']),
        ));
        if (!$totals) {
            $review[] = 'No sum insured field found for this class';
        }

        return $this->classResult($class, compact('errors', 'review', 'totals') + ['checked' => count($checks) + count($totals)]);
    }

    /** What a form would save after staff type `$amount` into each add/deduct field. */
    private function filled(PolicyRollupCalculator $calculator, array $analysis, array $rules, array $data, int $amount, array $rows): array
    {
        $isFresh = $data === [];
        foreach ($analysis['fields'] as $id => $info) {
            if ($info['table_key'] !== '' || $info['calculated']) {
                continue;
            }
            if ($rules[$id] === 'add_deduct') {
                $data[$info['field_key']] = $amount;
            } elseif ($isFresh && $info['numeric']) {
                $data[$info['field_key']] = self::KEPT;
            } elseif ($isFresh && $info['control'] === 'currency_exchange') {
                $data[$info['field_key']] = ['currency_code' => 'USD', 'exchange_rate' => self::KEPT];
            }
        }
        foreach ($analysis['tables'] as $key => $table) {
            $tableRows = [];
            // Staff fill every row of a fixed schedule; dynamic tables get the new rows.
            $source = $table['fixed']
                ? array_fill(0, max(1, count($table['default_rows'])), ['Fixed item', $amount])
                : $rows;
            foreach ($source as $index => [$name, $value]) {
                $row = $table['fixed'] ? ($table['default_rows'][$index] ?? []) : [];
                foreach ($table['columns'] as $column) {
                    $info = $analysis['fields']["$key|$column"];
                    if ($info['calculated']) {
                        continue;
                    }
                    if ($rules["$key|$column"] === 'add_deduct') {
                        $row[$column] = $value;
                    } elseif (!$table['fixed']) {
                        $row[$column] = $info['numeric'] ? self::KEPT : $name;
                    }
                }
                // Row formulas such as quantity x item value.
                foreach ($table['columns'] as $column) {
                    $info = $analysis['fields']["$key|$column"];
                    if ($info['calculated'] && !$table['fixed']) {
                        $computed = \App\Services\Rollup\FormulaEvaluator::evaluate((string) $info['formula'],
                            fn ($token) => isset($row[substr($token, 1)]) ? (float) $row[substr($token, 1)] : 0.0);
                        $row[$column] = $computed ?? $value;
                    }
                }
                $tableRows[] = $row;
            }
            $data[$key] = $tableRows;
        }

        // The form calculates totals from a single document.
        return $calculator->combine($data, ['policy_id' => 0, 'data' => $data], [])['data'];
    }

    private function additiveKeys(array $analysis, array $rules): array
    {
        $keys = [];
        foreach ($analysis['fields'] as $id => $info) {
            if ($info['table_key'] === '' && $rules[$id] === 'add_deduct') {
                $keys[$info['field_key']] = trim($info['label']);
            }
        }

        return $keys;
    }

    private function hasInput(array $analysis, array $table): bool
    {
        foreach ($table['columns'] as $column) {
            if (!$analysis['fields']["{$table['key']}|$column"]['calculated']) {
                return true;
            }
        }

        return false;
    }

    private function renew(int $policyId, array $extra = []): array
    {
        $request = Request::create('/', 'POST', $extra + [
            'effective_date' => now()->addDays(11)->toDateString(),
            'expiry_date' => now()->addDays(376)->toDateString(),
        ]);
        $request->setUserResolver(fn () => $this->admin);

        return app(PolicyController::class)->renewPolicy($request, $policyId)->getData(true);
    }

    private function classResult(array $class, array $data): array
    {
        $data += ['errors' => [], 'review' => [], 'totals' => [], 'checked' => 0];

        return $data + [
            'product_id' => $class['product_id'], 'product' => $class['product'], 'department' => $class['department'],
            'status' => $data['errors'] ? 'FAIL' : ($data['review'] ? 'REVIEW' : 'PASS'),
        ];
    }

    private function writeReport(array $results): void
    {
        $count = fn (string $status) => count(array_filter($results, fn ($r) => $r['status'] === $status));
        $cell = fn (string $text) => str_replace(['|', "\n"], ['/', ' '], $text);
        $lines = [
            '# Policy roll-up test result', '',
            'Generated ' . date('Y-m-d H:i') . ' by `PolicyRollupAllClassesTest`. Each class: fresh ' . self::FRESH
                . ', additional +' . self::ADD . ', refund -' . self::REFUND . ', then renewal, using the **proposed default rules**.', '',
            '## Summary', '',
            '| Classes | PASS | REVIEW | FAIL |', '|---|---|---|---|',
            '| ' . count($results) . " | {$count('PASS')} | {$count('REVIEW')} | {$count('FAIL')} |", '',
            '- **PASS**: all checks correct.',
            '- **REVIEW**: checks correct, but some fields could not be classified; confirm their rule before publishing.',
            '- **FAIL**: a wrong result.', '',
            '| ID | Department | Class | Status | Checks | Errors | To review |', '|---|---|---|---|---|---|---|',
        ];
        foreach ($results as $r) {
            $lines[] = "| {$r['product_id']} | {$cell($r['department'])} | {$cell($r['product'])} | {$r['status']} | {$r['checked']} | "
                . count($r['errors']) . ' | ' . count($r['review']) . ' |';
        }
        foreach (['FAIL' => 'Errors (class and reason)', 'REVIEW' => 'Needs review', 'PASS' => 'Success'] as $status => $title) {
            array_push($lines, '', "## $title", '');
            $group = array_filter($results, fn ($r) => $r['status'] === $status);
            if (!$group) {
                $lines[] = 'None.';
            }
            foreach ($group as $r) {
                array_push($lines, "### {$r['product_id']} {$r['product']} ({$r['department']})", '');
                foreach ($r['errors'] as $error) {
                    $lines[] = "- ERROR: {$error}";
                }
                foreach (array_unique($r['review']) as $item) {
                    $lines[] = '- Review: ' . $cell($item);
                }
                foreach ($r['totals'] as $total) {
                    $lines[] = '- ' . $cell($total);
                }
                $lines[] = '';
            }
        }
        file_put_contents(base_path('result.md'), implode("\n", $lines) . "\n");
    }
}
