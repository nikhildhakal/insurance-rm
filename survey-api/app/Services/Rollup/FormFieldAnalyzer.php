<?php

namespace App\Services\Rollup;

/**
 * Reads a class (product) "Class Information" form and proposes how each field behaves
 * across endorsements. The proposal is only a default: published rules always win.
 */
class FormFieldAnalyzer
{
    public const RULES = ['add_deduct', 'recalculate', 'latest', 'keep'];

    private const SUM_INSURED = '/sum[\s_]*(insured|assured)|suminsured|declared[\s_]*(price|value)|बीमांक/iu';
    private const ADDITIVE = '/sum[\s_]*(insured|assured)|suminsured|declared[\s_]*(price|value)|बीमांक|passenger|driver|conductor|helper|quantity|numbers?[\s_]*of|indemnity|agreed[\s_]*value/iu';
    private const NEVER_ADD = '/rate|percent|%|per[\s_]*(person|unit|item|plant)|(^|[^a-z])per([^a-z]|$)|capacity|year|date|(^|[^a-z])(cc|age)([^a-z]|$)|seat|code|phone|mobile|serial|registration|engine|chas+is|kitta|exchange|deductible|excess|discount|loading|height|weight|duration|period|item[\s_]*sum/iu';
    private const MONEY_LIKE = '/value|amount|limit|price|cost|premium|total|count/iu';

    /**
     * @return array{fields: array<string, array>, tables: array<string, array>}
     *         fields are keyed "tableKey|fieldKey" (tableKey empty for top level).
     */
    public static function analyze(array $formFields): array
    {
        $fields = [];
        $tables = [];
        foreach (self::flatten($formFields) as $field) {
            $key = (string) ($field['value'] ?? '');
            if ($key === '' || ($field['control'] ?? null) === 'section') {
                continue;
            }
            if (!empty($field['columns'])) {
                $columns = [];
                foreach ($field['columns'] as $column) {
                    $columnKey = (string) ($column['value'] ?? '');
                    if ($columnKey === '') {
                        continue;
                    }
                    $columns[] = $columnKey;
                    $fields["$key|$columnKey"] = self::describe($column, $key);
                }
                $tables[$key] = [
                    'key' => $key,
                    'label' => (string) ($field['label'] ?? $key),
                    // A table users cannot add rows to is a fixed schedule: row position identifies the item.
                    'fixed' => empty($field['allowAddRow']),
                    'columns' => $columns,
                    'total_formulas' => array_filter((array) ($field['totalFormulas'] ?? []), 'is_string'),
                    'default_rows' => array_values((array) ($field['default_rows'] ?? [])),
                ];
                continue;
            }
            $fields["|$key"] = self::describe($field, '');
        }

        // A top-level "total_<column>" field is the table's column total.
        foreach ($tables as $tableKey => $table) {
            foreach ($table['columns'] as $column) {
                $totalKey = "|total_$column";
                if (isset($fields[$totalKey])) {
                    $fields[$totalKey]['calculated'] = true;
                    $fields[$totalKey]['table_total'] = [$tableKey, $column];
                    $fields[$totalKey]['default_rule'] = 'recalculate';
                    $fields[$totalKey]['needs_review'] = false;
                }
            }
        }

        // Numbers that feed a sum insured calculation (e.g. passenger count) are add/deduct.
        $referenced = [];
        foreach ($fields as $info) {
            if ($info['table_key'] === '' && $info['calculated'] && $info['sum_insured']) {
                self::markInputs($info, $fields, $referenced);
            }
        }

        // The same inside a table row (e.g. invoice value feeding the row's sum insured).
        foreach ($fields as $info) {
            if ($info['table_key'] !== '' && $info['calculated'] && $info['sum_insured']) {
                $seenColumns = [];
                self::markInputs($info, $fields, $seenColumns, $info['table_key']);
            }
        }

        // Totals shown on the expiry page: visible sum insured fields no other sum insured is built from.
        $hasTotal = false;
        foreach ($fields as $id => $info) {
            if ($info['table_key'] === '' && $info['sum_insured'] && !$info['hidden'] && !isset($referenced[$info['field_key']])) {
                $fields[$id]['show_on_expiry'] = $hasTotal = true;
            }
        }
        if (!$hasTotal) {
            // Only a table column carries the sum insured: expose its column total.
            foreach ($fields as $info) {
                if ($info['table_key'] !== '' && $info['sum_insured'] && !$info['hidden']) {
                    $key = 'total_' . $info['field_key'];
                    $fields["|$key"] = [
                        'field_key' => $key, 'table_key' => '', 'label' => 'Total ' . $info['label'],
                        'calculated' => true, 'formula' => null, 'derived_from' => [], 'sum_insured' => true,
                        'hidden' => false, 'numeric' => true, 'default_rule' => 'recalculate', 'needs_review' => false,
                        'show_on_expiry' => true, 'table_total' => [$info['table_key'], $info['field_key']],
                    ];
                }
            }
        }

        return ['fields' => $fields, 'tables' => $tables];
    }

    /** Keys referenced by a formula, excluding settings and lookups. */
    public static function references(array $info): array
    {
        preg_match_all('/@((?!settings_|lookup_)[A-Za-z_][A-Za-z0-9_]*)/', (string) $info['formula'], $matches);

        return array_values(array_unique(array_merge($info['derived_from'], $matches[1])));
    }

    private static function markInputs(array $info, array &$fields, array &$seen, string $table = ''): void
    {
        foreach (self::references($info) as $reference) {
            if (isset($seen[$reference])) {
                continue;
            }
            $seen[$reference] = true;
            $id = "$table|$reference";
            if (!isset($fields[$id])) {
                continue;
            }
            if ($fields[$id]['calculated']) {
                self::markInputs($fields[$id], $fields, $seen, $table);
            } elseif ($fields[$id]['numeric'] && !preg_match(self::NEVER_ADD, self::name($fields[$id]))) {
                $fields[$id]['default_rule'] = 'add_deduct';
                $fields[$id]['needs_review'] = false;
            }
        }
    }

    private static function describe(array $field, string $tableKey): array
    {
        $key = (string) $field['value'];
        $formula = is_string($field['defaultValue'] ?? null) ? trim($field['defaultValue']) : '';
        $derived = array_values(array_filter((array) ($field['derivedFrom'] ?? []), 'is_string'));
        $calculated = $derived !== [] || preg_match('/@(?!settings_|lookup_)[A-Za-z_]|\$\d/', $formula) === 1;
        $control = $field['control'] ?? null;
        $type = $field['type'] ?? null;
        $numeric = in_array($control, [null, '', 'input'], true) && $type !== 'textarea';
        $info = [
            'field_key' => $key,
            'table_key' => $tableKey,
            'label' => (string) ($field['label'] ?? $key),
            'calculated' => $calculated,
            'formula' => $calculated ? $formula : null,
            'derived_from' => $derived,
            'hidden' => !empty($field['hidden']),
            'numeric' => $numeric,
            'control' => $control,
            'number' => $type === 'number' || !empty($field['numeric']),
            'show_on_expiry' => false,
            'table_total' => null,
        ];
        $name = self::name($info);
        $info['sum_insured'] = $numeric && preg_match(self::SUM_INSURED, $name) === 1
            && !preg_match('/item[\s_]*sum|per[\s_]*(person|unit)|rate/iu', $name);
        $info['needs_review'] = false;
        if ($calculated) {
            $info['default_rule'] = 'recalculate';
        } elseif ($numeric && preg_match(self::ADDITIVE, $name) && !preg_match(self::NEVER_ADD, $name)
            && ($type === 'number' || !empty($field['numeric']) || $info['sum_insured'])) {
            $info['default_rule'] = 'add_deduct';
        } else {
            $info['default_rule'] = 'keep';
            $info['needs_review'] = $numeric && $type === 'number'
                && preg_match(self::MONEY_LIKE, $name) && !preg_match(self::NEVER_ADD, $name);
        }

        return $info;
    }

    private static function name(array $info): string
    {
        // The trailing timestamp in generated keys is noise.
        return $info['label'] . ' ' . preg_replace('/_\d{6,}/', '', $info['field_key']);
    }

    private static function flatten(array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }
            $result[] = $field;
            if (!empty($field['section_fields'])) {
                array_push($result, ...self::flatten($field['section_fields']));
            }
        }

        return $result;
    }
}
