import { buildBananaInsuranceScheduleData } from '@/components/underwriting/templates/data/bananaInsuranceScheduleRelations'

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

export function buildPaddyInsuranceScheduleData(context) {
  const base = buildBananaInsuranceScheduleData(context)

  return {
    ...base,
    paddyLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_farm_garden',
          'policy.location_of_farm',
          'policy.location_of_paddy_farm',
        ],
        [
          'location_of_farm_garden_',
          'location_of_farm_',
          'location_of_paddy_farm_',
        ],
      ) || base.bananaLocation,
    paddyProvince:
      firstPolicyValue(
        context,
        ['policy.paddy_zone', 'policy.paddy_province', 'policy.zone'],
        ['paddy_zone_', 'paddy_province_', 'zone_', 'province_'],
      ) || base.bananaProvince,
    paddyDistrict:
      firstPolicyValue(
        context,
        ['policy.paddy_district', 'policy.district'],
        ['paddy_district_', 'district_'],
      ) || base.bananaDistrict,
    paddyMunicipality:
      firstPolicyValue(
        context,
        ['policy.paddy_municipality', 'policy.paddy_vdc', 'policy.municipality'],
        ['paddy_municipality_', 'paddy_vdc_', 'municipality_', 'vdc_'],
      ) || base.bananaMunicipality,
    paddyWardNumber:
      firstPolicyValue(
        context,
        ['policy.paddy_ward_no', 'policy.ward_no'],
        ['paddy_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.bananaWardNumber,
    paddyTole:
      firstPolicyValue(context, ['policy.paddy_tole', 'policy.tole'], ['paddy_tole_', 'tole_']) ||
      base.bananaTole,
    paddyKittaNumber:
      firstPolicyValue(
        context,
        ['policy.kitta_no', 'policy.paddy_kitta_no', 'policy.plot_number'],
        ['kitta_no_', 'paddy_kitta_no_', 'plot_number_'],
      ) || base.bananaKittaNumber,
    cultivatedArea:
      firstPolicyValue(
        context,
        [
          'policy.total_area',
          'policy.total_cultivated_area',
        ],
        [
          'total_area_',
          'total_cultivated_area_',
        ],
      ) || base.cultivatedArea,
  }
}
