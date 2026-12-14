import { buildFruitsInsuranceScheduleData } from '@/components/underwriting/templates/data/fruitsInsuranceScheduleRelations'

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

export function buildCoffeeInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)
  return {
    ...base,
    coffeeVariety:
      policyValue(
        context,
        ['policy.coffee_variety', 'policy.variety_of_coffee', 'policy.crop_variety'],
        ['coffee_variety', 'variety_of_coffee', 'crop_variety', 'variety'],
      ) || base.fruitsVariety,
    coffeeLocation:
      policyValue(
        context,
        [
          'policy.location_of_coffee_farm',
          'policy.location_of_coffee_plantation',
          'policy.location_of_farm_garden',
        ],
        ['location_of_coffee_farm', 'location_of_coffee_plantation', 'location_of_farm_garden'],
      ) || base.fruitsLocation,
    coffeeProvince:
      policyValue(
        context,
        ['policy.coffee_zone', 'policy.coffee_province', 'policy.zone'],
        ['coffee_zone', 'coffee_province', 'zone', 'province'],
      ) || base.fruitsProvince,
    coffeeDistrict:
      policyValue(
        context,
        ['policy.coffee_district', 'policy.district'],
        ['coffee_district', 'district'],
      ) || base.fruitsDistrict,
    coffeeMunicipality:
      policyValue(
        context,
        ['policy.coffee_municipality', 'policy.coffee_vdc', 'policy.municipality'],
        ['coffee_municipality', 'coffee_vdc', 'municipality', 'vdc'],
      ) || base.fruitsMunicipality,
    coffeeWardNumber:
      policyValue(
        context,
        ['policy.coffee_ward_no', 'policy.ward_no'],
        ['coffee_ward_no', 'ward_no', 'ward_number'],
      ) || base.fruitsWardNumber,
    coffeeTole:
      policyValue(
        context,
        ['policy.coffee_tole', 'policy.tole'],
        ['coffee_tole', 'tole'],
      ) || base.fruitsTole,
    coffeeKittaNumber:
      policyValue(
        context,
        ['policy.coffee_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
        ['coffee_kitta_no', 'kitta_no', 'plot_number'],
      ) || base.fruitsKittaNumber,
    cultivatedArea:
      policyValue(
        context,
        ['policy.total_coffee_area', 'policy.total_cultivated_area', 'policy.total_area'],
        ['total_coffee_area', 'total_cultivated_area', 'total_area'],
      ) || base.cultivatedArea,
  }
}
