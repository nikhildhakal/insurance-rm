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

const teaPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildTeaInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    teaVariety: teaPolicyValue(
      context,
      ['policy.tea_variety', 'policy.variety_of_tea', 'policy.crop_variety'],
      ['tea_variety', 'variety_of_tea', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    teaLocation: teaPolicyValue(
      context,
      [
        'policy.location_of_farm_garden',
        'policy.location_of_tea_farm',
        'policy.location_of_tea_garden',
        'policy.location_of_farm',
      ],
      [
        'location_of_farm_garden',
        'location_of_tea_farm',
        'location_of_tea_garden',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    teaProvince: teaPolicyValue(
      context,
      ['policy.tea_province', 'policy.tea_zone'],
      ['tea_province', 'tea_zone'],
      base.fruitsProvince,
    ),
    teaDistrict: teaPolicyValue(
      context,
      ['policy.tea_district'],
      ['tea_district'],
      base.fruitsDistrict,
    ),
    teaMunicipality: teaPolicyValue(
      context,
      ['policy.tea_municipality', 'policy.tea_vdc'],
      ['tea_municipality', 'tea_vdc'],
      base.fruitsMunicipality,
    ),
    teaWardNumber: teaPolicyValue(
      context,
      ['policy.tea_ward_no'],
      ['tea_ward_no', 'tea_ward_number'],
      base.fruitsWardNumber,
    ),
    teaTole: teaPolicyValue(context, ['policy.tea_tole'], ['tea_tole'], base.fruitsTole),
    teaKittaNumber: teaPolicyValue(
      context,
      ['policy.tea_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['tea_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: teaPolicyValue(
      context,
      ['policy.tea_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['tea_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: teaPolicyValue(
      context,
      [
        'policy.total_tea_plant_count',
        'policy.total_tea_bush_count',
        'policy.total_number_of_tea_plants',
      ],
      [
        'total_numbers_of_plants',
        'total_number_of_plants',
        'total_no_of_plants',
        'total_tea_plant_count',
        'total_tea_bush_count',
        'total_number_of_tea_plants',
      ],
      base.totalPlantCount,
    ),
  }
}
