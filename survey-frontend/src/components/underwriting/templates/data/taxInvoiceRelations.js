import { formatScheduleDate } from '@/lib/dateFormats'
import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { buildMotorcycleScheduleData } from './motorcycleScheduleRelations'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const agentForAgency = (context) => {
  const agency = firstValue(context, ['policy.agency'])
  if (agency === '') return null

  const normalizedAgency = String(agency).trim()
  return (
    (Array.isArray(context.agents) ? context.agents : []).find(
      (agent) =>
        String(agent?.id ?? '').trim() === normalizedAgency ||
        String(agent?.name ?? '').trim() === normalizedAgency,
    ) || null
  )
}

const numericValue = (value) => {
  const number = Number(String(value ?? '').replace(/,/g, ''))
  return Number.isFinite(number) ? number : 0
}

const sumInsured = (context) => {
  const calculated = firstValue(context, [
    'calculations.sum_insured',
    'calculations.total_declared_value',
    'calculations.totalDeclaredValue',
  ])
  if (calculated !== '') return calculated

  return (
    numericValue(context.policy?.declared_price_excluding_others_goods) +
    numericValue(context.policy?.declared_value_of_others_property)
  )
}

const periodText = (context) => {
  const direct = firstValue(context, ['policy.policy_period'])
  if (direct) return direct

  // Dates in the company's date format (Company Settings).
  const from = formatScheduleDate(firstValue(context, ['policy.policy_period_from']))
  const to = formatScheduleDate(firstValue(context, ['policy.policy_period_to']))
  if (from || to) return `${from || ''} देखि ${to || ''} सम्म`

  return ''
}

const periodFrom = (context) =>
  firstValue(context, ['policy.policy_period_from', 'policy.period_from', 'policy.policyPeriodFrom'])

const periodTo = (context) =>
  firstValue(context, ['policy.policy_period_to', 'policy.period_to', 'policy.policyPeriodTo'])

const insuredNameAddress = (context) => {
  // Keep fixed positions so the template can combine each name/address pair.
  return [
    firstValue(context, ['policy.bank_finance_np', 'policy.bank_finance']),
    firstValue(context, ['policy.bank_finance_address_np', 'policy.bank_finance_address', 'client.permanentAddressNp', 'client.permanent_address_np', 'policy.insured_address_np', 'policy.permanent_address_np', 'client.c_address']),
    firstValue(context, ['client.kyc_detail.name_np', 'policy.name_nepali', 'policy.name_np', 'client.kyc_name_np', 'client.kyc_name_en', 'client.c_name', 'clientName']),
    firstValue(context, ['client.permanentAddressNp', 'client.permanent_address_np', 'policy.insured_address_np', 'policy.permanent_address_np', 'client.c_address']),
  ]
}

export const taxInvoiceRelations = [
  { target: 'logoUrl', sources: ['insurer.logo_url'] },
  { target: 'stampUrl', sources: ['insurer.stamp_url'] },
  { target: 'signatureUrl', sources: ['insurer.signature_url'] },
  { target: 'companyName', sources: ['insurer.name_np', 'insurer.company_name_nepali', 'insurer.company_name_np', 'insurer.company_name', 'insurer.name'] },
  { target: 'companyAddress', sources: ['insurer.address_np', 'insurer.company_address_np', 'insurer.address'] },
  { target: 'phone', sources: ['insurer.phone', 'insurer.phone_no', 'insurer.telephone'] },
  { target: 'fax', sources: ['insurer.fax'] },
  { target: 'email', sources: ['insurer.email'] },
  { target: 'website', sources: ['insurer.website'] },
  {
    target: 'invoiceNumber',
    sources: [
      'policy.invoice_number',
      'policy.invoiceNumber',
      'policy.invoice_no',
      'policy.receipt_number',
    ],
  },
  {
    target: 'insurerPan',
    sources: ['policy.insurer_pan', 'insurer.pan', 'insurer.pan_no', 'insurer.pan_number'],
  },
  {
    target: 'insuredPan',
    sources: [
      'client.kyc_detail.pan_vat_no',
      'policy.insured_pan',
      'policy.insuredPan',
      'client.pan',
      'client.pan_no',
    ],
  },
  { target: 'hscode', sources: ['policy.hs_code', 'policy.hscode'] },
  {
    target: 'guaranteeNo',
    sources: ['policy.guarantee_no', 'policy.guaranteeNo', 'policy.guarantee_number'],
  },
  { target: 'guaranteeBank', sources: ['policy.guarantee_bank', 'policy.guaranteeBank'] },
  { target: 'cashAmount', sources: ['policy.by_cash', 'policy.cash_amount', 'policy.cashAmount'] },
  {
    target: 'chequeAmount',
    sources: ['policy.by_cheque', 'policy.cheque_amount', 'policy.chequeAmount'],
  },
  { target: 'chequeNo', sources: ['policy.cheque_no', 'policy.chequeNo'] },
  { target: 'chequeBank', sources: ['policy.cheque_bank', 'policy.chequeBank'] },
  { target: 'footerText', sources: ['policy.footer_text', 'policy.footerText'] },
  { target: 'remarks', sources: ['policy.remarks'] },
  { target: 'insuredNameAddress', resolve: insuredNameAddress },
  { target: 'policyNumber', sources: ['policy.policy_number', 'policy.policyNumber'] },
  { target: 'documentNo', sources: ['policy.document_no'] },
  { target: 'isApproved', sources: ['policy.is_approved'] },
  { target: 'policyNo', sources: ['policy.policyNumber', 'policy.policy_number'] },
  { target: 'sumInsured', resolve: sumInsured },
  { target: 'periodText', resolve: periodText },
  { target: 'periodFrom', resolve: periodFrom },
  { target: 'periodTo', resolve: periodTo },
  { target: 'premiumLines', resolve: (context) => context.schedule?.premiumLines || [] },
  { target: 'premiumSubtotal', resolve: (context) => context.schedule?.premiumSubtotal || '' },
  { target: 'vatRate', resolve: (context) => context.schedule?.vatRate || 13 },
  { target: 'vatAmount', resolve: (context) => context.schedule?.vatAmount || '' },
  {
    target: 'ticketFee',
    resolve: (context) =>
      context.schedule?.ticketFee ?? firstValue(context, ['calculations.stamp_duty']) ?? '',
  },
  {
    target: 'stampDuty',
    resolve: (context) =>
      context.schedule?.ticketFee ?? firstValue(context, ['calculations.stamp_duty']) ?? '',
  },
  { target: 'grandTotal', resolve: (context) => context.schedule?.totalPremium || '' },
  { target: 'receivedAmount', resolve: (context) => context.schedule?.totalPremium || '' },
  { target: 'issuedDate', sources: ['policy.issue_date_ad', 'policy.issue_date'] },
  { target: 'issuedDateBs', sources: ['policy.issue_date_bs'], format: (value) => formatScheduleDate(value, 'bs') },
  // Receipt "Policy date": the policy's issue date.
  { target: 'policyDate', sources: ['policy.issue_date_ad', 'policy.issue_date'] },
  {
    target: 'agentCode',
    resolve: (context) =>
      agentForAgency(context)?.license_no ||
      firstValue(context, [
        'policy.agent_license_no',
        'policy.insurance_agent_details',
        'policy.agency',
      ]),
  },
  {
    target: 'agentDetails',
    resolve: (context) => {
      const agent = agentForAgency(context)
      if (!agent) return firstValue(context, ['policy.insurance_agent_details', 'policy.agency'])
      return [agent.name, agent.license_no].filter(Boolean).join(' - ')
    },
  },
]

export function buildTaxInvoiceData(context) {
  const schedule = buildMotorcycleScheduleData(context)
  return taxInvoiceRelations.reduce((data, relation) => {
    const value = relation.resolve
      ? relation.resolve({ ...context, schedule })
      : firstValue(context, relation.sources)
    data[relation.target] = formatRelationValue(relation, value ?? '', context, 'en') ?? ''
    return data
  }, {})
}
