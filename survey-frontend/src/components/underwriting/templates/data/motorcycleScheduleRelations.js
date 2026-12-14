import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { resolvePolicyFormFieldsForSchedule } from '@/components/policies/data/policyFormFields'
import { formatNepaliAmount, numericValue } from '@/lib/nepaliNumbers'
import { resolveScheduleAgentCode } from '@/components/underwriting/templates/data/agentScheduleIdentity'
import { policyFormFieldCatalog } from '@/components/policies/data/policyFormFields'
import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const agentDetails = (context) => resolveScheduleAgentCode(context)

const selectedBank = (context) => {
  const selected = firstValue(context, ['policy.bank_finance_id', 'policy.bank_finance'])
  if (selected === '') return null

  const normalized = String(selected).trim()
  return (Array.isArray(context.banks) ? context.banks : []).find(
    (bank) =>
      String(bank?.id ?? '').trim() === normalized ||
      String(bank?.bank_name ?? '').trim() === normalized,
  )
}

const bankFinance = (context) =>
  selectedBank(context)?.bank_name_np ||
  firstValue(context, ['policy.bank_finance_np', 'policy.bank_finance'])

const bankFinanceAddress = (context) =>
  selectedBank(context)?.address_np ||
  firstValue(context, ['policy.bank_finance_address_np', 'policy.bank_finance_address'])

const formatAmount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  return formatNepaliAmount(value)
}

const DEFAULT_VAT_RATE = 13
const DEFAULT_TICKET_FEE = 20

const premiumRows = (context) => (Array.isArray(context.riskPremium) ? context.riskPremium : [])
const rowAmount = (row) => row.amount ?? row.premium_amount ?? row.value ?? ''
const groupLabel = (row) => row.description || row.group_label || row.risk_description || ''

const summarizedPremiumGroups = (groups) => {
  const populatedGroups = groups.filter((group) => group.label && group.fields.length)
  const lines = populatedGroups.map((group) => {
    // Use the explicit subtotal instead of the last row. The last row is
    // commonly Net Premium, Direct Discount, or another adjustment.
    const subtotalField = [...group.fields]
      .reverse()
      .find((row) => /sub\s*total|subtotal/i.test(groupLabel(row)))
    const totalField = subtotalField || group.fields[group.fields.length - 1]
    return { label: group.label, amount: numericValue(rowAmount(totalField)) }
  })

  const lastGroup = populatedGroups[populatedGroups.length - 1]
  if (!lastGroup || lastGroup.fields.length < 2) return lines

  const finalRow = lastGroup.fields[lastGroup.fields.length - 1]
  const groupTotalRow = lastGroup.fields[lastGroup.fields.length - 2]
  const finalAmount = numericValue(rowAmount(finalRow))
  const groupAmount = numericValue(rowAmount(groupTotalRow))
  const previousGroupsTotal = lines
    .slice(0, -1)
    .reduce((total, line) => total + numericValue(line.amount), 0)
  const finalLabel = groupLabel(finalRow)
  const isNamedGrandTotal = /grand\s*total|final\s*total|total\s*premium|जम्मा/i.test(finalLabel)
  const isCumulativeTotal =
    Math.abs(finalAmount - groupAmount) >= 0.01 &&
    Math.abs(finalAmount - (previousGroupsTotal + groupAmount)) < 0.01

  if (!isNamedGrandTotal && !isCumulativeTotal) return lines

  lines[lines.length - 1] = { label: lastGroup.label, amount: groupAmount }
  lines.push({ label: finalLabel || 'Total Premium', amount: finalAmount })
  return lines
}

const premiumGroupsFromScheduleRows = (rows) => {
  const groups = []
  let activeGroup = null

  rows.forEach((row) => {
    if (row.type === 'group' || row.row_type === 'group') {
      activeGroup = { label: groupLabel(row), fields: [] }
      groups.push(activeGroup)
      return
    }

    if (!activeGroup) return
    if (rowAmount(row) !== '') activeGroup.fields.push(row)
  })

  return summarizedPremiumGroups(groups)
}

const premiumGroupsFromRiskPremium = (rows) => {
  const groups = []
  const byKey = new Map()

  rows.forEach((row) => {
    const key = row.group_key || '__ungrouped'

    if (row.row_type === 'group') {
      const group = byKey.get(key) || { key, label: '', fields: [] }
      group.label = groupLabel(row)
      byKey.set(key, group)
      if (!groups.includes(group)) groups.push(group)
      return
    }

    if (!byKey.has(key)) {
      const group = { key, label: row.group_label || 'Premium', fields: [] }
      byKey.set(key, group)
      groups.push(group)
    }

    byKey.get(key).fields.push(row)
  })

  return summarizedPremiumGroups(groups)
}

const premiumGroups = (context) => {
  const scheduleGroups = premiumGroupsFromScheduleRows(
    Array.isArray(context.scheduleRows) ? context.scheduleRows : [],
  )
  if (scheduleGroups.length) return scheduleGroups

  return premiumGroupsFromRiskPremium(premiumRows(context))
}

// Display version — same groups, formatted for the template.
const premiumLines = (context) =>
  premiumGroups(context).map((line) => ({ label: line.label, amount: formatAmount(line.amount) }))

// The subtotal IS the last group's raw amount — no need to re-sum rows.
const premiumSubtotalFromLines = (context) => {
  const groups = premiumGroups(context)
  return groups.length ? groups[groups.length - 1].amount : null
}

// Risk/Premium Calculation and Schedule use these rows. Prefer them over an
// older persisted summary so invoice values cannot come from two snapshots.
const hasPremiumRows = (context) =>
  (Array.isArray(context.scheduleRows) && context.scheduleRows.length > 0) ||
  (Array.isArray(context.riskPremium) && context.riskPremium.length > 0)

const premiumSubtotalValue = (context) => {
  const fromRows = premiumSubtotalFromLines(context)
  return hasPremiumRows(context) && fromRows !== null
    ? fromRows
    : firstValue(context, ['calculations.premium_subtotal', 'policy.premium_subtotal'])
}

export const insuranceTypeOptions = [
  { value: 'direct', label: 'Direct' },
  { value: 'coinsurance', label: 'Co-Insurance' },
]

// [pattern, Nepali label, English label]
const motorcycleInsuranceTypeLabels = [
  [/third[\s_-]*party|liability/i, 'तेस्रो पक्ष', 'Third Party'],
  [/comprehensive|package/i, 'व्यापक', 'Comprehensive'],
]

// The production form stores this as motorcycle_insurance_type or with a
// generated suffix (motorcycle_insurance_type_<timestamp>). `language` 'ne' (default) is the
// native schedule; 'en' prefers the English label and falls back to the Nepali one.
export const resolveMotorcycleInsuranceType = (context, language = 'ne') => {
  const english = language === 'en'
  const policy = context?.policy || {}
  const key =
    policy.motorcycle_insurance_type !== undefined &&
    policy.motorcycle_insurance_type !== null &&
    policy.motorcycle_insurance_type !== ''
      ? 'motorcycle_insurance_type'
      : Object.keys(policy).find(
          (item) =>
            item.startsWith('motorcycle_insurance_type_') &&
            policy[item] !== null &&
            policy[item] !== '',
        )
  const raw = key ? policy[key] : ''
  const value =
    raw && typeof raw === 'object'
      ? english
        ? raw.label || raw.value || raw.name || raw.label_np || ''
        : raw.label_np || raw.label || raw.value || raw.name || ''
      : String(raw ?? '').trim()
  if (!value) return ''
  const match = motorcycleInsuranceTypeLabels.find(([pattern]) => pattern.test(value))
  if (english) {
    const stripped = stripNepaliParenthetical(value)
    if (!/[\u0900-\u097f]/.test(stripped)) return stripped
    const nepaliMatch = motorcycleInsuranceTypeLabels.find(([, nepali]) => nepali === stripped)
    return nepaliMatch ? nepaliMatch[2] : stripped
  }
  if (/[\u0900-\u097f]/.test(value)) return value
  return match ? match[1] : value
}

const motorcycleInsuranceType = (context) => resolveMotorcycleInsuranceType(context)

export const MOTORCYCLE_COVERED_RISKS_TEXT = 'संलग्न बीमाशुल्क गणना तालिका बमोजिम ।'
export const MOTORCYCLE_COVERED_RISKS_TEXT_EN = 'As per the attached premium calculation table.'

// HH:mm in the viewer's local time, or '' when the timestamp is missing or invalid.
const localTime = (timestamp) => {
  if (!timestamp) return ''
  const date = new Date(timestamp)
  if (Number.isNaN(date.getTime())) return ''
  return `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`
}

const receiptTime = (context) =>
  localTime(context?.premiumCollection?.collected_at) ||
  firstValue(context, ['policy.receipt_time'])

// A tax invoice can only be generated for a verified policy; until then the entered time applies.
const riskStartTime = (context) =>
  localTime(context?.taxInvoice?.generated_at) || firstValue(context, ['policy.risk_start_time'])

const insuranceTypeLabel = (value) => {
  const option = insuranceTypeOptions.find((item) => String(item.value) === String(value))
  return option?.label_np || option?.label || value
}

const vatRateValue = (context) => {
  const raw = firstValue(context, ['calculations.vat_rate', 'policy.vat_rate'])
  return raw !== '' ? numericValue(raw) : DEFAULT_VAT_RATE
}

const ticketFeeValue = (context) => {
  const raw = firstValue(context, [
    'calculations.stamp_duty',
    'policy.ticket_fee',
    'policy.stamp_duty',
  ])
  return raw !== '' ? numericValue(raw) : DEFAULT_TICKET_FEE
}

const vatAmountFromSubtotal = (context) => {
  const subtotal = premiumSubtotalValue(context)
  if (subtotal === null) return null
  return subtotal * (vatRateValue(context) / 100)
}

// This is the single policy-to-schedule relation list. Update source names here when the API contract changes.
export const motorcycleScheduleRelations = [
  { target: 'insuredType', sources: ['policy.government_type'] },
  {
    target: 'insuredName',
    sources: ['client.kyc_detail.name_np', 'policy.name_np', 'client.c_name', 'clientName'],
  },
  { target: 'insuredAddress', sources: ['client.permanentAddressNp', 'client.c_address'] },
  {
    target: 'insuredOccupation',
    sources: ['client.kyc_detail.occupation.value_np', 'client.kyc_detail.occupation.value_en'],
  },
  {
    target: 'insuredPhoneNumber',
    sources: [
      'policy.phone_no',
      'policy.mobile_number',
      'client.kyc_detail.phone_no',
      'client.kyc_detail.mobile_number',
      'client.c_phone',
    ],
  },
  { target: 'bankFinance', resolve: bankFinance },
  { target: 'bankFinanceAddress', resolve: bankFinanceAddress },
  {
    target: 'careOfName',
    sources: [
      'careOfClient.kyc_detail.name_np',
      'careOfClient.kyc_detail.name_en',
      'careOfClient.c_name',
    ],
  },
  {
    target: 'careOfAddress',
    sources: [
      'careOfBranch.branch_address_np',
      'careOfBranch.branch_address',
      'careOfClient.permanentAddressNp',
      'careOfClient.c_address',
    ],
  },
  { target: 'policyNumber', sources: ['policy.policy_number', 'policy.policy_no'] },
  { target: 'policyType', sources: ['policy.type_of_insurance'], format: insuranceTypeLabel },
  { target: 'motorcycleInsuranceType', resolve: motorcycleInsuranceType },
  {
    target: 'proposerName',
    sources: [
      'proposerClient.kyc_detail.name_np',
      'proposerClient.kyc_detail.name_en',
      'policy.proposer_name',
      'client.kyc_detail.name_np',
      'client.kyc_detail.name_en',
      'client.c_name',
    ],
  },
  { target: 'proposalDate', sources: ['policy.proposal_date'] },
  {
    target: 'issuePlace',
    sources: ['policy.branch_name_nepali', 'policy.branch_name_np', 'policy.issue_place'],
  },
  { target: 'issueDate', sources: ['policy.issue_date_ad', 'policy.issue_date'] },
  { target: 'coveredRisks', resolve: () => MOTORCYCLE_COVERED_RISKS_TEXT },
  { target: 'riskStartDate', sources: ['policy.risk_start_date', 'policy.policy_period_from'] },
  { target: 'riskStartTime', resolve: riskStartTime },
  { target: 'agentDetails', resolve: agentDetails },
  { target: 'policyPeriod', sources: ['policy.policy_period'] },
  { target: 'policyPeriodFrom', sources: ['policy.policy_period_from'] },
  { target: 'policyPeriodTo', sources: ['policy.policy_period_to'] },
  { target: 'receiptNumber', sources: ['premiumCollection.receipt_no', 'policy.receipt_number'] },
  {
    target: 'receiptDate',
    sources: ['premiumCollection.collection_date', 'policy.receipt_date'],
  },
  { target: 'receiptTime', resolve: receiptTime },
  { target: 'premiumLines', resolve: premiumLines },
  {
    target: 'ownDamagePremium',
    sources: ['calculations.own_damage_premium'],
    format: formatAmount,
  },
  {
    target: 'thirdPartyPremium',
    sources: ['calculations.third_party_premium'],
    format: formatAmount,
  },
  { target: 'riderPremium', sources: ['calculations.rider_premium'], format: formatAmount },
  {
    target: 'riskGroupPremium',
    sources: ['calculations.risk_group_premium'],
    format: formatAmount,
  },
  {
    target: 'premiumSubtotal',
    resolve: premiumSubtotalValue,
    format: formatAmount,
  },
  {
    target: 'ticketFee',
    sources: ['calculations.stamp_duty'],
    defaultValue: DEFAULT_TICKET_FEE,
    format: formatAmount,
  },
  {
    target: 'vatRate',
    sources: ['calculations.vat_rate', 'policy.vat_rate'],
    defaultValue: DEFAULT_VAT_RATE,
  },
  {
    target: 'vatAmount',
    resolve: vatAmountFromSubtotal,
    format: formatAmount,
  },
  {
    target: 'totalPremium',
    resolve: (context) => {
      const subtotal = premiumSubtotalValue(context)
      if (subtotal === '' || subtotal === null) {
        return firstValue(context, ['calculations.grand_total', 'policy.total_premium', 'policy.grand_total'])
      }
      return subtotal + ticketFeeValue(context) + (vatAmountFromSubtotal(context) ?? 0)
    },
    format: formatAmount,
  },
  { target: 'engineNumber', sources: ['policy.engine_no'] },
  { target: 'chassisNumber', sources: ['policy.chasis_no', 'policy.chassis_no'] },
  { target: 'registrationNumber', sources: ['policy.vehicle_registration_no'] },
  { target: 'manufacturer', sources: ['policy.manufacturing_company'] },
  { target: 'make', sources: ['policy.type_of_vehicle'] },
  { target: 'model', sources: ['policy.vehicle_model'] },
  { target: 'manufacturedYear', sources: ['policy.year_of_manufacture'] },
  { target: 'cubicCapacity', sources: ['policy.cubic_capacity_cc'] },
  { target: 'registrationDate', sources: ['policy.registration_date'] },
  {
    target: 'vehicleDeclaredValue',
    sources: ['policy.declared_price_excluding_others_goods'],
    format: formatAmount,
  },
  {
    target: 'accessoriesDeclaredValue',
    sources: ['policy.declared_value_of_others_property'],
    format: formatAmount,
    defaultValue: 0,
  },
  {
    target: 'totalDeclaredValue',
    resolve: (context) =>
      formatAmount(
        numericValue(context.policy?.declared_price_excluding_others_goods) +
          numericValue(context.policy?.declared_value_of_others_property),
      ),
  },
  { target: 'compulsoryExcess', sources: ['policy.compulsory_excess'], format: formatAmount, defaultValue: 0 },
  { target: 'voluntaryExcess', sources: ['policy.voluntary_excess'], format: formatAmount, defaultValue: 0 },
  { target: 'attachedPropertyNumbers', sources: ['policy.details_of_others_goods_and_materials'] },
  {
    target: 'policyFormFields',
    resolve: (context) =>
      resolvePolicyFormFieldsForSchedule(
        context.scheduleFormFields ?? context.policy?.policy_form_fields,
        context.product,
      ),
  },
  { target: 'authorizedSignature', sources: ['policy.authorized_signature'] },
  { target: 'authorizedName', sources: ['policy.authorized_name'] },
  { target: 'authorizedStamp', sources: ['policy.authorized_stamp'] },
  { target: 'authorizedDesignation', sources: ['policy.authorized_designation'] },
]

export function buildMotorcycleScheduleData(context) {
  const scheduleData = motorcycleScheduleRelations.reduce((scheduleData, relation) => {
    let value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)

    if ((value === '' || value === null || value === undefined) && relation.resolveFallback) {
      value = relation.resolveFallback(context)
    }
    if (
      (value === '' || value === null || value === undefined) &&
      relation.defaultValue !== undefined
    ) {
      value = relation.defaultValue
    }
    value = formatRelationValue(relation, value, context, 'np')

    scheduleData[relation.target] = value ?? ''
    return scheduleData
  }, {})

  scheduleData.warranties = context.warranties || {}

  return scheduleData
}

// English twin. The builder above fills these from Nepali sources, so each one gets English-first
// sources here; when no English value exists the Nepali value from the native data stays.
const englishBankFinance = (context) => {
  const bank = selectedBank(context)
  return bank ? bank.bank_name || '' : firstValue(context, ['policy.bank_finance'])
}

const englishBankFinanceAddress = (context) => {
  const bank = selectedBank(context)
  return bank ? bank.address || '' : firstValue(context, ['policy.bank_finance_address'])
}

export const motorcycleEnglishRelations = [
  {
    target: 'insuredName',
    sources: ['client.kyc_detail.name', 'client.kyc_detail.name_en', 'client.c_name'],
  },
  { target: 'insuredOccupation', sources: ['client.kyc_detail.occupation.value_en'] },
  { target: 'bankFinance', resolve: englishBankFinance },
  { target: 'bankFinanceAddress', resolve: englishBankFinanceAddress },
  {
    target: 'careOfName',
    sources: ['careOfClient.kyc_detail.name', 'careOfClient.kyc_detail.name_en', 'careOfClient.c_name'],
  },
  {
    target: 'careOfAddress',
    sources: ['careOfBranch.branch_address', 'careOfClient.c_address'],
  },
  {
    target: 'proposerName',
    sources: [
      'proposerClient.kyc_detail.name',
      'proposerClient.kyc_detail.name_en',
      'policy.proposer_name',
      'client.kyc_detail.name',
      'client.kyc_detail.name_en',
      'client.c_name',
    ],
  },
  {
    target: 'motorcycleInsuranceType',
    resolve: (context) => resolveMotorcycleInsuranceType(context, 'en'),
  },
  { target: 'coveredRisks', resolve: () => MOTORCYCLE_COVERED_RISKS_TEXT_EN },
]

// English wording for the catalog's default Nepali form-field text. A field the user edited keeps
// its stored text, since there is no English version of it.
const englishPolicyFormFieldText = {
  limitations_of_use: {
    title: 'Limitations of Use:',
    content:
      'The vehicle covered under this policy shall not be used for hire, reward, organised racing, competitions, endurance testing, speed testing or any purpose connected with them.',
  },
  driver: {
    title: 'Driver:',
    content:
      'Any of the following: (a) the Insured, or (b) any person driving with the general knowledge and/or consent of the Insured. The driver must hold a licence to drive the ............. and must not be disqualified from holding or obtaining such a licence.',
  },
  limitations_of_third_party_liability: {
    title: 'Limitations of Third Party Liability:',
    content:
      '(a) For death/injury of a person, up to a maximum of Rs. ................/- (b) For property, up to a maximum of Rs. .................../-',
  },
  additional_benefits: {
    title: 'Additional Benefits:',
    content:
      '........... in respect of ........ as stated in paragraph no. ..... of the ........ rate chapter, .................................... shall apply.',
  },
  premium_calculation: {
    title: 'Premium Calculation:',
    content: '(As per the attached table)',
  },
  attached_confirmation_numbers: { title: 'Attached Confirmation Numbers' },
  disclaimer: {
    content:
      'If the limitation of use stated in this schedule is breached, the Insurer shall not compensate the Insured.',
  },
}

const englishPolicyFormFields = (fields) => {
  if (!fields || typeof fields !== 'object') return fields
  return Object.fromEntries(
    Object.entries(fields).map(([key, field]) => {
      const catalog = policyFormFieldCatalog[key]
      const english = englishPolicyFormFieldText[key]
      if (!catalog || !english || !field || typeof field !== 'object') return [key, field]
      return [
        key,
        {
          ...field,
          title: field.title === catalog.title && english.title !== undefined ? english.title : field.title,
          content:
            field.content === catalog.defaultValue && english.content !== undefined
              ? english.content
              : field.content,
        },
      ]
    }),
  )
}

export const buildMotorcycleEnglishScheduleData = (data, context) => {
  const english = toEnglishScheduleData(data, context, motorcycleEnglishRelations)
  return {
    ...english,
    insuredOccupation: stripNepaliParenthetical(english.insuredOccupation),
    make: stripNepaliParenthetical(english.make),
    policyFormFields: englishPolicyFormFields(english.policyFormFields),
  }
}
