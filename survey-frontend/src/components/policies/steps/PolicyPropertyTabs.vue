<script setup>
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import AppInput from '@/components/ui/AppInput.vue'
import { formatMonthValue } from '@/lib/dateFormula'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import TechnicianFields from '@/components/kyc/atoms/TechnicianFields.vue'
import PolicyRiskRateFields from '@/components/kyc/atoms/PolicyRiskRateFields.vue'
import CurrencyExchangeFields from '@/components/kyc/atoms/CurrencyExchangeFields.vue'
import PolicyTableFieldEditor from '@/components/policies/PolicyTableFieldEditor.vue'
import PolicyAgeInput from '@/components/policies/PolicyAgeInput.vue'
import PolicyDocumentField from '@/components/policies/PolicyDocumentField.vue'
import {
    currencyExchangeRateKey,
    currencyExchangeRateValue,
    normalizePropertyRateValue,
    normalizeTechnicianValue,
} from '@/lib/policyUtils'

const props = defineProps({
    properties: { type: Array, required: true }, // policy.properties (reactive array)
    propertyCount: { type: Number, required: true },
    activePropertyTab: { type: Number, required: true },
    propertyFormFields: { type: Array, required: true },
    visibilityFields: { type: Array, default: () => [] },
    visibilityRecord: { type: Object, default: null },
    isMarineInsuranceClass: { type: Boolean, default: false },
    isPropertyInsuranceProduct: { type: Boolean, default: false },
    productionControlFor: { type: Function, required: true },
    productionTypeFor: { type: Function, required: true },
    draftOptionsFor: { type: Function, required: true },
    draftModelValueFor: { type: Function, required: true },
    propertyTableFieldTotal: { type: Function, required: true },

    // passthrough helpers for PolicyTableFieldEditor
    tableFieldRowValue: { type: Function, required: true },
    updateTableFieldRowValue: { type: Function, required: true },
    tableFieldRowExtraValue: { type: Function, required: true },
    updateTableFieldRowExtraValue: { type: Function, required: true },
    tableColumnOptionsFor: { type: Function, required: true },
    tableHasMarineMiddleColumn: { type: Function, required: true },
    ensureDraftTableFieldValue: { type: Function, required: true },
    addDraftTableFieldRow: { type: Function, required: true },
    removeDraftTableFieldRow: { type: Function, required: true },
    sumInsuredColumnFor: { type: Function, required: true },
    columnMessageFor: { type: Function, default: null },
    fieldMessageFor: { type: Function, default: null },
    departmentSettingValues: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['update:activePropertyTab'])
const isNepaliNumberField = (field) =>
    field.type === 'number' && !/phone|contact|mobile|telephone/i.test(`${field.value || ''} ${field.label || ''}`)

function updateCurrencyExchangeField(record, field, value) {
    record[field.value] = value
    record[currencyExchangeRateKey(field)] = currencyExchangeRateValue(value)
}

function linkedCurrencyValue(record, field) {
    const sourceKey = String(field?.defaultValue || '')
        .trim()
        .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1]
    return sourceKey ? (record?.[sourceKey] ?? {}) : {}
}

function fieldMessageAttrs(field) {
    const message = props.fieldMessageFor?.(field)
    if (!message) return {}
    return message.exceeded ? { error: message.text } : { hint: message.text }
}

function tableVisibilityRecord(record) {
    return { ...props.visibilityRecord, ...record }
}
</script>

<template>
    <div>
        <div class="flex flex-wrap gap-2 border-b border-sky-200 dark:border-sky-900/50 mb-2">
            <template v-if="propertyCount > 1">
                <button v-for="(record, index) in properties" :key="`property-tab-${index}`" type="button"
                    class="px-3 py-1.5 text-sm font-medium rounded-t-md transition-colors"
                    :class="activePropertyTab === index
                        ? 'bg-sky-600 text-white'
                        : 'bg-sky-100 text-gray-700 hover:bg-sky-200 dark:bg-gray-800 dark:text-gray-300'"
                    @click="emit('update:activePropertyTab', index)">
                    Property {{ index + 1 }}
                </button>
            </template>
        </div>

        <div v-for="(record, index) in properties" v-show="activePropertyTab === index" :key="`property-panel-${index}`"
            class="grid grid-cols-1 gap-x-3 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="field in propertyFormFields" :key="field.value" class="contents" :data-policy-field="field.value">
                <div v-if="field.control === 'table'" class="sm:col-span-2 lg:col-span-3">
                    <PolicyTableFieldEditor
                        :field="field"
                        :record="record"
                        :visibility-fields="visibilityFields"
                        :visibility-record="tableVisibilityRecord(record)"
                        :is-marine-insurance-class="isMarineInsuranceClass"
                        :is-property-insurance-product="isPropertyInsuranceProduct"
                        :rows-total="propertyTableFieldTotal(record, field)"
                        :table-field-row-value="tableFieldRowValue"
                        :update-table-field-row-value="updateTableFieldRowValue"
                        :table-field-row-extra-value="tableFieldRowExtraValue"
                        :update-table-field-row-extra-value="updateTableFieldRowExtraValue"
                        :table-column-options-for="tableColumnOptionsFor"
                        :table-has-marine-middle-column="tableHasMarineMiddleColumn"
                        :ensure-rows="ensureDraftTableFieldValue"
                        :add-row="addDraftTableFieldRow"
                        :remove-row="removeDraftTableFieldRow"
                        :sum-insured-column-for="sumInsuredColumnFor"
                        :column-message-for="columnMessageFor"
                        :evaluate-formulas="true"
                        :formula-values="departmentSettingValues"
                    />
                </div>
                <NpDatePicker v-else-if="field.control === 'nepaliDate'" v-model="record[field.value]" :label="field.label" :required="field.required" :disabled="field.disabled || field.readonly" />
                <PolicyDocumentField v-else-if="field.control === 'document'" :model-value="record[field.value]" :label="field.label" :multiple="!!field.multiple" :disabled="field.disabled" @update:model-value="record[field.value] = $event" />
                <PolicyAgeInput v-else-if="field.control === 'age'" :model-value="record[field.value] || field.defaultValue" :label="field.label" :required="field.required" :readonly="field.readonly" :disabled="field.disabled" @update:model-value="record[field.value] = $event" />
                <AppInput v-else-if="field.control === 'input' && field.type === 'number' && /\b(days|months|ceilmonths|years)\s*\(/i.test(field.defaultValue || '')"
                    :model-value="record[field.value]" :label="field.label" :required="field.required" :formula="true" :nepali-number="isNepaliNumberField(field)"
                    v-bind="fieldMessageAttrs(field)"
                    :input-class="isNepaliNumberField(field) ? 'text-right' : ''" />
                <AppInput v-else-if="field.control === 'input' && field.type === 'number' && String(field.defaultValue || '').includes('@')"
                    :model-value="formatMonthValue(record[field.value])" :label="field.label" :required="field.required" :formula="true" :nepali-number="isNepaliNumberField(field)"
                    v-bind="fieldMessageAttrs(field)"
                    :input-class="isNepaliNumberField(field) ? 'text-right' : ''" />
                <AppInput v-else-if="field.control === 'input' && /@(settings_|lookup_)/.test(String(field.defaultValue || ''))"
                    :model-value="record[field.value]" :label="field.label" :formula="true"
                    v-bind="fieldMessageAttrs(field)" />
                <AddressFields v-else-if="field.control === 'address'" :required="field.required" :disabled="field.disabled || field.readonly"
                    :model-value="record[field.value] || { province_id: '', district_id: '', local_level_id: '', ward_no: '', tole: '', house_no: '' }"
                    :label="field.label" class="address-compact sm:col-span-2 lg:col-span-3"
                    @update:model-value="record[field.value] = $event" />
                <TechnicianFields v-else-if="field.control === 'technician'"
                    :model-value="normalizeTechnicianValue(record[field.value] || field.defaultValue)"
                    :disabled="field.readonly || field.disabled"
                    class="sm:col-span-2 lg:col-span-3"
                    @update:model-value="record[field.value] = $event" />
                <PolicyRiskRateFields v-else-if="field.control === 'property_rates'"
                    :model-value="record[field.value]"
                    :default-value="normalizePropertyRateValue(field.defaultValue)"
                    :readonly="field.readonly"
                    :disabled="field.disabled" class="sm:col-span-2 lg:col-span-3"
                    @update:model-value="record[field.value] = $event" />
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
                    <p class="mb-1 text-xs font-medium text-gray-600 dark:text-gray-400">{{ field.label }}<span v-if="field.required" class="ml-0.5 font-bold text-red-400">*</span></p>
                    <div class="flex flex-wrap gap-3 rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                        <label v-for="option in draftOptionsFor(field, record)" :key="option.value" class="inline-flex items-center gap-2 text-gray-700 dark:text-gray-200">
                            <input v-model="record[field.value]" type="radio" :value="option.value" :disabled="field.disabled || field.readonly" />
                            {{ option.label }}
                        </label>
                    </div>
                </div>
                <component :is="productionControlFor(field)" v-else :disabled="field.disabled || field.readonly" :required="field.required" :model-value="draftModelValueFor(field, record)"
                    :label="field.label" :options="draftOptionsFor(field, record)" :type="productionTypeFor(field)" :multiple="field.control === 'checkbox'" :rows="productionTypeFor(field) === 'textarea' ? 2 : undefined"
                    v-bind="fieldMessageAttrs(field)"
                    :nepali-number="isNepaliNumberField(field)"
                    :input-class="isNepaliNumberField(field) ? 'text-right' : ''"
                    @update:model-value="record[field.value] = $event" />
            </div>
        </div>
    </div>
</template>

<style scoped>
:deep(textarea) { resize: vertical; }
:deep(.address-compact > .grid) { column-gap: 0.75rem; row-gap: 0.5rem; }
</style>
