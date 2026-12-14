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

const lemonPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildLemonFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    lemonVariety: lemonPolicyValue(
      context,
      ['policy.lemon_variety', 'policy.variety_of_lemon', 'policy.crop_variety'],
      ['lemon_variety', 'variety_of_lemon', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    lemonLocation: lemonPolicyValue(
      context,
      [
        'policy.location_of_lemon_farm',
        'policy.location_of_lemon_orchard',
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
      ],
      [
        'location_of_lemon_farm',
        'location_of_lemon_orchard',
        'location_of_farm_garden',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    lemonProvince: lemonPolicyValue(
      context,
      ['policy.lemon_province', 'policy.lemon_zone'],
      ['lemon_province', 'lemon_zone'],
      base.fruitsProvince,
    ),
    lemonDistrict: lemonPolicyValue(
      context,
      ['policy.lemon_district'],
      ['lemon_district'],
      base.fruitsDistrict,
    ),
    lemonMunicipality: lemonPolicyValue(
      context,
      ['policy.lemon_municipality', 'policy.lemon_vdc'],
      ['lemon_municipality', 'lemon_vdc'],
      base.fruitsMunicipality,
    ),
    lemonWardNumber: lemonPolicyValue(
      context,
      ['policy.lemon_ward_no'],
      ['lemon_ward_no', 'lemon_ward_number'],
      base.fruitsWardNumber,
    ),
    lemonTole: lemonPolicyValue(context, ['policy.lemon_tole'], ['lemon_tole'], base.fruitsTole),
    lemonKittaNumber: lemonPolicyValue(
      context,
      ['policy.lemon_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['lemon_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: lemonPolicyValue(
      context,
      ['policy.lemon_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['lemon_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: lemonPolicyValue(
      context,
      [
        'policy.total_lemon_plant_count',
        'policy.total_lemon_tree_count',
        'policy.total_number_of_lemon_trees',
      ],
      [
        'total_numbers_of_plants',
        'total_number_of_plants',
        'total_no_of_plants',
        'total_lemon_plant_count',
        'total_lemon_tree_count',
        'total_number_of_lemon_trees',
      ],
      base.totalPlantCount,
    ),
  }
}
