import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import {
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
  firstScheduleValue,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import { formatNepaliAmount, numericValue } from '@/lib/nepaliNumbers'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const bankersSpecificRelations = [
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date'],
    prefixes: ['proposal_date'],
    labelPattern: /proposal.*date|प्रस्ताव.*मिति/i,
  },
  {
    target: 'phoneNumber',
    sources: ['policy.phone_number', 'client.phone'],
    prefixes: ['phone_number', 'phone_no'],
    labelPattern: /phone|फोन/i,
  },
  {
    target: 'mobileNumber',
    sources: ['policy.mobile_number', 'client.mobile'],
    prefixes: ['mobile_number', 'mobile_no'],
    labelPattern: /mobile|मोबाइल/i,
  },
  {
    target: 'email',
    sources: ['policy.email', 'client.email'],
    prefixes: ['email', 'email_address'],
    labelPattern: /e-?mail|इमेल/i,
  },
  {
    target: 'panNumber',
    sources: ['policy.pan_number', 'client.pan_number'],
    prefixes: ['pan_number', 'pan_no'],
    labelPattern: /pan|पान/i,
  },
  {
    target: 'ordinaryExcess',
    sources: ['policy.ordinary_claim'],
    prefixes: ['ordinary_claim'],
    labelPattern: /ordinary.*claim|साधारण.*दाबी/i,
  },
  {
    target: 'riskExcess',
    sources: ['policy.risk_claim', 'policy.compulsory_claim'],
    prefixes: ['risk_claim', 'compulsory_claim'],
    labelPattern: /risk.*claim|compulsory.*claim|जोखिम.*दाबी/i,
  },
  {
    target: 'endorsements',
    sources: ['policy.confirmations', 'policy.remarks'],
    prefixes: ['confirmations', 'bankers_blanket_confirmations', 'remarks'],
    labelPattern: /endorsement|सम्पुष्टि|कैफियत/i,
  },
]

const amount = (row) => row?.premium_amount ?? row?.amount ?? row?.value ?? ''
const label = (row) =>
  String(
    row?.risk_description_resolved || row?.risk_description || row?.description || row?.label || '',
  ).trim()
const finiteAmount = (value) => {
  if (value === '' || value === null || value === undefined) return null
  const parsed = numericValue(value)
  return Number.isFinite(parsed) ? parsed : null
}

const calculationRows = (context) => {
  const rows = Array.isArray(context?.calculationData) && context.calculationData.length
    ? context.calculationData
    : Array.isArray(context?.riskPremium)
      ? context.riskPremium
      : []

  return rows
    .filter((row) => row?.row_type !== 'group' && label(row) && finiteAmount(amount(row)) !== null)
    .map((row) => ({
      label: label(row),
      rate: row?.rate ?? row?.premium_rate ?? '',
      amount: formatNepaliAmount(amount(row)),
      total: /sub\s*total|subtotal|grand\s*total|total\s*premium/i.test(label(row)),
    }))
}

export const bankersBlanketIndemnityScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...bankersSpecificRelations,
]

export function buildBankersBlanketIndemnityScheduleData(context) {
  const data = buildMiscellaneousScheduleData(context, bankersBlanketIndemnityScheduleRelations)
  const premiumRows = calculationRows(context)
  const lastCalculationAmount = [...premiumRows]
    .reverse()
    .map((row) => finiteAmount(row.amount))
    .find((value) => value !== null)
  const stampDuty = finiteAmount(data.stampDuty) ?? 20
  const vatRate = finiteAmount(data.vatRate) ?? 13
  const storedVatAmount = finiteAmount(
    firstScheduleValue(context, ['calculations.vat_amount', 'policy.vat_amount']),
  )
  const vatAmount =
    storedVatAmount ??
    (lastCalculationAmount !== undefined ? (lastCalculationAmount * vatRate) / 100 : 0)
  const calculatedTotal =
    lastCalculationAmount !== undefined && lastCalculationAmount !== null
      ? formatNepaliAmount(lastCalculationAmount + stampDuty + vatAmount)
      : data.totalPremium
  const calculationBasedPremiumRows = [
    ...premiumRows,
    { label: 'Stamp Duty', amount: formatNepaliAmount(stampDuty) },
    { label: `VAT ${vatRate}%`, amount: formatNepaliAmount(vatAmount) },
    { label: 'Total Premium', amount: calculatedTotal, total: true },
  ]

  return {
    ...data,
    premiumRows: withoutZeroAmountRows(
      premiumRows.length > 0
        ? calculationBasedPremiumRows
        : [
            { label: 'शुरु बीमाशुल्क', amount: data.grossPremium },
            {
              label: 'प्रत्यक्ष छुट',
              amount: data.discountAmount ? `(${data.discountAmount})` : '',
            },
            { label: 'जम्मा', amount: data.premiumAfterDiscount, total: true },
            { label: 'हुलदंगा/आतंकवाद/द्वेषपूर्ण कार्य', amount: data.riotPremium },
            { label: 'जम्मा', amount: data.premiumSubtotal, total: true },
            { label: 'टिकट', amount: data.stampDuty },
            { label: `${data.vatRate || 13} % मू. अ. कर. रु`, amount: data.vatAmount },
            { label: 'कुल बीमा शुल्क', amount: data.totalPremium, total: true },
          ],
    ),
  }
}

// English twin: the native companyName reads insurer.name_np first, which the common overlay does not cover.
export const bankersBlanketEnglishRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.insurer_name', 'insurer.name'],
  },
]

// Fixed Nepali labels of the fallback premium block (used only when there are no calculation rows).
const fallbackPremiumLabels = {
  'शुरु बीमाशुल्क': 'Gross Premium',
  'प्रत्यक्ष छुट': 'Direct Discount',
  जम्मा: 'Total',
  'हुलदंगा/आतंकवाद/द्वेषपूर्ण कार्य': 'Riot / Terrorism / Malicious Damage',
  टिकट: 'Stamp Duty',
  'कुल बीमा शुल्क': 'Total Premium',
}

const englishFallbackLabel = (label) => {
  const vat = /^\s*(.*?)\s*%\s*मू\.\s*अ\.\s*कर\.\s*रु\s*$/.exec(label)
  if (vat) return `VAT ${vat[1]}%`
  return fallbackPremiumLabels[label] ?? label
}

export function buildBankersBlanketEnglishScheduleData(data, context) {
  const english = toEnglishScheduleData(data, context, bankersBlanketEnglishRelations)
  // Stored calculation rows print as stored; only the fixed fallback labels are translated.
  if (calculationRows(context).length > 0 || !Array.isArray(english.premiumRows)) return english
  return {
    ...english,
    premiumRows: english.premiumRows.map((row) => ({ ...row, label: englishFallbackLabel(row.label) })),
  }
}
