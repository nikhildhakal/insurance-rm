import { resolveScheduleAgentName } from '@/components/underwriting/templates/data/agentScheduleIdentity'
import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'

const PROVINCES = {
  1: 'Koshi Province',
  2: 'Madhesh Province',
  3: 'Bagmati Province',
  4: 'Gandaki Province',
  5: 'Lumbini Province',
  6: 'Karnali Province',
  7: 'Sudurpashchim Province',
}

const kyc = (context) => context?.client?.kyc_detail || context?.client?.kycDetail || {}
const present = (value) => value !== undefined && value !== null && String(value).trim() !== ''
const policyOption = (context, keys) => {
  for (const key of keys) {
    const value = context?.policy?.[key]
    if (present(value) && typeof value !== 'object') return stripNepaliParenthetical(String(value))
  }
  return ''
}

// English owner / address fields shared by the agriculture and livestock builders.
// Every relation falls back to the existing (Nepali) value when no English source exists.
export const agricultureEnglishRelations = [
  // The agriculture builders use agentName / agentCode, not the agencyName target of the common overlay.
  { target: 'agentName', resolve: (context) => resolveScheduleAgentName(context, 'en') },
  {
    target: 'occupation',
    sources: ['policy.occupation', 'client.kyc_detail.occupation.value_en'],
  },
  // Stored option text looks like "English (नेपाली)"; the Nepali builders keep the bracketed part.
  { target: 'insuranceType', resolve: (context) => policyOption(context, ['type_of_insurance']) },
  {
    target: 'grasslandInsuranceType',
    resolve: (context) => policyOption(context, ['type_of_grassland_insurance', 'type_of_insurance']),
  },
  { target: 'farmingType', resolve: (context) => policyOption(context, ['type_of_farming']) },
  {
    target: 'proposerName',
    sources: ['policy.proposer_name_en', 'proposerClient.kyc_detail.name_en'],
  },
  {
    target: 'ownerName',
    sources: [
      'proposerClient.kyc_detail.name_en',
      'client.kyc_detail.name_en',
      'client.kyc_detail.name',
      'client.c_name',
    ],
  },
  {
    target: 'ownerAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanent_address',
      'client.c_address',
    ],
  },
  {
    target: 'ownerProvince',
    resolve: (context) => PROVINCES[String(kyc(context).province_id ?? '').trim()] || '',
  },
  {
    target: 'ownerDistrict',
    resolve: (context) => {
      const district = kyc(context).district
      return present(district?.name) ? district.name : ''
    },
  },
  {
    target: 'ownerMunicipality',
    resolve: (context) => {
      const localLevel = kyc(context).local_level || kyc(context).localLevel
      return present(localLevel?.name)
        ? [localLevel.name, localLevel.type].filter(present).join(' ')
        : ''
    },
  },
]

// A field saved as a select option ({ value, label, label_np }) prints as text. Address objects
// and other structures are left alone.
const optionText = (value) => {
  if (!value || typeof value !== 'object' || Array.isArray(value)) return value
  if (!('label' in value || 'label_en' in value || 'label_np' in value)) return value
  return stripNepaliParenthetical(
    String(value.label_en || value.label || value.value || value.label_np || ''),
  )
}

export const buildAgricultureEnglishScheduleData = (data, context) => {
  const english = toEnglishScheduleData(data, context, agricultureEnglishRelations)
  return Object.fromEntries(
    Object.entries(english).map(([key, value]) => [key, optionText(value)]),
  )
}
