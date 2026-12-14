import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { useDistricts } from '@/composables/useDistricts'
import { formatNepaliAmount, numericValue } from '@/lib/nepaliNumbers'
import {
  resolveScheduleAgentCode,
  resolveScheduleAgentName,
} from '@/components/underwriting/templates/data/agentScheduleIdentity'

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
  const matches = Object.entries(policy).filter(
    ([key, value]) =>
      key.startsWith(prefix) && value !== undefined && value !== null && value !== '',
  )
  const generatedPrefix = prefix.endsWith('_') ? prefix : `${prefix}_`
  const directMatch = matches.find(
    ([key]) => key.startsWith(generatedPrefix) && /^\d+$/.test(key.slice(generatedPrefix.length)),
  )
  return (
    directMatch?.[1] ?? matches.sort(([left], [right]) => left.length - right.length)[0]?.[1] ?? ''
  )
}

const firstPolicyValue = (context, sources, prefixes = []) => {
  const direct = firstValue(context, sources)
  if (direct !== '') return direct

  for (const prefix of prefixes) {
    const value = findPrefixedPolicyValue(context, prefix)
    if (value !== '') return value
  }
  return ''
}

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  return formatNepaliAmount(value)
}

const formatTime = (value) => {
  if (value === '' || value === null || value === undefined) return ''

  const text = String(value).trim()
  const match = text.match(/^(\d{1,2}):(\d{2})(?::\d{2}(?:\.\d+)?)?\s*(AM|PM)?$/i)
  if (!match) return value

  let hour = Number(match[1])
  const minute = match[2]
  const existingPeriod = match[3]?.toUpperCase()
  if (existingPeriod) return hour >= 1 && hour <= 12 ? `${hour}:${minute} ${existingPeriod}` : value
  if (hour < 0 || hour > 23) return value

  const period = hour >= 12 ? 'PM' : 'AM'
  hour = hour % 12 || 12
  return `${hour}:${minute} ${period}`
}

const { provinces } = useDistricts()

const resolveProvinceName = (provinceId) => {
  const key = String(provinceId ?? '').trim()
  if (!key) return ''
  const province = provinces.find((item) => String(item.value) === key)
  return province?.label_np || province?.label || key
}

const calculationRows = (context) => {
  if (Array.isArray(context?.calculationData) && context.calculationData.length) {
    return context.calculationData
  }
  if (Array.isArray(context?.riskPremium)) return context.riskPremium
  return []
}

const calculationAmount = (context, labels) => {
  const normalizedLabels = labels.map((label) => String(label).toLowerCase())
  const row = [...calculationRows(context)].reverse().find((item) => {
    if (item?.row_type && item.row_type !== 'field') return false
    const label = String(item?.risk_description || item?.description || '').toLowerCase()
    return normalizedLabels.some((candidate) => label.includes(candidate))
  })

  return row?.premium_amount ?? row?.amount ?? row?.value ?? ''
}

const finiteAmount = (value) => {
  if (value === '' || value === null || value === undefined) return null
  const amount = numericValue(value)
  return Number.isFinite(amount) ? amount : null
}

const amountFrom = (context, sources, prefixes, labels) => {
  const value = firstPolicyValue(context, sources, prefixes)
  return value !== '' ? value : calculationAmount(context, labels)
}

const DEFAULT_STAMP_DUTY = 20

const resolvePremiumValues = (context) => {
  const totalSumInsured = amountFrom(
    context,
    ['calculations.total_sum_insured', 'policy.sum_insured', 'policy.total_sum_insured'],
    ['total_sum_insured_'],
    ['total sum insured', 'sum insured'],
  )
  const grossPremium = amountFrom(
    context,
    ['calculations.gross_premium', 'calculations.net_premium', 'policy.gross_premium'],
    ['gross_premium_', 'total_premium_'],
    ['gross premium', 'total premium', 'premium'],
  )
  const discountRate = firstPolicyValue(
    context,
    ['calculations.discount_rate', 'policy.discount_rate'],
    ['discount_rate_', 'discount_percentage_'],
  )
  const storedDiscount = amountFrom(
    context,
    ['calculations.discount_amount', 'policy.discount_amount'],
    ['discount_amount_'],
    ['discount'],
  )
  const gross = finiteAmount(grossPremium)
  const discountRateAmount = finiteAmount(discountRate)
  const discountAmount =
    finiteAmount(storedDiscount) ??
    (gross !== null && discountRateAmount !== null ? (gross * discountRateAmount) / 100 : null)
  const storedAfterDiscount = amountFrom(
    context,
    ['calculations.premium_after_discount', 'policy.premium_after_discount'],
    ['premium_after_discount_'],
    ['premium after discount', 'net premium', 'sub total', 'subtotal'],
  )
  const premiumAfterDiscount =
    finiteAmount(storedAfterDiscount) ?? (gross !== null ? gross - (discountAmount ?? 0) : null)
  const subsidyRate = firstPolicyValue(
    context,
    ['calculations.subsidy_rate', 'policy.subsidy_rate'],
    ['subsidy_rate_', 'subsidy_percentage_', 'grant_percentage_'],
  )
  const storedSubsidy = amountFrom(
    context,
    ['calculations.subsidy_amount', 'policy.subsidy_amount'],
    ['subsidy_amount_', 'grant_amount_'],
    ['subsidy', 'grant', 'अनुदान'],
  )
  const subsidyRateAmount = finiteAmount(subsidyRate)
  const subsidyAmount =
    finiteAmount(storedSubsidy) ??
    (premiumAfterDiscount !== null && subsidyRateAmount !== null
      ? (premiumAfterDiscount * subsidyRateAmount) / 100
      : null)
  const storedAfterSubsidy = amountFrom(
    context,
    ['calculations.premium_after_subsidy', 'policy.premium_after_subsidy'],
    ['premium_after_subsidy_', 'payable_after_subsidy_'],
    ['premium after subsidy', 'after subsidy'],
  )
  const premiumAfterSubsidy =
    finiteAmount(storedAfterSubsidy) ??
    (premiumAfterDiscount !== null ? premiumAfterDiscount - (subsidyAmount ?? 0) : null)
  const stampDuty =
    finiteAmount(
      firstValue(context, ['calculations.stamp_duty', 'policy.stamp_duty', 'policy.ticket_fee']),
    ) ?? DEFAULT_STAMP_DUTY
  const storedPayable = firstValue(context, [
    'calculations.total_premium',
    'calculations.grand_total',
    'policy.total_payable_premium',
    'policy.grand_total',
  ])
  const totalPayablePremium =
    finiteAmount(storedPayable) ??
    (premiumAfterSubsidy !== null ? premiumAfterSubsidy + stampDuty : null)

  return {
    totalSumInsured,
    grossPremium,
    discountRate,
    discountAmount,
    premiumAfterDiscount,
    subsidyRate,
    subsidyAmount,
    premiumAfterSubsidy,
    stampDuty,
    totalPayablePremium,
  }
}

export const cattleInsuranceScheduleRelations = [
  {
    target: 'ownerName',
    sources: [
      'proposerClient.kyc_detail.name_np',
      'proposerClient.kyc_detail.name_en',
      'client.kyc_detail.name_np',
      'policy.name_np',
      'client.kyc_detail.name',
      'client.c_name',
      'clientName',
    ],
  },
  {
    target: 'citizenshipNumber',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['client.citizenship_no', 'client.kyc_detail.citizenship_no'],
        ['citizenship_number_', 'citizenship_no_'],
      ),
  },
  {
    target: 'ownerAddress',
    sources: [
      'client.permanentAddressNp',
      'client.permanent_address_np',
      'client.permanentAddress',
      'client.c_address',
    ],
  },
  {
    target: 'ownerProvince',
    resolve: (context) =>
      resolveProvinceName(
        firstPolicyValue(context, ['client.kyc_detail.province_id'], ['province_']),
      ),
  },
  {
    target: 'ownerDistrict',
    resolve: (context) =>
      firstPolicyValue(context, ['client.kyc_detail.district.nepali_name'], ['district_']),
  },
  {
    target: 'ownerMunicipality',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.municipality', 'client.kyc_detail.local_level.nepali_name'],
        ['municipality_', 'vdc_'],
      ),
  },
  {
    target: 'ownerWardNumber',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.ward_no', 'client.kyc_detail.ward_no'],
        ['ward_no_', 'ward_number_'],
      ),
  },
  {
    target: 'ownerTole',
    resolve: (context) =>
      firstPolicyValue(context, ['policy.tole', 'client.kyc_detail.tole'], ['tole_']),
  },
  {
    target: 'ownerPhone',
    sources: [
      'policy.phone_no',
      'policy.mobile_number',
      'client.kyc_detail.phone_no',
      'client.c_phone',
    ],
  },
  { target: 'periodFrom', sources: ['policy.policy_period_from', 'policy.risk_start_date'] },
  { target: 'periodTo', sources: ['policy.policy_period_to', 'policy.risk_end_date'] },
  {
    target: 'cattleLocation',
    resolve: (context) =>
      firstPolicyValue(
        context,
        [
          'policy.location_of_shed',
          'policy.location_of_livestock',
          'policy.cattle_location',
          'policy.risk_location',
        ],
        ['location_of_shed_', 'location_of_livestock_', 'cattle_location_', 'risk_location_'],
      ),
  },
  {
    target: 'cattleZone',
    resolve: (context) =>
      firstPolicyValue(context, ['policy.cattle_zone'], ['cattle_zone_', 'risk_zone_']),
  },
  {
    target: 'cattleDistrict',
    resolve: (context) =>
      firstPolicyValue(context, ['policy.cattle_district'], ['cattle_district_', 'risk_district_']),
  },
  {
    target: 'cattleMunicipality',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.cattle_municipality', 'policy.cattle_vdc'],
        ['cattle_municipality_', 'cattle_vdc_', 'risk_municipality_'],
      ),
  },
  {
    target: 'cattleWardNumber',
    resolve: (context) =>
      firstPolicyValue(context, ['policy.cattle_ward_no'], ['cattle_ward_no_', 'risk_ward_no_']),
  },
  {
    target: 'cattleTole',
    resolve: (context) =>
      firstPolicyValue(context, ['policy.cattle_tole'], ['cattle_tole_', 'risk_tole_']),
  },
  {
    target: 'totalArea',
    resolve: (context) => firstPolicyValue(context, ['policy.total_area'], ['total_area_']),
  },
  {
    target: 'beneficiaryName',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.nominee_name', 'policy.beneficiary_name'],
        [
          'nominee_',
          'nominee_name_',
          'beneficiary_name_',
          'name_of_nominee_',
          'name_of_beneficiary_',
        ],
      ),
  },
  {
    target: 'beneficiaryRelationship',
    resolve: (context) =>
      firstPolicyValue(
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
  },
  {
    target: 'beneficiaryFatherName',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.nominee_father_name', 'policy.beneficiary_father_name'],
        [
          'fathers_name_of_nominee_',
          'nominee_father_name_',
          'beneficiary_father_name_',
          'father_name_of_nominee_',
        ],
      ),
  },
  {
    target: 'beneficiaryMotherName',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.nominee_mother_name', 'policy.beneficiary_mother_name'],
        [
          'mothers_name_of_nominee_',
          'nominee_mother_name_',
          'beneficiary_mother_name_',
          'mother_name_of_nominee_',
        ],
      ),
  },
  {
    target: 'beneficiaryContactNumber',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.nominee_contact_number', 'policy.beneficiary_contact_number'],
        [
          'contact_no_of_nominee_',
          'nominee_contact_number_',
          'beneficiary_contact_number_',
          'nominee_phone_number_',
        ],
      ),
  },
  {
    target: 'beneficiaryCitizenshipNumber',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.nominee_citizenship_number', 'policy.beneficiary_citizenship_number'],
        [
          'citizenship_no_of_nominee_',
          'nominee_citizenship_number_',
          'beneficiary_citizenship_number_',
        ],
      ),
  },
  {
    target: 'institutionName',
    sources: ['policy.bank_finance', 'policy.account_insured', 'policy.financing_institution_name'],
  },
  {
    target: 'institutionAddress',
    sources: [
      'policy.bank_finance_address',
      'policy.account_insured_address',
      'policy.financing_institution_address',
    ],
  },
  { target: 'institutionPhone', sources: ['policy.bank_finance_phone'] },
  { target: 'policyNumber', sources: ['policy.policy_number', 'policy.policy_no'] },
  {
    target: 'agentName',
    resolve: (context) => resolveScheduleAgentName(context, 'np'),
  },
  {
    target: 'agentCode',
    resolve: (context) => resolveScheduleAgentCode(context),
  },
  { target: 'issuePlace', sources: ['policy.branch_name_nepali', 'policy.branch_name_np', 'policy.issue_place'] },
  { target: 'issueDate', sources: ['policy.issue_date_ad', 'policy.issue_date'] },
  { target: 'issueTime', sources: ['policy.issue_time'], format: formatTime },
  { target: 'receiptNumber', sources: ['policy.receipt_number', 'policy.cash_receipt_number'] },
  { target: 'receiptDate', sources: ['policy.receipt_date', 'policy.cash_receipt_date'] },
  {
    target: 'receiptTime',
    sources: ['policy.receipt_time', 'policy.cash_receipt_time'],
    format: formatTime,
  },
  {
    target: 'totalCattleCount',
    resolve: (context) =>
      firstPolicyValue(
        context,
        ['policy.total_cattle_count', 'policy.total_livestock_count', 'policy.number_of_cattle'],
        [
          'total_numbers_of_cattle_',
          'total_number_of_cattle_',
          'total_no_of_cattle_',
          'number_of_cattle_',
        ],
      ),
  },
  { target: 'totalSumInsured', format: formatAmount },
  { target: 'grossPremium', format: formatAmount },
  { target: 'discountRate' },
  { target: 'discountAmount', format: formatAmount },
  { target: 'premiumAfterDiscount', format: formatAmount },
  { target: 'subsidyRate' },
  { target: 'subsidyAmount', format: formatAmount },
  { target: 'premiumAfterSubsidy', format: formatAmount },
  { target: 'stampDuty', format: formatAmount },
  { target: 'totalPayablePremium', format: formatAmount },
  { target: 'authorizedName', sources: ['policy.authorized_name'] },
  { target: 'authorizedDesignation', sources: ['policy.authorized_designation'] },
  { target: 'authorizedSignature', sources: ['policy.authorized_signature'] },
  {
    target: 'authorizedDate',
    sources: ['policy.authorized_date', 'policy.issue_date_ad', 'policy.issue_date'],
  },
]

const policyTableData = (context) => {
  const tableFields = Array.isArray(context?.productionFields)
    ? context.productionFields
    : Array.isArray(context?.product?.policy_form_fields)
      ? context.product.policy_form_fields
      : []
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}

  return {
    tableFields,
    tableRows: Object.fromEntries(
      tableFields
        .filter((field) => field?.control === 'table' && field?.value)
        .map((field) => [
          field.value,
          Array.isArray(policy[field.value])
            ? policy[field.value]
            : Array.isArray(field.default_rows)
              ? field.default_rows
              : [],
        ]),
    ),
  }
}

const calculationPremiumData = (context, scheduleData) => {
  const rows = calculationRows(context)
  const finalPremium = [...rows]
    .reverse()
    .map((row) => finiteAmount(row?.premium_amount ?? row?.amount ?? row?.value))
    .find((amount) => amount !== null)
  const stampDuty =
    finiteAmount(
      firstValue(context, ['calculations.stamp_duty', 'policy.stamp_duty', 'policy.ticket_fee']),
    ) ??
    finiteAmount(scheduleData.stampDuty) ??
    DEFAULT_STAMP_DUTY
  const vatRate =
    finiteAmount(firstValue(context, ['calculations.vat_rate', 'policy.vat_rate'])) ?? 13
  const vatAmount =
    finiteAmount(firstValue(context, ['calculations.vat_amount', 'policy.vat_amount'])) ??
    (finalPremium !== undefined ? (finalPremium * vatRate) / 100 : null)
  const totalPremium =
    finalPremium !== undefined
      ? finalPremium + stampDuty + (vatAmount ?? 0)
      : finiteAmount(scheduleData.totalPayablePremium)

  return {
    premiumCalculationRows: rows,
    premiumBeforeTax: formatAmount(finalPremium),
    stampDuty: formatAmount(stampDuty),
    vatRate,
    vatAmount: formatAmount(vatAmount),
    totalPremium: formatAmount(totalPremium),
  }
}

export function buildCattleInsuranceScheduleData(context) {
  const premiumValues = resolvePremiumValues(context)

  const scheduleData = cattleInsuranceScheduleRelations.reduce((data, relation) => {
    let value = premiumValues[relation.target]
    if (value === undefined) {
      value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    }
    if (value !== '' && value !== null && value !== undefined) {
      value = formatRelationValue(relation, value, context, 'np')
    }
    data[relation.target] = value ?? ''
    return data
  }, {})

  return {
    ...scheduleData,
    ...calculationPremiumData(context, scheduleData),
    ...policyTableData(context),
  }
}
