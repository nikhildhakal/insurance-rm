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

const policyValue = (context, sources, prefixes) =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes)

export function buildOstrichInsuranceScheduleData(context) {
  const base = buildPoultryInsuranceScheduleData(context)
  return {
    ...base,
    ostrichLocation:
      policyValue(
        context,
        [
          'policy.location_of_ostrich_farm',
          'policy.location_of_ostrich_shed',
          'policy.location_of_shed_cage',
        ],
        ['location_of_ostrich_farm', 'location_of_ostrich_shed', 'location_of_shed_cage'],
      ) || base.poultryLocation,
    ostrichProvince:
      policyValue(
        context,
        ['policy.ostrich_zone', 'policy.ostrich_province', 'policy.zone'],
        ['ostrich_zone', 'ostrich_province', 'zone', 'province'],
      ) || base.poultryProvince,
    ostrichDistrict:
      policyValue(
        context,
        ['policy.ostrich_district', 'policy.district'],
        ['ostrich_district', 'district'],
      ) || base.poultryDistrict,
    ostrichMunicipality:
      policyValue(
        context,
        ['policy.ostrich_municipality', 'policy.ostrich_vdc', 'policy.municipality'],
        ['ostrich_municipality', 'ostrich_vdc', 'municipality', 'vdc'],
      ) || base.poultryMunicipality,
    ostrichWardNumber:
      policyValue(
        context,
        ['policy.ostrich_ward_no', 'policy.ward_no'],
        ['ostrich_ward_no', 'ward_no', 'ward_number'],
      ) || base.poultryWardNumber,
    ostrichTole:
      policyValue(
        context,
        ['policy.ostrich_tole', 'policy.tole'],
        ['ostrich_tole', 'tole'],
      ) || base.poultryTole,
    totalOstrichCount:
      policyValue(
        context,
        [
          'policy.total_numbers_of_ostrich',
          'policy.total_number_of_ostrich',
          'policy.total_ostrich_count',
        ],
        ['total_numbers_of_ostrich', 'total_number_of_ostrich', 'total_ostrich_count'],
      ) || base.totalPoultryCount,
  }
}
