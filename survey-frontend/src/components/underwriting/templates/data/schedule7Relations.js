import { ref } from 'vue'
import api from '@/lib/axios'
import { formatNepaliAmount, numericValue, toNepaliDigits } from '@/lib/nepaliNumbers'
import { formatScheduleDate } from '@/lib/dateFormats'
import {
  resolveScheduleAgentLicenseNo,
  resolveScheduleAgentMarketingCode,
  resolveScheduleAgentName,
  resolveScheduleAgentRegistrationNo,
} from './agentScheduleIdentity'
import {
  latinDigitsDeep,
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from './scheduleLanguageData'
import { formatSchedulePartyName } from './scheduleRelationFormat'

const resolveTotalAmount = (context) => lastGroupLastRowValue(context)

const resolveVatRate = (context) => {
  const vatRate = firstValue(context, ['calculations.vat_rate', 'policy.vat_rate'])
  return vatRate !== '' ? numericValue(vatRate) : 13
}

const resolveTicketFee = (context) => {
  const ticketFee = firstValue(context, ['calculations.stamp_duty'])
  return ticketFee !== '' ? numericValue(ticketFee) : 20
}

const resolveVatAmount = (context) => {
  const totalAmount = resolveTotalAmount(context)
  if (totalAmount === null || totalAmount === '') return null
  return (numericValue(totalAmount) * resolveVatRate(context)) / 100
}

// Groups calculation rows by `group_key`, preserving row order within each group.
const groupCalculationRowsByGroupKey = (rows) => {
  if (!Array.isArray(rows) || !rows.length) return []

  const order = []
  const groups = new Map()

  rows.forEach((row) => {
    if (!row || row.row_type !== 'field' || !row.group_key) return
    if (!groups.has(row.group_key)) {
      groups.set(row.group_key, [])
      order.push(row.group_key)
    }
    groups.get(row.group_key).push(row)
  })

  return order.map((groupKey) => groups.get(groupKey))
}

const calculationRowValue = (row) => {
  if (!row) return null
  if (row.premium_amount !== undefined && row.premium_amount !== null) return row.premium_amount
  if (row.rate !== undefined && row.rate !== null) return row.rate
  return null
}

const findCalculationData = (context) =>
  Array.isArray(context?.calculationData)
    ? context.calculationData
    : Array.isArray(context?.calculation_data)
      ? context.calculation_data
      : Array.isArray(context?.policy?.calculation_data)
        ? context.policy.calculation_data
        : []

const lastGroupLastRowValue = (context) => {
  const groups = groupCalculationRowsByGroupKey(findCalculationData(context))
  if (!groups.length) return null
  const lastGroup = groups[groups.length - 1]
  if (!lastGroup.length) return null
  return calculationRowValue(lastGroup[lastGroup.length - 1])
}

const lastGroupSecondLastRowValue = (context) => {
  const groups = groupCalculationRowsByGroupKey(findCalculationData(context))
  if (!groups.length) return null
  const lastGroup = groups[groups.length - 1]
  if (lastGroup.length < 2) return null
  return calculationRowValue(lastGroup[lastGroup.length - 2])
}

const lastGroupThirdLastRowValue = (context) => {
  const groups = groupCalculationRowsByGroupKey(findCalculationData(context))
  if (!groups.length) return null
  const lastGroup = groups[groups.length - 1]
  if (lastGroup.length < 2) return null
  return calculationRowValue(lastGroup[lastGroup.length - 3])
}

// Risk natures lookup (loaded from /api/admin/risk-natures).
// Used to display the `nepali_name` of a saved { risk_nature_id, property_rate_id } value.
const riskNaturesMap = ref(new Map())
const riskNaturesEnglishMap = ref(new Map())
const riskNatureRows = ref([])
let riskNaturesLoad = null

export async function loadRiskNatures() {
  if (riskNaturesMap.value.size) return
  if (riskNaturesLoad) return riskNaturesLoad
  riskNaturesLoad = (async () => {
    try {
      const { data } = await api.get('/api/admin/risk-natures')
      const rows = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
      riskNatureRows.value = rows
      riskNaturesMap.value = new Map(
        rows.map((row) => [
          String(row.id),
          String(row.nepali_name || row.nature_of_risk || '').trim(),
        ]),
      )
      riskNaturesEnglishMap.value = new Map(
        rows.map((row) => [
          String(row.id),
          String(row.nature_of_risk || row.nepali_name || '').trim(),
        ]),
      )
    } catch {
      riskNaturesMap.value = new Map()
    } finally {
      riskNaturesLoad = null
    }
  })()
  return riskNaturesLoad
}

export function getRiskNatureOptions() {
  return riskNatureRows.value.map((row) => ({
    value: row.id,
    label: row.nepali_name ? `${row.nature_of_risk} (${row.nepali_name})` : row.nature_of_risk,
  }))
}

// Property rates lookup (loaded from /api/admin/property-rates).
// Used to display the rate (`risk_signal_number`) of a saved { risk_nature_id, property_rate_id } value,
// matched against the property_rates table `id` column.
const propertyRatesMap = ref(new Map())
let propertyRatesLoad = null

export async function loadPropertyRates() {
  if (propertyRatesMap.value.size) return
  if (propertyRatesLoad) return propertyRatesLoad
  propertyRatesLoad = (async () => {
    try {
      const { data } = await api.get('/api/admin/property-rates')
      const rows = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
      propertyRatesMap.value = new Map(rows.map((row) => [String(row.id), row]))
    } catch {
      propertyRatesMap.value = new Map()
    } finally {
      propertyRatesLoad = null
    }
  })()
  return propertyRatesLoad
}

const isRiskRateObject = (value) =>
  value && typeof value === 'object' && !Array.isArray(value) && 'risk_nature_id' in value

export const riskNatureLabelFor = (riskNatureId, language = 'ne') => {
  if (riskNatureId === undefined || riskNatureId === null || riskNatureId === '') return ''
  const map = language === 'en' ? riskNaturesEnglishMap : riskNaturesMap
  return map.value.get(String(riskNatureId)) || ''
}

export const propertyRateSignalFor = (propertyRateId) => {
  if (propertyRateId === undefined || propertyRateId === null || propertyRateId === '') return ''
  const row = propertyRatesMap.value.get(String(propertyRateId))
  return row ? String(row.risk_signal_number ?? '').trim() : ''
}

export const propertyRateFor = (propertyRateId) => {
  if (propertyRateId === undefined || propertyRateId === null || propertyRateId === '') return ''
  const row = propertyRatesMap.value.get(String(propertyRateId))
  return row ? String(row.premium_rate ?? '').trim() : ''
}

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  return formatNepaliAmount(value, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const joinValues = (...values) =>
  values
    .map((value) => String(value ?? '').trim())
    .filter(Boolean)
    .join(', ')

const isAddressObject = (value) =>
  value &&
  typeof value === 'object' &&
  !Array.isArray(value) &&
  ('province_id' in value ||
    'district_id' in value ||
    'local_level_id' in value ||
    'ward_no' in value ||
    'tole' in value ||
    'house_no' in value)

const findDynamicHouseAddress = (context) => {
  for (const source of [context, context?.policy].filter(Boolean)) {
    for (const [key, value] of Object.entries(source)) {
      if (!key.startsWith('location_of_property_')) continue
      if (value !== undefined && value !== null && value !== '') return value
    }
  }

  return ''
}

const isNatureOfRiskKey = (key) => key.startsWith('nature_of_risk_') && !key.endsWith('_rate')

const findPrefixedPolicyValue = (context, prefix, resolveLabel) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  for (const [key, value] of Object.entries(policy)) {
    if (!key.startsWith(prefix)) continue
    if (prefix === 'nature_of_risk_' && !isNatureOfRiskKey(key)) continue
    if (value !== undefined && value !== null && value !== '') {
      return resolveLabel ? resolveLabel(key, value) : value
    }
  }
  return ''
}

const findPrefixedSuffixedPolicyValue = (context, prefix, suffix) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  for (const [key, value] of Object.entries(policy)) {
    if (!key.startsWith(prefix) || !key.endsWith(suffix)) continue
    if (value !== undefined && value !== null && value !== '') return value
  }

  return ''
}

const formatParenthesizedValue = (value) => {
  const text = String(value ?? '').trim()
  if (!text) return ''

  const groups = []
  let depth = 0
  let start = -1

  for (let index = 0; index < text.length; index += 1) {
    const char = text[index]

    if (char === '(') {
      if (depth === 0) start = index + 1
      depth += 1
      continue
    }

    if (char === ')' && depth > 0) {
      depth -= 1
      if (depth === 0 && start >= 0) {
        const group = text.slice(start, index).trim()
        if (group) groups.push(group)
        start = -1
      }
    }
  }

  if (groups.length > 1) return groups[1]
  if (groups.length === 1) return groups[0]
  return text
}

const resolveAddressValue = (value) => {
  if (value && typeof value === 'string') return value
  if (value && typeof value === 'object') {
    return joinValues(
      value.province_id,
      value.district_id,
      value.local_level_id,
      value.ward_no && `Ward ${value.ward_no}`,
      value.tole,
      value.house_no,
    )
  }

  return ''
}

const resolveAddress = (context) => {
  const direct = firstValue(context, ['policy.risk_location_address', 'risk_location_address'])
  const resolved = resolveAddressValue(direct)
  if (resolved) return resolved

  const address = getPath(context, 'policy.risk_location_address')
  return resolveAddressValue(address)
}

const resolveHouseAddress = (context) => {
  const dynamicHouseAddress = findDynamicHouseAddress(context)
  if (isAddressObject(dynamicHouseAddress)) return dynamicHouseAddress
  const resolvedDynamicHouseAddress = resolveAddressValue(dynamicHouseAddress)
  if (resolvedDynamicHouseAddress) return resolvedDynamicHouseAddress

  const directHouseAddress = firstValue(context, ['houseAddress', 'policy.houseAddress'])
  if (isAddressObject(directHouseAddress)) return directHouseAddress
  const resolvedHouseAddress = resolveAddressValue(directHouseAddress)
  if (resolvedHouseAddress) return resolvedHouseAddress

  const productionFields = Array.isArray(context?.productionFields)
    ? context.productionFields
    : Array.isArray(context?.product?.policy_form_fields)
      ? context.product.policy_form_fields
      : []

  const addressField = productionFields.find(
    (field) => field?.control === 'address' && field?.value,
  )

  if (addressField) {
    const addressValue = firstValue(context, [
      `policy.${addressField.value}`,
      addressField.value,
      `client.${addressField.value}`,
    ])
    if (isAddressObject(addressValue)) return addressValue
    const resolved = resolveAddressValue(addressValue)
    if (resolved) return resolved
  }

  return resolveAddress(context)
}

const insuranceTypeOptions = [
  { value: 'comprehensive', label: 'Comprehensive', label_np: 'व्यापक' },
  { value: 'liability', label: 'Liability', label_np: 'दायित्व' },
  { value: 'third_party', label: 'Third Party', label_np: 'तेस्रो पक्ष' },
]

const insuranceTypeLabel = (value) => {
  const option = insuranceTypeOptions.find((item) => String(item.value) === String(value))
  return option?.label_np || option?.label || value
}

const resolvePeriodText = (context) => {
  const direct = firstValue(context, [
    'policy.policy_period',
    'policy.policyPeriod',
    'policy.period_text',
  ])
  // A saved period text: any dates in it print in the company's date format.
  if (direct) return formatScheduleDate(direct)

  // Start and end dates in the company's date format (Company Settings).
  const from = formatScheduleDate(firstValue(context, ['policy.policy_period_from']))
  const to = formatScheduleDate(firstValue(context, ['policy.policy_period_to']))
  if (from || to) return `${from || ''} देखि ${to || ''} सम्म`

  return ''
}

// Timestamps arrive as ISO strings; show them in the viewer's local time.
const localDateAndTime = (value) => {
  const date = new Date(value || '')
  if (Number.isNaN(date.getTime())) return { date: '', time: '' }
  const pad = (part) => String(part).padStart(2, '0')
  return {
    date: `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`,
    time: `${pad(date.getHours())}:${pad(date.getMinutes())}`,
  }
}

const resolveTaxBillNoDate = (context) => {
  const invoice = context?.taxInvoice
  if (!invoice?.invoice_no) return firstValue(context, ['policy.tax_bill_no_date', 'taxBillNoDate'])
  const { date } = localDateAndTime(invoice.generated_at)
  return joinValues(invoice.invoice_no, formatScheduleDate(date))
}

const resolveReceiptNoDateTime = (context) => {
  const receipt = context?.premiumCollection
  if (!receipt?.receipt_no) {
    return firstValue(context, ['policy.receipt_no_date_time', 'receiptNoDateTime'])
  }
  const { time } = localDateAndTime(receipt.collected_at)
  return joinValues(receipt.receipt_no, formatScheduleDate(receipt.collection_date), time)
}

// Each product's form saves the house owner under its own field name.
export const houseOwnerFieldPrefixes = [
  'name_of_the_house_owner_',
  'name_of_house_owner_',
  'house_owners_name_',
  'name_of_the_property_owner_',
]

// House details sit either on the policy itself or on its property (location) records.
const findHouseValue = (context, prefixes) => {
  // Stored snapshots may hold properties as null or an object keyed by index.
  const properties = context?.policy?.properties
  const records = [
    context?.policy,
    ...(properties && typeof properties === 'object' ? Object.values(properties) : []),
  ]
  for (const record of records) {
    for (const prefix of prefixes) {
      const value = findPrefixedPolicyValue({ policy: record }, prefix)
      if (value !== '') return value
    }
  }
  return ''
}

// "Raw materials (कच्चा पदार्थ)" -> "कच्चा पदार्थ". With several bracket groups the first
// wins, nested brackets stay inside it, and text without brackets is returned as is.
export const firstBracketText = (value) => {
  const text = String(value ?? '').trim()
  let depth = 0
  let start = 0

  for (let index = 0; index < text.length; index += 1) {
    if (text[index] === '(') {
      if (depth === 0) start = index + 1
      depth += 1
    } else if (text[index] === ')' && depth > 0) {
      depth -= 1
      const group = depth === 0 ? text.slice(start, index).trim() : ''
      if (group) return group
    }
  }

  return text
}

export const findBuildingPremisesTable = (context) => {
  const propertiesList = Array.isArray(context?.policy?.properties)
    ? context.policy.properties
    : Array.isArray(context?.properties)
      ? context.properties
      : []

  for (const propertyItem of propertiesList) {
    if (propertyItem && typeof propertyItem === 'object') {
      for (const [key, value] of Object.entries(propertyItem)) {
        if (key.startsWith('properties_within_the_building_premises_') && Array.isArray(value)) {
          return value
        }
      }
    }
  }

  for (const source of [context?.policy, context].filter(Boolean)) {
    if (typeof source === 'object') {
      for (const [key, value] of Object.entries(source)) {
        if (key.startsWith('properties_within_the_building_premises_') && Array.isArray(value)) {
          return value
        }
      }
    }
  }

  return []
}

export const extractPremisesItem = (item) => {
  if (!item || typeof item !== 'object') {
    return { property: '', usage: '', amount: '', remark: '' }
  }

  let property = item.property || item.properties || ''
  let usage = item.mode_of_occupancy || item.usage || item.occupancy || ''
  let amount = item.sum_insured ?? item.amount ?? ''
  let remark = item.remarks ?? item.remark ?? ''

  for (const [key, value] of Object.entries(item)) {
    if ((key.startsWith('properties_') || key.startsWith('property_')) && !property) {
      property = value ?? ''
    } else if ((key.startsWith('mode_of_occupancy_') || key.startsWith('occupancy_')) && !usage) {
      usage = value ?? ''
    } else if ((key.startsWith('sum_insured_') || key.startsWith('amount_')) && amount === '') {
      amount = value ?? ''
    } else if ((key.startsWith('remarks_') || key.startsWith('remark_')) && !remark) {
      remark = value ?? ''
    }
  }

  return {
    property: String(property ?? '').trim(),
    usage: String(usage ?? '').trim(),
    amount: amount !== null && amount !== undefined && amount !== '' ? String(amount) : '',
    remark: String(remark ?? '').trim(),
  }
}

export const standardSchedule7BreakdownCategories = [
  {
    key: 'building',
    no: '१.',
    label: 'भवन',
    matchKeys: ['building and building under construction', 'building', 'भवन'],
  },
  {
    key: 'machinery',
    no: '२.',
    label:
      'यन्त्र तथा उपकरण (एक लाख रुपैयाँ भन्दा बढी रकमको यन्त्र तथा उपकरणको खरिद तथा जडान मिति सहितको विवरण खुलाउने)',
    matchKeys: ['machinery and equipment', 'machinery', 'यन्त्र तथा उपकरण', 'यन्त्र'],
  },
  {
    key: 'furniture',
    no: '३.',
    label: 'फर्निचर, फिक्स्चर तथा फिटिङ्स',
    matchKeys: ['furniture, fixtures, and fittings', 'furniture', 'fixtures', 'फर्निचर'],
  },
  {
    key: 'cash',
    no: '४.',
    label: 'नगद, सुनचाँदी, गरहना तथा हिरा जवाहरात',
    matchKeys: [
      'cash, gold/silver jewelry, and precious stones',
      'cash',
      'gold',
      'jewelry',
      'नगद',
      'सुनचाँदी',
    ],
  },
  {
    key: 'documents',
    no: '५.',
    label: 'नक्सा, ढालिएको साँचा, पाण्डुलिपि, चित्रकला, कलात्मक वस्तु तथा दुर्लभ सामग्री',
    matchKeys: [
      'maps, molds, manuscripts, paintings, artistic objects, and rare items',
      'maps',
      'molds',
      'manuscripts',
      'paintings',
      'documents',
      'नक्सा',
      'पाण्डुलिपि',
    ],
  },
  {
    key: 'other',
    no: '६.',
    label: 'अन्य सरसामान (प्रत्येक पाँच लाख रुपैयाँ भन्दा बढी रकमको सामानको विवरण खुलाउने)',
    matchKeys: ['other goods/items', 'other goods', 'other items', 'other', 'अन्य'],
  },
]

const resolvePremisesFirstItemField = (context, field) => {
  const table = findBuildingPremisesTable(context)
  if (table.length > 0) {
    const item = extractPremisesItem(table[0])
    return item[field] || ''
  }
  return ''
}

const resolvePremisesBreakdownItemField = (context, categoryKey, fallbackIndex, field) => {
  const table = findBuildingPremisesTable(context)
  if (table.length > 1) {
    const category = standardSchedule7BreakdownCategories.find((c) => c.key === categoryKey)
    const breakdownItems = table.slice(1)

    if (category) {
      const match = breakdownItems.find((item) => {
        const parsed = extractPremisesItem(item)
        return category.matchKeys.some((k) =>
          parsed.property.toLowerCase().includes(k.toLowerCase()),
        )
      })
      if (match) {
        return extractPremisesItem(match)[field] || ''
      }
    }

    if (breakdownItems[fallbackIndex]) {
      return extractPremisesItem(breakdownItems[fallbackIndex])[field] || ''
    }
  }
  return ''
}

export const schedule7Relations = [
  { target: 'policyNumber', sources: ['policy.policy_number', 'policy.policy_no', 'policyNumber'] },
  {
    target: 'policyType',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'type_of_property_insurance_')) ||
      insuranceTypeLabel(
        firstValue(context, ['policy.type_of_insurance', 'policy.policy_type', 'policyType']),
      ),
  },
  {
    target: 'insuredCode',
    sources: [
      'insurer.code',
      'policy.insured_code',
      'policy.client_code',
      'insuredCode',
      'client.client_code',
      'client.c_code',
    ],
  },
  { target: 'branchCode', sources: ['policy.branch_code', 'branchCode'] },
  {
    target: 'customerCode',
    sources: ['client.id', 'policy.client_id'],
  },
  {
    target: 'previousPolicyNumber',
    sources: ['policy.previous_policy_number', 'policy.previous_policy_no', 'previousPolicyNumber'],
  },
  {
    target: 'insuredFullName',
    sources: [
      'client.kyc_detail.name_np',
      'policy.name_np',
      'insuredFullName',
      'client.c_name',
      'clientName',
    ],
  },
  {
    target: 'insuredAddress',
    sources: ['client.permanentAddressNp', 'client.c_address', 'insuredAddress'],
  },
  {
    target: 'contactDetails',
    sources: [
      'client.kyc_detail.phone_no',
      'client.kyc_detail.mobile_number',
      'policy.phone_no',
      'policy.mobile_number',
      'contactDetails',
    ],
  },
  {
    target: 'associatedInstitutionName',
    sources: [
      'policy.associated_institution_name',
      'policy.bank_finance_name_np',
      'policy.bank_finance_np',
      'policy.bank_finance',
      'associatedInstitutionName',
    ],
  },
  {
    target: 'beneficiaryInstitutionName',
    sources: [
      'policy.beneficiary_institution_name',
      'policy.bank_finance_name_np',
      'policy.bank_finance_np',
      'policy.bank_finance',
      'beneficiaryInstitutionName',
    ],
  },
  { target: 'issueDateText', sources: ['policy.issue_date_ad', 'policy.issue_date', 'policy.issueDate', 'issueDateText'], format: formatScheduleDate },
  {
    target: 'expiryDateText',
    sources: ['policy.policy_period_to', 'policy.risk_end_date', 'expiryDateText'],
    format: formatScheduleDate,
  },
  { target: 'policyPeriod', resolve: resolvePeriodText },
  { target: 'issuePlace', sources: ['policy.branch_name_nepali', 'policy.branch_name_np', 'policy.issue_place', 'issuePlace'] },
  {
    target: 'agentName',
    resolve: (context) => resolveScheduleAgentName(context, 'np'),
    defaultValue: 'अ.प्र.',
  },
  {
    target: 'agentLicenseNo',
    resolve: (context) =>
      resolveScheduleAgentLicenseNo(context) || firstValue(context, ['agentLicenseNo']),
    defaultValue: 'अ.प्र.',
  },
  {
    target: 'agentRegistrationNo',
    resolve: (context) =>
      resolveScheduleAgentRegistrationNo(context) || firstValue(context, ['agentRegistrationNo']),
    defaultValue: 'अ.प्र.',
  },
  {
    target: 'agentMarketingCode',
    resolve: resolveScheduleAgentMarketingCode,
    defaultValue: 'अ.प्र.',
  },
  { target: 'taxBillNoDate', resolve: resolveTaxBillNoDate },
  { target: 'receiptNoDateTime', resolve: resolveReceiptNoDateTime },
  {
    target: 'riskNature',
    resolve: (context) => {
      const prefixedValue = findPrefixedPolicyValue(context, 'nature_of_risk_')

      // Saved property-rates fields hold { risk_nature_id, property_rate_id }.
      // Display the risk nature's `nepali_name` instead of the raw object.
      if (isRiskRateObject(prefixedValue)) {
        return riskNatureLabelFor(prefixedValue.risk_nature_id)
      }

      return (
        formatParenthesizedValue(prefixedValue) ||
        firstValue(context, [
          'policy.property_type',
          'policy.occupancy_business_description',
          'riskNature',
        ])
      )
    },
  },
  { target: 'addressCode', resolve: resolveAddress },
  {
    target: 'rateCode',
    resolve: (context) => {
      const prefixedValue = findPrefixedPolicyValue(context, 'nature_of_risk_')

      // Saved property-rates fields hold { risk_nature_id, property_rate_id }.
      // Display the property_rates row (matched by its `id`) signal number.
      if (isRiskRateObject(prefixedValue) && prefixedValue.risk_nature_id) {
        return prefixedValue.risk_nature_id
      }

      const properties = Array.isArray(context?.policy?.properties)
        ? context.policy.properties
        : Array.isArray(context?.properties)
          ? context.properties
          : []
      for (const prop of properties) {
        const propRisk = Object.entries(prop || {}).find(([k]) => isNatureOfRiskKey(k))?.[1]
        if (isRiskRateObject(propRisk) && propRisk.risk_nature_id) {
          return propRisk.risk_nature_id
        }
      }

      return firstValue(context, ['policy.rate_code', 'rateCode'])
    },
  },
  {
    target: 'riskCode',
    resolve: (context) => {
      const prefixedValue = findPrefixedPolicyValue(context, 'nature_of_risk_')

      // Saved property-rates fields hold { risk_nature_id, property_rate_id }.
      // Display the property_rates row (matched by its `id`) signal number.
      if (isRiskRateObject(prefixedValue) && prefixedValue.property_rate_id) {
        return (
          propertyRateSignalFor(prefixedValue.property_rate_id) ||
          prefixedValue.property_rate_id
        )
      }

      const properties = Array.isArray(context?.policy?.properties)
        ? context.policy.properties
        : Array.isArray(context?.properties)
          ? context.properties
          : []
      for (const prop of properties) {
        const propRisk = Object.entries(prop || {}).find(([k]) => isNatureOfRiskKey(k))?.[1]
        if (isRiskRateObject(propRisk) && propRisk.property_rate_id) {
          return propertyRateSignalFor(propRisk.property_rate_id) || propRisk.property_rate_id
        }
      }

      return firstValue(context, ['policy.risk_code', 'riskCode'])
    },
  },
  {
    target: 'insuredRate',
    resolve: (context) => {
      // Preferred: saved policy_data now stores the resolved rate directly
      // under a key like `nature_of_risk_1788242911363_rate`.
      const savedRate = findPrefixedSuffixedPolicyValue(context, 'nature_of_risk_', '_rate')
      if (savedRate !== '') return savedRate

      // Fallback: older saved policies without the *_rate key — resolve
      // from the raw { risk_nature_id, property_rate_id } object.
      const prefixedValue = findPrefixedPolicyValue(context, 'nature_of_risk_')
      if (isRiskRateObject(prefixedValue)) {
        return propertyRateFor(prefixedValue.property_rate_id)
      }

      const properties = Array.isArray(context?.policy?.properties)
        ? context.policy.properties
        : Array.isArray(context?.properties)
          ? context.properties
          : []
      for (const prop of properties) {
        const propRateEntry = Object.entries(prop || {}).find(
          ([k, v]) =>
            (k.startsWith('nature_of_risk_') || k.includes('risk')) &&
            k.endsWith('_rate') &&
            v !== '' &&
            v !== null &&
            v !== undefined,
        )
        if (propRateEntry && propRateEntry[1] !== '') return propRateEntry[1]
        const propRisk = Object.entries(prop || {}).find(([k]) => isNatureOfRiskKey(k))?.[1]
        if (isRiskRateObject(propRisk)) {
          const rate = propertyRateFor(propRisk.property_rate_id)
          if (rate) return rate
        }
      }

      return firstValue(context, ['policy.insuredRate', 'insuredRate'])
    },
  },
  { target: 'houseAddress', resolve: resolveHouseAddress },
  // Add target field for "premium" using calculation: (totalSumInsured * insuredRate)/1000
  {
    target: 'premium',
    resolve: (context) => {
      const fromCalculation = lastGroupThirdLastRowValue(context)
      if (fromCalculation !== null && fromCalculation !== '') {
        return formatAmount(fromCalculation)
      }

      const properties = Array.isArray(context?.policy?.properties)
        ? context.policy.properties
        : Array.isArray(context?.properties)
          ? context.properties
          : []

      if (properties.length > 0) {
        let totalPropPrem = 0
        let hasPropPrem = false
        for (const prop of properties) {
          const directPrem = prop?.premium || prop?.premium_amount
          if (directPrem !== undefined && directPrem !== null && directPrem !== '') {
            totalPropPrem += numericValue(directPrem)
            hasPropPrem = true
            continue
          }
          const sumKey = Object.keys(prop || {}).find((k) => k.startsWith('total_sum_insured_'))
          const sumVal = sumKey ? prop[sumKey] : 0
          const rateEntry = Object.entries(prop || {}).find(
            ([k, v]) =>
              (k.startsWith('nature_of_risk_') || k.includes('risk')) &&
              k.endsWith('_rate') &&
              v !== '' &&
              v !== null &&
              v !== undefined,
          )
          let rateVal = rateEntry ? rateEntry[1] : ''
          if (!rateVal) {
            const risk = Object.entries(prop || {}).find(([k]) => isNatureOfRiskKey(k))?.[1]
            if (isRiskRateObject(risk)) {
              rateVal = propertyRateFor(risk.property_rate_id)
            }
          }
          if (numericValue(sumVal) > 0 && numericValue(rateVal) > 0) {
            totalPropPrem += (numericValue(sumVal) * numericValue(rateVal)) / 1000
            hasPropPrem = true
          }
        }
        if (hasPropPrem && totalPropPrem > 0) {
          return formatAmount(totalPropPrem)
        }
      }

      const totalSumInsured = firstValue(context, [
        'totalSumInsured',
        'policy.sum_insured',
        'policy.total_sum_insured',
      ])
      const insuredRate = firstValue(context, [
        'insuredRate',
        'policy.insured_rate',
        'policy.premium_rate',
      ])

      if (totalSumInsured && insuredRate) {
        const premium = (numericValue(totalSumInsured) * numericValue(insuredRate)) / 1000
        return formatAmount(premium)
      }

      return ''
    },
  },
  {
    target: 'lessDiscount',
    resolve: (context) => {
      const value = lastGroupSecondLastRowValue(context)
      return value !== null && value !== '' ? value : ''
    },
    format: formatAmount,
  },
  {
    target: 'totalAmount',
    resolve: (context) => {
      const value = lastGroupLastRowValue(context)
      return value !== null && value !== '' ? value : ''
    },
    format: formatAmount,
  },
  { target: 'vatRate', sources: ['calculations.vat_rate', 'policy.vat_rate'], defaultValue: 13 },
  {
    target: 'vatAmount',
    resolve: (context) => {
      const value = resolveVatAmount(context)
      return value !== null ? value : ''
    },
    format: formatAmount,
  },
  {
    target: 'grandTotal',
    resolve: (context) => {
      const totalAmount = resolveTotalAmount(context)
      if (totalAmount === null || totalAmount === '') return ''
      const vatAmount = resolveVatAmount(context) ?? 0
      const ticketFee = resolveTicketFee(context)
      return numericValue(totalAmount) + vatAmount + ticketFee
    },
    format: formatAmount,
  },
  {
    target: 'ticketFee',
    sources: ['calculations.stamp_duty'],
    defaultValue: 20,
    format: formatAmount,
  },
  {
    target: 'houseNature',
    resolve: (context) =>
      formatParenthesizedValue(
        findPrefixedPolicyValue(context, 'nature_of_the_insured_property_'),
      ) || firstValue(context, ['policy.property_type', 'houseNature']),
  },
  {
    target: 'occupancyType',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'mode_of_occupancy_')) ||
      firstValue(context, ['policy.occupancy_business_description', 'occupancyType']),
  },
  {
    target: 'floorCount',
    resolve: (context) =>
      formatParenthesizedValue(findHouseValue(context, ['number_of_floors_in_the_building_'])) ||
      firstValue(context, ['policy.floor_count', 'policy.number_of_floors', 'floorCount']),
  },
  {
    target: 'ownerName',
    resolve: (context) =>
      formatParenthesizedValue(findHouseValue(context, houseOwnerFieldPrefixes)) ||
      firstValue(context, ['policy.owner_name', 'ownerName']),
  },
  {
    target: 'constructionType',
    resolve: (context) =>
      formatParenthesizedValue(findPrefixedPolicyValue(context, 'type_of_construction_')) || '',
  },
  {
    target: 'buildingPremisesOccupancyMode',
    resolve: (context) =>
      resolvePremisesFirstItemField(context, 'usage') ||
      firstValue(context, [
        'policy.occupancy_business_description',
        'buildingPremisesOccupancyMode',
      ]),
  },
  {
    target: 'buildingPremisesInsuredAmount',
    resolve: (context) =>
      resolvePremisesFirstItemField(context, 'amount') ||
      findPrefixedPolicyValue(context, 'premises_') ||
      firstValue(context, ['policy.sum_insured_building', 'buildingPremisesInsuredAmount']),
    format: formatAmount,
  },
  {
    target: 'buildingPremisesRemarks',
    resolve: (context) =>
      resolvePremisesFirstItemField(context, 'remark') ||
      firstValue(context, ['policy.fire_fighting_appliances', 'buildingPremisesRemarks']),
  },
  {
    target: 'buildingUsage',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'building', 0, 'usage') ||
      firstValue(context, ['policy.occupancy_business_description', 'buildingUsage']),
  },
  {
    target: 'buildingAmount',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'building', 0, 'amount') ||
      findPrefixedPolicyValue(context, 'building_and_building_under_construction_') ||
      firstValue(context, ['policy.sum_insured_building', 'buildingAmount']),
    format: formatAmount,
  },
  {
    target: 'buildingRemark',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'building', 0, 'remark') ||
      firstValue(context, ['policy.fire_fighting_appliances', 'buildingRemark']),
  },
  {
    target: 'machineryUsage',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'machinery', 1, 'usage') ||
      firstValue(context, ['policy.occupancy_business_description', 'machineryUsage']),
  },
  {
    target: 'machineryAmount',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'machinery', 1, 'amount') ||
      findPrefixedPolicyValue(context, 'machinery_and_equipment_') ||
      firstValue(context, ['policy.sum_insured_stock', 'machineryAmount']),
    format: formatAmount,
  },
  {
    target: 'machineryRemark',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'machinery', 1, 'remark') ||
      firstValue(context, ['policy.earthquake_cover_required', 'machineryRemark']),
  },
  {
    target: 'furnitureUsage',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'furniture', 2, 'usage') ||
      firstValue(context, ['policy.occupancy_business_description', 'furnitureUsage']),
  },
  {
    target: 'furnitureAmount',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'furniture', 2, 'amount') ||
      findPrefixedPolicyValue(context, 'furniture_fixtures_and_fittings_') ||
      firstValue(context, ['policy.sum_insured_contents', 'furnitureAmount']),
    format: formatAmount,
  },
  {
    target: 'furnitureRemark',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'furniture', 2, 'remark') ||
      firstValue(context, ['policy.rsd_terrorism_cover_required', 'furnitureRemark']),
  },
  {
    target: 'cashUsage',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'cash', 3, 'usage') ||
      firstValue(context, ['policy.occupancy_business_description', 'cashUsage']),
  },
  {
    target: 'cashAmount',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'cash', 3, 'amount') ||
      findPrefixedPolicyValue(context, 'cash_gold_silver_jewelry_and_precious_stones_') ||
      firstValue(context, ['policy.sum_insured_stock', 'cashAmount']),
    format: formatAmount,
  },
  {
    target: 'cashRemark',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'cash', 3, 'remark') ||
      firstValue(context, ['policy.previous_claim_history', 'cashRemark']),
  },
  {
    target: 'documentsUsage',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'documents', 4, 'usage') ||
      firstValue(context, ['policy.occupancy_business_description', 'documentsUsage']),
  },
  {
    target: 'documentsAmount',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'documents', 4, 'amount') ||
      findPrefixedPolicyValue(
        context,
        'maps_molds_manuscripts_paintings_artistic_objects_and_rare_items_',
      ) ||
      firstValue(context, ['policy.sum_insured_documents', 'documentsAmount']),
    format: formatAmount,
  },
  {
    target: 'documentsRemark',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'documents', 4, 'remark') ||
      firstValue(context, ['documentsRemark']),
  },
  {
    target: 'otherItemsUsage',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'other', 5, 'usage') ||
      firstValue(context, ['policy.occupancy_business_description', 'otherItemsUsage']),
  },
  {
    target: 'otherItemsAmount',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'other', 5, 'amount') ||
      findPrefixedPolicyValue(context, 'other_goods_items_') ||
      firstValue(context, ['policy.sum_insured_others', 'otherItemsAmount']),
    format: formatAmount,
  },
  {
    target: 'otherItemsRemark',
    resolve: (context) =>
      resolvePremisesBreakdownItemField(context, 'other', 5, 'remark') ||
      firstValue(context, ['otherItemsRemark']),
  },
  {
    target: 'breakdownRows',
    resolve: (context) => {
      const existing = firstValue(context, ['breakdownRows'])
      if (Array.isArray(existing) && existing.length > 0) return existing

      const table = findBuildingPremisesTable(context)
      if (table.length > 1) {
        const breakdownItems = table.slice(1)
        return breakdownItems.map((item, index) => {
          const parsed = extractPremisesItem(item)
          const matchedConfig =
            standardSchedule7BreakdownCategories.find((c) =>
              c.matchKeys.some((k) => parsed.property.toLowerCase().includes(k.toLowerCase())),
            ) ||
            standardSchedule7BreakdownCategories[index] ||
            {}

          return {
            key: matchedConfig.key || `property_item_${index + 1}`,
            no: matchedConfig.no || `${toNepaliDigits(index + 1)}.`,
            label: firstBracketText(parsed.property) || matchedConfig.label || '',
            usage: parsed.usage || '',
            amount: parsed.amount !== '' ? formatAmount(parsed.amount) : '',
            remark: parsed.remark || '',
          }
        })
      }
      return null
    },
  },
  {
    target: 'totalSumInsured',
    resolve: (context) => {
      // Preferred: saved policy_data now stores the computed total directly
      // under a key like `total_sum_insured_1788244044245`.
      const savedTotal = findPrefixedPolicyValue(context, 'total_sum_insured_')
      if (savedTotal !== '' && numericValue(savedTotal) > 0) return numericValue(savedTotal)

      const properties = Array.isArray(context?.policy?.properties)
        ? context.policy.properties
        : Array.isArray(context?.properties)
          ? context.properties
          : []
      const propertyTotal = properties.reduce((grandTotal, property) => {
        const tables = Object.entries(property || {})
          .filter(
            ([key, value]) =>
              key.startsWith('properties_within_the_building_premises_') && Array.isArray(value),
          )
          .flatMap(([, value]) => value)
        return (
          grandTotal +
          tables.reduce((total, row) => {
            const parsed = extractPremisesItem(row)
            return total + (parsed.amount !== '' ? numericValue(parsed.amount) : 0)
          }, 0)
        )
      }, 0)
      if (propertyTotal > 0) return propertyTotal

      // Fallback: sum the parsed amounts from the building-premises table.
      const table = findBuildingPremisesTable(context)
      if (table.length > 0) {
        const total = table.reduce((sum, row) => {
          const parsed = extractPremisesItem(row)
          return sum + (parsed.amount !== '' ? numericValue(parsed.amount) : 0)
        }, 0)
        if (total > 0) return total
      }

      return firstValue(context, [
        'policy.sum_insured',
        'policy.total_sum_insured',
        'totalSumInsured',
      ])
    },
    format: formatAmount,
  },
]

export function buildSchedule7Data(context) {
  const data = schedule7Relations.reduce((data, relation) => {
    let value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)

    if ((value == null || value === '') && 'defaultValue' in relation) {
      value = relation.defaultValue
    }

    if (relation.format && value !== '') {
      value = relation.format(value)
    }

    data[relation.target] = value ?? ''
    return data
  }, {})
  data.insuredFullName = formatSchedulePartyName('insuredFullName', data.insuredFullName, context, 'np')
  data.associatedInstitutionName = formatSchedulePartyName(
    'associatedInstitutionName',
    data.associatedInstitutionName,
    context,
    'np',
  )
  data.beneficiaryInstitutionName = formatSchedulePartyName(
    'beneficiaryInstitutionName',
    data.beneficiaryInstitutionName,
    context,
    'np',
  )
  return data
}

// English twin of the Schedule 7 data. Stored option text often reads "English (नेपाली)";
// the Nepali relations keep the bracketed part, so the English ones keep the rest.
const ENGLISH_BREAKDOWN_LABELS = {
  building: 'Building',
  machinery: 'Machinery and Equipment (give purchase and installation details for items above Rs. 1,00,000)',
  furniture: 'Furniture, Fixtures and Fittings',
  cash: 'Cash, Gold/Silver Jewellery and Precious Stones',
  documents: 'Maps, Moulds, Manuscripts, Paintings, Artistic Objects and Rare Items',
  other: 'Other Goods (give details of items above Rs. 5,00,000 each)',
}

const englishOption = (value) =>
  typeof value === 'object' ? '' : stripNepaliParenthetical(String(value ?? '').trim())

const englishPrefixed = (context, prefix) => englishOption(findPrefixedPolicyValue(context, prefix))

const englishAgent = (context) => ({
  agentName: resolveScheduleAgentName(context, 'en') || 'N/A',
  agentLicenseNo: resolveScheduleAgentLicenseNo(context) || 'N/A',
  agentRegistrationNo: resolveScheduleAgentRegistrationNo(context) || 'N/A',
  agentMarketingCode: resolveScheduleAgentMarketingCode(context) || 'N/A',
})

const englishRelations = [
  {
    target: 'insuredFullName',
    sources: ['client.kyc_detail.name_en', 'client.kyc_detail.name', 'client.c_name', 'clientName'],
  },
  {
    target: 'insuredAddress',
    sources: ['client.permanentAddressEn', 'client.permanent_address_en', 'client.c_address'],
  },
  { target: 'associatedInstitutionName', sources: ['policy.associated_institution_name', 'policy.bank_finance_name_en', 'policy.bank_finance', 'policy.bank_finance_name_np'] },
  { target: 'beneficiaryInstitutionName', sources: ['policy.beneficiary_institution_name', 'policy.bank_finance_name_en', 'policy.bank_finance', 'policy.bank_finance_name_np'] },
  { target: 'issuePlace', sources: ['policy.branch_name_english', 'policy.issue_place'] },
]

const englishBreakdownRows = (rows) =>
  Array.isArray(rows)
    ? rows.map((row, index) => ({
        ...row,
        no: `${index + 1}.`,
        label: ENGLISH_BREAKDOWN_LABELS[row.key] || englishOption(row.label),
      }))
    : rows

export const buildSchedule7EnglishData = (data, context) => {
  const english = toEnglishScheduleData(data, context, englishRelations)
  const from = context?.policy?.policy_period_from
  const to = context?.policy?.policy_period_to
  const risk = findPrefixedPolicyValue(context, 'nature_of_risk_')
  const text = (value, fallback) => value || englishOption(fallback)

  return latinDigitsDeep({
    ...english,
    ...englishAgent(context),
    policyType: text(
      englishPrefixed(context, 'type_of_property_insurance_') ||
        insuranceTypeOptions.find(
          (item) =>
            String(item.value) ===
            String(firstValue(context, ['policy.type_of_insurance', 'policy.policy_type', 'policyType'])),
        )?.label,
      english.policyType,
    ),
    // Dates in the company's date format (Company Settings), as the Nepali period.
    policyPeriod:
      (context?.policy?.policy_period && formatScheduleDate(context.policy.policy_period)) ||
      (from || to
        ? `${formatScheduleDate(from || '')} to ${formatScheduleDate(to || '')}`
        : english.policyPeriod),
    riskNature: isRiskRateObject(risk)
      ? riskNatureLabelFor(risk.risk_nature_id, 'en')
      : text(englishOption(risk), english.riskNature),
    houseNature: text(englishPrefixed(context, 'nature_of_the_insured_property_'), english.houseNature),
    occupancyType: text(englishPrefixed(context, 'mode_of_occupancy_'), english.occupancyType),
    floorCount: text(
      englishOption(findHouseValue(context, ['number_of_floors_in_the_building_'])),
      english.floorCount,
    ),
    ownerName: text(englishOption(findHouseValue(context, houseOwnerFieldPrefixes)), english.ownerName),
    constructionType: text(englishPrefixed(context, 'type_of_construction_'), english.constructionType),
    breakdownRows: englishBreakdownRows(english.breakdownRows),
  })
}
