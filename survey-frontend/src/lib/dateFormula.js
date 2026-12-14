import NepaliDate from 'nepali-date-converter'
import { evaluateFormula } from '@/lib/formulaEval'
import { policyEffectiveFormulaValues } from '@/lib/policyEffectiveDuration'

const DATE_TOKEN = /@([a-zA-Z0-9_]+)/g
const DATE_FUNC = /\b(days|months|ceilmonths|years)\s*\(\s*@([a-zA-Z0-9_]+)\s*-\s*@([a-zA-Z0-9_]+)\s*\)/gi
const AD_DATE_KEYS = new Set(['policy_period_from', 'policy_period_to'])
const BS_DATE_KEYS = new Set([
  'proposal_date',
  'issue_date',
  'risk_start_date',
  'registration_date',
])

function dateControlFor(key, field) {
  if (field?.control === 'date' || field?.control === 'nepaliDate') return field.control
  if (AD_DATE_KEYS.has(key)) return 'date'
  if (String(key).endsWith('_ad')) return 'date'
  if (BS_DATE_KEYS.has(key)) return 'nepaliDate'
  return null
}

function dateParts(value, bs) {
  if (bs) {
    const match = String(value || '').match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/)
    if (!match) return null
    return { year: +match[1], month: +match[2] - 1, day: +match[3] }
  }
  const match = String(value || '').match(/^(\d{4})-(\d{1,2})-(\d{1,2})/)
  if (!match) return null
  return { year: +match[1], month: +match[2] - 1, day: +match[3] }
}

function monthsSince(value, bs) {
  const start = dateParts(value, bs)
  if (!start) return null
  const today = bs ? new NepaliDate() : new Date()
  const end = bs
    ? { year: today.getYear(), month: today.getMonth(), day: today.getDate() }
    : { year: today.getFullYear(), month: today.getMonth(), day: today.getDate() }
  let months = (end.year - start.year) * 12 + end.month - start.month
  if (end.day < start.day) months -= 1
  return Math.max(0, months)
}

function resolveDateOperand(key, otherKey, fieldMap, values) {
  if (key === 'today') {
    const otherControl =
      otherKey === 'today' ? null : dateControlFor(otherKey, fieldMap.get(otherKey))
    const bs = otherControl === 'nepaliDate'
    const today = bs ? new NepaliDate() : new Date()
    return bs
      ? { year: today.getYear(), month: today.getMonth(), day: today.getDate(), bs: true }
      : { year: today.getFullYear(), month: today.getMonth(), day: today.getDate(), bs: false }
  }
  const control = dateControlFor(key, fieldMap.get(key))
  const bs = control === 'nepaliDate'
  const parts = dateParts(values?.[key], bs)
  return parts ? { ...parts, bs } : null
}

function toGregorianDate(parts) {
  if (!parts) return null
  if (parts.bs) {
    try {
      const nd = new NepaliDate(parts.year, parts.month, parts.day)
      return typeof nd.toJsDate === 'function' ? nd.toJsDate() : null
    } catch {
      return null
    }
  }
  const d = new Date(parts.year, parts.month, parts.day)
  return Number.isNaN(d.getTime()) ? null : d
}

function diffDays(dateA, dateB) {
  if (!dateA || !dateB) return null
  const utcA = Date.UTC(dateA.getFullYear(), dateA.getMonth(), dateA.getDate())
  const utcB = Date.UTC(dateB.getFullYear(), dateB.getMonth(), dateB.getDate())
  return Math.round((utcA - utcB) / 86400000)
}

function diffThirtyDayMonths(dateA, dateB) {
  const days = diffDays(dateA, dateB)
  if (days === null) return null
  return Math.sign(days) * Math.floor(Math.abs(days) / 30)
}

function diffThirtyDayMonthsRoundedUp(dateA, dateB) {
  const days = diffDays(dateA, dateB)
  if (days === null || days <= 0) return 0
  return Math.ceil(days / 30)
}

function diffCalendarYears(dateA, dateB) {
  if (!dateA || !dateB) return null
  let years = dateA.getFullYear() - dateB.getFullYear()
  const beforeAnniversary =
    dateA.getMonth() < dateB.getMonth() ||
    (dateA.getMonth() === dateB.getMonth() && dateA.getDate() < dateB.getDate())
  if (beforeAnniversary) years -= 1
  return years
}

function applyDateFunctions(expression, values, fieldMap) {
  return String(expression).replace(DATE_FUNC, (match, fn, leftKey, rightKey) => {
    const dateA = toGregorianDate(resolveDateOperand(leftKey, rightKey, fieldMap, values))
    const dateB = toGregorianDate(resolveDateOperand(rightKey, leftKey, fieldMap, values))
    if (!dateA || !dateB) return '0'
    const fnName = fn.toLowerCase()
    const result =
      fnName === 'days'
        ? diffDays(dateA, dateB)
        : fnName === 'months'
          ? diffThirtyDayMonths(dateA, dateB)
          : fnName === 'ceilmonths'
            ? diffThirtyDayMonthsRoundedUp(dateA, dateB)
            : Math.abs(diffCalendarYears(dateA, dateB))
    return result === null ? '0' : `(${result})`
  })
}

export function evaluateDateAwareFormula(expression, values, fields = []) {
  if (!expression) return null
  const fieldMap = new Map(fields.map((field) => [field.value, field]))
  const expr = applyDateFunctions(expression, values, fieldMap)
  const formulaValues = { ...values, ...policyEffectiveFormulaValues(values) }
  expr.replace(DATE_TOKEN, (token, key) => {
    const control = dateControlFor(key, fieldMap.get(key))
    if (!control) return token
    const months = monthsSince(values?.[key], control === 'nepaliDate')
    formulaValues[key] = months === null ? 0 : months
    return token
  })
  return evaluateFormula(expr, formulaValues)
}

export function formatMonthValue(value) {
  return value === '' || value === null || value === undefined ? '' : `${value}`
}
