<script setup>
import AppSelect from '@/components/ui/AppSelect.vue'
import AppInput from '@/components/ui/AppInput.vue'
import DistrictSelect from './DistrictSelect.vue'
import LocalLevelSelect from './LocalLevelSelect.vue'
import LocationPicker from './LocationPicker.vue'

const props = defineProps({
    modelValue: { type: Object, required: true },
    title: { type: String, default: '' },
    label: { type: String, default: '' },
    required: { type: Boolean, default: false },
    hideHouseNo: { type: Boolean, default: false },
    showToleNepali: { type: Boolean, default: false },
    allowToggle: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue'])

import { ref, watch } from 'vue'

const showHouseNo = ref(props.modelValue?.show_house_no !== false)

watch(
    () => props.modelValue?.show_house_no,
    (value) => {
        showHouseNo.value = value !== false
    },
)

watch(
    () => props.modelValue?.province_id,
    (provinceId) => {
        if ((provinceId === null || provinceId === undefined || provinceId === '')
            && (props.modelValue?.district_id || props.modelValue?.local_level_id)) {
            emit('update:modelValue', {
                ...props.modelValue,
                district_id: '',
                district_name: '',
                local_level_id: '',
                local_level_name: '',
            })
        }
    },
    { immediate: true },
)

const provinceOptions = [
    { value: 1, label: 'Koshi' },
    { value: 2, label: 'Madhesh' },
    { value: 3, label: 'Bagmati' },
    { value: 4, label: 'Gandaki' },
    { value: 5, label: 'Lumbini' },
    { value: 6, label: 'Karnali' },
    { value: 7, label: 'Sudurpashchim' },
]

function update(field, value) {
    const next = { ...props.modelValue, [field]: value }
    if (field === 'province_id') {
        next.district_id = ''
        next.local_level_id = ''
    }
    if (field === 'district_id') {
        next.local_level_id = ''
    }
    emit('update:modelValue', next)
}

function updateNamed(field, value, nameField, name) {
    update(field, value)
    emit('update:modelValue', { ...props.modelValue, [field]: value, [nameField]: name || '' })
}

function updateProvince(value) {
    const province = provinceOptions.find(option => String(option.value) === String(value))
    emit('update:modelValue', { ...props.modelValue, province_id: value, district_id: '', local_level_id: '', province_name: province?.label || '' })
}

function onHouseNoToggle() {
    emit('update:modelValue', {
        ...props.modelValue,
        show_house_no: showHouseNo.value,
        ...(showHouseNo.value ? {} : { house_no: '' }),
    })
}

</script>

<template>
    <div class="w-full">
        <p v-if="title || label" class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">{{ title || label }}<span v-if="required" class="ml-0.5 font-bold text-red-400">*</span></p>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-6 lg:grid-cols-[repeat(13,minmax(0,1fr))]">
            <div data-required-address-part="province" class="sm:col-span-3 lg:col-span-2">
            <AppSelect :disabled="disabled" :required="required"
                :model-value="modelValue.province_id"
                @update:model-value="updateProvince($event)"
                label="Province"
                :options="provinceOptions"
                placeholder="Select Province"
            />
            </div>
            <div data-required-address-part="district" class="sm:col-span-3 lg:col-span-2">
            <DistrictSelect
                :model-value="modelValue.district_id"
                :province-id="modelValue.province_id"
                :required="required"
                :disabled="disabled"
                require-province
                @update:model-value="update('district_id', $event)"
                @select="updateNamed('district_id', $event.id, 'district_name', $event.name)"
            />
            </div>
            <div data-required-address-part="local_level" class="sm:col-span-4 lg:col-span-4">
            <LocalLevelSelect
                :model-value="modelValue.local_level_id"
                :required="required"
                :disabled="disabled"
                @update:model-value="update('local_level_id', $event)"
                @select="updateNamed('local_level_id', $event.id, 'local_level_name', $event.name)"
                :district-id="modelValue.district_id"
            />
            </div>
            <div data-required-address-part="ward" class="sm:col-span-2 lg:col-span-1">
            <AppInput :disabled="disabled" :required="required"
                :model-value="modelValue.ward_no"
                @update:model-value="update('ward_no', $event)"
                label="Ward No."
                placeholder="Ward No."
            />
            </div>
            <div class="sm:col-span-3 lg:col-span-2">
                <AppInput :disabled="disabled"
                    :model-value="modelValue.tole"
                    @update:model-value="update('tole', $event)"
                    label="Tole"
                    placeholder="Tole"
                />
            </div>
            <div v-if="showToleNepali" class="sm:col-span-3 lg:col-span-2">
                <AppInput :disabled="disabled"
                    :model-value="modelValue.tole_np"
                    @update:model-value="update('tole_np', $event)"
                    label="Tole (Nepali)"
                    placeholder="Tole (Nepali)"
                />
            </div>
            <div v-if="!hideHouseNo" class="space-y-1 sm:col-span-3 lg:col-span-2">
                <label v-if="allowToggle" class="flex items-center justify-between text-sm">
                    <span>House No</span>
                    <input :disabled="disabled"
                        v-model="showHouseNo"
                        type="checkbox"
                        aria-label="Show House No"
                        @change="onHouseNoToggle"
                    />
                </label>
                <AppInput :disabled="disabled"
                    v-if="!allowToggle || showHouseNo"
                    :model-value="modelValue.house_no"
                    @update:model-value="update('house_no', $event)"
                    :label="allowToggle ? '' : 'House No'"
                    placeholder="House No"
                />
            </div>
            <div class="flex items-end sm:col-span-6 lg:col-span-[13]">
                <LocationPicker
                    :model-value="modelValue"
                    :disabled="disabled"
                    @update:model-value="emit('update:modelValue', $event)"
                />
            </div>
        </div>
    </div>
</template>
