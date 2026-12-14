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

const walnutPolicyValue = (context, sources, prefixes, fallback = '') =>
  firstValue(context, sources) || prefixedPolicyValue(context, prefixes) || fallback

const bracketedNepaliValue = (value) => {
  const text = String(value ?? '').trim()
  if (!text) return ''

  const bracketedValues = [...text.matchAll(/[（(]([^()（）]+)[)）]/g)]
    .map((match) => match[1].trim())
    .filter(Boolean)
  const nepaliValue = bracketedValues.find((item) => /[\u0900-\u097f]/.test(item))

  return nepaliValue || bracketedValues[0] || text
}

export function buildWalnutFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    farmingType: bracketedNepaliValue(
      walnutPolicyValue(context, ['policy.type_of_farming'], ['type_of_farming']),
    ),
    walnutVariety: walnutPolicyValue(
      context,
      ['policy.walnut_variety', 'policy.variety_of_walnut', 'policy.crop_variety'],
      ['walnut_variety', 'variety_of_walnut', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    walnutLocation: walnutPolicyValue(
      context,
      [
        'policy.location_of_walnut_farm',
        'policy.location_of_walnut_orchard',
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
      ],
      [
        'location_of_walnut_farm',
        'location_of_walnut_orchard',
        'location_of_farm_garden',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    walnutProvince: walnutPolicyValue(
      context,
      ['policy.walnut_province', 'policy.walnut_zone'],
      ['walnut_province', 'walnut_zone'],
      base.fruitsProvince,
    ),
    walnutDistrict: walnutPolicyValue(
      context,
      ['policy.walnut_district'],
      ['walnut_district'],
      base.fruitsDistrict,
    ),
    walnutMunicipality: walnutPolicyValue(
      context,
      ['policy.walnut_municipality', 'policy.walnut_vdc'],
      ['walnut_municipality', 'walnut_vdc'],
      base.fruitsMunicipality,
    ),
    walnutWardNumber: walnutPolicyValue(
      context,
      ['policy.walnut_ward_no'],
      ['walnut_ward_no', 'walnut_ward_number'],
      base.fruitsWardNumber,
    ),
    walnutTole: walnutPolicyValue(
      context,
      ['policy.walnut_tole'],
      ['walnut_tole'],
      base.fruitsTole,
    ),
    walnutKittaNumber: walnutPolicyValue(
      context,
      ['policy.walnut_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['walnut_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: walnutPolicyValue(
      context,
      ['policy.walnut_cultivated_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['walnut_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
  }
}
