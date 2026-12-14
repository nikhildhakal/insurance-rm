import {
  buildRawCalculationPremiumRows,
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { resolveTemplateText, warrantyText } from '@/lib/warrantyTemplateText'

const generalTemplateText = (context, language) =>
  resolveTemplateText(warrantyText(context?.warranties, 'general_template', language), {
    fields: context?.productionFields || [],
    policy: context?.policy || {},
    defaultStampDuty: context?.defaultStampDuty,
    // The language of the schedule, so English text names address parts in English.
    language,
    // Province, district and municipality names, when the caller has loaded them.
    lookups: context?.addressLookups,
  })

const burglarySpecificRelations = [
  {
    target: 'bankName',
    sources: ['policy.bank_finance', 'policy.account_insured', 'policy.financing_institution_name'],
    prefixes: ['bank_finance', 'bank_name', 'financing_institution_name'],
    labelPattern: /bank|finance|बैंक|वित्त/i,
  },
  {
    target: 'bankBranch',
    sources: ['policy.bank_branch', 'policy.financing_institution_branch'],
    prefixes: ['bank_branch', 'branch_name', 'financing_institution_branch'],
    labelPattern: /branch|शाखा/i,
  },
  {
    target: 'borrowerName',
    sources: ['policy.borrower_name', 'policy.debtor_name'],
    prefixes: ['borrower_name', 'debtor_name', 'loan_holder_name'],
    labelPattern: /borrower|debtor|ऋणी/i,
  },
  {
    target: 'borrowerAddress',
    sources: ['policy.borrower_address', 'policy.debtor_address'],
    prefixes: ['borrower_address', 'debtor_address', 'loan_holder_address'],
    labelPattern: /(?:borrower|debtor|ऋणी).*address|address.*(?:borrower|debtor|ऋणी)/i,
  },
  {
    target: 'riskLocation',
    sources: ['policy.risk_location', 'policy.location_of_risk'],
    prefixes: ['risk_location', 'location_of_risk', 'location_of_property'],
    labelPattern:
      /location.*(?:risk|property)|(?:risk|property).*location|जोखिम.*स्थान|सम्पत्ति.*स्थान/i,
  },
  {
    target: 'propertyDescription',
    sources: [
      'policy.location_of_insured_property',
      'policy.property_description',
      'policy.description_of_property',
    ],
    prefixes: ['location_of_insured_property', 'property_description', 'description_of_property'],
    labelPattern:
      /location.*insured.*property|insured.*property.*location|description.*property|property.*description|सम्पत्ति.*स्थान|सम्पत्ति.*विवरण/i,
  },
]

export const burglaryHouseBreakingScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...burglarySpecificRelations,
]

export const buildBurglaryHouseBreakingScheduleData = (context) => {
  const data = buildMiscellaneousScheduleData(context, burglaryHouseBreakingScheduleRelations)
  return {
    ...data,
    premiumRows: buildRawCalculationPremiumRows(context, data),
    generalTemplate: generalTemplateText(context, 'ne'),
  }
}

// English twin: the native companyName reads insurer.name_np first, which the common overlay does not cover.
export const burglaryHouseBreakingEnglishRelations = [
  {
    target: 'bankName',
    sources: ['policy.bank_finance_name_en', 'policy.bank_finance', 'policy.account_insured', 'policy.financing_institution_name'],
  },
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.insurer_name', 'insurer.name'],
  },
]

export const buildBurglaryHouseBreakingEnglishScheduleData = (data, context) => ({
  ...toEnglishScheduleData(data, context, burglaryHouseBreakingEnglishRelations),
  generalTemplate: generalTemplateText(context, 'en'),
})
