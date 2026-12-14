import {
  buildEnglishMiscellaneousScheduleData,
  commonEnglishMiscellaneousScheduleRelations,
  dynamicEnglishPolicyValue,
  firstEnglishScheduleValue,
  formatEnglishAmount,
  formatEnglishDate,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const trekkingSpecificRelations = [
  {
    target: 'proposedDate',
    sources: ['policy.proposal_date', 'policy.proposed_date'],
    prefixes: ['proposal_date', 'proposed_date'],
    labelPattern: /propos(?:al|ed).*date/i,
    format: formatEnglishDate,
  },
  {
    target: 'institutionOfPolicyHolder',
    sources: ['policy.institution_of_policy_holder', 'policy.policy_holder_institution'],
    prefixes: ['institution_of_policy_holder', 'policy_holder_institution'],
    labelPattern: /institution.*policy.*holder|policy.*holder.*institution/i,
  },
  {
    target: 'proposerNameAddress',
    sources: [
      'policy.proposer_name_and_address',
      'policy.proposer_details',
      'proposerClient.kyc_detail.name_en',
      'proposerClient.kyc_detail.name_np',
      'policy.proposer_name',
    ],
    prefixes: ['proposer_name_and_address', 'proposer_details'],
    labelPattern: /proposer.*name.*address|name.*address.*proposer/i,
  },
  {
    target: 'taxInvoiceNumber',
    sources: ['policy.tax_invoice_number', 'policy.tax_invoice_no', 'policy.invoice_number'],
    prefixes: ['tax_invoice_number', 'tax_invoice_no', 'invoice_number'],
    labelPattern: /tax.*invoice/i,
  },
  {
    target: 'receivedDate',
    sources: ['policy.received_date', 'policy.receipt_date'],
    prefixes: ['received_date', 'receipt_date'],
    labelPattern: /receiv(?:ed|e).*date|receipt.*date/i,
    format: formatEnglishDate,
  },
  {
    target: 'developmentOfficerNumber',
    sources: ['policy.development_officer_number', 'policy.do_number', 'policy.do_no'],
    prefixes: ['development_officer_number', 'do_number', 'do_no'],
    labelPattern: /development.*officer|d\.?\s*o\.?\s*(?:no|number)?/i,
  },
  {
    target: 'agentNumber',
    sources: ['policy.agent_number', 'policy.agent_no', 'policy.agent_license_no'],
    prefixes: ['agent_number', 'agent_no'],
    labelPattern: /agent.*(?:no|number)/i,
  },
  {
    target: 'benefitsCovered',
    sources: ['policy.benefits_covered', 'policy.benefit_covered'],
    prefixes: ['benefits_covered', 'benefit_covered'],
    labelPattern: /benefits?.*covered|covered.*benefits?/i,
  },
  {
    target: 'insuredDetailStatement',
    sources: ['policy.insured_detail_statement', 'policy.insured_details'],
    prefixes: ['insured_detail_statement', 'insured_details', 'attached_schedule_description'],
    labelPattern: /insured.*detail|attached.*schedule/i,
  },
  {
    target: 'trekkingArea',
    sources: ['policy.trekking_area', 'policy.expedition_area'],
    prefixes: ['trekking_area', 'expedition_area'],
    labelPattern: /trekking.*area|expedition.*area/i,
  },
  {
    target: 'medicalExpensesLimit',
    sources: ['policy.accidental_medical_expenses_limit', 'policy.medical_expenses_limit'],
    prefixes: ['accidental_medical_expenses_limit', 'medical_expenses_limit'],
    labelPattern: /accidental.*medical.*expense|medical.*expense.*limit/i,
  },
  {
    target: 'searchRescueUsdLimit',
    sources: ['policy.search_rescue_usd_limit', 'policy.search_and_rescue_usd'],
    prefixes: ['search_rescue_usd_limit', 'search_and_rescue_usd'],
    labelPattern: /search.*rescue.*(?:usd|dollar|\$)/i,
  },
  {
    target: 'searchRescueNprLimit',
    sources: ['policy.search_rescue_npr_limit', 'policy.search_and_rescue_npr'],
    prefixes: ['search_rescue_npr_limit', 'search_and_rescue_npr'],
    labelPattern: /search.*rescue.*(?:npr|nrs|nepal)/i,
  },
  {
    target: 'exchangeRate',
    sources: ['policy.exchange_rate'],
    prefixes: ['exchange_rate'],
    labelPattern: /exchange.*rate/i,
  },
  {
    target: 'coverageDescription',
    sources: ['policy.coverage_description', 'policy.description'],
    prefixes: ['coverage_description', 'trekking_coverage_description', 'description'],
    labelPattern: /coverage.*description|trekking.*description/i,
  },
]

const calculationRows = (context) =>
  Array.isArray(context?.calculationData)
    ? context.calculationData
    : Array.isArray(context?.riskPremium)
      ? context.riskPremium
      : []

const basicPremiumRate = (context) => {
  const row = calculationRows(context).find((item) =>
    /basic\s*premium/i.test(
      String(item?.risk_description || item?.description || item?.label || ''),
    ),
  )
  return row?.rate ?? row?.premium_rate ?? ''
}

const finiteAmount = (value) => {
  const normalized = String(value ?? '').replace(/,/g, '').replace(/[^\d.-]/g, '')
  if (!normalized) return null
  const number = Number(normalized)
  return Number.isFinite(number) ? number : null
}

const lastCalculationAmount = (context) => {
  const rows = calculationRows(context).filter((row) => row?.row_type !== 'group')
  for (let index = rows.length - 1; index >= 0; index -= 1) {
    const amount = finiteAmount(
      rows[index]?.premium_amount ?? rows[index]?.amount ?? rows[index]?.value,
    )
    if (amount !== null) return amount
  }
  return null
}

export const trekkingInsuranceScheduleRelations = [
  ...commonEnglishMiscellaneousScheduleRelations,
  {
    target: 'companyNameNepali',
    sources: ['insurer.name_np', 'policy.insurer_name_np'],
  },
  ...trekkingSpecificRelations,
]

export function buildTrekkingInsuranceScheduleData(context) {
  const data = buildEnglishMiscellaneousScheduleData(context, trekkingInsuranceScheduleRelations)
  const premiumSubtotal = lastCalculationAmount(context) ?? finiteAmount(data.premiumAfterDiscount)
  const explicitVatRate = finiteAmount(
    firstEnglishScheduleValue(context, ['calculations.vat_rate', 'policy.vat_rate']),
  )
  const vatRate = explicitVatRate ?? 0
  const explicitVatAmount = finiteAmount(
    firstEnglishScheduleValue(context, ['calculations.vat_amount', 'policy.vat_amount']),
  )
  const vatAmount =
    explicitVatAmount ?? (premiumSubtotal !== null ? (premiumSubtotal * vatRate) / 100 : null)
  const stampDuty = finiteAmount(data.stampDuty) ?? 20
  const grandTotal =
    premiumSubtotal !== null ? premiumSubtotal + stampDuty + (vatAmount ?? 0) : null

  return {
    ...data,
    basicPremiumRate: basicPremiumRate(context),
    premiumAfterDiscount:
      premiumSubtotal === null ? data.premiumAfterDiscount : formatEnglishAmount(premiumSubtotal),
    vatRate,
    vatAmount: vatAmount === null ? data.vatAmount : formatEnglishAmount(vatAmount),
    totalPremium: grandTotal === null ? data.totalPremium : formatEnglishAmount(grandTotal),
    institutionOfPolicyHolder:
      data.institutionOfPolicyHolder ||
      dynamicEnglishPolicyValue(context, /institution.*policy.*holder/i),
    agentNumber:
      data.agentNumber ||
      firstEnglishScheduleValue(context, ['policy.agent_no', 'policy.agent_license_no']) ||
      data.agencyCode,
  }
}

export const trekkingInsuranceNepaliRelations = [
  {
    target: 'proposerNameAddress',
    sources: [
      'policy.proposer_name_and_address',
      'policy.proposer_details',
      'proposerClient.kyc_detail.name_np',
      'proposerClient.kyc_detail.name_en',
      'policy.proposer_name',
    ],
    prefixes: ['proposer_name_and_address', 'proposer_details'],
    labelPattern: /proposer.*name.*address|name.*address.*proposer/i,
  },
]

export const buildTrekkingInsuranceNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, trekkingInsuranceNepaliRelations)
