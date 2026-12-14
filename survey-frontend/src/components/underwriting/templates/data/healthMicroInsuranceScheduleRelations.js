import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'
import {
  buildMiscellaneousScheduleData,
  buildRawCalculationPremiumRows,
  commonMiscellaneousScheduleRelations,
  firstScheduleValue,
  prefixedPolicyValue,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import { formatNepaliAmount, toEnglishDigits } from '@/lib/nepaliNumbers'
import { formatSchedulePartyName } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { scheduleInsuredPartyRelations } from '@/components/underwriting/templates/data/scheduleInsuredPartyRelations'
import { resolveScheduleAgentDoCodes } from '@/components/underwriting/templates/data/agentScheduleIdentity'

// Amounts with two decimals and lakh / crore commas; text that is not a number stays as entered.
const amount = (value) => {
  const text = toEnglishDigits(value ?? '').replace(/,/g, '').trim()
  return text !== '' && Number.isFinite(Number(text)) ? formatNepaliAmount(text) : value
}

const policyFieldValue = (context, field) => {
  if (!field?.value) return ''
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  return policy[field.value] ?? prefixedPolicyValue(context, [field.value]) ?? ''
}

const fieldByLabel = (fields, pattern) =>
  fields.find((field) => pattern.test(`${field?.label_np || ''} ${field?.label || ''}`))

export function buildHealthMicroInsuranceScheduleData(context) {
  const data = buildMiscellaneousScheduleData(context, commonMiscellaneousScheduleRelations)
  const insuredPartyData = Object.fromEntries(
    scheduleInsuredPartyRelations('ne').map((relation) => [relation.target, relation.resolve(context)]),
  )
  const fields = Array.isArray(context?.productionFields) ? context.productionFields : []
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const membersTable = fieldByLabel(fields, /details.*insured.*persons|insured.*persons.*details/i)
  const read = (pattern, fallbackKeys = []) => {
    const field = fieldByLabel(fields, pattern)
    const fieldValue = policyFieldValue(context, field)
    return fieldValue !== ''
      ? fieldValue
      : firstScheduleValue(context, fallbackKeys) ||
          prefixedPolicyValue(context, fallbackKeys.map((key) => key.replace(/^policy\./, '')))
  }

  return {
    ...data,
    ...insuredPartyData,
    agentDo: resolveScheduleAgentDoCodes(context),
    companyName: firstScheduleValue(context, ['insurer.name_np', 'insurer.name', 'policy.insurer_name']),
    companyAddress: firstScheduleValue(context, ['insurer.address_np', 'insurer.address']),
    companyPhone: firstScheduleValue(context, ['insurer.phone', 'insurer.phone_number']),
    companyFax: firstScheduleValue(context, ['insurer.fax', 'insurer.fax_number']),
    companyEmail: firstScheduleValue(context, ['insurer.email']),
    insuranceCoverage: read(/insurance\s*coverage|बीमा\s*कभरेज/i, ['policy.insurance_coverage']),
    riskCoverage: read(/risk\s*coverage|जोखिम\s*सुरक्षण/i, ['policy.risk_coverage']),
    totalNumberOfFamilies: read(/total\s*number\s*of\s*families|परिवार\s*संख्या/i, [
      'policy.total_number_of_families',
    ]),
    totalMedicalLimit: amount(read(/total\s*medical\s*limit/i, ['policy.total_medical_limit'])),
    totalCriticalIllnessLimit: amount(read(/total\s*critical\s*illness\s*limit/i, [
      'policy.total_critical_illness_limit',
    ])),
    totalSumInsured: amount(
      read(/total\s*sum\s*insured\s*limit/i, [
        'policy.total_sum_insured_limit',
        'policy.total_sum_insured',
      ]) || data.totalSumInsured,
    ),
    perPersonFamilyPremium: amount(read(/per\s*person\s*\/\s*family\s*premium/i, [
      'policy.per_person_family_premium_rs',
    ])),
    membersTable,
    memberRows: membersTable && Array.isArray(policy[membersTable.value]) ? policy[membersTable.value] : [],
    memberColumns: Array.isArray(membersTable?.columns) ? membersTable.columns : [],
    premiumRows: buildRawCalculationPremiumRows(context, data),
    insuredName: formatSchedulePartyName(
      'insuredName',
      firstScheduleValue(context, [
        'client.kyc_detail.name_np',
        'client.kyc_detail.name',
        'client.c_name',
        'policy.insured_name',
      ]) || data.insuredName,
      context,
      'np',
    ),
  }
}

// English twin: the builder reads insurer.address_np, which the common overlay does not cover.
export const healthMicroEnglishRelations = [
  { target: 'companyAddress', sources: ['insurer.address'] },
  ...scheduleInsuredPartyRelations('en'),
  { target: 'agentDo', resolve: resolveScheduleAgentDoCodes },
]

// Coverage options are stored as bilingual labels, e.g. "Per Family (प्रति परिवार)".
export const buildHealthMicroEnglishScheduleData = (data, context) => {
  const english = toEnglishScheduleData(data, context, healthMicroEnglishRelations)
  return {
    ...english,
    premiumRows: buildRawCalculationPremiumRows(context, english).map((row) => ({
      ...row,
      rate: toEnglishDigits(row.rate ?? ''),
      amount: toEnglishDigits(row.amount ?? ''),
    })),
    insuranceCoverage: stripNepaliParenthetical(english.insuranceCoverage),
    riskCoverage: stripNepaliParenthetical(english.riskCoverage),
  }
}
