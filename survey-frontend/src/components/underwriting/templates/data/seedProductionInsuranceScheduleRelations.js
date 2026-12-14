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

export function buildSeedProductionInsuranceScheduleData(context) {
  const base = buildBananaInsuranceScheduleData(context)

  return {
    ...base,
    seedCropName: firstPolicyValue(
      context,
      ['policy.seed_crop_name', 'policy.name_of_seed_crop', 'policy.crop_name'],
      ['seed_crop_name_', 'name_of_seed_crop_', 'crop_name_', 'name_of_crop_'],
    ),
    seedLocation:
      firstPolicyValue(
        context,
        [
          'policy.location_of_seed_farm',
          'policy.location_of_seed_production',
          'policy.location_of_farm_garden',
          'policy.location_of_farm',
        ],
        [
          'location_of_farm_garden_',
          'location_of_seed_farm_',
          'location_of_seed_production_',
          'location_of_farm_',
        ],
      ) || base.bananaLocation,
    seedProvince:
      firstPolicyValue(
        context,
        ['policy.seed_zone', 'policy.seed_province', 'policy.zone'],
        ['seed_zone_', 'seed_province_', 'zone_', 'province_'],
      ) || base.bananaProvince,
    seedDistrict:
      firstPolicyValue(
        context,
        ['policy.seed_district', 'policy.district'],
        ['seed_district_', 'district_'],
      ) || base.bananaDistrict,
    seedMunicipality:
      firstPolicyValue(
        context,
        ['policy.seed_municipality', 'policy.seed_vdc', 'policy.municipality'],
        ['seed_municipality_', 'seed_vdc_', 'municipality_', 'vdc_'],
      ) || base.bananaMunicipality,
    seedWardNumber:
      firstPolicyValue(
        context,
        ['policy.seed_ward_no', 'policy.ward_no'],
        ['seed_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.bananaWardNumber,
    seedTole:
      firstPolicyValue(
        context,
        ['policy.seed_tole', 'policy.tole'],
        ['seed_tole_', 'tole_'],
      ) || base.bananaTole,
    seedKittaNumber:
      firstPolicyValue(
        context,
        ['policy.kitta_no', 'policy.seed_kitta_no', 'policy.plot_number'],
        ['kitta_no_', 'seed_kitta_no_', 'plot_number_'],
      ) || base.bananaKittaNumber,
    cultivatedArea:
      firstPolicyValue(
        context,
        [
          'policy.total_area',
          'policy.total_cultivated_area',
          'policy.seed_production_area',
        ],
        [
          'total_area_',
          'total_cultivated_area_',
          'seed_production_area_',
        ],
      ) || base.cultivatedArea,
    seedGroupStatus: firstPolicyValue(
      context,
      [
        'policy.seed_group_status',
        'policy.seed_storage_group_status',
        'policy.seed_storage_group_institution',
        'policy.group_seed_storage_institution',
        'policy.group_or_seed_storage_institution',
      ],
      [
        'seed_group_status_',
        'seed_storage_group_status_',
        'seed_storage_group_institution_',
        'group_seed_storage_institution_',
        'group_or_seed_storage_institution_',
      ],
    ),
  }
}
