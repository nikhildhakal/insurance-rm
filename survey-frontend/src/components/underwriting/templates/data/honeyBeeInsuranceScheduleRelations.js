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

export function buildHoneyBeeInsuranceScheduleData(context) {
  const base = buildGoatInsuranceScheduleData(context)

  return {
    ...base,
    beeType: firstPolicyValue(
      context,
      ['policy.bee_type', 'policy.type_of_bee', 'policy.bee_species'],
      ['bee_type_', 'type_of_bee_', 'bee_species_', 'species_of_bee_'],
    ),
    beeLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_farming',
          'policy.location_of_bee_farming',
        ],
        ['location_of_farming_', 'location_of_bee_farming_'],
      ) || base.goatLocation,
    beeProvince:
      firstPolicyValue(
        context,
        ['policy.bee_zone', 'policy.bee_province', 'policy.zone'],
        ['bee_zone_', 'bee_province_', 'zone_', 'province_'],
      ) || base.goatProvince,
    beeDistrict:
      firstPolicyValue(
        context,
        ['policy.bee_district', 'policy.district'],
        ['bee_district_', 'district_'],
      ) || base.goatDistrict,
    beeMunicipality:
      firstPolicyValue(
        context,
        ['policy.bee_municipality', 'policy.bee_vdc', 'policy.municipality'],
        ['bee_municipality_', 'bee_vdc_', 'municipality_', 'vdc_'],
      ) || base.goatMunicipality,
    beeWardNumber:
      firstPolicyValue(
        context,
        ['policy.bee_ward_no', 'policy.ward_no'],
        ['bee_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.goatWardNumber,
    beeTole:
      firstPolicyValue(context, ['policy.bee_tole', 'policy.tole'], ['bee_tole_', 'tole_']) ||
      base.goatTole,
    totalHiveCount: firstPolicyValue(
      context,
      ['policy.total_hive_count', 'policy.total_bee_hives', 'policy.number_of_hives'],
      ['total_number_of_beehive_', 'total_no_of_bee_hives_', 'total_number_of_hives_'],
    ),
    insuredBeeDescription: firstPolicyValue(
      context,
      ['policy.insured_bee_description', 'policy.insured_hive_description'],
      ['insured_bee_description_', 'insured_hive_description_'],
    ),
    hivePurchasePrice: firstPolicyValue(
      context,
      ['policy.hive_purchase_price', 'policy.purchase_price_of_bee_hive'],
      ['hive_purchase_price_', 'purchase_price_of_bee_hive_', 'bee_hive_price_'],
    ),
    colonyPurchasePrice: firstPolicyValue(
      context,
      ['policy.colony_purchase_price', 'policy.purchase_price_of_bee_colony'],
      ['colony_purchase_price_', 'purchase_price_of_bee_colony_', 'bee_colony_price_'],
    ),
    managementCost: firstPolicyValue(
      context,
      ['policy.management_cost', 'policy.average_bee_management_cost'],
      ['management_cost_', 'average_bee_management_cost_', 'bee_management_cost_'],
    ),
  }
}
