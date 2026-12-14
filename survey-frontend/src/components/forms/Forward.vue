<template>
    <div class="space-y-4">
        <!-- Remarks Field -->
        <AppInput v-model="localForm.remarks" label="Remarks" type="textarea" :rows="4"
            placeholder="Enter your remarks here..." :error="errors.remarks" />

        <!-- Date Field -->
        <AppInput v-model="localForm.date" label="Date" type="date" :error="errors.date" />

        <!-- Assign To Field -->
        <AppSelect v-model="localForm.assignTo" label="Assign to" :options="userOptions" option-label="label"
            option-value="value" placeholder="Select a user" :error="errors.assignTo" />

        <p v-if="submitError" class="text-sm text-red-500">{{ submitError }}</p>

        <div class="flex justify-end gap-3 pt-4">
            <AppButton type="button" variant="secondary" @click="$emit('cancel')">
                Cancel
            </AppButton>
            <AppButton type="button" variant="success" :loading="loading" :disabled="loading" @click="handleSubmit">
                Forward
            </AppButton>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, watch, onMounted } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({
    claimId: {
        type: [Number, String],
        default: null
    },
    initialData: {
        type: Object,
        default: () => ({
            remarks: '',
            date: '',
            assignTo: ''
        })
    },
    preSelectedRole: {
        type: String,
        default: ''
    },
    loading: {
        type: Boolean,
        default: false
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

const auth = useAuthStore()

const localForm = reactive({
    remarks: '',
    date: getTodayDate(),
    assignTo: ''
})

const errors = ref({})
const submitError = ref('')
const dataLoading = ref(false)
const userOptions = ref([])

// User options from the image
const defaultUserOptions = [
    { label: 'Checker - checker', value: 'checker', role: 'checker' },
    { label: 'Verifier - verifier', value: 'verifier', role: 'verifier' },
    { label: 'Approver - Head of Department', value: 'approver', role: 'approver' },
    { label: 'Accountant - accountant', value: 'accountant', role: 'accountant' }
]

// Fetch users from API if available
const fetchUsers = async () => {
    dataLoading.value = true
    try {
        // Try to fetch users from API
        const response = await api.get('/api/users/assignable')
        if (response.data && response.data.data) {
            // Exclude surveyors and the current user
            userOptions.value = response.data.data
                .filter(user => user.role && user.role.toLowerCase() !== 'surveyor' && Number(user.id) !== Number(auth.user?.id))
                .map(user => ({
                    label: `${user.name} - ${user.role}`,
                    value: user.id,
                    role: user.role
                }))

            // If filtering removed all entries, fallback to default options
            if (!userOptions.value || userOptions.value.length === 0) {
                userOptions.value = defaultUserOptions
            }
        } else {
            // Fallback to default options
            userOptions.value = defaultUserOptions
        }
    } catch (error) {
        console.error('Error fetching users:', error)
        // Fallback to default options on error
        userOptions.value = defaultUserOptions
    } finally {
        dataLoading.value = false
    }
}

// Note: We intentionally do NOT prefill the form from existing DB forward data.
// Each forward submission should be treated as a new action (new DB row), so the form
// always starts fresh unless `initialData` is explicitly provided by the parent.

// Load data on component mount
onMounted(() => {
    fetchUsers()
})

// Watch for prop changes
watch(() => props.initialData, (newVal) => {
    if (newVal) {
        if (newVal.remarks) localForm.remarks = newVal.remarks
        if (newVal.date) localForm.date = newVal.date
        if (newVal.assignTo) localForm.assignTo = newVal.assignTo
    }
}, { immediate: true, deep: true })

// Watch for claimId changes
watch(() => props.claimId, () => {
    // keep form fresh for each claim; do not load existing forward data
}, { immediate: true })

// Watch for preSelectedRole and userOptions to auto-select finance user
watch([() => props.preSelectedRole, userOptions], ([newRole, newUserOptions]) => {
    const role = typeof newRole === 'string' ? newRole : ''
    if (role && newUserOptions && newUserOptions.length > 0) {
        // Find user with the pre-selected role (finance or accountant)
        const financeUser = newUserOptions.find(user => 
            user.role?.toLowerCase() === role.toLowerCase() ||
            user.role?.toLowerCase() === 'accountant' ||
            user.role?.toLowerCase() === 'finance'
        )
        if (financeUser && !localForm.assignTo) {
            localForm.assignTo = financeUser.value
        }
    }
}, { immediate: true })


const handleSubmit = () => {
    const selectedUser = userOptions.value.find(opt => opt.value == localForm.assignTo)
    const role = selectedUser?.role || null

    // No validation - always submit
    const submitData = {
        remarks: localForm.remarks || null,
        date: localForm.date || null,
        assignTo: localForm.assignTo || null,
        assignToLabel: selectedUser ? selectedUser.label : null,
        status: role ? `forwarded to ${role.toLowerCase()}` : null
    }

    emit('submit', submitData)
}

const resetForm = () => {
    localForm.remarks = ''
    localForm.date = getTodayDate()
    localForm.assignTo = ''
    errors.value = {}
    submitError.value = ''
}

const setSubmitError = (error) => {
    submitError.value = error
}

defineExpose({ resetForm, setSubmitError, localForm })
</script>
