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

const prefixedValue = (source, prefix) => {
  if (!source || typeof source !== 'object') return ''
  const entry = Object.entries(source).find(([key]) => key.startsWith(prefix))
  return entry?.[1] ?? ''
}

const normalizeInsuredItem = (value) =>
  String(value ?? '')
    .normalize('NFKD')
    .toLowerCase()
    .replace(/&/g, ' and ')
    .replace(/[^a-z0-9]+/g, ' ')
    .trim()

const finiteAmount = (value) => {
  if (typeof value === 'number') return Number.isFinite(value) ? value : null
  if (typeof value !== 'string') return null

  const normalized = value.replace(/,/g, '').trim()
  if (!/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/.test(normalized)) return null

  const amount = Number(normalized)
  return Number.isFinite(amount) ? amount : null
}

const containsFormulaReference = (value) => {
  const text = String(value)
  return (
    /@[A-Za-z_][A-Za-z0-9_]*/.test(text) ||
    /\$\d+\.[A-Za-z_][A-Za-z0-9_]*/.test(text) ||
    /\$\d+(?=\s*[+\-*/)])/.test(text) ||
    /^\s*\$\d+\s*$/.test(text)
  )
}

const materialDamageTargetFor = (label) => {
  const normalized = normalizeInsuredItem(label)

  if (normalized === 'erection work') return 'erectionWork'
  if (normalized === 'item to be erected' || normalized === 'items to be erected') {
    return 'itemsToBeErected'
  }
  if (normalized === 'freight') return 'freight'
  if (normalized === 'custom duties and dues') return 'customDuties'
  if (normalized === 'cost of erection') return 'erectionCost'
  if (normalized === 'civil engineering work') return 'civilEngineeringWork'
  if (/^clearance of debr(?:is|ies)$/.test(normalized)) return 'debrisClearance'
  if (normalized.startsWith('property located on the principal')) return 'principalProperty'
  if (normalized === 'section i sum insured') return 'sectionITotal'

  return ''
}

const materialDamageRows = (context) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const entry = Object.entries(policy).find(
    ([key, value]) => key.startsWith('section_i_material_damage_') && Array.isArray(value),
  )
  return entry?.[1] ?? []
}

const tableColumnWidths = new Set(['small', 'medium', 'large'])
const tableColumnWidth = (width) =>
  tableColumnWidths.has(String(width ?? '').toLowerCase())
    ? String(width).toLowerCase()
    : 'medium'

const scheduleTablesFor = (context) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const productionFields = Array.isArray(context?.productionFields) ? context.productionFields : []
  return productionFields.filter(
    (item) =>
      String(item?.control ?? '').toLowerCase() === 'table' &&
      /^section_(?:i_material_damage|ii_third_party_liability)_/.test(String(item?.value ?? '')) &&
      ![true, 1, '1', 'true'].includes(item.hidden),
  ).flatMap((field) => {
    const columns = (Array.isArray(field.columns) ? field.columns : [])
      .filter((column) => column?.value && ![true, 1, '1', 'true'].includes(column.hidden))
      .map((column) => ({
        key: column.value,
        label: column.label || column.value,
        labelNp: column.label_np || '',
        control: column.control,
        numeric: Boolean(column.numeric || column.type === 'number'),
        width: tableColumnWidth(column.width),
      }))
    if (!columns.length) return []

    const isMaterialDamage = field.value.startsWith('section_i_material_damage_')
    const rows = Array.isArray(policy[field.value])
      ? policy[field.value]
      : isMaterialDamage
        ? materialDamageRows(context)
        : thirdPartyLiabilityRows(context)
    return [{
      key: field.value,
      title:
        field.label ||
        (isMaterialDamage ? 'Section I - Material Damage' : 'Section II - Third Party Liability'),
      titleNp: field.label_np || '',
      columns,
      rows,
    }]
  })
}

const displaySiteValue = (value, context, language = 'en') => {
  const address = formatAddressParts(value, context?.addressLookups, language)
  if (address) return address
  if (value && typeof value === 'object' && !Array.isArray(value)) {
    return language === 'ne'
      ? value.label_np ?? value.nepali_name ?? value.label ?? value.name ?? value.value ?? ''
      : value.label ??
          value.label_en ??
          value.name ??
          value.value ??
          value.label_np ??
          value.nepali_name ??
          ''
  }
  return value
}

const constructionSiteFor = (context, language = 'en') =>
  displaySiteValue(
    firstValue(context, ['policy.erection_all_risk.construction_site']) ||
      findPrefixedPolicyValue(context, 'site_of_construction_') ||
      findPrefixedPolicyValue(context, 'location_of_site_'),
    context,
    language,
  )

const resolveMaterialDamageValues = (context) => {
  const mappedRows = new Map()

  materialDamageRows(context).forEach((row) => {
    const target = materialDamageTargetFor(prefixedValue(row, 'insured_items_'))
    if (target && !mappedRows.has(target)) mappedRows.set(target, row)
  })

  const sumInsured = (target) => prefixedValue(mappedRows.get(target), 'sum_insured_')
  const deductible = (target) => prefixedValue(mappedRows.get(target), 'deductible_')
  const resolved = {}
  const amountTargets = [
    'erectionWork',
    'itemsToBeErected',
    'freight',
    'customDuties',
    'erectionCost',
    'civilEngineeringWork',
    'debrisClearance',
    'principalProperty',
  ]

  amountTargets.forEach((target) => {
    const value = sumInsured(target)
    if (finiteAmount(value) !== null) resolved[target] = value
  })

  const storedSectionTotal = finiteAmount(sumInsured('sectionITotal'))
  if (storedSectionTotal !== null && storedSectionTotal !== 0) {
    resolved.sectionITotal = storedSectionTotal
  } else {
    const amounts = amountTargets.map((target) => finiteAmount(resolved[target]))
    if (amounts.some((amount) => amount !== null)) {
      resolved.sectionITotal = amounts.reduce((total, amount) => total + (amount ?? 0), 0)
    }
  }

  const deductibleTargets = {
    erectionWork: 'erectionWorkDeductible',
    itemsToBeErected: 'itemsToBeErectedDeductible',
    freight: 'freightDeductible',
    customDuties: 'customDutiesDeductible',
    erectionCost: 'erectionCostDeductible',
    civilEngineeringWork: 'civilEngineeringWorkDeductible',
    debrisClearance: 'debrisClearanceDeductible',
    principalProperty: 'principalPropertyDeductible',
  }

  Object.entries(deductibleTargets).forEach(([rowTarget, dataTarget]) => {
    const value = deductible(rowTarget)
    if (value !== '' && !containsFormulaReference(value)) resolved[dataTarget] = value
  })

  if (resolved.erectionWorkDeductible !== undefined) {
    resolved.sectionIDeductible = resolved.erectionWorkDeductible
  }

  return resolved
}

const thirdPartyLiabilityTargetFor = (label) => {
  const normalized = normalizeInsuredItem(label)

  if (normalized === 'bodily injury') return 'bodilyInjury'
  if (normalized === 'total person' || normalized === 'total persons') return 'personCount'
  if (normalized === 'any one person sum insured') return 'perPersonSumInsured'
  if (normalized === 'property damage') return 'propertyDamage'
  if (normalized === 'section ii sum insured') return 'sectionIITotal'

  return ''
}

const thirdPartyLiabilityRows = (context) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const entry = Object.entries(policy).find(
    ([key, value]) => key.startsWith('section_ii_third_party_liability_') && Array.isArray(value),
  )
  return entry?.[1] ?? []
}

const resolveThirdPartyLiabilityValues = (context, sectionIValues) => {
  const mappedRows = new Map()

  thirdPartyLiabilityRows(context).forEach((row) => {
    const target = thirdPartyLiabilityTargetFor(prefixedValue(row, 'insured_items_'))
    if (target && !mappedRows.has(target)) mappedRows.set(target, row)
  })

  const limit = (target) => prefixedValue(mappedRows.get(target), 'limits_of_indemnity_')
  const deductible = (target) => {
    const row = mappedRows.get(target)
    return prefixedValue(row, 'deductible_') || prefixedValue(row, 'excess_')
  }
  const resolved = {}

  const bodilyInjuryLimit = finiteAmount(limit('bodilyInjury'))
  const personCount = finiteAmount(limit('personCount'))
  const perPersonSumInsured = finiteAmount(limit('perPersonSumInsured'))
  const propertyDamageLimit = finiteAmount(limit('propertyDamage'))

  if (bodilyInjuryLimit !== null) resolved.bodilyInjuryLimit = bodilyInjuryLimit
  if (perPersonSumInsured !== null) resolved.anyOnePersonLimit = perPersonSumInsured
  if (propertyDamageLimit !== null) resolved.propertyDamageLimit = propertyDamageLimit

  if (personCount !== null && perPersonSumInsured !== null) {
    resolved.totalBodilyInjuryLimit = personCount * perPersonSumInsured
  } else if (bodilyInjuryLimit !== null) {
    resolved.totalBodilyInjuryLimit = bodilyInjuryLimit
  }

  const storedSectionIITotal = finiteAmount(limit('sectionIITotal'))
  if (storedSectionIITotal !== null && storedSectionIITotal !== 0) {
    resolved.sectionIITotal = storedSectionIITotal
  } else {
    const totalBodilyInjuryLimit = finiteAmount(resolved.totalBodilyInjuryLimit)
    if (totalBodilyInjuryLimit !== null || propertyDamageLimit !== null) {
      resolved.sectionIITotal = (totalBodilyInjuryLimit ?? 0) + (propertyDamageLimit ?? 0)
    }
  }

  const sectionITotal = finiteAmount(sectionIValues.sectionITotal)
  if (sectionITotal !== null) resolved.sectionITotal = sectionITotal

  const sectionIITotal = finiteAmount(resolved.sectionIITotal)
  if (sectionITotal !== null || sectionIITotal !== null) {
    resolved.overallTotal = (sectionITotal ?? 0) + (sectionIITotal ?? 0)
  }

  const deductibleTargets = {
    bodilyInjury: 'bodilyInjuryDeductible',
    perPersonSumInsured: 'anyOnePersonDeductible',
    propertyDamage: 'propertyDamageDeductible',
  }

  Object.entries(deductibleTargets).forEach(([rowTarget, dataTarget]) => {
    const value = deductible(rowTarget)
    if (value !== '' && !containsFormulaReference(value)) resolved[dataTarget] = value
  })

  if (resolved.bodilyInjuryDeductible !== undefined) {
    resolved.sectionIIDeductible = resolved.bodilyInjuryDeductible
  }

  return resolved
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

const calculationRows = (context) => {
  if (Array.isArray(context?.calculationData)) return context.calculationData
  if (Array.isArray(context?.calculation_data)) return context.calculation_data
  if (Array.isArray(context?.policy?.calculation_data)) return context.policy.calculation_data
  return []
}

const calculationRowAmount = (row) => {
  const value = row?.premium_amount ?? row?.amount ?? row?.value ?? row?.rate
  return finiteAmount(value)
}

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
    'policy.erection_all_risk.stamp_duty',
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
    'policy.erection_all_risk.vat_rate',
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
    totalPremium: premiumSubtotal + stampDuty + vatAmount,
  }
}

export const erectionAllRiskScheduleRelations = [
  { target: 'companyName', sources: ['insurer.company_name', 'policy.erection_all_risk.company_name'] },
  {
    target: 'companyAddress',
    sources: ['policy.erection_all_risk.company_address', 'insurer.address'],
  },
  { target: 'companyPhone', sources: ['policy.erection_all_risk.company_phone', 'insurer.phone'] },
  { target: 'companyFax', sources: ['policy.erection_all_risk.company_fax', 'insurer.fax'] },
  { target: 'companyEmail', sources: ['policy.erection_all_risk.company_email', 'insurer.email'] },
  {
    target: 'issueDate',
    sources: ['policy.erection_all_risk.issue_date', 'policy.issue_date_ad', 'policy.issue_date'],
  },
  {
    target: 'issuePlace',
    sources: ['policy.branch_name_english', 'policy.erection_all_risk.issue_place', 'policy.issue_place', 'policy.branch_name_nepali', 'policy.branch_name_np', 'policy.branch_name'],
  },
  {
    target: 'questionnaireDate',
    resolve: (context) => firstValue(context, [
      'policy.erection_all_risk.questionnaire_date',
      'policy.erection_all_risk.questionnaire_date_ad',
      'policy.questionnaire_date_ad',
      'policy.questionnaire_date',
      'policy.issue_date_ad',
      'policy.issue_date',
    ]),
  },
  {
    target: 'policyNumber',
    sources: ['policy.erection_all_risk.policy_number', 'policy.policy_number'],
  },
  {
    target: 'materialDamageTables',
    resolve: scheduleTablesFor,
  },
  {
    target: 'agentNumber',
    resolve: (context) =>
      firstValue(context, ['policy.erection_all_risk.agent_number']) ||
      agentLicenseNoFor(context) ||
      firstValue(context, ['policy.agent_license_no', 'policy.agent_no']),
  },
  {
    target: 'insuredName',
    sources: [
      'policy.erection_all_risk.insured_name',
      'client.kyc_detail.name',
      'client.c_name',
      'client.name',
      'clientName',
    ],
  },
  {
    target: 'insuredAddress',
    sources: [
      'client.permanentAddressEn',
      'client.permanent_address_en',
      'policy.erection_all_risk.insured_address',
      'client.permanentAddress',
      'client.c_address',
      'client.address',
    ],
  },
  ...scheduleInsuredPartyRelations('en'),
  {
    target: 'contractTitle',
    resolve: (context) =>
      firstValue(context, ['policy.erection_all_risk.contract_title']) ||
      findPrefixedPolicyValue(context, 'title_of_contract_'),
  },
  {
    target: 'contractNumber',
    resolve: (context) =>
      firstValue(context, ['policy.erection_all_risk.contract_number']) ||
      findPrefixedPolicyValue(context, 'contract_no_'),
  },
  {
    target: 'constructionSite',
    resolve: constructionSiteFor,
  },
  { target: 'policyBill', sources: ['policy.erection_all_risk.policy_bill'] },
  {
    target: 'erectionWork',
    sources: ['policy.erection_all_risk.erection_work'],
    format: formatAmount,
  },
  {
    target: 'erectionWorkDeductible',
    sources: [
      'policy.erection_all_risk.erection_work_deductible',
      'policy.erection_all_risk.section_i_deductible',
    ],
  },
  {
    target: 'itemsToBeErected',
    sources: ['policy.erection_all_risk.items_to_be_erected'],
    format: formatAmount,
  },
  {
    target: 'itemsToBeErectedDeductible',
    sources: ['policy.erection_all_risk.items_to_be_erected_deductible'],
  },
  { target: 'freight', sources: ['policy.erection_all_risk.freight'], format: formatAmount },
  {
    target: 'freightDeductible',
    sources: ['policy.erection_all_risk.freight_deductible'],
  },
  {
    target: 'customDuties',
    sources: ['policy.erection_all_risk.custom_duties'],
    format: formatAmount,
  },
  {
    target: 'customDutiesDeductible',
    sources: ['policy.erection_all_risk.custom_duties_deductible'],
  },
  {
    target: 'erectionCost',
    sources: ['policy.erection_all_risk.erection_cost'],
    format: formatAmount,
  },
  {
    target: 'erectionCostDeductible',
    sources: ['policy.erection_all_risk.erection_cost_deductible'],
  },
  {
    target: 'civilEngineeringWork',
    sources: ['policy.erection_all_risk.civil_engineering_work'],
    format: formatAmount,
  },
  {
    target: 'civilEngineeringWorkDeductible',
    sources: ['policy.erection_all_risk.civil_engineering_work_deductible'],
  },
  {
    target: 'debrisClearance',
    sources: ['policy.erection_all_risk.debris_clearance'],
    format: formatAmount,
  },
  {
    target: 'debrisClearanceDeductible',
    sources: ['policy.erection_all_risk.debris_clearance_deductible'],
  },
  {
    target: 'principalProperty',
    sources: ['policy.erection_all_risk.principal_property'],
    format: formatAmount,
  },
  {
    target: 'principalPropertyDeductible',
    sources: ['policy.erection_all_risk.principal_property_deductible'],
  },
  { target: 'sectionIDeductible', sources: ['policy.erection_all_risk.section_i_deductible'] },
  {
    target: 'sectionITotal',
    sources: ['policy.erection_all_risk.section_i_total', 'policy.sum_insured'],
    format: formatAmount,
  },
  { target: 'earthquakeLimit', sources: ['policy.erection_all_risk.earthquake_limit'] },
  { target: 'earthquakeDeductible', sources: ['policy.erection_all_risk.earthquake_deductible'] },
  { target: 'stormLimit', sources: ['policy.erection_all_risk.storm_limit'] },
  { target: 'stormDeductible', sources: ['policy.erection_all_risk.storm_deductible'] },
  {
    target: 'bodilyInjuryLimit',
    sources: ['policy.erection_all_risk.bodily_injury_limit', 'policy.bodily_injury_limit'],
    format: formatAmount,
  },
  {
    target: 'bodilyInjuryDeductible',
    sources: [
      'policy.erection_all_risk.bodily_injury_deductible',
      'policy.erection_all_risk.section_ii_deductible',
    ],
  },
  {
    target: 'anyOnePersonLimit',
    sources: ['policy.erection_all_risk.any_one_person_limit'],
    format: formatAmount,
  },
  {
    target: 'anyOnePersonDeductible',
    sources: ['policy.erection_all_risk.any_one_person_deductible'],
  },
  {
    target: 'totalBodilyInjuryLimit',
    sources: ['policy.erection_all_risk.total_bodily_injury_limit'],
    format: formatAmount,
  },
  {
    target: 'propertyDamageDeductible',
    sources: ['policy.erection_all_risk.property_damage_deductible'],
  },
  {
    target: 'propertyDamageLimit',
    sources: ['policy.erection_all_risk.property_damage_limit', 'policy.property_damage_limit'],
    format: formatAmount,
  },
  { target: 'sectionIIDeductible', sources: ['policy.erection_all_risk.section_ii_deductible'] },
  {
    target: 'sectionIITotal',
    sources: ['policy.erection_all_risk.section_ii_total'],
    format: formatAmount,
  },
  {
    target: 'overallTotal',
    sources: ['policy.erection_all_risk.overall_total'],
    format: formatAmount,
  },
  {
    target: 'periodFrom',
    sources: ['policy.erection_all_risk.period_from', 'policy.policy_period_from'],
  },
  {
    target: 'periodTo',
    sources: ['policy.erection_all_risk.period_to', 'policy.policy_period_to'],
  },
  {
    target: 'testingPeriod',
    resolve: (context) =>
      firstValue(context, ['policy.erection_all_risk.testing_period']) ||
      findPrefixedPolicyValue(context, 'testing_period_in_months_'),
  },
  {
    target: 'defectLiabilityPeriod',
    sources: ['policy.erection_all_risk.defect_liability_period'],
  },
  { target: 'endorsements', sources: ['policy.erection_all_risk.endorsements'] },
  { target: 'premiumLines', sources: ['policy.erection_all_risk.premium_lines'] },
  {
    target: 'basicPremium',
    sources: ['policy.erection_all_risk.basic_premium', 'calculations.net_premium'],
    format: formatAmount,
  },
  {
    target: 'thirdPartyPremium',
    sources: ['policy.erection_all_risk.third_party_premium'],
    format: formatAmount,
  },
  {
    target: 'premiumSubtotal',
    sources: ['policy.erection_all_risk.premium_subtotal'],
    format: formatAmount,
  },
  {
    target: 'stampDuty',
    resolve: resolveStampDuty,
    format: formatAmount,
  },
  { target: 'vatRate', sources: ['policy.erection_all_risk.vat_rate', 'policy.vat_rate'] },
  {
    target: 'vatAmount',
    sources: ['policy.erection_all_risk.vat_amount', 'calculations.vat_amount'],
    format: formatAmount,
  },
  {
    target: 'totalPremium',
    sources: ['policy.erection_all_risk.total_premium', 'calculations.total_premium'],
    format: formatAmount,
  },
  {
    target: 'witnessCompanyName',
    sources: ['policy.erection_all_risk.witness_company_name', 'insurer.company_name'],
  },
  { target: 'authorizedName', sources: ['policy.erection_all_risk.authorized_name'] },
  { target: 'authorizedDesignation', sources: ['policy.erection_all_risk.authorized_designation'] },
]

export function buildErectionAllRiskScheduleData(context) {
  const materialDamageValues = resolveMaterialDamageValues(context)
  const thirdPartyLiabilityValues = resolveThirdPartyLiabilityValues(context, materialDamageValues)
  const premiumValues = resolvePremiumValues(context)
  const policyTableValues = {
    ...materialDamageValues,
    ...thirdPartyLiabilityValues,
    ...premiumValues,
  }

  return erectionAllRiskScheduleRelations.reduce((data, relation) => {
    let value = policyTableValues[relation.target]
    if (value === undefined) {
      value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    }
    value = formatRelationValue(relation, value, context, 'en')
    data[relation.target] = value ?? ''
    return data
  }, {})
}

export const erectionAllRiskNepaliRelations = [
  ...scheduleInsuredPartyRelations('ne'),
  { target: 'constructionSite', resolve: (context) => constructionSiteFor(context, 'ne') },
  {
    target: 'witnessCompanyName',
    sources: ['insurer.name_np', 'policy.erection_all_risk.witness_company_name', 'insurer.company_name'],
  },
]

export const buildErectionAllRiskNepaliScheduleData = (data, context) =>
  toNepaliScheduleData(data, context, erectionAllRiskNepaliRelations)
