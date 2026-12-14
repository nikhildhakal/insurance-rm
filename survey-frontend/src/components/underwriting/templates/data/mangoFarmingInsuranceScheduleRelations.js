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

const mangoPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildMangoFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    mangoVariety: mangoPolicyValue(
      context,
      ['policy.mango_variety', 'policy.variety_of_mango', 'policy.crop_variety'],
      ['mango_variety', 'variety_of_mango', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    mangoLocation: mangoPolicyValue(
      context,
      [
        'policy.location_of_mango_farm',
        'policy.location_of_mango_orchard',
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
      ],
      [
        'location_of_mango_farm',
        'location_of_mango_orchard',
        'location_of_farm_garden',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    mangoProvince: mangoPolicyValue(
      context,
      ['policy.mango_province', 'policy.mango_zone'],
      ['mango_province', 'mango_zone'],
      base.fruitsProvince,
    ),
    mangoDistrict: mangoPolicyValue(
      context,
      ['policy.mango_district'],
      ['mango_district'],
      base.fruitsDistrict,
    ),
    mangoMunicipality: mangoPolicyValue(
      context,
      ['policy.mango_municipality', 'policy.mango_vdc'],
      ['mango_municipality', 'mango_vdc'],
      base.fruitsMunicipality,
    ),
    mangoWardNumber: mangoPolicyValue(
      context,
      ['policy.mango_ward_no'],
      ['mango_ward_no', 'mango_ward_number'],
      base.fruitsWardNumber,
    ),
    mangoTole: mangoPolicyValue(context, ['policy.mango_tole'], ['mango_tole'], base.fruitsTole),
    mangoKittaNumber: mangoPolicyValue(
      context,
      ['policy.mango_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['mango_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: mangoPolicyValue(
      context,
      ['policy.mango_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['mango_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: mangoPolicyValue(
      context,
      [
        'policy.total_mango_plant_count',
        'policy.total_mango_tree_count',
        'policy.total_number_of_mango_trees',
      ],
      [
        'total_numbers_of_plants',
        'total_number_of_plants',
        'total_no_of_plants',
        'total_mango_plant_count',
        'total_mango_tree_count',
        'total_number_of_mango_trees',
      ],
      base.totalPlantCount,
    ),
  }
}
