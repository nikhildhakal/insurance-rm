import { buildGoatInsuranceScheduleData } from '@/components/underwriting/templates/data/goatInsuranceScheduleRelations'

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

const horsePolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildHorseInsuranceScheduleData(context) {
  const base = buildGoatInsuranceScheduleData(context)

  return {
    ...base,
    horseLocation: horsePolicyValue(
      context,
      [
        'policy.location_of_horses_raised',
        'policy.location_of_horse_stable',
        'policy.location_of_horse_shed',
      ],
      [
        'location_of_horses_raised',
        'location_of_horse_raised',
        'location_of_horses_are_raised',
        'location_of_horse_stable',
        'location_of_horse_shed',
      ],
      base.goatLocation,
    ),
    horseProvince: horsePolicyValue(
      context,
      ['policy.horse_province', 'policy.horse_zone'],
      ['horse_province', 'horse_zone'],
      base.goatProvince,
    ),
    horseDistrict: horsePolicyValue(
      context,
      ['policy.horse_district'],
      ['horse_district'],
      base.goatDistrict,
    ),
    horseMunicipality: horsePolicyValue(
      context,
      ['policy.horse_municipality', 'policy.horse_vdc'],
      ['horse_municipality', 'horse_vdc'],
      base.goatMunicipality,
    ),
    horseWardNumber: horsePolicyValue(
      context,
      ['policy.horse_ward_no'],
      ['horse_ward_no', 'horse_ward_number'],
      base.goatWardNumber,
    ),
    horseTole: horsePolicyValue(context, ['policy.horse_tole'], ['horse_tole'], base.goatTole),
    horseKittaNumber: horsePolicyValue(
      context,
      ['policy.kitta_no', 'policy.horse_kitta_no', 'policy.plot_number'],
      ['kitta_no', 'horse_kitta_no', 'plot_number'],
      base.goatKittaNumber,
    ),
    totalHorseCount: horsePolicyValue(
      context,
      ['policy.total_horse_count', 'policy.total_horses', 'policy.number_of_horses'],
      ['total_numbers_of_horse', 'total_number_of_horses', 'total_horse_count', 'number_of_horses'],
      base.totalGoatCount,
    ),
  }
}
