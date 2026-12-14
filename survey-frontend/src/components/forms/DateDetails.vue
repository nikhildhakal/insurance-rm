<template>
    <div class="space-y-6 p-4">
        <AppForm ref="formRef" submit-label="Save Date Details" :loading="loading" :columns="1" max-width="full"
            @submit="handleSubmit" @cancel="handleReset">
            <template #fields>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <AppInput v-model="form.deputation_date" type="date" label="Deputation Date"
                        :error="errors.deputation_date" />
                    <AppInput v-model="form.document_received_date" type="date" label="Document Received from Insurer"
                        :error="errors.document_received_date" />
                    <AppInput v-model="form.report_submission_date" type="date" label="Report Submission Date"
                        :error="errors.report_submission_date" />
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <AppInput v-model="form.reason_of_delay" type="textarea" label="Reason of Report Delay" :rows="4"
                        :error="errors.reason_of_delay" />
                    <AppInput v-model="form.remarks" type="textarea" label="Remarks" :rows="4"
                        :error="errors.remarks" />
                </div>
            </template>
            <template #submit-icon>
                <Save class="w-3.5 h-3.5" />
            </template>
            <template #cancel-label>Reset</template>
        </AppForm>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { Save } from 'lucide-vue-next'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import AppForm from '@/components/ui/AppForm.vue'
import AppInput from '@/components/ui/AppInput.vue'

const props = defineProps({
    clientId: { type: [String, Number], required: true }
})
const emit = defineEmits(['saved'])

const loading = ref(false)
const errors = ref({})
const formRef = ref(null)

const today = new Date().toISOString().slice(0, 10)

const form = reactive({
    deputation_date: today,
    document_received_date: today,
    report_submission_date: today,
    reason_of_delay: '',
    remarks: '',
})

// Store full data so we don't wipe out quotations/invoices if we post to the same endpoint
const fullData = ref({})

const loadExistingData = async () => {
    try {
        const response = await api.get(`/api/deputation-quotation/${props.clientId}`)
        if (response.data) {
            fullData.value = response.data
            form.deputation_date = response.data.deputation_date || today
            form.document_received_date = response.data.document_received_date || today
            form.report_submission_date = response.data.report_submission_date || today
            form.reason_of_delay = response.data.reason_of_delay || ''
            form.remarks = response.data.remarks || ''
        }
    } catch (error) {
        console.error('Failed to load existing data:', error)
    }
}

const handleSubmit = async () => {
    errors.value = {}
    loading.value = true

    try {
        const payload = {
            ...fullData.value,
            deputation_date: form.deputation_date,
            document_received_date: form.document_received_date,
            report_submission_date: form.report_submission_date,
            reason_of_delay: form.reason_of_delay,
            remarks: form.remarks,
        }

        await api.post(`/api/deputation-quotation/${props.clientId}`, payload)
        toast.success('Date details saved successfully')
        emit('saved')
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}
        }
        toast.error(error.response?.data?.message || 'Failed to save date details')
    } finally {
        loading.value = false
    }
}

const handleReset = () => {
    loadExistingData()
}

onMounted(() => {
    loadExistingData()
})
</script>
