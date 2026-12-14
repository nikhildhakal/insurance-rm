<template>
    <div class="space-y-6">
        <div v-if="loading" class="flex justify-center py-12">
            <Loader2 class="w-8 h-8 animate-spin text-indigo-600" />
        </div>

        <form v-else @submit.prevent="saveDetails" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <AppInput v-model="form.police_station_name" label="Name of Police Station:" placeholder="Enter Police Station Name" />
                <AppInput v-model="form.report_no" label="Report No:" placeholder="Enter Report No" />
                <AppInput v-model="form.report_date" label="Report Date:" type="date" />
                <AppInput v-model="form.police_officer_name" label="Name of Police Officer:" placeholder="Enter Police Officer Name" />
            </div>

            <AppInput
                v-model="form.remarks"
                label="Remarks"
                type="textarea"
                :rows="4"
                placeholder="Enter any remarks here..."
            />

            <div class="flex justify-end pt-4 border-t border-gray-100 dark:border-gray-800">
                <AppButton
                    type="submit"
                    variant="primary"
                    :loading="saving"
                    custom-class="px-8"
                >
                    Save Details
                </AppButton>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import AppInput from '../ui/AppInput.vue'
import AppButton from '../ui/AppButton.vue'
import { Loader2 } from 'lucide-vue-next'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    }
})

const loading = ref(false)
const saving = ref(false)

const form = reactive({
    police_station_name: '',
    report_no: '',
    report_date: '',
    police_officer_name: '',
    remarks: ''
})

const fetchDetails = async () => {
    loading.value = true
    try {
        const { data } = await api.get(`/api/police-report/${props.clientId}`)
        
        // Fill form with data
        Object.keys(form).forEach(key => {
            if (data[key] !== undefined) {
                if (['report_date'].includes(key) && data[key]) {
                    form[key] = data[key].split('T')[0]
                } else {
                    form[key] = data[key] || ''
                }
            }
        })
    } catch (error) {
        console.error('Error fetching police report:', error)
    } finally {
        loading.value = false
    }
}

const saveDetails = async () => {
    saving.value = true
    try {
        await api.post(`/api/police-report/${props.clientId}`, form)
        toast.success('Police report saved successfully')
    } catch (error) {
        console.error('Error saving police report:', error)
        toast.error(error.response?.data?.message || 'Failed to save police report')
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    fetchDetails()
})
</script>
