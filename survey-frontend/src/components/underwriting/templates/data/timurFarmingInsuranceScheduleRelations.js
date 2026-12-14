import { buildFruitsInsuranceScheduleData } from '@/components/underwriting/templates/data/fruitsInsuranceScheduleRelations'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const prefixedPolicyValue = (context, prefixes = []) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}

  for (const prefix of prefixes) {
    if (policy[prefix] !== undefined && policy[prefix] !== null && policy[prefix] !== '') {
      return policy[prefix]
    }
    const normalized = prefix.endsWith('_') ? prefix : `${prefix}_`
    const match = Object.entries(policy).find(
      ([key, value]) =>
        key.startsWith(normalized) &&
        /^\d+$/.test(key.slice(normalized.length)) &&
        value !== undefined &&
        value !== null &&
        value !== '',
    )
    if (match) return match[1]
  }

  return ''
}

const timurPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

const bracketedNepaliValue = (value) => {
  const text = String(value ?? '').trim()
  if (!text) return ''

  const bracketedValues = [...text.matchAll(/[（(]([^()（）]+)[)）]/g)]
    .map((match) => match[1].trim())
    .filter(Boolean)
  const nepaliValue = bracketedValues.find((item) => /[\u0900-\u097f]/.test(item))

  return nepaliValue || bracketedValues[0] || text
}

export function buildTimurFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    farmingType: bracketedNepaliValue(
      timurPolicyValue(context, ['policy.type_of_farming'], ['type_of_farming']),
    ),
    timurVariety: timurPolicyValue(
      context,
      ['policy.timur_variety', 'policy.variety_of_timur', 'policy.crop_variety'],
      ['timur_variety', 'variety_of_timur', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    timurLocation: timurPolicyValue(
      context,
      [
        'policy.location_of_timur_farm',
        'policy.location_of_timur_orchard',
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
      ],
      [
        'location_of_timur_farm',
        'location_of_timur_orchard',
        'location_of_farm_garden',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    timurProvince: timurPolicyValue(
      context,
      ['policy.timur_province', 'policy.timur_zone'],
      ['timur_province', 'timur_zone'],
      base.fruitsProvince,
    ),
    timurDistrict: timurPolicyValue(
      context,
      ['policy.timur_district'],
      ['timur_district'],
      base.fruitsDistrict,
    ),
    timurMunicipality: timurPolicyValue(
      context,
      ['policy.timur_municipality', 'policy.timur_vdc'],
      ['timur_municipality', 'timur_vdc'],
      base.fruitsMunicipality,
    ),
    timurWardNumber: timurPolicyValue(
      context,
      ['policy.timur_ward_no'],
      ['timur_ward_no', 'timur_ward_number'],
      base.fruitsWardNumber,
    ),
    timurTole: timurPolicyValue(
      context,
      ['policy.timur_tole'],
      ['timur_tole'],
      base.fruitsTole,
    ),
    timurKittaNumber: timurPolicyValue(
      context,
      ['policy.timur_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['timur_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: timurPolicyValue(
      context,
      ['policy.timur_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['timur_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: timurPolicyValue(
      context,
      [
        'policy.total_timur_plant_count',
        'policy.total_timur_tree_count',
        'policy.total_number_of_timur_trees',
      ],
      ['total_timur_plant_count', 'total_timur_tree_count', 'total_number_of_timur_trees'],
      base.totalPlantCount,
    ),
  }
}
