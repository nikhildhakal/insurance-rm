import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { toWords } from 'to-words';
import { formatScheduleDate } from '@/lib/dateFormats'
import { resolveScheduleAgentCode } from '@/components/underwriting/templates/data/agentScheduleIdentity'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const numericValue = (value) => {
  const number = Number(String(value ?? '').replace(/,/g, '').replace(/[^\d.-]/g, ''))
  return Number.isFinite(number) ? number : 0
}

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  return numericValue(value).toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

const findCalculationData = (context) =>
  Array.isArray(context?.calculationData)
    ? context.calculationData
    : Array.isArray(context?.calculation_data)
      ? context.calculation_data
      : Array.isArray(context?.policy?.calculation_data)
        ? context.policy.calculation_data
        : []

const lastCalculationGroupRows = (context) => {
  const groups = new Map()

  findCalculationData(context).forEach((row) => {
    if (!row || row.row_type !== 'field' || !row.group_key) return
    if (!groups.has(row.group_key)) groups.set(row.group_key, [])
    groups.get(row.group_key).push(row)
  })

  const groupedRows = Array.from(groups.values())
  return groupedRows[groupedRows.length - 1] || []
}

const calculationRowAmount = (row) => row?.premium_amount ?? row?.amount ?? ''

const premiumLabels = ['Marine', 'Sub Total', 'Direct Discount Amount', 'Net Premium']

const calculationRowRate = (row) => {
  const savedRate = numericValue(row?.rate)
  if (savedRate !== 0) return savedRate.toFixed(4)

  const expression = String(row?.custom_formula_expression || '')
  const percentage = expression
    .match(/[+-]?(?:\d+(?:\.\d+)?|\.\d+)\s*%/)?.[0]
    ?.replace(/\s+/g, '')

  if (percentage) return numericValue(percentage).toFixed(4)
  if (row?.rate_formula_type === 'custom_formula') return ''
  if (row?.rate === '' || row?.rate === null || row?.rate === undefined) return ''

  return numericValue(row.rate).toFixed(4)
}

const resolvePremiumRows = (context) =>
  lastCalculationGroupRows(context)
    .slice(-4)
    .map((row, index) => ({
      key: row.field_id ?? row.field_key ?? index,
      label: premiumLabels[index],
      rate: calculationRowRate(row),
      amount: formatAmount(calculationRowAmount(row)),
    }))

const resolveNetPremium = (context) => {
  const rows = lastCalculationGroupRows(context)
  return rows.length ? calculationRowAmount(rows[rows.length - 1]) : ''
}

const resolveVatRate = (context) => {
  const value = firstValue(context, ['calculations.vat_rate', 'policy.vat_rate'])
  return value !== '' ? numericValue(value) : 13
}

const resolveStampDuty = (context) => {
  const value = firstValue(context, [
    'calculations.stamp_duty',
    'policy.stamp_duty',
    'policy.ticket_fee',
  ])
  return value !== '' ? numericValue(value) : 20
}

const resolveVatAmount = (context) => {
  const netPremium = resolveNetPremium(context)
  if (netPremium === '') return ''
  return (numericValue(netPremium) * resolveVatRate(context)) / 100
}

const resolveTotalPremium = (context) => {
  const netPremium = resolveNetPremium(context)
  if (netPremium === '') return ''
  return numericValue(netPremium) + resolveStampDuty(context) + numericValue(resolveVatAmount(context))
}

function wordsFromNumber(value) {
  if (value === undefined || value === null || value === '') return ''

  const number = Number(value)
  if (!Number.isFinite(number)) return String(value)

  const res = toWords(number, { localeCode: 'en-IN', currency: true, ignoreDecimal: false })
  const replaced = res.replaceAll("Arab", "Arba");
  return replaced.replaceAll("Kharab", "Kharba");
}

const formatParenthesizedValue = (value) => {
  const text = String(value ?? '').trim()
  if (!text) return ''

  const groups = []
  let depth = 0
  let start = -1

  for (let index = 0; index < text.length; index += 1) {
    const char = text[index]

    if (char === '(') {
      if (depth === 0) start = index + 1
      depth += 1
      continue
    }

    if (char === ')' && depth > 0) {
      depth -= 1
      if (depth === 0 && start >= 0) {
        const group = text.slice(start, index).trim()
        if (group) groups.push(group)
        start = -1
      }
    }
  }

  if (groups.length > 1) return groups[1]
  if (groups.length === 1) return groups[0]
  return text
}

const formatMultiSelectValue = (value) => {
  if (!Array.isArray(value)) return formatParenthesizedValue(value)

  return value
    .map((item) => String(item ?? '').trim())
    .filter(Boolean)
    .join(', ')
}

// Shows selected options as their serial numbers (1-based, in configured order),
// matching the policy form. Values with no matching option are kept as text.
const formatSelectedSerials = (context, prefix, value) => {
  if (value === undefined || value === null || value === '') return ''

  const field = [
    ...(context?.productionFields || []),
    ...(context?.product?.policy_form_fields || []),
  ].find((item) => String(item?.value || '').startsWith(prefix) && item.options?.length)
  const options = (field?.options || []).map((option) =>
    String((option && typeof option === 'object' ? option.value : option) ?? '').trim(),
  )

  const serials = []
  const unmatched = []
  ;(Array.isArray(value) ? value : [value]).forEach((item) => {
    const index = options.indexOf(String(item ?? '').trim())
    if (index >= 0) serials.push(index + 1)
    else unmatched.push(item)
  })

  return [
    [...new Set(serials)].sort((a, b) => a - b).join(', '),
    unmatched.length ? formatMultiSelectValue(unmatched) : '',
  ]
    .filter(Boolean)
    .join(', ')
}

const findPrefixedPolicyValue = (context, prefix) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  for (const [key, value] of Object.entries(policy)) {
    if (!key.startsWith(prefix)) continue
    if (value !== undefined && value !== null && value !== '') return value
  }

  return ''
}

const dynamicSumInsuredRow = (context) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const entry = Object.entries(policy).find(
    ([key, value]) => key.startsWith('sum_insured_') && Array.isArray(value) && value.length,
  )

  return entry?.[1]?.[0] || {}
}

const findDynamicSumInsuredValue = (context, suffixes) => {
  const row = dynamicSumInsuredRow(context)
  const entry = Object.entries(row).find(
    ([key, value]) =>
      suffixes.some((suffix) => key.startsWith(`${suffix}_`)) &&
      value !== undefined &&
      value !== null &&
      value !== '',
  )

  return entry?.[1]
}

const dynamicOrFixedValue = (context, suffixes, sources) => {
  const dynamicValue = findDynamicSumInsuredValue(context, suffixes)
  if (dynamicValue !== undefined) return dynamicValue
  return firstValue(context, sources)
}

const formatInvoiceLcNoAndDate = (context) => {
  const invoiceLcNo = findPrefixedPolicyValue(context, 'invoice_lc_no_')
  const invoiceLcDate = formatScheduleDate(findPrefixedPolicyValue(context, 'invoice_lc_date_'))

  return { invoiceLcNo, invoiceLcDate }
}

const formatBlAwbCnRrNoAndDate = (context) => {
  const blAwbCnRrNo = findPrefixedPolicyValue(context, 'b_l_awb_c_n_r_r_no_')
  const blAwbCnRrDate = formatScheduleDate(
    findPrefixedPolicyValue(context, 'b_l_awb_c_n_r_r_date_'),
  )

  return { blAwbCnRrNo, blAwbCnRrDate }
}

export const marineScheduleRelations = [
  { target: 'companyName', sources: ['insurer.company_name'] },
  { target: 'issueDate', sources: ['policy.issue_date_ad', 'policy.issue_date'] },
  // The questionnaire is dated the same day the policy is issued.
  { target: 'questionnaireDate', sources: ['policy.issue_date_ad', 'policy.issue_date'] },
  { target: 'issuePlace', sources: ['policy.branch_name_english', 'policy.issue_place'] },
  { target: 'bankFinance', sources: ['policy.bank_finance'] },
  { target: 'bankFinanceAddress', sources: ['policy.bank_finance_address'] },
  { target: 'policyNumber', sources: ['policy.policy_number'] },
  { target: 'assuredName', sources: ['assured.name'] },
  {
    target: 'sumInsured',
    resolve: (context) =>
      dynamicOrFixedValue(context, ['sum_insured_npr', 'sum_insured'], ['policy.sum_insured']),
  },
  {
    target: 'invoiceValue',
    resolve: (context) => dynamicOrFixedValue(context, ['invoice_value'], ['policy.invoice_value']),
    format: formatAmount,
  },
  {
    target: 'tolerance',
    resolve: (context) => dynamicOrFixedValue(context, ['tolerance'], ['policy.tolerance']),
  },
  {
    target: 'incidentalCost',
    resolve: (context) =>
      dynamicOrFixedValue(context, ['incidental_cost'], ['policy.incidental_cost']),
  },
  { target: 'duty', resolve: (context) => dynamicOrFixedValue(context, ['duty'], ['policy.duty']) },
  {
    target: 'exchangeRate',
    resolve: (context) => dynamicOrFixedValue(context, ['exchange_rate'], ['policy.exchange_rate']),
  },
  {
    target: 'total',
    resolve: (context) => dynamicOrFixedValue(context, ['total'], ['policy.total']),
  },
  {
    target: 'tolerance_percent',
    resolve: (context) => dynamicOrFixedValue(context, ['tolerance_percent'], ['policy.tolerance_percent']),
  },
  {
    target: 'incidental_cost_percent',
    resolve: (context) => dynamicOrFixedValue(context, ['incidental_cost_percent'], ['policy.incidental_cost_percent']),
  },
  {
    target: 'duty_percent',
    resolve: (context) => dynamicOrFixedValue(context, ['duty_percent'], ['policy.duty_percent']),
  },
  {
    target: 'inWords',
    resolve: (context) =>
      wordsFromNumber(
        dynamicOrFixedValue(context, ['sum_insured_npr', 'sum_insured'], ['policy.sum_insured']),
      ),
  },
  { target: 'agentNo', resolve: resolveScheduleAgentCode },
  { target: 'debitNoteNo', sources: ['policy.debit_note_no'] },
  { target: 'vatBillNo', sources: ['policy.vat_bill_no'] },
  { target: 'receiptNumber', sources: ['policy.receipt_number'] },
  { target: 'premiumRows', resolve: resolvePremiumRows },
  { target: 'stampDuty', resolve: resolveStampDuty, format: formatAmount },
  { target: 'vatAmount', resolve: resolveVatAmount, format: formatAmount },
  { target: 'totalPremium', resolve: resolveTotalPremium, format: formatAmount },
  {
    target: 'voyageFrom',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'voyage_from_')) ||
      firstValue(context, ['policy.voyage_from', 'voyageFrom']),
  },
  {
    target: 'voyageTo',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'voyage_to_')) ||
      firstValue(context, ['policy.voyage_to', 'voyageTo']),
  },
  {
    target: 'bLAwbCnRrNo',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'b_l_awb_c_n_r_r_no_')) ||
      firstValue(context, ['policy.b_l_awb_c_n_r_r_no', 'bLAwbCnRrNo']),
  },
  {
    target: 'bLAwbCnRrDate',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'b_l_awb_c_n_r_r_date_')) ||
      firstValue(context, ['policy.b_l_awb_c_n_r_r_date', 'bLAwbCnRrDate']),
  },
  {
    target: 'invoiceLcNo',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'invoice_lc_no_')) ||
      firstValue(context, ['policy.invoice_lc_no', 'invoiceLcNo']),
  },
  {
    target: 'invoiceLcDate',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'invoice_lc_date_')) ||
      firstValue(context, ['policy.invoice_lc_date', 'invoiceLcDate']),
  },
  {
    target: 'invoiceLcNoAndDate',
    resolve: (context) => {
      const { invoiceLcNo, invoiceLcDate } = formatInvoiceLcNoAndDate(context)
      return `${invoiceLcNo}${invoiceLcNo && invoiceLcDate ? ' / ' : ''}${invoiceLcDate}`
    },
  },
  {
    target: 'blAwbCnRrNoAndDate',
    resolve: (context) => {
      const { blAwbCnRrNo, blAwbCnRrDate } = formatBlAwbCnRrNoAndDate(context)
      return `${blAwbCnRrNo}${blAwbCnRrNo && blAwbCnRrDate ? ' / ' : ''}${blAwbCnRrDate}`
    },
  },
  {
    target: 'vesselConveyanceAir',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'vessel_conveyance_air_')) ||
      firstValue(context, ['policy.vessel_conveyance_air', 'vesselConveyanceAir']),
  },
  {
    target: 'dispatchedOn',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'dispatched_on_')) ||
      firstValue(context, ['policy.dispatched_on', 'dispatchedOn']),
  },
  {
    target: 'specialConditionWarranties',
    resolve: (context) =>
      formatSelectedSerials(
        context,
        'special_condition_warranties',
        findPrefixedPolicyValue(context, 'special_condition_warranties_') ||
          firstValue(context, ['policy.special_condition_warranties', 'specialConditionWarranties']),
      ),
  },
  {
    target: 'surveyorName',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'surveyor_name_')) ||
      firstValue(context, ['policy.surveyor_name', 'surveyorName']),
  },
  {
    target: 'deductableExcess',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'deductable_excess_')) ||
      firstValue(context, ['policy.deductable_excess', 'deductableExcess']),
  },
]

export function buildMarineScheduleData(context) {
  return marineScheduleRelations.reduce((data, relation) => {
    let value = relation.resolve ? relation.resolve(context) : getPath(context, relation.sources[0])
    value = formatRelationValue(relation, value, context, 'en')
    data[relation.target] = value ?? ''
    return data
  }, {})
}
