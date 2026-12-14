import { describe, it, expect } from 'vitest'
import { useCalculationSheet } from '@/composables/useCalculationSheet'
import { evaluate } from '@/lib/formulaEngine'
import { classFieldTarget } from '@/lib/classFieldTargets'

const row = (sort_order, expression, extra = {}) => ({
  field_key: `row_${sort_order}`,
  sort_order,
  row_type: 'field',
  rate_formula_type: 'custom_formula',
  custom_formula_expression: expression,
  rate_type: 'fixed',
  ...extra,
})

const sheetFor = (rows, policy = {}, extra = {}) => {
  const classFields = ['rate', 'stock', 'kind', 'extra'].map((value) => ({
    value,
    label: value.toUpperCase(),
  }))
  return useCalculationSheet({
    rows,
    policy,
    classFields,
    formulaFieldOptions: classFields,
    formulaOptions: [],
    departmentSettingValues: {},
    ...extra,
  })
}

const keys = (sheet, target) => sheet.missingClassFields(target).map((field) => field.key)

describe('missing class fields', () => {
  it('does not calculate a row while a field it uses is empty', () => {
    const target = row(1, '@stock + 100')
    const sheet = sheetFor([target], {})
    expect(keys(sheet, target)).toEqual(['stock'])
    expect(sheet.calculationAmount(target)).toBe(0)
  })

  it('calculates normally when the fields are filled, including an entered 0', () => {
    const target = row(1, '@stock + 100')
    for (const [stock, amount] of [
      [50, 150],
      [0, 100],
      ['0', 100],
    ]) {
      const sheet = sheetFor([target], { stock })
      expect(keys(sheet, target)).toEqual([])
      expect(sheet.calculationAmount(target)).toBe(amount)
    }
  })

  it('counts the blocked row as 0 in rows below', () => {
    const rows = [row(1, '@stock + 100'), row(2, '$1 + 25'), row(3, 'sum($1:$2) + 1')]
    const sheet = sheetFor(rows, {})
    expect(sheet.calculationAmount(rows[1])).toBe(25)
    expect(sheet.calculationAmount(rows[2])).toBe(26)
    expect(keys(sheet, rows[1])).toEqual([])
  })

  it('ignores empty fields on the condition branch that is not used', () => {
    const target = row(1, '@kind == "a" ? @stock : @extra')
    const sheet = sheetFor([target], { kind: 'a', stock: 10 })
    expect(keys(sheet, target)).toEqual([])
    expect(sheet.calculationAmount(target)).toBe(10)
  })

  it('lets a formula test for emptiness itself', () => {
    const target = row(1, '@extra == null ? 5 : @extra')
    const sheet = sheetFor([target], {})
    expect(keys(sheet, target)).toEqual([])
    expect(sheet.calculationAmount(target)).toBe(5)
  })

  it('lists every empty field once', () => {
    const target = row(1, '@stock * @rate% + @stock')
    expect(keys(sheetFor([target], {}), target)).toEqual(['stock', 'rate'])
  })

  it('leaves approved, locked and manual policies as they were', () => {
    const target = row(1, '@stock + 100')
    for (const policy of [
      { is_approved: true },
      { credit_note_locked: true },
      { calculation_mode: 'manual' },
    ]) {
      const sheet = sheetFor([target], policy)
      expect(keys(sheet, target)).toEqual([])
      expect(sheet.calculationAmount(target)).toBe(100)
    }
  })

  it('ignores fields that are not on the class form', () => {
    const target = row(1, '@elsewhere + 100')
    expect(keys(sheetFor([target], {}), target)).toEqual([])
  })

  it('does not block a per-property field that a property has filled', () => {
    const target = row(1, '@stock + 100')
    const classFields = [{ value: 'stock', label: 'Stock', perProperty: true }]
    const filled = sheetFor([target], { properties: [{ stock: 4 }] }, { classFields })
    expect(keys(filled, target)).toEqual([])
    const empty = sheetFor([target], { properties: [{ stock: '' }] }, { classFields })
    expect(keys(empty, target)).toEqual(['stock'])
  })

  it('reports an empty input of a saved formula', () => {
    const formulaOptions = [
      {
        value: 'f1',
        field_key: 'f1',
        rule_type: 'tier',
        input_key: 'stock',
        formula_config: { tiers: [{ min: 0, max: 100, amount: 7 }] },
      },
    ]
    const selected = row(1, '', { rate_formula_type: 'select_formula', selected_formula_key: 'f1' })
    const referenced = row(2, '#f1 + 1')
    const sheet = sheetFor([selected, referenced], {}, { formulaOptions })
    expect(keys(sheet, selected)).toEqual(['stock'])
    expect(sheet.calculationAmount(selected)).toBe(0)
    expect(keys(sheet, referenced)).toEqual(['stock'])
  })

  it('asks only for what the matching multi-condition row needs', () => {
    const formulaOptions = [
      {
        value: 'm1',
        field_key: 'm1',
        rule_type: 'multi_condition',
        formula_config: {
          conditions: [
            { conditions: { kind: { value: 'a' } }, amount: 3 },
            { conditions: { kind: { value: 'b' }, stock: { min: 0, max: 9 } }, amount: 4 },
          ],
        },
      },
    ]
    const target = row(1, '#m1')
    const a = sheetFor([target], { kind: 'a' }, { formulaOptions })
    expect(keys(a, target)).toEqual([])
    expect(a.calculationAmount(target)).toBe(3)
    expect(keys(sheetFor([target], { kind: 'b' }, { formulaOptions }), target)).toEqual(['stock'])
  })

  it('survives rows that refer to each other', () => {
    const rows = [row(1, '$2 + 1'), row(2, '$1 + 1')]
    expect(() => sheetFor(rows, {}).calculationAmount(rows[0])).not.toThrow()
  })
})

describe('risk nature and property rate', () => {
  const target = row(1, '(@total_sum * (@nature_rate - 0.50)) / 1000')
  const field = { value: 'nature', label: 'Nature of Risk', control: 'property_rates' }
  const sheet = (properties) =>
    sheetFor(
      [target],
      { total_sum: 1500000, nature_rate: null, properties },
      { classFields: [classFieldTarget(field, true)] },
    )

  it('asks for the field instead of calculating a negative premium', () => {
    const empty = sheet([{ nature_rate: null }])
    expect(empty.missingClassFields(target)).toEqual([
      { key: 'nature_rate', label: 'Nature of Risk', linkable: true },
    ])
    expect(empty.calculationAmount(target)).toBe(0)
  })

  it('calculates with the rate filled on the properties', () => {
    for (const properties of [[{ nature_rate: '1.5' }], [{ nature_rate: 1.5 }, { nature_rate: '1.5' }]]) {
      const filled = sheet(properties)
      expect(keys(filled, target)).toEqual([])
      expect(filled.calculationAmount(target)).toBe(1500)
    }
  })

  it('stays blocked while properties have no single rate', () => {
    for (const second of ['', 2]) {
      const mixed = sheet([{ nature_rate: 1.5 }, { nature_rate: second }])
      expect(keys(mixed, target)).toEqual(['nature_rate'])
      expect(mixed.calculationAmount(target)).toBe(0)
    }
  })

  it('maps form controls to the value a formula reads', () => {
    expect(classFieldTarget(field, false)).toMatchObject({ value: 'nature_rate', fieldKey: 'nature' })
    expect(classFieldTarget({ value: 'stock', control: 'input' }, false)).toMatchObject({
      value: 'stock',
      fieldKey: 'stock',
    })
    expect(classFieldTarget({ value: 't', control: 'table' }, false)).toBeNull()
    expect(classFieldTarget({ ...field, readonly: true }, false)).toBeNull()
  })
})

describe('evaluate used references', () => {
  const resolver = { resolveField: () => 1, resolveRow: () => 1, resolveFormula: () => 1 }
  const used = (expression) => {
    const found = []
    evaluate(expression, resolver, 0, undefined, (ref) => found.push(ref.key))
    return found
  }

  it('reports only the references on the path taken', () => {
    expect(used('@a > 0 ? @b : @c')).toEqual(['a', 'b'])
    expect(used('@a > 5 ? @b : (@c > 0 ? #d : @e)')).toEqual(['a', 'c', 'd'])
  })

  it('skips fields compared with null or empty text', () => {
    expect(used('@a == null ? 1 : 2')).toEqual([])
    expect(used('@a != "" ? 1 : 2')).toEqual([])
  })
})
