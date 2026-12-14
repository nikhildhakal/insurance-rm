import {
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import {
  householdMicroInsuranceEnglishRelations,
  householdMicroInsuranceSpecificRelations,
} from '@/components/underwriting/templates/data/householdMicroInsuranceScheduleRelations'
import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'

export const propertyMicroInsuranceSpecificRelations = [
  {
    target: 'houseDescription',
    sources: ['policy.property_details', 'policy.property_description'],
    prefixes: ['property_details', 'property_description', 'description_of_property'],
    labelPattern: /property.*(?:description|detail)|सम्पत्तिको.*विवरण/i,
  },
  {
    target: 'houseLocation',
    sources: ['policy.property_location', 'policy.risk_location'],
    prefixes: ['property_location', 'risk_location', 'location_of_property'],
    labelPattern: /property.*location|risk.*location|सम्पत्ति.*रहेको.*स्थान/i,
  },
  {
    target: 'houseType',
    sources: ['policy.property_type', 'policy.construction_type'],
    prefixes: ['property_type', 'construction_type', 'type_of_property'],
    labelPattern: /property.*type|construction.*type|सम्पत्तिको.*प्रकार/i,
  },
  {
    target: 'propertyDescription',
    sources: ['policy.property_contents', 'policy.property_material_details'],
    prefixes: [
      'property_contents',
      'property_material_details',
      'materials_inside_property',
    ],
    labelPattern: /property.*(?:content|material)|सम्पत्ति.*(?:भित्रका|अन्तर्गतका).*सामग्री/i,
  },
  {
    target: 'mortgageInstitutionName',
    sources: ['policy.property_mortgage_institution_name', 'policy.mortgage_institution_name'],
    prefixes: ['property_mortgage_institution_name', 'mortgage_institution_name', 'mortgagee_name'],
    labelPattern: /property.*mortgage|mortgage.*(?:institution|name)|सम्पत्तिको.*धितो.*बन्धक/i,
  },
  {
    target: 'otherHouseDetails',
    sources: ['policy.other_property_details', 'policy.property_remarks'],
    prefixes: ['other_property_details', 'property_remarks'],
    labelPattern: /other.*property.*detail|property.*remarks|सम्पत्ति.*सम्बन्धी.*अन्य/i,
  },
]

export const propertyMicroInsuranceScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...householdMicroInsuranceSpecificRelations,
  ...propertyMicroInsuranceSpecificRelations,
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
    /basic.*premium|gross.*premium|property|सम्पत्ति|बीमाशुल्क/i.test(
      String(row?.risk_description || row?.description || row?.label || ''),
    ),
  )
  const row = preferredRow || rows.find((item) => item?.rate ?? item?.premium_rate ?? item?.rate_value)
  return row?.rate ?? row?.premium_rate ?? row?.rate_value ?? ''
}

export const buildPropertyMicroInsuranceScheduleData = (context) => {
  const data = buildMiscellaneousScheduleData(context, propertyMicroInsuranceScheduleRelations)
  return {
    ...data,
    premiumRate: data.premiumRate || calculationPremiumRate(context),
  }
}

const propertyMicroInsuranceEnglishRelations = [
  {
    target: 'houseDescription',
    sources: ['policy.property_details_en', 'policy.property_description_en', 'policy.property_details', 'policy.property_description'],
    prefixes: ['property_details', 'property_description', 'description_of_property'],
  },
  {
    target: 'houseLocation',
    sources: ['policy.property_location_en', 'policy.property_location', 'policy.risk_location'],
    prefixes: ['property_location', 'risk_location', 'location_of_property'],
  },
  {
    target: 'houseType',
    sources: ['policy.property_type_en', 'policy.property_type', 'policy.construction_type'],
    prefixes: ['property_type', 'construction_type', 'type_of_property'],
  },
  {
    target: 'propertyDescription',
    sources: ['policy.property_contents_en', 'policy.property_contents', 'policy.property_material_details'],
    prefixes: ['property_contents', 'property_material_details', 'materials_inside_property'],
  },
  {
    target: 'mortgageInstitutionName',
    sources: [
      'policy.property_mortgage_institution_name_en',
      'policy.property_mortgage_institution_name',
      'policy.mortgage_institution_name_en',
      'policy.mortgage_institution_name',
    ],
    prefixes: ['property_mortgage_institution_name', 'mortgage_institution_name', 'mortgagee_name'],
  },
  {
    target: 'otherHouseDetails',
    sources: ['policy.other_property_details_en', 'policy.other_property_details', 'policy.property_remarks'],
    prefixes: ['other_property_details', 'property_remarks'],
  },
]

const propertySpecificTargets = new Set(propertyMicroInsuranceEnglishRelations.map(({ target }) => target))

export const buildPropertyMicroInsuranceEnglishScheduleData = (data, context) => {
  const relations = [
    ...householdMicroInsuranceEnglishRelations.filter(({ target }) => !propertySpecificTargets.has(target)),
    ...propertyMicroInsuranceEnglishRelations,
  ]
  const english = toEnglishScheduleData(data, context, relations)
  return {
    ...english,
    policyType: stripNepaliParenthetical(english.policyType),
    houseType: stripNepaliParenthetical(english.houseType),
    propertyDescription: stripNepaliParenthetical(english.propertyDescription),
  }
}
