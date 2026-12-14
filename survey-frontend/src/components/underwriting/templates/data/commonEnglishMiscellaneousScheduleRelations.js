import { formatScheduleDay } from '@/lib/dateFormats'
import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import {
  resolveScheduleAgentCode,
  resolveScheduleAgentName,
} from '@/components/underwriting/templates/data/agentScheduleIdentity'

const nepaliDigits = '०१२३४५६७८९'

export const toEnglishDigits = (value) =>
  String(value ?? '').replace(/[०-९]/g, (digit) => String(nepaliDigits.indexOf(digit)))

export const presentEnglishScheduleValue = (value) =>
  value !== undefined && value !== null && value !== ''

export const getEnglishSchedulePath = (source, path) =>
  path.split('.').reduce((value, key) => value?.[key], source)

export const firstEnglishScheduleValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getEnglishSchedulePath(context, source)
    if (presentEnglishScheduleValue(value)) return value
  }
  return ''
}

export const prefixedEnglishPolicyValue = (context, prefixes = []) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  for (const prefix of prefixes) {
    if (presentEnglishScheduleValue(policy[prefix])) return policy[prefix]
    const normalized = prefix.endsWith('_') ? prefix : `${prefix}_`
    const match = Object.entries(policy).find(
      ([key, value]) =>
        key.startsWith(normalized) &&
        /^\d+$/.test(key.slice(normalized.length)) &&
        presentEnglishScheduleValue(value),
    )
    if (match) return match[1]
  }
  return ''
}

export const dynamicEnglishPolicyValue = (context, labelPattern, prefixes = []) => {
  const prefixed = prefixedEnglishPolicyValue(context, prefixes)
  if (presentEnglishScheduleValue(prefixed)) return prefixed
  const fields = Array.isArray(context?.productionFields) ? context.productionFields : []
  const field = fields.find((item) =>
    labelPattern.test(`${item?.label || ''} ${item?.label_np || ''}`),
  )
  return field?.value ? prefixedEnglishPolicyValue(context, [field.value]) : ''
}

export const resolveEnglishScheduleRelation = (context, relation) => {
  if (relation.resolve) return relation.resolve(context)
  return (
    firstEnglishScheduleValue(context, relation.sources) ||
    prefixedEnglishPolicyValue(context, relation.prefixes) ||
    (relation.labelPattern
      ? dynamicEnglishPolicyValue(context, relation.labelPattern, relation.prefixes)
      : '')
  )
}

const resolveAgencyName = (context) => resolveScheduleAgentName(context, 'en')

const resolveAgencyCode = (context) => resolveScheduleAgentCode(context)

// English date in the company's date format (Company Settings).
export const formatEnglishDate = (value) => {
  if (!presentEnglishScheduleValue(value)) return ''
  return formatScheduleDay(toEnglishDigits(value).trim())
}

export const formatEnglishTime = (value) => {
  if (!presentEnglishScheduleValue(value)) return ''
  const text = toEnglishDigits(value).trim()
  const match = text.match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*(AM|PM)?$/i)
  if (!match) return text
  let hour = Number(match[1])
  if (match[3]) return `${hour.toString().padStart(2, '0')}:${match[2]} ${match[3].toUpperCase()}`
  const period = hour >= 12 ? 'PM' : 'AM'
  hour = hour % 12 || 12
  return `${hour.toString().padStart(2, '0')}:${match[2]} ${period}`
}

const numericValue = (value) => {
  if (!presentEnglishScheduleValue(value)) return null
  const number = Number(toEnglishDigits(value).replace(/,/g, '').replace(/[^\d.-]/g, ''))
  return Number.isFinite(number) ? number : null
}

export const formatEnglishAmount = (value) => {
  const number = numericValue(value)
  return number === null
    ? toEnglishDigits(value)
    : number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const calculationRows = (context) =>
  (Array.isArray(context?.calculationData)
    ? context.calculationData
    : Array.isArray(context?.riskPremium)
      ? context.riskPremium
      : []
  ).filter((row) => row?.row_type !== 'group')

const calculationAmount = (context, patterns) => {
  const row = calculationRows(context).find((item) => {
    const label = String(item?.risk_description || item?.description || item?.label || '')
    return patterns.some((pattern) => pattern.test(label))
  })
  return row?.premium_amount ?? row?.amount ?? row?.value ?? ''
}

const resolvePremiumValues = (context) => {
  const grossPremium =
    firstEnglishScheduleValue(context, [
      'calculations.gross_premium',
      'calculations.net_premium',
    ]) || calculationAmount(context, [/basic\s*premium/i, /gross\s*premium/i])
  const discountRate = resolveEnglishScheduleRelation(context, {
    sources: ['calculations.discount_rate', 'policy.discount_rate'],
    prefixes: ['discount_rate', 'discount_percentage'],
  })
  const discountAmount =
    firstEnglishScheduleValue(context, [
      'calculations.discount_amount',
      'policy.discount_amount',
    ]) || calculationAmount(context, [/direct\s*discount/i, /discount/i])
  const subtotal =
    firstEnglishScheduleValue(context, [
      'calculations.premium_after_discount',
      'calculations.subtotal',
    ]) ||
    calculationAmount(context, [/sub\s*total/i, /premium\s*after\s*discount/i]) ||
    (numericValue(grossPremium) !== null
      ? numericValue(grossPremium) - (numericValue(discountAmount) ?? 0)
      : '')
  const stampDuty =
    numericValue(
      firstEnglishScheduleValue(context, [
        'calculations.stamp_duty',
        'policy.stamp_duty',
        'policy.ticket_fee',
      ]),
    ) ?? 20
  const vatRate =
    numericValue(firstEnglishScheduleValue(context, ['calculations.vat_rate', 'policy.vat_rate'])) ??
    13
  const vatAmount =
    numericValue(
      firstEnglishScheduleValue(context, ['calculations.vat_amount', 'policy.vat_amount']),
    ) ?? (numericValue(subtotal) !== null ? (numericValue(subtotal) * vatRate) / 100 : '')
  const totalPremium =
    numericValue(
      firstEnglishScheduleValue(context, [
        'calculations.total_premium',
        'calculations.grand_total',
      ]),
    ) ??
    (numericValue(subtotal) !== null
      ? numericValue(subtotal) + stampDuty + (numericValue(vatAmount) ?? 0)
      : '')

  return {
    grossPremium,
    discountRate: toEnglishDigits(discountRate),
    discountAmount,
    premiumAfterDiscount: subtotal,
    stampDuty,
    vatRate,
    vatAmount,
    totalPremium,
  }
}

export const commonEnglishMiscellaneousScheduleRelations = [
  {
    target: 'insuredName',
    sources: [
      'client.kyc_detail.name',
      'client.c_name',
      'client.kyc_detail.name_np',
      'policy.insured_name',
    ],
    prefixes: ['insured_name', 'name_of_insured'],
  },
  {
    target: 'insuredAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanent_address',
      'client.permanentAddress',
      'client.c_address',
      'client.permanent_address_np',
      'policy.insured_address',
    ],
    prefixes: ['insured_address', 'address_of_insured'],
  },
  { target: 'bankFinance', sources: ['policy.bank_finance_name_en', 'policy.bank_finance', 'policy.bank_finance_name_np', 'policy.bank_finance_np'] },
  { target: 'careOfName', sources: ['policy.care_of_name_en', 'policy.care_of', 'policy.care_of_name_np'] },
  { target: 'careOf', sources: ['policy.care_of_name_en', 'policy.care_of', 'policy.care_of_name_np'] },
  { target: 'policyNumber', sources: ['policy.policy_number', 'policy.policy_no'] },
  { target: 'agencyName', resolve: resolveAgencyName },
  { target: 'agencyCode', resolve: resolveAgencyCode },
  {
    target: 'issuePlace',
    // English branch name first; the Nepali name is only a fallback so the field never prints blank.
    sources: ['policy.branch_name_english', 'policy.issue_place', 'policy.branch_name_nepali', 'policy.branch_name_np'],
  },
  {
    target: 'issueDate',
    sources: ['policy.issue_date_ad', 'policy.issue_date'],
    format: formatEnglishDate,
  },
  { target: 'issueTime', sources: ['policy.issue_time'], format: formatEnglishTime },
  {
    target: 'periodFrom',
    sources: ['policy.policy_period_from', 'policy.risk_start_date'],
    format: formatEnglishDate,
  },
  {
    target: 'periodTo',
    sources: ['policy.policy_period_to', 'policy.risk_end_date'],
    format: formatEnglishDate,
  },
  {
    target: 'receiptNumber',
    sources: ['policy.receipt_number', 'policy.bill_number', 'policy.cash_receipt_number'],
  },
  {
    target: 'totalSumInsured',
    sources: ['calculations.total_sum_insured', 'policy.total_sum_insured', 'policy.sum_insured'],
    prefixes: ['total_sum_insured', 'sum_insured'],
    labelPattern: /total.*sum.*insured|sum.*insured|amount.*guarantee/i,
    format: formatEnglishAmount,
  },
  { target: 'companyName', sources: ['insurer.company_name', 'policy.insurer_name'] },
  { target: 'authorizedName', sources: ['policy.authorized_name'] },
  { target: 'authorizedDesignation', sources: ['policy.authorized_designation'] },
]

const policyTableData = (context) => {
  const tableFields = Array.isArray(context?.productionFields)
    ? context.productionFields
    : Array.isArray(context?.product?.policy_form_fields)
      ? context.product.policy_form_fields
      : []
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  return {
    tableFields,
    tableRows: Object.fromEntries(
      tableFields
        .filter((field) => field?.control === 'table' && field?.value)
        .map((field) => [
          field.value,
          Array.isArray(policy[field.value])
            ? policy[field.value]
            : Array.isArray(field.default_rows)
              ? field.default_rows
              : [],
        ]),
    ),
  }
}

export function buildEnglishMiscellaneousScheduleData(context, relations) {
  const premiums = resolvePremiumValues(context)
  const scheduleData = relations.reduce(
    (data, relation) => {
      let value = resolveEnglishScheduleRelation(context, relation)
      if (presentEnglishScheduleValue(value)) value = formatRelationValue(relation, value, context, 'en')
      data[relation.target] = value ?? ''
      return data
    },
    Object.fromEntries(
      Object.entries(premiums).map(([key, value]) => [
        key,
        key === 'discountRate' || key === 'vatRate' ? value : formatEnglishAmount(value),
      ]),
    ),
  )
  return { ...scheduleData, ...policyTableData(context) }
}
