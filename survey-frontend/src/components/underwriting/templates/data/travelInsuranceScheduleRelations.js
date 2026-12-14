import {
  buildEnglishMiscellaneousScheduleData,
  commonEnglishMiscellaneousScheduleRelations,
  firstEnglishScheduleValue,
  formatEnglishAmount,
  formatEnglishDate,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { scheduleInsuredPartyRelations } from '@/components/underwriting/templates/data/scheduleInsuredPartyRelations'
import { resolveScheduleAgentDoCodes } from '@/components/underwriting/templates/data/agentScheduleIdentity'

const travelSpecificRelations = [
  {
    target: 'dateOfBirth',
    sources: ['policy.date_of_birth', 'policy.insured_date_of_birth', 'client.date_of_birth'],
    prefixes: ['date_of_birth', 'insured_date_of_birth', 'dob'],
    labelPattern: /date.*birth|birth.*date|\bdob\b/i,
    format: formatEnglishDate,
  },
  {
    target: 'passportNumber',
    sources: ['policy.passport_number', 'policy.passport_no', 'client.passport_number'],
    prefixes: ['passport_number', 'passport_no'],
    labelPattern: /passport.*(?:no|number)/i,
  },
  {
    target: 'phoneNumber',
    sources: ['policy.phone_number', 'policy.mobile_number', 'client.mobile', 'client.phone'],
    prefixes: ['phone_number', 'mobile_number', 'contact_number'],
    labelPattern: /phone|mobile|contact.*number/i,
  },
  {
    target: 'plan',
    sources: ['policy.plan', 'policy.travel_plan'],
    prefixes: ['plan', 'travel_plan'],
    labelPattern: /(?:travel\s*)?plan/i,
  },
  {
    target: 'package',
    sources: ['policy.package', 'policy.travel_package'],
    prefixes: ['package', 'travel_package'],
    labelPattern: /package/i,
  },
  {
    target: 'area',
    sources: ['policy.area', 'policy.travel_area'],
    prefixes: ['area', 'travel_area'],
    labelPattern: /travel.*area|^area$/i,
  },
  {
    target: 'country',
    sources: ['policy.country', 'policy.destination_country', 'policy.travel_country'],
    prefixes: ['country', 'destination_country', 'travel_country'],
    labelPattern: /country|destination/i,
  },
  {
    target: 'billNumber',
    sources: ['policy.bill_number', 'policy.invoice_number'],
    prefixes: ['bill_number', 'invoice_number'],
    labelPattern: /bill.*(?:no|number)|invoice.*(?:no|number)/i,
  },
  {
    target: 'numberOfDays',
    sources: ['policy.number_of_days', 'policy.no_of_days', 'policy.travel_days'],
    prefixes: ['number_of_days', 'no_of_days', 'travel_days'],
    labelPattern: /(?:number|no).*days|travel.*days/i,
  },
  {
    target: 'foreignPremium',
    sources: ['policy.foreign_premium', 'policy.premium_in_foreign_currency'],
    prefixes: ['foreign_premium', 'premium_in_foreign_currency', 'premium_euro'],
    labelPattern: /foreign.*premium|premium.*(?:euro|usd|currency)/i,
  },
  {
    target: 'foreignCurrency',
    sources: ['policy.foreign_currency', 'policy.premium_currency'],
    prefixes: ['foreign_currency', 'premium_currency'],
    labelPattern: /foreign.*currency|premium.*currency/i,
  },
  {
    target: 'premiumPerPerson',
    sources: ['policy.premium_per_person', 'policy.person_premium'],
    prefixes: ['premium_per_person', 'person_premium'],
    labelPattern: /premium.*person|person.*premium/i,
  },
  {
    target: 'coverageNote',
    sources: ['policy.coverage_note', 'policy.remarks', 'policy.description'],
    prefixes: ['coverage_note', 'travel_coverage_note', 'remarks'],
    labelPattern: /coverage.*note|annual.*coverage|remarks/i,
  },
]

const parseDate = (value) => {
  const text = String(value ?? '').trim()
  const iso = text.match(/^(\d{4})-(\d{2})-(\d{2})/)
  if (iso) return new Date(Date.UTC(Number(iso[1]), Number(iso[2]) - 1, Number(iso[3])))
  const display = text.match(/^(\d{2})\/(\d{2})\/(\d{4})$/)
  return display
    ? new Date(Date.UTC(Number(display[3]), Number(display[2]) - 1, Number(display[1])))
    : null
}

const periodDays = (from, to) => {
  const start = parseDate(from)
  const end = parseDate(to)
  if (!start || !end) return ''
  return Math.max(0, Math.round((end - start) / 86400000) + 1)
}

const finiteAmount = (value) => {
  const normalized = String(value ?? '')
    .replace(/,/g, '')
    .replace(/[^\d.-]/g, '')
  if (!normalized) return null
  const number = Number(normalized)
  return Number.isFinite(number) ? number : null
}

export const travelInsuranceScheduleRelations = [
  ...commonEnglishMiscellaneousScheduleRelations,
  ...travelSpecificRelations,
]

export function buildTravelInsuranceScheduleData(context) {
  const data = buildEnglishMiscellaneousScheduleData(context, travelInsuranceScheduleRelations)
  const insuredPartyData = Object.fromEntries(
    scheduleInsuredPartyRelations('en')
      .filter(({ target }) => ['bankFinanceAddress', 'careOfAddress'].includes(target))
      .map((relation) => [relation.target, relation.resolve(context)]),
  )
  const policy = context.policy || {}
  const policyValue = (value) =>
    value && typeof value === 'object'
      ? value.value ?? value.code ?? value.name ?? value.label ?? ''
      : value ?? ''
  const selectedPlan = String(
    policyValue(policy.plan) ||
      data.plan ||
      policyValue(Object.entries(policy).find(([key]) => /(?:^|_)plan(?:$|_)/i.test(key))?.[1]),
  ).trim()
  const selectedPackage = String(policyValue(policy.package)).trim()
  const packageRange = selectedPackage.match(/\(([A-G])\s*(?:to|-|–)\s*([A-G])\)/i)
  const packageStart = packageRange ? packageRange[1].toUpperCase().charCodeAt(0) : 65
  const packageEnd = packageRange ? packageRange[2].toUpperCase().charCodeAt(0) : 90

  const normalizePlan = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '')
  const planFromKey = (value) => String(value ?? '').match(/^travel_benefit_(.+)_\d+$/)?.[1]

  const parsedRiskRows = (context.riskPremium || [])
    .map((row) => {
      try {
        const item = JSON.parse(row.custom_formula_expression || '{}')
        return { ...row, ...item }
      } catch {
        return row
      }
    })
    .filter((row) => {
      if (!row) return false
      const planName = String(planFromKey(row.field_key) || policyValue(row.plan ?? row.travel_plan)).trim()
      return !selectedPlan || normalizePlan(planName) === normalizePlan(selectedPlan)
    })

  let currentSection = ''
  const travelCoverRows = []
  parsedRiskRows.forEach((row) => {
    if (row.section) currentSection = String(row.section).trim().toUpperCase()
    const sectionCode = currentSection.charCodeAt(0)
    if (sectionCode >= packageStart && sectionCode <= packageEnd) {
      travelCoverRows.push({ ...row, section: currentSection })
    }
  })
  for (let index = 0; index < travelCoverRows.length; ) {
    const section = travelCoverRows[index].section
    let end = index + 1
    while (end < travelCoverRows.length && travelCoverRows[end].section === section) end += 1
    travelCoverRows[index].sectionRowspan = end - index
    travelCoverRows[index].showSection = true
    for (let rowIndex = index + 1; rowIndex < end; rowIndex += 1) {
      travelCoverRows[rowIndex].showSection = false
    }
    index = end
  }

  const firstRisk =
    parsedRiskRows.find(
      (row) =>
        Number(row.premium_amount ?? row.premiumAmount ?? row.amount ?? 0) > 0 ||
        Number(row.rate ?? 0) > 0,
    ) ||
    parsedRiskRows[0] ||
    {}
  const exchangeRate = Number(
    policy.travel_exchange_rate || firstRisk.exchangeRate || firstRisk.exchange_rate || 0,
  )
  const foreignPremium =
    [firstRisk.rate, firstRisk.premiumUsd, firstRisk.usdPremium]
      .map(Number)
      .find((value) => value > 0) || 0
  const savedPremiumNpr = Number(firstRisk.premium_amount ?? firstRisk.premiumAmount ?? 0)
  const premiumNpr = savedPremiumNpr > 0 ? savedPremiumNpr : foreignPremium * exchangeRate
  const summary = context.policySummary || {}
  const summaryAmount = (value, fallback) => finiteAmount(value) ?? fallback
  const vatRate = summary.vat?.rate ?? 13
  const summaryPremiumNpr = Math.max(summaryAmount(summary.premium_total?.amount, 0), premiumNpr)
  const vatAmount = Math.max(summaryAmount(summary.vat?.amount, 0), (summaryPremiumNpr * vatRate) / 100)
  const stampDuty = finiteAmount(context.calculations?.stamp_duty) ?? summaryAmount(summary.stamp_duty?.amount, 20)
  const totalPremium = Math.max(summaryAmount(summary.total?.amount, 0), summaryPremiumNpr + stampDuty + vatAmount)

  return {
    ...data,
    ...insuredPartyData,
    agentDo: resolveScheduleAgentDoCodes(context),
    travelCoverRows,
    premiumPerPerson: formatEnglishAmount(summaryPremiumNpr),
    foreignPremium: formatEnglishAmount(foreignPremium || (exchangeRate ? summaryPremiumNpr / exchangeRate : 0)),
    exchangeRate: formatEnglishAmount(exchangeRate),
    foreignCurrency:
      firstEnglishScheduleValue(context, ['policy.premium_currency', 'policy.foreign_currency']) ||
      'USD',
    stampDuty: formatEnglishAmount(stampDuty),
    vatAmount: formatEnglishAmount(vatAmount),
    totalPremium: formatEnglishAmount(totalPremium),
    vatRate,
    numberOfDays:
      data.numberOfDays ||
      periodDays(
        firstEnglishScheduleValue(context, ['policy.policy_period_from', 'policy.risk_start_date']),
        firstEnglishScheduleValue(context, ['policy.policy_period_to', 'policy.risk_end_date']),
      ),
  }
}

// Option fields keep their stored option object, so the Nepali template can pick `label_np`.
const travelNepaliTargets = ['plan', 'package', 'area', 'country']

export const travelInsuranceNepaliRelations = travelSpecificRelations
  .filter(({ target }) => travelNepaliTargets.includes(target))
  .map(({ format: _format, ...relation }) => relation)

export const buildTravelInsuranceNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, travelInsuranceNepaliRelations)
