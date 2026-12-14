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

export function buildPotatoInsuranceScheduleData(context) {
  const base = buildBananaInsuranceScheduleData(context)

  return {
    ...base,
    potatoLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_potato_farm',
          'policy.location_of_potato_cultivation',
        ],
        [
          'location_of_farm_garden_',
          'location_of_farm_',
          'location_of_garden_',
        ],
      ) || base.bananaLocation,
    potatoProvince:
      firstPolicyValue(
        context,
        ['policy.potato_zone', 'policy.potato_province', 'policy.zone'],
        ['potato_zone_', 'potato_province_', 'zone_', 'province_'],
      ) || base.bananaProvince,
    potatoDistrict:
      firstPolicyValue(
        context,
        ['policy.potato_district', 'policy.district'],
        ['potato_district_', 'district_'],
      ) || base.bananaDistrict,
    potatoMunicipality:
      firstPolicyValue(
        context,
        ['policy.potato_municipality', 'policy.potato_vdc', 'policy.municipality'],
        ['potato_municipality_', 'potato_vdc_', 'municipality_', 'vdc_'],
      ) || base.bananaMunicipality,
    potatoWardNumber:
      firstPolicyValue(
        context,
        ['policy.potato_ward_no', 'policy.ward_no'],
        ['potato_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.bananaWardNumber,
    potatoTole:
      firstPolicyValue(context, ['policy.potato_tole', 'policy.tole'], ['potato_tole_', 'tole_']) ||
      base.bananaTole,
    potatoKittaNumber:
      firstPolicyValue(
        context,
        ['policy.kitta_no', 'policy.potato_kitta_no', 'policy.plot_number'],
        ['kitta_no_', 'potato_kitta_no_', 'plot_number_'],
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
          'cultivated_area_',
          'area_'
        ],
      ) || base.cultivatedArea,
  }
}
