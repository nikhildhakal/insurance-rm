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

const menthaPolicyValue = (context, sources, prefixes, fallback = '') =>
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

export function buildMenthaFarmingInsuranceScheduleData(context) {
  const base = buildFruitsInsuranceScheduleData(context)

  return {
    ...base,
    insuranceType: bracketedNepaliValue(
      menthaPolicyValue(context, ['policy.type_of_insurance'], ['type_of_insurance']),
    ),
    menthaVariety: menthaPolicyValue(
      context,
      ['policy.mentha_variety', 'policy.mint_variety', 'policy.crop_variety'],
      ['mentha_variety', 'mint_variety', 'crop_variety', 'variety'],
      base.fruitsVariety,
    ),
    menthaLocation: menthaPolicyValue(
      context,
      [
        'policy.location_of_mentha_farm',
        'policy.location_of_mint_farm',
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
      ],
      [
        'location_of_mentha_farm',
        'location_of_mint_farm',
        'location_of_farm_garden',
        'location_of_farm',
      ],
      base.fruitsLocation,
    ),
    menthaProvince: menthaPolicyValue(
      context,
      ['policy.mentha_province', 'policy.mentha_zone', 'policy.mint_province'],
      ['mentha_province', 'mentha_zone', 'mint_province'],
      base.fruitsProvince,
    ),
    menthaDistrict: menthaPolicyValue(
      context,
      ['policy.mentha_district', 'policy.mint_district'],
      ['mentha_district', 'mint_district'],
      base.fruitsDistrict,
    ),
    menthaMunicipality: menthaPolicyValue(
      context,
      ['policy.mentha_municipality', 'policy.mentha_vdc', 'policy.mint_municipality'],
      ['mentha_municipality', 'mentha_vdc', 'mint_municipality'],
      base.fruitsMunicipality,
    ),
    menthaWardNumber: menthaPolicyValue(
      context,
      ['policy.mentha_ward_no', 'policy.mint_ward_no'],
      ['mentha_ward_no', 'mentha_ward_number', 'mint_ward_no'],
      base.fruitsWardNumber,
    ),
    menthaTole: menthaPolicyValue(
      context,
      ['policy.mentha_tole', 'policy.mint_tole'],
      ['mentha_tole', 'mint_tole'],
      base.fruitsTole,
    ),
    menthaKittaNumber: menthaPolicyValue(
      context,
      ['policy.mentha_kitta_no', 'policy.mint_kitta_no', 'policy.kitta_no', 'policy.plot_number'],
      ['mentha_kitta_no', 'mint_kitta_no', 'kitta_no', 'plot_number'],
      base.fruitsKittaNumber,
    ),
    cultivatedArea: menthaPolicyValue(
      context,
      [
        'policy.mentha_cultivated_area',
        'policy.mint_cultivated_area',
        'policy.total_cultivated_area',
        'policy.total_area',
      ],
      ['mentha_cultivated_area', 'mint_cultivated_area', 'total_cultivated_area', 'total_area'],
      base.cultivatedArea,
    ),
    totalPlantCount: menthaPolicyValue(
      context,
      [
        'policy.total_mentha_plant_count',
        'policy.total_mint_plant_count',
        'policy.total_number_of_mentha_plants',
      ],
      ['total_numbers_of_plants', 'total_number_of_plants', 'total_no_of_plants'],
      base.totalPlantCount,
    ),
  }
}
