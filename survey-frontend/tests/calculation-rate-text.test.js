import assert from 'node:assert/strict'
import test from 'node:test'
import { createServer } from 'vite'

test('a bracketed formula shows its referenced rate and settles', async (t) => {
  const server = await createServer({ server: { middlewareMode: true, hmr: false, watch: null }, logLevel: 'silent' })
  t.after(() => server.close())
  const { useCalculationSheet } = await server.ssrLoadModule('/src/composables/useCalculationSheet.js')
  const tier = (amount) => ({ rule_type: 'tier', formula_config: { tiers: [{ min: 0, max: null, amount, amount_type: 'percent' }] }, input_key: 'cc' })
  const row = { field_id: 'r2', field_key: 'r2', sort_order: 2, group_key: 'a', rate_type: 'percent', rate_formula_type: 'custom_formula',
    risk_description: 'थप (#more प्रतिशत)',
    custom_formula_expression: '(@total>2000000 ? (@total-2000000)*#more : 0) * (@calculation_type=="Short period" ? #short : 100%)' }
  const sheet = useCalculationSheet({ rows: [{ row_type: 'group', group_key: 'a' }, row],
    policy: { total: 5000000, cc: 3200, calculation_type: 'short_period', policy_period_days: 5 },
    formulaOptions: [{ field_key: 'more', value: 'more', ...tier(1.12) }, { field_key: 'short', value: 'short', ...tier(10) }],
    formulaFieldOptions: [{ value: 'total', label: 'total' }, { value: 'calculation_type', label: 'calculation type' }] })

  // Same write-back the policy step does: the shown rate and description are stored on the row.
  for (let pass = 0; pass < 3; pass++) {
    assert.equal(sheet.calculationRateText(row), '1.12%')
    row.rate = 1.12
    row.risk_description_resolved = sheet.calculationDescription(row)
  }
  // A large stored rate must not flip the result back and forth.
  row.rate = 3360000
  assert.equal(sheet.calculationRateText(row), '1.12%')
})
