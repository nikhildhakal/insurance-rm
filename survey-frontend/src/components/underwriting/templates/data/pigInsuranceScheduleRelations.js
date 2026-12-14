import { buildGoatInsuranceScheduleData } from '@/components/underwriting/templates/data/goatInsuranceScheduleRelations'
import { formatNepaliAmount } from '@/lib/nepaliNumbers'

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

const isNumericAmount = (value) =>
  typeof value === 'number' || /^[\s\d०-९,.-]+$/.test(String(value ?? ''))

const resolveInputTotalSumInsured = (context) => {
  const explicit = firstValue(context, ['policy.total_sum_insured'])
  if (explicit !== '' && isNumericAmount(explicit)) return explicit

  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const matches = Object.entries(policy)
    .filter(
      ([key, value]) =>
        /^total_sum_insured_\d+$/.test(key) && isNumericAmount(value) && value !== '',
    )
    .sort(([left], [right]) => left.localeCompare(right, undefined, { numeric: true }))

  return matches.at(-1)?.[1] ?? ''
}

export function buildPigInsuranceScheduleData(context) {
  const base = buildGoatInsuranceScheduleData(context)
  const inputTotalSumInsured = resolveInputTotalSumInsured(context)

  return {
    ...base,
    totalSumInsured:
      inputTotalSumInsured !== '' ? formatNepaliAmount(inputTotalSumInsured) : base.totalSumInsured,
    pigLocation:
      firstPolicyValue(
        context,
        ['policy.location_of_shed_cage', 'policy.location_of_pig_farm'],
        [
          'location_of_shed_cage_',
          'location_of_pig_shed_',
          'location_of_pig_cage_',
          'location_of_pig_farm_',
        ],
      ) || base.goatLocation,
    pigProvince:
      firstPolicyValue(
        context,
        ['policy.pig_zone', 'policy.pig_province', 'policy.zone'],
        ['pig_zone_', 'pig_province_', 'zone_', 'province_'],
      ) || base.goatProvince,
    pigDistrict:
      firstPolicyValue(
        context,
        ['policy.pig_district', 'policy.district'],
        ['pig_district_', 'district_'],
      ) || base.goatDistrict,
    pigMunicipality:
      firstPolicyValue(
        context,
        ['policy.pig_municipality', 'policy.pig_vdc', 'policy.municipality'],
        ['pig_municipality_', 'pig_vdc_', 'municipality_', 'vdc_'],
      ) || base.goatMunicipality,
    pigWardNumber:
      firstPolicyValue(
        context,
        ['policy.pig_ward_no', 'policy.ward_no'],
        ['pig_ward_no_', 'ward_no_', 'ward_number_'],
      ) || base.goatWardNumber,
    pigTole:
      firstPolicyValue(context, ['policy.pig_tole', 'policy.tole'], ['pig_tole_', 'tole_']) ||
      base.goatTole,
    totalPigCount: firstPolicyValue(
      context,
      ['policy.total_pig_count', 'policy.total_pigs'],
      [
        'total_number_of_pigs_',
        'total_numbers_of_pig_',
        'total_numbers_of_pigs_',
        'total_number_of_pig_',
      ],
    ),
  }
}
