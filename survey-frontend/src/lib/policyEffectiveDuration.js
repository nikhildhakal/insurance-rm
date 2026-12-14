const DAY_MS = 24 * 60 * 60 * 1000

export const POLICY_EFFECTIVE_MONTHS_KEY = 'policy_effective_months'

export const policyEffectiveFormulaOptions = [
  {
    value: POLICY_EFFECTIVE_MONTHS_KEY,
    label: 'Policy Effective Months',
    control: 'input',
    type: 'number',
    numeric: true,
    readonly: true,
    derived: true,
  },
]

function parseAdDate(value) {
  const match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})$/)
  if (!match) return null

  const year = Number(match[1])
  const month = Number(match[2])
  const day = Number(match[3])
  const timestamp = Date.UTC(year, month - 1, day)
  const date = new Date(timestamp)

  if (
    date.getUTCFullYear() !== year ||
    date.getUTCMonth() !== month - 1 ||
    date.getUTCDate() !== day
  ) {
    return null
  }

  return { year, month, day, timestamp }
}

export function calculatePolicyPeriodDuration(policyPeriodFrom, policyPeriodTo) {
  const start = parseAdDate(policyPeriodFrom)
  const end = parseAdDate(policyPeriodTo)

  if (!start || !end || end.timestamp <= start.timestamp) {
    return { elapsedDays: 0, effectiveMonths: 0 }
  }

  const elapsedDays = Math.floor((end.timestamp - start.timestamp) / DAY_MS)
  const effectiveMonths = Math.ceil(elapsedDays / 30)

  return {
    elapsedDays,
    effectiveMonths: Math.max(0, effectiveMonths),
  }
}

export function addDaysToAdDate(value, days) {
  const date = parseAdDate(value)
  const count = Number(days)
  if (!date || !Number.isFinite(count)) return ''
  return new Date(date.timestamp + count * DAY_MS).toISOString().slice(0, 10)
}

export function policyEffectiveFormulaValues(values = {}) {
  const { effectiveMonths } = calculatePolicyPeriodDuration(
    values.policy_period_from,
    values.policy_period_to,
  )

  return {
    [POLICY_EFFECTIVE_MONTHS_KEY]: effectiveMonths,
  }
}
