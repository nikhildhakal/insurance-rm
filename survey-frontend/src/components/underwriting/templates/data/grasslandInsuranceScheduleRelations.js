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

const grasslandPolicyValue = (context, sources, prefixes, fallback = '') =>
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

export function buildGrasslandInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    grasslandInsuranceType: bracketedNepaliValue(
      grasslandPolicyValue(
        context,
        ['policy.type_of_grassland_insurance', 'policy.type_of_insurance'],
        ['type_of_grassland_insurance', 'type_of_insurance'],
      ),
    ),
    grasslandVariety: grasslandPolicyValue(
      context,
      ['policy.grassland_variety', 'policy.type_of_grass', 'policy.crop_variety'],
      ['grassland_variety', 'type_of_grass', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    grasslandLocation: grasslandPolicyValue(
      context,
      [
        'policy.location_of_grassland',
        'policy.location_of_grassland_farm',
        'policy.location_of_farm',
      ],
      ['location_of_grassland', 'location_of_grassland_farm', 'location_of_farm'],
      base.fruitsLocation,
    ),
    grasslandProvince: grasslandPolicyValue(
      context,
      ['policy.grassland_province', 'policy.grassland_zone'],
      ['grassland_province', 'grassland_zone'],
      base.fruitsProvince,
    ),
    grasslandDistrict: grasslandPolicyValue(
      context,
      ['policy.grassland_district'],
      ['grassland_district'],
      base.fruitsDistrict,
    ),
    grasslandMunicipality: grasslandPolicyValue(
      context,
      ['policy.grassland_municipality', 'policy.grassland_vdc'],
      ['grassland_municipality', 'grassland_vdc'],
      base.fruitsMunicipality,
    ),
    grasslandWardNumber: grasslandPolicyValue(
      context,
      ['policy.grassland_ward_no'],
      ['grassland_ward_no', 'grassland_ward_number'],
      base.fruitsWardNumber,
    ),
    grasslandTole: grasslandPolicyValue(
      context,
      ['policy.grassland_tole'],
      ['grassland_tole'],
      base.fruitsTole,
    ),
    grasslandKittaNumber: grasslandPolicyValue(
      context,
      ['policy.grassland_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['grassland_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: grasslandPolicyValue(
      context,
      ['policy.grassland_area', 'policy.total_cultivated_area', 'policy.total_area'],
      ['grassland_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
  }
}
