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

export function buildVegetablesInsuranceScheduleData(context) {
  const base = buildBananaInsuranceScheduleData(context)

  return {
    ...base,
    vegetablesLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_farm_garden',
          'policy.location_of_farm',
          'policy.location_of_vegetable_farm',
        ],
        [
          'location_of_farm_garden_',
          'location_of_vegetable_farm_garden_',
          'location_of_farm_',
          'location_of_vegetable_farm_',
        ],
      ) || base.bananaLocation,
    vegetablesProvince:
      firstPolicyValue(
        context,
        ['policy.vegetables_zone', 'policy.vegetable_province', 'policy.zone'],
        ['vegetables_zone_', 'vegetable_province_', 'zone_', 'province_'],
      ) || base.bananaProvince,
    vegetablesDistrict:
      firstPolicyValue(
        context,
        ['policy.vegetables_district', 'policy.vegetable_district', 'policy.district'],
        ['vegetables_district_', 'vegetable_district_', 'district_'],
      ) || base.bananaDistrict,
    vegetablesMunicipality:
      firstPolicyValue(
        context,
        ['policy.vegetables_municipality', 'policy.vegetable_municipality', 'policy.municipality'],
        ['vegetables_municipality_', 'vegetable_municipality_', 'municipality_', 'vdc_'],
      ) || base.bananaMunicipality,
    vegetablesWardNumber:
      firstPolicyValue(
        context,
        ['policy.vegetables_ward_no', 'policy.vegetable_ward_no', 'policy.ward_no'],
        ['vegetables_ward_no_', 'vegetable_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.bananaWardNumber,
    vegetablesTole:
      firstPolicyValue(
        context,
        ['policy.vegetables_tole', 'policy.vegetable_tole', 'policy.tole'],
        ['vegetables_tole_', 'vegetable_tole_', 'tole_'],
      ) || base.bananaTole,
    vegetablesKittaNumber:
      firstPolicyValue(
        context,
        ['policy.kitta_no', 'policy.vegetables_kitta_no', 'policy.plot_number'],
        ['kitta_no_', 'vegetables_kitta_no_', 'plot_number_'],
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
