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

export function buildMushroomInsuranceScheduleData(context) {
  const base = buildGoatInsuranceScheduleData(context)

  return {
    ...base,
    mushroomVariety: firstPolicyValue(
      context,
      ['policy.mushroom_variety', 'policy.type_of_mushroom', 'policy.mushroom_type'],
      ['mushroom_variety_', 'type_of_mushroom_', 'mushroom_type_', 'variety_'],
    ),
    mushroomLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_shed',
          'policy.location_of_mushroom_farm',
        ],
        [
          'location_of_shed_',
          'location_of_mushroom_farm_',
          'location_of_farm_',
        ],
      ) || base.goatLocation,
    mushroomProvince:
      firstPolicyValue(
        context,
        ['policy.mushroom_zone', 'policy.mushroom_province', 'policy.zone'],
        ['mushroom_zone_', 'mushroom_province_', 'zone_', 'province_'],
      ) || base.goatProvince,
    mushroomDistrict:
      firstPolicyValue(
        context,
        ['policy.mushroom_district', 'policy.district'],
        ['mushroom_district_', 'district_'],
      ) || base.goatDistrict,
    mushroomMunicipality:
      firstPolicyValue(
        context,
        ['policy.mushroom_municipality', 'policy.mushroom_vdc', 'policy.municipality'],
        ['mushroom_municipality_', 'mushroom_vdc_', 'municipality_', 'vdc_'],
      ) || base.goatMunicipality,
    mushroomWardNumber:
      firstPolicyValue(
        context,
        ['policy.mushroom_ward_no', 'policy.ward_no'],
        ['mushroom_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.goatWardNumber,
    mushroomTole:
      firstPolicyValue(
        context,
        ['policy.mushroom_tole', 'policy.tole'],
        ['mushroom_tole_', 'tole_'],
      ) || base.goatTole,
    mushroomKittaNumber: firstPolicyValue(
      context,
      ['policy.kitta_no', 'policy.mushroom_kitta_no', 'policy.plot_number'],
      ['kitta_no_', 'mushroom_kitta_no_', 'plot_number_'],
    ),
    productionMaterialValue: firstPolicyValue(
      context,
      ['policy.production_material_value', 'policy.actual_value_of_production_materials'],
      ['production_material_value_', 'actual_value_of_production_materials_'],
    ),
    machineryToolsValue: firstPolicyValue(
      context,
      ['policy.machinery_tools_value', 'policy.actual_value_of_machinery_tools'],
      ['machinery_tools_value_', 'actual_value_of_machinery_tools_'],
    ),
    shedManagementCost: firstPolicyValue(
      context,
      ['policy.shed_management_cost', 'policy.shed_and_management_expense'],
      ['shed_management_cost_', 'shed_and_management_expense_', 'management_cost_'],
    ),
  }
}
