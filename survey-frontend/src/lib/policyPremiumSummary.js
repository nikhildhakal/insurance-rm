import { evaluate } from '@/lib/formulaEngine'

// Used only when the Default Stamp Duty company setting is missing.
export const FALLBACK_STAMP_DUTY = 20
// VAT % used when the product has no classwise VAT setting.
export const DEFAULT_VAT_RATE = 13

function number(value) {
  const parsed = Number(String(value ?? '').replace(/,/g, ''))
  return Number.isFinite(parsed) ? parsed : 0
}

// Declared values win over the stored sum_insured, which endorsements can carry over stale.
export function sumInsuredValue(policy = {}) {
  if (policy.__sum_insured_initial_zero) return 0
  const declared = [policy.declared_price_excluding_others_goods, policy.declared_value_of_others_property]
  if (declared.some((value) => value !== undefined && value !== null && value !== '')) {
    return number(declared[0]) + number(declared[1])
  }
  return number(policy.sum_insured)
}

function calculatedValue(key, policy, rows) {
  if (key === 'sum_insured') return sumInsuredValue(policy)
  if (Object.prototype.hasOwnProperty.call(policy || {}, key)) return number(policy[key])
  const row = (rows || []).find((item) => item.field_key === key || item.field_id === key)
  return number(row?.premium_amount)
}

function ageInDays(value) {
  if (!value || typeof value !== 'object') return null
  const units = ['years', 'months', 'days']
  const parsed = units.map((unit) => {
    const raw = value[unit]
    if (raw === '' || raw === null || raw === undefined) return 0
    const parsedValue = Number(raw)
    return Number.isInteger(parsedValue) && parsedValue >= 0 ? parsedValue : null
  })
  if (parsed.includes(null) || !units.some((unit) => value[unit] !== '' && value[unit] != null)) {
    return null
  }
  return parsed[0] * 365 + parsed[1] * 30 + parsed[2]
}

function rowAmount(value) {
  return number(String(value ?? '').replace(/[^0-9.+-]/g, ''))
}

function ageBandLabel(age) {
  const years = Number(age?.years || 0)
  const months = Number(age?.months || 0)
  const days = Number(age?.days || 0)
  return [years ? `${years} year${years === 1 ? '' : 's'}` : '',
    months ? `${months} month${months === 1 ? '' : 's'}` : '',
    days ? `${days} day${days === 1 ? '' : 's'}` : '',
  ].filter(Boolean).join(' ') || '0 days'
}

function buildAgeGroupRows(policy, config) {
  if (!config?.enabled || !config.table_field_key) return []
  const rows = [
    ...(Array.isArray(policy?.[config.table_field_key]) ? policy[config.table_field_key] : []),
    ...(Array.isArray(policy?.properties)
      ? policy.properties.flatMap((property) =>
          Array.isArray(property?.[config.table_field_key])
            ? property[config.table_field_key]
            : [],
        )
      : []),
  ]
  const bands = (config.bands || []).map((band) => ({
    band,
    minDays: ageInDays(band.min_age),
    maxDays: ageInDays(band.max_age),
    sumInsured: 0,
    goatCount: 0,
  }))
  let unmatchedSumInsured = 0
  let unmatchedGoatCount = 0

  rows.forEach((row) => {
    const age = ageInDays(row?.[config.age_field_key])
    const insured = rowAmount(row?.[config.sum_insured_field_key])
    if (age === null) {
      unmatchedSumInsured += insured
      return
    }
    const match = bands.find(
      ({ minDays, maxDays }) =>
        minDays !== null && maxDays !== null && age >= minDays && age <= maxDays,
    )
    if (match) {
      match.sumInsured += insured
      match.goatCount += 1
    } else {
      unmatchedSumInsured += insured
      unmatchedGoatCount += 1
    }
  })

  const result = bands.map(({ band, sumInsured, goatCount }) => {
    const rate = number(band.rate)
    const premium = sumInsured * rate / 100
    return {
      description:
        String(band.label || '').trim() ||
        `${ageBandLabel(band.min_age)} - ${ageBandLabel(band.max_age)}`,
      sum_insured: Number(sumInsured.toFixed(2)),
      goat_count: goatCount,
      rate: Number(rate.toFixed(4)),
      premium_amount: Number(premium.toFixed(2)),
    }
  })
  if (unmatchedSumInsured || unmatchedGoatCount) {
    result.push({
      description: 'Outside configured age ranges',
      sum_insured: Number(unmatchedSumInsured.toFixed(2)),
      goat_count: unmatchedGoatCount,
      rate: null,
      premium_amount: 0,
      unmatched: true,
    })
  }
  return result
}

/**
 * Floating property policies calculate premium per property. Combine those rows
 * into one policy-level set: each row's premium is the sum across properties.
 * Returns null when no property has calculation rows.
 */
export function aggregatePropertyCalculationRows(properties = []) {
  const calculated = (Array.isArray(properties) ? properties : [])
    .map((property) => property?.calculation_data)
    .filter((rows) => Array.isArray(rows) && rows.length)
  if (!calculated.length) return null

  const totals = new Map()
  calculated.forEach((rows) => {
    rows.forEach((row) => {
      if (!row?.field_key) return
      // Round per property first, matching the amounts shown on each property and the schedule.
      const amount = Number(number(row.premium_amount).toFixed(2))
      totals.set(row.field_key, (totals.get(row.field_key) || 0) + amount)
    })
  })
  return calculated[0].map((row) =>
    row?.field_key && row.premium_amount !== null && row.premium_amount !== undefined
      ? { ...row, premium_amount: Number(totals.get(row.field_key).toFixed(2)) }
      : { ...row },
  )
}

export function evaluateSummaryFormula(expression, policy = {}, rows = []) {
  if (!String(expression || '').trim()) return 0
  try {
    const result = evaluate(
      expression,
      { resolveField: (key) => calculatedValue(key, policy, rows) },
      0,
    )
    return Number.isFinite(Number(result)) ? Number(result) : 0
  } catch {
    return 0
  }
}

export function vatRateFor(vatSetting) {
  const raw = vatSetting?.vat_percentage
  return vatSetting && raw !== null && raw !== undefined && raw !== '' ? number(raw) : DEFAULT_VAT_RATE
}

export function hasStampDutyFormula(summary) {
  return String(summary?.stamp_duty?.formula ?? '').trim() !== ''
}

function defaultStampDutyAmount(defaultStampDuty) {
  const amount = Number(defaultStampDuty)
  return defaultStampDuty !== null && defaultStampDuty !== '' && Number.isFinite(amount)
    ? amount
    : FALLBACK_STAMP_DUTY
}

/** Endorsements (anything other than a fresh or renewal policy) carry no stamp duty. */
// Ownership transfers (policy or endorsement) carry stamp duty; other endorsements don't.
export function isStampExempt(policy = {}) {
  const type = policy?.policy_type || 'fresh_policy'
  if (type === 'ownership_transfer' || policy?.endorsement_type === 'ownership_transfer_endorsement') return false
  return !['fresh_policy', 'renewal_policy'].includes(type) || Boolean(policy?.endorsement_type)
}

/**
 * Stamp duty to show: 0 for endorsements, the summary formula's amount when a
 * formula is set, else the Default Stamp Duty company setting.
 */
export function resolveStampDuty(summary, defaultStampDuty) {
  if (summary?.stamp_duty?.exempt) return 0
  if (hasStampDutyFormula(summary)) {
    const amount = Number(summary.stamp_duty.amount)
    if (Number.isFinite(amount)) return amount
  }
  return defaultStampDutyAmount(defaultStampDuty)
}

/** Saved summary total with its stamp duty swapped for resolveStampDuty(). */
// Fixed @ reference for warranty template text: the policy's total premium after VAT and stamp duty.
export const TOTAL_PREMIUM_AFTER_TAX_KEY = 'total_premium_after_tax'
export const TOTAL_PREMIUM_AFTER_TAX_WORDS_EN_KEY = 'total_premium_after_tax_words_en'
export const TOTAL_PREMIUM_AFTER_TAX_WORDS_NE_KEY = 'total_premium_after_tax_words_ne'

export function resolveSummaryTotal(summary, defaultStampDuty) {
  const total = Number(summary?.total?.amount)
  if (summary?.total?.amount === undefined || summary?.total?.amount === null || !Number.isFinite(total)) return null
  if (summary?.stamp_duty?.exempt) return total
  const savedStamp = Number(summary?.stamp_duty?.amount)
  return total - (Number.isFinite(savedStamp) ? savedStamp : 0) + resolveStampDuty(summary, defaultStampDuty)
}

export function buildPolicyPremiumSummary({ settings, rows = [], policy = {}, vatSetting = null, defaultStampDuty = null }) {
  if (!settings || !Array.isArray(rows)) return null

  const eligibleRows = rows
    .filter((row) => ['field', 'subtotal'].includes(row.row_type))
    .slice()
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
  const bySource = new Map()
  eligibleRows.forEach((row) => {
    if (row.field_id) bySource.set(String(row.field_id), row)
    if (row.field_key) bySource.set(String(row.field_key), row)
  })

  const dynamicRows = (settings.dynamic_rows || [])
    .map((config) => {
      const source = String(config.source_field_id || '')
      const row = bySource.get(source)
      if (!row) return null
      return {
        source_field_id: source,
        description: config.description_override || row.risk_description_resolved || row.risk_description || row.field_key || source,
        premium_amount: Number(number(row.premium_amount).toFixed(2)),
        category: config.category || null,
        commissionable: Boolean(config.commissionable ?? config.category === 'premium'),
      }
    })
    .filter(Boolean)

  const legacyPremiumSources = Array.isArray(settings.premium_total?.source_field_ids)
    ? settings.premium_total.source_field_ids.map((source) => String(source))
    : []
  const configuredPremiumSource = String(
    settings.premium_total?.source_field_id ||
      (legacyPremiumSources.includes(String(settings.vat?.base_source_field_id))
        ? settings.vat.base_source_field_id
        : legacyPremiumSources.at(-1) || ''),
  )
  const premiumRow = bySource.get(configuredPremiumSource)
  const ageGroupRows = buildAgeGroupRows(policy, settings.age_group_rate)
  const ageGroupPremium = ageGroupRows.reduce((sum, row) => sum + number(row.premium_amount), 0)
  const premiumTotalAmount = number(premiumRow?.premium_amount) + ageGroupPremium
  const vatRate = vatRateFor(vatSetting)
  const vatAmount = premiumTotalAmount * vatRate / 100
  const stampFormula = String(settings.stamp_duty?.formula || '')
  const stampExempt = isStampExempt(policy)
  const stampAmount = stampExempt
    ? 0
    : stampFormula.trim()
      ? evaluateSummaryFormula(stampFormula, policy, rows)
      : defaultStampDutyAmount(defaultStampDuty)
  const totalAmount = premiumTotalAmount + vatAmount + stampAmount

  return {
    schema_version: 1,
    dynamic_rows: dynamicRows,
    age_group_rows: ageGroupRows,
    premium_total: {
      description: premiumRow?.risk_description_resolved || premiumRow?.risk_description || premiumRow?.field_key || settings.premium_total?.description || 'Total Premium',
      source_field_id: premiumRow ? String(premiumRow.field_id || premiumRow.field_key) : null,
      amount: Number(premiumTotalAmount.toFixed(2)),
    },
    vat: {
      description: settings.vat?.description || 'VAT',
      source: 'classwise_vat_default',
      fiscal_year: vatSetting?.fiscal_year || null,
      rate: Number(vatRate.toFixed(2)),
      base_source_field_id: null,
      base_amount: Number(premiumTotalAmount.toFixed(2)),
      amount: Number(vatAmount.toFixed(2)),
    },
    stamp_duty: {
      description: settings.stamp_duty?.description || 'Stamp Duty',
      formula: stampFormula,
      amount: Number(stampAmount.toFixed(2)),
      exempt: stampExempt,
    },
    total: {
      description: 'Total',
      amount: Number(totalAmount.toFixed(2)),
    },
  }
}
