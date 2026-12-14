import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { warrantyText } from '@/lib/warrantyTemplateText'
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
  const matches = Object.entries(policy).filter(
    ([key, value]) =>
      key.startsWith(prefix) && value !== undefined && value !== null && value !== '',
  )

  const exactMatch = matches.find(([key]) => key === prefix)
  if (exactMatch) return exactMatch[1]

  const generatedPrefix = prefix.endsWith('_') ? prefix : `${prefix}_`
  const directGeneratedMatch = matches.find(
    ([key]) => key.startsWith(generatedPrefix) && /^\d+$/.test(key.slice(generatedPrefix.length)),
  )
  if (directGeneratedMatch) return directGeneratedMatch[1]

  const shortestMatch = matches.sort(([left], [right]) => left.length - right.length)[0]
  if (shortestMatch) return shortestMatch[1]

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

const materialDamageTargetFor = (label) => {
  const normalized = normalizeInsuredItem(label)

  if (normalized === 'contract work') return 'contractWork'
  if (normalized === 'contract price') return 'contractPrice'
  if (/^esc?all?ation(?: percentage)?$/.test(normalized)) return 'escalationRate'
  if (normalized === 'total contract price') return 'totalContractPrice'
  if (/^materials?(?: or items?)? supplied/.test(normalized)) return 'principalMaterials'
  if (normalized === 'construction plant and equipment') return 'plantEquipment'
  if (normalized === 'construction machinery') return 'constructionMachinery'
  if (/^clearance of debr(?:is|ies)$/.test(normalized)) return 'debrisClearance'
  if (normalized === 'section i sum insured') return 'sectionITotal'
  if (normalized.startsWith('earthquake volcanism')) return 'earthquakeLimit'
  if (/^storm (?:cycle|cyclone)/.test(normalized)) return 'stormLimit'

  return ''
}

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

const materialDamageRows = (context) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const entry = Object.entries(policy).find(
    ([key, value]) => key.startsWith('section_i_material_damage_') && Array.isArray(value),
  )

  return entry?.[1] ?? []
}

const thirdPartyLiabilityTargetFor = (label) => {
  const normalized = normalizeInsuredItem(label)

  if (normalized === 'bodily injury') return 'bodilyInjury'
  if (normalized === 'number of person' || normalized === 'number of persons') return 'personCount'
  if (normalized === 'per person sum insured') return 'perPersonSumInsured'
  if (normalized === 'property damage') return 'propertyDamage'
  if (normalized === 'section ii suminsured' || normalized === 'section ii sum insured') {
    return 'sectionIITotal'
  }
  if (normalized === 'section i sum insured') return 'sectionITotal'
  if (normalized === 'total sum insured') return 'overallTotal'
  if (normalized === 'maintenance period') return 'maintenancePeriod'

  return ''
}

const thirdPartyLiabilityRows = (context) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const entry = Object.entries(policy).find(
    ([key, value]) => key.startsWith('section_ii_third_party_liability_') && Array.isArray(value),
  )

  return entry?.[1] ?? []
}

const resolveMaterialDamageValues = (context) => {
  const rows = materialDamageRows(context)
  const mappedRows = new Map()

  rows.forEach((row) => {
    const target = materialDamageTargetFor(prefixedValue(row, 'insured_items_'))
    if (target && !mappedRows.has(target)) mappedRows.set(target, row)
  })

  const sumInsured = (target) => prefixedValue(mappedRows.get(target), 'sum_insured_')
  const deductible = (target) => prefixedValue(mappedRows.get(target), 'deductible_')
  const resolved = {}

  ;[
    'contractWork',
    'contractPrice',
    'principalMaterials',
    'plantEquipment',
    'constructionMachinery',
    'debrisClearance',
    'earthquakeLimit',
    'stormLimit',
  ].forEach((target) => {
    const value = sumInsured(target)
    if (finiteAmount(value) !== null) resolved[target] = value
  })

  const escalationRate = sumInsured('escalationRate')
  const escalationRateAmount = finiteAmount(escalationRate)
  if (escalationRateAmount !== null) resolved.escalationRate = escalationRate

  const contractWork = finiteAmount(resolved.contractWork)
  const contractPrice = finiteAmount(resolved.contractPrice)
  const storedEscalationAmount = finiteAmount(deductible('escalationRate'))
  if (storedEscalationAmount !== null) {
    resolved.escalationAmount = storedEscalationAmount
  } else if (contractWork !== null && contractPrice !== null && escalationRateAmount !== null) {
    resolved.escalationAmount = ((contractWork + contractPrice) * escalationRateAmount) / 100
  }

  const storedTotalContractPrice = finiteAmount(sumInsured('totalContractPrice'))
  if (storedTotalContractPrice !== null) {
    resolved.totalContractPrice = storedTotalContractPrice
  } else if (
    contractWork !== null &&
    contractPrice !== null &&
    finiteAmount(resolved.escalationAmount) !== null
  ) {
    resolved.totalContractPrice =
      contractWork + contractPrice + finiteAmount(resolved.escalationAmount)
  }

  const storedSectionTotal = finiteAmount(sumInsured('sectionITotal'))
  if (storedSectionTotal !== null) {
    resolved.sectionITotal = storedSectionTotal
  } else {
    const totalContractPrice = finiteAmount(resolved.totalContractPrice)
    if (totalContractPrice !== null) {
      resolved.sectionITotal = [
        'principalMaterials',
        'plantEquipment',
        'constructionMachinery',
        'debrisClearance',
      ].reduce((total, target) => total + (finiteAmount(resolved[target]) ?? 0), totalContractPrice)
    }
  }

  const deductibleTargets = {
    contractWork: 'contractWorkDeductible',
    contractPrice: 'contractPriceDeductible',
    totalContractPrice: 'totalContractPriceDeductible',
    principalMaterials: 'principalMaterialsDeductible',
    plantEquipment: 'plantEquipmentDeductible',
    constructionMachinery: 'constructionMachineryDeductible',
    debrisClearance: 'debrisClearanceDeductible',
  }

  Object.entries(deductibleTargets).forEach(([rowTarget, dataTarget]) => {
    const value = deductible(rowTarget)
    if (value !== '' && !containsFormulaReference(value)) resolved[dataTarget] = value
  })

  if (resolved.contractWorkDeductible !== undefined) {
    resolved.sectionIDeductible = resolved.contractWorkDeductible
  }

  const earthquakeDeductible = deductible('earthquakeLimit')
  if (earthquakeDeductible !== '') resolved.earthquakeDeductible = earthquakeDeductible

  const stormDeductible = deductible('stormLimit')
  if (stormDeductible !== '') resolved.stormDeductible = stormDeductible

  return resolved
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

  const materialSectionITotal = finiteAmount(sectionIValues.sectionITotal)
  const storedSectionITotal = finiteAmount(limit('sectionITotal'))
  if (materialSectionITotal !== null) {
    resolved.sectionITotal = materialSectionITotal
  } else if (storedSectionITotal !== null) {
    resolved.sectionITotal = storedSectionITotal
  }

  const storedOverallTotal = finiteAmount(limit('overallTotal'))
  if (storedOverallTotal !== null && storedOverallTotal !== 0) {
    resolved.overallTotal = storedOverallTotal
  } else {
    const sectionITotal = finiteAmount(resolved.sectionITotal)
    const sectionIITotal = finiteAmount(resolved.sectionIITotal)
    if (sectionITotal !== null || sectionIITotal !== null) {
      resolved.overallTotal = (sectionITotal ?? 0) + (sectionIITotal ?? 0)
    }
  }

  const maintenancePeriod =
    findPrefixedPolicyValue(context, 'maintenance_cover') || limit('maintenancePeriod')
  if (maintenancePeriod !== '') resolved.maintenancePeriod = maintenancePeriod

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
  const amount = Number(
    String(value)
      .replace(/,/g, '')
      .replace(/[^\d.-]/g, ''),
  )
  if (!Number.isFinite(amount)) return value
  return amount.toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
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

  if (visibleRows.length === 2 && Math.abs(visibleRows[0].amount - visibleRows[1].amount) < 0.005) {
    return visibleRows.slice(0, 1)
  }

  return visibleRows
}

const DEFAULT_STAMP_DUTY = 20

const resolveStampDuty = (context) => {
  const value = firstValue(context, [
    'calculations.stamp_duty',
    'policy.contractors_all_risk.stamp_duty',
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
    'policy.contractors_all_risk.vat_rate',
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

// The CAR production fields have not been finalised yet. Each display target therefore
// has a dedicated `policy.contractors_all_risk.*` placeholder source. Common policy,
// client and insurer fallbacks let the first layout render useful data immediately.
export const contractorsAllRiskScheduleRelations = [
  { target: 'companyName', sources: ['insurer.company_name', 'policy.contractors_all_risk.company_name'] },
  {
    target: 'companyAddress',
    sources: ['policy.contractors_all_risk.company_address', 'insurer.address'],
  },
  {
    target: 'companyPhone',
    sources: ['policy.contractors_all_risk.company_phone', 'insurer.phone'],
  },
  { target: 'companyFax', sources: ['policy.contractors_all_risk.company_fax', 'insurer.fax'] },
  {
    target: 'companyEmail',
    sources: ['policy.contractors_all_risk.company_email', 'insurer.email'],
  },
  {
    target: 'policyNumber',
    sources: ['policy.contractors_all_risk.policy_number', 'policy.policy_number'],
  },
  {
    target: 'issueDate',
    sources: ['policy.issue_date_ad', 'policy.issue_date'],
  },
  { target: 'issueTime', sources: ['policy.issue_time'] },
  {
    target: 'agentNumber',
    resolve: (context) =>
      firstValue(context, ['policy.contractors_all_risk.agent_number']) ||
      agentLicenseNoFor(context) ||
      firstValue(context, ['policy.agent_license_no', 'policy.agent_no']),
  },
  {
    target: 'insuredName',
    sources: ['client.kyc_detail.name', 'policy.name', 'client.c_name', 'clientName'],
  },
  {
    target: 'insuredAddress',
    sources: ['client.permanentAddressEn', 'client.permanent_address_en', 'client.permanentAddress', 'client.c_address'],
  },
  { target: 'bankFinance', sources: ['policy.bank_finance'] },
  { target: 'bankFinanceAddress', sources: ['policy.bank_finance_address'] },
  { target: 'accountInsured', sources: ['policy.account_insured'] },
  { target: 'accountInsuredAddress', sources: ['policy.account_insured_address'] },
  {
    target: 'contractTitle',
    resolve: (context) =>
      firstValue(context, ['policy.contractors_all_risk.contract_title']) ||
      findPrefixedPolicyValue(context, 'title_of_contract_'),
  },
  {
    target: 'contractNumber',
    resolve: (context) => findPrefixedPolicyValue(context, 'contract_no') || '',
  },
  {
    target: 'constructionSite',
    resolve: (context) => findPrefixedPolicyValue(context, 'site_of_construction') || '',
  },
  { target: 'policyBill', sources: ['policy.contractors_all_risk.policy_bill'] },
  {
    target: 'contractWork',
    sources: ['policy.contractors_all_risk.contract_work'],
    format: formatAmount,
  },
  {
    target: 'contractWorkDeductible',
    sources: [
      'policy.contractors_all_risk.contract_work_deductible',
      'policy.contractors_all_risk.section_i_deductible',
    ],
  },
  {
    target: 'contractPrice',
    sources: ['policy.contractors_all_risk.contract_price'],
    format: formatAmount,
  },
  {
    target: 'contractPriceDeductible',
    sources: ['policy.contractors_all_risk.contract_price_deductible'],
  },
  { target: 'escalationRate', sources: ['policy.contractors_all_risk.escalation_rate'] },
  {
    target: 'escalationAmount',
    sources: ['policy.contractors_all_risk.escalation_amount'],
    format: formatAmount,
  },
  {
    target: 'totalContractPrice',
    sources: ['policy.contractors_all_risk.total_contract_price'],
    format: formatAmount,
  },
  {
    target: 'totalContractPriceDeductible',
    sources: ['policy.contractors_all_risk.total_contract_price_deductible'],
  },
  {
    target: 'principalMaterials',
    sources: ['policy.contractors_all_risk.principal_materials'],
    format: formatAmount,
  },
  {
    target: 'principalMaterialsDeductible',
    sources: ['policy.contractors_all_risk.principal_materials_deductible'],
  },
  {
    target: 'plantEquipment',
    sources: ['policy.contractors_all_risk.plant_equipment'],
    format: formatAmount,
  },
  {
    target: 'plantEquipmentDeductible',
    sources: ['policy.contractors_all_risk.plant_equipment_deductible'],
  },
  {
    target: 'constructionMachinery',
    sources: ['policy.contractors_all_risk.construction_machinery'],
    format: formatAmount,
  },
  {
    target: 'constructionMachineryDeductible',
    sources: ['policy.contractors_all_risk.construction_machinery_deductible'],
  },
  {
    target: 'debrisClearance',
    sources: ['policy.contractors_all_risk.debris_clearance'],
    format: formatAmount,
  },
  {
    target: 'debrisClearanceDeductible',
    sources: ['policy.contractors_all_risk.debris_clearance_deductible'],
  },
  { target: 'sectionIDeductible', sources: ['policy.contractors_all_risk.section_i_deductible'] },
  {
    target: 'sectionITotal',
    sources: ['policy.contractors_all_risk.section_i_total'],
    format: formatAmount,
  },
  { target: 'earthquakeLimit', sources: ['policy.contractors_all_risk.earthquake_limit'] },
  {
    target: 'earthquakeDeductible',
    sources: ['policy.contractors_all_risk.earthquake_deductible'],
  },
  { target: 'stormLimit', sources: ['policy.contractors_all_risk.storm_limit'] },
  { target: 'stormDeductible', sources: ['policy.contractors_all_risk.storm_deductible'] },
  {
    target: 'bodilyInjuryLimit',
    sources: ['policy.contractors_all_risk.bodily_injury_limit', 'policy.bodily_injury_limit'],
    format: formatAmount,
  },
  {
    target: 'bodilyInjuryDeductible',
    sources: [
      'policy.contractors_all_risk.bodily_injury_deductible',
      'policy.contractors_all_risk.section_ii_deductible',
    ],
  },
  {
    target: 'anyOnePersonLimit',
    sources: ['policy.contractors_all_risk.any_one_person_limit'],
    format: formatAmount,
  },
  {
    target: 'anyOnePersonDeductible',
    sources: ['policy.contractors_all_risk.any_one_person_deductible'],
  },
  {
    target: 'totalBodilyInjuryLimit',
    sources: ['policy.contractors_all_risk.total_bodily_injury_limit'],
    format: formatAmount,
  },
  {
    target: 'propertyDamageLimit',
    sources: ['policy.contractors_all_risk.property_damage_limit', 'policy.property_damage_limit'],
    format: formatAmount,
  },
  {
    target: 'propertyDamageDeductible',
    sources: ['policy.contractors_all_risk.property_damage_deductible'],
  },
  { target: 'sectionIIDeductible', sources: ['policy.contractors_all_risk.section_ii_deductible'] },
  {
    target: 'sectionIITotal',
    sources: ['policy.contractors_all_risk.section_ii_total'],
    format: formatAmount,
  },
  {
    target: 'overallTotal',
    sources: ['policy.contractors_all_risk.overall_total', 'policy.sum_insured'],
    format: formatAmount,
  },
  {
    target: 'periodFrom',
    sources: ['policy.contractors_all_risk.period_from', 'policy.policy_period_from'],
  },
  {
    target: 'periodTo',
    sources: ['policy.contractors_all_risk.period_to', 'policy.policy_period_to'],
  },
  {
    target: 'maintenancePeriod',
    resolve: (context) => findPrefixedPolicyValue(context, 'maintenance_cover') || '',
  },
  { target: 'endorsements', sources: ['policy.contractors_all_risk.endorsements'] },
  { target: 'foreignDebrisNote', sources: ['policy.contractors_all_risk.foreign_debris_note'] },
  { target: 'premiumLines', sources: ['policy.contractors_all_risk.premium_lines'] },
  {
    target: 'basicPremium',
    sources: ['policy.contractors_all_risk.basic_premium'],
    format: formatAmount,
  },
  {
    target: 'thirdPartyPremium',
    sources: ['policy.contractors_all_risk.third_party_premium'],
    format: formatAmount,
  },
  {
    target: 'premiumSubtotal',
    sources: ['policy.contractors_all_risk.premium_subtotal'],
    format: formatAmount,
  },
  {
    target: 'stampDuty',
    resolve: resolveStampDuty,
    format: formatAmount,
  },
  { target: 'vatRate', sources: ['policy.contractors_all_risk.vat_rate', 'policy.vat_rate'] },
  {
    target: 'vatAmount',
    sources: ['policy.contractors_all_risk.vat_amount'],
    format: formatAmount,
  },
  {
    target: 'totalPremium',
    sources: ['policy.contractors_all_risk.total_premium'],
    format: formatAmount,
  },
  {
    target: 'witnessCompanyName',
    sources: ['policy.contractors_all_risk.witness_company_name', 'insurer.company_name'],
  },
  { target: 'authorizedName', sources: ['policy.contractors_all_risk.authorized_name'] },
  {
    target: 'authorizedDesignation',
    sources: ['policy.contractors_all_risk.authorized_designation'],
  },
]

export function buildContractorsAllRiskScheduleData(context) {
  const materialDamageValues = resolveMaterialDamageValues(context)
  const thirdPartyLiabilityValues = resolveThirdPartyLiabilityValues(context, materialDamageValues)
  const premiumValues = resolvePremiumValues(context)
  const policyTableValues = {
    ...materialDamageValues,
    ...thirdPartyLiabilityValues,
    ...premiumValues,
  }

  const data = contractorsAllRiskScheduleRelations.reduce((data, relation) => {
    let value = policyTableValues[relation.target]
    if (value === undefined) {
      value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
    }
    value = formatRelationValue(relation, value, context, 'en')
    data[relation.target] = value ?? ''
    return data
  }, {})
  return {
    ...data,
    // Text of the General Template picked in the policy's Warranty tab.
    generalTemplate: warrantyText(context.warranties, 'general_template', 'en'),
    policyData: context.policy || {},
    productionFields: context.productionFields || [],
  }
}

export const contractorsAllRiskNepaliRelations = [
  {
    target: 'witnessCompanyName',
    sources: ['insurer.name_np', 'policy.contractors_all_risk.witness_company_name', 'insurer.company_name'],
  },
]

export const buildContractorsAllRiskNepaliScheduleData = (data, context) => ({
  ...toNepaliScheduleData(data, context, contractorsAllRiskNepaliRelations),
  generalTemplate: warrantyText(context.warranties, 'general_template', 'ne'),
})
