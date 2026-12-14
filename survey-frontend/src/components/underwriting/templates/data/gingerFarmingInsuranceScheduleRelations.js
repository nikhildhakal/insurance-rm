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

const gingerPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildGingerFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    gingerVariety: gingerPolicyValue(
      context,
      ['policy.ginger_variety', 'policy.variety_of_ginger', 'policy.crop_variety'],
      ['ginger_variety', 'variety_of_ginger', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    gingerLocation: gingerPolicyValue(
      context,
      [
        'policy.location_of_farm_garden',
        'policy.location_of_ginger_farm',
        'policy.location_of_ginger_cultivation',
        'policy.location_of_farm',
      ],
      [
        'location_of_farm_garden',
        'location_of_ginger_farm',
        'location_of_ginger_cultivation',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    gingerProvince: gingerPolicyValue(
      context,
      ['policy.ginger_province', 'policy.ginger_zone'],
      ['ginger_province', 'ginger_zone'],
      base.fruitsProvince,
    ),
    gingerDistrict: gingerPolicyValue(
      context,
      ['policy.ginger_district'],
      ['ginger_district'],
      base.fruitsDistrict,
    ),
    gingerMunicipality: gingerPolicyValue(
      context,
      ['policy.ginger_municipality', 'policy.ginger_vdc'],
      ['ginger_municipality', 'ginger_vdc'],
      base.fruitsMunicipality,
    ),
    gingerWardNumber: gingerPolicyValue(
      context,
      ['policy.ginger_ward_no'],
      ['ginger_ward_no', 'ginger_ward_number'],
      base.fruitsWardNumber,
    ),
    gingerTole: gingerPolicyValue(
      context,
      ['policy.ginger_tole'],
      ['ginger_tole'],
      base.fruitsTole,
    ),
    gingerKittaNumber: gingerPolicyValue(
      context,
      ['policy.ginger_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['ginger_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: gingerPolicyValue(
      context,
      ['policy.ginger_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['ginger_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
  }
}
