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

const dragonFruitPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildDragonFruitFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    dragonFruitVariety: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_variety', 'policy.variety_of_dragon_fruit', 'policy.crop_variety'],
      ['dragon_fruit_variety', 'variety_of_dragon_fruit', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    dragonFruitLocation: dragonFruitPolicyValue(
      context,
      [
        'policy.location_of_dragon_fruit_farm',
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
        'policy.location_of_garden',
      ],
      [
        'location_of_dragon_fruit_farm',
        'location_of_farm_garden',
        'location_of_farm',
        'location_of_garden',
      ],
      base.fruitsLocation,
    ),
    dragonFruitProvince: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_province', 'policy.dragon_fruit_zone'],
      ['dragon_fruit_province', 'dragon_fruit_zone'],
      base.fruitsProvince,
    ),
    dragonFruitDistrict: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_district'],
      ['dragon_fruit_district'],
      base.fruitsDistrict,
    ),
    dragonFruitMunicipality: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_municipality', 'policy.dragon_fruit_vdc'],
      ['dragon_fruit_municipality', 'dragon_fruit_vdc'],
      base.fruitsMunicipality,
    ),
    dragonFruitWardNumber: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_ward_no'],
      ['dragon_fruit_ward_no', 'dragon_fruit_ward_number'],
      base.fruitsWardNumber,
    ),
    dragonFruitTole: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_tole'],
      ['dragon_fruit_tole'],
      base.fruitsTole,
    ),
    dragonFruitKittaNumber: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['dragon_fruit_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: dragonFruitPolicyValue(
      context,
      ['policy.dragon_fruit_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['dragon_fruit_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
  }
}
