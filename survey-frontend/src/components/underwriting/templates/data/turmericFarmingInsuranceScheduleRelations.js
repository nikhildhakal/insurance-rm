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

const turmericPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildTurmericFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    turmericVariety: turmericPolicyValue(
      context,
      ['policy.turmeric_variety', 'policy.variety_of_turmeric', 'policy.crop_variety'],
      ['turmeric_variety', 'variety_of_turmeric', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    turmericLocation: turmericPolicyValue(
      context,
      [
        'policy.location_of_farm_garden',
        'policy.location_of_turmeric_farm',
        'policy.location_of_turmeric_cultivation',
        'policy.location_of_farm',
      ],
      [
        'location_of_farm_garden',
        'location_of_turmeric_farm',
        'location_of_turmeric_cultivation',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    turmericProvince: turmericPolicyValue(
      context,
      ['policy.turmeric_province', 'policy.turmeric_zone'],
      ['turmeric_province', 'turmeric_zone'],
      base.fruitsProvince,
    ),
    turmericDistrict: turmericPolicyValue(
      context,
      ['policy.turmeric_district'],
      ['turmeric_district'],
      base.fruitsDistrict,
    ),
    turmericMunicipality: turmericPolicyValue(
      context,
      ['policy.turmeric_municipality', 'policy.turmeric_vdc'],
      ['turmeric_municipality', 'turmeric_vdc'],
      base.fruitsMunicipality,
    ),
    turmericWardNumber: turmericPolicyValue(
      context,
      ['policy.turmeric_ward_no'],
      ['turmeric_ward_no', 'turmeric_ward_number'],
      base.fruitsWardNumber,
    ),
    turmericTole: turmericPolicyValue(
      context,
      ['policy.turmeric_tole'],
      ['turmeric_tole'],
      base.fruitsTole,
    ),
    turmericKittaNumber: turmericPolicyValue(
      context,
      ['policy.turmeric_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['turmeric_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: turmericPolicyValue(
      context,
      ['policy.turmeric_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['turmeric_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
  }
}
