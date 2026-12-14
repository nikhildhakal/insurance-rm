import { buildGoatInsuranceScheduleData } from '@/components/underwriting/templates/data/goatInsuranceScheduleRelations'
import { formatNepaliAmount, numericValue } from '@/lib/nepaliNumbers'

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

const calculationRows = (context) =>
  Array.isArray(context?.calculationData) ? context.calculationData : []

const calculationLabel = (row) =>
  String(row?.risk_description || row?.description || row?.label || '').trim().toLowerCase()

const calculationRowFor = (context, labels) => {
  const candidates = labels.map((label) => label.toLowerCase())
  return [...calculationRows(context)].reverse().find((row) =>
    (!row?.row_type || row.row_type === 'field') &&
    candidates.some((label) => calculationLabel(row).includes(label)),
  )
}

const rowAmount = (row) => row?.premium_amount ?? row?.amount ?? row?.value ?? null
const rowRate = (row) => row?.rate ?? row?.rate_value ?? null
const finiteAmount = (value) => {
  if (value === '' || value === null || value === undefined) return null
  const amount = numericValue(value)
  return Number.isFinite(amount) ? amount : null
}
const displayAmount = (value) =>
  value === null || value === undefined ? '' : formatNepaliAmount(value)

const bananaPremiumValues = (context, base) => {
  const basicPremiumRow = calculationRowFor(context, ['basic premium'])
  const directDiscountRow = calculationRowFor(context, ['direct discount'])
  const subsidyRow = calculationRowFor(context, ['government subsidy', 'subsidy'])
  const accidentRow = calculationRowFor(context, ['personal accident risk', 'accident risk'])

  const grossPremium = finiteAmount(rowAmount(basicPremiumRow)) ?? finiteAmount(base.grossPremium)
  const discountAmount =
    finiteAmount(rowAmount(directDiscountRow)) === null
      ? finiteAmount(base.discountAmount)
      : Math.abs(finiteAmount(rowAmount(directDiscountRow)))
  const premiumAfterDiscount =
    grossPremium === null ? finiteAmount(base.premiumAfterDiscount) : grossPremium - (discountAmount ?? 0)
  const subsidyAmount =
    finiteAmount(rowAmount(subsidyRow)) === null
      ? finiteAmount(base.subsidyAmount)
      : Math.abs(finiteAmount(rowAmount(subsidyRow)))
  const premiumAfterSubsidy =
    premiumAfterDiscount === null
      ? finiteAmount(base.premiumAfterSubsidy)
      : premiumAfterDiscount - (subsidyAmount ?? 0)
  const stampDuty = finiteAmount(base.stampDuty)
  const payableBeforeAccident =
    premiumAfterSubsidy === null ? null : premiumAfterSubsidy + (stampDuty ?? 0)
  const accidentPremium = finiteAmount(rowAmount(accidentRow))
  const totalPayablePremium =
    payableBeforeAccident === null ? null : payableBeforeAccident + (accidentPremium ?? 0)

  return {
    grossPremium: displayAmount(grossPremium),
    discountRate: rowRate(directDiscountRow) ?? base.discountRate,
    discountAmount: displayAmount(discountAmount),
    premiumAfterDiscount: displayAmount(premiumAfterDiscount),
    subsidyRate: rowRate(subsidyRow) ?? base.subsidyRate,
    subsidyAmount: displayAmount(subsidyAmount),
    premiumAfterSubsidy: displayAmount(premiumAfterSubsidy),
    stampDuty: base.stampDuty,
    payableBeforeAccident: displayAmount(payableBeforeAccident),
    accidentPremium: displayAmount(accidentPremium),
    totalPayablePremium: displayAmount(totalPayablePremium),
  }
}

export function buildBananaInsuranceScheduleData(context) {
  const base = buildGoatInsuranceScheduleData(context)
  const premiums = bananaPremiumValues(context, base)

  return {
    ...base,
    ...premiums,
    bananaVariety: firstPolicyValue(
      context,
      ['policy.banana_variety', 'policy.variety_of_banana', 'policy.crop_variety'],
      ['banana_variety_', 'variety_of_banana_', 'crop_variety_', 'variety_'],
    ),
    bananaLocation: firstPolicyValue(
      context,
      [
        'policy.location_of_farm_garden',
        'policy.location_of_farm',
        'policy.location_of_banana_farm',
        'policy.location_of_banana_cultivation',
        'policy.banana_farm_location',
        'policy.risk_location',
      ],
      [
        'location_of_farm_garden_',
        'location_of_farm_',
        'location_of_banana_farm_',
        'location_of_banana_cultivation_',
        'banana_farm_location_',
        'risk_location_',
      ],
    ),
    bananaProvince: firstPolicyValue(
      context,
      ['policy.banana_zone', 'policy.banana_province', 'policy.zone'],
      ['banana_zone_', 'banana_province_', 'zone_', 'province_'],
    ),
    bananaDistrict: firstPolicyValue(
      context,
      ['policy.banana_district', 'policy.district'],
      ['banana_district_', 'district_'],
    ),
    bananaMunicipality: firstPolicyValue(
      context,
      ['policy.banana_municipality', 'policy.banana_vdc', 'policy.municipality'],
      ['banana_municipality_', 'banana_vdc_', 'municipality_', 'vdc_'],
    ),
    bananaWardNumber: firstPolicyValue(
      context,
      ['policy.banana_ward_no', 'policy.ward_no'],
      ['banana_ward_no_', 'ward_no_', 'ward_number_'],
    ),
    bananaTole: firstPolicyValue(
      context,
      ['policy.banana_tole', 'policy.tole'],
      ['banana_tole_', 'tole_'],
    ),
    bananaKittaNumber: firstPolicyValue(
      context,
      ['policy.kitta_no', 'policy.banana_kitta_no', 'policy.plot_number'],
      ['kitta_no_', 'banana_kitta_no_', 'plot_number_'],
    ),
    cultivatedArea: firstPolicyValue(
      context,
      [
        'policy.total_area',
        'policy.total_cultivated_area',
        'policy.area_of_banana_cultivation',
        'policy.banana_cultivated_area',
        'policy.cultivated_area',
      ],
      [
        'total_area_',
        'total_cultivated_area_',
        'area_of_banana_cultivation_',
        'banana_cultivated_area_',
        'cultivated_area_',
      ],
    ),
    insuredAreaDescription: firstPolicyValue(
      context,
      ['policy.insured_area_description', 'policy.banana_insured_area'],
      ['insured_area_description_', 'banana_insured_area_'],
    ),
  }
}
