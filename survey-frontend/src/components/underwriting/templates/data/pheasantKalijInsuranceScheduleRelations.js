import { buildPoultryInsuranceScheduleData } from '@/components/underwriting/templates/data/poultryInsuranceScheduleRelations'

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

const kalijPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

export function buildPheasantKalijInsuranceScheduleData(context) {
  const base = buildPoultryInsuranceScheduleData(context)

  return {
    ...base,
    kalijLocation: kalijPolicyValue(
      context,
      [
        'policy.location_of_shed_cage',
        'policy.location_of_pheasant_farm',
        'policy.location_of_kalij_shed',
        'policy.location_of_shed_cage',
      ],
      [
        'location_of_shed_cage',
        'location_of_pheasant_farm',
        'location_of_kalij_shed',
        'location_of_shed_cage',
      ],
      base.poultryLocation,
    ),
    kalijProvince: kalijPolicyValue(
      context,
      ['policy.kalij_province', 'policy.kalij_zone', 'policy.pheasant_province'],
      ['kalij_province', 'kalij_zone', 'pheasant_province'],
      base.poultryProvince,
    ),
    kalijDistrict: kalijPolicyValue(
      context,
      ['policy.kalij_district', 'policy.pheasant_district'],
      ['kalij_district', 'pheasant_district'],
      base.poultryDistrict,
    ),
    kalijMunicipality: kalijPolicyValue(
      context,
      ['policy.kalij_municipality', 'policy.kalij_vdc', 'policy.pheasant_municipality'],
      ['kalij_municipality', 'kalij_vdc', 'pheasant_municipality'],
      base.poultryMunicipality,
    ),
    kalijWardNumber: kalijPolicyValue(
      context,
      ['policy.kalij_ward_no', 'policy.pheasant_ward_no'],
      ['kalij_ward_no', 'kalij_ward_number', 'pheasant_ward_no'],
      base.poultryWardNumber,
    ),
    kalijTole: kalijPolicyValue(
      context,
      ['policy.kalij_tole', 'policy.pheasant_tole'],
      ['kalij_tole', 'pheasant_tole'],
      base.poultryTole,
    ),
    totalKalijCount: kalijPolicyValue(
      context,
      [
        'policy.total_numbers_of_poultry',
        'policy.total_number_of_kalij',
        'policy.total_numbers_of_kalij',
        'policy.total_pheasant_count',
      ],
      [
        'total_numbers_of_poultry',
        'total_number_of_kalij',
        'total_numbers_of_kalij',
        'total_pheasant_count',
        'total_count',
      ],
      base.totalPoultryCount,
    ),
  }
}
