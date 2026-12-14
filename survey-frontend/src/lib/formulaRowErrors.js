// Finds risk & premium rows whose formula cannot work, whatever the policy values are.
// A formula that correctly calculates 0 is not an error.
// A row stays silent until every policy value its formula reads has been entered.
import { analyze, evaluate } from '@/lib/formulaEngine'

const BUILT_IN_FIELDS = new Set([
  'sum_insured', 'vehicle_age', 'age_of_vehicle', 'travel_insurance_days', 'policy_period_days',
  'policy_effective_months', 'ownership_transfer_charge', 'calculation_type', 'agency',
  'policy_period_from', 'policy_period_to', 'proposal_date',
])

// Any numbers will do: only whether the text can be read matters.
const placeholder = {
  resolveRow: () => 2,
  resolveRange: () => 2,
  resolveField: () => 3,
  resolveFormula: () => 5,
}

// Returns Map(field_key -> messages) for the rows that have a problem.
export function findFormulaRowErrors(
  rows,
  { formulas = [], values = {}, normalize = (text) => text } = {},
) {
  const members = (rows || []).filter((row) => row.row_type !== 'group')
  const formulaKeys = new Set(formulas.flatMap((f) => [f.value, f.field_key, f.token_key]))
  const rowByNumber = (n) => members.find((r) => Number(r.sort_order) === n) || members[n - 1]
  const references = new Map()
  const errors = new Map()
  const waiting = new Set()
  const entered = (key) => BUILT_IN_FIELDS.has(key) || (values[key] ?? '') !== ''
  const add = (row, message) => {
    const list = errors.get(row.field_key) || []
    if (!list.includes(message)) errors.set(row.field_key, [...list, message])
  }

  for (const row of members) {
    if (
      row.rate_formula_type === 'select_formula' &&
      !formulaKeys.has(row.selected_formula_key) &&
      !members.some((item) => item.field_key === row.selected_formula_key)
    )
      add(row, `Selected formula "${row.selected_formula_key || ''}" was not found.`)
    if (row.rate_formula_type !== 'custom_formula') continue

    const expression = normalize(String(row.custom_formula_expression || '')).trim()
    if (!expression) {
      add(row, 'Formula is empty.')
      continue
    }
    let readable = true
    evaluate(expression, placeholder, 0, () => (readable = false))
    if (!readable) add(row, 'Formula cannot be read. Check "?", ":", brackets and operators.')

    const targets = []
    for (const ref of analyze(expression).refs) {
      if (ref.kind === 'formula' && !formulaKeys.has(ref.key))
        add(row, `Saved formula #${ref.key} was not found.`)
      if (ref.kind === 'field' && !entered(ref.key)) waiting.add(row)
      if (ref.kind !== 'row') continue
      const target = rowByNumber(ref.rowNumber)
      if (!target) add(row, `Row $${ref.rowNumber} does not exist.`)
      else if (target === row) add(row, `Row $${ref.rowNumber} refers to itself.`)
      else targets.push(target)
    }
    references.set(row, targets)
  }

  const reaches = (from, goal, seen = new Set()) =>
    (references.get(from) || []).some(
      (next) => next === goal || (!seen.has(next) && reaches(next, goal, seen.add(next))),
    )
  for (const row of members)
    if (reaches(row, row)) add(row, 'Rows refer to each other in a loop.')

  for (const row of waiting) errors.delete(row.field_key)

  return errors
}
