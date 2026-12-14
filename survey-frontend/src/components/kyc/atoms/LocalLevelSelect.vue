<script setup>
import { ref, watch } from 'vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'

const props = defineProps({
    modelValue: [String, Number],
    districtId: [String, Number],
    label: { type: String, default: 'Local Level' },
    required: Boolean,
    disabled: Boolean,
    error: String,
})
const emit = defineEmits(['update:modelValue', 'select'])
const records = ref([])
const options = ref([])
const loading = ref(false)

async function loadMunicipalities(districtId) {
    loading.value = true
    try {
        const { data } = await api.get('/api/municipalities', {
            params: districtId ? { district_id: districtId } : {},
        })
        records.value = data
        options.value = data.map(m => ({ value: m.id, label: `${m.name} (${m.type})` }))
    } finally {
        loading.value = false
    }
}

watch(() => props.districtId, loadMunicipalities, { immediate: true })

function onChange(id) {
    emit('update:modelValue', id)
    const m = records.value.find(x => x.id == id)
    if (m) emit('select', {
        id: m.id,
        district_id: m.district_id,
        province_id: m.province_id ?? m.district?.province_id,
        name: m.name,
    })
}
</script>

<template>
    <AppSelect
        searchable
        :model-value="modelValue"
        @update:model-value="onChange"
        :label="label"
        :options="options"
        :placeholder="loading ? 'Loading...' : 'Search Local Level'"
        :required="required"
        :disabled="disabled || loading"
        :error="error"
    />
</template>
