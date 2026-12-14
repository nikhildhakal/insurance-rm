<template>
    <div class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <AppInput v-model="localForm.client_name" label="Customer Name" placeholder="Enter customer name" required
                :error="errors.client_name" />

            <AppInput v-model="localForm.address" label="Address" placeholder="Enter address" required
                :error="errors.address" />

            <AppInput v-model="localForm.phone" label="Phone" placeholder="Enter phone number" required
                :error="errors.phone" />

            <AppInput v-model="localForm.email" label="Customer Email" type="email" placeholder="Enter customer email"
                :error="errors.email" />

            <AppInput v-model="localForm.insurer" label="Insurer" disabled :error="errors.insurer" />

            <AppSelect v-model="localForm.damage" label="Damage" :options="damageOptions" placeholder="Select damage"
                required :error="errors.damage" />

            <AppInput v-model="localForm.estimated_loss" label="Estimated Loss" placeholder="Enter estimated loss"
                required :error="errors.estimated_loss" />

            <AppInput v-model="localForm.policy_number" label="Policy Number" placeholder="Enter policy number" required
                :error="errors.policy_number" />

            <AppSelect v-model="localForm.select_reason" label="Loss Type" :options="reasonOptions"
                placeholder="Select reason" required :error="errors.select_reason" />

            <AppSelect v-model="localForm.surveyor" label="Assign Surveyor" :options="surveyorOptions"
                placeholder="Select surveyor" required :error="errors.surveyor" />

            <div class="col-span-full">
                <AppInput v-model="localForm.remarks" label="Remarks" type="textarea" :rows="3"
                    placeholder="Any additional remarks..." />
            </div>
        </div>
        <p v-if="submitError" class="text-sm text-red-500">{{ submitError }}</p>
    </div>
</template>

<script setup>
import { ref, reactive, watch } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'

const props = defineProps({
    initialData: {
        type: Object,
        default: () => ({})
    },
    insurer: { type: String, default: '' },
    reasonOptions: { type: Array, default: () => [] },
    surveyorOptions: { type: Array, default: () => [] }
})

const emit = defineEmits(['update:formData', 'submit'])

const damageOptions = ref([
    { value: 'OD', label: 'OD' },
    { value: 'TP', label: 'TP' },
    { value: 'OD & TP', label: 'OD & TP' },
])

const localForm = reactive({
    client_name: '',
    address: '',
    phone: '',
    email: '',
    insurer: '',
    damage: '',
    estimated_loss: '',
    policy_number: '',
    remarks: '',
    select_reason: '',
    surveyor: ''
})

const errors = ref({})
const submitError = ref('')

// Watch for prop changes to update form
watch(() => props.initialData, (newData) => {
    Object.assign(localForm, newData)
}, { immediate: true, deep: true })

watch(() => props.insurer, (newVal) => {
    localForm.insurer = newVal
}, { immediate: true })

// Emit form data changes
watch(localForm, (newVal) => {
    emit('update:formData', newVal)
}, { deep: true })

const setErrors = (newErrors) => {
    errors.value = newErrors
}

const setSubmitError = (error) => {
    submitError.value = error
}

defineExpose({ setErrors, setSubmitError, localForm })
</script>