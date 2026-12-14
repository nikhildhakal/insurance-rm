<script setup>
import { computed, watch } from 'vue'
import RiskNatureSelect from './RiskNatureSelect.vue'
import PropertyRateSelect from './PropertyRateSelect.vue'

const props = defineProps({
    modelValue: { type: [Object, String, Number], default: () => ({}) },
    defaultValue: { type: [Object, String, Number], default: () => ({}) },
    title: { type: String, default: '' },
    disabled: Boolean,
    readonly: Boolean,
    riskNatureReadonly: Boolean,
})
const emit = defineEmits(['update:modelValue'])

function normalize(value) {
    if (value && typeof value === 'object' && !Array.isArray(value)) {
        return {
            risk_nature_id: value.risk_nature_id ?? '',
            property_rate_id: value.property_rate_id ?? '',
        }
    }
    if (value === null || value === undefined || value === '') {
        return { risk_nature_id: '', property_rate_id: '' }
    }
    return { risk_nature_id: value, property_rate_id: '' }
}

function hasSelection(value) {
    return Boolean(value.risk_nature_id || value.property_rate_id)
}

// Normalize the incoming value:
// - objects pass through as-is
// - empty/null values become a blank selection
// - legacy scalar values (old "dynamic" fields stored a single risk nature id)
//   are treated as the selected risk nature so they are not lost or mangled
const normalized = computed(() => {
    const current = normalize(props.modelValue)
    const configuredDefault = normalize(props.defaultValue)

    if (props.readonly && hasSelection(configuredDefault)) return configuredDefault
    return hasSelection(current) ? current : configuredDefault
})

watch(
    () => [props.readonly, props.defaultValue, props.modelValue],
    () => {
        if (!props.readonly) return

        const configuredDefault = normalize(props.defaultValue)
        if (!hasSelection(configuredDefault)) return

        const current = normalize(props.modelValue)
        if (
            String(current.risk_nature_id) !== String(configuredDefault.risk_nature_id) ||
            String(current.property_rate_id) !== String(configuredDefault.property_rate_id)
        ) {
            emit('update:modelValue', configuredDefault)
        }
    },
    { immediate: true, deep: true },
)

function update(field, value) {
    if (props.disabled || props.readonly || (props.riskNatureReadonly && field === 'risk_nature_id')) return
    const next = { ...normalized.value, [field]: value }
    if (field === 'risk_nature_id') {
        next.property_rate_id = ''
    }
    emit('update:modelValue', next)
}
</script>

<template>
    <div class="w-full">
        <p v-if="title" class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">{{ title }}</p>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <RiskNatureSelect
                :model-value="normalized.risk_nature_id"
                :disabled="disabled || readonly || riskNatureReadonly"
                @update:model-value="update('risk_nature_id', $event)"
            />
            <PropertyRateSelect
                :model-value="normalized.property_rate_id"
                :risk-nature-id="normalized.risk_nature_id"
                :disabled="disabled || readonly"
                @update:model-value="update('property_rate_id', $event)"
            />
        </div>
    </div>
</template>
