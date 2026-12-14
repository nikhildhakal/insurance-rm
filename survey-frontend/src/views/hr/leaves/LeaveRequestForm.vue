<template>
    <AppTeleport :model-value="modelValue" title="New Leave" size="md" @update:model-value="emit('update:modelValue', $event)">
        <div class="space-y-3">
            <div class="grid gap-3 sm:grid-cols-2">
                <AppSelect v-if="!employeeId" v-model="form.employee_id" label="Employee" :options="employeeOptions" required
                    search-placeholder="Search employee" :error="err('employee_id')" />
                <AppSelect v-model="form.leave_type_id" label="Leave Type" :options="leaveTypeOptions" required
                    search-placeholder="Select type" :error="err('leave_type_id')" />
            </div>

            <div>
                <p class="mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Duration</p>
                <div class="inline-flex rounded-lg border border-gray-200 dark:border-gray-700 p-0.5 text-xs" role="group" aria-label="Duration">
                    <button v-for="opt in DURATIONS" :key="opt.value" type="button"
                        :class="['px-3 py-1 rounded-md cursor-pointer', duration === opt.value
                            ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800']"
                        @click="duration = opt.value">{{ opt.label }}</button>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <AppInput v-model="form.start_date" type="date" :label="isHalfDay ? 'Date' : 'Start Date'" required :error="err('start_date')" />
                <AppInput v-if="!isHalfDay" v-model="form.end_date" type="date" label="End Date" required :error="err('end_date')" />
            </div>

            <AppInput v-model="form.leave_reason" type="textarea" :rows="2" label="Reason" :error="err('leave_reason')" />

            <div class="rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-xs space-y-0.5">
                <p>
                    <span class="text-gray-500">Days requested:</span>&nbsp;<span class="font-semibold">{{ days === null ? '—' : formatDays(days) }}</span>
                    <span v-if="fiscalYear" class="text-gray-500"> · counted in {{ fiscalYear.fiscal_year }}</span>
                </p>
                <p v-if="preview?.excluded.length" class="text-gray-500">
                    Not counted: {{ preview.excluded.map(e => `${formatDate(e.date)} (${e.reason})`).join(', ') }}
                </p>
                <p v-if="balanceLoading" class="text-gray-500">Checking balance…</p>
                <p v-else-if="balance && !balance.tracked" class="text-gray-500">{{ balance.leave_type }} has no yearly limit.</p>
                <p v-else-if="balance">
                    <span class="text-gray-500">{{ balance.leave_type }}:</span>
                    {{ formatDays(balance.allocated_days) }} allocated ·
                    {{ formatDays(balance.used_days) }} used ·
                    {{ formatDays(balance.pending_days) }} pending ·
                    <span :class="available < (days || 0) ? 'font-semibold text-red-600' : 'font-semibold text-emerald-600'">
                        {{ formatDays(available) }} available
                    </span>
                </p>
                <p v-if="approver !== undefined">
                    <span class="text-gray-500">Will be sent to:</span>&nbsp;<span class="font-semibold">{{ approver ? `${approver.name} (${approver.via})` : 'HR' }}</span>
                </p>
                <p v-if="dateWarning || previewError" class="text-amber-700 dark:text-amber-400">{{ dateWarning || previewError }}</p>
            </div>

            <p v-if="formError" class="text-sm text-red-600 dark:text-red-400">{{ formError }}</p>
        </div>

        <template #footer>
            <AppButton variant="secondary" @click="emit('update:modelValue', false)">Cancel</AppButton>
            <AppButton variant="primary" :loading="saving" @click="save">Submit Leave</AppButton>
        </template>
    </AppTeleport>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { fiscalYearFor, formatDate, formatDays } from '@/views/hr/leaves/leaveFormat'

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    lookups: { type: Object, required: true },
    leaveTypes: { type: Array, required: true },
    // Fixed employee (the employee profile): the picker is hidden.
    employeeId: { type: Number, default: null },
})
const emit = defineEmits(['update:modelValue', 'saved'])

const DURATIONS = [
    { value: 'full', label: 'Full day(s)' },
    { value: 'first_half', label: 'First half' },
    { value: 'second_half', label: 'Second half' },
]

const emptyForm = () => ({ employee_id: props.employeeId, leave_type_id: null, start_date: '', end_date: '', leave_reason: '' })
const form = ref(emptyForm())
const duration = ref('full')
const errors = ref({})
const formError = ref('')
const saving = ref(false)
const balance = ref(null)
const balanceLoading = ref(false)

const isHalfDay = computed(() => duration.value !== 'full')
const err = (key) => errors.value[key]?.[0]

const employeeOptions = computed(() => (props.lookups.employees || []).map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))
const leaveTypeOptions = computed(() => props.leaveTypes.filter(t => t.is_active).map(t => ({ value: t.id, label: t.name })))

const endDate = computed(() => (isHalfDay.value ? form.value.start_date : form.value.end_date))
const fiscalYear = computed(() => fiscalYearFor(props.lookups.fiscal_years || [], form.value.start_date))

// The server counts the days: working days (office shift minus holidays) unless the type counts calendar days.
const preview = ref(null)
const previewError = ref('')
const days = computed(() => preview.value?.total_days ?? null)

let previewTimer = null
let previewSeq = 0
function loadPreview() {
    clearTimeout(previewTimer)
    preview.value = null
    previewError.value = ''
    const { employee_id: employeeId, leave_type_id: typeId, start_date: start } = form.value
    if (!employeeId || !typeId || !start || !endDate.value || endDate.value < start) return
    const seq = ++previewSeq
    previewTimer = setTimeout(async () => {
        try {
            const { data } = await api.post('/api/hr/leaves/preview', {
                employee_id: employeeId,
                leave_type_id: typeId,
                start_date: start,
                end_date: endDate.value,
                half_day: isHalfDay.value ? duration.value : null,
            })
            if (seq === previewSeq) preview.value = data
        } catch (e) {
            if (seq !== previewSeq) return
            const errors = e.response?.data?.errors
            previewError.value = errors ? Object.values(errors)[0][0] : (e.response?.data?.message || 'Could not count the leave days')
        }
    }, 250)
}

watch(() => [form.value.employee_id, form.value.leave_type_id, form.value.start_date, endDate.value, duration.value], loadPreview)

const available = computed(() => (balance.value?.tracked
    ? Number(balance.value.remaining_days) - Number(balance.value.pending_days)
    : null))

const dateWarning = computed(() => {
    if (form.value.start_date && endDate.value && endDate.value < form.value.start_date) return 'End date is before the start date.'
    if (form.value.start_date && !fiscalYear.value) return 'No fiscal year is set up for this date.'
    if (fiscalYear.value && endDate.value > fiscalYear.value.end_date?.slice(0, 10)) return `The leave crosses the end of ${fiscalYear.value.fiscal_year}; split it into two requests.`
    return ''
})

async function loadBalance() {
    balance.value = null
    const { employee_id: employeeId, leave_type_id: typeId } = form.value
    if (!employeeId || !typeId || !fiscalYear.value) return
    balanceLoading.value = true
    try {
        const { data } = await api.get('/api/hr/leaves/balances', { params: { employee_id: employeeId, fiscal_year_id: fiscalYear.value.id } })
        balance.value = data.balances.find(b => String(b.leave_type_id) === String(typeId)) || null
    } catch {
        balance.value = null
    } finally {
        balanceLoading.value = false
    }
}

watch(() => [form.value.employee_id, form.value.leave_type_id, fiscalYear.value?.id], loadBalance)

// Fresh form each time the dialog opens.
// Who will decide the request (hierarchy approver, or HR). undefined = not known yet.
const approver = ref(undefined)
let approverSeq = 0
async function loadApprover(employeeId) {
    approver.value = undefined
    if (!employeeId) return
    const seq = ++approverSeq
    try {
        const { data } = await api.get(`/api/hr/employees/${employeeId}/leave-approver`)
        if (seq === approverSeq) approver.value = data.approver
    } catch {
        // Informational only; the request can still be submitted.
    }
}
watch(() => [props.modelValue, form.value.employee_id], ([open, employeeId]) => {
    if (open) loadApprover(employeeId)
})

watch(() => props.modelValue, (open) => {
    if (!open) return
    form.value = emptyForm()
    duration.value = 'full'
    errors.value = {}
    formError.value = ''
    balance.value = null
    preview.value = null
    previewError.value = ''
})

async function save() {
    errors.value = {}
    formError.value = ''
    saving.value = true
    try {
        await api.post('/api/hr/leaves', {
            ...form.value,
            end_date: endDate.value,
            half_day: isHalfDay.value ? duration.value : null,
            leave_reason: form.value.leave_reason || null,
        })
        toast.success('Leave submitted for approval')
        emit('update:modelValue', false)
        emit('saved')
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {}
            // Business-rule refusals (overlap, balance, fiscal year) come back as a plain message.
            formError.value = e.response.data.errors ? '' : e.response.data.message
        } else {
            formError.value = e.response?.data?.message || 'Failed to submit leave'
        }
    } finally {
        saving.value = false
    }
}
</script>
