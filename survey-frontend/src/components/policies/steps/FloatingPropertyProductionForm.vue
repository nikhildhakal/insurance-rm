<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import TechnicianFields from '@/components/kyc/atoms/TechnicianFields.vue'
import PolicyRiskRateFields from '@/components/kyc/atoms/PolicyRiskRateFields.vue'
import CurrencyExchangeFields from '@/components/kyc/atoms/CurrencyExchangeFields.vue'
import PolicyTableFieldEditor from '@/components/policies/PolicyTableFieldEditor.vue'
import PolicyAgeInput from '@/components/policies/PolicyAgeInput.vue'
import PolicyDocumentField from '@/components/policies/PolicyDocumentField.vue'
import CalculationForm from '@/components/policies/CalculationForm.vue'
import api from '@/lib/axios'
import {
  currencyExchangeRateKey,
  currencyExchangeRateValue,
  isPropertyParentField,
  isPropertyRepeatCountField,
  isPolicyFieldVisible,
  normalizeCurrencyExchangeValue,
  normalizePropertyRateValue,
  normalizeTechnicianValue,
  tableRowCountKey,
} from '@/lib/policyUtils'
import { formatMonthValue } from '@/lib/dateFormula'
import { formatAdDate } from '@/lib/dateFormats'

const props = defineProps({
  embedded: { type: Boolean, default: false },
  activeStep: { type: Number, default: 1 },
  productionTitle: { type: String, default: 'Product Information' },
  policy: { type: Object, required: true },
  fields: { type: Array, required: true },
  policySections: { type: Array, default: () => [] },
  isMarineInsuranceClass: { type: Boolean, default: false },
  activePropertyTab: { type: Number, default: 0 },
  productionControlFor: { type: Function, required: true },
  productionOptionsFor: { type: Function, required: true },
  productionTypeFor: { type: Function, required: true },
  productionValueFor: { type: Function, required: true },
  productionModelValueFor: { type: Function, required: true },
  tableFieldRowValue: { type: Function, required: true },
  updateTableFieldRowValue: { type: Function, required: true },
  tableFieldRowExtraValue: { type: Function, required: true },
  updateTableFieldRowExtraValue: { type: Function, required: true },
  tableColumnOptionsFor: { type: Function, required: true },
  tableHasMarineMiddleColumn: { type: Function, required: true },
  ensureTableFieldValue: { type: Function, required: true },
  addTableFieldRow: { type: Function, required: true },
  removeTableFieldRow: { type: Function, required: true },
  sumInsuredColumnFor: { type: Function, required: true },
  tableFieldTotalSumInsured: { type: Function, required: true },
  riskPremium: { type: Array, default: () => [] },
  numericFieldOptions: { type: Array, default: () => [] },
  numericFieldSortOptions: { type: Array, default: () => [] },
  policyFieldOptions: { type: Array, default: () => [] },
  formulaHeadingOptions: { type: Array, default: () => [] },
  marineGoodsOptions: { type: Array, default: () => [] },
  saving: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  buildGlobalContext: { type: Function, default: null },
  buildResolvedGlobalRows: { type: Function, default: null },
  fetchPolicyByReference: { type: Function, default: null },
  fetchingReferencePolicy: { type: Function, default: () => false },
})

const emit = defineEmits(['prev', 'next', 'save-and-calculate', 'update:activePropertyTab', 'fetch-reference-policy'])
const sumInsuredLimit = ref(null)
let sumInsuredLimitRequest = 0
const FULL_ROW = [
  'address',
  'technician',
  'property_rates',
  'currency_exchange',
  'vehicle_registration',
]
const spanFor = (field) => (FULL_ROW.includes(field.control) ? 60 : Number(field.col_span) || 15)
const isNepaliNumberField = (field) =>
  (field.type === 'number' || field.numeric === true) &&
  !/phone|contact|mobile|telephone|tel|fax/i.test(`${field.value || ''} ${field.label || ''}`)
const propertyParentFields = computed(() => props.fields.filter(isPropertyParentField))
const propertyCountField = computed(() =>
  propertyParentFields.value.find(isPropertyRepeatCountField),
)
const propertyCountVisible = computed(() =>
  propertyCountField.value ? isFieldVisible(propertyCountField.value, props.policy) : false,
)
const nonTableFields = computed(() =>
  props.fields.filter(
    (field) => field.control !== 'table' && !isPropertyParentField(field),
  ),
)
const tableFields = computed(() =>
  props.fields.filter((field) => field.control === 'table' && !isPropertyParentField(field)),
)
const fieldGroups = computed(() => {
  const sections = props.policySections.map((section) => ({
    ...section,
    nonTableFields: (section.nonTableFields || []).filter(
      (field) => !isPropertyParentField(field),
    ),
    tableFields: (section.tableFields || []).filter(
      (field) => !isPropertyParentField(field),
    ),
  }))
  const documentSections = sections.filter((section) => section.value === 'document-uploads')
  const regularSections = sections.filter((section) => section.value !== 'document-uploads')
  const assigned = new Set(
    sections.flatMap((section) => [
      ...section.nonTableFields.map((field) => field.value),
      ...section.tableFields.map((field) => field.value),
    ]),
  )
  const generalGroup = {
    value: 'general-fields',
    label: '',
    nonTableFields: nonTableFields.value.filter((field) => !assigned.has(field.value)),
    tableFields: tableFields.value.filter((field) => !assigned.has(field.value)),
  }

  return [...regularSections, generalGroup, ...documentSections].filter(
    (group) => group.nonTableFields.length || group.tableFields.length,
  )
})
const allRecordFields = computed(() => nonTableFields.value.concat(tableFields.value))
const properties = computed(() => props.policy.properties)
const isSelectedSumInsuredField = (field) =>
  [1, true, '1', 'true'].includes(field?.sum_insured_limit_field)
const sumInsuredLimitSource = computed(() => {
  for (const field of props.fields) {
    if (isSelectedSumInsuredField(field)) return { field, tableField: null }
    if (field.control !== 'table') continue
    const column = (field.columns || []).find(isSelectedSumInsuredField)
    if (column) return { field: column, tableField: field }
  }
  return null
})
const numericAmount = (value) => {
  const normalized = String(value ?? '').replace(/,/g, '').trim()
  return normalized !== '' && Number.isFinite(Number(normalized)) ? Number(normalized) : 0
}
const sumRows = (rows, columnKey) =>
  (Array.isArray(rows) ? rows : []).reduce(
    (total, row) => total + numericAmount(row?.[columnKey]),
    0,
  )
const highestPropertySumInsured = computed(() => {
  const source = sumInsuredLimitSource.value
  if (!source) return 0

  const fieldKey = source.field.value
  if (!source.tableField) {
    const propertyValues = properties.value
      .filter((record) => Object.prototype.hasOwnProperty.call(record || {}, fieldKey))
      .map((record) => numericAmount(record[fieldKey]))
    return propertyValues.length
      ? Math.max(0, ...propertyValues)
      : numericAmount(props.policy[fieldKey])
  }

  const tableKey = source.tableField.value
  const propertyTotals = properties.value
    .filter((record) => Array.isArray(record?.[tableKey]))
    .map((record) => sumRows(record[tableKey], fieldKey))
  return propertyTotals.length
    ? Math.max(0, ...propertyTotals)
    : sumRows(props.policy[tableKey], fieldKey)
})
const sumInsuredLimitExceeded = computed(
  () =>
    sumInsuredLimit.value !== null &&
    highestPropertySumInsured.value > Number(sumInsuredLimit.value),
)
const formatAmount = (value) =>
  new Intl.NumberFormat('en-IN', { maximumFractionDigits: 4 }).format(numericAmount(value))
const sumInsuredLimitMessage = computed(() => {
  if (!sumInsuredLimitSource.value || sumInsuredLimit.value === null) return null
  const highest = highestPropertySumInsured.value
  const limit = Number(sumInsuredLimit.value)
  return {
    exceeded: highest > limit,
    text:
      highest > limit
        ? `Highest property value NPR ${formatAmount(highest)} exceeds the branch/class limit of NPR ${formatAmount(limit)}.`
        : `Highest property value NPR ${formatAmount(highest)}. Branch/class limit: NPR ${formatAmount(limit)}.`,
  }
})
function sumInsuredMessageForField(field) {
  const source = sumInsuredLimitSource.value
  return source && !source.tableField && source.field.value === field.value
    ? sumInsuredLimitMessage.value
    : null
}
function sumInsuredMessageForColumn(tableField, column) {
  const source = sumInsuredLimitSource.value
  return source &&
    source.tableField?.value === tableField?.value &&
    source.field.value === column?.value
    ? sumInsuredLimitMessage.value
    : null
}
async function loadSumInsuredLimit() {
  const requestId = ++sumInsuredLimitRequest
  if (!props.policy.branch_id || !props.policy.product_id || !sumInsuredLimitSource.value) {
    sumInsuredLimit.value = null
    return
  }

  try {
    const { data } = await api.get('/api/policy/product-sum-insured-limit', {
      params: {
        branch_id: props.policy.branch_id,
        product_id: props.policy.product_id,
        fiscal_year_id: props.policy.fiscal_year_id || undefined,
      },
    })
    if (requestId !== sumInsuredLimitRequest) return
    sumInsuredLimit.value =
      data?.sum_insured_limit === null || data?.sum_insured_limit === undefined
        ? null
        : Number(data.sum_insured_limit)
  } catch (error) {
    if (requestId !== sumInsuredLimitRequest) return
    sumInsuredLimit.value = null
    console.error('Could not load the branch/class sum insured limit.', error)
  }
}
watch(
  () => [
    props.policy.branch_id,
    props.policy.product_id,
    props.policy.fiscal_year_id,
    sumInsuredLimitSource.value?.field?.value,
    sumInsuredLimitSource.value?.tableField?.value,
  ],
  loadSumInsuredLimit,
  { immediate: true },
)
function validateSumInsuredLimit() {
  if (!sumInsuredLimitExceeded.value) return true
  toast.error(sumInsuredLimitMessage.value?.text || 'Sum insured exceeds the configured limit.')
  return false
}

function hasRequiredValue(value) {
  if (value === null || value === undefined || value === '') return false
  if (Array.isArray(value)) return value.length > 0
  if (typeof value === 'object') {
    return Object.values(value).some((part) => part !== null && part !== undefined && String(part).trim() !== '')
  }
  return String(value).trim() !== ''
}

function missingAddressPart(field, value) {
  if (field.control !== 'address') return null
  return [
    ['province_id', 'province', 'Province'],
    ['district_id', 'district', 'District'],
    ['local_level_id', 'local_level', 'Local Level'],
    ['ward_no', 'ward', 'Ward No.'],
  ].find(([key]) => !hasRequiredValue(value?.[key])) || null
}

async function scrollToRequiredField(field, propertyIndex = null, record = props.policy) {
  if (propertyIndex !== null && propertyIndex !== props.activePropertyTab) {
    emit('update:activePropertyTab', propertyIndex)
    await nextTick()
  }
  const fieldElement = [...document.querySelectorAll('[data-policy-field]')].find(
    (element) => element.dataset.policyField === String(field.value) &&
      (element.getClientRects().length || element.querySelector('input:not([type="hidden"]), textarea, select, button')?.getClientRects().length),
  )
  if (!fieldElement) return
  const missingPart = missingAddressPart(field, record[field.value])
  const target = missingPart
    ? fieldElement.querySelector(`[data-required-address-part="${missingPart[1]}"]`)
    : fieldElement
  const input = target?.querySelector('input:not([type="hidden"]), textarea, select, button')
  ;(input || target || fieldElement).scrollIntoView({ behavior: 'smooth', block: 'center' })
}

async function validateRequiredFields() {
  for (const field of propertyParentFields.value) {
    if (!field.required || field.disabled || field.readonly || field.hidden || !isFieldVisible(field, props.policy)) continue
    if (!hasRequiredValue(props.policy[field.value])) {
      await scrollToRequiredField(field)
      toast.error(`Enter ${field.label || field.value}.`)
      return false
    }
  }
  for (const [propertyIndex, record] of properties.value.entries()) {
    for (const field of nonTableFields.value) {
      if (!field.required || field.disabled || field.readonly || field.hidden || !isFieldVisible(field, record)) continue
      const missingPart = missingAddressPart(field, record[field.value])
      if (missingPart || (field.control !== 'address' && !hasRequiredValue(record[field.value]))) {
        await scrollToRequiredField(field, propertyIndex, record)
        toast.error(missingPart ? `Enter ${missingPart[2]} in ${field.label || field.value}.` : `Enter ${field.label || field.value}.`)
        return false
      }
    }
  }
  return true
}

function handleNext() {
  validateRequiredFields().then((valid) => {
    if (valid && validateSumInsuredLimit()) emit('next')
  })
}
function handleSaveAndCalculate() {
  validateRequiredFields().then((valid) => {
    if (valid && validateSumInsuredLimit()) emit('save-and-calculate')
  })
}
defineExpose({ validateRequiredFields })
const calculationRowsByProperty = computed(() => properties.value.map(() => props.riskPremium.map(row => ({ ...row }))))
function updateCurrencyExchangeField(record, field, value) {
  record[field.value] = value
  record[currencyExchangeRateKey(field)] = currencyExchangeRateValue(value)
}
function linkedCurrencyValue(record, field) {
  const sourceKey = String(field?.defaultValue || '')
    .trim()
    .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1]
  return sourceKey ? (record?.[sourceKey] ?? props.policy[sourceKey] ?? {}) : {}
}
const calculationPolicy = record => {
  const calculation = { ...props.policy, ...record }

  // Keep calculation inputs in sync with the currently edited property table.
  tableFields.value.forEach(field => {
    const countKey = tableRowCountKey(field)
    if (countKey) {
      calculation[countKey] = Array.isArray(record[field.value]) ? record[field.value].length : 0
    }
    const column = props.sumInsuredColumnFor(field)
    if (column) {
      calculation[`total_${column.value || column.label}`] =
        props.tableFieldTotalSumInsured(field, record)
    }
  })

  return calculation
}
const updatePropertyTableFieldRowValue = (target, field, column, value, rowIndex = 0) => {
  props.updateTableFieldRowValue(target, field, column, value, rowIndex)
  const sumColumn = props.sumInsuredColumnFor(field)
  if (sumColumn) {
    target[`total_${sumColumn.value || sumColumn.label}`] =
      props.tableFieldTotalSumInsured(field, target)
  }
}
const updatePropertyCalculation = (record, rows) => {
  if (JSON.stringify(record.calculation_data || []) === JSON.stringify(rows)) return
  record.calculation_data = rows
}

function emptyRecord() {
  return Object.fromEntries(
    nonTableFields.value.concat(tableFields.value).map((field) => {
      if (field.control === 'address') {
        return [
          field.value,
          {
            province_id: '',
            district_id: '',
            local_level_id: '',
            ward_no: '',
            tole: '',
            house_no: '',
          },
        ]
      }
      if (field.control === 'technician')
        return [field.value, normalizeTechnicianValue(field.defaultValue)]
      if (field.control === 'property_rates')
        return [field.value, normalizePropertyRateValue(field.defaultValue)]
      if (field.control === 'currency_exchange')
        return [field.value, normalizeCurrencyExchangeValue(field.defaultValue)]
      if (field.control === 'currency')
        return [field.value, normalizeCurrencyExchangeValue(field.defaultValue)]
      if (field.control === 'exchange_rate') return [field.value, '']
      if (field.control === 'table') return [field.value, []]
      return [field.value, field.defaultValue ?? '']
    }),
  )
}

function syncProperties(count) {
  const nextCount = Math.max(1, Math.min(7, Number(count) || 1))
  while (properties.value.length < nextCount) {
    properties.value.push({ ...emptyRecord(), order: properties.value.length + 1 })
  }
  properties.value.forEach((record) => {
    emptyRecordFields(record)
  })
  if (properties.value.length > nextCount) properties.value.splice(nextCount)
  properties.value.forEach((record, index) => {
    record.order = index + 1
  })
  if (props.activePropertyTab >= nextCount) emit('update:activePropertyTab', nextCount - 1)
}

function emptyRecordFields(record) {
  allRecordFields.value.forEach((field) => {
    if (record[field.value] !== undefined && record[field.value] !== null) return
    const value = emptyRecord()[field.value]
    if (Array.isArray(value)) record[field.value] = []
    else if (value && typeof value === 'object') record[field.value] = { ...value }
    else record[field.value] = value
  })
}

watch(
  () => [
    propertyCountField.value?.value,
    propertyCountField.value ? props.policy[propertyCountField.value.value] : null,
    propertyCountVisible.value,
    props.fields.length,
  ],
  ([key, count, isVisible]) => {
    if (!key) return
    if (!isVisible) {
      props.policy[key] = 1
      syncProperties(1)
      return
    }
    if (!props.policy[key]) props.policy[key] = 1
    syncProperties(count)
  },
  { immediate: true },
)

function isFieldVisible(field, record) {
  const visibilityRecord = record === props.policy ? record : { ...props.policy, ...record }
  return isPolicyFieldVisible(field, visibilityRecord, props.fields)
}

function tableVisibilityRecord(record) {
  return { ...props.policy, ...record }
}
</script>

<template>
  <div v-show="!embedded || [2, 3].includes(activeStep)" class="min-w-0 max-w-full">
    <div class="mb-3 flex min-w-0 flex-col items-start justify-between gap-2 sm:flex-row sm:items-center">
       <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ activeStep === 3 ? 'Risk & Premium Calculation' : productionTitle }}</p>
      <div class="flex shrink-0 items-center gap-2">
        <AppButton
           v-if="activeStep > 1 || activePropertyTab > 0"
          type="button"
          variant="secondary"
          @click="emit('prev')"
          >Back</AppButton
        >
         <AppButton v-if="activeStep === 2" type="button" :disabled="loading" @click="handleNext">Next</AppButton>
         <AppButton v-if="activeStep === 3" type="button" @click="emit('next')">Next</AppButton>
      </div>
    </div>

    <div
       v-if="activeStep === 2 && propertyParentFields.length"
      class="mb-3 grid grid-cols-1 gap-x-3 gap-y-2 sm:grid-cols-2 lg:grid-cols-3"
    >
      <template v-for="field in propertyParentFields" :key="`property-parent-${field.value}`">
        <div v-if="isFieldVisible(field, policy)" class="min-w-0" :data-policy-field="field.value">
          <AppInput
            v-if="field.control === 'input'"
            :model-value="policy[field.value]"
            :label="field.label"
            :required="field.required"
            :type="field.type || 'text'"
            :nepali-number="isNepaliNumberField(field)"
            :input-class="isNepaliNumberField(field) ? 'text-right' : ''"
            :readonly="field.readonly"
            @update:model-value="policy[field.value] = $event"
          />
          <CurrencyExchangeFields
            v-else-if="field.control === 'currency_exchange'"
            :model-value="policy[field.value]"
            :default-value="field.defaultValue"
            :readonly="field.readonly"
            :disabled="field.disabled"
            @update:model-value="updateCurrencyExchangeField(policy, field, $event)"
          />
          <CurrencyExchangeFields
            v-else-if="field.control === 'currency'"
            mode="currency"
            :currency-label="field.label"
            :model-value="policy[field.value]"
            :default-value="field.defaultValue"
            :readonly="field.readonly"
            :disabled="field.disabled"
            @update:model-value="policy[field.value] = $event"
          />
          <CurrencyExchangeFields
            v-else-if="field.control === 'exchange_rate'"
            mode="exchange-rate"
            :exchange-rate-label="field.label"
            :model-value="policy[field.value]"
            :currency-value="linkedCurrencyValue(policy, field)"
            :disabled="field.disabled"
            @update:model-value="policy[field.value] = $event"
          />
          <component
            :is="productionControlFor(field)"
            v-else
            :model-value="productionModelValueFor(field, policy)"
            :label="field.label"
            :required="field.required"
            :options="productionOptionsFor(field, policy)"
            :type="productionTypeFor(field)" :multiple="field.control === 'checkbox'" :rows="productionTypeFor(field) === 'textarea' ? 2 : undefined"
            :nepali-number="isNepaliNumberField(field)"
            :input-class="isNepaliNumberField(field) ? 'text-right' : ''"
            @update:model-value="policy[field.value] = $event"
          />
        </div>
      </template>
    </div>

     <div v-if="loading" class="grid grid-cols-1 gap-x-3 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="space-y-2">
        <div class="h-3 w-24 animate-pulse rounded bg-gray-200 dark:bg-gray-700"></div>
        <div class="h-10 w-full animate-pulse rounded-xl bg-gray-200 dark:bg-gray-700"></div>
      </div>
    </div>

     <template v-else>
      <div
         v-if="[2, 3].includes(activeStep) && properties.length > 1"
        class="mb-4 flex flex-wrap gap-2 border-b border-sky-200 pb-3 dark:border-sky-900/50"
      >
        <button
          v-for="(_, index) in properties"
          :key="`floating-property-tab-${index}`"
          type="button"
          class="rounded-t-md px-3 py-1.5 text-sm font-medium transition-colors"
          :class="
            activePropertyTab === index
              ? 'bg-sky-600 text-white'
              : 'bg-sky-100 text-gray-700 hover:bg-sky-200 dark:bg-gray-800 dark:text-gray-300'
          "
          @click="emit('update:activePropertyTab', index)"
        >
          Property {{ index + 1 }}
        </button>
      </div>

      <div
        v-for="(record, recordIndex) in properties"
        v-show="activePropertyTab === recordIndex"
        :key="`floating-property-form-${recordIndex}`"
        class="min-w-0 max-w-full space-y-3"
      >
         <template v-if="activeStep === 2">
         <template
           v-for="group in fieldGroups"
          :key="`${recordIndex}-${group.value || 'general-fields'}`"
        >
          <section
            class="min-w-0 max-w-full rounded-lg border border-sky-200 bg-sky-50/30 px-3 py-2.5 dark:border-sky-900/50 dark:bg-sky-950/10"
          >
            <p v-if="group.label" class="mb-2 text-sm font-semibold text-sky-700 dark:text-sky-300">
              {{ group.label }}
            </p>
            <div class="field-grid grid min-w-0 max-w-full grid-flow-dense gap-x-3 gap-y-2">
              <template v-for="field in group.nonTableFields" :key="`${recordIndex}-${field.value}`">
           <div v-if="isFieldVisible(field, record)" class="field-cell" :data-policy-field="field.value"
     :style="{ '--span': spanFor(field), '--span-sm': spanFor(field) >= 45 ? 60 : 30 }">
              <NpDatePicker
               v-if="field.control === 'nepaliDate'" :disabled="field.disabled || field.readonly" :required="field.required"
                v-model="record[field.value]"
                :label="field.label"
              />
              <PolicyDocumentField v-else-if="field.control === 'document'" :model-value="record[field.value]" :label="field.label" :multiple="!!field.multiple" :disabled="field.disabled || field.readonly" @update:model-value="record[field.value] = $event" />
              <PolicyAgeInput
                v-else-if="field.control === 'age'"
                :model-value="record[field.value] || field.defaultValue"
                :label="field.label"
                :required="field.required"
                :readonly="field.readonly"
                :disabled="field.disabled"
                @update:model-value="record[field.value] = $event"
              />
              <AddressFields
               v-else-if="field.control === 'address'" :disabled="field.disabled" :required="field.required"
                :model-value="
                  record[field.value] || {
                    province_id: '',
                    district_id: '',
                    local_level_id: '',
                    ward_no: '',
                    tole: '',
                    house_no: '',
                  }
                "
                :label="field.label"
                class="address-compact sm:col-span-2 lg:col-span-3"
                @update:model-value="record[field.value] = $event"
              />
              <TechnicianFields
                v-else-if="field.control === 'technician'"
                :model-value="normalizeTechnicianValue(record[field.value] || field.defaultValue)"
                :disabled="field.readonly || field.disabled"
                class="sm:col-span-2 lg:col-span-3"
                @update:model-value="record[field.value] = $event"
              />
              <PolicyRiskRateFields
                v-else-if="field.control === 'property_rates'"
                :model-value="record[field.value]"
                :default-value="normalizePropertyRateValue(field.defaultValue)"
                :readonly="field.readonly"
                :disabled="field.disabled"
                class="sm:col-span-2 lg:col-span-3"
                @update:model-value="record[field.value] = $event"
              />
              <CurrencyExchangeFields
                v-else-if="field.control === 'currency_exchange'"
                :model-value="record[field.value]"
                :default-value="field.defaultValue"
                :readonly="field.readonly"
                :disabled="field.disabled"
                class="sm:col-span-2 lg:col-span-3"
                @update:model-value="updateCurrencyExchangeField(record, field, $event)"
              />
              <CurrencyExchangeFields
                v-else-if="field.control === 'currency'"
                mode="currency"
                :currency-label="field.label"
                :model-value="record[field.value]"
                :default-value="field.defaultValue"
                :readonly="field.readonly"
                :disabled="field.disabled"
                @update:model-value="record[field.value] = $event"
              />
              <CurrencyExchangeFields
                v-else-if="field.control === 'exchange_rate'"
                mode="exchange-rate"
                :exchange-rate-label="field.label"
                :model-value="record[field.value]"
                :currency-value="linkedCurrencyValue(record, field)"
                :disabled="field.disabled"
                @update:model-value="record[field.value] = $event"
              />
              <div v-else-if="field.control === 'radio'" class="w-full">
                <p class="mb-1 text-xs font-medium text-gray-600 dark:text-gray-400">
                  {{ field.label }}<span v-if="field.required" class="ml-0.5 font-bold text-red-400">*</span>
                </p>
                <div
                  class="flex flex-wrap gap-3 rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800"
                >
                  <label
                    v-for="option in productionOptionsFor(field, record)"
                    :key="option.value"
                    class="inline-flex items-center gap-2 text-gray-700 dark:text-gray-200"
                  >
                 <input v-model="record[field.value]" type="radio" :value="option.value" :disabled="field.disabled" />
                    {{ option.label }}
                  </label>
                </div>
              </div>
                        <AppInput
                v-else-if="
                  field.control === 'input' &&
                  field.type === 'number' &&
                  /\b(days|months|ceilmonths|years)\s*\(/i.test(field.defaultValue || '')
                "
                 :model-value="record[field.value]"
                :label="field.label"
                readonly
                  :nepali-number="isNepaliNumberField(field)"
                  input-class="text-right"
              />
              <AppInput
                v-else-if="
                  field.control === 'input' &&
                  field.type === 'number' &&
                  String(field.defaultValue || '').includes('@')
                "
                 :model-value="formatMonthValue(record[field.value])"
                :label="field.label"
                readonly
                 :nepali-number="isNepaliNumberField(field)"
                 input-class="text-right"
              />
              <AppInput
                v-else-if="field.readonly"
                :model-value="
                  field.control === 'date'
                    ? formatAdDate(productionValueFor(field, record))
                    : productionValueFor(field, record)
                "
                :label="field.label"
                readonly
                :disabled="field.disabled"
                :nepali-number="isNepaliNumberField(field)"
                :input-class="isNepaliNumberField(field) ? 'text-right' : ''"
              />
              <div v-else-if="field.showFetchButton" class="flex gap-2 items-end">
                <div class="flex-1">
                  <component
                     :is="productionControlFor(field)"
                     :nepali-number="isNepaliNumberField(field)"
                     :input-class="isNepaliNumberField(field) ? 'text-right' : ''"
                     :disabled="field.disabled"
                    :model-value="productionModelValueFor(field, record)"
                    :label="field.label"
                    :required="field.required"
                    :multiple="field.control === 'checkbox'"
                    :options="productionOptionsFor(field, record)"
                    :type="productionTypeFor(field)" :rows="productionTypeFor(field) === 'textarea' ? 2 : undefined"
                    :placeholder="
                      field.control === 'dynamic' || field.control === 'select'
                        ? 'Select (optional)'
                        : undefined
                    "
                   @update:model-value="record[field.value] = $event"
              />
            </div>
                <AppButton
                  type="button"
                  variant="secondary"
                  size="sm"
                 :disabled="field.disabled || !record[field.value] || fetchingReferencePolicy(`${recordIndex}:${field.value}`)"
                  :loading="fetchingReferencePolicy(`${recordIndex}:${field.value}`)"
                  @click="emit('fetch-reference-policy', record[field.value], record, field.value, field.fetchComparisonField, `${recordIndex}:${field.value}`)"
                >
                  {{ fetchingReferencePolicy(`${recordIndex}:${field.value}`) ? 'Fetching...' : 'Fetch' }}
                </AppButton>
              </div>
                   <component
                :is="productionControlFor(field)"
                      :nepali-number="isNepaliNumberField(field)"
                      :input-class="isNepaliNumberField(field) ? 'text-right' : ''"
                 :disabled="field.disabled"
                v-else
                :model-value="productionModelValueFor(field, record)"
                :label="field.label"
                :required="field.required"
                :multiple="field.control === 'checkbox'"
                :options="productionOptionsFor(field, record)"
                :type="productionTypeFor(field)" :rows="productionTypeFor(field) === 'textarea' ? 2 : undefined"
                :placeholder="
                  field.control === 'dynamic' || field.control === 'select'
                    ? 'Select (optional)'
                    : undefined
                "
                @update:model-value="record[field.value] = $event"
              />
              <p
                v-if="sumInsuredMessageForField(field)"
                class="mt-1 text-xs"
                :class="sumInsuredMessageForField(field).exceeded ? 'text-red-600 dark:text-red-400' : 'text-sky-700 dark:text-sky-300'"
              >
                {{ sumInsuredMessageForField(field).text }}
              </p>
            </div>
          </template>
        </div>

            <div v-if="group.tableFields.length" class="mt-3 grid grid-cols-1 gap-3">
          <PolicyTableFieldEditor
            v-for="field in group.tableFields"
            :key="`${recordIndex}-${field.value}`"
            :evaluate-formulas="true"
            :build-global-context="buildGlobalContext"
            :build-resolved-global-rows="buildResolvedGlobalRows"
            :field="field"
            :record="record"
            :visibility-fields="fields"
            :visibility-record="tableVisibilityRecord(record)"
            :is-property-insurance-product="true"
            :is-marine-insurance-class="isMarineInsuranceClass"
            :rows-total="tableFieldTotalSumInsured(field, record)"
            :table-field-row-value="tableFieldRowValue"
             :update-table-field-row-value="updatePropertyTableFieldRowValue"
            :table-field-row-extra-value="tableFieldRowExtraValue"
            :update-table-field-row-extra-value="updateTableFieldRowExtraValue"
            :table-column-options-for="tableColumnOptionsFor"
            :table-has-marine-middle-column="tableHasMarineMiddleColumn"
            :ensure-rows="ensureTableFieldValue"
            :add-row="
              (target, tableField) =>
                addTableFieldRow(tableField || target, tableField ? target : record)
            "
            :remove-row="
              (target, tableField, rowIndex) =>
                removeTableFieldRow(tableField, rowIndex, target || record)
            "
            :sum-insured-column-for="sumInsuredColumnFor"
            :allow-add-row="field && field.allowAddRow"
            :column-message-for="sumInsuredMessageForColumn"
          />
            </div>
          </section>
        </template>
         </template>

        <CalculationForm
           v-if="activeStep === 3 && riskPremium.length"
          :rows="calculationRowsByProperty[recordIndex]"
          :policy="calculationPolicy(record)"
          mode="management"
          :linked-field-options="numericFieldOptions"
          :linked-field-sort-options="numericFieldSortOptions"
          :formula-field-options="policyFieldOptions"
          :formula-options="formulaHeadingOptions"
          :marine-goods-options="marineGoodsOptions"
          @calculation-rows="updatePropertyCalculation(record, $event)"
        />
      </div>
    </template>

    <div v-if="!embedded" class="mt-4 flex justify-end">
      <AppButton
        type="button"
        variant="primary"
        :loading="saving"
        @click="handleSaveAndCalculate"
        >Save Details & Calculate</AppButton
      >
    </div>
  </div>
</template>
<style scoped>
.field-grid { grid-template-columns: repeat(60, minmax(0, 1fr)); container-type: inline-size; }
.field-cell { grid-column: span 60; min-width: 0; }
@container (min-width: 600px) { .field-cell { grid-column: span var(--span-sm); } }
@container (min-width: 900px) { .field-cell { grid-column: span var(--span); } }
:deep(textarea) { resize: vertical; }
:deep(.address-compact > .grid) { column-gap: 0.75rem; row-gap: 0.5rem; }
</style>
