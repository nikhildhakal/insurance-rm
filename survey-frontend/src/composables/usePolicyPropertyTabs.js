import { computed, ref, watch } from 'vue'
import { evaluateFormula } from '@/lib/formulaEval'
import { evaluateDateAwareFormula } from '@/lib/dateFormula'
import {
  currencyExchangeRateKey,
  currencyExchangeRateValue,
  isPolicyTableColumnVisible,
  isPropertyParentField,
  isPropertyRepeatCountField,
  normalizeCurrencyExchangeValue,
  normalizePropertyRateValue,
} from '@/lib/policyUtils'

const exactFieldReferenceKey = (value) =>
  String(value || '')
    .trim()
    .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1] || ''

export function usePolicyPropertyTabs(
  policy,
  productionFields,
  openPropertyDrafts,
  isPropertyInsuranceProduct,
  marineGoodsOptions,
  dynamicOptionsFor,
  opts,
  getPolicyProductionFieldOptions,
  resolvePolicyOptionValue,
  formulaValuesRef = null,
) {
  const supplementalValues = () => formulaValuesRef?.value ?? formulaValuesRef ?? {}

  function recalcTableFormulaColumns(field, row, visibilityRecord = {}) {
    ;(field.columns || []).forEach((column) => {
      if (column.control === 'currency_exchange') {
        row[currencyExchangeRateKey(column)] = currencyExchangeRateValue(
          row[column.value || column.label] ?? column.defaultValue,
        )
      }
    })
    const formulaValues = { ...supplementalValues(), ...policy, ...visibilityRecord, ...row }
    ;(field.columns || []).forEach((column) => {
      if (
        !isPolicyTableColumnVisible(column, formulaValues, field, productionFields.value, [row])
      ) {
        formulaValues[column.value || column.label] = 0
      }
    })
    const formulaColumns = (field.columns || []).filter(
      (column) =>
        column.control === 'input' &&
        column.type !== 'year' &&
        (column.type === 'number' || column.numeric) &&
        String(column.defaultValue || '').includes('@'),
    )
    for (let pass = 0; pass < formulaColumns.length + 2; pass++) {
      let changed = false
      formulaColumns.forEach((column) => {
        const key = column.value || column.label
        const result = evaluateFormula(column.defaultValue, formulaValues)
        if (result !== null && row[key] !== result) {
          row[key] = result
          changed = true
        }
        formulaValues[key] = isPolicyTableColumnVisible(
          column,
          { ...formulaValues, ...row },
          field,
          productionFields.value,
          [row],
        )
          ? row[key]
          : 0
      })
      if (!changed) break
    }
    return row
  }

  function recalcPropertyFormulaFields(record) {
    const values = { ...supplementalValues(), ...policy, ...record }
    propertyFormFields.value.forEach((field) => {
      if (field.control === 'exchange_rate') {
        const sourceKey = exactFieldReferenceKey(field.defaultValue)
        record[field.value] = currencyExchangeRateValue(values[sourceKey])
        return
      }
      if (field.control !== 'input' || !String(field.defaultValue || '').includes('@')) return
      const directKey = exactFieldReferenceKey(field.defaultValue)
      const numericField = field.type === 'number' || Boolean(field.numeric)
      if (!numericField) {
        if (directKey.startsWith('lookup_') && values[directKey] !== undefined) {
          record[field.value] = values[directKey]
        }
        return
      }
      const result = evaluateDateAwareFormula(field.defaultValue, values, propertyFormFields.value)
      if (result !== null) record[field.value] = result
    })
  }
  const activePropertyTab = ref(0)

  const propertyParentFields = computed(() => productionFields.value.filter(isPropertyParentField))

  const propertyCountField = computed(() =>
    propertyParentFields.value.find(isPropertyRepeatCountField),
  )

  const propertyFormFields = computed(() =>
    productionFields.value.filter(
      (field) =>
        field.control !== 'section' &&
        !isPropertyParentField(field) &&
        (propertyCountField.value ? true : field.multi_view_fields === 1),
    ),
  )

  function emptyPropertyValues() {
    const draft = {}
    propertyFormFields.value.forEach((field) => {
      draft[field.value] =
        field.control === 'address'
          ? {
              province_id: '',
              district_id: '',
              local_level_id: '',
              ward_no: '',
              tole: '',
              house_no: '',
            }
          : field.control === 'property_rates'
            ? normalizePropertyRateValue(field.defaultValue)
            : field.control === 'currency_exchange'
              ? normalizeCurrencyExchangeValue(field.defaultValue)
              : field.control === 'currency'
                ? normalizeCurrencyExchangeValue(field.defaultValue)
                : field.control === 'exchange_rate'
                  ? ''
                  : field.control === 'table'
                    ? [
                        recalcTableFormulaColumns(
                          field,
                          Object.fromEntries(
                            (field.columns || []).map((column) => [
                              column.value || column.label,
                              column.defaultValue ?? '',
                            ]),
                          ),
                          draft,
                        ),
                      ]
                    : (field.defaultValue ?? '')
    })
    return draft
  }

  // Auto-create/remove property tabs whenever the "Number of Property" value changes
  watch(
    () => {
      const key = propertyCountField.value?.value || ''
      return [key, key ? policy[key] : null, isPropertyInsuranceProduct.value]
    },
    ([, count, isProperty]) => {
      if (!isProperty) return
      const n = propertyCountField.value ? Math.max(1, Number(count) || 0) : 1
      const current = policy.properties.length
      if (n > current) {
        for (let i = current; i < n; i++) {
          policy.properties.push({ ...emptyPropertyValues(), order: i + 1 })
        }
      } else if (n < current) {
        policy.properties.splice(n)
        policy.properties.forEach((property, index) => {
          property.order = index + 1
        })
      }
      policy.properties.forEach(recalcPropertyFormulaFields)
      if (activePropertyTab.value > n - 1) activePropertyTab.value = Math.max(0, n - 1)
    },
    { immediate: true },
  )

  function openAddPropertyForm() {
    openPropertyDrafts.value.push({
      uid: Date.now() + Math.random(),
      editIndex: null,
      values: emptyPropertyValues(),
    })
  }

  function openEditPropertyForm(index) {
    openPropertyDrafts.value.push({
      uid: Date.now() + Math.random(),
      editIndex: index,
      values: { ...policy.properties[index] },
    })
  }

  function removeProperty(index) {
    policy.properties.splice(index, 1)
  }

  function cancelPropertyDraft(uid) {
    openPropertyDrafts.value = openPropertyDrafts.value.filter((draft) => draft.uid !== uid)
  }

  function commitPropertyDrafts() {
    openPropertyDrafts.value.forEach((draft) => {
      if (draft.editIndex === null) {
        policy.properties.push({ ...draft.values })
      } else {
        policy.properties.splice(draft.editIndex, 1, { ...draft.values })
      }
    })
    policy.properties = policy.properties.map((property, index) => ({
      ...property,
      order: index + 1,
    }))
    openPropertyDrafts.value = []
  }

  function draftOptionsFor(field, values) {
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
    return getPolicyProductionFieldOptions(field, opts, values[field.value])
  }

  function draftModelValueFor(field, values) {
    if (field.control === 'checkbox') {
      const value = values[field.value]
      return Array.isArray(value) ? value : value === null || value === undefined || value === '' ? [] : [value]
    }
    if (!['select', 'dynamic', 'marine_goods'].includes(field.control)) return values[field.value]
    return resolvePolicyOptionValue(draftOptionsFor(field, values), values[field.value])
  }

  return {
    propertyCountField,
    activePropertyTab,
    propertyFormFields,
    emptyPropertyValues,
    openAddPropertyForm,
    openEditPropertyForm,
    removeProperty,
    cancelPropertyDraft,
    commitPropertyDrafts,
    draftOptionsFor,
    draftModelValueFor,
    recalcPropertyFormulaFields,
  }
}
