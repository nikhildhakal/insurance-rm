<template>
    <AppForm variant="flat" submit-label="Create Registration" :loading="loading" :show-cancel="true" max-width="full"
        @submit="onSubmit" @cancel="emit('cancel')">
        <template #fields>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-3">

                <div class="md:col-span-3">
                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <AppInput v-model="localForm.policy_number" label="Policy Number"
                                placeholder="Enter policy number" required :error="errors.policy_number"
                                @enter="lookupPolicy" />
                        </div>
                        <AppButton type="button" :disabled="lookupState === 'loading'" @click="lookupPolicy">
                            Search
                        </AppButton>
                    </div>
                    <p v-if="lookupState === 'loading'" class="mt-1 text-xs text-gray-500">Checking policy...</p>
                    <p v-else-if="lookupState === 'found'" class="mt-1 text-xs text-green-600">
                        Policy found. Customer, department and class are filled from the policy.
                    </p>
                    <p v-else-if="lookupState === 'missing'" class="mt-1 text-xs text-amber-600">
                        Policy not found. Enter the customer details manually.
                    </p>
                    <p v-else-if="lookupState === 'error'" class="mt-1 text-xs text-red-500">
                        Could not check the policy. Press Search to retry.
                    </p>
                </div>

                <dl v-if="lookupState === 'found'"
                    class="md:col-span-3 grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-3">
                    <div v-for="item in policySummary" :key="item.label">
                        <dt class="text-xs text-gray-500">{{ item.label }}</dt>
                        <dd class="text-sm text-gray-800 dark:text-gray-200">{{ item.value || '—' }}</dd>
                    </div>
                </dl>

                <template v-if="lookupState === 'missing'">
                    <AppInput v-model="localForm.client_name" label="Customer Name" placeholder="Enter customer name"
                        required :error="errors.client_name" @blur="validateClientName" />

                    <AppInput v-model="localForm.code" label="Code" placeholder="Enter customer code" />

                    <AppInput v-model="localForm.address" label="Address" placeholder="Enter address" required
                        :error="errors.address" @blur="validateAddress" />

                    <AppInput v-model="localForm.phone" label="Phone" placeholder="Enter phone number (max 10 digits)"
                        required :error="errors.phone" @blur="validatePhone" />

                    <AppInput v-model="localForm.email" label="Customer Email" type="email"
                        placeholder="Enter customer email" :error="errors.email" @blur="validateEmail" />
                </template>

                <template v-if="needsDepartmentChoice">
                    <AppSelect v-model="localForm.department_id" label="Department" :options="departmentOptions"
                        placeholder="Select department" required :error="errors.department_id" />

                    <AppSelect v-model="localForm.product_id" label="Class" :options="classOptions"
                        :disabled="!localForm.department_id" placeholder="Select class" required
                        :error="errors.product_id" />
                </template>

                <!-- Claim Type -->
                <AppSelect v-model="localForm.claim_type_code" label="Claim Type" :options="claimTypeOptions"
                    placeholder="Select claim type" required :error="errors.claim_type_code" @blur="validateClaimTypeCode" />

                <!-- Motor only; locked when the policy already states its coverage -->
                <AppSelect v-if="isMotor" v-model="localForm.damage" label="Type of Insurance Coverage"
                    :options="coverageOptions" :disabled="Boolean(coverageDamage)" placeholder="Select coverage"
                    required :error="errors.damage" @blur="validateDamage" />

                <AppInput v-model="localForm.estimated_loss" label="Estimated Loss" placeholder="Enter estimated loss"
                    :error="errors.estimated_loss" />

                <!-- Claim Number Preview -->
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Claim Number (auto-generated)
                    </label>
                    <div
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                        <span v-if="claimNumber"
                            class="font-mono text-sm font-semibold text-indigo-600 dark:text-indigo-400 tracking-widest">
                            {{ claimNumber }}
                        </span>
                        <span v-else class="text-sm text-gray-400 italic">
                            Fill in Policy Number, Claim Type, Department and Class to preview
                        </span>
                    </div>
                </div>

                <!-- Claim Documents — col 3, spans 2 rows -->
                <div class="space-y-2 row-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Claim Documents
                    </label>

                    <div class="relative border-2 border-dashed rounded-lg p-6 text-center transition-colors duration-200 cursor-pointer"
                        :class="isDragging
                            ? 'border-blue-500 bg-blue-50 dark:bg-blue-950/20'
                            : 'border-gray-300 dark:border-gray-600 hover:border-blue-400 dark:hover:border-blue-500 bg-gray-50 dark:bg-gray-800/50'"
                        @dragover.prevent="isDragging = true" @dragleave.prevent="isDragging = false"
                        @drop.prevent="onDrop" @click="fileInputRef.click()">
                        <input ref="fileInputRef" type="file" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp"
                            class="hidden" @change="onFileChange" />

                        <div class="flex flex-col items-center gap-2 pointer-events-none">
                            <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M12 16v-8m0 0-3 3m3-3 3 3M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M16 8V6a2 2 0 00-2-2H10a2 2 0 00-2 2v2" />
                            </svg>
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                <span class="font-medium text-blue-600 dark:text-blue-400">Click to upload</span>
                                &nbsp;or drag and drop
                            </p>
                            <p class="text-xs text-gray-400">PDF, Word, JPG, PNG — max 10MB each</p>
                        </div>
                    </div>

                    <ul v-if="localForm.files.length" class="mt-2 space-y-2">
                        <li v-for="(file, i) in localForm.files" :key="i"
                            class="flex items-center justify-between px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-800 text-sm">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="text-lg">{{ fileIcon(file) }}</span>
                                <span class="truncate text-gray-700 dark:text-gray-300">{{ file.name }}</span>
                                <span class="text-gray-400 shrink-0">{{ fileSize(file) }}</span>
                            </div>
                            <button type="button"
                                class="ml-2 text-gray-400 hover:text-red-500 transition-colors shrink-0"
                                @click.stop="removeFile(i)">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </li>
                    </ul>

                    <p v-if="errors.files" class="text-sm text-red-500">{{ errors.files }}</p>
                </div>

                <!-- Remarks -->
                <div class="col-span-2">
                    <AppInput v-model="localForm.remarks" label="Remarks" type="textarea" :rows="3"
                        placeholder="Any additional remarks..." />
                </div>

            </div>

            <p v-if="submitError" class="text-sm text-red-500">{{ submitError }}</p>
        </template>
    </AppForm>
</template>

<script setup>
import { computed, ref, reactive, watch, onMounted } from 'vue'
import AppForm from '@/components/ui/AppForm.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/lib/axios'

const auth = useAuthStore()

// ── Props ─────────────────────────────────────────────────────────────────────
const props = defineProps({
    initialData: { type: Object, default: () => ({}) },
    insurer: { type: String, default: '' },
    loading: { type: Boolean, default: false },
    // fiscal_year from site settings — pass this in from parent
    fiscalYear: { type: String, default: '' },
})

const emit = defineEmits(['submit', 'cancel', 'update:formData'])

// ── Static dropdown options ───────────────────────────────────────────────────
// Motor coverage — value is the damage type it implies
const coverageOptions = [
    { value: 'OD & TP', label: 'Comprehensive' },
    { value: 'TP', label: 'Third Party' },
]

// Claim type — value is the code sent to backend
const claimTypeOptions = [
    { value: '71', label: 'Normal Claim - 71' },
    { value: '81', label: 'Pool Claim - 81' },
]

// ── Reactive form state ────────────────────────────────────────────────────────
const localForm = reactive({
    client_name: '',
    code: '',
    address: '',
    phone: '',
    email: '',
    insurer: '',
    damage: '',
    estimated_loss: '',
    policy_number: '',
    remarks: '',
    claim_type_code: '',   // e.g. "71" or "81"
    policy_id: '',   // set when the policy number matches a policy
    department_id: '',
    product_id: '',
    claim_no: '',
    files: [],
})

const errors = ref({})
const submitError = ref('')
const isDragging = ref(false)
const fileInputRef = ref(null)

// ── Policy lookup ──────────────────────────────────────────────────────────────
const lookupState = ref('idle')   // idle | loading | found | missing | error
const foundPolicy = ref(null)
const departments = ref([])
let checkedNumber = ''

onMounted(async () => {
    try {
        const { data } = await api.get('/api/claim-registration/options')
        departments.value = data
    } catch {
        submitError.value = 'Could not load departments. Please reopen the form.'
    }
})

const departmentOptions = computed(() =>
    departments.value.map((d) => ({ value: String(d.id), label: d.name })))

const selectedDepartment = computed(() =>
    departments.value.find((d) => String(d.id) === String(localForm.department_id)))

const classOptions = computed(() =>
    (selectedDepartment.value?.products ?? []).map((p) => ({ value: String(p.id), label: p.name })))

// A policy without a department or class still needs them chosen by hand.
const needsDepartmentChoice = computed(() =>
    lookupState.value === 'missing'
    || (lookupState.value === 'found' && !(foundPolicy.value?.department && foundPolicy.value?.product)))

const department = computed(() => needsDepartmentChoice.value
    ? selectedDepartment.value
    : foundPolicy.value?.department)

const productClass = computed(() => needsDepartmentChoice.value
    ? selectedDepartment.value?.products.find((p) => String(p.id) === String(localForm.product_id))
    : foundPolicy.value?.product)

const isMotor = computed(() => department.value?.code === 'MOT')

const coverageDamage = computed(() => {
    if (!isMotor.value) return ''
    const coverage = foundPolicy.value?.type_of_coverage?.trim().toLowerCase()
    return coverageOptions.find((o) => o.label.toLowerCase() === coverage)?.value ?? ''
})

// Never carry a coverage across departments or policies.
watch([isMotor, coverageDamage], () => { localForm.damage = coverageDamage.value })

const policySummary = computed(() => {
    const policy = foundPolicy.value
    if (!policy) return []
    const items = [
        { label: 'Customer Name', value: policy.client.name },
        { label: 'Code', value: policy.client.code },
        { label: 'Address', value: policy.client.address },
        { label: 'Phone', value: policy.client.phone },
        { label: 'Email', value: policy.client.email },
    ]
    if (!needsDepartmentChoice.value) {
        items.push(
            { label: 'Department', value: policy.department.name },
            { label: 'Class', value: policy.product.name },
        )
    }
    return items
})

function resetPolicy() {
    checkedNumber = ''
    lookupState.value = 'idle'
    foundPolicy.value = null
    Object.assign(localForm, {
        policy_id: '', department_id: '', product_id: '',
        client_name: '', code: '', address: '', phone: '', email: '',
    })
    errors.value = {}
}

async function lookupPolicy() {
    const number = localForm.policy_number?.trim() ?? ''
    if (!validatePolicyNumber() || number === checkedNumber) return

    checkedNumber = number
    lookupState.value = 'loading'
    try {
        const { data } = await api.get('/api/claim-registration/policy', { params: { policy_number: number } })
        if (number !== checkedNumber) return   // the number changed while waiting

        foundPolicy.value = data.found ? data : null
        localForm.policy_id = data.found ? data.policy_id : ''
        lookupState.value = data.found ? 'found' : 'missing'
    } catch {
        if (number !== checkedNumber) return
        checkedNumber = ''
        lookupState.value = 'error'
    }
}

function onSubmit() {
    if (!['found', 'missing'].includes(lookupState.value)) {
        lookupPolicy()
        return
    }
    emit('submit')
}

// ── Claim number builder ───────────────────────────────────────────────────────
// Format: claim_type_code + branch_code + fiscal_year_short + department code + class code + last5_policy
// fiscal_year "2025/2026" → "2526"
// This is a computed preview — the actual value is sent to backend on submit
const claimNumber = computed(() => {
    const claimTypeCode = localForm.claim_type_code
    const departmentCode = department.value?.code
    const classCode = productClass.value?.short_form
    const policy = localForm.policy_number?.trim() ?? ''
    const last5 = policy.slice(-5)
    const branch = auth.user?.branch_code ?? ''
    const fy = props.fiscalYear ?? ''
    const fyShort = fy.includes('/')
        ? fy.split('/').map(y => y.slice(-2)).join('')
        : ''

    if (!claimTypeCode || !departmentCode || !classCode || !last5) return ''

    // build even if branch or fy is missing — just skip those parts
    return `${claimTypeCode}${branch}${fyShort}${departmentCode}${classCode}${last5}`
})


// ── Watchers ───────────────────────────────────────────────────────────────────
watch(() => props.initialData, (val) => {
    localForm.code = val.code ?? localForm.code
    Object.assign(localForm, val)
}, { immediate: true, deep: true })

watch(() => props.insurer, (val) => {
    localForm.insurer = val
}, { immediate: true })

watch(() => localForm.policy_number, (val) => {
    if (checkedNumber && (val?.trim() ?? '') !== checkedNumber) resetPolicy()
})
watch(() => localForm.department_id, () => { localForm.product_id = '' })
watch(claimNumber, (val) => {
    localForm.claim_no = val
}, { immediate: true })
watch(localForm, (val) => {
    emit('update:formData', { ...val, claim_no: claimNumber.value })
}, { deep: true })

// ── File handling ──────────────────────────────────────────────────────────────
const ALLOWED_TYPES = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg', 'image/png', 'image/webp',
]

function onDrop(e) {
    isDragging.value = false
    addFiles([...e.dataTransfer.files])
}

function onFileChange(e) {
    addFiles([...e.target.files])
    e.target.value = ''
}

function addFiles(incoming) {
    incoming.forEach(file => {
        if (!ALLOWED_TYPES.includes(file.type)) return
        if (file.size > 10 * 1024 * 1024) return
        localForm.files.push(file)
    })
}

function removeFile(index) { localForm.files.splice(index, 1) }

function fileIcon(file) {
    if (file.type === 'application/pdf') return '📄'
    if (file.type.startsWith('image/')) return '🖼️'
    return '📝'
}

function fileSize(file) {
    const kb = file.size / 1024
    return kb > 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${Math.round(kb)} KB`
}

// ── Validation ─────────────────────────────────────────────────────────────────
function validateClientName() {
    const value = localForm.client_name?.trim() ?? ''
    if (!value) { errors.value.client_name = 'Customer name is required'; return false }
    errors.value.client_name = ''
    return true
}

function validateAddress() {
    const value = localForm.address?.trim() ?? ''
    if (!value) { errors.value.address = 'Address is required'; return false }
    errors.value.address = ''
    return true
}

function validatePhone() {
    const phone = localForm.phone
    if (!phone) { errors.value.phone = 'Phone number is required'; return false }
    const digits = phone.replace(/\D/g, '')
    if (digits.length > 10) { errors.value.phone = 'Phone number must be maximum 10 digits'; return false }
    if (digits.length < 10) { errors.value.phone = 'Phone number must be at least 10 digits'; return false }
    errors.value.phone = ''
    return true
}

function validateEmail() {
    const email = localForm.email?.trim() ?? ''
    if (!email) { errors.value.email = ''; return true } // Email is not required
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(email)) { errors.value.email = 'Please enter a valid email address'; return false }
    errors.value.email = ''
    return true
}

function validateDamage() {
    const value = localForm.damage
    if (!value) { errors.value.damage = 'Coverage is required'; return false }
    errors.value.damage = ''
    return true
}

function validatePolicyNumber() {
    const value = localForm.policy_number?.trim() ?? ''
    if (!value) { errors.value.policy_number = 'Policy number is required'; return false }
    errors.value.policy_number = ''
    return true
}

function validateClaimTypeCode() {
    const value = localForm.claim_type_code
    if (!value) { errors.value.claim_type_code = 'Claim type is required'; return false }
    errors.value.claim_type_code = ''
    return true
}

// ── Exposed API ────────────────────────────────────────────────────────────────
// Server errors arrive as arrays; the inputs expect one message.
const setErrors = (e) => {
    errors.value = Object.fromEntries(Object.entries(e).map(([key, val]) => [key, [val].flat()[0]]))
    // Fields that may be hidden would otherwise fail silently.
    submitError.value = Object.values(errors.value).join(' ')
}
const setSubmitError = (e) => { submitError.value = e }

defineExpose({ setErrors, setSubmitError, localForm, claimNumber })
</script>
