import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import {
  buildEnglishMiscellaneousScheduleData,
  commonEnglishMiscellaneousScheduleRelations,
  firstEnglishScheduleValue,
  formatEnglishAmount,
  presentEnglishScheduleValue,
  toEnglishDigits,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const publicLiabilitySpecificRelations = [
  {
    target: 'billNumber',
    sources: ['policy.bill_number', 'policy.invoice_number'],
    prefixes: ['bill_number', 'invoice_number'],
    labelPattern: /bill.*(?:no|number)|invoice.*(?:no|number)/i,
  },
  {
    target: 'inLieuPolicyNumber',
    sources: [
      'policy.in_lieu_policy_number',
      'policy.in_lieu_of_policy_number',
      'policy.previous_policy_number',
      'policy.previous_policy_no',
      'policy.renewed_policy_number',
      'policy.renewal_policy_number',
      'policy.renewal_policy_no',
    ],
    prefixes: [
      'in_lieu_policy_number',
      'in_lieu_of_policy_number',
      'previous_policy_number',
      'previous_policy_no',
      'renewed_policy_number',
      'renewal_policy_number',
      'renewal_policy_no',
    ],
    labelPattern: /in[\s_-]*lieu.*policy|previous.*policy.*(?:no|number)|renew(?:ed|al).*policy.*(?:no|number)/i,
  },
  {
    target: 'business',
    sources: ['policy.business', 'policy.nature_of_business'],
    prefixes: ['the_business', 'business', 'nature_of_business'],
    labelPattern: /^(?:the\s*)?business$|nature.*business/i,
  },
  {
    target: 'territorialLimits',
    sources: ['policy.territorial_limits'],
    prefixes: ['territorial_limits', 'territorial_limit'],
    labelPattern: /territorial.*limits?/i,
  },
  {
    target: 'anyOneAccidentLimit',
    sources: [
      'policy.any_one_accident_limit',
      'policy.any_one_accident',
      'policy.limit_of_indemnity_any_one_accident',
    ],
    prefixes: ['any_one_accident_limit', 'any_one_accident', 'limit_of_indemnity_any_one_accident'],
    labelPattern: /any.*one.*accident|one.*accident.*limit/i,
    format: formatEnglishAmount,
  },
  {
    target: 'anyOnePeriodLimit',
    sources: [
      'policy.any_one_period_of_indemnity',
      'policy.any_one_period_limit',
      'policy.limit_of_indemnity_any_one_period',
    ],
    prefixes: [
      'any_one_period_of_indemnity',
      'any_one_period_limit',
      'limit_of_indemnity_any_one_period',
    ],
    labelPattern: /any.*one.*period|period.*indemnity.*limit/i,
    format: formatEnglishAmount,
  },
  {
    target: 'descriptionOfRisk',
    sources: ['policy.description_of_risk', 'policy.risk_description'],
    prefixes: ['description_of_risk', 'risk_description'],
    labelPattern: /description.*risk|risk.*description/i,
  },
  {
    target: 'plant',
    sources: ['policy.plant', 'policy.plant_details'],
    prefixes: ['plant', 'plant_details'],
    labelPattern: /^plant$|plant.*details/i,
  },
  {
    target: 'compulsoryExcess',
    sources: ['policy.compulsory_excess', 'policy.excess', 'policy.deductible'],
    prefixes: ['compulsory_excess', 'excess', 'deductible'],
    labelPattern: /compulsory.*excess|deductible|^excess$/i,
  },
  {
    target: 'subsequentPeriodNote',
    sources: ['policy.subsequent_period_note', 'policy.renewal_note', 'policy.period_of_indemnity'],
    prefixes: ['subsequent_period_note', 'renewal_note', 'period_of_indemnity'],
    labelPattern: /subsequent.*period|renewal.*note/i,
  },
]

const calculationRows = (context) => {
  const source =
    Array.isArray(context?.calculationData) && context.calculationData.length
      ? context.calculationData
      : Array.isArray(context?.riskPremium)
        ? context.riskPremium
        : []

  return source
    .filter((row) => row?.row_type !== 'group')
    .map((row) => ({
      label: String(
        row?.risk_description_resolved ||
          row?.risk_description ||
          row?.description ||
          row?.label ||
          row?.group_label ||
          '',
      ).trim(),
      amount: row?.premium_amount ?? row?.amount ?? row?.value ?? '',
      total: row?.row_type === 'subtotal',
    }))
    .filter((row) => row.label && presentEnglishScheduleValue(row.amount))
}

const numericAmount = (value) => {
  if (!presentEnglishScheduleValue(value)) return null
  const normalized = toEnglishDigits(value)
    .replace(/,/g, '')
    .replace(/[^\d.-]/g, '')
  if (!/^-?\d+(?:\.\d+)?$/.test(normalized)) return null
  const number = Number(normalized)
  return Number.isFinite(number) ? number : null
}

export const buildLiabilityPremiumRows = (context, data, fallbackLabel = 'Public Liability') => {
  const rows = calculationRows(context)
  if (!rows.length) {
    return [
      {
        label: fallbackLabel,
        amount: data.premiumAfterDiscount || data.grossPremium,
      },
      { label: 'Stamp Duty', amount: data.stampDuty },
      { label: `VAT ${data.vatRate || 13} %`, amount: data.vatAmount },
      { label: 'Net Premium', amount: data.totalPremium, total: true },
    ].filter((row) => presentEnglishScheduleValue(row.amount))
  }

  const finalPremium = [...rows]
    .reverse()
    .map((row) => numericAmount(row.amount))
    .find((value) => value !== null)
  const stampDuty = numericAmount(data.stampDuty) ?? 20
  const vatRate = numericAmount(data.vatRate) ?? 13
  const storedVat = numericAmount(
    firstEnglishScheduleValue(context, ['calculations.vat_amount', 'policy.vat_amount']),
  )
  const vatAmount = storedVat ?? (finalPremium !== undefined ? (finalPremium * vatRate) / 100 : 0)
  const totalPremium =
    finalPremium !== undefined ? finalPremium + stampDuty + vatAmount : data.totalPremium

  return withoutZeroAmountRows([
    ...rows,
    { label: 'Stamp Duty', amount: formatEnglishAmount(stampDuty) },
    { label: `VAT ${vatRate.toFixed(2)} %`, amount: formatEnglishAmount(vatAmount) },
    { label: 'Net Premium', amount: formatEnglishAmount(totalPremium), total: true },
  ])
}

export const publicLiabilityScheduleRelations = [
  ...commonEnglishMiscellaneousScheduleRelations,
  ...publicLiabilitySpecificRelations,
]

export function buildPublicLiabilityScheduleData(context) {
  const data = buildEnglishMiscellaneousScheduleData(context, publicLiabilityScheduleRelations)
  return { ...data, premiumRows: buildLiabilityPremiumRows(context, data) }
}

const hiddenField = (value) => [true, 1, '1', 'true'].includes(value)
const plainTableText = (value) => {
  if (Array.isArray(value)) return value.map(plainTableText).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainTableText(
      value.label_en ??
        value.label_np ??
        value.name_en ??
        value.name_np ??
        value.nepali_name ??
        value.label ??
        value.name ??
        value.value_en ??
        value.value_np ??
        value.value ??
        '',
    )
  }
  return toEnglishDigits(value).trim()
}
const numericTableText = (value) => {
  const normalized = plainTableText(value)
    .replace(/,/g, '')
    .replace(/^rs\.?\s*/i, '')
    .trim()
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? normalized : ''
}
const tableColumnIdentity = (column) =>
  `${plainTableText(column?.label)} ${plainTableText(column?.value)}`

// Every visible dynamic table becomes label/amount rows for the
// "Limits of Indemnity" block shared by the liability schedules.
export const buildLiabilityIndemnityRows = (data = {}) => {
  const fields = Array.isArray(data.tableFields) ? data.tableFields : []
  const tables = fields.filter(
    (field) =>
      String(field?.control ?? '').toLowerCase() === 'table' &&
      field?.value &&
      !hiddenField(field.hidden),
  )

  const tableRows = tables.flatMap((table) => {
    const columns = (Array.isArray(table.columns) ? table.columns : [])
      .filter((column) => column?.value && !hiddenField(column.hidden))
      .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
    const rows = Array.isArray(data.tableRows?.[table.value]) ? data.tableRows[table.value] : []
    if (!columns.length || !rows.length) return []

    const amountColumn =
      columns.find(
        (column) =>
          column?.type === 'number' ||
          column?.numeric ||
          /sum[_\s-]*insured|suminsured|insured[_\s-]*amount|amount/i.test(
            tableColumnIdentity(column),
          ),
      ) ||
      columns.find((column) => rows.some((row) => numericTableText(row?.[column.value]))) ||
      columns.at(-1)
    const labelColumn =
      columns.find(
        (column) =>
          column !== amountColumn &&
          /limit|indemnity|liability|particular|description/i.test(tableColumnIdentity(column)),
      ) ||
      columns.find(
        (column) =>
          column !== amountColumn &&
          rows.some(
            (row) =>
              plainTableText(row?.[column.value]) && !numericTableText(row?.[column.value]),
          ),
      ) ||
      columns.find((column) => column !== amountColumn)
    const labelFallback = plainTableText(labelColumn?.label || labelColumn?.value)

    return rows
      .map((row) => ({
        label: plainTableText(row?.[labelColumn?.value]) || labelFallback,
        amount: plainTableText(row?.[amountColumn?.value]),
      }))
      .filter((row) => row.label || row.amount)
  })
  if (tableRows.length) return tableRows

  return [
    { label: 'Anyone Accident', amount: data.anyOneAccidentLimit },
    { label: 'Anyone period of Indemnity', amount: data.anyOnePeriodLimit },
  ].filter((row) => plainTableText(row.amount))
}

export const buildPublicLiabilityNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context)
