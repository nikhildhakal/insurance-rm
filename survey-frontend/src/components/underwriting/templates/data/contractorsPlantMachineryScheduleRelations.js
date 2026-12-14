import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { scheduleInsuredPartyRelations } from '@/components/underwriting/templates/data/scheduleInsuredPartyRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { formatAddressParts } from '@/lib/addressText'
import { isPolicyFieldVisible, isPolicyTableColumnVisible } from '@/lib/policyUtils'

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
  const match = Object.entries(policy).find(
    ([key, value]) => key.startsWith(prefix) && value !== undefined && value !== null && value !== '',
  )
  return match?.[1] ?? ''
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
      suffix.includes('province') ? (suffix.includes('id') ? 'province_id' : 'province_name') :
        suffix.includes('district') ? (suffix.includes('id') ? 'district_id' : 'district_name') :
          suffix.includes('local_level') || suffix.includes('municipality')
            ? (suffix.includes('id') ? 'local_level_id' : 'local_level_name') :
              suffix.includes('ward') ? 'ward_no' :
                suffix.includes('house') ? 'house_no' :
                  suffix.includes('tole') || suffix.includes('street') ? 'tole' : null
    if (addressKey) address[addressKey] = value
  }

  return Object.keys(address).length ? address : ''
}

const locationValue = (context, language) => {
  const value =
    prefixedAddressValue(context, 'location_of_insured_property_') ||
    findPrefixedPolicyValue(context, 'location_of_insured_property_') ||
    firstValue(context, ['policy.contractors_plant_machinery.risk_location'])
  return formatAddressParts(value, context?.addressLookups, language) || value
}

const propertyDescriptionValue = (context) =>
  findPrefixedPolicyValue(context, 'brief_description_of_equipment_') ||
  firstValue(context, ['policy.contractors_plant_machinery.property_description'])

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
    'policy.contractors_plant_machinery.stamp_duty',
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
    'policy.contractors_plant_machinery.vat_rate',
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
    premiumSubtotal,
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

const PLANT_SPECIFICATION_FIELD_PREFIX = 'specification_of_machinary_plant_insured_a_'
const TABLE_COLUMN_WIDTHS = new Set(['small', 'medium', 'large'])

const tableColumnWidth = (width) => {
  const normalizedWidth = String(width ?? '').toLowerCase()
  return TABLE_COLUMN_WIDTHS.has(normalizedWidth) ? normalizedWidth : 'medium'
}

const plantSpecificationFields = (context) => {
  const productionFields = Array.isArray(context?.productionFields) ? context.productionFields : []

  return productionFields.filter(
    (field) =>
      String(field?.control ?? '').toLowerCase() === 'table' &&
      String(field?.value ?? '').startsWith(PLANT_SPECIFICATION_FIELD_PREFIX) &&
      ![true, 1, '1', 'true'].includes(field.hidden),
  )
}

const plantSpecificationField = (context) => plantSpecificationFields(context)[0]

const plantSpecificationColumns = (context, field = plantSpecificationField(context)) => {
  const columns = field?.columns
  if (!Array.isArray(columns)) return []

  return columns
    .filter((column) => column?.value && ![true, 1, '1', 'true'].includes(column.hidden))
    .map((column) => ({
      key: column.value,
      label: column.label || column.value,
      labelNp: column.label_np || '',
      control: column.control,
      numeric: column.type !== 'year' && Boolean(column.numeric || column.type === 'number'),
      width: tableColumnWidth(column.width),
    }))
}

const plantSpecificationRows = (context) => {
  const field = plantSpecificationField(context)
  if (field && Array.isArray(context?.policy?.[field.value])) {
    return context.policy[field.value]
  }

  return formatInsuredItems(
    firstValue(context, ['policy.contractors_plant_machinery.insured_items']),
  )
}

const numericColumnTotal = (rows, key) =>
  rows.reduce((total, row) => {
    const amount = finiteAmount(row?.[key])
    return total + (amount ?? 0)
  }, 0)

const formatColumnTotal = (value) => {
  const amount = finiteAmount(value)
  return amount === null
    ? ''
    : amount.toLocaleString('en-IN', { maximumFractionDigits: 20 })
}

const isNumericColumn = (column) =>
  column?.type !== 'year' && Boolean(column?.numeric || column?.type === 'number')

export const productionScheduleTables = (context) => {
  const fields = Array.isArray(context?.productionFields) ? context.productionFields : []
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}

  return fields
    .filter(
      (field) =>
        String(field?.control ?? '').toLowerCase() === 'table' &&
        field.value &&
        ![true, 1, '1', 'true'].includes(field.hidden) &&
        isPolicyFieldVisible(field, policy, fields),
    )
    .map((field) => {
      const rows = Array.isArray(policy[field.value]) ? policy[field.value] : []
      const columns = (Array.isArray(field.columns) ? field.columns : [])
        .filter(
          (column) =>
            column?.value &&
            ![true, 1, '1', 'true'].includes(column.hidden) &&
            isPolicyTableColumnVisible(column, policy, field, fields, rows),
        )
        .map((column) => ({
          key: column.value,
          label: column.label || column.value,
          labelNp: column.label_np || '',
          control: column.control,
          numeric: isNumericColumn(column),
          width: tableColumnWidth(column.width),
        }))

      const totalForColumn = (column) => {
        const savedTotal = policy[`total_${column.key}`]
        return savedTotal !== undefined && savedTotal !== null && savedTotal !== ''
          ? savedTotal
          : numericColumnTotal(rows, column.key)
      }
      const numericTotals = Object.fromEntries(
        columns.filter(isNumericColumn).map((column) => [column.key, totalForColumn(column)]),
      )
      const sumInsuredColumn = [...columns]
        .reverse()
        .find(
          (column) =>
            isNumericColumn(column) &&
            /sum[_\s-]?(insured|assured)/i.test(`${column.key} ${column.label}`),
        )
      const explicitTotal = policy[`${field.value}_total_sum_insured`]

      if (sumInsuredColumn) {
        sumInsuredColumn.numeric = true
        const total = explicitTotal !== undefined && explicitTotal !== null && explicitTotal !== ''
          ? explicitTotal
          : totalForColumn(sumInsuredColumn)
        numericTotals[sumInsuredColumn.key] = total
      }

      const plantSpecification = String(field.value).startsWith(PLANT_SPECIFICATION_FIELD_PREFIX)

      return {
        key: field.value,
        title: field.label || field.value,
        titleNp: field.label_np || '',
        columns,
        rows,
        numericTotals: Object.fromEntries(
          Object.entries(numericTotals).map(([key, total]) => [key, formatColumnTotal(total)]),
        ),
        totalLabel: field.totalLabel || 'Total',
        showTotal: columns.some(isNumericColumn) || Boolean(sumInsuredColumn),
        totalSumInsured:
          explicitTotal ??
          (plantSpecification ? plantSpecificationTotalSumInsured(context) : ''),
      }
    })
    .filter((table) => table.columns.length)
}

const plantSpecificationTotalSumInsured = (context) => {
  const fieldValue = plantSpecificationField(context)?.value
  if (fieldValue) {
    const total = context?.policy?.[`${fieldValue}_total_sum_insured`]
    if (total !== undefined && total !== null && total !== '') return total

    const sumInsuredColumn = [...plantSpecificationColumns(context)]
      .reverse()
      .find(
        (column) =>
          isNumericColumn(column) &&
          /sum[_\s-]?(insured|assured)/i.test(`${column.key} ${column.label}`),
      )
    const savedColumnTotal = sumInsuredColumn
      ? context?.policy?.[`total_${sumInsuredColumn.key}`]
      : undefined
    if (savedColumnTotal !== undefined && savedColumnTotal !== null && savedColumnTotal !== '') {
      return savedColumnTotal
    }
  }

  return firstValue(context, [
    'policy.contractors_plant_machinery.total_sum_insured',
    'policy.sum_insured',
  ])
}

// Contractors Plant & Machinery fields are placeholders until its production form is
// final. Every target has a dedicated `policy.contractors_plant_machinery.*` source.
export const contractorsPlantMachineryScheduleRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.contractors_plant_machinery.company_name'],
  },
  {
    target: 'companyAddress',
    sources: ['policy.contractors_plant_machinery.company_address', 'insurer.address'],
  },
  {
    target: 'companyPhone',
    sources: ['policy.contractors_plant_machinery.company_phone', 'insurer.phone'],
  },
  {
    target: 'companyFax',
    sources: ['policy.contractors_plant_machinery.company_fax', 'insurer.fax'],
  },
  {
    target: 'companyEmail',
    sources: ['policy.contractors_plant_machinery.company_email', 'insurer.email'],
  },
  {
    target: 'policyNumber',
    sources: ['policy.contractors_plant_machinery.policy_number', 'policy.policy_number'],
  },
  { target: 'policyBill', sources: ['policy.contractors_plant_machinery.policy_bill'] },
  {
    target: 'agentNumber',
    resolve: (context) =>
      firstValue(context, ['policy.contractors_plant_machinery.agent_number']) ||
      agentLicenseNoFor(context) ||
      firstValue(context, ['policy.agent_license_no', 'policy.agent_no']),
  },
  { target: 'endorsements', sources: ['policy.contractors_plant_machinery.endorsements'] },
  {
    target: 'periodFrom',
    sources: ['policy.contractors_plant_machinery.period_from', 'policy.policy_period_from'],
  },
  {
    target: 'periodTo',
    sources: ['policy.contractors_plant_machinery.period_to', 'policy.policy_period_to'],
  },
  {
    target: 'issuedTime',
    sources: ['policy.contractors_plant_machinery.issued_time', 'policy.issue_time'],
  },
  {
    target: 'insuredName',
    sources: [
      'client.kyc_detail.name',
      'policy.name',
      'client.c_name',
      'clientName',
      'policy.contractors_plant_machinery.insured_name',
    ],
  },
  {
    target: 'insuredAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanentAddress',
      'client.c_address',
      'policy.contractors_plant_machinery.insured_address',
      'client.address',
    ],
  },
  { target: 'accountInsured', sources: ['policy.account_insured'] },
  { target: 'accountInsuredAddress', sources: ['policy.account_insured_address'] },
  { target: 'careOf', sources: ['policy.care_of'] },
  ...scheduleInsuredPartyRelations('en'),
  {
    target: 'riskLocation',
    resolve: (context) => locationValue(context, 'en'),
  },
  {
    target: 'propertyDescription',
    resolve: propertyDescriptionValue,
  },
  {
    target: 'annualPremium',
    sources: ['policy.contractors_plant_machinery.annual_premium'],
    format: formatAmount,
  },
  { target: 'premiumLines', sources: ['policy.contractors_plant_machinery.premium_lines'] },
  {
    target: 'basicPremium',
    sources: ['policy.contractors_plant_machinery.basic_premium', 'calculations.net_premium'],
    format: formatAmount,
  },
  {
    target: 'discountAmount',
    sources: ['policy.contractors_plant_machinery.discount_amount'],
    format: formatAmount,
  },
  {
    target: 'premiumSubtotal',
    sources: ['policy.contractors_plant_machinery.premium_subtotal'],
    format: formatAmount,
  },
  {
    target: 'rsdMdStPremium',
    sources: ['policy.contractors_plant_machinery.rsd_md_st_premium'],
    format: formatAmount,
  },
  {
    target: 'riskSubtotal',
    sources: ['policy.contractors_plant_machinery.risk_subtotal'],
    format: formatAmount,
  },
  {
    target: 'stampDuty',
    sources: [
      'policy.contractors_plant_machinery.stamp_duty',
      'policy.stamp_duty',
      'policy.ticket_fee',
    ],
    format: formatAmount,
  },
  {
    target: 'vatAmount',
    sources: ['policy.contractors_plant_machinery.vat_amount', 'calculations.vat_amount'],
    format: formatAmount,
  },
  {
    target: 'vatRate',
    sources: ['policy.contractors_plant_machinery.vat_rate', 'policy.vat_rate'],
  },
  {
    target: 'grandTotal',
    sources: ['policy.contractors_plant_machinery.grand_total', 'calculations.total_premium'],
    format: formatAmount,
  },
  {
    target: 'itemColumns',
    resolve: plantSpecificationColumns,
  },
  {
    target: 'itemTables',
    resolve: productionScheduleTables,
  },
  {
    target: 'insuredItems',
    resolve: plantSpecificationRows,
  },
  { target: 'itemDeductible', sources: ['policy.contractors_plant_machinery.item_deductible'] },
  {
    target: 'totalSumInsured',
    resolve: plantSpecificationTotalSumInsured,
    format: formatAmount,
  },
  { target: 'transferNote', sources: ['policy.contractors_plant_machinery.transfer_note'] },
  {
    target: 'policyIssueDate',
    sources: [
      'policy.issue_date_ad',
      'policy.issue_date',
      'policy.contractors_plant_machinery.policy_issue_date',
    ],
  },
  {
    target: 'witnessCompanyName',
    sources: ['policy.contractors_plant_machinery.witness_company_name', 'insurer.company_name'],
  },
  { target: 'authorizedName', sources: ['policy.contractors_plant_machinery.authorized_name'] },
  {
    target: 'authorizedDesignation',
    sources: ['policy.contractors_plant_machinery.authorized_designation'],
  },
]

export function buildContractorsPlantMachineryScheduleData(context) {
  const premiumValues = resolvePremiumValues(context)

  return contractorsPlantMachineryScheduleRelations.reduce((data, relation) => {
    let value = premiumValues[relation.target]
    if (value === undefined) {
      value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    }
    value = formatRelationValue(relation, value, context, 'en')
    data[relation.target] = value ?? ''
    return data
  }, {})
}

export const contractorsPlantMachineryNepaliRelations = [
  ...scheduleInsuredPartyRelations('ne'),
  {
    target: 'riskLocation',
    resolve: (context) => locationValue(context, 'ne'),
  },
  {
    target: 'propertyDescription',
    resolve: propertyDescriptionValue,
  },
  {
    target: 'witnessCompanyName',
    sources: [
      'insurer.name_np',
      'policy.contractors_plant_machinery.witness_company_name',
      'insurer.company_name',
    ],
  },
]

export const buildContractorsPlantMachineryNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, contractorsPlantMachineryNepaliRelations)
