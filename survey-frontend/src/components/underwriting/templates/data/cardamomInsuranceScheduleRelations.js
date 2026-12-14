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

export function buildCardamomInsuranceScheduleData(context) {
  const base = buildBananaInsuranceScheduleData(context)

  return {
    ...base,
    cardamomVariety: firstPolicyValue(
      context,
      ['policy.cardamom_variety', 'policy.variety_of_cardamom', 'policy.crop_variety'],
      ['cardamom_variety_', 'variety_of_cardamom_', 'crop_variety_', 'variety_'],
    ),
    cardamomLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_farm_garden',
          'policy.location_of_farm',
          'policy.location_of_cardamom_farm',
          'policy.cardamom_farm_location',
          'policy.risk_location',
        ],
        [
          'location_of_farm_garden_',
          'location_of_farm_',
          'location_of_cardamom_farm_',
          'cardamom_farm_location_',
          'risk_location_',
        ],
      ) || base.bananaLocation,
    cardamomProvince:
      firstPolicyValue(
        context,
        ['policy.cardamom_zone', 'policy.cardamom_province', 'policy.zone'],
        ['cardamom_zone_', 'cardamom_province_', 'zone_', 'province_'],
      ) || base.bananaProvince,
    cardamomDistrict:
      firstPolicyValue(
        context,
        ['policy.cardamom_district', 'policy.district'],
        ['cardamom_district_', 'district_'],
      ) || base.bananaDistrict,
    cardamomMunicipality:
      firstPolicyValue(
        context,
        ['policy.cardamom_municipality', 'policy.cardamom_vdc', 'policy.municipality'],
        ['cardamom_municipality_', 'cardamom_vdc_', 'municipality_', 'vdc_'],
      ) || base.bananaMunicipality,
    cardamomWardNumber:
      firstPolicyValue(
        context,
        ['policy.cardamom_ward_no', 'policy.ward_no'],
        ['cardamom_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.bananaWardNumber,
    cardamomTole:
      firstPolicyValue(
        context,
        ['policy.cardamom_tole', 'policy.tole'],
        ['cardamom_tole_', 'tole_'],
      ) || base.bananaTole,
    cardamomKittaNumber:
      firstPolicyValue(
        context,
        ['policy.kitta_no', 'policy.cardamom_kitta_no', 'policy.plot_number'],
        ['kitta_no_', 'cardamom_kitta_no_', 'plot_number_'],
      ) || base.bananaKittaNumber,
    cultivatedArea:
      firstPolicyValue(
        context,
        [
          'policy.total_area',
          'policy.total_cultivated_area',
          'policy.area_of_cardamom_cultivation',
          'policy.cardamom_cultivated_area',
          'policy.cultivated_area',
        ],
        [
          'total_area_',
          'total_cultivated_area_',
          'area_of_cardamom_cultivation_',
          'cardamom_cultivated_area_',
          'cultivated_area_',
        ],
      ) || base.cultivatedArea,
    perPlantSumInsured: firstPolicyValue(
      context,
      [
        'policy.per_plant_sum_insured',
        'policy.per_tree_sum_insured',
        'policy.sum_insured_per_plant',
      ],
      ['per_plant_sum_insured_', 'per_tree_sum_insured_', 'sum_insured_per_plant_'],
    ),
    totalPlantCount: firstPolicyValue(
      context,
      ['policy.total_plant_count', 'policy.total_number_of_plants', 'policy.number_of_plants'],
      ['total_plant_count_', 'total_number_of_plants_', 'number_of_plants_'],
    ),
    insuredAreaDescription:
      firstPolicyValue(
        context,
        ['policy.insured_area_description', 'policy.cardamom_insured_area'],
        ['insured_area_description_', 'cardamom_insured_area_'],
      ) || base.insuredAreaDescription,
  }
}
