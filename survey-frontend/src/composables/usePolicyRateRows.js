import { renumberCalculationRows } from '@/lib/calculationRowReferences'

export function usePolicyRateRows(riskPremium) {
    const motorcycleRateRows = () => [
        { field_id: '__group_a', field_key: '__group_a', risk_description: 'Group A', row_type: 'group', group_key: 'group_a', group_label: 'Group A', linked_field: '', rate: null, rate_type: 'percent', sort_order: 1 },
        { field_id: 'as_per_cc_of_motor_cycle_basic_premium', field_key: 'as_per_cc_of_motor_cycle_basic_premium', risk_description: 'as Per CC of Motor Cycle Basic Premium', row_type: 'field', group_key: 'group_a', linked_field: 'cubic_capacity_cc', linked_sort_order: 2, rate: 1.5, rate_type: 'percent', sort_order: 2 },
        { field_id: 'additional_premium_for_vehicle_years_old', field_key: 'additional_premium_for_vehicle_years_old', risk_description: 'Additional Premium for Vehicle Years Old', row_type: 'field', group_key: 'group_a', linked_field: 'year_of_manufacture', linked_sort_order: 1, rate: 0.15, rate_type: 'percent', sort_order: 3 },
        { field_id: 'discount_on_voluntary_excess', field_key: 'discount_on_voluntary_excess', risk_description: 'Discount on Voluntary Excess', row_type: 'field', group_key: 'group_a', linked_field: 'voluntary_excess', linked_sort_order: 8, rate: 2.5, rate_type: 'percent', sort_order: 4 },
        { field_id: 'no_claim_discount_for_years', field_key: 'no_claim_discount_for_years', risk_description: 'No Claim Discount', row_type: 'field', group_key: 'group_a', linked_field: 'no_claim_year', linked_sort_order: 4, rate: 10, rate_type: 'percent', sort_order: 5 },
        { field_id: 'rsd_of_sum_insured', field_key: 'rsd_of_sum_insured', risk_description: 'RSD of Sum Insured', row_type: 'field', group_key: 'group_a', linked_field: 'sum_insured', linked_sort_order: 7, rate: 0.1, rate_type: 'percent', sort_order: 6 },
        { field_id: 'sabotage_terrorism_sum_insured', field_key: 'sabotage_terrorism_sum_insured', risk_description: 'Sabotage/Terrorism Sum Insured', row_type: 'field', group_key: 'group_a', linked_field: 'sum_insured', linked_sort_order: 7, rate: 0.1, rate_type: 'percent', sort_order: 7 },
        { field_id: 'direct_discount', field_key: 'direct_discount', risk_description: 'Direct Discount', row_type: 'field', group_key: 'group_a', linked_field: 'sum_insured', linked_sort_order: 7, rate: 2.5, rate_type: 'percent', sort_order: 8 },
        { field_id: '__subtotal_a', field_key: '__subtotal_a', risk_description: 'Group A Subtotal', row_type: 'subtotal', group_key: 'group_a', linked_field: '', rate: null, rate_type: 'percent', sort_order: 9 },
    ]
    const defaultRateRows = (isMotorcycleProduct = false) =>
        isMotorcycleProduct ? motorcycleRateRows() : []
    const displayRateRow = row => {
        const expression = row.custom_formula_expression
            ? String(row.custom_formula_expression)
                .replace(/#{2,}/g, '#')
                .replace(/@government_type\s*==\s*@government_non_government\b/g, '@government_type==')
                .replace(/([@#][A-Za-z_][A-Za-z0-9_]*)\s*==\s*\1\b/g, '$1==')
            : row.custom_formula_expression
        return { ...row, field_id: row.field_id || row.field_key, custom_formula_expression: expression }
    }
    const hasCalculationRows = rows => rows.some(row => row.particular || row.risk_description || row.field_key)
    const renumberRowsInCurrentOrder = (rows, previousRows = riskPremium.value) =>
        renumberCalculationRows(rows, previousRows)
    const displayRule = rule => ({
        ...rule,
        formula_config: {
            column_labels: {
                min: rule.formula_config?.column_labels?.min ?? 'Min',
                max: rule.formula_config?.column_labels?.max ?? 'Max',
                amount: rule.formula_config?.column_labels?.amount ?? 'Premium Amount',
            },
            match_field: rule.formula_config?.match_field || '',
            column_field: rule.formula_config?.column_field || '',
            column_map: rule.formula_config?.column_map || {},
            dimensions: rule.formula_config?.dimensions || [],
            conditions: (rule.formula_config?.conditions || []).map((row) => ({
                amount: row.amount ?? '', amount_type: row.amount_type || 'number', conditions: row.conditions || {},
            })),
            conditional_field: rule.formula_config?.conditional_field || '',
            conditional_tables: rule.formula_config?.conditional_tables || {},
            travel_matrix: rule.formula_config?.travel_matrix || null,
            rows: (rule.formula_config?.rows || []).map((row) => ({
                id: row.id,
                item: row.item ?? '',
                all_risk: row.all_risk ?? '',
                basic: row.basic ?? '',
                minimum: row.minimum ?? '',
            })),
            tiers: rule.formula_config?.tiers?.map(tier => ({
                min: tier.min ?? '',
                max: tier.max ?? '',
                amount: tier.amount ?? '',
                premium_rate: tier.premium_rate ?? '',
                amount_type: tier.amount_type ?? 'number',
            })) || [],
            direct_value_mode: rule.formula_config?.direct_value_mode || 'numeric',
            direct_value_field: rule.formula_config?.direct_value_field || '',
            direct_value_amount: rule.formula_config?.direct_value_amount ?? '',
            amount: rule.formula_config?.amount ?? '',
            direct_value_labels: {
                value: rule.formula_config?.direct_value_labels?.value ?? 'Value',
                amount: rule.formula_config?.direct_value_labels?.amount ?? 'Premium Amount',
            },
            direct_values: rule.formula_config?.direct_values?.map(item => ({
                value: item.value ?? '',
                amount: item.amount ?? '',
                amount_type: item.amount_type ?? 'number',
            })) || [
                { value: '', amount: '', amount_type: 'number' },
                { value: '', amount: '', amount_type: 'number' },
                { value: '', amount: '', amount_type: 'number' },
            ],
        },
    })
    const apiRule = rule => ({
        ...rule,
        field_key: rule.field_key || `${String(rule.particular || 'formula').toLowerCase().replace(/[^a-z0-9_]+/g, '_')}_${Date.now()}`,
        input_key: rule.input_key || '__manual__',
        section: rule.section || 'comprehensive',
        rule_type: rule.rule_type || 'tier',
        formula_config: {
            column_labels: {
                min: rule.formula_config?.column_labels?.min || 'Min',
                max: rule.formula_config?.column_labels?.max || 'Max',
                amount: rule.formula_config?.column_labels?.amount || 'Premium Amount',
            },
            match_field: rule.formula_config?.match_field || '',
            column_field: rule.formula_config?.column_field || '',
            column_map: rule.formula_config?.column_map || {},
            dimensions: rule.formula_config?.dimensions || [],
            conditions: (rule.formula_config?.conditions || []).map((row) => ({
                amount: row.amount ?? '',
                amount_type: row.amount_type || 'number',
                conditions: row.conditions || {},
            })),
            conditional_field: rule.formula_config?.conditional_field || '',
            conditional_tables: rule.formula_config?.conditional_tables || {},
            travel_matrix: rule.formula_config?.travel_matrix || null,
            rows: (rule.formula_config?.rows || []).map((row) => ({
                id: row.id,
                item: row.item ?? '',
                all_risk: row.all_risk ?? '',
                basic: row.basic ?? '',
                minimum: row.minimum ?? '',
            })),
            tiers: (rule.formula_config?.tiers || []).map(tier => ({
                min: tier.min === '' ? null : Number(tier.min),
                max: tier.max === '' ? null : Number(tier.max),
                amount: Number(tier.amount || 0),
                premium_rate: tier.premium_rate === '' ? null : Number(tier.premium_rate ?? 0),
                amount_type: tier.amount_type || 'number',
            })),
            direct_value_mode: rule.formula_config?.direct_value_mode || 'numeric',
            direct_value_field: rule.formula_config?.direct_value_field || '',
            direct_value_amount: rule.formula_config?.direct_value_amount === '' ? null : rule.formula_config?.direct_value_amount,
            amount: rule.formula_config?.amount === '' ? null : rule.formula_config?.amount,
            direct_value_labels: {
                value: rule.formula_config?.direct_value_labels?.value || 'Value',
                amount: rule.formula_config?.direct_value_labels?.amount || 'Premium Amount',
            },
            direct_values: (rule.formula_config?.direct_values || []).map(item => ({
                value: item.value === '' ? null : item.value,
                amount: item.amount === '' ? null : item.amount,
                amount_type: item.amount_type || 'number',
            })),
        },
    })

    return {
        defaultRateRows,
        displayRateRow,
        hasCalculationRows,
        renumberRowsInCurrentOrder,
        displayRule,
        apiRule,
    }
}
