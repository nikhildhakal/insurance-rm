import {
  buildEnglishMiscellaneousScheduleData,
  commonEnglishMiscellaneousScheduleRelations,
  dynamicEnglishPolicyValue,
  firstEnglishScheduleValue,
  formatEnglishAmount,
  prefixedEnglishPolicyValue,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { formatSchedulePartyName } from '@/components/underwriting/templates/data/scheduleRelationFormat'

const dynamicValue = (context, pattern, prefixes = []) =>
  dynamicEnglishPolicyValue(context, pattern, prefixes)

const finiteAmount = (value) => {
  if (typeof value === 'number') return Number.isFinite(value) ? value : null
  if (typeof value !== 'string') return null
  const normalized = value.replace(/,/g, '').trim()
  if (!/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/.test(normalized)) return null
  const amount = Number(normalized)
  return Number.isFinite(amount) ? amount : null
}

const calculationRows = (context) => {
  if (Array.isArray(context?.calculationData)) return context.calculationData
  if (Array.isArray(context?.calculation_data)) return context.calculation_data
  if (Array.isArray(context?.policy?.calculation_data)) return context.policy.calculation_data
  return []
}

const calculationRowAmount = (row) =>
  finiteAmount(row?.premium_amount ?? row?.amount ?? row?.value ?? row?.rate)

const isSubtotalLabel = (label) => {
  const normalized = String(label ?? '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, ' ')
    .trim()
  return /\bsub\s*total\b/.test(normalized)
}

// Keep this aligned with the premium-row selection used by Electronic Equipment schedules.
const lastPremiumGroupRows = (context) => {
  const rows = calculationRows(context)
  const lastFieldWithGroup = [...rows]
    .reverse()
    .find((row) => row?.row_type === 'field' && row.group_key)
  const lastGroupKey = lastFieldWithGroup?.group_key || ''
  const groupRows = rows
    .filter((row) => row?.row_type === 'field' && row.group_key === lastGroupKey)
    .map((row) => ({
      label:
        row.risk_description_resolved ||
        row.risk_description ||
        row.description ||
        row.group_label ||
        'Premium',
      rate: row.rate ?? row.premium_rate ?? '',
      amount: calculationRowAmount(row),
    }))

  const subtotalsAfterZero = new Set()
  groupRows.forEach((row, index) => {
    if (row.amount === 0 && isSubtotalLabel(groupRows[index + 1]?.label)) {
      subtotalsAfterZero.add(index + 1)
    }
  })

  const visibleRows = groupRows.filter(
    (row, index) => row.amount !== null && row.amount !== 0 && !subtotalsAfterZero.has(index),
  )
  const previousRow = visibleRows.at(-2)
  const lastRow = visibleRows.at(-1)
  if (previousRow && lastRow && Math.abs(previousRow.amount - lastRow.amount) < 0.005) {
    return [...visibleRows.slice(0, -2), lastRow]
  }
  return visibleRows
}

const resolvePremiumValues = (context) => {
  const rows = lastPremiumGroupRows(context)
  if (!rows.length) return { premiumLines: [] }

  const premiumSubtotal = rows[rows.length - 1].amount
  const stampDuty =
    finiteAmount(
      firstEnglishScheduleValue(context, [
        'calculations.stamp_duty',
        'policy.stamp_duty',
        'policy.ticket_fee',
      ]),
    ) ?? 20
  const vatRate =
    finiteAmount(
      firstEnglishScheduleValue(context, ['calculations.vat_rate', 'policy.vat_rate']),
    ) ?? 13
  const vatAmount = (premiumSubtotal * vatRate) / 100

  return {
    premiumLines: rows.map((row) => ({
      label: row.label,
      rate: row.rate,
      amount: formatEnglishAmount(row.amount),
    })),
    stampDuty,
    vatRate,
    vatAmount,
    totalPremium: premiumSubtotal + stampDuty + vatAmount,
  }
}

const fidelitySpecificRelations = [
  {
    target: 'billNumber',
    sources: ['policy.bill_number', 'policy.invoice_number'],
    prefixes: ['bill_number', 'invoice_number'],
    labelPattern: /bill.*no|invoice.*no/i,
  },
  {
    target: 'amountOfGuarantee',
    sources: ['policy.amount_of_guarantee', 'policy.total_sum_insured', 'policy.sum_insured'],
    prefixes: ['amount_of_guarantee', 'total_sum_insured', 'sum_insured'],
    labelPattern: /amount.*guarantee|total.*sum.*insured|sum.*insured/i,
    format: formatEnglishAmount,
  },
  {
    target: 'coverageDescription',
    sources: ['policy.coverage_description', 'policy.risk_description'],
    prefixes: ['coverage_description', 'risk_description', 'fidelity_guarantee_coverage'],
    labelPattern: /coverage.*description|risk.*description|fidelity.*coverage/i,
  },
  {
    target: 'deductible',
    sources: ['policy.deductible', 'policy.excess'],
    prefixes: ['deductible', 'excess'],
    labelPattern: /deductible|excess/i,
  },
]

export const fidelityGuaranteeScheduleRelations = [
  ...commonEnglishMiscellaneousScheduleRelations,
  ...fidelitySpecificRelations,
]

export function buildFidelityGuaranteeScheduleData(context) {
  const data = buildEnglishMiscellaneousScheduleData(
    context,
    fidelityGuaranteeScheduleRelations,
  )
  const premiumValues = resolvePremiumValues(context)

  return {
    ...data,
    ...premiumValues,
    insuredName: formatSchedulePartyName(
      'insuredName',
      firstEnglishScheduleValue(context, [
        'client.kyc_detail.name',
        'client.name',
        'client.c_name',
        'policy.insured_name',
      ]) || data.insuredName,
      context,
      'en',
    ),
    insuredAddress:
      firstEnglishScheduleValue(context, [
        'client.permanentAddressEn',
        'client.permanent_address_en',
        'client.permanent_address',
        'client.permanentAddress',
        'client.c_address',
        'policy.insured_address',
      ]) || data.insuredAddress,
    amountOfGuarantee:
      data.amountOfGuarantee ||
      data.totalSumInsured ||
      formatEnglishAmount(
        prefixedEnglishPolicyValue(context, ['amount_of_guarantee', 'sum_insured']),
      ),
    coverageDescription:
      data.coverageDescription ||
      dynamicValue(context, /coverage.*description|fidelity.*coverage/i),
    deductible:
      data.deductible || dynamicValue(context, /deductible|excess/i, ['deductible', 'excess']),
  }
}

export const buildFidelityGuaranteeNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context)
