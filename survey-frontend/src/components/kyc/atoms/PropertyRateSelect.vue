<script setup>
import { ref, watch } from 'vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'

const props = defineProps({
    modelValue: [String, Number],
    riskNatureId: { type: [String, Number], default: null },
    label: { type: String, default: 'Property Rate' },
    required: Boolean,
    disabled: Boolean,
    error: String,
})

const emit = defineEmits(['update:modelValue'])
const options = ref([])
const loading = ref(false)

async function loadPropertyRates(riskNatureId) {
    options.value = []
    if (!riskNatureId) return
    loading.value = true
    try {
        const { data } = await api.get('/api/admin/property-rates', {
            params: { risk_nature_id: riskNatureId },
        })
        const rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        options.value = rows.map(row => ({
            value: row.id,
            label: row.property_detail || `Risk Signal #${row.risk_signal_number}`,
        }))
    } finally {
        loading.value = false
    }
}

watch(
    () => props.riskNatureId,
    (val) => {
        loadPropertyRates(val)
    },
    { immediate: true }
)
</script>

<template>
    <AppSelect
        :model-value="modelValue"
        @update:model-value="emit('update:modelValue', $event)"
        :label="label"
        :options="options"
        :placeholder="!riskNatureId ? 'Select Risk Nature first' : (loading ? 'Loading...' : 'Select Property Rate')"
        :required="required"
        :disabled="disabled || !riskNatureId || loading"
        :error="error"
    />
</template>
