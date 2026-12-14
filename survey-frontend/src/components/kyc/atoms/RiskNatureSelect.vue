<script setup>
import { ref, onMounted } from 'vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'

defineProps({
    modelValue: [String, Number],
    label: { type: String, default: 'Risk Nature' },
    required: Boolean,
    disabled: Boolean,
    error: String,
})

const emit = defineEmits(['update:modelValue'])
const options = ref([])
const loading = ref(false)
const loaded = ref(false)

async function loadRiskNatures() {
    loading.value = true
    try {
        const { data } = await api.get('/api/admin/risk-natures')
        const rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        options.value = rows.map(row => ({
            value: row.id,
            label: row.nepali_name ? `${row.nature_of_risk} (${row.nepali_name})` : row.nature_of_risk,
        }))
        loaded.value = true
    } catch (err) {
        console.error('[RiskNature] error:', err)
    } finally {
        loading.value = false
    }
}

onMounted(loadRiskNatures)
</script>

<template>
    <AppSelect
        :model-value="modelValue"
        @update:model-value="emit('update:modelValue', $event)"
        :label="label"
        :options="options"
        :placeholder="loading ? 'Loading...' : 'Select Risk Nature'"
        :required="required"
        :disabled="disabled || loading || !loaded"
        :error="error"
    />
</template>
