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

const sugarcanePolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildSugarcaneInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    sugarcaneVariety: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_variety', 'policy.variety_of_sugarcane', 'policy.crop_variety'],
      ['sugarcane_variety', 'variety_of_sugarcane', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    sugarcaneLocation: sugarcanePolicyValue(
      context,
      [
        'policy.location_of_sugarcane_farm',
        'policy.location_of_sugarcane_cultivation',
        'policy.location_of_farm',
        'policy.location_of_farm_garden',
      ],
      [
        'location_of_sugarcane_farm',
        'location_of_sugarcane_cultivation',
        'location_of_farm',
        'location_of_farm_garden',
      ],
      base.fruitsLocation,
    ),
    sugarcaneProvince: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_province', 'policy.sugarcane_zone'],
      ['sugarcane_province', 'sugarcane_zone'],
      base.fruitsProvince,
    ),
    sugarcaneDistrict: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_district'],
      ['sugarcane_district'],
      base.fruitsDistrict,
    ),
    sugarcaneMunicipality: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_municipality', 'policy.sugarcane_vdc'],
      ['sugarcane_municipality', 'sugarcane_vdc'],
      base.fruitsMunicipality,
    ),
    sugarcaneWardNumber: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_ward_no'],
      ['sugarcane_ward_no', 'sugarcane_ward_number'],
      base.fruitsWardNumber,
    ),
    sugarcaneTole: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_tole'],
      ['sugarcane_tole'],
      base.fruitsTole,
    ),
    sugarcaneKittaNumber: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['sugarcane_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: sugarcanePolicyValue(
      context,
      ['policy.sugarcane_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['total_area', 'sugarcane_cultivated_area', 'total_cultivated_area'],
      base.cultivatedArea,
    ),
  }
}
