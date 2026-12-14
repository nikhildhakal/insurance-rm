import {
  buildMiscellaneousScheduleData,
  buildRawCalculationPremiumRows,
  commonMiscellaneousScheduleRelations,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import {
  englishLookup,
  englishOptionText,
  sportEnglishRelations,
  withEnglishInsuredFallback,
} from '@/components/underwriting/templates/data/sportInsuranceScheduleRelations'

const groupPersonalAccidentSpecificRelations = [
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date'],
    prefixes: ['proposal_date', 'insurance_proposal_date'],
    labelPattern: /proposal.*date|प्रस्ताव.*मिति/i,
  },
  {
    target: 'protectedPersonsDescription',
    sources: [
      'policy.covered_insureds',
      'policy.covered_persons',
      'policy.insured_group_description',
    ],
    prefixes: [
      'covered_insureds',
      'covered_persons',
      'protected_persons',
      'insured_group_description',
      'group_personal_accident_insureds',
    ],
    labelPattern: /persons?.*(?:covered|protected|insured)|insured.*group|रक्षावरण.*बीमित|संरक्षण.*बीमित/i,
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
    prefixes: ['proposer_occupation', 'business_of_proposer', 'profession'],
    labelPattern: /proposer.*occupation|occupation.*proposer|profession|प्रस्तावक.*पेशा/i,
  },
  {
    target: 'policyHolderName',
    sources: ['policy.policy_holder_name', 'policy.organization_name'],
    prefixes: ['policy_holder_name', 'name_of_policy_holder', 'organization_name'],
    labelPattern: /policy.*holder.*name|organization.*name|बीमालेख.*धारक.*नाम|संस्था.*नाम/i,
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
    target: 'receiptNumber',
    sources: [
      'policy.receipt_number',
      'policy.receipt_no',
      'policy.cash_receipt_number',
    ],
    prefixes: ['receipt_number', 'receipt_no', 'cash_receipt_number'],
    labelPattern: /receipt.*no|रसिद.*नं/i,
  },
  {
    target: 'receiptIssuedTime',
    sources: ['policy.receipt_issued_time', 'policy.receipt_time'],
    prefixes: ['receipt_issued_time', 'receipt_time'],
    labelPattern: /receipt.*(?:issued.*)?time|रसिद.*समय/i,
  },
  {
    target: 'coverageDescription',
    sources: [
      'policy.coverage_description',
      'policy.risk_description',
      'policy.endorsement_description',
    ],
    prefixes: [
      'coverage_description',
      'risk_description',
      'endorsement_description',
      'group_personal_accident_coverage',
    ],
    labelPattern: /coverage.*description|risk.*description|endorsement|बीमा.*विवरण|जोखिम.*विवरण/i,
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

export const groupPersonalAccidentScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...groupPersonalAccidentSpecificRelations,
]

export function buildGroupPersonalAccidentScheduleData(context) {
  const data = buildMiscellaneousScheduleData(context, groupPersonalAccidentScheduleRelations)

  return {
    ...data,
    premiumRows: buildRawCalculationPremiumRows(context, data),
    proposerName: data.proposerName || data.insuredName,
    proposerAddress: data.proposerAddress || data.insuredAddress,
    policyHolderName: data.policyHolderName || data.insuredName,
    policyHolderAddress: data.policyHolderAddress || data.insuredAddress,
  }
}

// English twin. Sport's English relations cover the shared targets (proposer name / address,
// holder address, company). Group PA reads different sources for the targets below, so those are
// replaced rather than reused.
const groupPersonalAccidentOwnEnglishTargets = [
  'protectedPersonsDescription',
  'coverageDescription',
  'proposerOccupation',
  'policyHolderName',
  'receiptNumber',
]

export const groupPersonalAccidentEnglishRelations = [
  ...sportEnglishRelations.filter(
    (relation) => !groupPersonalAccidentOwnEnglishTargets.includes(relation.target),
  ),
  {
    target: 'protectedPersonsDescription',
    sources: [
      'policy.covered_insureds',
      'policy.covered_persons',
      'policy.insured_group_description',
    ],
    prefixes: [
      'covered_insureds',
      'covered_persons',
      'protected_persons',
      'insured_group_description',
      'group_personal_accident_insureds',
    ],
    labelPattern: /persons?.*(?:covered|protected|insured)|insured.*group|\u0930\u0915\u094D\u0937\u093E\u0935\u0930\u0923.*\u092C\u0940\u092E\u093F\u0924|\u0938\u0902\u0930\u0915\u094D\u0937\u0923.*\u092C\u0940\u092E\u093F\u0924/i,
    format: englishOptionText,
  },
  {
    target: 'coverageDescription',
    sources: [
      'policy.coverage_description',
      'policy.risk_description',
      'policy.endorsement_description',
    ],
    prefixes: [
      'coverage_description',
      'risk_description',
      'endorsement_description',
      'group_personal_accident_coverage',
    ],
    labelPattern: /coverage.*description|risk.*description|endorsement|\u092C\u0940\u092E\u093E.*\u0935\u093F\u0935\u0930\u0923|\u091C\u094B\u0916\u093F\u092E.*\u0935\u093F\u0935\u0930\u0923/i,
    format: englishOptionText,
  },
  {
    target: 'receiptNumber',
    sources: ['policy.receipt_number', 'policy.receipt_no', 'policy.cash_receipt_number'],
    prefixes: ['receipt_number', 'receipt_no', 'cash_receipt_number'],
  },
  {
    target: 'proposerOccupation',
    sources: ['policy.proposer_occupation', 'policy.business'],
    prefixes: ['proposer_occupation', 'business_of_proposer', 'profession'],
    labelPattern: /proposer.*occupation|occupation.*proposer|profession|\u092A\u094D\u0930\u0938\u094D\u0924\u093E\u0935\u0915.*\u092A\u0947\u0936\u093E/i,
    format: englishLookup,
  },
  withEnglishInsuredFallback('policyHolderName', 'insuredName', {
    sources: ['policy.policy_holder_name', 'policy.organization_name'],
    prefixes: ['policy_holder_name', 'name_of_policy_holder', 'organization_name'],
    labelPattern: /policy.*holder.*name|organization.*name|\u092C\u0940\u092E\u093E\u0932\u0947\u0916.*\u0927\u093E\u0930\u0915.*\u0928\u093E\u092E|\u0938\u0902\u0938\u094D\u0925\u093E.*\u0928\u093E\u092E/i,
  }),
]

export const buildGroupPersonalAccidentEnglishScheduleData = (data, context) =>
  toEnglishScheduleData(data, context, groupPersonalAccidentEnglishRelations)
