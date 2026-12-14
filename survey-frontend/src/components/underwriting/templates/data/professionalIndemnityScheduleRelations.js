import {
  buildEnglishMiscellaneousScheduleData,
  commonEnglishMiscellaneousScheduleRelations,
  firstEnglishScheduleValue,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { buildLiabilityPremiumRows } from '@/components/underwriting/templates/data/publicLiabilityScheduleRelations'

const professionalIndemnitySpecificRelations = [
  {
    target: 'billNumber',
    sources: ['policy.bill_number', 'policy.invoice_number'],
    prefixes: ['bill_number', 'invoice_number'],
    labelPattern: /bill.*(?:no|number)|invoice.*(?:no|number)/i,
  },
  {
    target: 'accountInsured',
    sources: ['policy.account_insured'],
    prefixes: ['account_insured'],
    labelPattern: /^account.*insured$/i,
  },
  {
    target: 'accountInsuredAddress',
    sources: ['policy.account_insured_address'],
    prefixes: ['account_insured_address'],
    labelPattern: /account.*insured.*address/i,
  },
  {
    target: 'business',
    sources: ['policy.business', 'policy.the_business', 'policy.nature_of_business'],
    prefixes: ['the_business', 'business', 'nature_of_business'],
    labelPattern: /^(?:the\s*)?business$|nature.*business/i,
  },
  {
    target: 'territorialLimits',
    sources: ['policy.territorial_limits'],
    prefixes: ['territorial_limits'],
    labelPattern: /territorial.*limits/i,
  },
  {
    target: 'descriptionOfRisk',
    sources: ['policy.description_of_risk', 'policy.risk_description'],
    prefixes: ['description_of_risk', 'risk_description'],
    labelPattern: /description.*risk|risk.*description/i,
  },
  {
    target: 'compulsoryExcess',
    sources: ['policy.compulsory_excess', 'policy.excess', 'policy.deductible'],
    prefixes: ['compulsory_excess', 'excess', 'deductible'],
    labelPattern: /compulsory.*excess|deductible|^excess$/i,
  },
  {
    target: 'contractPeriod',
    sources: ['policy.contract_period'],
    prefixes: ['contract_period'],
    labelPattern: /contract.*period/i,
  },
  {
    target: 'warrantyDate',
    sources: ['policy.warranty_date', 'policy.warranted_date'],
    prefixes: ['warranty_date', 'warranted_date'],
    labelPattern: /warrant(?:y|ed).*date/i,
  },
]

export const professionalIndemnityScheduleRelations = [
  ...commonEnglishMiscellaneousScheduleRelations,
  ...professionalIndemnitySpecificRelations,
]

export function buildProfessionalIndemnityScheduleData(context) {
  const data = buildEnglishMiscellaneousScheduleData(
    context,
    professionalIndemnityScheduleRelations,
  )

  return {
    ...data,
    premiumRows: buildLiabilityPremiumRows(context, data, 'Basic Premium'),
    accountInsured:
      data.accountInsured || firstEnglishScheduleValue(context, ['policy.account_insured']),
    accountInsuredAddress:
      data.accountInsuredAddress ||
      firstEnglishScheduleValue(context, ['policy.account_insured_address']),
  }
}

export const buildProfessionalIndemnityNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context)
