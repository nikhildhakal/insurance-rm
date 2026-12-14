import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { resolvePremiumValues } from '@/components/underwriting/templates/data/machineryLossOfProfitScheduleRelations'

// Property loss-of-profit schedule. Text fields come from the policy form and the shared policy fields,
// with `policy.property_loss_of_profit.*` as an override. The premium table comes from the calculation
// engine rows, using the same rules as the machinery loss-of-profit schedule.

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

const finiteAmount = (value) => {
  if (typeof value === 'number') return Number.isFinite(value) ? value : null
  if (typeof value !== 'string') return null

  const normalized = value.replace(/,/g, '').trim()
  if (!/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/.test(normalized)) return null

  const amount = Number(normalized)
  return Number.isFinite(amount) ? amount : null
}

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const number = finiteAmount(value)
  if (number === null) return value
  return number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

// Each display target reads its own `policy.property_loss_of_profit.*` source before shared fields.
export const propertyLossOfProfitScheduleRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.property_loss_of_profit.company_name'],
  },
  {
    target: 'companyAddress',
    sources: ['policy.property_loss_of_profit.company_address', 'insurer.address'],
  },
  {
    target: 'companyPhone',
    sources: ['policy.property_loss_of_profit.company_phone', 'insurer.phone'],
  },
  {
    target: 'companyFax',
    sources: ['policy.property_loss_of_profit.company_fax', 'insurer.fax'],
  },
  {
    target: 'companyEmail',
    sources: ['policy.property_loss_of_profit.company_email', 'insurer.email'],
  },
  {
    target: 'issueDateTime',
    sources: ['policy.property_loss_of_profit.issue_date_time', 'policy.issue_date_ad', 'policy.issue_date'],
  },
  {
    target: 'issuePlace',
    sources: [
      'policy.branch_name_english',
      'policy.property_loss_of_profit.issue_place',
      'policy.issue_place',
      'policy.branch_name_nepali',
      'policy.branch_name_np',
    ],
  },
  {
    target: 'policyNumber',
    sources: ['policy.property_loss_of_profit.policy_number', 'policy.policy_number'],
  },
  {
    target: 'insuredName',
    sources: [
      'client.kyc_detail.name',
      'policy.name',
      'client.c_name',
      'clientName',
      'policy.property_loss_of_profit.insured_name',
    ],
  },
  {
    target: 'insuredAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanentAddress',
      'client.c_address',
      'policy.property_loss_of_profit.insured_address',
      'client.address',
    ],
  },
  { target: 'careOf', sources: ['policy.care_of'] },
  { target: 'accountInsured', sources: ['policy.account_insured'] },
  { target: 'accountInsuredAddress', sources: ['policy.account_insured_address'] },
  {
    target: 'agencyName',
    resolve: (context) =>
      firstValue(context, ['policy.property_loss_of_profit.agency']) || agencyNameFor(context),
  },
  {
    target: 'agentNumber',
    resolve: (context) =>
      firstValue(context, ['policy.property_loss_of_profit.agent_number']) ||
      agentLicenseNoFor(context) ||
      firstValue(context, ['policy.agent_license_no', 'policy.agent_no']),
  },
  {
    target: 'business',
    resolve: (context) =>
      firstValue(context, ['policy.business']) || findPrefixedPolicyValue(context, 'the_business_'),
  },
  {
    target: 'premises',
    resolve: (context) =>
      firstValue(context, ['policy.premises']) || findPrefixedPolicyValue(context, 'the_premises_'),
  },
  {
    target: 'indemnity',
    resolve: (context) =>
      firstValue(context, ['policy.indemnity']) || findPrefixedPolicyValue(context, 'the_indemnity_'),
  },
  {
    target: 'deductibleExcess',
    resolve: (context) =>
      firstValue(context, ['policy.deductible_excess']) ||
      findPrefixedPolicyValue(context, 'deductible_excess_'),
  },
  {
    target: 'totalSumInsured',
    resolve: (context) =>
      firstValue(context, ['policy.total_sum_insured']) ||
      findPrefixedPolicyValue(context, 'total_sum_insured_'),
    format: formatAmount,
  },
  {
    target: 'indemnityPeriod',
    resolve: (context) =>
      firstValue(context, ['policy.period_of_indemnity']) ||
      findPrefixedPolicyValue(context, 'period_of_indemnity_'),
  },
  {
    target: 'periodFrom',
    sources: ['policy.property_loss_of_profit.period_from', 'policy.policy_period_from'],
  },
  {
    target: 'periodTo',
    sources: ['policy.property_loss_of_profit.period_to', 'policy.policy_period_to'],
  },
  {
    target: 'perilsCovered',
    resolve: (context) =>
      firstValue(context, ['policy.perils_covered']) || findPrefixedPolicyValue(context, 'perils_covered_'),
  },
  { target: 'coverageStatement', sources: ['policy.property_loss_of_profit.coverage_statement'] },
  {
    target: 'witnessCompanyName',
    sources: ['policy.property_loss_of_profit.witness_company_name', 'insurer.company_name'],
  },
  { target: 'authorizedName', sources: ['policy.property_loss_of_profit.authorized_name'] },
  {
    target: 'authorizedDesignation',
    sources: ['policy.property_loss_of_profit.authorized_designation'],
  },
]

export function buildPropertyLossOfProfitScheduleData(context) {
  const premium = resolvePremiumValues(context)

  const data = propertyLossOfProfitScheduleRelations.reduce((accumulator, relation) => {
    const value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    accumulator[relation.target] = formatRelationValue(relation, value, context, 'en') ?? ''
    return accumulator
  }, {})

  // Premium table: engine rows first, then the fixed stamp duty, total, VAT and grand total.
  data.premiumLines = premium.premiumLines ?? []
  data.subtotal = formatAmount(premium.subtotal)
  data.stampDuty = formatAmount(premium.stampDuty)
  data.total = formatAmount(premium.totalPremium)
  data.vatRate = premium.vatRate === undefined ? '' : String(premium.vatRate)
  data.vatAmount = formatAmount(premium.vatAmount)
  data.grandTotal = formatAmount(premium.grandTotal)
  return data
}

export const propertyLossOfProfitNepaliRelations = [
  {
    target: 'witnessCompanyName',
    sources: [
      'insurer.name_np',
      'policy.property_loss_of_profit.witness_company_name',
      'insurer.company_name',
    ],
  },
]

export const buildPropertyLossOfProfitNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, propertyLossOfProfitNepaliRelations)
