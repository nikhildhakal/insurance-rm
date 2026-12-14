import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import { formatScheduleDay } from '@/lib/dateFormats'
import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { formatNepaliAmount, numericValue } from '@/lib/nepaliNumbers'
import {
  resolveScheduleAgentCode,
  resolveScheduleAgentName,
} from '@/components/underwriting/templates/data/agentScheduleIdentity'

export const presentScheduleValue = (value) => value !== undefined && value !== null && value !== ''

export const getSchedulePath = (source, path) =>
  path.split('.').reduce((value, key) => value?.[key], source)

export const firstScheduleValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getSchedulePath(context, source)
    if (presentScheduleValue(value)) return value
  }
  return ''
}

export const prefixedPolicyValue = (context, prefixes = []) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  for (const prefix of prefixes) {
    if (presentScheduleValue(policy[prefix])) return policy[prefix]
    const normalized = prefix.endsWith('_') ? prefix : `${prefix}_`
    const match = Object.entries(policy).find(
      ([key, value]) =>
        key.startsWith(normalized) &&
        /^\d+$/.test(key.slice(normalized.length)) &&
        presentScheduleValue(value),
    )
    if (match) return match[1]
  }
  return ''
}

export const dynamicPolicyValue = (context, labelPattern, prefixes = []) => {
  const prefixed = prefixedPolicyValue(context, prefixes)
  if (presentScheduleValue(prefixed)) return prefixed
  const fields = Array.isArray(context?.productionFields) ? context.productionFields : []
  const field = fields.find((item) =>
    labelPattern.test(`${item?.label_np || ''} ${item?.label || ''}`),
  )
  return field?.value ? prefixedPolicyValue(context, [field.value]) : ''
}

export const resolveScheduleRelation = (context, relation) => {
  if (relation.resolve) return relation.resolve(context)
  return (
    firstScheduleValue(context, relation.sources) ||
    prefixedPolicyValue(context, relation.prefixes) ||
    (relation.labelPattern
      ? dynamicPolicyValue(context, relation.labelPattern, relation.prefixes)
      : '')
  )
}

const resolveAgencyName = (context) => resolveScheduleAgentName(context, 'np')

const resolveAgencyCode = (context) => resolveScheduleAgentCode(context)

const resolveClientPermanentAddressNp = (context) => {
  const directAddress = firstScheduleValue(context, ['client.permanentAddressNp'])
  if (directAddress) return directAddress

  const client = context?.client && typeof context.client === 'object' ? context.client : {}
  const kyc = client.kyc_detail || client.kycDetail
  const localLevel = kyc?.local_level || kyc?.localLevel
  const district = kyc?.district
  const province = kyc?.province
  const municipality = [
    localLevel?.nepali_name || localLevel?.name || kyc?.local_level_name_np,
    localLevel?.type_np || kyc?.local_level_type_np,
  ]
    .filter(Boolean)
    .join(' ')
  const parts = [
    kyc?.house_no && `घर नं. ${kyc.house_no}`,
    kyc?.tole,
    kyc?.ward_no && `वडा नं. ${kyc.ward_no}`,
    municipality,
    district?.nepali_name || kyc?.district_name_np,
    province?.value_np || kyc?.province_name_np,
  ].filter(Boolean)

  return parts.join(', ')
}

const formatTime = (value) => {
  if (!presentScheduleValue(value)) return ''
  const match = String(value)
    .trim()
    .match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*(AM|PM)?$/i)
  if (!match) return value
  let hour = Number(match[1])
  if (match[3]) return `${hour}:${match[2]} ${match[3].toUpperCase()}`
  const period = hour >= 12 ? 'PM' : 'AM'
  hour = hour % 12 || 12
  return `${hour}:${match[2]} ${period}`
}

const formatAmount = (value) => (presentScheduleValue(value) ? formatNepaliAmount(value) : '')

const finiteAmount = (value) => {
  if (!presentScheduleValue(value)) return null
  const number = numericValue(value)
  return Number.isFinite(number) ? number : null
}

const calculationRows = (context) =>
  (Array.isArray(context?.calculationData) && context.calculationData.length
    ? context.calculationData
    : Array.isArray(context?.riskPremium)
      ? context.riskPremium
      : []
  ).filter((row) => row?.row_type !== 'group')

const calculationRowLabel = (row) =>
  String(
    row?.risk_description_resolved ||
      row?.risk_description ||
      row?.description ||
      row?.label ||
      row?.group_label ||
      '',
  ).trim()

const calculationRowAmount = (row) => row?.premium_amount ?? row?.amount ?? row?.value ?? ''

export const buildRawCalculationPremiumRows = (context, data) => {
  const rows = calculationRows(context)
    .filter((row) => calculationRowLabel(row) && finiteAmount(calculationRowAmount(row)) !== null)
    .map((row) => ({
      label: calculationRowLabel(row),
      rate: row?.rate ?? row?.premium_rate ?? row?.rate_value ?? '',
      // Two decimals with lakh / crore commas, like the stamp duty, VAT and total rows below.
      amount: formatNepaliAmount(calculationRowAmount(row)),
      total: row?.row_type === 'subtotal',
    }))

  if (!rows.length) return []

  const finalPremium = [...rows]
    .reverse()
    .map((row) => finiteAmount(row.amount))
    .find((amount) => amount !== null)
  const stampDuty = finiteAmount(data.stampDuty) ?? 20
  const vatRate = finiteAmount(data.vatRate) ?? 13
  const storedVatAmount = finiteAmount(
    firstScheduleValue(context, ['calculations.vat_amount', 'policy.vat_amount']),
  )
  const vatAmount =
    storedVatAmount ?? (finalPremium !== undefined ? (finalPremium * vatRate) / 100 : 0)
  const totalPremium =
    finalPremium !== undefined
      ? formatNepaliAmount(finalPremium + stampDuty + vatAmount)
      : data.totalPremium

  return withoutZeroAmountRows([
    ...rows,
    { label: 'Stamp Duty', rate: '', amount: formatNepaliAmount(stampDuty) },
    { label: `VAT ${vatRate.toFixed(2)}%`, rate: '', amount: formatNepaliAmount(vatAmount) },
    { label: 'Total Premium', rate: '', amount: totalPremium, total: true },
  ])
}

const calculationRow = (context, patterns) =>
  calculationRows(context).find((item) => {
    const label = String(item?.risk_description || item?.description || item?.label || '')
    return patterns.some((pattern) => pattern.test(label))
  })

const calculationAmount = (context, patterns) => {
  const row = calculationRow(context, patterns)
  return row?.premium_amount ?? row?.amount ?? row?.value ?? ''
}

const calculationRate = (context, patterns) => {
  const row = calculationRow(context, patterns)
  return row?.rate ?? row?.premium_rate ?? ''
}

const resolvePremiumValues = (context) => {
  const grossPremium =
    firstScheduleValue(context, ['calculations.gross_premium', 'calculations.net_premium']) ||
    calculationAmount(context, [/basic\s*premium/i, /gross\s*premium/i, /शुरु\s*बीमाशुल्क/])
  const discountRate =
    resolveScheduleRelation(context, {
      sources: ['calculations.discount_rate', 'policy.discount_rate'],
      prefixes: ['discount_rate', 'discount_percentage'],
    }) || calculationRate(context, [/direct\s*discount/i, /discount/i])
  const discountAmount =
    firstScheduleValue(context, ['calculations.discount_amount', 'policy.discount_amount']) ||
    calculationAmount(context, [/direct\s*discount/i, /discount/i, /प्रत्यक्ष\s*छुट/])
  const premiumAfterDiscount =
    firstScheduleValue(context, ['calculations.premium_after_discount']) ||
    calculationAmount(context, [/sub\s*total/i, /premium\s*after\s*discount/i]) ||
    (finiteAmount(grossPremium) !== null
      ? finiteAmount(grossPremium) - (finiteAmount(discountAmount) ?? 0)
      : '')
  const riotPremium =
    resolveScheduleRelation(context, {
      sources: ['calculations.riot_strike_malicious_damage_premium'],
      prefixes: ['riot_strike_malicious_damage_premium', 'rsmd_premium'],
    }) ||
    calculationAmount(context, [
      /\bRSD\s*\/\s*MD\s*\/\s*ST\b/i,
      /riot|strike|malicious|terror/i,
      /हुलदंगा|आतंकवाद|द्वेषपूर्ण/,
    ])
  const premiumSubtotal =
    firstScheduleValue(context, ['calculations.premium_subtotal', 'calculations.subtotal']) ||
    calculationAmount(context, [/total\s*before\s*(?:stamp|vat)/i]) ||
    (finiteAmount(premiumAfterDiscount) !== null
      ? finiteAmount(premiumAfterDiscount) + (finiteAmount(riotPremium) ?? 0)
      : '')
  const stampDuty =
    finiteAmount(
      firstScheduleValue(context, [
        'calculations.stamp_duty',
        'policy.stamp_duty',
        'policy.ticket_fee',
      ]),
    ) ?? 20
  const vatRate =
    finiteAmount(firstScheduleValue(context, ['calculations.vat_rate', 'policy.vat_rate'])) ?? 13
  const vatAmount =
    finiteAmount(firstScheduleValue(context, ['calculations.vat_amount', 'policy.vat_amount'])) ??
    (finiteAmount(premiumSubtotal) !== null ? (finiteAmount(premiumSubtotal) * vatRate) / 100 : '')
  const totalPremium =
    finiteAmount(
      firstScheduleValue(context, ['calculations.total_premium', 'calculations.grand_total']),
    ) ??
    (finiteAmount(premiumSubtotal) !== null
      ? finiteAmount(premiumSubtotal) + stampDuty + (finiteAmount(vatAmount) ?? 0)
      : '')

  return {
    grossPremium,
    discountRate,
    discountAmount,
    premiumAfterDiscount,
    riotPremium,
    premiumSubtotal,
    stampDuty,
    vatRate,
    vatAmount,
    totalPremium,
  }
}

export const commonMiscellaneousScheduleRelations = [
  {
    target: 'insuredName',
    sources: [
      'client.kyc_detail.name_np',
      'client.kyc_detail.name',
      'client.c_name',
      'policy.insured_name',
    ],
    prefixes: ['insured_name', 'name_of_insured'],
  },
  {
    target: 'insuredAddress',
    resolve: (context) =>
      resolveClientPermanentAddressNp(context) ||
      firstScheduleValue(context, [
        'client.permanent_address_np',
        'client.permanent_address',
        'client.permanentAddress',
        'client.c_address',
        'policy.insured_address',
      ]) ||
      prefixedPolicyValue(context, ['insured_address', 'address_of_insured']),
    sources: [
      'client.permanentAddressNp',
      'client.permanent_address_np',
      'client.permanent_address',
      'client.permanentAddress',
      'client.c_address',
      'policy.insured_address',
    ],
    prefixes: ['insured_address', 'address_of_insured'],
  },
  { target: 'bankFinance', sources: ['policy.bank_finance_name_np', 'policy.bank_finance_np', 'policy.bank_finance_name_en', 'policy.bank_finance'] },
  { target: 'careOfName', sources: ['policy.care_of_name_np', 'policy.care_of_name_en', 'policy.care_of'] },
  { target: 'careOf', sources: ['policy.care_of_name_np', 'policy.care_of_name_en', 'policy.care_of'] },
  { target: 'policyNumber', sources: ['policy.policy_number', 'policy.policy_no'] },
  { target: 'agencyName', resolve: resolveAgencyName },
  { target: 'agencyCode', resolve: resolveAgencyCode },
  { target: 'issuePlace', sources: ['policy.branch_name_nepali', 'policy.branch_name_np', 'policy.issue_place'] },
  { target: 'issueDate', sources: ['policy.issue_date_ad', 'policy.issue_date'] },
  { target: 'issueTime', sources: ['policy.issue_time'], format: formatTime },
  { target: 'periodFrom', sources: ['policy.policy_period_from', 'policy.risk_start_date'] },
  { target: 'periodTo', sources: ['policy.policy_period_to', 'policy.risk_end_date'] },
  {
    target: 'receiptNumber',
    sources: ['policy.receipt_number', 'policy.bill_number', 'policy.cash_receipt_number'],
  },
  {
    target: 'totalSumInsured',
    sources: ['calculations.total_sum_insured', 'policy.total_sum_insured', 'policy.sum_insured'],
    prefixes: ['total_sum_insured', 'sum_insured'],
    labelPattern: /total.*sum.*insured|sum.*insured|कुल.*बीमाङ्क|बीमाङ्क.*रकम/i,
    format: formatAmount,
  },
  {
    target: 'beneficiaryName',
    sources: ['policy.nominee_name', 'policy.beneficiary_name'],
    prefixes: ['nominee_name', 'name_of_nominee', 'beneficiary_name', 'name_of_beneficiary'],
    labelPattern: /nominee.*name|beneficiary.*name|इच्छाइएको.*नाम|हकवाला.*नाम/i,
  },
  {
    target: 'beneficiaryRelationship',
    sources: ['policy.nominee_relationship', 'policy.beneficiary_relationship'],
    prefixes: [
      'nominee_relationship',
      'relation_of_nominee',
      'beneficiary_relationship',
      'relationship_with_nominee',
      'relation_with_insured',
    ],
    labelPattern: /nominee.*relation|relationship.*nominee|beneficiary.*relation|नाता/i,
  },
  {
    target: 'beneficiaryFatherName',
    sources: ['policy.nominee_father_name', 'policy.beneficiary_father_name'],
    prefixes: [
      'fathers_name_of_nominee',
      'nominee_father_name',
      'fathers_name_of_nominee',
      'beneficiary_father_name',
      'father_name_of_nominee',
    ],
    labelPattern: /nominee.*father|father.*nominee|beneficiary.*father|पिताको.*नाम/i,
  },
  {
    target: 'beneficiaryMotherName',
    sources: ['policy.nominee_mother_name', 'policy.beneficiary_mother_name'],
    prefixes: [
      'mothers_name_of_nominee',
      'nominee_mother_name',
      'mothers_name_of_nominee',
      'beneficiary_mother_name',
      'mother_name_of_nominee',
    ],
    labelPattern: /nominee.*mother|mother.*nominee|beneficiary.*mother|माताको.*नाम/i,
  },
  { target: 'companyName', sources: ['insurer.name_np', 'insurer.name', 'policy.insurer_name'] },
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

export function buildMiscellaneousScheduleData(context, relations) {
  const premiums = resolvePremiumValues(context)
  const scheduleData = relations.reduce(
    (data, relation) => {
      let value = resolveScheduleRelation(context, relation)
      if (presentScheduleValue(value)) value = formatRelationValue(relation, value, context, 'np')
      data[relation.target] = value ?? ''
      return data
    },
    Object.fromEntries(
      Object.entries(premiums).map(([key, value]) => [
        key,
        key === 'discountRate' || key === 'vatRate' ? value : formatAmount(value),
      ]),
    ),
  )
  return { ...scheduleData, ...policyTableData(context) }
}
