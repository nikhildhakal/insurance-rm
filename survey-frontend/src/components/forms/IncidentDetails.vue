<template>
    <div class="space-y-6">
        <div v-if="loading" class="flex justify-center py-12">
            <Loader2 class="w-8 h-8 animate-spin text-indigo-600" />
        </div>

        <form v-else @submit.prevent="saveDetails" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <AppInput v-model="form.date_of_instruction" label="Date of Instruction" type="date" />
                <AppInput v-model="form.contact_person" label="Contact Person" placeholder="Enter Contact Person" />
                <AppInput v-model="form.phone_number" label="Phone Number" placeholder="Enter Phone Number" />

                <AppInput v-model="form.date_of_incident" label="Date of Incident" type="date" />
                <AppInput v-model="form.place_of_incident" label="Place of Incident" placeholder="Enter Place of Incident" />

                <div class="space-y-4">
                    <AppSelect v-model="form.reason_of_loss" label="Reason of Loss" :options="reasonOptions"
                        placeholder="Select Reason" />

                    <AppInput v-if="form.reason_of_loss === 'Other'" v-model="form.other_reason"
                        label="Specify Other Reason" placeholder="Specify Other Reason" required />
                </div>
            </div>

            <AppInput v-model="form.remarks" label="Remarks" type="textarea" :rows="4"
                placeholder="Enter any remarks here..." />

            <div class="flex justify-end pt-4 border-t border-gray-100 dark:border-gray-800">
                <AppButton type="submit" variant="primary" :loading="saving" custom-class="px-8">
                    Save Details
                </AppButton>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import AppInput from '../ui/AppInput.vue'
import AppSelect from '../ui/AppSelect.vue'
import AppButton from '../ui/AppButton.vue'
import { Loader2 } from 'lucide-vue-next'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({
    claimId: {
        type: [String, Number],
        required: true
    }
})
const emit = defineEmits(['saved'])

const loading = ref(false)
const saving = ref(false)

const reasonOptions = [
    { label: 'Accidental cause', value: 'Accidental cause' },
    { label: 'Natural peril', value: 'Natural peril' },
    { label: 'Human negligence', value: 'Human negligence' },
    { label: 'Mechanical/Electrical failure', value: 'Mechanical/Electrical failure' },
    { label: 'Intentional act / malicious act', value: 'Intentional act / malicious act' },
    { label: 'Other', value: 'Other' },
]

const form = reactive({
    date_of_instruction: '',
    contact_person: '',
    phone_number: '',
    date_of_incident: '',
    place_of_incident: '',
    reason_of_loss: '',
    other_reason: '',
    remarks: ''
})

const fetchDetails = async () => {
    loading.value = true
    try {
        const { data } = await api.get(`/api/incident-details/${props.claimId}`)

        // Fill form with data
        Object.keys(form).forEach(key => {
            if (data[key] !== undefined) {
                if (['date_of_instruction', 'date_of_incident'].includes(key) && data[key]) {
                    form[key] = data[key].split('T')[0]
                } else {
                    form[key] = data[key] || ''
                }
            }
        })
    } catch (error) {
        console.error('Error fetching incident details:', error)
    } finally {
        loading.value = false
    }
}

const saveDetails = async () => {
    saving.value = true
    try {
        await api.post(`/api/incident-details/${props.claimId}`, form)
        toast.success('Incident details saved successfully')
        emit('saved')
    } catch (error) {
        console.error('Error saving incident details:', error)
        toast.error(error.response?.data?.message || 'Failed to save incident details')
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    fetchDetails()
})
</script>
