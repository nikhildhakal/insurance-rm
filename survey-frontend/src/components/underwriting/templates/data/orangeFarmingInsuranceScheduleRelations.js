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

const orangePolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildOrangeFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    orangeVariety: orangePolicyValue(
      context,
      ['policy.orange_variety', 'policy.variety_of_orange', 'policy.crop_variety'],
      ['orange_variety', 'variety_of_orange', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    orangeLocation: orangePolicyValue(
      context,
      [
        'policy.location_of_orange_farm',
        'policy.location_of_orange_orchard',
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
      ],
      [
        'location_of_orange_farm',
        'location_of_orange_orchard',
        'location_of_farm_garden',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    orangeProvince: orangePolicyValue(
      context,
      ['policy.orange_province', 'policy.orange_zone'],
      ['orange_province', 'orange_zone'],
      base.fruitsProvince,
    ),
    orangeDistrict: orangePolicyValue(
      context,
      ['policy.orange_district'],
      ['orange_district'],
      base.fruitsDistrict,
    ),
    orangeMunicipality: orangePolicyValue(
      context,
      ['policy.orange_municipality', 'policy.orange_vdc'],
      ['orange_municipality', 'orange_vdc'],
      base.fruitsMunicipality,
    ),
    orangeWardNumber: orangePolicyValue(
      context,
      ['policy.orange_ward_no'],
      ['orange_ward_no', 'orange_ward_number'],
      base.fruitsWardNumber,
    ),
    orangeTole: orangePolicyValue(
      context,
      ['policy.orange_tole'],
      ['orange_tole'],
      base.fruitsTole,
    ),
    orangeKittaNumber: orangePolicyValue(
      context,
      ['policy.orange_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['orange_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: orangePolicyValue(
      context,
      ['policy.orange_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['orange_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: orangePolicyValue(
      context,
      [
        'policy.total_orange_plant_count',
        'policy.total_orange_tree_count',
        'policy.total_number_of_orange_trees',
      ],
      [
        'total_numbers_of_plants',
        'total_number_of_plants',
        'total_no_of_plants',
        'total_orange_plant_count',
        'total_orange_tree_count',
        'total_number_of_orange_trees',
      ],
      base.totalPlantCount,
    ),
  }
}
