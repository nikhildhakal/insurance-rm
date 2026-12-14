import { unref } from 'vue'
import { evaluateDateAwareFormula } from '@/lib/dateFormula'
import { vehicleAgeDisplayValue } from '@/lib/vehicleAge'
import { matchDirectValueRow } from '@/lib/directValueMatch'
import { getPolicyProductionFieldOptions } from '@/components/policies/data/policyProductionFields'
import {
  getRiskNatureOptions,
  loadRiskNatures,
} from '@/components/underwriting/templates/data/schedule7Relations'
import {
  currencyExchangeRateValue,
  normalizeCurrencyExchangeValue,
} from '@/lib/policyUtils'

const exactFieldReferenceKey = (value) =>
  String(value || '')
    .trim()
    .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1] || ''

const managedScalarKeys = (value) => [
  ...new Set(
    [...String(value || '').matchAll(/@((?:settings_|lookup_)[a-zA-Z0-9_]+)/g)].map(
      (match) => match[1],
    ),
  ),
]

export function usePolicyProductionFields(
  policy,
  productionFields,
  agents,
  devOfficers,
  subDevOfficers,
  banks,
  templates,
  marineGoodsOptions,
  dynamicLookupOptions,
  AppSelect,
  AppInput,
  getPolicyProductionFieldValue,
  resolvePolicyOptionValue,
  formulaValuesRef = null,
  formulaOptionsRef = null,
) {
  function formulaValuesFor(record = policy) {
    return { ...unref(formulaValuesRef), ...record }
  }

  const formulaReferenceKeys = (value) => [
    ...String(value || '').matchAll(/#([a-zA-Z_][a-zA-Z0-9_]*)/g),
  ].map((match) => match[1])

  function resolveSavedFormula(key, record) {
    const formula = (unref(formulaOptionsRef) || []).find(
      (item) => [item.field_key, item.value, item.token_key].some((candidate) => String(candidate || '').replace(/^#/, '') === key),
    )
    if (!formula) return 0

    const values = formulaValuesFor(record)
    const fieldValue = (fieldKey) => {
      const ageField = productionFields.value.find(
        (field) => field.value === fieldKey && field.control === 'age',
      )
      if (ageField || ['vehicle_age', 'age_of_vehicle'].includes(String(fieldKey || '').toLowerCase())) {
        const ageDisplay = values.vehicle_age_display ?? record?.vehicle_age_display
        if (
          ageDisplay &&
          typeof ageDisplay === 'object' &&
          ageDisplay.years !== '' &&
          ageDisplay.years !== null &&
          ageDisplay.years !== undefined
        ) {
          const years = Number(ageDisplay.years)
          if (Number.isFinite(years)) return years
        }
        const agePolicy = record === policy ? record : { ...policy, ...record }
        const [years] = vehicleAgeDisplayValue(agePolicy, fieldKey).split(':')
        return Number.isFinite(Number(years)) ? Number(years) : 0
      }
      const raw = values[fieldKey]
      if (raw && typeof raw === 'object') {
        return raw.value ?? raw.amount ?? raw.total ?? raw.sum_insured ?? raw.id ?? raw.key ?? ''
      }
      return raw
    }
    const amountFor = (row) => {
      const amount = /(?:^|_)rate$/i.test(String(formula.field_key || '')) && row?.premium_rate !== undefined
        ? row.premium_rate
        : row?.amount
      return Number(amount || 0) * (row?.amount_type === 'percent' ? 0.01 : 1)
    }
    const config = formula.formula_config || {}

    if (config.travel_matrix) {
      const matrix = config.travel_matrix
      const age = Number(fieldValue(matrix.age_field))
      const days = Number(fieldValue(matrix.days_field))
      const plan = String(fieldValue(matrix.plan_field || 'plan') ?? '')
      const area = String(fieldValue(matrix.area_field || 'area') ?? '')
      const tables = matrix.tables || { default: { default: matrix } }
      const planKey = Object.keys(tables).find((candidate) => candidate.toLowerCase() === plan.toLowerCase())
      const planTables = tables[plan] || tables[planKey] || tables.default || Object.values(tables)[0] || {}
      const areaKey = Object.keys(planTables).find((candidate) => candidate.toLowerCase() === area.toLowerCase())
      const table = planTables[area] || planTables[areaKey] || planTables.default || Object.values(planTables)[0]
      const ageIndex = (table?.age_bands || []).findIndex(
        (band) => age >= Number(band.min) && age <= Number(band.max),
      )
      const period = (table?.periods || []).find(
        (item) => days >= Number(item.min) && days <= Number(item.max),
      )
      return ageIndex >= 0 && period ? Number(period.amounts?.[ageIndex] || 0) : 0
    }

    if (formula.rule_type === 'lookup') {
      const matchValue = fieldValue(config.match_field)
      const columnValue = fieldValue(config.column_field)
      const item = (unref(marineGoodsOptions) || []).find(
        (option) => String(option.value) === String(matchValue),
      )
      const rateKey = config.column_map?.[columnValue]
      return item?._rate?.[rateKey] ? Number(item._rate[rateKey]) : 0
    }

    if (formula.rule_type === 'multi_condition') {
      const matched = (formula.formula_config?.conditions || []).find((row) =>
        Object.entries(row.conditions || {}).every(([field, condition]) => {
          const value = fieldValue(field)
          if (condition?.value !== '' && condition?.value !== null && condition?.value !== undefined) {
            return String(value ?? '').trim().toLowerCase() === String(condition.value).trim().toLowerCase()
          }
          const numeric = Number(value)
          return Number.isFinite(numeric) &&
            (condition?.min === '' || condition?.min == null || numeric >= Number(condition.min)) &&
            (condition?.max === '' || condition?.max == null || numeric <= Number(condition.max))
        }),
      )
      return matched ? amountFor(matched) : 0
    }

    const inputValue = fieldValue(formula.input_key)
    if (formula.rule_type === 'fixed') {
      return amountFor(matchDirectValueRow(formula.formula_config?.direct_values, inputValue))
    }

    const conditionalField = config.conditional_field
    const conditionalValue = conditionalField ? fieldValue(conditionalField) : ''
    const conditionalTable = Object.entries(config.conditional_tables || {}).find(
      ([value]) => String(value).trim().toLowerCase() === String(conditionalValue ?? '').trim().toLowerCase(),
    )?.[1]
    const tiers = conditionalTable || config.tiers || []
    const tier = tiers.find((row) =>
      (row.min === '' || row.min == null || Number(inputValue) >= Number(row.min)) &&
      (row.max === '' || row.max == null || Number(inputValue) <= Number(row.max)),
    )
    return amountFor(tier)
  }

  function evaluateProductionFormula(expression, record = policy, fields = productionFields.value) {
    const resolved = String(expression || '').replace(/#([a-zA-Z_][a-zA-Z0-9_]*)/g, (_, key) => {
      const value = resolveSavedFormula(key, record)
      return `(${Number.isFinite(Number(value)) ? Number(value) : 0})`
    })
    return evaluateDateAwareFormula(resolved, formulaValuesFor(record), fields)
  }

  function resolveManagedScalarDefault(field, record = policy) {
    const defaultValue = field.defaultValue
    const scalarKeys = managedScalarKeys(defaultValue)
    const formulaKeys = formulaReferenceKeys(defaultValue)
    if (!scalarKeys.length && !formulaKeys.length) return defaultValue

    const values = formulaValuesFor(record)
    if (!scalarKeys.every((key) => Object.prototype.hasOwnProperty.call(values, key))) {
      return defaultValue
    }

    const directKey = exactFieldReferenceKey(defaultValue)
    if (directKey && scalarKeys.includes(directKey)) return values[directKey]

    if (field.control === 'input') {
      return evaluateProductionFormula(defaultValue, record)
    }

    return defaultValue
  }

  function opts(field) {
    if (field === 'agency')
      return agents.value.map((agent) => ({ value: agent.id, label: agent.name }))
    if (field === 'development_officer')
      return devOfficers.value.map((user) => ({ value: user.id, label: user.name }))
    if (field === 'sub_development_officer')
      return subDevOfficers.value.map((user) => ({ value: user.id, label: user.name }))
    if (field === 'bank_finance')
      return banks.value.map((bank) => ({
        value: bank.id,
        label: bank.bank_name_np
          ? `${bank.bank_name} (${bank.bank_name_np})`
          : bank.bank_name,
        bank,
      }))
    return templates.value
      .filter((o) => o.field_key === field)
      .map((o) => ({ value: o.id, label: o.label, text: o.text }))
  }

  function hasOpts(field) {
    return opts(field).length > 0
  }

  function controlFor(field) {
    if (['development_officer', 'sub_development_officer', 'bank_finance'].includes(field))
      return AppSelect
    return hasOpts(field) ? AppSelect : AppInput
  }

  function productionControlFor(field) {
    if (
      field.value === 'include_towing_charge' ||
      field.value === 'used_only_for_private_purposes' ||
      field.value === 'rsd_terrorism_cover'
    )
      return AppSelect
    if (field.control === 'template') return controlFor(field.value)
    if (field.control === 'dynamic') return AppSelect
    if (field.control === 'marine_goods') return AppSelect
    if (field.control === 'select') return AppSelect
    if (field.control === 'checkbox') return AppSelect
    if (field.control === 'date') return AppInput
    return AppInput
  }

  function productionTypeFor(field) {
    if (field.control === 'date') return 'date'
    return field.type || 'text'
  }

  function dynamicSourceFor(field) {
    return field.dynamicSource || field.dynamic_source || 'risk_natures'
  }

  function dynamicOptionsFor(field) {
    return dynamicLookupOptions[dynamicSourceFor(field)] || []
  }

  function sortOptionsSourceFields(fieldValues) {
    const sorted = []
    const visit = (fv, seen = new Set()) => {
      if (sorted.includes(fv) || seen.has(fv)) return
      seen.add(fv)
      const target = productionFields.value.find((f) => f.value === fv)
      ;(target?.optionsSource?.fields || []).forEach((dep) => {
        if (fieldValues.includes(dep)) visit(dep, seen)
      })
      sorted.push(fv)
    }
    fieldValues.forEach((fv) => visit(fv))
    return sorted
  }
  function productionOptionsFor(field, record = policy) {
    if (field.optionsSource?.fields?.length) {
      const orderedFields = sortOptionsSourceFields(field.optionsSource.fields)
      const key = orderedFields.map((f) => record[f] ?? '').join('||')
      return field.optionsSource.map?.[key] || []
    }
    if (field.optionsSource?.field) {
      const controllingValue = record[field.optionsSource.field]
      return field.optionsSource.map?.[controllingValue] || []
    }
    if (
      field.value === 'include_towing_charge' ||
      field.value === 'used_only_for_private_purposes' ||
      field.value === 'rsd_terrorism_cover'
    ) {
      return field.options && field.options.length
        ? field.options
        : [
            { value: 'Yes', label: 'Yes' },
            { value: 'No', label: 'No' },
          ]
    }
    if (field.control === 'dynamic') return dynamicOptionsFor(field)
    if (field.control === 'marine_goods') return marineGoodsOptions.value
    return getPolicyProductionFieldOptions(field, opts, record[field.value])
  }

  function productionValueFor(field, record = policy) {
    if (field.value === 'vehicle_age') return record[field.value] ?? ''
    const currentValue = record[field.value]
    if (
      (managedScalarKeys(field.defaultValue).length || formulaReferenceKeys(field.defaultValue).length) &&
      (currentValue === null ||
        currentValue === undefined ||
        currentValue === '' ||
        currentValue === field.defaultValue)
    ) {
      return resolveManagedScalarDefault(field, record)
    }
    return getPolicyProductionFieldValue(field, record)
  }

  function productionModelValueFor(field, record = policy) {
    if (field.control === 'checkbox') {
      const value = record[field.value]
      return Array.isArray(value) ? value : value === null || value === undefined || value === '' ? [] : [value]
    }
    if (!['select', 'dynamic', 'marine_goods'].includes(field.control)) return record[field.value]
    return resolvePolicyOptionValue(productionOptionsFor(field, record), record[field.value])
  }

  function recalcFormulaFields() {
    productionFields.value.forEach((field) => {
      if (field.control === 'exchange_rate') {
        const sourceKey = exactFieldReferenceKey(field.defaultValue)
        const result = currencyExchangeRateValue(policy[sourceKey])
        if (policy[field.value] !== result) policy[field.value] = result
        return
      }
      if (field.control === 'input' && /[@#]/.test(String(field.defaultValue || ''))) {
        const numericField = field.type === 'number' || Boolean(field.numeric)
        const scalarKeys = managedScalarKeys(field.defaultValue)
        const values = formulaValuesFor(policy)
        if (
          scalarKeys.length &&
          !scalarKeys.every((key) => Object.prototype.hasOwnProperty.call(values, key))
        ) {
          return
        }
        const directKey = exactFieldReferenceKey(field.defaultValue)
        if (!numericField && !directKey?.startsWith('lookup_')) return
        const result = directKey
          ? values[directKey]
          : evaluateProductionFormula(field.defaultValue, policy)
        if (
          result !== null &&
          result !== undefined &&
          (!numericField || Number.isFinite(Number(result))) &&
          policy[field.value] !== result
        ) {
          policy[field.value] = result
        }
      }
    })
  }
  function applyProductionFieldDefaults(fields = productionFields.value) {
    fields.forEach((field) => {
      if (field.defaultValue === undefined) return
      const hasManagedScalar = managedScalarKeys(field.defaultValue).length > 0
      const hasFormulaReference = formulaReferenceKeys(field.defaultValue).length > 0
      if (
        policy[field.value] === null ||
        policy[field.value] === '' ||
        policy[field.value] === undefined ||
        ((hasManagedScalar || hasFormulaReference) && policy[field.value] === field.defaultValue)
      ) {
        if (field.control === 'currency') {
          policy[field.value] = normalizeCurrencyExchangeValue(field.defaultValue)
        } else if (field.control === 'exchange_rate') {
          const sourceKey = exactFieldReferenceKey(field.defaultValue)
          policy[field.value] = currencyExchangeRateValue(policy[sourceKey])
        } else {
          policy[field.value] = hasManagedScalar || hasFormulaReference
            ? resolveManagedScalarDefault(field, policy)
            : field.defaultValue
        }
      }
    })
  }

  // async function loadDynamicLookupOptions() {
  //   try {
  //     const { data } = await api.get('/api/admin/risk-natures')
  //     const rows = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
  //     dynamicLookupOptions.risk_natures = rows.map((row) => ({
  //       value: row.id,
  //       label: row.nepali_name ? `${row.nature_of_risk} (${row.nepali_name})` : row.nature_of_risk,
  //     }))
  //   } catch {
  //     dynamicLookupOptions.risk_natures = []
  //   }
  // }

  async function loadDynamicLookupOptions() {
    try {
      await loadRiskNatures()
      dynamicLookupOptions.risk_natures = getRiskNatureOptions()
    } catch {
      dynamicLookupOptions.risk_natures = []
    }
  }

  return {
    opts,
    hasOpts,
    controlFor,
    productionControlFor,
    productionTypeFor,
    dynamicSourceFor,
    dynamicOptionsFor,
    productionOptionsFor,
    productionValueFor,
    productionModelValueFor,
    evaluateProductionFormula,
    recalcFormulaFields,
    applyProductionFieldDefaults,
    loadDynamicLookupOptions,
    sortOptionsSourceFields,
  }
}
