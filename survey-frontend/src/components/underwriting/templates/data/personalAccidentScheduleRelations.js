import {
  buildRawCalculationPremiumRows,
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
  dynamicPolicyValue,
  firstScheduleValue,
  prefixedPolicyValue,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import { toNepaliDigits } from '@/lib/nepaliNumbers'
import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'

const insuredPersonAddressPrefixes = ['issue_district_', 'issue_district']
const insuredPersonAddressLabelPattern = /issue.*district|जारी.*जिल्ला|बीमित.*ठेगाना/i

const hasDevanagari = (text) => /[\u0900-\u097f]/.test(text)

// `language` 'ne' (default) is the native schedule: Nepali label first. 'en' prefers the English
// label and falls back to the Nepali one, so the field is never blank.
export const preferLookupValue = (value, language = 'ne') => {
  const english = language === 'en'
  const displayValue =
    value && typeof value === 'object'
      ? english
        ? value.value_en ||
          value.label_en ||
          value.label ||
          value.name ||
          value.value_np ||
          value.label_np ||
          value.nepali_name ||
          value.value ||
          value
        : value.value_np ||
          value.label_np ||
          value.nepali_name ||
          value.value_en ||
          value.value ||
          value.label ||
          value.name ||
          value
      : value

  if (typeof displayValue !== 'string') return displayValue
  const match = displayValue.trim().match(/\(([^()]*)\)\s*$/)
  if (!english) return match && hasDevanagari(match[1]) ? match[1].trim() : displayValue

  // "नेपाली (English)" keeps the English part; "English (नेपाली)" drops the Nepali part.
  const prefix = match ? displayValue.trim().slice(0, match.index).trim() : ''
  if (match && !hasDevanagari(match[1]) && match[1].trim() && hasDevanagari(prefix)) {
    return match[1].trim()
  }
  return stripNepaliParenthetical(displayValue)
}

export const resolveInsuredPersonAddress = (context, language = 'ne') => {
  const english = language === 'en'
  const savedValue =
    firstScheduleValue(context, ['policy.issue_district_']) ||
    prefixedPolicyValue(context, insuredPersonAddressPrefixes) ||
    dynamicPolicyValue(context, insuredPersonAddressLabelPattern, insuredPersonAddressPrefixes)

  if (savedValue && typeof savedValue === 'object') {
    const embeddedName = english
      ? savedValue.name || savedValue.label || savedValue.nepali_name || savedValue.label_np
      : savedValue.nepali_name || savedValue.label_np || savedValue.name || savedValue.label
    if (embeddedName) return english ? stripNepaliParenthetical(embeddedName) : embeddedName
  }

  const districtId =
    savedValue && typeof savedValue === 'object'
      ? (savedValue.id ?? savedValue.value ?? savedValue.district_id)
      : savedValue
  const district = (Array.isArray(context?.districts) ? context.districts : []).find(
    (item) => String(item.id) === String(districtId),
  )

  if (english) return district?.name || district?.nepali_name || savedValue || ''
  return district?.nepali_name || district?.name || savedValue || ''
}

const preferNepaliLookupValue = (value) => preferLookupValue(value)

const personalAccidentSpecificRelations = [
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date'],
    prefixes: ['proposal_date'],
    labelPattern: /proposal.*date|प्रस्ताव.*मिति/i,
  },
  {
    target: 'separateProposerFromInsured',
    sources: ['policy.separate_proposer_from_insured'],
    prefixes: [
      'separate_proposer_from_insured_',
      'separate_proposer_from_insured',
      'proposer_and_insured_are_different_person_',
    ],
    labelPattern: /separate.*proposer.*insured|प्रस्तावक.*बीमित.*फरक/i,
  },
  {
    target: 'proposerName',
    sources: [
      'proposerClient.kyc_detail.name_np',
      'proposerClient.kyc_detail.name_en',
      'policy.proposer_name',
      'client.kyc_detail.name_np',
      'client.kyc_detail.name',
      'client.c_name',
    ],
  },
  {
    target: 'proposerAddress',
    sources: [
      'proposerClient.permanentAddressNp',
      'proposerClient.permanent_address_np',
      'proposerClient.permanent_address',
      'proposerClient.permanentAddress',
      'proposerClient.c_address',
      'policy.proposer_address',
    ],
    prefixes: ['proposer_address', 'address_of_proposer'],
  },
  {
    target: 'proposerOccupation',
    sources: [
      'client.kyc_detail.occupation.value_np',
      'client.kyc_detail.occupation.value_en',
      'client.kyc_detail.occupation',
      'client.occupation',
    ],
    format: preferNepaliLookupValue,
  },
  {
    target: 'insuredPersonName',
    sources: ['policy.insured_person_name_'],
    prefixes: ['insured_person_name_', 'insured_person_name'],
    labelPattern: /insured.*person.*name|बीमित.*नाम/i,
  },
  {
    target: 'insuredPersonAddress',
    resolve: resolveInsuredPersonAddress,
    sources: ['policy.issue_district_'],
    prefixes: insuredPersonAddressPrefixes,
    labelPattern: insuredPersonAddressLabelPattern,
  },
  {
    target: 'insuredPersonOccupation',
    sources: ['policy.profession_'],
    prefixes: ['profession_', 'profession'],
    labelPattern: /profession|insured.*person.*occupation|बीमित.*पेशा/i,
    format: preferNepaliLookupValue,
  },
  {
    target: 'insuredPersonAge',
    sources: ['policy.insured_person_age', 'policy.age', 'policy.date_of_birth'],
    prefixes: ['insured_person_age', 'age_of_insured_person', 'age'],
    labelPattern: /insured.*person.*age|age.*insured.*person|date.*birth|बीमितको.*उमेर|जन्म.*मिति/i,
  },
  {
    target: 'sumInsuredInWords',
    sources: ['policy.sum_insured_in_words'],
    prefixes: ['sum_insured_in_words', 'insured_amount_in_words'],
    labelPattern: /sum.*insured.*words|insured.*amount.*words|अक्षरी/i,
  },
]

export const personalAccidentScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...personalAccidentSpecificRelations,
]

// The appended rows are built with English labels; the native schedule prints them in Nepali.
const appendedPremiumLabel = (label, language = 'ne') => {
  if (language === 'en') return label
  if (label === 'Stamp Duty') return 'थप टिकट दस्तुर रु.'
  const vat = String(label).match(/^VAT\s+(.+)$/i)
  if (vat) return `थप ${toNepaliDigits(vat[1])} मू. अ. कर. रु.`
  if (label === 'Total Premium') return 'कुल जम्मा रु.'
  return label
}

const buildPersonalAccidentPremiumRows = (context, data, language = 'ne') =>
  buildRawCalculationPremiumRows(context, data).map((row) => ({
    ...row,
    label: appendedPremiumLabel(row.label, language),
  }))

export const buildPersonalAccidentScheduleData = (context) => {
  const data = buildMiscellaneousScheduleData(context, personalAccidentScheduleRelations)
  return { ...data, premiumRows: buildPersonalAccidentPremiumRows(context, data) }
}

const englishLookup = (value) => preferLookupValue(value, 'en')

// English twin. Each target below is Nepali-first in the native builder, so it gets English-first
// sources here; when no English value exists the Nepali value from the native data stays.
export const personalAccidentEnglishRelations = [
  {
    target: 'proposerName',
    sources: [
      'proposerClient.kyc_detail.name_en',
      'proposerClient.kyc_detail.name',
      'policy.proposer_name',
      'proposerClient.kyc_detail.name_np',
      'client.kyc_detail.name',
      'client.c_name',
      'client.kyc_detail.name_np',
    ],
  },
  {
    target: 'proposerAddress',
    sources: [
      'proposerClient.permanentAddressEn',
      'proposerClient.permanent_address_en',
      'proposerClient.permanent_address',
      'proposerClient.permanentAddress',
      'proposerClient.c_address',
      'policy.proposer_address',
      'proposerClient.permanentAddressNp',
      'proposerClient.permanent_address_np',
    ],
    prefixes: ['proposer_address', 'address_of_proposer'],
  },
  {
    target: 'proposerOccupation',
    sources: [
      'client.kyc_detail.occupation.value_en',
      'client.kyc_detail.occupation',
      'client.occupation',
    ],
    format: englishLookup,
  },
  {
    target: 'insuredPersonAddress',
    resolve: (context) => resolveInsuredPersonAddress(context, 'en'),
  },
  {
    target: 'insuredPersonOccupation',
    sources: ['policy.profession_'],
    prefixes: ['profession_', 'profession'],
    labelPattern: /profession|insured.*person.*occupation|बीमित.*पेशा/i,
    format: englishLookup,
  },
  {
    target: 'beneficiaryName',
    sources: ['policy.nominee_name', 'policy.beneficiary_name'],
    prefixes: ['nominee_name', 'name_of_nominee', 'beneficiary_name', 'name_of_beneficiary'],
    labelPattern: /nominee.*name|beneficiary.*name|इच्छाइएको.*नाम|हकवाला.*नाम/i,
    format: englishLookup,
  },
  {
    target: 'beneficiaryRelationship',
    sources: ['policy.nominee_relationship', 'policy.beneficiary_relationship'],
    prefixes: [
      'nominee_relationship',
      'relation_of_nominee',
      'beneficiary_relationship',
      'relationship_with_nominee',
      'relation_with_insured',
    ],
    labelPattern: /nominee.*relation|relationship.*nominee|beneficiary.*relation|नाता/i,
    format: englishLookup,
  },
  {
    target: 'beneficiaryFatherName',
    sources: ['policy.nominee_father_name', 'policy.beneficiary_father_name'],
    prefixes: [
      'fathers_name_of_nominee',
      'nominee_father_name',
      'beneficiary_father_name',
      'father_name_of_nominee',
    ],
    labelPattern: /nominee.*father|father.*nominee|beneficiary.*father|पिताको.*नाम/i,
    format: englishLookup,
  },
  {
    target: 'beneficiaryMotherName',
    sources: ['policy.nominee_mother_name', 'policy.beneficiary_mother_name'],
    prefixes: [
      'mothers_name_of_nominee',
      'nominee_mother_name',
      'beneficiary_mother_name',
      'mother_name_of_nominee',
    ],
    labelPattern: /nominee.*mother|mother.*nominee|beneficiary.*mother|माताको.*नाम/i,
    format: englishLookup,
  },
  // The common English companyName skips insurer.name.
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.insurer_name', 'insurer.name'],
  },
]

export const buildPersonalAccidentEnglishScheduleData = (data, context) =>
  toEnglishScheduleData(
    { ...data, premiumRows: buildPersonalAccidentPremiumRows(context, data, 'en') },
    context,
    personalAccidentEnglishRelations,
  )
