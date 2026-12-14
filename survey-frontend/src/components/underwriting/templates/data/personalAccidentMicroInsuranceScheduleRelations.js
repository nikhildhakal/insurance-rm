import {
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'
import { householdMicroInsuranceSpecificRelations } from '@/components/underwriting/templates/data/householdMicroInsuranceScheduleRelations'

const personalAccidentMicroSpecificRelations = [
  {
    target: 'proposerName',
    sources: [
      'policy.proposer_name',
      'client.kyc_detail.name_np',
      'client.kyc_detail.name',
      'client.c_name',
    ],
    prefixes: ['proposer_name', 'name_of_proposer'],
    labelPattern: /proposer.*name|प्रस्तावकको.*नाम/i,
  },
  {
    target: 'proposerAddress',
    sources: [
      'policy.proposer_address',
      'client.permanentAddressNp',
      'client.permanent_address_np',
      'client.permanent_address',
      'client.c_address',
    ],
    prefixes: ['proposer_address', 'address_of_proposer'],
    labelPattern: /proposer.*address|प्रस्तावकको.*ठेगाना/i,
  },
  {
    target: 'proposerContactNumber',
    sources: [
      'policy.proposer_contact_number',
      'client.phone',
      'client.mobile',
      'client.c_phone',
    ],
    prefixes: ['proposer_contact_number', 'proposer_phone_number', 'proposer_mobile_number'],
    labelPattern: /proposer.*(?:contact|phone|mobile)|प्रस्तावकको.*सम्पर्क/i,
  },
  {
    target: 'insuredMemberCount',
    sources: ['policy.insured_member_count', 'policy.number_of_insured_members'],
    prefixes: [
      'insured_member_count',
      'number_of_insured_members',
      'total_insured_members',
    ],
    labelPattern: /(?:number|count).*insured.*member|insured.*member.*(?:number|count)|बीमित.*सदस्य.*संख्या/i,
  },
]

export const personalAccidentMicroInsuranceScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...householdMicroInsuranceSpecificRelations,
  ...personalAccidentMicroSpecificRelations,
]

const calculationRows = (context) =>
  Array.isArray(context?.calculationData) && context.calculationData.length
    ? context.calculationData
    : Array.isArray(context?.riskPremium)
      ? context.riskPremium
      : []

const calculationPremiumRate = (context) => {
  const rows = calculationRows(context).filter((row) => row?.row_type !== 'group')
  const preferredRow = rows.find((row) =>
    /basic.*premium|gross.*premium|personal.*accident|दुर्घटना|बीमाशुल्क/i.test(
      String(row?.risk_description || row?.description || row?.label || ''),
    ),
  )
  const row = preferredRow || rows.find((item) => item?.rate ?? item?.premium_rate ?? item?.rate_value)
  return row?.rate ?? row?.premium_rate ?? row?.rate_value ?? ''
}

export const buildPersonalAccidentMicroInsuranceScheduleData = (context) => {
  const data = buildMiscellaneousScheduleData(
    context,
    personalAccidentMicroInsuranceScheduleRelations,
  )
  return {
    ...data,
    premiumRate: data.premiumRate || calculationPremiumRate(context),
  }
}

const personalAccidentMicroEnglishRelations = [
  {
    target: 'proposerName',
    sources: [
      'policy.proposer_name_en',
      'client.kyc_detail.name_en',
      'client.kyc_detail.name',
      'client.c_name',
      'policy.proposer_name',
      'client.kyc_detail.name_np',
    ],
  },
  {
    target: 'proposerAddress',
    sources: [
      'policy.proposer_address_en',
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanent_address',
      'client.c_address',
      'policy.proposer_address',
      'client.permanentAddressNp',
      'client.permanent_address_np',
    ],
    prefixes: ['proposer_address', 'address_of_proposer'],
  },
  {
    target: 'proposerContactNumber',
    sources: ['policy.proposer_contact_number', 'client.phone', 'client.mobile', 'client.c_phone'],
    prefixes: ['proposer_contact_number', 'proposer_phone_number', 'proposer_mobile_number'],
  },
  {
    target: 'policyholderName',
    sources: ['policy.policyholder_name_en', 'policy.policyholder_name', 'policy.policy_holder_name'],
    prefixes: ['policyholder_name', 'policy_holder_name'],
  },
  {
    target: 'policyholderAddress',
    sources: [
      'policy.policyholder_address_en',
      'policy.policyholder_address',
      'policy.policy_holder_address',
    ],
    prefixes: ['policyholder_address', 'policy_holder_address'],
  },
  {
    target: 'sumInsuredInWords',
    sources: ['policy.sum_insured_in_words_en', 'policy.sum_insured_in_words'],
    prefixes: ['sum_insured_in_words', 'insured_amount_in_words'],
  },
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date_ad', 'policy.proposal_date'],
    prefixes: ['proposal_date', 'insurance_proposal_date'],
  },
]

export const buildPersonalAccidentMicroInsuranceEnglishScheduleData = (data, context) => {
  const english = toEnglishScheduleData(data, context, personalAccidentMicroEnglishRelations)
  return {
    ...english,
    policyType: stripNepaliParenthetical(english.policyType),
  }
}
