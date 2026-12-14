<?php

namespace App\Services\Rollup;

/**
 * Pure calculation (no database): combines a base policy with its additional (+) and
 * refund (-) endorsements according to the class rules. Used by renewal, endorsement
 * creation and the expiry page so the three cannot disagree.
 */
class PolicyRollupCalculator
{
    /**
     * @param array $analysis output of FormFieldAnalyzer::analyze()
     * @param array $rules    "tableKey|fieldKey" => rule
     * @param array $settings "settings_<key>" => number
     */
    public function __construct(private array $analysis, private array $rules, private array $settings = [])
    {
    }

    public static function defaultRules(array $analysis): array
    {
        return array_map(fn ($info) => $info['default_rule'], $analysis['fields']);
    }

    /**
     * @param array $template policy_data the result is built on (Keep fields come from here)
     * @param array $base     ['policy_id' => int, 'data' => array] fresh or renewal document
     * @param array $changes  list of ['policy_id', 'sign' => 1|-1, 'data'], oldest first
     * @return array{data: array, trace: array, warnings: string[]}
     */
    public function combine(array $template, array $base, array $changes): array
    {
        $data = $template;
        $trace = [];
        $warnings = [];
        $documents = array_merge([$base + ['sign' => 1]], $changes);

        foreach ($this->analysis['fields'] as $id => $info) {
            if ($info['table_key'] !== '') {
                continue;
            }
            $key = $info['field_key'];
            $rule = $this->rules[$id] ?? $info['default_rule'];
            if ($rule === 'latest') {
                foreach ($documents as $document) {
                    if (!$this->blankValue($document['data'][$key] ?? null)) {
                        $data[$key] = $document['data'][$key];
                    }
                }
            } elseif ($rule === 'add_deduct') {
                if (!array_filter($documents, fn ($d) => !$this->blankValue($d['data'][$key] ?? null))) {
                    continue;
                }
                $total = 0.0;
                foreach ($documents as $index => $document) {
                    $amount = abs($this->number($document['data'][$key] ?? null));
                    $total += $document['sign'] * $amount;
                    if ($amount != 0.0) {
                        $trace[] = [
                            'field_key' => $key,
                            'source_policy_id' => $document['policy_id'],
                            'operation' => $index === 0 ? 'base' : ($document['sign'] > 0 ? 'add' : 'deduct'),
                            'amount' => $amount,
                        ];
                        if ($index > 0 && $amount == abs($this->number($base['data'][$key] ?? null))) {
                            $warnings[] = "{$info['label']}: endorsement {$document['policy_id']} has the same value as the original ({$amount}). Check it was not copied.";
                        }
                    }
                }
                if ($total < 0) {
                    $warnings[] = "{$info['label']}: refunds exceed the available amount, set to 0.";
                    $total = 0.0;
                }
                $data[$key] = $this->tidy($total);
            }
        }

        foreach ($this->analysis['tables'] as $table) {
            $this->combineTable($data, $table, $documents, $warnings);
        }
        $this->combineProperties($data, $documents, $warnings);
        $this->recalculate($data, $documents, $warnings);

        return ['data' => $data, 'trace' => $trace, 'warnings' => array_values(array_unique($warnings))];
    }

    /** Starting data of a new additional or refund endorsement: only the change is entered. */
    public function blank(array $data): array
    {
        $additive = [];
        foreach ($this->analysis['fields'] as $id => $info) {
            if (($this->rules[$id] ?? $info['default_rule']) === 'add_deduct') {
                $additive[$info['field_key']] = true;
            }
        }
        $data = $this->blankRecord($data, $additive, false);
        // Properties keep their class details and table rows; only sum insured / additive values reset.
        if (isset($data['properties']) && is_array($data['properties'])) {
            foreach ($data['properties'] as $index => $row) {
                if (!is_array($row)) {
                    continue;
                }
                unset($row['calculation_data']);
                $data['properties'][$index] = $this->blankRecord($row, $additive, true);
            }
        }

        return $data;
    }

    private function blankRecord(array $data, array $additive, bool $keepRows): array
    {
        foreach ($this->analysis['fields'] as $id => $info) {
            $key = $info['field_key'];
            if ($info['table_key'] !== '' || !array_key_exists($key, $data)) {
                continue;
            }
            $rule = $this->rules[$id] ?? $info['default_rule'];
            if ($rule === 'add_deduct'
                || ($rule === 'recalculate' && ($info['sum_insured'] || $this->dependsOn($info, $additive)))) {
                $data[$key] = 0;
            }
        }
        foreach ($this->analysis['tables'] as $key => $table) {
            foreach ($table['columns'] as $column) {
                if (array_key_exists("total_$column", $data)) {
                    $data["total_$column"] = 0;
                }
            }
            if (!isset($data[$key]) || !is_array($data[$key])) {
                continue;
            }
            if (!$table['fixed'] && !$keepRows) {
                unset($data[$key], $data["row_count_$key"]);
                continue;
            }
            foreach ($data[$key] as $index => $row) {
                foreach ($table['columns'] as $column) {
                    $info = $this->analysis['fields']["$key|$column"];
                    $rule = $this->rules["$key|$column"] ?? $info['default_rule'];
                    if (array_key_exists($column, (array) $row)
                        && ($rule === 'add_deduct' || ($rule === 'recalculate' && $info['sum_insured']))) {
                        $data[$key][$index][$column] = 0;
                    }
                }
            }
        }

        return $data;
    }

    /** Value of one field in one saved document; computed from its inputs when not saved. */
    public function documentValue(array $data, string $key): float
    {
        if (!$this->blankValue($data[$key] ?? null) && is_numeric($this->clean($data[$key]))) {
            return $this->number($data[$key]);
        }

        return $this->compute($data, $key, []) ?? 0.0;
    }

    private function combineTable(array &$data, array $table, array $documents, array &$warnings): void
    {
        $key = $table['key'];
        $present = array_filter($documents, fn ($d) => is_array($d['data'][$key] ?? null) && $d['data'][$key] !== []);
        if (!$present) {
            return;
        }

        if ($table['fixed']) {
            $rows = array_values((array) ($documents[0]['data'][$key] ?? []));
            $count = max(array_map(fn ($d) => count((array) ($d['data'][$key] ?? [])), $documents));
            for ($index = 0; $index < $count; $index++) {
                $rows[$index] ??= [];
                foreach ($table['columns'] as $column) {
                    $info = $this->analysis['fields']["$key|$column"];
                    if (($this->rules["$key|$column"] ?? $info['default_rule']) !== 'add_deduct') {
                        continue;
                    }
                    $total = 0.0;
                    $seen = false;
                    foreach ($documents as $document) {
                        $value = array_values((array) ($document['data'][$key] ?? []))[$index][$column] ?? null;
                        if (!$this->blankValue($value) && is_numeric($this->clean($value))) {
                            $total += $document['sign'] * abs($this->number($value));
                            $seen = true;
                        }
                    }
                    if ($seen) {
                        $rows[$index][$column] = $this->tidy(max(0.0, $total));
                    }
                }
            }
            $this->recalculateCells($rows, $table, $data);
        } else {
            $rows = $this->mergeRows(
                array_map(fn ($d) => [$d['sign'], (array) ($d['data'][$key] ?? []), $d['policy_id']], $documents),
                $table,
                $table['label'],
                $warnings,
            );
        }

        $data[$key] = $rows;
        if (array_key_exists("row_count_$key", $data)) {
            $data["row_count_$key"] = count($rows);
        }
        foreach ($table['columns'] as $column) {
            if (array_key_exists("total_$column", $data) || isset($this->analysis['fields']["|total_$column"])) {
                $total = $this->tableTotal($rows, $table, $column);
                if ($total !== null) {
                    $data["total_$column"] = $this->tidy($total);
                }
            }
        }
    }

    /** Dynamic rows: additional rows are appended; a refund removes only an exactly matching row. */
    private function mergeRows(array $documents, ?array $table, string $label, array &$warnings): array
    {
        $rows = [];
        foreach ($documents as $position => [$sign, $documentRows, $policyId]) {
            foreach (array_values($documentRows) as $row) {
                if (!is_array($row) || ($position > 0 && !$this->meaningfulRow($row, $table))) {
                    continue;
                }
                if ($sign > 0) {
                    $rows[] = $row;
                    continue;
                }
                $signature = $this->rowSignature($row, $table);
                $match = null;
                foreach ($rows as $index => $existing) {
                    if ($this->rowSignature($existing, $table) === $signature) {
                        $match = $index;
                        break;
                    }
                }
                if ($match === null) {
                    $warnings[] = "{$label}: refund {$policyId} has a row that matches no existing row. Remove it manually.";
                    continue;
                }
                array_splice($rows, $match, 1);
            }
        }

        return $rows;
    }

    private function combineProperties(array &$data, array $documents, array &$warnings): void
    {
        $used = array_filter($documents, fn ($d) => array_filter(
            (array) ($d['data']['properties'] ?? []),
            fn ($row) => $this->meaningfulRow((array) $row),
        ));
        if (!$used) {
            return;
        }
        // Endorsements copy the policy's properties, so a property at the same position is the same
        // property: its sum insured values add (or deduct); extra positions are new properties.
        $rows = [];
        foreach ($documents as $position => $document) {
            foreach (array_values((array) ($document['data']['properties'] ?? [])) as $index => $row) {
                if (!is_array($row) || ($position > 0 && !$this->meaningfulRow($row))) {
                    continue;
                }
                unset($row['calculation_data']);
                if ($position === 0 || !isset($rows[$index])) {
                    if ($document['sign'] > 0) {
                        $rows[$index] = $row;
                    } else {
                        $warnings[] = "Properties: refund {$document['policy_id']} has a property that matches no existing property. Remove it manually.";
                    }
                    continue;
                }
                $rows[$index] = $this->addPropertyValues($rows[$index], $row, $document['sign']);
            }
        }
        $rows = array_values($rows);
        foreach ($rows as $index => $row) {
            $rows[$index]['order'] = $index + 1;
        }
        $data['properties'] = $rows;
    }

    /** Adds (sign 1) or deducts (sign -1) an endorsement property's sum insured values. */
    private function addPropertyValues(array $base, array $change, int $sign): array
    {
        $adds = fn (string $id, array $info) => ($rule = $this->rules[$id] ?? $info['default_rule']) === 'add_deduct'
            || ($rule === 'recalculate' && $info['sum_insured']);
        $sum = fn ($a, $b) => $this->tidy(max(0.0, $this->number($a) + $sign * abs($this->number($b))));
        $tableTotals = [];
        foreach ($this->analysis['tables'] as $table) {
            foreach ($table['columns'] as $column) {
                $tableTotals["total_$column"] = true;
            }
        }
        foreach ($this->analysis['fields'] as $id => $info) {
            $key = $info['field_key'];
            if ($info['table_key'] === '' && !isset($tableTotals[$key]) && array_key_exists($key, $change) && $adds($id, $info)) {
                $base[$key] = $sum($base[$key] ?? 0, $change[$key]);
            }
        }
        foreach ($this->analysis['tables'] as $key => $table) {
            if (!is_array($change[$key] ?? null)) {
                foreach ($table['columns'] as $column) {
                    if (array_key_exists("total_$column", $change)) {
                        $base["total_$column"] = $sum($base["total_$column"] ?? 0, $change["total_$column"]);
                    }
                }
                continue;
            }
            foreach (array_values($change[$key]) as $index => $row) {
                if (!isset($base[$key][$index])) {
                    if ($sign > 0) {
                        $base[$key][$index] = $row;
                    }
                    continue;
                }
                foreach ($table['columns'] as $column) {
                    $info = $this->analysis['fields']["$key|$column"] ?? null;
                    if ($info && array_key_exists($column, (array) $row) && $adds("$key|$column", $info)
                        && !$this->blankValue($row[$column])) {
                        $base[$key][$index][$column] = $sum($base[$key][$index][$column] ?? 0, $row[$column]);
                    }
                }
            }
            foreach ($table['columns'] as $column) {
                if (array_key_exists("total_$column", $base)) {
                    $base["total_$column"] = $this->tidy(array_sum(array_map(
                        fn ($r) => $this->number(((array) $r)[$column] ?? 0),
                        (array) $base[$key],
                    )));
                }
            }
        }

        return $base;
    }

    private function recalculate(array &$data, array $documents, array &$warnings): void
    {
        foreach ($this->analysis['fields'] as $id => $info) {
            $key = $info['field_key'];
            if ($info['table_key'] !== '' || ($this->rules[$id] ?? $info['default_rule']) !== 'recalculate') {
                continue;
            }
            // Text fields that merely mirror another value (phone, code) are left untouched.
            if (!$info['sum_insured'] && !$info['table_total'] && empty($info['number'])) {
                continue;
            }
            $computed = $this->compute($data, $key, []);
            if ($computed !== null) {
                $data[$key] = $this->tidy($computed);
                continue;
            }
            // Formula the server cannot evaluate: for sum insured, net the saved document values.
            $saved = array_filter($documents, fn ($d) => !$this->blankValue($d['data'][$key] ?? null));
            if ($info['sum_insured'] && $saved) {
                $total = 0.0;
                foreach ($saved as $document) {
                    $total += $document['sign'] * abs($this->number($document['data'][$key]));
                }
                $data[$key] = $this->tidy(max(0.0, $total));
                $warnings[] = "{$info['label']}: calculated from saved values; confirm it on the policy form.";
            }
        }
    }

    /** Null when the field is not calculable from this data. */
    private function compute(array $data, string $key, array $stack): ?float
    {
        $info = $this->analysis['fields']["|$key"] ?? null;
        if (!$info || !$info['calculated'] || isset($stack[$key])) {
            return null;
        }
        $stack[$key] = true;

        if ($info['table_total']) {
            [$tableKey, $column] = $info['table_total'];
            $rows = (array) ($data[$tableKey] ?? []);

            return $rows ? $this->tableTotal($rows, $this->analysis['tables'][$tableKey], $column) : null;
        }

        $found = false;
        $resolve = function (string $token) use ($data, $stack, &$found): ?float {
            if ($token[0] !== '@') {
                return null;
            }
            $name = substr($token, 1);
            if (str_starts_with($name, 'settings_')) {
                return isset($this->settings[$name]) ? (float) $this->settings[$name] : null;
            }
            $child = $this->analysis['fields']["|$name"] ?? null;
            // "@total_<column>" and "@row_count_<table>" are provided by the form, not saved fields.
            if (!$child && ($value = $this->tableReference($data, $name)) !== null) {
                $found = true;

                return $value;
            }
            if ($child && $child['calculated']) {
                $value = $this->compute($data, $name, $stack);
                if ($value !== null) {
                    $found = true;

                    return $value;
                }
            }
            $saved = $this->formValue($data, $name);
            if (!$this->blankValue($saved)) {
                $found = true;

                return is_numeric($this->clean($saved)) ? $this->number($saved) : null;
            }
            $inProperties = array_filter(
                (array) ($data['properties'] ?? []),
                fn ($row) => !$this->blankValue($row[$name] ?? null),
            );
            if ($inProperties) {
                $found = true;

                return array_sum(array_map(fn ($row) => $this->number($row[$name]), $inProperties));
            }

            return 0.0;
        };

        if ($info['derived_from']) {
            $total = 0.0;
            foreach ($info['derived_from'] as $source) {
                $value = $resolve("@$source");
                if ($value === null) {
                    return null;
                }
                $total += $value;
            }

            return $found ? $total : null;
        }

        $value = FormulaEvaluator::evaluate((string) $info['formula'], $resolve);

        return $found ? $value : null;
    }

    /** A saved value, or the rate a currency picker "..._<id>" provides as "exchange_rate_<id>". */
    private function formValue(array $data, string $name): mixed
    {
        if (!$this->blankValue($data[$name] ?? null) || !preg_match('/^exchange_rate(_\d+)$/', $name, $match)) {
            return $data[$name] ?? null;
        }
        foreach ($data as $key => $value) {
            if (is_array($value) && isset($value['exchange_rate']) && str_ends_with((string) $key, $match[1])) {
                return $value['exchange_rate'];
            }
        }

        return null;
    }

    private function tableReference(array $data, string $name): ?float
    {
        foreach ($this->analysis['tables'] as $key => $table) {
            $rows = (array) ($data[$key] ?? []);
            if ($rows && $name === "row_count_$key") {
                return (float) count(array_filter($rows, fn ($row) => $this->meaningfulRow((array) $row, $table)));
            }
            foreach ($table['columns'] as $column) {
                if ($rows && $name === "total_$column") {
                    return $this->tableTotal($rows, $table, $column);
                }
            }
        }

        return null;
    }

    /** Recompute formula cells of a fixed table ("@column" in the row or form, "$n" across rows). */
    private function recalculateCells(array &$rows, array $table, array $data): void
    {
        foreach ($rows as $index => $row) {
            foreach ($table['columns'] as $column) {
                $info = $this->analysis['fields']["{$table['key']}|$column"];
                $cellFormula = $table['default_rows'][$index][$column] ?? null;
                $formula = is_string($cellFormula) && str_contains($cellFormula, '$') ? $cellFormula : $info['formula'];
                if (!$formula || ($this->rules["{$table['key']}|$column"] ?? $info['default_rule']) === 'add_deduct') {
                    continue;
                }
                $value = FormulaEvaluator::evaluate($formula, function (string $token) use ($rows, $index, $column, $data): ?float {
                    if ($token[0] === '$') {
                        return $this->number($this->rowByNumber($rows, (int) substr($token, 1))[$column] ?? null);
                    }
                    $name = substr($token, 1);

                    return str_starts_with($name, 'settings_')
                        ? ($this->settings[$name] ?? null)
                        : $this->number($rows[$index][$name] ?? $this->formValue($data, $name));
                });
                if ($value !== null) {
                    $rows[$index][$column] = $this->tidy($value);
                }
            }
        }
    }

    private function tableTotal(array $rows, array $table, string $column): ?float
    {
        $formula = $table['total_formulas'][$column] ?? null;
        if ($formula) {
            return FormulaEvaluator::evaluate($formula, fn (string $token) => $token[0] === '$'
                ? $this->number($this->rowByNumber($rows, (int) substr($token, 1))[$column] ?? null)
                : null);
        }

        return array_sum(array_map(fn ($row) => $this->number($row[$column] ?? null), $rows));
    }

    private function rowByNumber(array $rows, int $number): array
    {
        foreach ($rows as $row) {
            if ((int) ($row['__underwriting_sort_no'] ?? 0) === $number) {
                return $row;
            }
        }

        return (array) (array_values($rows)[$number - 1] ?? []);
    }

    /** A row someone actually filled in: not blank and not just the form's default row. */
    private function meaningfulRow(array $row, ?array $table = null): bool
    {
        foreach ($row as $column => $value) {
            if ($column === 'order' || str_starts_with((string) $column, '__') || $this->blankValue($value)
                || (is_numeric($value) && (float) $value == 0.0)) {
                continue;
            }
            if ($table && (string) json_encode($table['default_rows'][0][$column] ?? null) === (string) json_encode($value)) {
                continue;
            }

            return true;
        }

        return false;
    }

    private function rowSignature(array $row, ?array $table): string
    {
        $values = [];
        foreach ($row as $column => $value) {
            if ($column === 'order' || str_starts_with((string) $column, '__') || $this->blankValue($value)
                || ($table && ($this->analysis['fields']["{$table['key']}|$column"]['calculated'] ?? false))) {
                continue;
            }
            $values[$column] = is_array($value) ? $value
                : (is_numeric($this->clean($value)) ? (float) $this->clean($value) : mb_strtolower(trim((string) $value)));
        }
        ksort($values);

        return (string) json_encode($values);
    }

    private function dependsOn(array $info, array $keys, array $seen = []): bool
    {
        if ($info['table_total']) {
            return true;
        }
        foreach (FormFieldAnalyzer::references($info) as $reference) {
            if (isset($keys[$reference])) {
                return true;
            }
            $child = $this->analysis['fields']["|$reference"] ?? null;
            if ($child && !isset($seen[$reference]) && $this->dependsOn($child, $keys, $seen + [$reference => true])) {
                return true;
            }
        }

        return false;
    }

    private function blankValue(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    private function clean(mixed $value): string
    {
        return is_scalar($value) ? str_replace(',', '', trim((string) $value)) : '';
    }

    private function number(mixed $value): float
    {
        $clean = $this->clean($value);

        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private function tidy(float $value): int|float
    {
        $value = round($value, 4);

        return $value == (int) $value ? (int) $value : $value;
    }
}
