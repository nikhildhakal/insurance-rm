<template>
    <div class="space-y-4">
        <!-- Approve Remark Field -->
        <AppInput v-model="localForm.approve_remark" label="Remark" type="textarea" :rows="4"
            placeholder="Enter your remark for approval..." :error="errors.approve_remark" />

        <!-- Date Field -->
        <AppInput v-model="localForm.date" label="Date" type="date" :error="errors.date" />

        <p v-if="submitError" class="text-sm text-red-500">{{ submitError }}</p>

        <div class="flex justify-end gap-3 pt-4">
            <AppButton variant="secondary" @click="$emit('cancel')">
                Cancel
            </AppButton>
            <AppButton variant="success" @click="handleSubmit">
                Approve
            </AppButton>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import api from '@/lib/axios'

const props = defineProps({
    claimId: {
        type: [Number, String],
        default: null
    },
    initialData: {
        type: Object,
        default: () => ({
            remarks: '',
            date: ''
        })
    }
})

const emit = defineEmits(['submit', 'cancel'])

// Format today's date as YYYY-MM-DD
const getTodayDate = () => {
    const today = new Date()
    const year = today.getFullYear()
    const month = String(today.getMonth() + 1).padStart(2, '0')
    const day = String(today.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
}

const localForm = reactive({
    approve_remark: '',
    date: getTodayDate()
})

const errors = ref({})
const submitError = ref('')
const dataLoading = ref(false)

// Fetch existing approve data if any
const fetchExistingApproveData = async () => {
    if (!props.claimId) return

    dataLoading.value = true
    try {
        const response = await api.get(`/api/claims/${props.claimId}/approve-data`)
        const approveData = response.data.data

        if (approveData) {
            if (approveData.approved_at) {
                const date = new Date(approveData.approved_at)
                const year = date.getFullYear()
                const month = String(date.getMonth() + 1).padStart(2, '0')
                const day = String(date.getDate()).padStart(2, '0')
                localForm.date = `${year}-${month}-${day}`
            }
            localForm.approve_remark = approveData.approve_remark ?? ''
        }
    } catch (error) {
        console.error('Error fetching existing approve data:', error)
        // Don't show error to user as this is optional data loading
    } finally {
        dataLoading.value = false
    }
}

// Watch for prop changes
watch(() => props.initialData, (newVal) => {
    if (newVal) {
        if (newVal.remarks) localForm.remarks = newVal.remarks
        if (newVal.date) localForm.date = newVal.date
    }
}, { immediate: true, deep: true })

// Watch for claimId changes
watch(() => props.claimId, (newClaimId) => {
    if (newClaimId) {
        fetchExistingApproveData()
    }
}, { immediate: true })


const handleSubmit = () => {
    // No validation - always submit
    // Build an ISO timestamp for `claim_approved_at` that includes time.
    // If the user provided a date (YYYY-MM-DD), combine it with current local time.
    const buildIsoFromDate = (dateOnly) => {
        try {
            if (!dateOnly) return new Date().toISOString()
            const now = new Date()
            const timePart = now.toTimeString().split(' ')[0] // HH:MM:SS
            const combined = new Date(`${dateOnly}T${timePart}`)
            return combined.toISOString()
        } catch {
            return new Date().toISOString()
        }
    }

    const submitData = {
        approve_remark: localForm.approve_remark || null,
        date: localForm.date || null,
        status: 'approved',
        claim_approved: 1,
        claim_approved_at: buildIsoFromDate(localForm.date)
    }

    emit('submit', submitData)
}

const resetForm = () => {
    localForm.approve_remark = ''
    localForm.date = getTodayDate()
    errors.value = {}
    submitError.value = ''

    // If editing an existing claim, repopulate from DB so reopening the popup shows saved data
    fetchExistingApproveData()
}

const setSubmitError = (error) => {
    submitError.value = error
}

defineExpose({ resetForm, setSubmitError, localForm })
</script>
