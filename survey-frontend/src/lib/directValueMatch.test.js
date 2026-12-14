import { describe, it, expect } from 'vitest'
import { matchDirectValueRow } from '@/lib/directValueMatch'
import { useCalculationSheet } from '@/composables/useCalculationSheet'

const rows = (...values) => values.map((value, index) => ({ value, amount: index + 1 }))

describe('matchDirectValueRow', () => {
  it('matches text ignoring case, spaces, underscores and dashes', () => {
    const table = rows('Class I', 'Class II')
    expect(matchDirectValueRow(table, 'class-ii')?.amount).toBe(2)
    expect(matchDirectValueRow(table, 'CLASS_I')?.amount).toBe(1)
  })

  it('compares numbers as numbers', () => {
    const table = rows('1', '5.0', '10,00,000')
    expect(matchDirectValueRow(table, 1)?.amount).toBe(1)
    expect(matchDirectValueRow(table, '5')?.amount).toBe(2)
    expect(matchDirectValueRow(table, 1000000)?.amount).toBe(3)
    expect(matchDirectValueRow(table, '1,000,000')?.amount).toBe(3)
  })

  it('does not treat text as a number', () => {
    expect(matchDirectValueRow(rows('Class 1'), 1)).toBeUndefined()
  })

  it('falls back to a blank-value row when nothing else matches', () => {
    const table = [
      { value: '2', amount: 1.5 },
      { value: '', amount: 3.7 },
    ]
    expect(matchDirectValueRow(table, 2)?.amount).toBe(1.5)
    expect(matchDirectValueRow(table, 1000000000)?.amount).toBe(3.7)
    expect(matchDirectValueRow(table, '')?.amount).toBe(3.7)
  })

  it('prefers an exact match over a blank row listed first', () => {
    const table = [
      { value: '', amount: 3.7 },
      { value: '2', amount: 1.5 },
    ]
    expect(matchDirectValueRow(table, 2)?.amount).toBe(1.5)
  })

  it('returns nothing when no row matches and there is no blank row', () => {
    expect(matchDirectValueRow(rows('Basic Premium'), 1000000000)).toBeUndefined()
    expect(matchDirectValueRow(undefined, 1)).toBeUndefined()
  })
})

describe('Direct Value rule in the calculation sheet', () => {
  const sheetFor = (directValues, policy) => {
    const classFields = [{ value: 'tsi', label: 'TSI' }]
    return useCalculationSheet({
      rows: [],
      policy,
      classFields,
      formulaFieldOptions: classFields,
      formulaOptions: [
        {
          value: 'rate',
          field_key: 'rate',
          rule_type: 'fixed',
          input_key: 'tsi',
          formula_config: { direct_values: directValues },
        },
      ],
      departmentSettingValues: {},
    })
  }
  const row = {
    field_key: 'row_1',
    sort_order: 1,
    row_type: 'field',
    rate_formula_type: 'custom_formula',
    custom_formula_expression: '@tsi * #rate / 1000',
    rate_type: 'fixed',
  }

  it('applies a blank-value row as a flat rate on a numeric input', () => {
    const sheet = sheetFor([{ value: '', amount: '3.70', amount_type: 'number' }], {
      tsi: 1000000000,
    })
    expect(sheet.calculationAmount(row)).toBe(3700000)
  })

  it('matches a numeric input written with commas', () => {
    const sheet = sheetFor([{ value: '10,00,000', amount: '2', amount_type: 'number' }], {
      tsi: 1000000,
    })
    expect(sheet.calculationAmount(row)).toBe(2000)
  })
})
