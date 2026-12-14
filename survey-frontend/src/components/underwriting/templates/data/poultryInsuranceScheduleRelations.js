import { buildGoatInsuranceScheduleData } from '@/components/underwriting/templates/data/goatInsuranceScheduleRelations'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const findPrefixedPolicyValue = (context, prefix) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const generatedPrefix = prefix.endsWith('_') ? prefix : `${prefix}_`
  const matches = Object.entries(policy).filter(
    ([key, value]) =>
      key.startsWith(prefix) && value !== undefined && value !== null && value !== '',
  )
  const generatedMatch = matches.find(
    ([key]) => key.startsWith(generatedPrefix) && /^\d+$/.test(key.slice(generatedPrefix.length)),
  )
  return generatedMatch?.[1] ?? matches[0]?.[1] ?? ''
}

const firstPolicyValue = (context, sources = [], prefixes = []) => {
  const direct = firstValue(context, sources)
  if (direct !== '') return direct

  for (const prefix of prefixes) {
    const value = findPrefixedPolicyValue(context, prefix)
    if (value !== '') return value
  }
  return ''
}

export function buildPoultryInsuranceScheduleData(context) {
  const base = buildGoatInsuranceScheduleData(context)

  return {
    ...base,
    poultryLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_shed_cage',
          'policy.location_of_poultry_shed',
          'policy.location_of_poultry_farm',
        ],
        [
          'location_of_shed_cage_',
          'location_of_shed_',
          'location_of_poultry_shed_',
          'location_of_cage_',
          'location_of_poultry_cage_',
        ],
      ) || base.goatLocation,
    poultryProvince:
      firstPolicyValue(
        context,
        ['policy.poultry_zone', 'policy.poultry_province', 'policy.zone'],
        ['poultry_zone_', 'poultry_province_', 'zone_', 'province_'],
      ) || base.goatProvince,
    poultryDistrict:
      firstPolicyValue(
        context,
        ['policy.poultry_district', 'policy.district'],
        ['poultry_district_', 'district_'],
      ) || base.goatDistrict,
    poultryMunicipality:
      firstPolicyValue(
        context,
        ['policy.poultry_municipality', 'policy.poultry_vdc', 'policy.municipality'],
        ['poultry_municipality_', 'poultry_vdc_', 'municipality_', 'vdc_'],
      ) || base.goatMunicipality,
    poultryWardNumber:
      firstPolicyValue(
        context,
        ['policy.poultry_ward_no', 'policy.ward_no'],
        ['poultry_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.goatWardNumber,
    poultryTole:
      firstPolicyValue(
        context,
        ['policy.poultry_tole', 'policy.tole'],
        ['poultry_tole_', 'tole_'],
      ) || base.goatTole,
    totalPoultryCount: firstPolicyValue(
      context,
      [
        'policy.total_numbers_of_poultry',
        'policy.total_number_of_poultry',
      ],
      [
        'total_numbers_of_poultry_',
        'total_number_of_poultry_',
        'total_no_of_poultry_',
      ],
    ),
  }
}
