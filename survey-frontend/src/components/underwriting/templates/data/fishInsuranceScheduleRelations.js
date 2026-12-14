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

export function buildFishInsuranceScheduleData(context) {
  const base = buildGoatInsuranceScheduleData(context)

  return {
    ...base,
    fishLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_pond',
        ],
        ['location_of_pond_raceway_', 'location_of_pond_'],
      ) || base.goatLocation,
    fishProvince:
      firstPolicyValue(
        context,
        ['policy.fish_zone', 'policy.fish_province', 'policy.zone'],
        ['fish_zone_', 'fish_province_', 'zone_', 'province_'],
      ) || base.goatProvince,
    fishDistrict:
      firstPolicyValue(
        context,
        ['policy.fish_district', 'policy.district'],
        ['fish_district_', 'district_'],
      ) || base.goatDistrict,
    fishMunicipality:
      firstPolicyValue(
        context,
        ['policy.fish_municipality', 'policy.fish_vdc', 'policy.municipality'],
        ['fish_municipality_', 'fish_vdc_', 'municipality_', 'vdc_'],
      ) || base.goatMunicipality,
    fishWardNumber:
      firstPolicyValue(
        context,
        ['policy.fish_ward_no', 'policy.ward_no'],
        ['fish_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.goatWardNumber,
    fishTole:
      firstPolicyValue(context, ['policy.fish_tole', 'policy.tole'], ['fish_tole_', 'tole_']) ||
      base.goatTole,
    totalFishCount: firstPolicyValue(
      context,
      [
        'policy.total_fish_count',
      ],
      [
        'total_numbers_of_fish_',
        'total_no_of_fish_',
      ],
    ),
    insuredFishDescription: firstPolicyValue(
      context,
      ['policy.insured_fish_description', 'policy.fish_stock_description', 'policy.fish_density'],
      [
        'insured_fish_description_',
        'fish_stock_description_',
        'fish_density_',
        'number_of_fish_per_square_meter_',
      ],
    ),
  }
}
