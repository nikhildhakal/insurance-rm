import { buildCattleInsuranceScheduleData } from '@/components/underwriting/templates/data/cattleInsuranceScheduleRelations'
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

const calculationRows = (context) => {
  if (Array.isArray(context?.calculationData)) return context.calculationData
  if (Array.isArray(context?.riskPremium)) return context.riskPremium
  return []
}

const calculationAmount = (context, labels) => {
  const candidates = labels.map((label) => String(label).toLowerCase())
  const row = [...calculationRows(context)].reverse().find((item) => {
    if (item?.row_type && item.row_type !== 'field') return false
    const label = String(item?.risk_description || item?.description || '').toLowerCase()
    return candidates.some((candidate) => label.includes(candidate))
  })
  return row?.premium_amount ?? row?.amount ?? row?.value ?? ''
}

const finiteAmount = (value) => {
  if (value === '' || value === null || value === undefined) return null
  const amount = numericValue(value)
  return Number.isFinite(amount) ? amount : null
}

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  return formatNepaliAmount(value)
}

const resolveGoatLocation = (context, fallback) =>
  firstPolicyValue(
    context,
    ['policy.location_of_goat_shed', 'policy.location_of_shed', 'policy.location_of_livestock'],
    ['location_of_goat_shed_', 'location_of_shed_', 'location_of_livestock_'],
  ) || fallback

const resolveAccidentPremium = (context) => {
  const direct = firstPolicyValue(
    context,
    [
      'calculations.accident_premium',
      'calculations.accident_insurance_premium',
      'calculations.personal_accident_premium',
      'policy.accident_premium',
      'policy.accident_insurance_premium',
    ],
    ['accident_premium_', 'accident_insurance_premium_', 'personal_accident_premium_'],
  )
  return direct !== ''
    ? direct
    : calculationAmount(context, [
        'accident insurance premium',
        'personal accident premium',
        'accident premium',
        'दुर्घटना बीमा',
      ])
}

const calculatedPremiumValues = (context, base) => {
  const afterSubsidy = finiteAmount(base.premiumAfterSubsidy)
  const stampDuty = finiteAmount(base.stampDuty)
  const accidentPremium = resolveAccidentPremium(context)
  const accidentAmount = finiteAmount(accidentPremium)

  const storedBeforeAccident = firstPolicyValue(
    context,
    [
      'calculations.premium_before_accident_cover',
      'calculations.payable_before_accident_premium',
      'policy.premium_before_accident_cover',
    ],
    ['premium_before_accident_cover_', 'payable_before_accident_premium_'],
  )
  const payableBeforeAccident =
    finiteAmount(storedBeforeAccident) ??
    (afterSubsidy !== null ? afterSubsidy + (stampDuty ?? 0) : null)

  const storedTotal = firstValue(context, [
    'calculations.grand_total',
    'calculations.total_premium',
    'policy.total_payable_premium',
    'policy.grand_total',
  ])
  const totalPayablePremium =
    finiteAmount(storedTotal) ??
    (payableBeforeAccident !== null ? payableBeforeAccident + (accidentAmount ?? 0) : null)

  return {
    accidentPremium: formatAmount(accidentPremium),
    payableBeforeAccident: formatAmount(payableBeforeAccident),
    totalPayablePremium: formatAmount(totalPayablePremium),
  }
}

export function buildGoatInsuranceScheduleData(context) {
  const base = buildCattleInsuranceScheduleData(context)
  const premium = calculatedPremiumValues(context, base)

  return {
    ...base,
    proposerName:
      firstPolicyValue(
        context,
        [
          'proposerClient.kyc_detail.name_np',
          'proposerClient.kyc_detail.name_en',
          'policy.proposer_name',
          'client.kyc_detail.name_np',
          'client.kyc_detail.name_en',
          'client.c_name',
        ],
        ['proposer_name_', 'name_of_proposer_'],
      ) || base.ownerName,
    ownerAddress:
      firstValue(context, [
        'client.permanentAddressNp',
        'client.permanent_address_np',
        'client.permanentAddress',
        'client.c_address',
      ]) || base.ownerAddress,
    occupation: firstPolicyValue(
      context,
      [
        'policy.occupation',
        'client.kyc_detail.occupation.value_np',
        'client.kyc_detail.occupation.value_en',
      ],
      ['occupation_', 'profession_'],
    ),
    email: firstPolicyValue(
      context,
      ['policy.email', 'client.kyc_detail.email', 'client.c_email'],
      ['email_', 'email_address_'],
    ),
    goatLocation: resolveGoatLocation(context, base.cattleLocation),
    goatProvince: base.cattleZone,
    goatDistrict: base.cattleDistrict,
    goatMunicipality: base.cattleMunicipality,
    goatWardNumber: base.cattleWardNumber,
    goatTole: base.cattleTole,
    goatKittaNumber: firstPolicyValue(
      context,
      ['policy.kitta_no', 'policy.goat_kitta_no', 'policy.plot_number'],
      ['kitta_no_', 'goat_kitta_no_', 'plot_number_'],
    ),
    totalGoatCount:
      firstPolicyValue(
        context,
        ['policy.total_goat_count', 'policy.total_goats', 'policy.number_of_goats'],
        [
          'total_numbers_of_goat_',
          'total_number_of_goats_',
          'total_goat_count_',
          'number_of_goats_',
        ],
      ) || base.totalCattleCount,
    beneficiaryName: firstPolicyValue(
      context,
      ['policy.nominee_name', 'policy.beneficiary_name'],
      ['nominee_', 'nominee_name_', 'beneficiary_name_', 'name_of_nominee_', 'name_of_beneficiary_'],
    ),
    beneficiaryRelationship: firstPolicyValue(
      context,
      ['policy.nominee_relationship', 'policy.beneficiary_relationship'],
      [
        'relation_of_nominee_',
        'nominee_relationship_',
        'beneficiary_relationship_',
        'relationship_with_nominee_',
        'relation_with_insured_',
      ],
    ),
    beneficiaryFatherName: firstPolicyValue(
      context,
      ['policy.nominee_father_name', 'policy.beneficiary_father_name'],
      [
        'fathers_name_of_nominee_',
        'nominee_father_name_',
        'beneficiary_father_name_',
        'father_name_of_nominee_',
      ],
    ),
    beneficiaryMotherName: firstPolicyValue(
      context,
      ['policy.nominee_mother_name', 'policy.beneficiary_mother_name'],
      [
        'mothers_name_of_nominee_',
        'nominee_mother_name_',
        'beneficiary_mother_name_',
        'mother_name_of_nominee_',
      ],
    ),
    beneficiaryContactNumber: firstPolicyValue(
      context,
      ['policy.nominee_contact_number', 'policy.beneficiary_contact_number'],
      [
        'contact_no_of_nominee_',
        'nominee_contact_number_',
        'beneficiary_contact_number_',
        'nominee_phone_number_',
      ],
    ),
    beneficiaryCitizenshipNumber: firstPolicyValue(
      context,
      ['policy.nominee_citizenship_number', 'policy.beneficiary_citizenship_number'],
      [
        'citizenship_no_of_nominee_',
        'nominee_citizenship_number_',
        'beneficiary_citizenship_number_',
      ],
    ),
    beneficiaryBasis: firstPolicyValue(
      context,
      ['policy.nominee_basis', 'policy.beneficiary_basis'],
      ['nominee_basis_', 'beneficiary_basis_', 'identity_basis_'],
    ),
    institutionName:
      firstPolicyValue(
        context,
        ['policy.bank_finance', 'policy.account_insured', 'policy.financing_institution_name'],
        ['bank_finance_', 'account_insured_', 'financing_institution_name_'],
      ) || base.institutionName,
    institutionAddress:
      firstPolicyValue(
        context,
        [
          'policy.bank_finance_address',
          'policy.account_insured_address',
          'policy.financing_institution_address',
        ],
        ['bank_finance_address_', 'account_insured_address_', 'financing_institution_address_'],
      ) || base.institutionAddress,
    institutionPhone:
      firstPolicyValue(
        context,
        ['policy.bank_finance_phone', 'policy.financing_institution_phone'],
        ['bank_finance_phone_', 'financing_institution_phone_'],
      ) || base.institutionPhone,
    ...premium,
  }
}
