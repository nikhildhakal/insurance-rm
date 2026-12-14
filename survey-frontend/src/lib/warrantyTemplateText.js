// Fills @field_key references in warranty / general template text with the policy's values.
// Used when a template is picked, again right before warranties are saved, and by schedules
// as a fallback for text saved before references were filled in.
import { toCurrency, toWords } from 'to-words'
import {
  TOTAL_PREMIUM_AFTER_TAX_KEY,
  TOTAL_PREMIUM_AFTER_TAX_WORDS_EN_KEY,
  TOTAL_PREMIUM_AFTER_TAX_WORDS_NE_KEY,
  resolveSummaryTotal,
} from '@/lib/policyPremiumSummary'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { formatScheduleDate } from '@/lib/dateFormats'

export const WARRANTY_TEXT_KEYS = ['general_template', 'warranty_template', 'risk_and_situation']

// Nepali text uses the plain keys (as saved before languages existed); English adds "_en".
export const warrantyKey = (key, language) => (language === 'en' ? `${key}_en` : key)

// Warranty text for a schedule's language, falling back to the other language when that one is
// empty (older policies kept a single text, e.g. English marine wording under the plain key).
export function warrantyText(warranties, key, language) {
  const own = String(warranties?.[warrantyKey(key, language)] ?? '').trim()
  if (own) return own
  return String(warranties?.[warrantyKey(key, language === 'en' ? 'ne' : 'en')] ?? '').trim()
}

const TOKEN_PATTERN = /@([A-Za-z_][A-Za-z0-9_]*)/g

const BS_DATE_KEYS = new Set(['policy_period_from_bs', 'policy_period_to_bs'])

// Same conversions as the marine schedule (English) and tax invoice (Nepali) amounts in words.
const fixedTextValues = {
  [TOTAL_PREMIUM_AFTER_TAX_KEY]: (total) =>
    total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
  [TOTAL_PREMIUM_AFTER_TAX_WORDS_EN_KEY]: (total) =>
    toWords(total, { localeCode: 'en-IN', currency: true, ignoreDecimal: false })
      .replaceAll('Arab', 'Arba')
      .replaceAll('Kharab', 'Kharba'),
  [TOTAL_PREMIUM_AFTER_TAX_WORDS_NE_KEY]: (total) => toCurrency(total, { localeCode: 'ne-NP' }),
}

// Display text for one field value, from the shared formatter (lib/fieldValueFormatter.js).
export function fieldDisplayValue(field, rawValue, { lookups, language = 'ne' } = {}) {
  return formatFieldValue(field?.control ?? null, rawValue, { language, lookups, options: field?.options ?? [] })
}

export const hasTemplateReferences = (text) => /@[A-Za-z_]/.test(String(text ?? ''))

/**
 * The policy values a template's @references print, as one comparable string ('' without references):
 * it changes when filling the template in again would print something different.
 * @param {string} text template text
 * @param {object} policy values keyed by field key
 */
export function templateReferenceSignature(text, policy = {}) {
  const keys = [...new Set([...String(text ?? '').matchAll(TOKEN_PATTERN)].map((match) => match[1]))]
  if (!keys.length) return ''
  // The premium totals come from the policy summary, not a policy key of their own.
  return JSON.stringify(
    keys.map((key) => (Object.hasOwn(fixedTextValues, key) ? policy?.policy_summary : policy?.[key]) ?? null),
  )
}

/**
 * @param {string} text
 * @param {{ fields?: Array, policy?: object, defaultStampDuty?: number|null, lookups?: object, language?: string }} context
 *   fields: product form fields (labels/options); policy: values keyed by field key;
 *   lookups: provinces, districts, municipalities used to name address parts (see addressText.js).
 * A product field wins over the fixed values; a key that is neither a field, a fixed value
 * nor a policy value is left as typed.
 */
export function resolveTemplateText(text, { fields = [], policy = {}, defaultStampDuty = null, lookups, language = 'ne' } = {}) {
  const display = (field, value) => fieldDisplayValue(field, value, { lookups, language })
  const source = String(text ?? '')
  if (!hasTemplateReferences(source)) return source
  let total
  const totalAfterTax = () => {
    if (total === undefined) {
      const value = resolveSummaryTotal(policy?.policy_summary, defaultStampDuty)
      total = value === null ? null : Math.round(value * 100) / 100
    }
    return total
  }

  return source.replace(TOKEN_PATTERN, (token, key) => {
    const field = (fields || []).find((item) => item?.value === key)
    if (field) return display(field, policy?.[key])
    if (Object.hasOwn(fixedTextValues, key)) {
      const amount = totalAfterTax()
      return amount === null ? '' : fixedTextValues[key](amount)
    }
    if (policy && Object.hasOwn(policy, key)) {
      // B.S. policy period dates print in the company's Nepali date format.
      if (BS_DATE_KEYS.has(key)) return formatScheduleDate(policy[key], 'bs')
      return display(null, policy[key])
    }
    return token
  })
}

// Returns a copy of the warranties with every template text filled in.
export function resolveWarrantiesText(warranties, context) {
  const next = { ...warranties }
  WARRANTY_TEXT_KEYS.flatMap((key) => [key, warrantyKey(key, 'en')]).forEach((key) => {
    if (typeof next[key] === 'string') next[key] = resolveTemplateText(next[key], context)
  })
  return next
}
