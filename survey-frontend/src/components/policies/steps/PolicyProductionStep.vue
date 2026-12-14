<script setup>
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import DistrictSelect from '@/components/kyc/atoms/DistrictSelect.vue'
import TechnicianFields from '@/components/kyc/atoms/TechnicianFields.vue'
import PolicyRiskRateFields from '@/components/kyc/atoms/PolicyRiskRateFields.vue'
import CurrencyExchangeFields from '@/components/kyc/atoms/CurrencyExchangeFields.vue'
import PolicyTableFieldEditor from '@/components/policies/PolicyTableFieldEditor.vue'
import PolicyAgeInput from '@/components/policies/PolicyAgeInput.vue'
import PolicyPropertyTabs from '@/components/policies/steps/PolicyPropertyTabs.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import { formatMonthValue } from '@/lib/dateFormula'
import { vehicleAgeDisplayValue as calculateVehicleAgeDisplayValue } from '@/lib/vehicleAge'
import {
    currencyExchangeCurrencyKey,
    currencyExchangeCurrencyValue,
    currencyExchangeRateKey,
    currencyExchangeRateValue,
    isPropertyParentField,
    isPolicyFieldVisible,
    normalizePropertyRateValue,
    normalizeTechnicianValue,
} from '@/lib/policyUtils'
import { computed, nextTick, ref, watch } from 'vue'
import PolicyDocumentField from '@/components/policies/PolicyDocumentField.vue'
import VehicleRegistrationField from '@/components/policies/VehicleRegistrationField.vue'
import { getRiskNatureOptions } from '@/components/underwriting/templates/data/schedule7Relations'

const props = defineProps({
    embedded: { type: Boolean, default: false },
    activeStep: { type: Number, default: 1 },
    productionTitle: { type: String, default: 'Product Information' },
    policy: { type: Object, required: true },

    mainGridNonTableFields: { type: Array, required: true },
    mainGridTableFields: { type: Array, required: true },
    policySections: { type: Array, default: () => [] },
    isMarineInsuranceClass: { type: Boolean, default: false },
    hideHouseNo: { type: Boolean, default: false },
    productCode: { type: String, default: '' },

    productionControlFor: { type: Function, required: true },
    productionOptionsFor: { type: Function, required: true },
    productionTypeFor: { type: Function, required: true },
    productionValueFor: { type: Function, required: true },
    productionModelValueFor: { type: Function, required: true },

    isPropertyInsuranceProduct: { type: Boolean, default: false },
    propertyParentFields: { type: Array, default: () => [] },
    activePropertyTab: { type: Number, default: 0 },
    propertyFormFields: { type: Array, default: () => [] },
    draftOptionsFor: { type: Function, required: true },
    draftModelValueFor: { type: Function, required: true },
    propertyTableFieldTotal: { type: Function, required: true },
    loading: { type: Boolean, default: false },
    // table-field helpers shared with PolicyTableFieldEditor
    tableFieldRowValue: { type: Function, required: true },
    snOffsetFor: { type: Function, required: true },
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
    separateTableSn: { type: Boolean, default: false },

    ensureDraftTableFieldValue: { type: Function, required: true },
    addDraftTableFieldRow: { type: Function, required: true },
    removeDraftTableFieldRow: { type: Function, required: true },
    formatBoldLabels: { type: Boolean, default: false },
    allowAddRow: { type: Boolean, default: true },
    saving: { type: Boolean, default: false },
    evaluateFormulas: { type: Boolean, default: false },
    buildGlobalContext: { type: Function, default: null },
    buildResolvedGlobalRows: { type: Function, default: null },
    fetchPolicyByReference: { type: Function, default: null },
    fetchingReferencePolicy: { type: Function, default: () => false },
    departmentSettingValues: { type: Object, default: () => ({}) },
})
const emit = defineEmits(['prev', 'next', 'save-and-calculate', 'update:activePropertyTab', 'fetch-reference-policy'])

const sumInsuredLimit = ref(null)
let sumInsuredLimitRequest = 0

const isOwnershipTransferPolicy = computed(() => {
    const policyType = String(props.policy.policy_type || '').trim().toLowerCase()
    const endorsementType = String(props.policy.endorsement_type || '').trim().toLowerCase()
    return policyType === 'ownership_transfer' || endorsementType === 'ownership_transfer_endorsement'
})

function validateOwnershipTransferFee() {
    if (!isOwnershipTransferPolicy.value) return true
    const value = String(props.policy.ownership_transfer_fee ?? '').replace(/,/g, '').trim()
    if (value !== '' && Number.isFinite(Number(value)) && Number(value) >= 0) return true
    toast.error('Enter the Ownership Transfer Fee.')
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

function hasRequiredFieldValue(field, value) {
    return field.control === 'address' ? !missingAddressPart(field, value) : hasRequiredValue(value)
}

async function scrollToRequiredField(field, propertyIndex = null) {
    if (propertyIndex !== null && propertyIndex !== props.activePropertyTab) {
        emit('update:activePropertyTab', propertyIndex)
        await nextTick()
    }

    const fieldElement = [...document.querySelectorAll('[data-policy-field]')].find(
        (element) => element.dataset.policyField === String(field.value) &&
            (element.getClientRects().length || element.querySelector('input:not([type="hidden"]), textarea, select, button')?.getClientRects().length),
    )
    if (!fieldElement) return

    const missingPart = missingAddressPart(field, propertyIndex === null
        ? props.policy[field.value]
        : props.policy.properties?.[propertyIndex]?.[field.value])
    const target = missingPart
        ? fieldElement.querySelector(`[data-required-address-part="${missingPart[1]}"]`)
        : fieldElement
    const input = target?.querySelector('input:not([type="hidden"]), textarea, select, button')
    ;(input || target || fieldElement).scrollIntoView({ behavior: 'smooth', block: 'center' })
}

async function validateRequiredFields() {
    const requiredFields = [
        ...props.mainGridNonTableFields,
        ...props.propertyParentFields,
    ].filter((field, index, fields) =>
        field.required && !field.disabled && !field.readonly && !field.hidden && isFieldVisible(field) &&
        fields.findIndex((candidate) => candidate.value === field.value) === index,
    )

    for (const field of requiredFields) {
        if (!hasRequiredFieldValue(field, props.policy[field.value])) {
            await scrollToRequiredField(field)
            const missingPart = missingAddressPart(field, props.policy[field.value])
            toast.error(missingPart ? `Enter ${missingPart[2]} in ${field.label || field.value}.` : `Enter ${field.label || field.value}.`)
            return false
        }
    }

    for (const [propertyIndex, record] of (props.policy.properties || []).entries()) {
        for (const field of props.propertyFormFields) {
            if (!field.required || field.disabled || field.readonly || field.hidden || !isPolicyFieldVisible(field, record, visibilityFields.value)) continue
            if (!hasRequiredFieldValue(field, record[field.value])) {
                await scrollToRequiredField(field, propertyIndex)
                const missingPart = missingAddressPart(field, record[field.value])
                toast.error(missingPart ? `Enter ${missingPart[2]} in ${field.label || field.value}.` : `Enter ${field.label || field.value}.`)
                return false
            }
        }
    }
    return true
}

defineExpose({ validateRequiredFields })

const isSelectedSumInsuredField = (field) =>
    [1, true, '1', 'true'].includes(field?.sum_insured_limit_field)

const sumInsuredLimitSource = computed(() => {
    const fields = [
        ...props.mainGridNonTableFields,
        ...props.mainGridTableFields,
        ...props.propertyFormFields,
    ]
    for (const field of fields) {
        if (isSelectedSumInsuredField(field)) return { field, tableField: null }
        if (field.control !== 'table') continue
        const column = (field.columns || []).find(isSelectedSumInsuredField)
        if (column) return { field: column, tableField: field }
    }
    return null
})

const numericAmount = (value) => {
    const normalized = String(value ?? '').replace(/,/g, '').trim()
    const number = Number(normalized)
    return Number.isFinite(number) ? number : 0
}

const sumRows = (rows, columnKey) =>
    (Array.isArray(rows) ? rows : []).reduce(
        (total, row) => total + numericAmount(row?.[columnKey]),
        0,
    )

const selectedSumInsuredTotal = computed(() => {
    const source = sumInsuredLimitSource.value
    if (!source) return 0

    const fieldKey = source.field.value
    if (!source.tableField) {
        const storedValue = props.policy[fieldKey]
        const directValue =
            storedValue !== null && storedValue !== undefined && storedValue !== ''
                ? storedValue
                : props.productionValueFor(source.field)
        if (directValue !== null && directValue !== undefined && directValue !== '') {
            return numericAmount(directValue)
        }
        return (props.policy.properties || []).reduce(
            (total, property) => total + numericAmount(property?.[fieldKey]),
            0,
        )
    }

    const tableKey = source.tableField.value
    const directRows = props.policy[tableKey]
    if (Array.isArray(directRows) && directRows.length) return sumRows(directRows, fieldKey)
    return (props.policy.properties || []).reduce(
        (total, property) => total + sumRows(property?.[tableKey], fieldKey),
        0,
    )
})

const sumInsuredLimitExceeded = computed(
    () =>
        sumInsuredLimit.value !== null &&
        selectedSumInsuredTotal.value > Number(sumInsuredLimit.value),
)

const formatAmount = (value) =>
    new Intl.NumberFormat('en-IN', { maximumFractionDigits: 4 }).format(numericAmount(value))

const sumInsuredLimitMessage = computed(() => {
    if (!sumInsuredLimitSource.value || sumInsuredLimit.value === null) return null
    const total = selectedSumInsuredTotal.value
    const limit = Number(sumInsuredLimit.value)
    return {
        exceeded: total > limit,
        text:
            total > limit
                ? `Current total NPR ${formatAmount(total)} exceeds the branch/class limit of NPR ${formatAmount(limit)}.`
                : `Current total NPR ${formatAmount(total)}. Branch/class limit: NPR ${formatAmount(limit)}.`,
    }
})

function sumInsuredMessageForField(field) {
    const source = sumInsuredLimitSource.value
    return source && !source.tableField && source.field === field
        ? sumInsuredLimitMessage.value
        : null
}

function sumInsuredMessageForColumn(tableField, column) {
    const source = sumInsuredLimitSource.value
    return source && source.tableField === tableField && source.field === column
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

async function handleNext() {
    if (await validateRequiredFields() && validateSumInsuredLimit() && validateOwnershipTransferFee()) emit('next')
}

async function handleSaveAndCalculate() {
    if (await validateRequiredFields() && validateSumInsuredLimit() && validateOwnershipTransferFee()) emit('save-and-calculate')
}

const FULL_ROW = [
    'address',
    'technician',
    'property_rates',
    'checkbox',
]
const spanFor = (field) => (FULL_ROW.includes(field.control) ? 60 : Number(field.col_span) || 15)
const isNepaliNumberField = (field) =>
    (field.type === 'number' || field.numeric === true) &&
    !/phone|contact|mobile|telephone|tel|fax/i.test(`${field.value || ''} ${field.label || ''}`)
const scalarInputValue = (value) => {
    if (!value || typeof value !== 'object') return value
    return value.value ?? value.amount ?? value.total ?? value.sum_insured ?? value.display ?? ''
}
const isYearField = (field) => field.control === 'input' && field.type === 'year'
const isVehicleAgeField = (field) =>
    field.value === 'vehicle_age' || /\bage\s+of\s+vehicle\b|\bvehicle\s+age\b/i.test(field.label || '')

function vehicleAgeDisplayValue(field) {
    return calculateVehicleAgeDisplayValue(props.policy, field.value)
}

function productionDisplayValueFor(field) {
    if (/^property_risk_type_/.test(String(field.value || ''))) {
        const value = props.productionValueFor(field)
        const riskNatureOption = getRiskNatureOptions().find(
            (item) => String(item.value ?? '') === String(value ?? ''),
        )
        const option = props.productionOptionsFor(field).find(
            (item) => String(item.value ?? item.id ?? '') === String(value ?? ''),
        )
        return riskNatureOption?.label ?? option?.label ?? scalarInputValue(value)
    }

    return isVehicleAgeField(field)
        ? vehicleAgeDisplayValue(field)
        : scalarInputValue(props.productionValueFor(field))
}

function productionModelValueForDisplay(field) {
    const value = props.productionModelValueFor(field)
    return props.productionControlFor(field) === AppInput ? scalarInputValue(value) : value
}

function vehicleAgeParts(field) {
    const [years = '', months = '', days = ''] = String(vehicleAgeDisplayValue(field)).split(':')
    return { years, months, days }
}

function ageValueFor(field) {
    if (isVehicleAgeField(field)) {
        const calculated = vehicleAgeDisplayValue(field)
        if (calculated) return vehicleAgeParts(field)
    }
    return props.policy[field.value] || field.defaultValue
}

function updateYearFieldValue(field, value) {
    props.policy[field.value] = String(value ?? '').replace(/\D/g, '').slice(0, 4)
}

function updateProductionFieldValue(field, value) {
    props.policy[field.value] = value
}

function checkboxValuesFor(field) {
    const value = props.policy[field.value]
    if (Array.isArray(value)) return value
    return value === null || value === undefined || value === '' ? [] : [value]
}

function selectedCheckboxSerials(field) {
    const selected = new Set(checkboxValuesFor(field).map((value) => String(value ?? '').trim()))
    return props.productionOptionsFor(field)
        .map((option, index) => {
            const value = option && typeof option === 'object' ? option.value : option
            return selected.has(String(value ?? '').trim()) ? index + 1 : null
        })
        .filter(Boolean)
        .join(', ')
}

function checkboxSummaryRows(field) {
    return Math.max(2, Math.ceil(props.productionOptionsFor(field).length / 2) - 1)
}

function updateCurrencyExchangeField(field, value) {
    props.policy[field.value] = value
    if (props.isMarineInsuranceClass) {
        props.policy[currencyExchangeCurrencyKey(field)] = currencyExchangeCurrencyValue(value)
    }
    props.policy[currencyExchangeRateKey(field)] = currencyExchangeRateValue(value)
}

function linkedCurrencyValue(field, record = props.policy) {
    const sourceKey = String(field?.defaultValue || '')
        .trim()
        .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1]
    return sourceKey ? (record?.[sourceKey] ?? props.policy[sourceKey] ?? {}) : {}
}

function applyAddressDefaults(fields) {
    fields.forEach((field) => {
        if (field.control !== 'address' || field.defaultValue?.show_house_no === undefined) return
        const current = props.policy[field.value]
        props.policy[field.value] = {
            ...(current && typeof current === 'object' ? current : {}),
            show_house_no: field.defaultValue.show_house_no,
        }
    })
}

function applyVehicleDefaults(fields) {
    fields.forEach((field) => {
        if (field.control !== 'vehicle_registration') return
        if (props.policy[field.value]) return
        if (field.defaultValue && typeof field.defaultValue === 'object') {
            props.policy[field.value] = { ...field.defaultValue }
        }
    })
}

watch(
    () => props.mainGridNonTableFields,
    (fields) => {
        applyAddressDefaults(fields)
        applyVehicleDefaults(fields)
    },
    { immediate: true },
)
const visibilityFields = computed(() => [
    ...props.propertyParentFields,
    ...props.mainGridNonTableFields,
    ...props.mainGridTableFields,
    ...props.propertyFormFields,
])
const isFieldVisible = (field) =>
    isPolicyFieldVisible(field, props.policy, visibilityFields.value)
const fieldGroups = computed(() => {
    const parentNonTableFields = props.isPropertyInsuranceProduct
        ? props.propertyParentFields.filter(
            (field) =>
                isPropertyParentField(field) &&
                field.control !== 'table' &&
                field.control !== 'document',
        )
        : []
    const parentTableFields = props.isPropertyInsuranceProduct
        ? props.propertyParentFields.filter(
            (field) => isPropertyParentField(field) && field.control === 'table',
        )
        : []
    const parentFieldValues = new Set(
        parentNonTableFields.concat(parentTableFields).map((field) => field.value),
    )
    const sections = props.policySections.map((section) => ({
        ...section,
        nonTableFields:
            section.value === 'document-uploads'
                ? section.nonTableFields || []
                : (section.nonTableFields || []).filter(
                    (field) => !parentFieldValues.has(field.value),
                ),
        tableFields: (section.tableFields || []).filter(
            (field) => !parentFieldValues.has(field.value),
        ),
    }))
    const documentSections = sections.filter((section) => section.value === 'document-uploads')
    const regularSections = sections.filter((section) => section.value !== 'document-uploads')
    const assigned = new Set(sections.flatMap((section) => [
        ...(section.nonTableFields || []).map((field) => field.value),
        ...(section.tableFields || []).map((field) => field.value),
    ]))
    const generalGroup = {
        label: '',
        nonTableFields: props.mainGridNonTableFields.filter(
            (field) => !parentFieldValues.has(field.value) && !assigned.has(field.value),
        ),
        tableFields: props.mainGridTableFields.filter(
            (field) => !parentFieldValues.has(field.value) && !assigned.has(field.value),
        ),
    }
    return [
        ...(parentFieldValues.size
            ? [
                {
                    value: 'property-parent-fields',
                    label: '',
                    nonTableFields: parentNonTableFields,
                    tableFields: parentTableFields,
                },
            ]
            : []),
        ...regularSections,
        generalGroup,
        ...documentSections,
    ].filter((group) => group.nonTableFields?.length || group.tableFields?.length)
})
</script>

<template>
    <div v-show="!embedded || activeStep === 2" class="min-w-0 max-w-full space-y-3">
        <!-- Skeleton while production fields are still loading -->
        <div v-if="loading" class="grid grid-cols-1 gap-x-3 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="n in 6" :key="n" class="space-y-2">
                <div class="h-3 w-24 animate-pulse rounded bg-gray-200 dark:bg-gray-700"></div>
                <div class="h-10 w-full animate-pulse rounded-xl bg-gray-200 dark:bg-gray-700"></div>
            </div>
        </div>

        <template v-else>
            <div class="flex min-w-0 flex-col items-start justify-between gap-2 sm:flex-row sm:items-center">
                <p class="min-w-0 text-base font-semibold text-gray-700 dark:text-gray-300">{{ productionTitle }}</p>
                <div class="flex shrink-0 items-center gap-2">
                    <AppButton v-if="activeStep > 1" type="button" variant="secondary" @click="emit('prev')">Back</AppButton>
                    <AppButton type="button" :disabled="loading" @click="handleNext">Next</AppButton>
                </div>
            </div>
            <template v-for="group in fieldGroups" :key="group.value || 'general-fields'">
                <section class="min-w-0 max-w-full rounded-lg border border-sky-200 bg-sky-50/30 px-3 py-2.5 dark:border-sky-900/50 dark:bg-sky-950/10">
                    <div v-if="group.label" class="mb-2">
                        <p class="text-sm font-semibold text-sky-700 dark:text-sky-300">{{ group.label }}</p>
                    </div>
                    <div class="field-grid grid min-w-0 max-w-full grid-flow-dense gap-x-3 gap-y-2">
                        <template v-for="field in group.nonTableFields" :key="field.value">
                        <div v-if="isFieldVisible(field)" :data-policy-field="field.value" :class="['field-cell', field.control === 'currency_exchange' && 'contents']" :style="{ '--span': spanFor(field), '--span-sm': spanFor(field) >= 45 ? 60 : 30}">
                                <NpDatePicker v-if="field.control === 'nepaliDate'" :disabled="field.disabled" :required="field.required" v-model="policy[field.value]" :label="field.label" />
                                <PolicyDocumentField v-else-if="field.control === 'document'" :model-value="policy[field.value]" :label="field.label" :multiple="!!field.multiple" :disabled="field.disabled" @update:model-value="policy[field.value] = $event" />
                                <PolicyAgeInput v-else-if="field.control === 'age'" :model-value="ageValueFor(field)" :label="field.label" :required="field.required" :readonly="field.readonly" :disabled="field.disabled" @update:model-value="policy[field.value] = $event" />
                                <DistrictSelect v-else-if="field.control === 'districts'"
                                    :model-value="policy[field.value]" :label="field.label"
                                    :disabled="field.readonly || field.disabled"
                                    @update:model-value="updateProductionFieldValue(field, $event)" />
                                <AddressFields v-else-if="field.control === 'address'" :disabled="field.disabled" :required="field.required"
                                    :model-value="props.policy[field.value] || { province_id: '', district_id: '', local_level_id: '', ward_no: '', tole: '', house_no: '' }"
                                    :label="field.label" class="address-compact sm:col-span-2 lg:col-span-3"
                                    :hide-house-no="hideHouseNo || props.policy[field.value]?.show_house_no === false"
                                    @update:model-value="updateProductionFieldValue(field, $event)" />
                                <TechnicianFields v-else-if="field.control === 'technician'"
                                    :model-value="normalizeTechnicianValue(policy[field.value] || field.defaultValue)"
                                    :disabled="field.readonly || field.disabled"
                                    class="sm:col-span-2 lg:col-span-3"
                                    @update:model-value="updateProductionFieldValue(field, $event)" />
                                <PolicyRiskRateFields v-else-if="field.control === 'property_rates'"
                                    :model-value="policy[field.value]"
                                    :default-value="normalizePropertyRateValue(field.defaultValue)"
                                    :readonly="field.readonly"
                                    :disabled="field.disabled" class="sm:col-span-2 lg:col-span-3"
                                    @update:model-value="policy[field.value] = $event" />
                                <CurrencyExchangeFields
                                    v-else-if="field.control === 'currency_exchange'"
                                    :model-value="policy[field.value]"
                                    :default-value="field.defaultValue"
                                    :readonly="field.readonly"
                                    :disabled="field.disabled"
                                    match-parent-grid
                                    @update:model-value="updateCurrencyExchangeField(field, $event)"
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
                                    :currency-value="linkedCurrencyValue(field)"
                                    :disabled="field.disabled"
                                    @update:model-value="policy[field.value] = $event"
                                />
                                <VehicleRegistrationField v-else-if="field.control === 'vehicle_registration'"
                                    :product-code="productCode"
                                    :model-value="policy[field.value] || field.defaultValue"
                                    :label="field.label"
                                    :disabled="field.readonly || field.disabled"
                                 
                                    @update:model-value="updateProductionFieldValue(field, $event)" />
                                <div v-else-if="field.control === 'radio'" class="w-full">
                                    <p class="mb-1 text-xs font-medium text-gray-600 dark:text-gray-400">{{ field.label }}<span v-if="field.required" class="ml-0.5 font-bold text-red-400">*</span></p>
                                    <div class="flex flex-wrap gap-3 rounded-xl border border-gray-300 bg-white-50 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                                        <label v-for="option in productionOptionsFor(field)" :key="option.value" class="inline-flex items-center gap-2 text-gray-700 dark:text-gray-200">
                                            <input v-model="policy[field.value]" type="radio" :value="option.value" :disabled="field.disabled" />
                                            {{ option.label }}
                                        </label>
                                    </div>
                                </div>
                                <div v-else-if="field.control === 'checkbox'" class="grid w-full grid-cols-1 gap-3 md:grid-cols-[3fr_2fr]">
                                    <AppSelect
                                        :model-value="checkboxValuesFor(field)"
                                        :label="field.label"
                                        :options="productionOptionsFor(field)"
                                        :multiple="true"
                                        :required="field.required"
                                        :disabled="field.readonly || field.disabled"
                                        placeholder="Select one or more options"
                                        @update:model-value="policy[field.value] = $event"
                                    />
                                    <AppInput
                                        :model-value="selectedCheckboxSerials(field)"
                                        type="textarea"
                                        :rows="checkboxSummaryRows(field)"
                                        readonly
                                        :disabled="field.disabled"
                                        placeholder="No option selected"
                                    />
                                </div>
                                <AppInput v-else-if="isYearField(field) && !field.readonly"
                                    :model-value="scalarInputValue(policy[field.value])" :label="field.label" :required="field.required" type="text"
                                    input-mode="numeric" pattern="[0-9]{4}" :max-length="4"
                                    placeholder="YYYY" :disabled="field.disabled" input-class="text-left"
                                    @update:model-value="updateYearFieldValue(field, $event)" />
                                <PolicyAgeInput v-else-if="isVehicleAgeField(field)"
                                    :model-value="vehicleAgeParts(field)" :label="field.label" :required="field.required" :readonly="true" :disabled="field.disabled" />
                                <AppInput v-else-if="field.control === 'input' && field.type === 'number' && /\b(days|months|ceilmonths|years)\s*\(/i.test(field.defaultValue || '')"
                                 :model-value="scalarInputValue(policy[field.value])" :label="field.label" :required="field.required" :formula="true" :nepali-number="isNepaliNumberField(field)" input-class="text-right" />
                                <AppInput v-else-if="field.control === 'input' && field.type === 'number' && String(field.defaultValue || '').includes('@')"
                                    :model-value="formatMonthValue(scalarInputValue(policy[field.value]))" :label="field.label" :required="field.required" :formula="true" :nepali-number="isNepaliNumberField(field)" input-class="text-right" />
                                 <AppInput v-else-if="field.control === 'input' && /@(settings_|lookup_)/.test(String(field.defaultValue || ''))"
                                     :model-value="scalarInputValue(productionValueFor(field))" :label="field.label" :required="field.required" :formula="true" :disabled="field.disabled" :nepali-number="isNepaliNumberField(field)" :input-class="isNepaliNumberField(field) ? 'text-right' : ''" />
                                 <AppInput v-else-if="field.readonly" :model-value="productionDisplayValueFor(field)" :label="field.label" readonly :disabled="field.disabled" :nepali-number="isNepaliNumberField(field)" :input-class="isNepaliNumberField(field) ? 'text-right' : ''" />
                                <div v-else-if="field.showFetchButton" class="flex gap-2 items-end">
                                    <div class="flex-1">
                                      <component :is="productionControlFor(field)" :disabled="field.disabled" :nepali-number="isNepaliNumberField(field)" :input-class="isNepaliNumberField(field) ? 'text-right' : ''" :model-value="productionModelValueForDisplay(field)"
                                            :label="field.label" :required="field.required" :options="productionOptionsFor(field)" :type="productionTypeFor(field)" :rows="productionTypeFor(field) === 'textarea' ? 2 : undefined"
                                            :placeholder="field.control === 'dynamic' || field.control === 'select' ? 'Select (optional)' : undefined"
                                            @update:model-value="policy[field.value] = $event" />
                                    </div>
                                    <AppButton type="button" variant="secondary" size="sm"
                                    :disabled="field.disabled || !policy[field.value] || fetchingReferencePolicy(field.value)"
                                        :loading="fetchingReferencePolicy(field.value)"
                                        @click="emit('fetch-reference-policy', policy[field.value], policy, field.value, field.fetchComparisonField, field.value)">
                                        {{ fetchingReferencePolicy(field.value) ? 'Fetching...' : 'Fetch' }}
                                    </AppButton>
                                </div>
                             <component :is="productionControlFor(field)" v-else :disabled="field.disabled" :nepali-number="isNepaliNumberField(field)" :input-class="isNepaliNumberField(field) ? 'text-right' : ''" :model-value="productionModelValueForDisplay(field)"
                                    :label="field.label" :required="field.required" :options="productionOptionsFor(field)" :type="productionTypeFor(field)" :rows="productionTypeFor(field) === 'textarea' ? 2 : undefined"
                                    :placeholder="field.control === 'dynamic' || field.control === 'select' ? 'Select (optional)' : undefined"
                                    @update:model-value="policy[field.value] = $event" />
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
                        <PolicyTableFieldEditor v-for="field in group.tableFields" :key="field.value"
                            :field="field"
                            :record="policy"
                            :visibility-fields="visibilityFields"
                            :is-marine-insurance-class="isMarineInsuranceClass"
                            :rows-total="tableFieldTotalSumInsured(field)"
                            :table-field-row-value="tableFieldRowValue"
                            :update-table-field-row-value="updateTableFieldRowValue"
                            :table-field-row-extra-value="tableFieldRowExtraValue"
                            :update-table-field-row-extra-value="updateTableFieldRowExtraValue"
                            :table-column-options-for="tableColumnOptionsFor"
                            :table-has-marine-middle-column="tableHasMarineMiddleColumn"
                            :ensure-rows="ensureTableFieldValue"
                            :add-row="addTableFieldRow"
                            :remove-row="removeTableFieldRow"
                            :sum-insured-column-for="sumInsuredColumnFor"
                            :allow-add-row="allowAddRow || (field && field.allowAddRow)"
                            :format-bold-labels="formatBoldLabels"
                            :evaluate-formulas="evaluateFormulas"
                            :build-global-context="buildGlobalContext"
                            :build-resolved-global-rows="buildResolvedGlobalRows"
                            :sn-offset-for="snOffsetFor"
                            :hide-auto-total="false"
                            :show-numeric-totals="true"
                            :allow-delete-row="false"
                            :sn-offset="0"
                            :column-message-for="sumInsuredMessageForColumn"
                            :formula-values="departmentSettingValues"
                        />
                    </div>
                </section>
            </template>
            <section v-if="isOwnershipTransferPolicy" class="min-w-0 max-w-full rounded-lg border border-sky-200 bg-sky-50/30 px-3 py-2.5 dark:border-sky-900/50 dark:bg-sky-950/10">
                <div class="field-grid grid min-w-0 max-w-full grid-flow-dense gap-x-3 gap-y-2">
                    <div class="field-cell" :style="{ '--span': 15, '--span-sm': 30 }">
                        <AppInput
                            v-model="policy.ownership_transfer_fee"
                            label="Ownership Transfer Fee"
                            type="number"
                            min="0"
                            required
                            input-class="text-right"
                        />
                    </div>
                </div>
            </section>
            <div v-if="isPropertyInsuranceProduct && policy.properties.length">
                <PolicyPropertyTabs
                    :property-count="policy.properties.length"
                    :properties="policy.properties"
                    :active-property-tab="activePropertyTab"
                    :property-form-fields="propertyFormFields"
                    :visibility-fields="visibilityFields"
                    :visibility-record="policy"
                    :is-property-insurance-product="isPropertyInsuranceProduct"
                    :is-marine-insurance-class="isMarineInsuranceClass"
                    :production-control-for="productionControlFor"
                    :production-type-for="productionTypeFor"
                    :draft-options-for="draftOptionsFor"
                    :draft-model-value-for="draftModelValueFor"
                    :property-table-field-total="propertyTableFieldTotal"
                    :table-field-row-value="tableFieldRowValue"
                    :update-table-field-row-value="updateTableFieldRowValue"
                    :table-field-row-extra-value="tableFieldRowExtraValue"
                    :update-table-field-row-extra-value="updateTableFieldRowExtraValue"
                    :table-column-options-for="tableColumnOptionsFor"
                    :table-has-marine-middle-column="tableHasMarineMiddleColumn"
                    :ensure-draft-table-field-value="ensureDraftTableFieldValue"
                    :add-draft-table-field-row="addDraftTableFieldRow"
                    :remove-draft-table-field-row="removeDraftTableFieldRow"
                    :sum-insured-column-for="sumInsuredColumnFor"
                    :column-message-for="sumInsuredMessageForColumn"
                    :field-message-for="sumInsuredMessageForField"
                    :department-setting-values="departmentSettingValues"
                    @update:active-property-tab="emit('update:activePropertyTab', $event)"
                />
            </div>
            <p v-else-if="isPropertyInsuranceProduct" class="text-sm text-gray-500 dark:text-gray-400">
                No property details added.
            </p>
        </template>

        <div v-if="!embedded" class="relative z-50 mb-16 mt-4 flex justify-end sm:mb-0">
            <AppButton type="button" variant="primary" :loading="saving" @click="handleSaveAndCalculate">Save Details & Calculate</AppButton>
        </div>
    </div>
</template>
<style scoped>
.field-grid { grid-template-columns: repeat(60, minmax(0, 1fr)); container-type: inline-size; }
.field-cell { grid-column: span 60; min-width: 0; }
@container (min-width: 600px) { .field-cell { grid-column: span var(--span-sm); } }
@container (min-width: 900px) { .field-cell { grid-column: span var(--span); } }
.field-cell :deep(textarea) { resize: vertical; }
:deep(.address-compact > .grid) { column-gap: 0.75rem; row-gap: 0.5rem; }
</style>
