// Setup audit + calculation run for one product, using the app's own calculator.
import { reactive } from 'vue'
import { vi } from 'vitest'

const BUILT_IN_FIELDS = new Set([
  'sum_insured', 'vehicle_age', 'age_of_vehicle', 'travel_insurance_days', 'policy_period_days',
  'policy_effective_months', 'ownership_transfer_charge', 'calculation_type', 'agency',
  'policy_period_from', 'policy_period_to', 'proposal_date',
])
const BASE_AMOUNT = 1000000
const blank = (v) => v === '' || v === null || v === undefined
const tokenKey = (v) => String(v || '').toLowerCase().replace(/[^a-z0-9_]/g, '_')

// Keys the policy screen derives from fields: table column totals and property rates.
function addDerivedFields(fields) {
  for (const field of [...fields.values()]) {
    if (field.control === 'property_rates')
      fields.set(`${field.value}_rate`, { value: `${field.value}_rate`, label: `${field.label} rate`, numeric: true })
    if (field.control !== 'table') continue
    for (const column of field.columns || []) {
      if (column.numeric || column.type === 'number')
        fields.set(`total_${column.value}`, { value: `total_${column.value}`, label: `Total ${column.label}`, numeric: true })
    }
  }
  return fields
}

// Every field key in the product form, including table columns and extra fields.
function collectFields(node, out = new Map()) {
  if (Array.isArray(node)) node.forEach((n) => collectFields(n, out))
  else if (node && typeof node === 'object') {
    if (typeof node.value === 'string' && node.label && node.control && !out.has(node.value))
      out.set(node.value, node)
    Object.values(node).forEach((n) => collectFields(n, out))
  }
  return out
}

function checkFormula(formula, add) {
  const config = formula.formula_config || {}
  const name = `#${formula.field_key}`
  if (config.travel_matrix) return
  if (formula.rule_type === 'tier') {
    const tables = [config.tiers || [], ...Object.values(config.conditional_tables || {})]
    if (!tables.some((t) => t.length)) add('error', `${name} has no tiers`)
    for (const table of tables) {
      table.forEach((tier, i) => {
        if (blank(tier.amount) && blank(tier.premium_rate))
          add('error', `${name} tier ${i + 1} has no amount`)
      })
      const sorted = [...table].sort((a, b) => Number(a.min || 0) - Number(b.min || 0))
      for (let i = 1; i < sorted.length; i++) {
        const { max } = sorted[i - 1]
        const { min } = sorted[i]
        if (blank(max) || blank(min)) continue
        if (Number(min) - Number(max) > 1) add('warning', `${name} gap between ${max} and ${min}`)
        if (Number(min) < Number(max)) add('warning', `${name} tiers overlap at ${min}-${max}`)
      }
    }
  }
  if (formula.rule_type === 'fixed') {
    const values = config.direct_values || []
    if (!values.length) add('error', `${name} has no values`)
    values.forEach((item) => {
      if (blank(item.amount) && blank(item.premium_rate))
        add('error', `${name} value "${item.value}" has no amount`)
    })
  }
  if (formula.rule_type === 'multi_condition') {
    if (!config.conditions?.length) add('error', `${name} has no conditions`)
    config.conditions?.forEach((c, i) => {
      if (blank(c.amount)) add('error', `${name} condition ${i + 1} has no amount`)
    })
  }
  if (formula.rule_type === 'lookup' && (!config.match_field || !config.column_map))
    add('error', `${name} lookup is not configured`)
}

export async function checkProduct(data, product, cases = []) {
  // Fresh modules so the engine's "warn once" memory does not hide repeats.
  vi.resetModules()
  const { useCalculationSheet } = await import('@/composables/useCalculationSheet')
  const { analyze } = await import('@/lib/formulaEngine')
  const { validateFormula } = await import('@/lib/formulaValidator')

  const mine = (list) => list.filter((x) => x.product_id === product.id && x.department_id === product.department_id)
  const rows = mine(data.rows)
  const members = rows.filter((r) => r.row_type !== 'group')
  const formulas = mine(data.formulas)
    .filter((r) => r.field_key && r.particular)
    .map((r) => ({ ...r, value: r.field_key, token_key: tokenKey(r.particular), label: r.particular }))
  const fields = addDerivedFields(collectFields(product.fields))
  const settings = Object.fromEntries(
    data.settings
      .filter((s) => s.department_id === product.department_id)
      .map((s) => [`settings_${s.key}`, Number(s.value) || 0]),
  )
  for (const lookup of data.lookups || []) settings[lookup.token.slice(1)] = lookup.value
  const marine = (data.marine || []).map((r) => ({ value: r.item_name, label: r.item_name, _rate: r }))

  const issues = new Map()
  const addFor = (row) => (severity, problem) => {
    const key = `${row?.id}|${problem}`
    if (!issues.has(key))
      issues.set(key, {
        severity,
        row: row?.sort_order ?? '',
        field: row?.field_key ?? '',
        problem,
        formula: row?.custom_formula_expression ?? '',
      })
  }

  const policy = reactive({})
  const sheet = useCalculationSheet({
    rows,
    rateRows: [],
    policy,
    linkedFieldOptions: [],
    // The policy screen always offers "agency", even when the product form lacks it.
    formulaFieldOptions: [...new Map([['agency', { value: 'agency', label: 'Agency' }], ...fields]).values()],
    formulaOptions: formulas,
    departmentSettingValues: settings,
    marineGoodsOptions: marine,
  })

  // ---- 1. setup audit ----
  const findFormula = (key) => formulas.find((f) => [f.value, f.field_key, f.token_key].includes(key))
  const rowByNumber = (n) => members.find((r) => Number(r.sort_order) === n) || members[n - 1]
  const rowRefs = new Map()
  const usedFormulas = new Map()

  if (!members.length) addFor(null)('error', 'no rate rows configured')
  // Travel products use their own premium table, not this calculator.
  if (members.some((r) => String(r.field_key).startsWith('travel_benefit_'))) {
    addFor(null)('warning', 'travel premium table is not covered by this test')
    return [...issues.values()]
  }

  for (const row of members) {
    const add = addFor(row)
    const type = row.rate_formula_type
    const expression = type === 'custom_formula' ? String(row.custom_formula_expression || '') : ''
    if (type === 'custom_formula' && !expression.trim()) add('error', 'custom formula is empty')
    if (type === 'select_formula' && !findFormula(row.selected_formula_key) &&
      !rows.some((r) => r.field_key === row.selected_formula_key))
      add('error', `selected formula "${row.selected_formula_key || ''}" does not exist`)
    if (type === 'default_value' && blank(row.default_value)) add('error', 'default value is empty')

    validateFormula(expression).forEach((problem) => add('error', problem))
    const text = sheet.normalizeFormulaReferences(`${expression} ${row.risk_description || ''}`)
    for (const [, key] of text.matchAll(/#([A-Za-z_]\w*)/g)) {
      const formula = findFormula(key)
      if (formula) usedFormulas.set(formula.field_key, row)
      else add('error', `unknown formula #${key} (calculates as 0)`)
    }
    for (const [, key] of text.matchAll(/@([A-Za-z_]\w*)/g)) {
      if (fields.has(key) || BUILT_IN_FIELDS.has(key) || key in settings) continue
      const hint = key.startsWith('total_') && fields.has(key.slice(6))
        ? ' (the table column is not marked numeric, so no total is made)' : ''
      add(expression.includes(`@${key}`) ? 'error' : 'warning', `unknown field @${key}${hint}`)
    }
    const refs = []
    for (const ref of analyze(expression).refs.filter((r) => r.kind === 'row')) {
      const target = rowByNumber(ref.rowNumber)
      if (!target) add('error', `row $${ref.rowNumber} does not exist`)
      else if (target === row) add('error', `row $${ref.rowNumber} refers to itself`)
      else refs.push(target)
    }
    rowRefs.set(row, refs)
    if (members.some((r) => r !== row && Number(r.sort_order) === Number(row.sort_order)))
      add('warning', `row number ${row.sort_order} is used twice, so $${row.sort_order} is ambiguous`)
  }
  const reaches = (from, goal, seen = new Set()) =>
    (rowRefs.get(from) || []).some(
      (next) => next === goal || (!seen.has(next) && reaches(next, goal, seen.add(next))),
    )
  members.forEach((row) => reaches(row, row) && addFor(row)('error', 'circular row reference'))
  for (const [key, row] of usedFormulas) checkFormula(findFormula(key), addFor(row))

  // ---- 2. calculation run ----
  const baseInputs = (amount = BASE_AMOUNT) => {
    const inputs = {
      calculation_type: 'annual',
      policy_period_from: '2026-01-01',
      policy_period_to: '2027-01-01',
      declared_price_excluding_others_goods: amount,
    }
    for (const [key, field] of fields) {
      if (key in inputs) continue
      if (field.options?.length) inputs[key] = field.options[0].value
      else if (field.numeric || field.type === 'number') inputs[key] = amount
    }
    for (const row of members) if (row.linked_field) inputs[row.linked_field] ??= amount
    return inputs
  }
  // One input changed at a time: period type, each option, each tier boundary.
  const variations = [{}, { calculation_type: 'pro_rata', policy_period_to: '2026-07-01' },
    { calculation_type: 'short_period', policy_period_to: '2026-03-01' }]
  for (const [key, field] of fields) field.options?.forEach((o) => variations.push({ [key]: o.value }))
  for (const formula of formulas) {
    const config = formula.formula_config || {}
    const tiers = [...(config.tiers || []), ...Object.values(config.conditional_tables || {}).flat()]
    for (const bound of tiers.flatMap((t) => [t.min, t.max]))
      if (!blank(bound) && formula.input_key) variations.push({ [formula.input_key]: bound })
    config.direct_values?.forEach((d) => formula.input_key && variations.push({ [formula.input_key]: d.value }))
    config.conditions?.forEach((c) =>
      variations.push(Object.fromEntries(Object.entries(c.conditions || {}).map(
        ([key, cond]) => [key, blank(cond?.value) ? (blank(cond?.min) ? cond?.max : cond.min) : cond.value],
      ))))
  }

  // Values the formulas compare against, e.g. @cover=="Yes".
  for (const row of members) {
    const text = sheet.normalizeFormulaReferences(String(row.custom_formula_expression || ''))
    for (const [, key, value] of text.matchAll(/@([A-Za-z_]\w*)\s*={1,2}\s*"([^"]*)"/g))
      variations.push({ [key]: value })
  }

  const setPolicy = (inputs) => {
    Object.keys(policy).forEach((key) => delete policy[key])
    Object.assign(policy, inputs)
  }
  let current = null
  const spy = vi.spyOn(console, 'warn').mockImplementation((message, detail) => {
    if (!String(message).startsWith('[formulaEngine]') || !current) return
    const what = String(message).replace('[formulaEngine] ', '')
    // An unfilled optional field is expected with generated inputs.
    if (what === 'unresolved field') return
    const own = sheet.normalizeFormulaReferences(String(current.custom_formula_expression || ''))
    if (detail?.expression && detail.expression !== own)
      addFor(current)('error', `depends on a broken formula (${what}): ${detail.expression}`)
    else addFor(current)('error', `${what}: ${detail?.ref || detail?.error || detail?.result || detail?.unknown || ''}`)
  })
  const nonZero = new Set()
  const base = baseInputs()
  // Repeat with an empty agency and with small and very large amounts.
  const bases = [base, { ...base, agency: '' }]
  for (const amount of [1000, 500000000]) bases.push({ ...baseInputs(amount), agency: '' })
  for (const inputs of bases.flatMap((b) => variations.map((change) => ({ ...b, ...change })))) {
    setPolicy(inputs)
    for (const row of members) {
      current = row
      try {
        const amount = Number(sheet.calculationAmount(row))
        if (!Number.isFinite(amount)) addFor(row)('error', 'amount is not a number')
        else if (amount !== 0) nonZero.add(row)
      } catch (error) {
        addFor(row)('error', `calculation crashed: ${error.message}`)
      }
    }
  }
  current = null
  members
    .filter((row) => !nonZero.has(row))
    .forEach((row) => {
      const unset = !['custom_formula', 'select_formula', 'default_value'].includes(row.rate_formula_type) &&
        !Number(row.rate) && !/#[A-Za-z_]/.test(row.risk_description || '')
      addFor(row)('warning', unset ? 'no formula or rate is set up' : 'amount was 0 in every generated scenario')
    })

  // ---- 3. expected values supplied by a person ----
  for (const testCase of cases) {
    setPolicy({ ...base, ...testCase.inputs })
    for (const [number, expected] of Object.entries(testCase.expected)) {
      const row = members.find((r) => Number(r.sort_order) === Number(number))
      if (!row) {
        addFor(null)('error', `case "${testCase.name}": row ${number} does not exist`)
        continue
      }
      const got = Number(sheet.calculationAmount(row))
      if (!(Math.abs(got - Number(expected)) <= 0.01))
        addFor(row)('error', `case "${testCase.name}": expected ${expected}, got ${got.toFixed(2)}`)
    }
  }
  spy.mockRestore()
  return [...issues.values()]
}
