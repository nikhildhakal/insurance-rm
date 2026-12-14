<script setup>
import { watch, computed } from 'vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import { useDistricts } from '@/composables/useDistricts'

const props = defineProps({
    modelValue: [String, Number],
    provinceId: { type: [String, Number], default: null },
    requireProvince: { type: Boolean, default: false },
    label: { type: String, default: 'District' },
    required: Boolean,
    disabled: Boolean,
    error: String,
})
const emit = defineEmits(['update:modelValue', 'select'])

const { districts, loaded, load } = useDistricts()

watch(
    () => [props.provinceId, props.requireProvince],
    ([provinceId, requireProvince]) => {
        if (requireProvince && (provinceId === null || provinceId === undefined || provinceId === '')) {
            districts.value = []
            loaded.value = true
            if (props.modelValue !== null && props.modelValue !== undefined && props.modelValue !== '') {
                emit('update:modelValue', '')
            }
            return
        }
        load(provinceId || null)
    },
    { immediate: true },
)

const options = computed(() => districts.value.map(d => ({ value: d.id, label: d.name })))

function onChange(id) {
    emit('update:modelValue', id)
    const d = districts.value.find(x => x.id == id)
    if (d) emit('select', { id: d.id, province_id: d.province_id, name: d.name })
}
</script>

<template>
    <AppSelect
        searchable
        :model-value="modelValue"
        @update:model-value="onChange"
        :label="label"
        :options="options"
        :placeholder="requireProvince && !provinceId ? 'Select Province first' : loaded ? 'Search District' : 'Loading...'"
        :required="required"
        :disabled="disabled || !loaded || (requireProvince && !provinceId)"
        :error="error"
    />
</template>
