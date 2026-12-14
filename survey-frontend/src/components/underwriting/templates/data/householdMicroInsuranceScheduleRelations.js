import {
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'
import { formatNepaliAmount, numericValue, toEnglishDigits } from '@/lib/nepaliNumbers'
import { resolveScheduleAgentDoCodes } from '@/components/underwriting/templates/data/agentScheduleIdentity'

const numericAmount = (value) => {
  if (value === undefined || value === null || value === '') return null
  const normalized = toEnglishDigits(String(value)).trim()
  if (!/^[\d, .-]+$/.test(normalized)) return null
  const amount = numericValue(normalized)
  return Number.isFinite(amount) ? amount : null
}

const dynamicSumInsuredValues = (value, fieldKey = '', matches = []) => {
  if (typeof value === 'string') {
    const text = value.trim()
    if (text.startsWith('{') || text.startsWith('[')) {
      try {
        dynamicSumInsuredValues(JSON.parse(text), fieldKey, matches)
      } catch {
        // Ignore non-JSON strings; only numeric saved values are useful here.
      }
    }
    return matches
  }
  if (!value || typeof value !== 'object') return matches

  for (const [key, nestedValue] of Object.entries(value)) {
    const isSumInsuredField = /^total_sum_insured_\d+$/.test(key)
    const amount = numericAmount(nestedValue)
    if ((key === fieldKey || isSumInsuredField) && amount !== null) {
      matches.push({ key, amount })
    }
    dynamicSumInsuredValues(nestedValue, fieldKey, matches)
  }
  return matches
}

export const householdMicroInsuranceEnglishRelations = [
  {
    target: 'insurerCode',
    sources: ['insurer.code', 'insurer.insurer_code', 'policy.insurer_code'],
    prefixes: ['insurer_code', 'company_code'],
  },
  {
    target: 'branchCode',
    sources: ['policy.branch_code', 'policy.issue_branch_code', 'branch.code'],
    prefixes: ['branch_code', 'issue_branch_code', 'policy_issuing_branch_code'],
  },
  {
    target: 'agentLicenseNumber',
    sources: ['policy.agent_license_number', 'policy.agent_code'],
    prefixes: ['agent_license_number', 'agent_license_no', 'agent_code'],
  },
  {
    target: 'insuredContactNumber',
    sources: ['policy.insured_contact_number', 'client.phone', 'client.mobile', 'client.c_phone'],
    prefixes: ['insured_contact_number', 'contact_number', 'phone_number', 'mobile_number'],
  },
  {
    target: 'proposerName',
    sources: [
      'proposerClient.kyc_detail.name_en',
      'proposerClient.kyc_detail.name',
      'policy.proposer_name_en',
      'policy.proposer_name',
      'proposerClient.kyc_detail.name_np',
    ],
    prefixes: ['proposer_name', 'name_of_proposer'],
  },
  {
    target: 'policyholderName',
    sources: ['policy.policyholder_name_en', 'policy.policyholder_name', 'policy.policy_holder_name'],
    prefixes: ['policyholder_name', 'policy_holder_name'],
  },
  {
    target: 'policyholderAddress',
    sources: ['policy.policyholder_address_en', 'policy.policyholder_address', 'policy.policy_holder_address'],
    prefixes: ['policyholder_address', 'policy_holder_address'],
  },
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date_ad', 'policy.proposal_date'],
    prefixes: ['proposal_date', 'insurance_proposal_date'],
  },
  {
    target: 'premiumReceiptNumber',
    sources: ['policy.premium_receipt_number', 'policy.receipt_number', 'policy.bill_number'],
    prefixes: ['premium_receipt_number', 'receipt_number', 'bill_number'],
  },
  {
    target: 'premiumPaidDate',
    sources: ['policy.premium_paid_date', 'policy.payment_date'],
    prefixes: ['premium_paid_date', 'premium_payment_date', 'payment_date'],
  },
  {
    target: 'premiumPaidTime',
    sources: ['policy.premium_paid_time', 'policy.payment_time'],
    prefixes: ['premium_paid_time', 'premium_payment_time', 'payment_time'],
  },
  {
    target: 'riskStartTime',
    sources: ['policy.policy_period_from_time', 'policy.risk_start_time'],
    prefixes: ['policy_period_from_time', 'risk_start_time', 'insurance_start_time'],
  },
  {
    target: 'policyType',
    sources: ['policy.policy_type_en', 'policy.policy_type', 'policy.cover_type'],
    prefixes: ['policy_type', 'cover_type', 'individual_or_group'],
  },
  {
    target: 'houseDescription',
    sources: ['policy.house_description_en', 'policy.house_description', 'policy.house_details'],
    prefixes: ['house_description', 'house_details', 'description_of_house'],
  },
  {
    target: 'houseLocation',
    sources: ['policy.house_location_en', 'policy.house_location', 'policy.risk_location'],
    prefixes: ['house_location', 'risk_location', 'property_location', 'location_of_property'],
  },
  {
    target: 'houseType',
    sources: ['policy.house_type_en', 'policy.house_type', 'policy.construction_type'],
    prefixes: ['house_type', 'construction_type', 'type_of_house'],
  },
  {
    target: 'propertyDescription',
    sources: ['policy.property_description_en', 'policy.property_description', 'policy.household_property_details'],
    prefixes: ['property_description', 'household_property_details', 'movable_immovable_property'],
  },
  {
    target: 'mortgageInstitutionName',
    sources: ['policy.mortgage_institution_name_en', 'policy.mortgage_institution_name', 'policy.financier_name'],
    prefixes: ['mortgage_institution_name', 'mortgagee_name', 'financier_name'],
  },
  {
    target: 'otherHouseDetails',
    sources: ['policy.other_house_details_en', 'policy.other_house_details', 'policy.other_property_details'],
    prefixes: ['other_house_details', 'other_property_details', 'house_remarks', 'remarks'],
  },
  {
    target: 'sumInsuredInWords',
    sources: ['policy.sum_insured_in_words_en', 'policy.sum_insured_in_words'],
    prefixes: ['sum_insured_in_words', 'insured_amount_in_words'],
  },
  {
    target: 'checkedBy',
    sources: ['policy.checked_by_en', 'policy.checked_by', 'policy.prepared_by'],
    prefixes: ['checked_by', 'prepared_by'],
  },
  {
    target: 'checkedDate',
    sources: ['policy.checked_date_ad', 'policy.checked_date', 'policy.prepared_date'],
    prefixes: ['checked_date', 'prepared_date'],
  },
]

export const householdMicroInsuranceSpecificRelations = [
  {
    target: 'insurerCode',
    sources: ['insurer.code', 'insurer.insurer_code', 'policy.insurer_code'],
    prefixes: ['insurer_code', 'company_code'],
    labelPattern: /insurer.*code|company.*code|बीमकको.*कोड/i,
  },
  {
    target: 'branchCode',
    sources: ['policy.branch_code', 'policy.issue_branch_code', 'branch.code'],
    prefixes: ['branch_code', 'issue_branch_code', 'policy_issuing_branch_code'],
    labelPattern: /branch.*code|बीमालेख.*जारी.*शाखा.*कोड/i,
  },
  {
    target: 'agentLicenseNumber',
    sources: ['policy.agent_license_number', 'policy.agent_code'],
    prefixes: ['agent_license_number', 'agent_license_no', 'agent_code'],
    labelPattern: /agent.*(?:license|licence)|अभिकर्ता.*इजाजतपत्र/i,
  },
  {
    target: 'insuredContactNumber',
    sources: ['policy.insured_contact_number', 'client.phone', 'client.mobile', 'client.c_phone'],
    prefixes: ['insured_contact_number', 'contact_number', 'phone_number', 'mobile_number'],
    labelPattern: /insured.*(?:contact|phone|mobile)|बीमित.*सम्पर्क/i,
  },
  {
    target: 'proposerName',
    sources: [
      'proposerClient.kyc_detail.name_np',
      'proposerClient.kyc_detail.name_en',
      'policy.proposer_name',
    ],
    prefixes: ['proposer_name', 'name_of_proposer'],
    labelPattern: /proposer.*name|प्रस्तावकको.*नाम/i,
  },
  {
    target: 'policyholderName',
    sources: ['policy.policyholder_name', 'policy.policy_holder_name'],
    prefixes: ['policyholder_name', 'policy_holder_name'],
    labelPattern: /policy\s*holder.*name|बीमालेख.*धारक.*नाम/i,
  },
  {
    target: 'policyholderAddress',
    sources: ['policy.policyholder_address', 'policy.policy_holder_address'],
    prefixes: ['policyholder_address', 'policy_holder_address'],
    labelPattern: /policy\s*holder.*address|बीमालेख.*धारक.*ठेगाना/i,
  },
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date'],
    prefixes: ['proposal_date', 'insurance_proposal_date'],
    labelPattern: /proposal.*date|प्रस्ताव.*मिति/i,
  },
  {
    target: 'premiumReceiptNumber',
    sources: ['policy.premium_receipt_number', 'policy.receipt_number', 'policy.bill_number'],
    prefixes: ['premium_receipt_number', 'receipt_number', 'bill_number'],
    labelPattern: /premium.*receipt|बीमाशुल्क.*(?:रसिद|रसीद).*नम्बर/i,
  },
  {
    target: 'premiumPaidDate',
    sources: ['policy.premium_paid_date', 'policy.payment_date'],
    prefixes: ['premium_paid_date', 'premium_payment_date', 'payment_date'],
    labelPattern: /premium.*(?:paid|payment).*date|बीमाशुल्क.*तिरेको.*मिति/i,
  },
  {
    target: 'premiumPaidTime',
    sources: ['policy.premium_paid_time', 'policy.payment_time'],
    prefixes: ['premium_paid_time', 'premium_payment_time', 'payment_time'],
    labelPattern: /premium.*(?:paid|payment).*time|बीमाशुल्क.*तिरेको.*समय/i,
  },
  {
    target: 'riskStartTime',
    sources: ['policy.policy_period_from_time', 'policy.risk_start_time'],
    prefixes: ['policy_period_from_time', 'risk_start_time', 'insurance_start_time'],
    labelPattern: /(?:risk|insurance|policy).*start.*time|बीमा.*प्रारम्भ.*समय/i,
  },
  {
    target: 'policyType',
    sources: ['policy.policy_type', 'policy.cover_type'],
    prefixes: ['policy_type', 'cover_type', 'individual_or_group'],
    labelPattern: /individual.*group|policy.*type|व्यक्तिगत.*सामूहिक/i,
  },
  {
    target: 'houseDescription',
    sources: ['policy.house_description', 'policy.house_details'],
    prefixes: ['house_description', 'house_details', 'description_of_house'],
    labelPattern: /house.*(?:description|detail)|घरको.*विवरण/i,
  },
  {
    target: 'houseLocation',
    sources: ['policy.house_location', 'policy.risk_location', 'policy.property_location'],
    prefixes: ['house_location', 'risk_location', 'property_location', 'location_of_property'],
    labelPattern: /house.*location|risk.*location|location.*property|घर.*रहेको.*स्थान|सम्पत्ति.*रहेको.*स्थान/i,
  },
  {
    target: 'houseType',
    sources: ['policy.house_type', 'policy.construction_type'],
    prefixes: ['house_type', 'construction_type', 'type_of_house'],
    labelPattern: /house.*type|construction.*type|घरको.*प्रकार/i,
  },
  {
    target: 'propertyDescription',
    sources: ['policy.property_description', 'policy.household_property_details'],
    prefixes: ['property_description', 'household_property_details', 'movable_immovable_property'],
    labelPattern: /movable.*immovable|property.*description|चल.*अचल.*सम्पत्ति/i,
  },
  {
    target: 'mortgageInstitutionName',
    sources: ['policy.mortgage_institution_name', 'policy.financier_name'],
    prefixes: ['mortgage_institution_name', 'mortgagee_name', 'financier_name'],
    labelPattern: /mortgage.*(?:institution|bank|name)|धितो.*बन्धक.*संस्था/i,
  },
  {
    target: 'otherHouseDetails',
    sources: ['policy.other_house_details', 'policy.other_property_details', 'policy.remarks'],
    prefixes: ['other_house_details', 'other_property_details', 'house_remarks', 'remarks'],
    labelPattern: /other.*house.*detail|house.*remarks|घर.*सम्बन्धी.*अन्य/i,
  },
  {
    target: 'sumInsuredInWords',
    sources: ['policy.sum_insured_in_words'],
    prefixes: ['sum_insured_in_words', 'insured_amount_in_words'],
    labelPattern: /sum.*insured.*words|insured.*amount.*words|अक्षरमा/i,
  },
  {
    target: 'premiumRate',
    sources: ['calculations.premium_rate', 'policy.premium_rate'],
    prefixes: ['premium_rate', 'insurance_rate', 'rate'],
    labelPattern: /premium.*rate|insurance.*rate|बीमादर/i,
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
]

export const householdMicroInsuranceScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...householdMicroInsuranceSpecificRelations,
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
    /basic.*premium|gross.*premium|house.*hold|घर|बीमाशुल्क/i.test(
      String(row?.risk_description || row?.description || row?.label || ''),
    ),
  )
  const row = preferredRow || rows.find((item) => item?.rate ?? item?.premium_rate ?? item?.rate_value)
  return row?.rate ?? row?.premium_rate ?? row?.rate_value ?? ''
}

export const buildHouseholdMicroInsuranceScheduleData = (context) => {
  const data = buildMiscellaneousScheduleData(context, householdMicroInsuranceScheduleRelations)
  const fields = Array.isArray(context?.productionFields)
    ? context.productionFields
    : Array.isArray(context?.product?.policy_form_fields)
      ? context.product.policy_form_fields
      : []
  const totalSumInsuredField = fields.find((field) =>
    /total.*sum.*insured|sum.*insured/i.test(`${field?.label || ''} ${field?.label_np || ''}`) &&
    /^total_sum_insured_\d+$/.test(String(field?.value || '')),
  )
  const savedSumInsuredValues = dynamicSumInsuredValues(
    context?.policy,
    totalSumInsuredField?.value || '',
  )
  const configuredFieldValues = totalSumInsuredField
    ? savedSumInsuredValues.filter(({ key }) => key === totalSumInsuredField.value)
    : []
  const selectedValues = configuredFieldValues.length ? configuredFieldValues : savedSumInsuredValues
  const totalSumInsured = selectedValues.length
    ? selectedValues.reduce((sum, { amount }) => sum + amount, 0)
    : null
  return {
    ...data,
    totalSumInsured: totalSumInsured !== null ? formatNepaliAmount(totalSumInsured) : data.totalSumInsured,
    agentDo: resolveScheduleAgentDoCodes(context),
    premiumRate: data.premiumRate || calculationPremiumRate(context),
  }
}

export const buildHouseholdMicroInsuranceEnglishScheduleData = (data, context) => {
  const english = toEnglishScheduleData(data, context, householdMicroInsuranceEnglishRelations)
  return {
    ...english,
    policyType: stripNepaliParenthetical(english.policyType),
    houseType: stripNepaliParenthetical(english.houseType),
    propertyDescription: stripNepaliParenthetical(english.propertyDescription),
  }
}
