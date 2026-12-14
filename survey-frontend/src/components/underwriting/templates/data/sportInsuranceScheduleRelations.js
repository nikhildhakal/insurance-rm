import {
  buildRawCalculationPremiumRows,
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import {
  commonEnglishMiscellaneousScheduleRelations,
  resolveEnglishScheduleRelation,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { preferLookupValue } from '@/components/underwriting/templates/data/personalAccidentScheduleRelations'

const sportSpecificRelations = [
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date'],
    prefixes: ['proposal_date', 'insurance_proposal_date'],
    labelPattern: /proposal.*date|प्रस्ताव.*मिति/i,
  },
  {
    target: 'protectedPersonsDescription',
    sources: ['policy.nature_of_sport', 'policy.event_description'],
    prefixes: ['nature_of_sport_', 'nature_of_sports_', 'event_description'],
    labelPattern:
      /persons?.*(?:covered|protected|insured)|event.*description|tournament|संरक्षण.*बीमित|प्रतियोगिता|खेलाडी/i,
  },
  {
    target: 'proposerName',
    sources: [
      'proposerClient.kyc_detail.name_np',
      'proposerClient.kyc_detail.name_en',
      'policy.proposer_name',
      'policy.name_of_proposer',
    ],
    prefixes: ['proposer_name', 'name_of_proposer'],
    labelPattern: /proposer.*name|name.*proposer|प्रस्तावक.*नाम/i,
  },
  {
    target: 'proposerAddress',
    sources: ['policy.proposer_address', 'policy.address_of_proposer'],
    prefixes: ['proposer_address', 'address_of_proposer'],
    labelPattern: /proposer.*address|address.*proposer|प्रस्तावक.*ठेगाना/i,
  },
  {
    target: 'proposerOccupation',
    sources: ['policy.proposer_occupation', 'policy.business'],
    prefixes: ['proposer_occupation', 'business_of_proposer'],
    labelPattern: /proposer.*occupation|occupation.*proposer|प्रस्तावक.*पेशा/i,
  },
  {
    target: 'policyHolderName',
    sources: ['policy.policy_holder_name', 'policy.organization_name'],
    prefixes: ['policy_holder_name', 'name_of_policy_holder', 'organization_name'],
    labelPattern: /policy.*holder.*name|organization.*name|बीमालेख.*धारक.*नाम|संस्थाको.*नाम/i,
  },
  {
    target: 'policyHolderAddress',
    sources: ['policy.policy_holder_address', 'policy.organization_address'],
    prefixes: ['policy_holder_address', 'address_of_policy_holder', 'organization_address'],
    labelPattern: /policy.*holder.*address|organization.*address|बीमालेख.*धारक.*ठेगाना/i,
  },
  {
    target: 'sumInsuredInWords',
    sources: ['policy.sum_insured_in_words'],
    prefixes: ['sum_insured_in_words', 'insured_amount_in_words'],
    labelPattern: /sum.*insured.*words|insured.*amount.*words|अक्षरेपी/i,
  },
  {
    target: 'billNumber',
    sources: ['policy.bill_number', 'policy.invoice_number'],
    prefixes: ['bill_number', 'invoice_number'],
    labelPattern: /bill.*no|invoice.*no|बिल.*नं|विजक.*नं/i,
  },
  {
    target: 'receiptIssuedTime',
    sources: ['policy.receipt_issued_time', 'policy.receipt_time'],
    prefixes: ['receipt_issued_time', 'receipt_time'],
    labelPattern: /receipt.*(?:issued.*)?time|रसिद.*समय/i,
  },
  {
    target: 'coverageDescription',
    sources: ['policy.coverage_description', 'policy.risk_description'],
    prefixes: ['coverage_description', 'risk_description', 'sport_insurance_coverage'],
    labelPattern: /coverage.*description|risk.*description|खेलकुद.*जोखिम|बीमा.*विवरण/i,
  },
]

export const sportInsuranceScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...sportSpecificRelations,
]

export function buildSportInsuranceScheduleData(context) {
  const data = buildMiscellaneousScheduleData(context, sportInsuranceScheduleRelations)
  return {
    ...data,
    premiumRows: buildRawCalculationPremiumRows(context, data),
    proposerName: data.proposerName || data.insuredName,
    proposerAddress: data.proposerAddress || data.insuredAddress,
    policyHolderName: data.policyHolderName || data.insuredName,
    policyHolderAddress: data.policyHolderAddress || data.insuredAddress,
  }
}

export const englishLookup = (value) => preferLookupValue(value, 'en')

// Free text prints as stored; only option objects are resolved (English first, never a bare id).
export const englishOptionText = (value) =>
  value && typeof value === 'object' ? englishLookup(value) : value

const englishInsuredRelation = (target) =>
  commonEnglishMiscellaneousScheduleRelations.find((relation) => relation.target === target)

// Native falls back from the proposer / holder to the insured; the twin falls back to the English insured.
export const withEnglishInsuredFallback = (target, insuredTarget, relation, extra = {}) => ({
  target,
  resolve: (context) =>
    resolveEnglishScheduleRelation(context, relation) ||
    resolveEnglishScheduleRelation(context, englishInsuredRelation(insuredTarget)),
  ...extra,
})

// English twin. The native proposer reads name_np first, and the proposer / holder fall back to the
// Nepali insured, so each gets English-first sources here. When no English value exists the Nepali
// value from the native data stays.
export const sportEnglishRelations = [
  {
    target: 'protectedPersonsDescription',
    sources: ['policy.nature_of_sport', 'policy.event_description'],
    prefixes: ['nature_of_sport_', 'nature_of_sports_', 'event_description'],
    labelPattern:
      /persons?.*(?:covered|protected|insured)|event.*description|tournament|\u0938\u0902\u0930\u0915\u094D\u0937\u0923.*\u092C\u0940\u092E\u093F\u0924|\u092A\u094D\u0930\u0924\u093F\u092F\u094B\u0917\u093F\u0924\u093E|\u0916\u0947\u0932\u093E\u0921\u0940/i,
    format: englishOptionText,
  },
  {
    target: 'coverageDescription',
    sources: ['policy.coverage_description', 'policy.risk_description'],
    prefixes: ['coverage_description', 'risk_description', 'sport_insurance_coverage'],
    labelPattern:
      /coverage.*description|risk.*description|\u0916\u0947\u0932\u0915\u0941\u0926.*\u091C\u094B\u0916\u093F\u092E|\u092C\u0940\u092E\u093E.*\u0935\u093F\u0935\u0930\u0923/i,
    format: englishOptionText,
  },
  withEnglishInsuredFallback('proposerName', 'insuredName', {
    sources: [
      'proposerClient.kyc_detail.name_en',
      'proposerClient.kyc_detail.name',
      'policy.proposer_name',
      'policy.name_of_proposer',
      'proposerClient.kyc_detail.name_np',
    ],
    prefixes: ['proposer_name', 'name_of_proposer'],
    labelPattern: /proposer.*name|name.*proposer|\u092A\u094D\u0930\u0938\u094D\u0924\u093E\u0935\u0915.*\u0928\u093E\u092E/i,
  }),
  withEnglishInsuredFallback('proposerAddress', 'insuredAddress', {
    sources: ['policy.proposer_address', 'policy.address_of_proposer'],
    prefixes: ['proposer_address', 'address_of_proposer'],
    labelPattern: /proposer.*address|address.*proposer|\u092A\u094D\u0930\u0938\u094D\u0924\u093E\u0935\u0915.*\u0920\u0947\u0917\u093E\u0928\u093E/i,
  }),
  {
    target: 'proposerOccupation',
    sources: ['policy.proposer_occupation', 'policy.business'],
    prefixes: ['proposer_occupation', 'business_of_proposer'],
    labelPattern: /proposer.*occupation|occupation.*proposer|\u092A\u094D\u0930\u0938\u094D\u0924\u093E\u0935\u0915.*\u092A\u0947\u0936\u093E/i,
    format: englishLookup,
  },
  withEnglishInsuredFallback('policyHolderName', 'insuredName', {
    sources: ['policy.policy_holder_name', 'policy.organization_name'],
    prefixes: ['policy_holder_name', 'name_of_policy_holder', 'organization_name'],
    labelPattern: /policy.*holder.*name|organization.*name|\u092C\u0940\u092E\u093E\u0932\u0947\u0916.*\u0927\u093E\u0930\u0915.*\u0928\u093E\u092E|\u0938\u0902\u0938\u094D\u0925\u093E\u0915\u094B.*\u0928\u093E\u092E/i,
  }),
  withEnglishInsuredFallback('policyHolderAddress', 'insuredAddress', {
    sources: ['policy.policy_holder_address', 'policy.organization_address'],
    prefixes: ['policy_holder_address', 'address_of_policy_holder', 'organization_address'],
    labelPattern: /policy.*holder.*address|organization.*address|\u092C\u0940\u092E\u093E\u0932\u0947\u0916.*\u0927\u093E\u0930\u0915.*\u0920\u0947\u0917\u093E\u0928\u093E/i,
  }),
  // The common English companyName skips insurer.name.
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.insurer_name', 'insurer.name'],
  },
]

export const buildSportEnglishScheduleData = (data, context) =>
  toEnglishScheduleData(data, context, sportEnglishRelations)
