import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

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

const agentForAgency = (context) => {
  const agency = firstValue(context, ['policy.agency'])
  if (agency === '') return null

  const normalizedAgency = String(agency).trim()
  const agents = Array.isArray(context.agents) ? context.agents : []
  return (
    agents.find(
      (agent) =>
        String(agent?.id ?? '').trim() === normalizedAgency ||
        String(agent?.name ?? '').trim() === normalizedAgency,
    ) || null
  )
}

const agencyNameFor = (context) => {
  const agency = firstValue(context, ['policy.agency'])
  if (agency === '') return ''
  return String(agentForAgency(context)?.name ?? agency).trim()
}

const agentLicenseNoFor = (context) => String(agentForAgency(context)?.license_no ?? '').trim()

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

const formatPremiumLineAmount = (value) => {
  const amount = finiteAmount(value)
  if (amount === null) return formatAmount(value)

  const formatted = formatAmount(Math.abs(amount))
  return amount < 0 ? `(${formatted})` : formatted
}

const calculationRows = (context) => {
  if (Array.isArray(context?.calculationData)) return context.calculationData
  if (Array.isArray(context?.calculation_data)) return context.calculation_data
  if (Array.isArray(context?.policy?.calculation_data)) return context.policy.calculation_data
  return []
}

const calculationRowAmount = (row) =>
  finiteAmount(row?.premium_amount ?? row?.amount ?? row?.value ?? row?.rate)

const calculationRowRate = (row) => {
  const savedRate = finiteAmount(row?.rate)
  if (savedRate !== null && savedRate !== 0) return savedRate

  const expression = String(row?.custom_formula_expression || '')
  const percentage = expression.match(/[+-]?(?:\d+(?:\.\d+)?|\.\d+)\s*%/)?.[0]
  if (percentage) return finiteAmount(percentage.replace('%', ''))

  if (row?.rate_formula_type === 'custom_formula') {
    if (/\$\d+/.test(expression)) return null
    if (expression.includes('?') && expression.includes(':')) return savedRate
    return null
  }

  return savedRate === 0 ? null : savedRate
}

const isSubtotalLabel = (label) => {
  const normalized = String(label ?? '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, ' ')
    .trim()

  return /\bsub\s*total\b/.test(normalized)
}

const isNamedPremiumTotal = (label) =>
  /grand\s*total|final\s*total|total\s*premium|जम्मा/i.test(String(label ?? ''))

const lastPremiumGroupRows = (context) => {
  const rows = calculationRows(context)
  const lastFieldWithGroup = [...rows]
    .reverse()
    .find((row) => row?.row_type === 'field' && row.group_key)
  const lastGroupKey = lastFieldWithGroup?.group_key || ''

  const groupRows = rows
    .filter((row) => row?.row_type === 'field' && row.group_key === lastGroupKey)
    .map((row) => ({
      label:
        row.risk_description_resolved ||
        row.description ||
        row.risk_description ||
        row.group_label ||
        'Premium',
      rate: calculationRowRate(row),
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

const premiumSubtotalFromRows = (rows) => {
  const lastRow = rows[rows.length - 1]
  if (!lastRow) return null
  if (isNamedPremiumTotal(lastRow.label)) return lastRow.amount

  const subtotalRow = [...rows].reverse().find((row) => isSubtotalLabel(row.label))
  return subtotalRow?.amount ?? lastRow.amount
}

const DEFAULT_STAMP_DUTY = 20

const resolveStampDuty = (context) => {
  const value = firstValue(context, [
    'calculations.stamp_duty',
    'policy.machinery_loss_of_profit.stamp_duty',
    'policy.stamp_duty',
    'policy.ticket_fee',
  ])
  return finiteAmount(value) ?? DEFAULT_STAMP_DUTY
}

export const resolvePremiumValues = (context) => {
  const rows = lastPremiumGroupRows(context)
  if (!rows.length) return {}

  const subtotal = premiumSubtotalFromRows(rows)
  if (subtotal === null) return {}
  const vatRateValue = firstValue(context, [
    'calculations.vat_rate',
    'policy.machinery_loss_of_profit.vat_rate',
    'policy.vat_rate',
  ])
  const stampDuty = resolveStampDuty(context)
  const vatRate = finiteAmount(vatRateValue) ?? 13
  const vatAmount = (subtotal * vatRate) / 100
  const totalPremium = subtotal + stampDuty

  return {
    premiumLines: rows.map((row) => ({
      label: row.label,
      rate: row.rate,
      amount: formatPremiumLineAmount(row.amount),
    })),
    subtotal,
    stampDuty,
    totalPremium,
    vatRate,
    vatAmount,
    grandTotal: totalPremium + vatAmount,
  }
}

// Machinery loss-of-profit fields are placeholders until the production form is final.
// Every display target has a dedicated `policy.machinery_loss_of_profit.*` source.
export const machineryLossOfProfitScheduleRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.machinery_loss_of_profit.company_name'],
  },
  {
    target: 'companyAddress',
    sources: ['policy.machinery_loss_of_profit.company_address', 'insurer.address'],
  },
  {
    target: 'companyPhone',
    sources: ['policy.machinery_loss_of_profit.company_phone', 'insurer.phone'],
  },
  {
    target: 'companyFax',
    sources: ['policy.machinery_loss_of_profit.company_fax', 'insurer.fax'],
  },
  {
    target: 'companyEmail',
    sources: ['policy.machinery_loss_of_profit.company_email', 'insurer.email'],
  },
  {
    target: 'issueDate',
    sources: ['policy.issue_date_ad', 'policy.issue_date'],
  },
  {
    target: 'issuePlace',
    sources: [
      'policy.branch_name_english',
      'policy.machinery_loss_of_profit.issue_place',
      'policy.issue_place',
      'policy.branch_name_nepali',
      'policy.branch_name_np',
      'policy.branch_name',
    ],
  },
  {
    target: 'questionnaireDate',
    sources: ['policy.questionnaire_date_ad', 'policy.issue_date_ad'],
  },
  {
    target: 'policyNumber',
    sources: ['policy.policy_number', 'policy.machinery_loss_of_profit.policy_number'],
  },
  {
    target: 'referencePolicyNumber',
    resolve: (context) => findPrefixedPolicyValue(context, 'reference_property_policy_'),
  },
  {
    target: 'referenceAgentCode',
    sources: [
      'policy.fetched_reference_agent_code',
      'policy.reference_property_agent_code',
    ],
  },
  {
    target: 'agentNumber',
    resolve: (context) =>
      firstValue(context, ['policy.machinery_loss_of_profit.agent_number']) ||
      agentLicenseNoFor(context) ||
      firstValue(context, ['policy.agent_license_no', 'policy.agent_no']),
  },
  {
    target: 'insuredName',
    sources: [
      'client.kyc_detail.name',
      'policy.name',
      'client.c_name',
      'clientName',
      'policy.machinery_loss_of_profit.insured_name',
    ],
  },
  {
    target: 'insuredAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanentAddress',
      'client.c_address',
      'policy.machinery_loss_of_profit.insured_address',
      'client.address',
    ],
  },
  { target: 'bankFinance', sources: ['policy.bank_finance'] },
  { target: 'bankFinanceAddress', sources: ['policy.bank_finance_address'] },
  { target: 'careOf', sources: ['policy.care_of'] },
  { target: 'accountInsured', sources: ['policy.account_insured'] },
  { target: 'accountInsuredAddress', sources: ['policy.account_insured_address'] },
  {
    target: 'agency',
    resolve: (context) =>
      firstValue(context, ['policy.machinery_loss_of_profit.agency']) || agencyNameFor(context),
  },
  {
    target: 'business',
    resolve: (context) =>
      firstValue(context, ['policy.business']) ||
      findPrefixedPolicyValue(context, 'the_business_'),
  },
  { target: 'premises', resolve: (context) =>
      firstValue(context, ['policy.premises']) ||
      findPrefixedPolicyValue(context, 'the_premises_'), },
  { target: 'indemnity', resolve: (context) =>
      firstValue(context, ['policy.indemnity']) ||
      findPrefixedPolicyValue(context, 'the_indemnity_'), },
  { target: 'deductibleExcess', resolve: (context) =>
      firstValue(context, ['policy.deductible_excess']) ||
      findPrefixedPolicyValue(context, 'deductible_excess_'), },
  { target: 'totalSumInsured', resolve: (context) =>
      firstValue(context, ['policy.total_sum_insured']) ||
      findPrefixedPolicyValue(context, 'total_sum_insured_'), format: formatAmount },
  { target: 'indemnityPeriod', resolve: (context) =>
      firstValue(context, ['policy.period_of_indemnity']) ||
      findPrefixedPolicyValue(context, 'period_of_indemnity_') },
  {
    target: 'periodFrom',
    sources: ['policy.machinery_loss_of_profit.period_from', 'policy.policy_period_from'],
  },
  {
    target: 'periodTo',
    sources: ['policy.machinery_loss_of_profit.period_to', 'policy.policy_period_to'],
  },
  { target: 'perilsCovered', resolve: (context) =>
      firstValue(context, ['policy.perils_covered']) ||
      findPrefixedPolicyValue(context, 'perils_covered_') },
  { target: 'premiumLines', sources: ['policy.machinery_loss_of_profit.premium_lines'] },
  { target: 'basicPremiumRate', sources: ['policy.machinery_loss_of_profit.basic_premium_rate'] },
  {
    target: 'basicPremium',
    sources: ['policy.machinery_loss_of_profit.basic_premium', 'calculations.net_premium'],
    format: formatAmount,
  },
  { target: 'discountRate', sources: ['policy.machinery_loss_of_profit.discount_rate'] },
  {
    target: 'discountAmount',
    sources: ['policy.machinery_loss_of_profit.discount_amount'],
    format: formatAmount,
  },
  { target: 'subtotalRate', sources: ['policy.machinery_loss_of_profit.subtotal_rate'] },
  {
    target: 'subtotal',
    sources: ['policy.machinery_loss_of_profit.subtotal'],
    format: formatAmount,
  },
  {
    target: 'stampDuty',
    resolve: resolveStampDuty,
    format: formatAmount,
  },
  {
    target: 'totalPremium',
    sources: ['policy.machinery_loss_of_profit.total_premium'],
    format: formatAmount,
  },
  { target: 'vatRate', sources: ['policy.machinery_loss_of_profit.vat_rate', 'policy.vat_rate'] },
  {
    target: 'vatAmount',
    sources: ['policy.machinery_loss_of_profit.vat_amount', 'calculations.vat_amount'],
    format: formatAmount,
  },
  {
    target: 'grandTotal',
    sources: ['policy.machinery_loss_of_profit.grand_total', 'calculations.total_premium'],
    format: formatAmount,
  },
  { target: 'coverageStatement', sources: ['policy.machinery_loss_of_profit.coverage_statement'] },
  {
    target: 'witnessCompanyName',
    sources: ['policy.machinery_loss_of_profit.witness_company_name', 'insurer.company_name'],
  },
  { target: 'authorizedName', sources: ['policy.machinery_loss_of_profit.authorized_name'] },
  {
    target: 'authorizedDesignation',
    sources: ['policy.machinery_loss_of_profit.authorized_designation'],
  },
]

export function buildMachineryLossOfProfitScheduleData(context) {
  const premiumValues = resolvePremiumValues(context)

  return machineryLossOfProfitScheduleRelations.reduce((data, relation) => {
    let value = premiumValues[relation.target]
    if (value === undefined) {
      value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    }
    value = formatRelationValue(relation, value, context, 'en')
    data[relation.target] = value ?? ''
    return data
  }, {})
}

export const machineryLossOfProfitNepaliRelations = [
  {
    target: 'witnessCompanyName',
    sources: [
      'insurer.name_np',
      'policy.machinery_loss_of_profit.witness_company_name',
      'insurer.company_name',
    ],
  },
]

export const buildMachineryLossOfProfitNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, machineryLossOfProfitNepaliRelations)
