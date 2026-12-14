import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import {
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
  firstScheduleValue,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import { formatNepaliAmount, toEnglishDigits } from '@/lib/nepaliNumbers'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const moneyInsuranceSpecificRelations = [
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date'],
    prefixes: ['proposal_date', 'insurance_proposal_date'],
    labelPattern: /proposal.*date|प्रस्ताव.*मिति/i,
  },
  {
    target: 'previousPolicyNumber',
    sources: [
      'policy.previous_policy_number',
      'policy.previous_policy_no',
      'policy.renewal_policy_number',
    ],
    prefixes: [
      'previous_policy_number',
      'previous_policy_no',
      'renewal_policy_number',
      'in_lieu_of_policy_number',
    ],
    labelPattern: /previous.*policy|renewal.*policy|in lieu of policy|पूर्व.*बीमालेख/i,
  },
  {
    target: 'email',
    sources: ['policy.email', 'client.email', 'client.c_email'],
    prefixes: ['email', 'email_address'],
    labelPattern: /e-?mail|इमेल/i,
  },
  {
    target: 'phoneNumber',
    sources: [
      'policy.phone_number',
      'policy.mobile_number',
      'client.phone',
      'client.mobile',
      'client.c_phone',
    ],
    prefixes: ['phone_number', 'phone_no', 'mobile_number', 'mobile_no'],
    labelPattern: /phone|mobile|फोन|मोबाइल/i,
  },
  {
    target: 'businessType',
    sources: ['policy.business_type', 'policy.business', 'policy.occupation'],
    prefixes: ['business_type', 'nature_of_business', 'business', 'occupation'],
    labelPattern: /business.*type|nature.*business|business|occupation|व्यवसाय|कारोबार/i,
  },
  {
    target: 'billReceiptNumber',
    sources: [
      'policy.bill_receipt_number',
      'policy.bill_number',
      'policy.receipt_number',
      'policy.cash_receipt_number',
    ],
    prefixes: [
      'bill_receipt_number',
      'bill_number',
      'receipt_number',
      'cash_receipt_number',
    ],
    labelPattern: /bill.*receipt|bill.*no|receipt.*no|बिल.*रसिद|रसिद.*नं/i,
  },
  {
    target: 'excess',
    sources: ['policy.excess', 'policy.compulsory_excess', 'policy.deductible'],
    prefixes: ['excess', 'compulsory_excess', 'deductible', 'money_insurance_excess'],
    labelPattern: /compulsory.*excess|deductible|excess|अधिक|दाबी.*कट्टा/i,
  },
  {
    target: 'specialConditions',
    sources: ['policy.special_conditions', 'policy.warranties', 'policy.remarks'],
    prefixes: ['special_conditions', 'warranties', 'money_insurance_conditions', 'remarks'],
    labelPattern: /special.*condition|warrant|remarks|विशेष.*शर्त|कैफियत/i,
  },
  {
    target: 'checkedBy',
    sources: ['policy.checked_by', 'policy.prepared_by'],
    prefixes: ['checked_by', 'prepared_by'],
    labelPattern: /checked.*by|prepared.*by|जाँच्ने/i,
  },
  {
    target: 'checkedDate',
    sources: ['policy.checked_date', 'policy.prepared_date'],
    prefixes: ['checked_date', 'prepared_date'],
    labelPattern: /checked.*date|prepared.*date|जाँच.*मिति/i,
  },
  {
    target: 'companyName',
    sources: [
      'insurer.name_np',
      'policy.insurer_name_np',
      'insurer.name',
      'policy.insurer_name',
    ],
  },
]

export const moneyInsuranceScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...moneyInsuranceSpecificRelations,
]

const premiumSourceRows = (context) =>
  (Array.isArray(context?.calculationData) && context.calculationData.length
    ? context.calculationData
    : Array.isArray(context?.riskPremium)
      ? context.riskPremium
      : []
  ).filter((row) => row?.row_type !== 'group')

const rowLabel = (row) =>
  String(
    row?.risk_description_resolved ||
      row?.risk_description ||
      row?.description ||
      row?.label ||
      row?.group_label ||
      '',
  ).trim()

const rowAmount = (row) => row?.premium_amount ?? row?.amount ?? row?.value ?? ''

const finiteAmount = (value) => {
  if (value === '' || value === null || value === undefined) return null
  const normalized = toEnglishDigits(value).replace(/,/g, '').trim()
  if (!/^-?\d+(?:\.\d+)?$/.test(normalized)) return null
  const number = Number(normalized)
  return Number.isFinite(number) ? number : null
}

const buildMoneyPremiumRows = (context, data) => {
  const calculationRows = premiumSourceRows(context)
    .filter((row) => rowLabel(row) && finiteAmount(rowAmount(row)) !== null)
    .map((row) => ({
      label: rowLabel(row),
      sumInsured:
        row?.sum_insured ??
        row?.total_sum_insured ??
        row?.insured_amount ??
        row?.base_amount ??
        row?.coverage_amount ??
        row?.risk_amount ??
        '',
      rate: row?.premium_rate ?? row?.rate_value ?? row?.rate ?? '',
      amount: rowAmount(row),
      total: row?.row_type === 'subtotal' || /(?:sub\s*)?total|जम्मा/i.test(rowLabel(row)),
    }))

  if (!calculationRows.length) return []

  const finalPremium = [...calculationRows]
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
      ? finalPremium + stampDuty + vatAmount
      : finiteAmount(data.totalPremium) ?? 0

  return withoutZeroAmountRows([
    ...calculationRows,
    {
      label: 'Stamp Duty',
      rate: '',
      amount: formatNepaliAmount(stampDuty),
      appended: true,
    },
    {
      label: `VAT ${vatRate.toFixed(2)}%`,
      rate: '',
      amount: formatNepaliAmount(vatAmount),
      appended: true,
    },
    {
      label: 'Total Premium',
      rate: '',
      amount: formatNepaliAmount(totalPremium),
      total: true,
      appended: true,
    },
  ])
}

export function buildMoneyInsuranceScheduleData(context) {
  const data = buildMiscellaneousScheduleData(context, moneyInsuranceScheduleRelations)
  return {
    ...data,
    premiumRows: buildMoneyPremiumRows(context, data),
  }
}

// English twin: the native companyName reads insurer.name_np first, which the common overlay does not cover.
export const moneyEnglishRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.insurer_name', 'insurer.name'],
  },
]

export const buildMoneyEnglishScheduleData = (data, context) =>
  toEnglishScheduleData(data, context, moneyEnglishRelations)
