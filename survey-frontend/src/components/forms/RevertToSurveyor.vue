<template>
    <div class="space-y-4 p-6">
        <div class="space-y-2">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Reason
            </label>
            <textarea
                v-model="localForm.reason"
                rows="4"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-700 rounded-lg dark:bg-gray-800 dark:text-white"
                placeholder="Please provide a reason for reverting this customer..."
            ></textarea>
            <p v-if="errors.reason" class="text-sm text-red-500">{{ errors.reason }}</p>
        </div>
        
        <p v-if="submitError" class="text-sm text-red-500">{{ submitError }}</p>
        
        <div class="flex justify-end gap-3 pt-4">
            <AppButton variant="secondary" @click="$emit('cancel')">
                Cancel
            </AppButton>
            <AppButton variant="danger" @click="handleSubmit">
                Submit
            </AppButton>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'

const props = defineProps({
    claimId: {
        type: [Number, String],
        default: null
    },
    initialReason: {
        type: String,
        default: ''
    }
})

const emit = defineEmits(['submit', 'cancel', 'update:reason'])

const localForm = reactive({
    reason: ''
})

const errors = ref({})
const submitError = ref('')
const dataLoading = ref(false)

// Fetch existing revert data
const fetchExistingRevertData = async () => {
    if (!props.claimId) return
    
    dataLoading.value = true
    try {
        const response = await api.get(`/api/claims/${props.claimId}/revert-data`)
        const revertData = response.data.data
        
        if (revertData && revertData.reverted_reason) {
            localForm.reason = revertData.reverted_reason
        }
    } catch (error) {
        console.error('Error fetching existing revert data:', error)
        // Don't show error to user as this is optional data loading
    } finally {
        dataLoading.value = false
    }
}

// Watch for prop changes
watch(() => props.initialReason, (newVal) => {
    if (newVal) {
        localForm.reason = newVal
    }
}, { immediate: true })

// Watch for claimId changes
watch(() => props.claimId, (newClaimId) => {
    if (newClaimId) {
        fetchExistingRevertData()
    }
}, { immediate: true })

// Emit reason changes
watch(() => localForm.reason, (newVal) => {
    emit('update:reason', newVal)
})

const handleSubmit = () => {
    // Validate
    if (!localForm.reason || localForm.reason.trim() === '') {
        errors.value = { reason: 'Reason is required' }
        return
    }
    
    errors.value = {}
    emit('submit', localForm.reason)
}

const resetForm = () => {
    localForm.reason = ''
    errors.value = {}
    submitError.value = ''
}

const setSubmitError = (error) => {
    submitError.value = error
}

defineExpose({ resetForm, setSubmitError, localForm })
</script>
