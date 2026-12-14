import { buildBananaInsuranceScheduleData } from '@/components/underwriting/templates/data/bananaInsuranceScheduleRelations'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const findPrefixedPolicyValue = (context, prefix) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const generatedPrefix = prefix.endsWith('_') ? prefix : `${prefix}_`
  const matches = Object.entries(policy).filter(
    ([key, value]) =>
      key.startsWith(prefix) && value !== undefined && value !== null && value !== '',
  )
  const generatedMatch = matches.find(
    ([key]) => key.startsWith(generatedPrefix) && /^\d+$/.test(key.slice(generatedPrefix.length)),
  )
  return generatedMatch?.[1] ?? matches[0]?.[1] ?? ''
}

const firstPolicyValue = (context, sources = [], prefixes = []) => {
  const direct = firstValue(context, sources)
  if (direct !== '') return direct

  for (const prefix of prefixes) {
    const value = findPrefixedPolicyValue(context, prefix)
    if (value !== '') return value
  }
  return ''
}

export function buildFruitsInsuranceScheduleData(context) {
  const base = buildBananaInsuranceScheduleData(context)

  return {
    ...base,
    fruitsVariety: firstPolicyValue(
      context,
      [
        'policy.fruits_variety',
        'policy.fruit_variety',
        'policy.variety_of_fruit',
        'policy.crop_variety',
      ],
      ['fruits_variety_', 'fruit_variety_', 'variety_of_fruit_', 'crop_variety_', 'variety_'],
    ),
    fruitsLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_farm_garden',
          'policy.location_of_farm',
          'policy.location_of_fruit_orchard',
        ],
        [
          'location_of_farm_garden_',
          'location_of_farm_',
          'location_of_fruit_orchard_',
        ],
      ) || base.bananaLocation,
    fruitsProvince:
      firstPolicyValue(
        context,
        ['policy.fruits_zone', 'policy.fruit_province', 'policy.zone'],
        ['fruits_zone_', 'fruit_province_', 'zone_', 'province_'],
      ) || base.bananaProvince,
    fruitsDistrict:
      firstPolicyValue(
        context,
        ['policy.fruits_district', 'policy.fruit_district', 'policy.district'],
        ['fruits_district_', 'fruit_district_', 'district_'],
      ) || base.bananaDistrict,
    fruitsMunicipality:
      firstPolicyValue(
        context,
        ['policy.fruits_municipality', 'policy.fruit_municipality', 'policy.municipality'],
        ['fruits_municipality_', 'fruit_municipality_', 'municipality_', 'vdc_'],
      ) || base.bananaMunicipality,
    fruitsWardNumber:
      firstPolicyValue(
        context,
        ['policy.fruits_ward_no', 'policy.fruit_ward_no', 'policy.ward_no'],
        ['fruits_ward_no_', 'fruit_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.bananaWardNumber,
    fruitsTole:
      firstPolicyValue(
        context,
        ['policy.fruits_tole', 'policy.fruit_tole', 'policy.tole'],
        ['fruits_tole_', 'fruit_tole_', 'tole_'],
      ) || base.bananaTole,
    fruitsKittaNumber:
      firstPolicyValue(
        context,
        [
          'policy.kitta_no',
          'policy.fruits_kitta_no',
          'policy.fruit_kitta_no',
          'policy.plot_number',
        ],
        ['kitta_no_', 'fruits_kitta_no_', 'fruit_kitta_no_', 'plot_number_'],
      ) || base.bananaKittaNumber,
    cultivatedArea:
      firstPolicyValue(
        context,
        [
          'policy.total_area',
          'policy.total_cultivated_area',
        ],
        [
          'total_area_',
          'total_cultivated_area_',
        ],
      ) || base.cultivatedArea,
    totalPlantCount: firstPolicyValue(
      context,
      [
        'policy.total_plant_count',
        'policy.total_number_of_plants',
        'policy.total_number_of_trees',
        'policy.total_tree_count',
        'policy.number_of_plants',
      ],
      [
        'total_plant_count_',
        'total_number_of_plants_',
        'total_number_of_trees_',
        'total_tree_count_',
        'number_of_plants_',
      ],
    ),
  }
}
