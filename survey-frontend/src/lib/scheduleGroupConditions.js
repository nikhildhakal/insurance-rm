import { normalizePolicyOptionText } from '@/components/policies/data/policyProductionFields'

// Calculation groups can carry a visibility rule in their label, e.g.
// "सवारी साधनको क्षति ... वापत:@motorcycle_insurance_type==Comprehensive".
// The calculation step hides groups whose rule does not match the policy;
// schedules built from saved rows must do the same and never print the rule.
const GROUP_CONDITION_PATTERN = /@([A-Za-z_][A-Za-z0-9_]*)\s*==\s*([^+\-*/%()<>=!?:\s]+)/u
const GROUP_CONDITION_PATTERN_GLOBAL = new RegExp(GROUP_CONDITION_PATTERN.source, 'gu')

const groupExpression = (row) => String(row?.group_label || row?.risk_description || '')

export const stripGroupCondition = (label) =>
  String(label ?? '')
    .replace(GROUP_CONDITION_PATTERN_GLOBAL, '')
    .replace(/\s{2,}/gu, ' ')
    .trim()

const comparable = (value) => {
  const raw =
    value && typeof value === 'object'
      ? (value.value ?? value.label ?? value.id ?? value.key ?? '')
      : value
  return normalizePolicyOptionText(raw).replace(/[^a-z0-9]/g, '')
}

// Policy form values may be saved under the plain key or with a generated
// suffix (e.g. motorcycle_insurance_type_1789...).
const policyValue = (policyData, key) => {
  if (!policyData || typeof policyData !== 'object') return undefined
  const present = (value) => value !== undefined && value !== null && value !== ''
  if (present(policyData[key])) return policyData[key]
  const suffixedKey = Object.keys(policyData).find(
    (item) => item.startsWith(`${key}_`) && present(policyData[item]),
  )
  return suffixedKey ? policyData[suffixedKey] : undefined
}

const groupMatchesPolicy = (row, policyData) => {
  const expression = groupExpression(row)
  // Ternary expressions are premium formulas, not visibility rules.
  if (/\?.*:/su.test(expression)) return true
  const match = expression.match(GROUP_CONDITION_PATTERN)
  if (!match) return true
  const actual = policyValue(policyData, match[1])
  // Without a saved value we cannot decide, so keep the group.
  if (actual === undefined) return true
  return comparable(actual) === comparable(match[2])
}

export const applyScheduleGroupConditions = (rows, policyData) => {
  if (!Array.isArray(rows) || !rows.length) return Array.isArray(rows) ? rows : []

  const hiddenGroupKeys = new Set(
    rows
      .filter((row) => row?.row_type === 'group' && !groupMatchesPolicy(row, policyData))
      .map((row) => row.group_key)
      .filter(Boolean),
  )

  return rows
    .filter((row) => !(row?.group_key && hiddenGroupKeys.has(row.group_key)))
    .map((row) =>
      row?.row_type === 'group'
        ? {
            ...row,
            group_label: row.group_label ? stripGroupCondition(row.group_label) : row.group_label,
            risk_description: row.risk_description
              ? stripGroupCondition(row.risk_description)
              : row.risk_description,
          }
        : row,
    )
}
