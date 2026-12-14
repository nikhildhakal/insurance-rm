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

const lentilPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildLentilInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    lentilVariety: lentilPolicyValue(
      context,
      ['policy.lentil_variety', 'policy.variety_of_lentil', 'policy.crop_variety'],
      ['lentil_variety', 'variety_of_lentil', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    lentilLocation: lentilPolicyValue(
      context,
      [
        'policy.location_of_farm_garden',
        'policy.location_of_lentil_farm',
        'policy.location_of_lentil_cultivation',
        'policy.location_of_farm',
      ],
      [
        'location_of_farm_garden',
        'location_of_lentil_farm',
        'location_of_lentil_cultivation',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    lentilProvince: lentilPolicyValue(
      context,
      ['policy.lentil_province', 'policy.lentil_zone'],
      ['lentil_province', 'lentil_zone'],
      base.fruitsProvince,
    ),
    lentilDistrict: lentilPolicyValue(
      context,
      ['policy.lentil_district'],
      ['lentil_district'],
      base.fruitsDistrict,
    ),
    lentilMunicipality: lentilPolicyValue(
      context,
      ['policy.lentil_municipality', 'policy.lentil_vdc'],
      ['lentil_municipality', 'lentil_vdc'],
      base.fruitsMunicipality,
    ),
    lentilWardNumber: lentilPolicyValue(
      context,
      ['policy.lentil_ward_no'],
      ['lentil_ward_no', 'lentil_ward_number'],
      base.fruitsWardNumber,
    ),
    lentilTole: lentilPolicyValue(
      context,
      ['policy.lentil_tole'],
      ['lentil_tole'],
      base.fruitsTole,
    ),
    lentilKittaNumber: lentilPolicyValue(
      context,
      ['policy.lentil_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['lentil_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: lentilPolicyValue(
      context,
      ['policy.lentil_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['lentil_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
  }
}
