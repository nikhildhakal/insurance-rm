import { describe, expect, it } from 'vitest'
import { findFormulaRowErrors } from '@/lib/formulaRowErrors'

const row = (n, expression, extra = {}) => ({
  field_key: `r${n}`, row_type: 'field', sort_order: n,
  rate_formula_type: 'custom_formula', custom_formula_expression: expression, ...extra,
})
const check = (rows) =>
  findFormulaRowErrors(rows, {
    formulas: [{ value: 'rate_1', field_key: 'rate_1', token_key: 'rate' }],
    values: { settings_vat: 13, cover: 'yes', total_cost: 100 },
  })
const messages = (rows) => Object.fromEntries([...check(rows)].map(([k, v]) => [k, v.join('; ')]))

describe('findFormulaRowErrors', () => {
  it('accepts working formulas', () => {
    expect(messages([
      row(1, '@cover=="yes"?@total_cost*#rate/1000:0'),
      row(2, '$1*@settings_vat%+@sum_insured/(@cover-3)'),
      row(3, 'sum($1:$2)'),
      row(4, '', { rate_formula_type: 'none' }),
    ])).toEqual({})
  })
  it.each([
    ['@cover*#rate_1 /1000:0', /cannot be read/],
    ['#rate_1**@cover', /cannot be read/],
    ['@1.limit*5', /cannot be read/],
    ['', /empty/],
    ['#missing*2', /#missing/],
    ['$9+1', /\$9 does not exist/],
    ['$1+1', /refers to itself/],
  ])('reports "%s"', (expression, message) => {
    expect(messages([row(1, expression)]).r1).toMatch(message)
  })
  it.each([undefined, null, ''])('stays silent while an input is %s', (blank) => {
    const found = findFormulaRowErrors([row(1, '#missing*@cover')], { values: { cover: blank } })
    expect(found.size).toBe(0)
  })
  it('stays silent for a field that has no value', () => {
    expect(messages([row(1, '@nothing*2')])).toEqual({})
  })
  it('reports once the input is entered, even when it is 0', () => {
    const found = findFormulaRowErrors([row(1, '#missing*@cover')], { values: { cover: 0 } })
    expect(found.get('r1')[0]).toMatch(/#missing/)
  })
  it('reports rows that depend on each other, but not the totals above them', () => {
    const found = messages([row(1, '$2'), row(2, '$1'), row(3, '$1+1')])
    expect(Object.keys(found)).toEqual(['r1', 'r2'])
  })
  it('reports a missing selected formula', () => {
    const rows = [row(1, '', { rate_formula_type: 'select_formula', selected_formula_key: 'gone' })]
    expect(messages(rows).r1).toMatch(/Selected formula/)
  })
})
