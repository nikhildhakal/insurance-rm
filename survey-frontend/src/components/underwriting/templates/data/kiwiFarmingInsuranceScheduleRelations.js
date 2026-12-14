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

const kiwiPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildKiwiFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    kiwiVariety: kiwiPolicyValue(
      context,
      ['policy.kiwi_variety', 'policy.variety_of_kiwi', 'policy.crop_variety'],
      ['kiwi_variety', 'variety_of_kiwi', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    kiwiLocation: kiwiPolicyValue(
      context,
      [
        'policy.location_of_farm_garden',
        'policy.location_of_kiwi_farm',
        'policy.location_of_kiwi_orchard',
        'policy.location_of_farm',
      ],
      [
        'location_of_farm_garden',
        'location_of_kiwi_farm',
        'location_of_kiwi_orchard',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    kiwiProvince: kiwiPolicyValue(
      context,
      ['policy.kiwi_province', 'policy.kiwi_zone'],
      ['kiwi_province', 'kiwi_zone'],
      base.fruitsProvince,
    ),
    kiwiDistrict: kiwiPolicyValue(
      context,
      ['policy.kiwi_district'],
      ['kiwi_district'],
      base.fruitsDistrict,
    ),
    kiwiMunicipality: kiwiPolicyValue(
      context,
      ['policy.kiwi_municipality', 'policy.kiwi_vdc'],
      ['kiwi_municipality', 'kiwi_vdc'],
      base.fruitsMunicipality,
    ),
    kiwiWardNumber: kiwiPolicyValue(
      context,
      ['policy.kiwi_ward_no'],
      ['kiwi_ward_no', 'kiwi_ward_number'],
      base.fruitsWardNumber,
    ),
    kiwiTole: kiwiPolicyValue(context, ['policy.kiwi_tole'], ['kiwi_tole'], base.fruitsTole),
    kiwiKittaNumber: kiwiPolicyValue(
      context,
      ['policy.kiwi_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['kiwi_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: kiwiPolicyValue(
      context,
      ['policy.kiwi_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['kiwi_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: kiwiPolicyValue(
      context,
      [
        'policy.total_kiwi_plant_count',
        'policy.total_kiwi_tree_count',
        'policy.total_number_of_kiwi_trees',
      ],
      [
        'total_numbers_of_plants',
        'total_number_of_plants',
        'total_no_of_plants',
        'total_kiwi_plant_count',
        'total_kiwi_tree_count',
        'total_number_of_kiwi_trees',
      ],
      base.totalPlantCount,
    ),
  }
}
