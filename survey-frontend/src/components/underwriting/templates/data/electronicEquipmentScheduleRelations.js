import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { scheduleInsuredPartyRelations } from '@/components/underwriting/templates/data/scheduleInsuredPartyRelations'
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
    const addressKey = suffix.includes('province')
      ? suffix.includes('id') ? 'province_id' : 'province_name'
      : suffix.includes('district')
        ? suffix.includes('id') ? 'district_id' : 'district_name'
        : suffix.includes('local_level') || suffix.includes('municipality')
          ? suffix.includes('id') ? 'local_level_id' : 'local_level_name'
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

const insuredPropertyLocation = (context, language) => {
  const location =
    prefixedAddressValue(context, 'location_of_insured_property_') ||
    findPrefixedPolicyValue(context, 'location_of_insured_property_') ||
    firstValue(context, [
      'policy.location_of_insured_property',
      'policy.electronic_equipment.location_of_insured_property',
    ])

  return formatAddressParts(location, context?.addressLookups, language) || location
}

const propertyAddressValue = (context, language) =>
  insuredPropertyLocation(context, language) ||
  formatAddressParts(
    prefixedAddressValue(context, 'property_address_') ||
      findPrefixedPolicyValue(context, 'property_address_') ||
      firstValue(context, ['policy.electronic_equipment.property_address']),
    context?.addressLookups,
    language,
  ) ||
  findPrefixedPolicyValue(context, 'property_address_') ||
  firstValue(context, ['policy.electronic_equipment.property_address'])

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

const numericValue = (value) => {
  const number = Number(
    String(value ?? '')
      .replace(/,/g, '')
      .replace(/[^\d.-]/g, ''),
  )
  return Number.isFinite(number) ? number : 0
}

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  return numericValue(value).toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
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

  if (visibleRows.length === 2 && Math.abs(visibleRows[0].amount - visibleRows[1].amount) < 0.005) {
    return visibleRows.slice(0, 1)
  }

  return visibleRows
}

const DEFAULT_STAMP_DUTY = 20

const resolveStampDuty = (context) => {
  const value = firstValue(context, [
    'calculations.stamp_duty',
    'policy.electronic_equipment.stamp_duty',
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
    'policy.electronic_equipment.vat_rate',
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

const formatEquipmentItems = (items) => {
  if (!Array.isArray(items)) return []

  return items.map((item, index) => ({
    itemNumber: item?.item_number ?? item?.item_no ?? index + 1,
    quantity: item?.quantity ?? '',
    description: item?.description ?? item?.equipment_description ?? '',
    manufactureYear: item?.manufacture_year ?? item?.year ?? '',
    deductible: item?.deductible ?? '',
    sumInsured: formatAmount(item?.sum_insured ?? item?.amount ?? ''),
  }))
}

const EQUIPMENT_SPECIFICATION_FIELD_PREFIX = 'specification_of_electronics_equipments_'
const TABLE_COLUMN_WIDTHS = new Set(['small', 'medium', 'large'])

const tableColumnWidth = (width) => {
  const normalizedWidth = String(width ?? '').toLowerCase()
  return TABLE_COLUMN_WIDTHS.has(normalizedWidth) ? normalizedWidth : 'medium'
}

const equipmentSpecificationField = (context) => {
  const productionFields = Array.isArray(context?.productionFields) ? context.productionFields : []

  return productionFields.find(
    (field) =>
      String(field?.control ?? '').toLowerCase() === 'table' &&
      String(field?.value ?? '').startsWith(EQUIPMENT_SPECIFICATION_FIELD_PREFIX),
  )
}

const equipmentSpecificationColumns = (context) => {
  const columns = equipmentSpecificationField(context)?.columns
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

const equipmentSpecificationRows = (context) => {
  const field = equipmentSpecificationField(context)
  if (field && Array.isArray(context?.policy?.[field.value])) {
    return context.policy[field.value]
  }

  return formatEquipmentItems(firstValue(context, ['policy.electronic_equipment.equipment_items']))
}

const equipmentSpecificationTotalSumInsured = (context) => {
  const fieldValue = equipmentSpecificationField(context)?.value
  if (fieldValue) {
    const total = context?.policy?.[`${fieldValue}_total_sum_insured`]
    if (total !== undefined && total !== null && total !== '') return total
  }

  return firstValue(context, [
    'policy.electronic_equipment.total_sum_insured',
    'policy.sum_insured',
  ])
}

const MAX_DYNAMIC_TABLES = 3
const isHiddenField = (value) => [true, 1, '1', 'true'].includes(value)

// The total sits under the table's sum insured column. With several such columns (item sum
// insured and sum insured) the last one is the line total.
const totalColumnOf = (columns) =>
  [...columns]
    .reverse()
    .find((column) => /sum[_\s-]?(insured|assured)/i.test(`${column.key} ${column.label}`))

const scheduleDynamicTables = (context) =>
  (Array.isArray(context?.productionFields) ? context.productionFields : [])
    .filter(
      (field) =>
        String(field?.control ?? '').toLowerCase() === 'table' &&
        field.value &&
        !isHiddenField(field.hidden),
    )
    .map((field) => {
      const columns = (Array.isArray(field.columns) ? field.columns : [])
        .filter((column) => column?.value && !isHiddenField(column.hidden))
        .map((column) => ({
          key: column.value,
          label: column.label || column.value,
          labelNp: column.label_np || '',
          numeric: Boolean(column.numeric || column.type === 'number'),
          width: tableColumnWidth(column.width),
        }))
      const rows = Array.isArray(context?.policy?.[field.value]) ? context.policy[field.value] : []
      const totalKey = totalColumnOf(columns)?.key || ''
      const total = totalKey
        ? formatAmount(rows.reduce((sum, row) => sum + numericValue(row?.[totalKey] ?? 0), 0))
        : ''
      return {
        key: field.value,
        title: field.label || field.value,
        titleNp: field.label_np || '',
        columns,
        rows,
        totalKey,
        total,
      }
    })
    .filter((table) => table.columns.length)
    .slice(0, MAX_DYNAMIC_TABLES)

// Electronic-equipment production fields are still placeholders. Every target has a
// dedicated `policy.electronic_equipment.*` source ready to be replaced by final fields.
export const electronicEquipmentScheduleRelations = [
  { target: 'companyName', sources: ['insurer.company_name', 'policy.electronic_equipment.company_name'] },
  {
    target: 'companyAddress',
    sources: ['policy.electronic_equipment.company_address', 'insurer.address'],
  },
  {
    target: 'companyPhone',
    sources: ['policy.electronic_equipment.company_phone', 'insurer.phone'],
  },
  { target: 'companyFax', sources: ['policy.electronic_equipment.company_fax', 'insurer.fax'] },
  {
    target: 'companyEmail',
    sources: ['policy.electronic_equipment.company_email', 'insurer.email'],
  },
  {
    target: 'issueDate',
    sources: [
      'policy.issue_date_ad',
      'policy.issue_date',
      'policy.electronic_equipment.issue_date',
    ],
  },
  {
    target: 'issuePlace',
    sources: ['policy.branch_name_english', 'policy.electronic_equipment.issue_place', 'policy.issue_place', 'policy.branch_name_nepali', 'policy.branch_name_np', 'policy.branch_name'],
  },
  {
    target: 'questionnaireDate',
    sources: [
      'policy.issue_date_ad',
      'policy.issue_date',
      'policy.electronic_equipment.issue_date',
      'policy.electronic_equipment.questionnaire_date',
      'policy.questionnaire_date_ad',
    ],
  },
  {
    target: 'policyNumber',
    sources: ['policy.electronic_equipment.policy_number', 'policy.policy_number'],
  },
  {
    target: 'agentNumber',
    resolve: (context) =>
      firstValue(context, ['policy.electronic_equipment.agent_number']) ||
      agentLicenseNoFor(context) ||
      firstValue(context, ['policy.agent_license_no', 'policy.agent_no']),
  },
  { target: 'endorsements', sources: ['policy.electronic_equipment.endorsements'] },
  { target: 'premiumLines', sources: ['policy.electronic_equipment.premium_lines'] },
  {
    target: 'basicPremium',
    sources: ['policy.electronic_equipment.basic_premium', 'calculations.net_premium'],
    format: formatAmount,
  },
  {
    target: 'stampDuty',
    sources: ['policy.electronic_equipment.stamp_duty', 'policy.stamp_duty', 'policy.ticket_fee'],
    format: formatAmount,
  },
  {
    target: 'vatAmount',
    sources: ['policy.electronic_equipment.vat_amount', 'calculations.vat_amount'],
    format: formatAmount,
  },
  {
    target: 'vatRate',
    sources: ['policy.electronic_equipment.vat_rate', 'policy.vat_rate'],
  },
  {
    target: 'grandTotal',
    sources: ['policy.electronic_equipment.grand_total', 'calculations.total_premium'],
    format: formatAmount,
  },
  { target: 'annualPremium', sources: ['policy.electronic_equipment.annual_premium'] },
  {
    target: 'insuredName',
    sources: [
      'client.kyc_detail.name',
      'policy.name',
      'client.c_name',
      'clientName',
      'policy.electronic_equipment.insured_name',
    ],
  },
  {
    target: 'insuredAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanentAddress',
      'client.c_address',
      'policy.electronic_equipment.insured_address',
      'client.address',
    ],
  },
  { target: 'accountInsured', sources: ['policy.account_insured'] },
  { target: 'accountInsuredAddress', sources: ['policy.account_insured_address'] },
  { target: 'careOf', sources: ['policy.care_of'] },
  ...scheduleInsuredPartyRelations('en'),
  {
    target: 'propertyAddress',
    resolve: (context) => propertyAddressValue(context, 'en'),
  },
  {
    target: 'periodFrom',
    sources: ['policy.electronic_equipment.period_from', 'policy.policy_period_from'],
  },
  {
    target: 'periodTo',
    sources: ['policy.electronic_equipment.period_to', 'policy.policy_period_to'],
  },
  {
    target: 'issuedTime',
    sources: ['policy.electronic_equipment.issued_time', 'policy.issue_time'],
    format: formatTime,
  },
  { target: 'dynamicTables', resolve: scheduleDynamicTables },
  {
    target: 'equipmentColumns',
    resolve: equipmentSpecificationColumns,
  },
  {
    target: 'equipmentItems',
    resolve: equipmentSpecificationRows,
  },
  { target: 'equipmentDeductible', sources: ['policy.electronic_equipment.equipment_deductible'] },
  {
    target: 'totalSumInsured',
    resolve: equipmentSpecificationTotalSumInsured,
    format: formatAmount,
  },
  {
    target: 'policyIssueDate',
    sources: [
      'policy.issue_date_ad',
      'policy.issue_date',
      'policy.electronic_equipment.policy_issue_date',
    ],
  },
  {
    target: 'witnessCompanyName',
    sources: ['policy.electronic_equipment.witness_company_name', 'insurer.company_name'],
  },
  { target: 'authorizedName', sources: ['policy.electronic_equipment.authorized_name'] },
  {
    target: 'authorizedDesignation',
    sources: ['policy.electronic_equipment.authorized_designation'],
  },
]

export function buildElectronicEquipmentScheduleData(context) {
  const premiumValues = resolvePremiumValues(context)

  return electronicEquipmentScheduleRelations.reduce((data, relation) => {
    let value = premiumValues[relation.target]
    if (value === undefined) {
      value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    }
    value = formatRelationValue(relation, value, context, 'en')
    data[relation.target] = value ?? ''
    return data
  }, {})
}

export const electronicEquipmentNepaliRelations = [
  ...scheduleInsuredPartyRelations('ne'),
  {
    target: 'propertyAddress',
    resolve: (context) => propertyAddressValue(context, 'ne'),
  },
  {
    target: 'witnessCompanyName',
    sources: ['insurer.name_np', 'policy.electronic_equipment.witness_company_name', 'insurer.company_name'],
  },
]

export const buildElectronicEquipmentNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, electronicEquipmentNepaliRelations)
