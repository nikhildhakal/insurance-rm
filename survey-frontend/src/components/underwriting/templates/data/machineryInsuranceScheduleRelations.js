import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { productionScheduleTables } from '@/components/underwriting/templates/data/contractorsPlantMachineryScheduleRelations'
import { scheduleInsuredPartyRelations } from '@/components/underwriting/templates/data/scheduleInsuredPartyRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { formatAddressParts } from '@/lib/addressText'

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
  for (const [key, value] of Object.entries(policy)) {
    if (!key.startsWith(prefix)) continue
    if (value !== undefined && value !== null && value !== '') return value
  }

  return ''
}

const prefixedAddressValue = (context, prefix) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const address = {}

  for (const [key, value] of Object.entries(policy)) {
    if (!key.startsWith(prefix) || value === undefined || value === null || value === '') continue
    if (value && typeof value === 'object' && !Array.isArray(value)) {
      Object.assign(address, value)
      continue
    }

    const suffix = key.slice(prefix.length).replace(/^\d+_?/, '').toLowerCase()
    const addressKey =
      suffix.includes('province')
        ? suffix.includes('id')
          ? 'province_id'
          : 'province_name'
        : suffix.includes('district')
          ? suffix.includes('id')
            ? 'district_id'
            : 'district_name'
          : suffix.includes('local_level') || suffix.includes('municipality')
            ? suffix.includes('id')
              ? 'local_level_id'
              : 'local_level_name'
            : suffix.includes('ward')
              ? 'ward_no'
              : suffix.includes('house')
                ? 'house_no'
                : suffix.includes('tole') || suffix.includes('street')
                  ? 'tole'
                  : null
    if (addressKey) address[addressKey] = value
  }

  return Object.keys(address).length ? address : ''
}

const locationValue = (context, prefixes, sources, language) => {
  let value = ''
  for (const prefix of prefixes) {
    value = prefixedAddressValue(context, prefix) || findPrefixedPolicyValue(context, prefix)
    if (value) break
  }
  value ||= firstValue(context, sources)
  return formatAddressParts(value, context?.addressLookups, language) || value
}

const agentLicenseNoFor = (context) => {
  const agency = firstValue(context, ['policy.agency'])
  if (!agency) return ''

  const agents = Array.isArray(context.agents) ? context.agents : []
  const normalizedAgency = String(agency).trim()
  const agent = agents.find(
    (row) =>
      String(row?.id ?? '').trim() === normalizedAgency ||
      String(row?.name ?? '').trim() === normalizedAgency,
  )

  return String(agent?.license_no ?? '').trim()
}

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const number = Number(
    String(value)
      .replace(/,/g, '')
      .replace(/[^\d.-]/g, ''),
  )
  if (!Number.isFinite(number)) return value
  return number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const formatTime = (value) => {
  if (value === '' || value === null || value === undefined) return ''

  const text = String(value).trim()
  const match = text.match(/^(\d{1,2}):(\d{2})(?::\d{2}(?:\.\d+)?)?\s*(AM|PM)?$/i)
  if (!match) return value

  let hour = Number(match[1])
  const minute = match[2]
  const existingPeriod = match[3]?.toUpperCase()

  if (existingPeriod) {
    if (hour < 1 || hour > 12) return value
    return `${hour}:${minute} ${existingPeriod}`
  }

  if (hour < 0 || hour > 23) return value
  const period = hour >= 12 ? 'PM' : 'AM'
  hour = hour % 12 || 12
  return `${hour}:${minute} ${period}`
}

const finiteAmount = (value) => {
  if (typeof value === 'number') return Number.isFinite(value) ? value : null
  if (typeof value !== 'string') return null

  const normalized = value.replace(/,/g, '').trim()
  if (!/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/.test(normalized)) return null

  const amount = Number(normalized)
  return Number.isFinite(amount) ? amount : null
}

const calculationRows = (context) => {
  if (Array.isArray(context?.calculationData)) return context.calculationData
  if (Array.isArray(context?.calculation_data)) return context.calculation_data
  if (Array.isArray(context?.policy?.calculation_data)) return context.policy.calculation_data
  return []
}

const calculationRowAmount = (row) =>
  finiteAmount(row?.premium_amount ?? row?.amount ?? row?.value ?? row?.rate)

const isSubtotalLabel = (label) => {
  const normalized = String(label ?? '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, ' ')
    .trim()

  return /\bsub\s*total\b/.test(normalized)
}

const lastPremiumGroupRows = (context) => {
  const rows = calculationRows(context)
  const lastFieldWithGroup = [...rows]
    .reverse()
    .find((row) => row?.row_type === 'field' && row.group_key)
  const lastGroupKey = lastFieldWithGroup?.group_key || ''

  const groupRows = rows
    .filter((row) => row?.row_type === 'field' && row.group_key === lastGroupKey)
    .map((row) => ({
      label: row.risk_description || row.description || row.group_label || 'Premium',
      amount: calculationRowAmount(row),
    }))

  const subtotalsAfterZero = new Set()
  groupRows.forEach((row, index) => {
    if (row.amount === 0 && isSubtotalLabel(groupRows[index + 1]?.label)) {
      subtotalsAfterZero.add(index + 1)
    }
  })

  const visibleRows = groupRows.filter(
    (row, index) => row.amount !== null && row.amount !== 0 && !subtotalsAfterZero.has(index),
  )

  const lastRow = visibleRows[visibleRows.length - 1]
  const previousRow = visibleRows[visibleRows.length - 2]
  if (previousRow && lastRow && Math.abs(previousRow.amount - lastRow.amount) < 0.005) {
    return [...visibleRows.slice(0, -2), lastRow]
  }

  return visibleRows
}

const DEFAULT_STAMP_DUTY = 20

const resolveStampDuty = (context) => {
  const value = firstValue(context, [
    'calculations.stamp_duty',
    'policy.machinery_insurance.stamp_duty',
    'policy.stamp_duty',
    'policy.ticket_fee',
  ])
  return finiteAmount(value) ?? DEFAULT_STAMP_DUTY
}

const resolvePremiumValues = (context) => {
  const rows = lastPremiumGroupRows(context)
  if (!rows.length) return {}

  const premiumSubtotal = rows[rows.length - 1].amount
  const vatRateValue = firstValue(context, [
    'calculations.vat_rate',
    'policy.machinery_insurance.vat_rate',
    'policy.vat_rate',
  ])
  const stampDuty = resolveStampDuty(context)
  const vatRate = finiteAmount(vatRateValue) ?? 13
  const vatAmount = (premiumSubtotal * vatRate) / 100

  return {
    premiumLines: rows.map((row) => ({
      label: row.label,
      amount: formatAmount(row.amount),
    })),
    stampDuty,
    vatRate,
    vatAmount,
    grandTotal: premiumSubtotal + stampDuty + vatAmount,
  }
}

const formatInsuredItems = (items) => {
  if (!Array.isArray(items)) return []
  return items.map((item, index) => ({
    itemNumber: item?.item_number ?? item?.item_no ?? index + 1,
    quantity: item?.quantity ?? '',
    description: item?.description ?? item?.item_description ?? '',
    manufactureYear: item?.manufacture_year ?? item?.year ?? '',
    deductible: item?.deductible ?? '',
    sumInsured: formatAmount(item?.sum_insured ?? item?.amount ?? ''),
  }))
}

const MACHINERY_SPECIFICATION_FIELD_PREFIXES = [
  'specification_of_machinary_plant_insured_a_',
  'specification_of_machinery_plant_insured_a_',
]
const TABLE_COLUMN_WIDTHS = new Set(['small', 'medium', 'large'])

const tableColumnWidth = (width) => {
  const normalizedWidth = String(width ?? '').toLowerCase()
  return TABLE_COLUMN_WIDTHS.has(normalizedWidth) ? normalizedWidth : 'medium'
}

const machinerySpecificationField = (context) => {
  const productionFields = Array.isArray(context?.productionFields) ? context.productionFields : []

  return productionFields.find((field) => {
    const fieldValue = String(field?.value ?? '')
    return (
      String(field?.control ?? '').toLowerCase() === 'table' &&
      MACHINERY_SPECIFICATION_FIELD_PREFIXES.some((prefix) => fieldValue.startsWith(prefix))
    )
  })
}

const machinerySpecificationColumns = (context) => {
  const columns = machinerySpecificationField(context)?.columns
  if (!Array.isArray(columns)) return []

  return columns
    .filter((column) => column?.value && ![true, 1, '1', 'true'].includes(column.hidden))
    .map((column) => ({
      key: column.value,
      label: column.label || column.value,
      labelNp: column.label_np || '',
      control: column.control,
      numeric: Boolean(column.numeric || column.type === 'number'),
      width: tableColumnWidth(column.width),
    }))
}

const machinerySpecificationRows = (context) => {
  const field = machinerySpecificationField(context)
  if (field && Array.isArray(context?.policy?.[field.value])) {
    return context.policy[field.value]
  }

  return formatInsuredItems(firstValue(context, ['policy.machinery_insurance.insured_items']))
}

const machinerySpecificationTotalSumInsured = (context) => {
  const fieldValue = machinerySpecificationField(context)?.value
  if (fieldValue) {
    const total = context?.policy?.[`${fieldValue}_total_sum_insured`]
    if (total !== undefined && total !== null && total !== '') return total
  }

  return firstValue(context, ['policy.machinery_insurance.total_sum_insured', 'policy.sum_insured'])
}

// Machinery production fields are placeholders. Each target has a dedicated
// `policy.machinery_insurance.*` source ready for the final form-field mapping.
export const machineryInsuranceScheduleRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.machinery_insurance.company_name'],
  },
  {
    target: 'companyAddress',
    sources: ['policy.machinery_insurance.company_address', 'insurer.address'],
  },
  {
    target: 'companyPhone',
    sources: ['policy.machinery_insurance.company_phone', 'insurer.phone'],
  },
  {
    target: 'companyEmail',
    sources: ['policy.machinery_insurance.company_email', 'insurer.email'],
  },
  {
    target: 'issueDate',
    sources: ['policy.issue_date_ad', 'policy.issue_date', 'policy.machinery_insurance.issue_date'],
  },
  {
    target: 'issuePlace',
    sources: ['policy.branch_name_english', 'policy.machinery_insurance.issue_place', 'policy.issue_place', 'policy.branch_name_nepali', 'policy.branch_name_np', 'policy.branch_name'],
  },
  {
    target: 'questionnaireDate',
    sources: [
      'policy.issue_date_ad',
      'policy.issue_date',
      'policy.machinery_insurance.issue_date',
      'policy.machinery_insurance.questionnaire_date',
      'policy.questionnaire_date_ad',
    ],
  },
  {
    target: 'policyNumber',
    sources: ['policy.machinery_insurance.policy_number', 'policy.policy_number'],
  },
  {
    target: 'agentNumber',
    resolve: (context) =>
      firstValue(context, ['policy.machinery_insurance.agent_number']) ||
      agentLicenseNoFor(context) ||
      firstValue(context, ['policy.agent_license_no', 'policy.agent_no']),
  },
  { target: 'endorsements', sources: ['policy.machinery_insurance.endorsements'] },
  { target: 'premiumLines', sources: ['policy.machinery_insurance.premium_lines'] },
  {
    target: 'insuredName',
    sources: [
      'client.kyc_detail.name',
      'policy.name',
      'client.c_name',
      'clientName',
      'policy.machinery_insurance.insured_name',
    ],
  },
  {
    target: 'insuredAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanentAddress',
      'client.c_address',
      'policy.machinery_insurance.insured_address',
      'client.address',
    ],
  },
  { target: 'accountInsured', sources: ['policy.account_insured'] },
  { target: 'accountInsuredAddress', sources: ['policy.account_insured_address'] },
  { target: 'careOf', sources: ['policy.care_of'] },
  ...scheduleInsuredPartyRelations('en'),
  {
    target: 'riskLocation',
    resolve: (context) =>
      locationValue(
        context,
        ['risk_address_', 'risk_location_', 'location_of_insured_property_'],
        ['policy.machinery_insurance.risk_location'],
        'en',
      ),
  },
  {
    target: 'propertyLocation',
    resolve: (context) =>
      locationValue(
        context,
        ['property_address_', 'property_location_', 'location_of_insured_property_'],
        ['policy.machinery_insurance.property_location'],
        'en',
      ),
  },
  {
    target: 'periodFrom',
    sources: ['policy.machinery_insurance.period_from', 'policy.policy_period_from'],
  },
  {
    target: 'periodTo',
    sources: ['policy.machinery_insurance.period_to', 'policy.policy_period_to'],
  },
  {
    target: 'issuedTime',
    sources: ['policy.machinery_insurance.issued_time', 'policy.issue_time'],
    format: formatTime,
  },
  {
    target: 'annualPremium',
    sources: ['policy.machinery_insurance.annual_premium'],
    format: formatAmount,
  },
  {
    target: 'basicPremium',
    sources: ['policy.machinery_insurance.basic_premium', 'calculations.net_premium'],
    format: formatAmount,
  },
  {
    target: 'discountAmount',
    sources: ['policy.machinery_insurance.discount_amount'],
    format: formatAmount,
  },
  { target: 'subtotal', sources: ['policy.machinery_insurance.subtotal'], format: formatAmount },
  {
    target: 'stampDuty',
    sources: ['policy.machinery_insurance.stamp_duty', 'policy.stamp_duty', 'policy.ticket_fee'],
    format: formatAmount,
  },
  {
    target: 'vatAmount',
    sources: ['policy.machinery_insurance.vat_amount', 'calculations.vat_amount'],
    format: formatAmount,
  },
  {
    target: 'vatRate',
    sources: ['policy.machinery_insurance.vat_rate', 'policy.vat_rate'],
  },
  {
    target: 'grandTotal',
    sources: ['policy.machinery_insurance.grand_total', 'calculations.total_premium'],
    format: formatAmount,
  },
  {
    target: 'itemColumns',
    resolve: machinerySpecificationColumns,
  },
  {
    target: 'itemTables',
    resolve: productionScheduleTables,
  },
  {
    target: 'insuredItems',
    resolve: machinerySpecificationRows,
  },
  { target: 'itemDeductible', sources: ['policy.machinery_insurance.item_deductible'] },
  {
    target: 'totalSumInsured',
    resolve: machinerySpecificationTotalSumInsured,
    format: formatAmount,
  },
  { target: 'exclusionStatement', sources: ['policy.machinery_insurance.exclusion_statement'] },
  {
    target: 'policyIssueDate',
    sources: [
      'policy.issue_date_ad',
      'policy.issue_date',
      'policy.machinery_insurance.policy_issue_date',
    ],
  },
  {
    target: 'witnessCompanyName',
    sources: ['policy.machinery_insurance.witness_company_name', 'insurer.company_name'],
  },
  { target: 'authorizedName', sources: ['policy.machinery_insurance.authorized_name'] },
  {
    target: 'authorizedDesignation',
    sources: ['policy.machinery_insurance.authorized_designation'],
  },
]

export function buildMachineryInsuranceScheduleData(context) {
  const premiumValues = resolvePremiumValues(context)

  return machineryInsuranceScheduleRelations.reduce((data, relation) => {
    let value = premiumValues[relation.target]
    if (value === undefined) {
      value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    }
    value = formatRelationValue(relation, value, context, 'en')
    data[relation.target] = value ?? ''
    return data
  }, {})
}

export const machineryInsuranceNepaliRelations = [
  ...scheduleInsuredPartyRelations('ne'),
  {
    target: 'riskLocation',
    resolve: (context) =>
      locationValue(
        context,
        ['risk_address_', 'risk_location_', 'location_of_insured_property_'],
        ['policy.machinery_insurance.risk_location'],
        'ne',
      ),
  },
  {
    target: 'propertyLocation',
    resolve: (context) =>
      locationValue(
        context,
        ['property_address_', 'property_location_', 'location_of_insured_property_'],
        ['policy.machinery_insurance.property_location'],
        'ne',
      ),
  },
  {
    target: 'witnessCompanyName',
    sources: ['insurer.name_np', 'policy.machinery_insurance.witness_company_name', 'insurer.company_name'],
  },
]

export const buildMachineryInsuranceNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, machineryInsuranceNepaliRelations)
