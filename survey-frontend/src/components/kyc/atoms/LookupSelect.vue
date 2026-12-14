<script setup>
import { ref, watch, onMounted } from 'vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'

const props = defineProps({
    modelValue: [String, Number],
    type: { type: String, required: true }, // e.g. 'occupation', 'customer_type', 'risk_factor'
    label: String,
    placeholder: { type: String, default: 'Select' },
    required: Boolean,
    disabled: Boolean,
    error: String,
    hint: String,
    excludeLabels: { type: Array, default: () => [] },
})

const emit = defineEmits(['update:modelValue'])

const options = ref([])
const loading = ref(false)

async function loadOptions() {
    loading.value = true
    try {
        const { data } = await api.get(`/api/lookups/${props.type}`)
        options.value = data
            .filter(v => !props.excludeLabels.includes(v.value_en))
            .map(v => ({ value: v.id, label: v.value_en }))
    } finally {
        loading.value = false
    }
}

onMounted(loadOptions)
watch(() => props.type, loadOptions)
</script>

<template>
    <AppSelect
        :model-value="modelValue"
        @update:model-value="emit('update:modelValue', $event)"
        :label="label"
        :options="options"
        option-label="label"
        option-value="value"
        :placeholder="loading ? 'Loading...' : placeholder"
        :required="required"
        :disabled="disabled || loading"
        :error="error"
        :hint="hint"
    />
</template>
