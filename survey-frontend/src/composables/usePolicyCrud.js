import { nextTick, ref } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { bsToAd } from '@/lib/bsToAd'
import {
  aggregatePropertyCalculationRows,
  buildPolicyPremiumSummary,
  evaluateSummaryFormula,
  isStampExempt,
  sumInsuredValue,
} from '@/lib/policyPremiumSummary'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import { resolveWarrantiesText } from '@/lib/warrantyTemplateText'
import { vehicleAgeDisplayValue } from '@/lib/vehicleAge'
import {
  currencyExchangeCurrencyKey,
  currencyExchangeCurrencyValue,
  currencyExchangeRateKey,
  currencyExchangeRateValue,
  isPropertyParentField,
  tableRowCountKey,
} from '@/lib/policyUtils'

const POLICY_INFORMATION_FIELDS = [
  'type_of_insurance',
  'co_insured_company',
  'co_insured_percentage',
  'proposal_date',
  'issue_date_ad',
  'policy_period_from',
  'policy_period_to',
  'policy_period_from_bs',
  'policy_period_to_bs',
]

function policyInformationForRequest(policy) {
  return Object.fromEntries(
    POLICY_INFORMATION_FIELDS.map((field) => [
      field,
      policy[field] === '' ? null : (policy[field] ?? null),
    ]),
  )
}

function numericTableColumns(field) {
  return (field.columns || []).filter(
    (column) => column.type !== 'year' && (column.type === 'number' || column.numeric),
  )
}

function automaticTableColumnTotal(rows, field, column) {
  if (column.type === 'year') return 0
  const key = column.value || column.label
  return rows.reduce((sum, row, rowIndex) => {
    const rowType = field.cellTypes?.[rowIndex]?.[key] || 'none'
    const numericRow =
      rowType === 'none'
        ? column.type === 'number' || Boolean(column.numeric)
        : ['number', 'numeric'].includes(rowType)
    if (!numericRow) return sum

    const numeric = Number(String(row[key] ?? '').replace(/,/g, ''))
    return Number.isFinite(numeric) ? sum + numeric : sum
  }, 0)
}

function isPropertyRatesField(field) {
  return field.control === 'property_rates'
}

function isCurrencyExchangeField(field) {
  return field.control === 'currency_exchange'
}

function currencyExchangeSnapshot(record, field, sourceKey) {
  const hasStoredValue = Object.prototype.hasOwnProperty.call(record, sourceKey)
  const value = hasStoredValue ? record[sourceKey] : field.defaultValue
  const currency = currencyExchangeCurrencyValue(value)
  const rate = currencyExchangeRateValue(value)
  if (!hasStoredValue && currency === '' && rate === '') return null
  return { currency, rate }
}

function applyTableCurrencyExchangeRates(record, fields, includeCurrency = false) {
  ;(fields || [])
    .filter((field) => field.control === 'table')
    .forEach((field) => {
      const rows = Array.isArray(record[field.value]) ? record[field.value] : []
      rows.forEach((row) => {
        ;(field.columns || []).forEach((column) => {
          if (column.control === 'currency_exchange') {
            const snapshot = currencyExchangeSnapshot(row, column, column.value)
            if (snapshot) {
              row[currencyExchangeRateKey(column)] = snapshot.rate
              if (includeCurrency) row[currencyExchangeCurrencyKey(column)] = snapshot.currency
            }
          }
          ;(column.extraFields || (column.extraField ? [column.extraField] : [])).forEach(
            (extra) => {
              if (extra.control !== 'currency_exchange') return
              const key = extra.value || `${column.value || column.label}_extra`
              const snapshot = currencyExchangeSnapshot(row, extra, key)
              if (!snapshot) return
              row[currencyExchangeRateKey(extra)] = snapshot.rate
              if (includeCurrency) row[currencyExchangeCurrencyKey(extra)] = snapshot.currency
            },
          )
        })
      })
    })
}

function stripFormulaShadows(value) {
  if (Array.isArray(value)) return value.map(stripFormulaShadows)
  if (!value || typeof value !== 'object') return value
  return Object.fromEntries(
    Object.entries(value)
      .filter(([key]) => !key.startsWith('__formula_'))
      .map(([key, item]) => [key, stripFormulaShadows(item)]),
  )
}

const propertyRateCache = new Map()

async function resolvedPropertyRateFrom(value) {
  const propertyRateId = value && typeof value === 'object' ? (value.property_rate_id ?? '') : ''
  if (propertyRateId === '' || propertyRateId === null || propertyRateId === undefined) return ''

  const cacheKey = String(propertyRateId)
  if (propertyRateCache.has(cacheKey)) return propertyRateCache.get(cacheKey)

  try {
    const { data } = await api.get(`/api/admin/property-rates/${propertyRateId}`)
    const rate = data?.data?.premium_rate ?? data?.premium_rate ?? ''
    const numericRate = rate === '' ? '' : Number(rate)
    propertyRateCache.set(cacheKey, numericRate)
    return rate
  } catch {
    return ''
  }
}

export function usePolicyCrud(
  policy,
  props,
  commitPropertyDrafts,
  devOfficers,
  applyProductionFieldDefaults,
  policyProductionFieldCatalog,
  warranties,
  riskPremium,
  renumberRowsInCurrentOrder,
  hasCalculationRows,
  displayRateRow,
  loadPolicyProductFormFields,
  loadMotorRates,
  loadFormulaRules,
  loadProductScheduleSettings,
  saving,
  tableFields,
  ensureTableFieldValue,
  propertyTableFields,
  topLevelFields,
  rateFormRef,
  isMarineInsuranceClass = false,
  resolveTableColumnTotal = null,
  recalculatePolicyFormulas = null,
  summarySettings = ref(null),
  calculatedRiskRows = ref([]),
  vatSetting = ref(null),
) {
  function syncVehicleAgeFromDates() {
    const hasRegistrationDate = policy.registration_date || policy.registration_date_ad
    const hasPolicyStartDate = policy.policy_period_from_bs || policy.policy_period_from
    const display = vehicleAgeDisplayValue(policy)
    const [years] = display.split(':')

    if (hasRegistrationDate && hasPolicyStartDate && years !== '' && Number.isFinite(Number(years))) {
      policy.vehicle_age = Number(years)
    }
  }

  const hydrating = ref(false)
  const calculatedReady = ref(false)
  const hasExistingPolicy = ref(false)
  // Keep the server record identity separate from the dynamic form fields.
  // The department/product values can be changed by the form, so they are not
  // a reliable way to identify an already-loaded policy when saving an edit.
  const policyId = ref(null)

  async function policyDataForRequest(fieldKeys = null) {
    syncVehicleAgeFromDates()
    const includeCurrency = Boolean(isMarineInsuranceClass?.value ?? isMarineInsuranceClass)
    commitPropertyDrafts()
    policy.properties = policy.properties.map((property, index) => ({
      ...property,
      order: index + 1,
    }))
    syncDevelopmentOfficerValue()
    recalculatePolicyFormulas?.()

    const totals = {}
    const configuredTableFields = [
      ...(tableFields?.value || []),
      ...(propertyTableFields?.value || []).filter((field) => field.control === 'table'),
    ]
    const yearTotalKeys = new Set(
      configuredTableFields.flatMap((field) =>
        (field.columns || [])
          .filter((column) => column.type === 'year')
          .map((column) => `total_${column.value || column.label}`),
      ),
    )
    const numericTotalKeys = new Set(
      configuredTableFields.flatMap((field) =>
        numericTableColumns(field).map((column) => `total_${column.value || column.label}`),
      ),
    )
    const obsoleteYearTotalKeys = new Set(
      [...yearTotalKeys].filter((key) => !numericTotalKeys.has(key)),
    )

    // Manually extract derived table values that are not static form fields.
    // Main-grid table counts and totals (top-level policy fields)
    ;(tableFields?.value || []).forEach((field) => {
      const rows = ensureTableFieldValue?.(policy, field) || []
      const countKey = tableRowCountKey(field)
      if (countKey) totals[countKey] = rows.length

      numericTableColumns(field).forEach((column) => {
        const columnKey = column.value || column.label
        totals[`total_${columnKey}`] = resolveTableColumnTotal
          ? resolveTableColumnTotal(policy, field, column)
          : automaticTableColumnTotal(rows, field, column)
      })
    })

    // Property-tab table counts/totals: per-property + grand values across all properties
    ;(propertyTableFields?.value || [])
      .filter((field) => field.control === 'table')
      .forEach((field) => {
        const countKey = tableRowCountKey(field)

        // Compute and store each property's table count before building grand values.
        policy.properties.forEach((record) => {
          const rows = Array.isArray(record[field.value]) ? record[field.value] : []
          if (countKey) record[countKey] = rows.length
        })

        if (countKey) {
          const grandCount = policy.properties.reduce(
            (count, record) => count + (Number(record[countKey]) || 0),
            0,
          )
          policy[countKey] = grandCount
          totals[countKey] = grandCount
        }

        numericTableColumns(field).forEach((column) => {
          const columnKey = column.value || column.label
          const totalKey = `total_${columnKey}`

          policy.properties.forEach((record) => {
            const rows = Array.isArray(record[field.value]) ? record[field.value] : []
            record[totalKey] = resolveTableColumnTotal
              ? resolveTableColumnTotal(record, field, column)
              : automaticTableColumnTotal(rows, field, column)
          })

          // Derive the grand total from the per-property totals we just set,
          // instead of re-accumulating separately — this is now guaranteed
          // consistent with what you see inside properties[].
          const grandTotal = policy.properties.reduce(
            (sum, record) => sum + (Number(record[totalKey]) || 0),
            0,
          )

          policy[totalKey] = grandTotal
          totals[totalKey] = grandTotal
        })
      })

    // Top-level property_rates fields (non-table) -> `${field.value}_rate` (resolved premium_rate)
    for (const field of (topLevelFields?.value || []).filter(isPropertyRatesField)) {
      totals[`${field.value}_rate`] = await resolvedPropertyRateFrom(policy[field.value])
    }

    // Property-tab property_rates fields (non-table, per property record) -> `${field.value}_rate`
    for (const field of (propertyTableFields?.value || []).filter(isPropertyRatesField)) {
      for (const record of policy.properties) {
        record[`${field.value}_rate`] = await resolvedPropertyRateFrom(record[field.value])
      }
    }

    // Currency/exchange fields keep the selected rate as a policy snapshot and expose a
    // timestamp-scoped numeric formula key such as `exchange_rate_1788335898254`.
    for (const field of (topLevelFields?.value || []).filter(isCurrencyExchangeField)) {
      const snapshot = currencyExchangeSnapshot(policy, field, field.value)
      if (snapshot) {
        totals[currencyExchangeRateKey(field)] = snapshot.rate
        if (includeCurrency) totals[currencyExchangeCurrencyKey(field)] = snapshot.currency
      } else {
        const rateKey = currencyExchangeRateKey(field)
        if (Object.prototype.hasOwnProperty.call(policy, rateKey)) totals[rateKey] = policy[rateKey]
        const currencyKey = currencyExchangeCurrencyKey(field)
        if (includeCurrency && Object.prototype.hasOwnProperty.call(policy, currencyKey)) {
          totals[currencyKey] = policy[currencyKey]
        }
      }
    }
    for (const field of (propertyTableFields?.value || []).filter(isCurrencyExchangeField)) {
      for (const record of policy.properties) {
        const snapshot = currencyExchangeSnapshot(record, field, field.value)
        if (!snapshot) continue
        record[currencyExchangeRateKey(field)] = snapshot.rate
        if (includeCurrency) record[currencyExchangeCurrencyKey(field)] = snapshot.currency
      }
    }
    applyTableCurrencyExchangeRates(policy, topLevelFields?.value, includeCurrency)
    policy.properties.forEach((record) =>
      applyTableCurrencyExchangeRates(record, propertyTableFields?.value, includeCurrency),
    )

    const propertyParentFields = (topLevelFields?.value || []).filter(isPropertyParentField)
    const propertyParentValues = Object.fromEntries(
      propertyParentFields.map((field) => {
        const nestedValue = policy.properties.find((record) => record[field.value] !== undefined)?.[
          field.value
        ]
        return [field.value, policy[field.value] ?? nestedValue ?? '']
      }),
    )
    const propertyParentKeys = new Set(propertyParentFields.map((field) => field.value))
    const properties = policy.properties.map((property) =>
      Object.fromEntries(
        Object.entries(property).filter(
          ([key]) => !propertyParentKeys.has(key) && !obsoleteYearTotalKeys.has(key),
        ),
      ),
    )
    const [vehicleAgeYears = '', vehicleAgeMonths = '', vehicleAgeDays = ''] =
      vehicleAgeDisplayValue(policy).split(':')
    const policyData = stripFormulaShadows({
      ...policy,
      ...propertyParentValues,
      properties,
      ...totals,
      vehicle_age_display: {
        years: vehicleAgeYears,
        months: vehicleAgeMonths,
        days: vehicleAgeDays,
      },
    })
    obsoleteYearTotalKeys.forEach((key) => {
      policyData[key] = null
    })
    if (
      ['additional_policy', 'refund_policy'].includes(policy.policy_type) ||
      (policyData.sum_insured !== undefined && policy.declared_price_excluding_others_goods)
    ) {
      policyData.sum_insured = sumInsuredValue(policy)
    }
    delete policyData.__sum_insured_initial_zero
    delete policyData.schedule_reference
    delete policyData.parent_policy_data

    const careOf = Number(policyData.care_of)
    policyData.care_of =
      policyData.care_of === null || policyData.care_of === ''
        ? null
        : Number.isInteger(careOf)
          ? careOf
          : null

    delete policyData.policy_form_fields
    delete policyData.schedule4_notes
    delete policyData.schedule6_notes
    delete policyData.policy_summary
    delete policyData.policy_number
    delete policyData.policy_no
    POLICY_INFORMATION_FIELDS.forEach((field) => delete policyData[field])

    if (Array.isArray(fieldKeys)) {
      const keep = new Set([
        ...fieldKeys,
        'department_id',
        'product_id',
        'branch_id',
        'fiscal_year_id',
        'proposer_client_id',
        'policy_period_days',
        'calculation_type',
        'calculation_mode',
        'vehicle_age_display',
        ...Object.keys(totals), // dynamic row_count_* / total_* / *_rate keys are not static fields
      ])
      return Object.fromEntries(Object.entries(policyData).filter(([k]) => keep.has(k)))
    }
    return policyData
  }

  function calculatedRiskPremiumRows() {
    // Floating property policies: policy-level premium is the sum of every property.
    const propertyRows = aggregatePropertyCalculationRows(policy.properties)
    if (!Array.isArray(propertyRows)) return riskPremium.value

    const calculatedByKey = new Map(propertyRows.map((row) => [row.field_key, row]))
    return riskPremium.value.map((row) => {
      const calculated = calculatedByKey.get(row.field_key)
      return calculated
        ? {
            ...row,
            risk_description_resolved:
              calculated.risk_description_resolved ?? row.risk_description_resolved,
            premium_amount: calculated.premium_amount,
            rate: calculated.rate,
          }
        : row
    })
  }

  function currentCalculatedRiskPremiumRows() {
    const liveRows = rateFormRef?.value?.calculatedRows?.()
    if (!Array.isArray(liveRows) || !liveRows.length) return calculatedRiskPremiumRows()

    const liveRowsByKey = new Map(liveRows.map((row) => [row.field_key, row]))
    return riskPremium.value.map((row) => {
      const calculated = liveRowsByKey.get(row.field_key)
      return calculated ? { ...row, ...calculated } : row
    })
  }

  function currentPolicySummary(rows = currentCalculatedRiskPremiumRows()) {
    const normalizeTravelPlan = (value) => String(value ?? '').toLowerCase().replace(/[^a-z0-9]+/g, '')
    const selectedTravelPlan = normalizeTravelPlan(policy.plan?.value ?? policy.plan)
    const travelRow = rows.find(
      (row) => selectedTravelPlan && normalizeTravelPlan(String(row?.field_key || '').replace(/^travel_benefit_/, '').replace(/_\d+$/, '')) === selectedTravelPlan &&
        (Number(row.premium_amount) > 0 || Number(row.rate) > 0),
    ) || rows.find(
      (row) => String(row?.field_key || '').startsWith('travel_benefit_') &&
        (Number(row.premium_amount) > 0 || Number(row.rate) > 0),
    )
    if (travelRow) {
      const premiumUsd = Number(travelRow.rate || 0)
      const exchangeRate = Number(policy.travel_exchange_rate || 0)
      const premiumNpr = Number(travelRow.premium_amount || 0) || premiumUsd * exchangeRate
      const vat = premiumNpr * 0.13
      const stampFormula = String(summarySettings.value?.stamp_duty?.formula || '')
      const stampExempt = isStampExempt(policy)
      const stampDuty = stampExempt
        ? 0
        : stampFormula.trim()
          ? evaluateSummaryFormula(stampFormula, policy, rows)
          : useSiteSettingsStore().defaultStampDuty
      const summary = {
        schema_version: 1,
        dynamic_rows: [],
        age_group_rows: [],
        premium_total: { description: 'Premium (NPR)', amount: Number(premiumNpr.toFixed(2)) },
        vat: { description: 'VAT (13%)', rate: 13, amount: Number(vat.toFixed(2)) },
        stamp_duty: { description: 'Stamp Duty', formula: stampFormula, amount: Number(stampDuty.toFixed(2)), exempt: stampExempt },
        total: { description: 'Total', amount: Number((premiumNpr + vat + stampDuty).toFixed(2)) },
      }
      policy.policy_summary = summary
      return summary
    }
    const summary = buildPolicyPremiumSummary({
      settings: summarySettings.value,
      rows,
      policy,
      vatSetting: vatSetting.value,
      defaultStampDuty: useSiteSettingsStore().defaultStampDuty,
    })
    if (summary) policy.policy_summary = summary
    return summary
  }

  function isOwnershipTransferData(data) {
    return data?.policy_type === 'ownership_transfer' || data?.endorsement_type === 'ownership_transfer_endorsement'
  }

  async function refreshStalePolicyCalculation(serverPolicy) {
    if (!serverPolicy?.calculation_is_stale || !rateFormRef?.value) return

    await nextTick()
    const normalizedRiskPremium = renumberRowsInCurrentOrder(currentCalculatedRiskPremiumRows())
    const policyRiskPremium = policyRiskPremiumRows(normalizedRiskPremium)
    syncCalculatedPolicyValues(policyRiskPremium)
    const policySummary = currentPolicySummary(normalizedRiskPremium)
    const policyData = await policyDataForRequest()

    await api.post('/api/policies', {
      policy_id: policyId.value,
      policy_number: policy.policy_number?.trim() || null,
      document_no: policy.document_no || null,
      department_id: policy.department_id,
      product_id: policy.product_id,
      branch_id: policy.branch_id || null,
      fiscal_year_id: policy.fiscal_year_id || null,
      client_id: props.clientId || null,
      policy_data: policyData,
      risk_premium: policyRiskPremium,
      policy_summary: policySummary,
    })
    riskPremium.value = normalizedRiskPremium
  }

  function syncCalculatedPolicyValues(rows) {
    rows.forEach((row) => {
      if (!row.field_key) return
      policy[row.field_key] = row.premium_amount ?? (row.row_type === 'group' ? null : 0)
    })
  }

  function policyRiskPremiumRows(rows) {
    return rows.map((row) => ({
      ...row,
      risk_description: row.risk_description,
      premium_amount: row.premium_amount ?? (row.row_type === 'group' ? null : 0),
    }))
  }

  function syncDevelopmentOfficerValue() {
    const currentValue = policy.development_officer
    if (currentValue === null || currentValue === undefined || currentValue === '') return

    const normalized = String(currentValue).trim()
    const matchedOfficer = devOfficers.value.find(
      (user) => String(user.id) === normalized || String(user.name || '').trim() === normalized,
    )

    if (matchedOfficer && String(matchedOfficer.id) !== normalized) {
      policy.development_officer = matchedOfficer.id
    }
  }

  async function loadLatestPolicy(
    scope = {},
    includeCalculationData = true,
    includeScheduleData = includeCalculationData,
  ) {
    hasExistingPolicy.value = false
    policyId.value = null
    if (!props.clientId && !(props.initialDocumentNo || policy.document_no)) return
    const requestedDepartmentId = scope.department_id || policy.department_id || undefined
    const requestedProductId = scope.product_id || policy.product_id || undefined

    const loadConfiguredRiskPremium = async () => {
      if (!requestedDepartmentId || !requestedProductId) return
      const { data: rateData } = await api.get('/api/policy/risk-premium', {
        params: { department_id: requestedDepartmentId, product_id: requestedProductId },
      })
      riskPremium.value = (rateData.data ?? []).map(displayRateRow)
    }

    const { data } = await api.get('/api/policies/latest', {
      params: {
        client_id: props.clientId || undefined,
        policy_id: props.initialPolicyId || undefined,
        department_id: requestedDepartmentId,
        product_id: requestedProductId,
        fiscal_year_id: policy.fiscal_year_id || undefined,
        document_no: props.initialDocumentNo || policy.document_no || undefined,
      },
    })
    if (!data) {
      if (includeCalculationData) {
        await loadConfiguredRiskPremium()
        await loadFormulaRules({
          department_id: requestedDepartmentId,
          product_id: requestedProductId,
        })
        if (includeScheduleData)
          await loadProductScheduleSettings({ product_id: requestedProductId })
      }
      calculatedReady.value = hasCalculationRows(riskPremium.value)
      return null
    }
    hydrating.value = true
    hasExistingPolicy.value = true
    policyId.value = data.id
    const storedPolicyData = data.policy_data || {}

    policy.sum_insured_depreciation_note = ''
    Object.assign(policy, storedPolicyData)
    // Stored snapshots may hold properties as null or an object keyed by index.
    if (!Array.isArray(policy.properties)) {
      policy.properties =
        policy.properties && typeof policy.properties === 'object'
          ? Object.values(policy.properties)
          : []
    }
    syncVehicleAgeFromDates()
    policy.policy_number = data.policy_number || storedPolicyData.policy_number || ''
    policy.parent_policy_number = data.parent_policy_number || ''
    policy.document_no = data.document_no || ''
    policy.endorsement_no = data.endorsement_no || ''
    policy.policy_type = data.policy_type || storedPolicyData.policy_type || ''
    policy.endorsement_type = data.endorsement_type || storedPolicyData.endorsement_type || ''
    policy.parent_policy_id = data.parent_policy_id || storedPolicyData.parent_policy_id || null
    // The original policy's values, to charge only what an endorsement changes; never saved.
    policy.parent_policy_data = data.parent_policy_data || null
    policy.is_approved = !!data.verified_at
    policy.approved_at = data.approved_at || data.verified_at || ''
    policy.credit_note_locked = !!data.credit_note_generated_at
    policy.policy_summary = data.policy_summary || null
    // What endorsement schedules print as "attached to"; display only, never saved.
    policy.schedule_reference = data.schedule_reference || null
    POLICY_INFORMATION_FIELDS.forEach((field) => {
      if (Object.prototype.hasOwnProperty.call(data, field)) policy[field] = data[field]
    })
    syncVehicleAgeFromDates()

    if (requestedDepartmentId) policy.department_id = requestedDepartmentId
    if (requestedProductId) policy.product_id = requestedProductId
    // The legacy policy_data snapshot may contain a branch code/name. Always
    // prefer the validated top-level foreign key returned by the API.
    if (Object.prototype.hasOwnProperty.call(data, 'branch_id')) {
      policy.branch_id = data.branch_id ?? ''
    }
    if (data.fiscal_year_id) policy.fiscal_year_id = data.fiscal_year_id
    policy.__sum_insured_initial_zero =
      ['additional_policy', 'refund_policy'].includes(data.policy_type) && Number(policy.sum_insured || 0) === 0

    applyProductionFieldDefaults(Object.values(policyProductionFieldCatalog))
    syncDevelopmentOfficerValue()
    // Only a plain object of named fields. A JSON string spread here would add one key per
    // character, and those keys were saved back and grew on every load and save.
    Object.keys(warranties).forEach((key) => {
      if (/^\d+$/.test(key)) delete warranties[key]
    })
    const loadedWarranties =
      data.warranties && typeof data.warranties === 'object' && !Array.isArray(data.warranties)
        ? data.warranties
        : {}
    Object.entries(loadedWarranties).forEach(([key, value]) => {
      if (!/^\d+$/.test(key)) warranties[key] = value
    })
    if (includeCalculationData) {
      // Existing policies restore their saved snapshot first. A legacy record
      // is handled by the API fallback from calculation_result to risk_premium.
      if (Array.isArray(data.risk_premium) && data.risk_premium.length) {
        const resetCalculation =
          ['additional_policy', 'refund_policy'].includes(data.policy_type) && Number(policy.sum_insured || 0) === 0
        riskPremium.value = data.risk_premium.map((row) => {
          const displayed = displayRateRow(row)
          if (resetCalculation && row.row_type !== 'group') {
            if (row.field_key) policy[row.field_key] = 0
            displayed.premium_amount = 0
          }
          return displayed
        })
      }
    }
    if (includeCalculationData) {
      const hasSavedTravelRows = (data.risk_premium || []).some((row) =>
        String(row?.field_key || '').startsWith('travel_benefit_'),
      )
      // An ownership transfer only changes the owner: it keeps the policy's risk & premium as copied.
      const keepsCopiedPremium =
        isOwnershipTransferData(data) && Array.isArray(data.risk_premium) && data.risk_premium.length > 0
      // A stale policy must use the latest master rows before recalculation.
      if (
        !keepsCopiedPremium && (data.calculation_is_stale ||
        ((data.calculation_mode ?? storedPolicyData.calculation_mode) !== 'manual' && !hasSavedTravelRows) ||
        !Array.isArray(data.risk_premium) ||
        !data.risk_premium.length)
      ) {
        await loadConfiguredRiskPremium()
      }
      if (keepsCopiedPremium) {
        riskPremium.value.forEach((row) => {
          if (row.premium_amount === null || row.premium_amount === undefined) return
          row.amount_edited = true
          row.rate_edited = true
        })
      }
      // Manual policies saved before edit flags existed keep their saved figures.
      if ((data.calculation_mode ?? storedPolicyData.calculation_mode) === 'manual') {
        riskPremium.value.forEach((row) => {
          if (row.premium_amount === null || row.premium_amount === undefined) return
          row.amount_edited ??= true
          row.rate_edited ??= true
        })
      }
      await loadFormulaRules({ department_id: policy.department_id, product_id: policy.product_id })
      if (
        calculatedRiskRows?.value &&
        riskPremium.value.some((row) => String(row?.field_key || '').startsWith('travel_benefit_'))
      ) {
        calculatedRiskRows.value = riskPremium.value.map((row) => ({ ...row }))
      }
      if (includeScheduleData) await loadProductScheduleSettings({ product_id: policy.product_id })
      if (!keepsCopiedPremium) await refreshStalePolicyCalculation(data)
    }
    calculatedReady.value = hasCalculationRows(riskPremium.value)
    await nextTick()
    hydrating.value = false

    return data
  }

  async function saveDetailsAndCalculate(fieldKeys = null) {
    if (!policy.department_id || !policy.product_id)
      return toast.error('Select department and product first.')
    saving.value = true
    try {
      policy.issue_time = new Date().toTimeString().slice(0, 5)
      policy.registration_date_ad = bsToAd(policy.registration_date)

      if (!calculatedReady.value && policy.calculation_mode !== 'manual') {
        const { data } = await api.post('/api/policy/calculate', {
          department_id: policy.department_id,
          product_id: policy.product_id,
          policy_data: await policyDataForRequest(fieldKeys),
        })
        riskPremium.value = data
        // CalculationForm derives its output from these rows. Wait for it to
        // receive the new rows before taking the save snapshot below.
        await nextTick()
        await loadMotorRates({ department_id: policy.department_id, product_id: policy.product_id })
        await loadFormulaRules({
          department_id: policy.department_id,
          product_id: policy.product_id,
        })
      }

      // Ensure any custom-formula percent literals (e.g. "50%") are captured into `rate`
      const rowsToNormalize = currentCalculatedRiskPremiumRows().map((r) => {
        try {
          if ((!r.rate || Number(r.rate) === 0) && r.custom_formula_expression) {
            const m = String(r.custom_formula_expression).match(
              /([+-]?(?:\d+(?:\.\d+)?|\.\d+))\s*%/,
            )
            if (m) return { ...r, rate: Number(m[1]) }
          }
        } catch {
          // ignore
        }
        return r
      })
      const normalizedRiskPremium = renumberRowsInCurrentOrder(rowsToNormalize)
      const policyRiskPremium = policyRiskPremiumRows(normalizedRiskPremium)
      syncCalculatedPolicyValues(policyRiskPremium)
      const policySummary = currentPolicySummary(normalizedRiskPremium)

      // Step 2 normally saves a restricted set of production fields. Include
      // the calculation outputs as well, otherwise the UI shows freshly
      // calculated values while policy_data still contains the prior values.
      const policyData = await policyDataForRequest(
        Array.isArray(fieldKeys)
          ? [
              ...new Set([
                ...fieldKeys,
                ...policyRiskPremium.map((row) => row.field_key).filter(Boolean),
              ]),
            ]
          : null,
      )
      const { data: savedPolicy } = await api.post('/api/policies', {
        policy_id: policyId.value,
        policy_number: policy.policy_number?.trim() || null,
        document_no: policy.document_no || null,
        ...policyInformationForRequest(policy),
        department_id: policy.department_id,
        product_id: policy.product_id,
        branch_id: policy.branch_id || null,
        fiscal_year_id: policy.fiscal_year_id || null,
        client_id: props.clientId || null,
        policy_data: policyData,
        risk_premium: policyRiskPremium,
        policy_summary: policySummary,
      })
      policyId.value = savedPolicy?.id ?? policyId.value
      riskPremium.value = normalizedRiskPremium
      calculatedReady.value = true
      toast.success('Details and calculation saved')
      return true
    } catch (error) {
      console.error('Save error:', error)
      toast.error(error.response?.data?.message || error.message || 'Failed to save')
      return false
    } finally {
      saving.value = false
    }
  }

  async function savePolicy(fieldKeys = null, opts = {}) {
    const {
      includeRiskPremium = false,
      includePolicySummary = false,
      includeWarranties = false,
    } = opts
    saving.value = true
    try {
      policy.issue_time = new Date().toTimeString().slice(0, 5)
      policy.registration_date_ad = bsToAd(policy.registration_date)
      const policyData = await policyDataForRequest(fieldKeys)
      const body = {
        policy_id: policyId.value,
        policy_number: policy.policy_number?.trim() || null,
        document_no: policy.document_no || null,
        ...policyInformationForRequest(policy),
        department_id: policy.department_id || null,
        product_id: policy.product_id || null,
        branch_id: policy.branch_id || null,
        fiscal_year_id: policy.fiscal_year_id || null,
        client_id: props.clientId || null,
        policy_data: policyData,
      }
      if (includeRiskPremium) {
        const normalizedRiskPremium = renumberRowsInCurrentOrder(currentCalculatedRiskPremiumRows())
        body.risk_premium = policyRiskPremiumRows(normalizedRiskPremium)
        if (includePolicySummary) body.policy_summary = currentPolicySummary(normalizedRiskPremium)
      }
      if (includeWarranties) {
        // Save template text with @field references filled in, so schedules print values.
        Object.assign(
          warranties,
          resolveWarrantiesText(warranties, {
            fields: topLevelFields?.value || [],
            policy,
            defaultStampDuty: useSiteSettingsStore().defaultStampDuty,
          }),
        )
        body.warranties = warranties
      }
      const { data: savedPolicy } = await api.post('/api/policies', body)
      policyId.value = savedPolicy?.id ?? policyId.value
      if (savedPolicy?.document_no) policy.document_no = savedPolicy.document_no
      policy.policy_number = savedPolicy?.policy_number ?? ''
      toast.success('Policy saved')
      return true
    } catch (error) {
      toast.error(error.response?.data?.message || 'Failed to save policy')
      return false
    } finally {
      saving.value = false
    }
  }

  async function saveAndNext(nextStep, fieldKeys = null) {
    if (await savePolicy(fieldKeys)) nextStep()
  }

  async function saveStep2AndNext(nextStep, fieldKeys = null) {
    if (await saveDetailsAndCalculate(fieldKeys)) nextStep()
  }

  async function saveCalculation(fieldKeys = null) {
    await savePolicy(fieldKeys, { includeRiskPremium: true, includePolicySummary: true })
  }

  async function saveWarranties(fieldKeys = []) {
    return savePolicy(fieldKeys, { includeWarranties: true })
  }

  async function saveWarrantiesAndNext(nextStep, fieldKeys = []) {
    if (await saveWarranties(fieldKeys)) nextStep()
  }

  async function saveInvoiceDetails(fieldKeys = null) {
    return savePolicy(fieldKeys)
  }

  return {
    policyId,
    hydrating,
    calculatedReady,
    hasExistingPolicy,
    policyDataForRequest,
    syncDevelopmentOfficerValue,
    loadLatestPolicy,
    saveDetailsAndCalculate,
    savePolicy,
    saveAndNext,
    saveStep2AndNext,
    saveCalculation,
    saveWarranties,
    saveWarrantiesAndNext,
    saveInvoiceDetails,
  }
}
