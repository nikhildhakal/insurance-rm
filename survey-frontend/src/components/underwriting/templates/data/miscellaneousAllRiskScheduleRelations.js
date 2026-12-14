import {
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
  firstScheduleValue,
  getSchedulePath,
  prefixedPolicyValue,
  presentScheduleValue,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import {
  resolveScheduleAgentLicenseNo,
} from '@/components/underwriting/templates/data/agentScheduleIdentity'
import { formatSchedulePartyName } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { scheduleInsuredPartyRelations } from '@/components/underwriting/templates/data/scheduleInsuredPartyRelations'

const policyValue = (context, paths, prefixes = []) =>
  firstScheduleValue(context, paths) || prefixedPolicyValue(context, prefixes)

const fieldByLabel = (fields, matcher) =>
  fields.find((field) => matcher.test(`${field?.label_np || ''} ${field?.label || ''}`))

const isInsuredPropertyDescriptionTable = (field) => {
  const label = String(field?.label || '')
    .replace(/^\*+\s*/, '')
    .replace(/\s+/g, ' ')
    .trim()
  return field?.control === 'table' && /^description of insured property$/i.test(label)
}

const fieldValue = (context, field) => {
  if (!field?.value) return ''
  const value = getSchedulePath(context, `policy.${field.value}`)
  return presentScheduleValue(value) ? value : prefixedPolicyValue(context, [field.value])
}

const finiteAmount = (value) => {
  if (value === undefined || value === null || String(value).trim() === '') return null
  const amount = Number(
    String(value ?? '')
      .replace(/,/g, '')
      .replace(/[^\d.-]/g, ''),
  )
  return Number.isFinite(amount) ? amount : null
}

const calculationRows = (context) => {
  if (Array.isArray(context?.calculationData)) return context.calculationData
  if (Array.isArray(context?.calculation_data)) return context.calculation_data
  if (Array.isArray(context?.policy?.calculation_data)) return context.policy.calculation_data
  return []
}

const resolvePremiumData = (context) => {
  const rows = calculationRows(context)
    .filter((row) => row?.row_type !== 'group')
    .filter((row) => row?.risk_description || row?.description || row?.label)
    .map((row) => ({
      label: row.risk_description_resolved || row.risk_description || row.description || row.label,
      amount: row.premium_amount ?? row.amount ?? row.value ?? '',
    }))
  const finalAmount = finiteAmount(rows.at(-1)?.amount) ?? 0
  const amountForLabel = (pattern) =>
    finiteAmount(rows.find((row) => pattern.test(String(row.label || '')))?.amount)
  const basicPremium = amountForLabel(/basic\s+premium/i)
  const directDiscount = amountForLabel(/direct\s+discount/i)
  const subtotal = amountForLabel(/sub\s*total/i)
  const stampDuty =
    finiteAmount(
      firstScheduleValue(context, [
        'calculations.stamp_duty',
        'policy.stamp_duty',
        'policy.ticket_fee',
      ]),
    ) ?? 20
  const vatRate =
    finiteAmount(firstScheduleValue(context, ['calculations.vat_rate', 'policy.vat_rate'])) ?? 13
  const vatAmount = (finalAmount * vatRate) / 100

  return {
    premiumLines: rows,
    grossPremium: basicPremium ?? '',
    directDiscount: directDiscount ?? '',
    subtotalPremium: subtotal ?? '',
    premiumSubtotal: finalAmount,
    stampDuty,
    vatRate,
    vatAmount,
    totalPremium: finalAmount + stampDuty + vatAmount,
    totalPayablePremium: finalAmount + stampDuty + vatAmount,
  }
}

export function buildMiscellaneousAllRiskScheduleData(context) {
  const commonData = buildMiscellaneousScheduleData(context, [
    ...commonMiscellaneousScheduleRelations,
    ...scheduleInsuredPartyRelations('en'),
  ])
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const fields = Array.isArray(context?.productionFields) ? context.productionFields : []
  const itemTable = fields.find(isInsuredPropertyDescriptionTable)
  const locationField = fieldByLabel(fields, /location.*risk/i)
  const riskCoverField = fieldByLabel(fields, /type.*property|property.*plate glass/i)
  const totalSumInsuredField = fieldByLabel(fields, /total.*sum.*insured/i)
  // Keep the structured address so the schedule can resolve the municipality
  // name and type from the location lookup before rendering locationText.
  const address =
    fieldValue(context, locationField) ||
    policyValue(context, ['policy.location_of_risk'], ['location_of_risk_'])
  const tableFields = itemTable ? [itemTable] : []
  const tableRows = commonData.tableRows
  const premiumData = resolvePremiumData(context)

  return {
    ...commonData,
    agencyLicenseNo: resolveScheduleAgentLicenseNo(context),
    companyName:
      firstScheduleValue(context, [
        'insurer.company_name_en',
        'insurer.company_name_english',
        'insurer.name_en',
        'insurer.name_english',
        'insurer.company_name',
        'insurer.name',
        'policy.insurer_name',
      ]),
    ...premiumData,
    insuredName: formatSchedulePartyName(
      'insuredName',
      firstScheduleValue(context, [
        'client.kyc_detail.name',
        'client.name',
        'client.c_name',
        'policy.name',
        'policy.insured_name',
        'policy.proposer_name',
      ]),
      context,
      'en',
    ),
    insuredAddress: firstScheduleValue(context, [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'client.permanent_address',
      'client.c_address',
      'policy.permanent_address',
      'policy.insured_address',
    ]),
    riskCover:
      fieldValue(context, riskCoverField) ||
      policyValue(
        context,
        ['policy.type_of_property_except_plate_glass'],
        ['type_of_property_except_plate_glass_'],
      ) ||
      'All Risk Insurance as per the policy.',
    riskLocation: address,
    coverNoteNumber: firstScheduleValue(context, ['policy.cover_note_number']),
    billNumber: firstScheduleValue(context, ['policy.bill_number']),
    totalSumInsured:
      fieldValue(context, totalSumInsuredField) ||
      firstScheduleValue(context, [
        'calculations.total_sum_insured',
        'policy.total_suminsured',
        'policy.total_sum_insured',
      ]) ||
      prefixedPolicyValue(context, ['total_sum_insured_', 'total_suminsured_']),
    grossPremium:
      premiumData.grossPremium ||
      firstScheduleValue(context, ['calculations.gross_premium', 'policy.gross_premium']),
    directDiscount:
      premiumData.directDiscount ||
      firstScheduleValue(context, [
        'calculations.direct_discount',
        'calculations.direct_discount_amount',
        'policy.direct_discount',
        'policy.direct_discount_amount',
      ]),
    subtotalPremium:
      premiumData.subtotalPremium ||
      firstScheduleValue(context, [
        'calculations.subtotal',
        'calculations.subtotal_premium',
        'policy.subtotal',
        'policy.subtotal_premium',
      ]),
    stampDuty:
      premiumData.stampDuty ||
      firstScheduleValue(context, ['calculations.stamp_duty', 'policy.stamp_duty']),
    vatAmount:
      premiumData.vatAmount ||
      firstScheduleValue(context, [
        'calculations.vat_amount',
        'calculations.total_vat',
        'policy.vat_amount',
      ]),
    totalPayablePremium:
      premiumData.totalPayablePremium ||
      firstScheduleValue(context, ['calculations.total_premium', 'policy.total_payable_premium']),
    policyData: policy,
    productionFields: itemTable
      ? [{ ...itemTable, rows: tableRows[itemTable.value] || [] }]
      : fields,
    tableFields,
    tableRows,
  }
}
