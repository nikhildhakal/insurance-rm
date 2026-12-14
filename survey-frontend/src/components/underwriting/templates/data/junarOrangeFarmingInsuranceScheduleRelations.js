import { buildOrangeFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/orangeFarmingInsuranceScheduleRelations'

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

const junarPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildJunarOrangeFarmingInsuranceScheduleData(context) {
  const base = buildOrangeFarmingInsuranceScheduleData(context)

  return {
    ...base,
    junarOrangeVariety: junarPolicyValue(
      context,
      ['policy.junar_orange_variety', 'policy.junar_variety', 'policy.variety_of_junar_orange'],
      ['junar_orange_variety', 'junar_variety', 'variety_of_junar_orange'],
      base.orangeVariety,
    ),
    junarOrangeLocation: junarPolicyValue(
      context,
      ['policy.location_of_junar_orange_farm', 'policy.location_of_junar_farm'],
      ['location_of_junar_orange_farm', 'location_of_junar_farm'],
      base.orangeLocation,
    ),
    junarOrangeProvince: junarPolicyValue(
      context,
      ['policy.junar_orange_province', 'policy.junar_orange_zone'],
      ['junar_orange_province', 'junar_orange_zone'],
      base.orangeProvince,
    ),
    junarOrangeDistrict: junarPolicyValue(
      context,
      ['policy.junar_orange_district'],
      ['junar_orange_district'],
      base.orangeDistrict,
    ),
    junarOrangeMunicipality: junarPolicyValue(
      context,
      ['policy.junar_orange_municipality', 'policy.junar_orange_vdc'],
      ['junar_orange_municipality', 'junar_orange_vdc'],
      base.orangeMunicipality,
    ),
    junarOrangeWardNumber: junarPolicyValue(
      context,
      ['policy.junar_orange_ward_no'],
      ['junar_orange_ward_no', 'junar_orange_ward_number'],
      base.orangeWardNumber,
    ),
    junarOrangeTole: junarPolicyValue(
      context,
      ['policy.junar_orange_tole'],
      ['junar_orange_tole'],
      base.orangeTole,
    ),
    junarOrangeKittaNumber: junarPolicyValue(
      context,
      ['policy.junar_orange_kitta_no', 'policy.junar_kitta_no'],
      ['junar_orange_kitta_no', 'junar_kitta_no'],
      base.orangeKittaNumber,
    ),
    cultivatedArea: junarPolicyValue(
      context,
      ['policy.junar_orange_cultivated_area', 'policy.junar_cultivated_area'],
      ['junar_orange_cultivated_area', 'junar_cultivated_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: junarPolicyValue(
      context,
      [
        'policy.total_junar_orange_plant_count',
        'policy.total_junar_orange_tree_count',
        'policy.total_number_of_junar_orange_trees',
      ],
      [
        'total_numbers_of_plants',
        'total_number_of_plants',
        'total_no_of_plants',
        'total_junar_orange_plant_count',
        'total_junar_orange_tree_count',
        'total_number_of_junar_orange_trees',
      ],
      base.totalPlantCount,
    ),
  }
}
