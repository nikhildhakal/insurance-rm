<template>
    <AppLayout>
        <AppCard title="Update Attendance" subtitle="Add or correct an employee's check-in and check-out times." buttons>
            <template #buttons>
                <AppButton size="sm" :disabled="!employeeId" @click="openForm()">
                    <Plus class="h-4 w-4" /> Add Attendance
                </AppButton>
            </template>

            <div class="mb-3 flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-64">
                    <AppSelect v-model="employeeId" label="Employee" :options="employeeOptions" search-placeholder="Select employee" required />
                </div>
                <div class="w-full sm:w-40"><AppInput v-model="from" type="date" label="From" :max="to || lookups.today" /></div>
                <div class="w-full sm:w-40"><AppInput v-model="to" type="date" label="To" :min="from" :max="lookups.today" /></div>
            </div>

            <div v-if="!employeeId" class="py-10 text-center text-sm text-gray-500">Select an employee to see their attendance.</div>
            <template v-else>
                <p v-if="error" class="mb-2 text-sm text-red-600 dark:text-red-400">{{ error }}</p>
                <AttendanceSessionsTable :rows="records" :loading="loading" with-actions
                    :export-file-name="`attendance-${employeeId}-${from}-${to}`">
                    <template #actions="{ row }">
                        <div class="flex justify-end gap-1">
                            <AppButton size="xs" variant="secondary" title="Edit" @click="openForm(row)"><Pencil class="h-3.5 w-3.5" /></AppButton>
                            <AppButton size="xs" variant="danger" title="Delete" @click="askDelete(row)"><Trash2 class="h-3.5 w-3.5" /></AppButton>
                        </div>
                    </template>
                </AttendanceSessionsTable>
            </template>
        </AppCard>

        <!-- Add / edit -->
        <AppTeleport v-model="formOpen" :title="editing ? 'Edit Attendance' : 'Add Attendance'" size="sm">
            <div class="space-y-3">
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ selectedEmployeeName }}</p>
                <AppInput v-if="!editing" v-model="form.attendance_date" type="date" label="Date" required :max="lookups.today" :error="err('attendance_date')" />
                <div v-else>
                    <p class="text-xs font-medium text-gray-700 dark:text-gray-300">Date</p>
                    <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ formatDate(form.attendance_date) }}</p>
                </div>

                <!-- Other sessions already recorded that day; the times below must not overlap them. -->
                <div class="rounded-lg border border-gray-200 px-3 py-2 text-xs dark:border-gray-700">
                    <p class="mb-1 font-medium text-gray-700 dark:text-gray-300">{{ editing ? 'Other sessions that day' : 'Already recorded that day' }}</p>
                    <p v-if="dayLoading" class="text-gray-500">Checking…</p>
                    <p v-else-if="!daySessions.length" class="text-gray-500">None</p>
                    <ul v-else class="flex flex-wrap gap-1.5">
                        <li v-for="s in daySessions" :key="s.id"
                            :class="['rounded-full px-2 py-0.5 tabular-nums', s.is_open ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300']">
                            {{ s.clock_in }} – {{ s.clock_out || 'open' }}
                        </li>
                    </ul>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <AppInput v-model="form.clock_in" type="time" label="Check In" required :error="err('clock_in')" />
                    <AppInput v-model="form.clock_out" type="time" label="Check Out" :error="err('clock_out')" />
                </div>
                <p class="text-xs text-gray-500">Leave Check Out empty if the employee is still checked in. Late, overtime and worked hours are recalculated for the day.</p>
                <p v-if="editing && (editing.clock_in_photo_url || editing.clock_out_photo_url)" class="text-xs text-gray-500">
                    The employee's photos and locations are kept.
                </p>
                <p v-if="formError" class="text-sm text-red-600 dark:text-red-400">{{ formError }}</p>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="formOpen = false">Cancel</AppButton>
                <AppButton variant="success" :loading="saving" :disabled="dayLoading" @click="save">{{ editing ? 'Update' : 'Add' }}</AppButton>
            </template>
        </AppTeleport>

        <!-- Delete -->
        <AppTeleport v-model="deleteOpen" title="Delete Attendance" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete the session on <strong>{{ deleteTarget ? formatDate(deleteTarget.attendance_date) : '' }}</strong>
                ({{ deleteTarget?.clock_in }} – {{ deleteTarget?.clock_out || 'open' }}) for <strong>{{ selectedEmployeeName }}</strong>?
                It is removed from attendance and reports, and its photos are deleted permanently.
                The record itself is kept for audit.
            </p>
            <template #footer>
                <AppButton variant="ghost" @click="deleteOpen = false">Cancel</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="confirmDelete">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Pencil, Plus, Trash2 } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { formatDate } from '@/views/hr/leaves/leaveFormat'
import AttendanceSessionsTable from './AttendanceSessionsTable.vue'
import { useAttendanceLookups } from './useAttendanceLookups'

const ENDPOINT = '/api/hr/attendance/records'
const route = useRoute()
const router = useRouter()
const { lookups, loadLookups } = useAttendanceLookups()

const localDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const now = new Date()
const employeeId = ref(route.query.employee_id ? Number(route.query.employee_id) : null)
const from = ref(localDate(new Date(now.getFullYear(), now.getMonth(), 1)))
const to = ref(localDate(now))
const records = ref([])
const loading = ref(false)
const error = ref('')

const employeeOptions = computed(() => (lookups.value.employees || [])
    .map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))
const selectedEmployeeName = computed(() => (lookups.value.employees || []).find(e => e.id === employeeId.value)?.name || '')

async function load() {
    if (!employeeId.value || !from.value || !to.value) return
    loading.value = true
    error.value = ''
    try {
        const { data } = await api.get(ENDPOINT, { params: { employee_id: employeeId.value, from: from.value, to: to.value } })
        records.value = data.records
    } catch (e) {
        records.value = []
        error.value = e.response?.data?.message || 'Failed to load attendance'
    } finally {
        loading.value = false
    }
}

// Keep the chosen employee in the URL so a refresh or shared link reopens it.
watch(employeeId, (id) => router.replace({ query: id ? { employee_id: id } : {} }))
watch([employeeId, from, to], load)

// ── Add / edit ──
const formOpen = ref(false)
const editing = ref(null)
const form = ref({ attendance_date: '', clock_in: '', clock_out: '' })
const errors = ref({})
const formError = ref('')
const saving = ref(false)
const err = (key) => errors.value[key]?.[0]

function openForm(row = null) {
    editing.value = row
    form.value = row
        ? { attendance_date: row.attendance_date, clock_in: row.clock_in || '', clock_out: row.clock_out || '' }
        : { attendance_date: lookups.value.today || to.value, clock_in: '', clock_out: '' }
    errors.value = {}
    formError.value = ''
    formOpen.value = true
    loadDay()
}

// Sessions already recorded on the form's date (minus the one being edited).
const daySessions = ref([])
const dayLoading = ref(false)
let dayRequest = 0

async function loadDay() {
    const date = form.value.attendance_date
    daySessions.value = []
    if (!date || !employeeId.value) return
    const request = ++dayRequest
    dayLoading.value = true
    try {
        const { data } = await api.get(ENDPOINT, { params: { employee_id: employeeId.value, from: date, to: date } })
        if (request !== dayRequest) return // the date changed while loading
        daySessions.value = data.records
            .filter(r => r.id !== editing.value?.id)
            .sort((a, b) => a.clock_in.localeCompare(b.clock_in))
    } catch {
        if (request === dayRequest) formError.value = 'Could not check existing attendance for that day.'
    } finally {
        if (request === dayRequest) dayLoading.value = false
    }
}

watch(() => form.value.attendance_date, (date, previous) => {
    if (formOpen.value && !editing.value && date !== previous) loadDay()
})

// Same rules as the API, checked before sending: out after in, no overlap, one open session per day.
function checkAgainstDay() {
    const { clock_in: inTime, clock_out: outTime } = form.value
    if (!inTime) return { clock_in: ['Enter the check-in time.'] }
    if (outTime && outTime <= inTime) return { clock_out: ['Check-out must be after check-in.'] }
    if (!outTime && daySessions.value.some(s => !s.clock_out)) {
        return { clock_out: ['Another session that day has no check-out yet. Add a check-out time.'] }
    }
    const end = outTime || '23:59'
    const overlap = daySessions.value.find(s => inTime < (s.clock_out || '23:59') && s.clock_in < end)
    if (overlap) return { clock_in: [`Overlaps the session ${overlap.clock_in} – ${overlap.clock_out || 'open'} on that day.`] }
    return null
}

async function save() {
    errors.value = {}
    formError.value = ''
    const clash = checkAgainstDay()
    if (clash) {
        errors.value = clash
        return
    }

    saving.value = true
    const body = { clock_in: form.value.clock_in, clock_out: form.value.clock_out || null }
    try {
        if (editing.value) {
            await api.put(`${ENDPOINT}/${editing.value.id}`, body)
        } else {
            await api.post(ENDPOINT, { ...body, attendance_date: form.value.attendance_date, employee_id: employeeId.value })
        }
        toast.success(editing.value ? 'Attendance updated' : 'Attendance added')
        formOpen.value = false
        await load()
    } catch (e) {
        errors.value = e.response?.data?.errors || {}
        formError.value = e.response?.status === 422 ? '' : e.response?.data?.message || 'Could not save attendance'
    } finally {
        saving.value = false
    }
}

// ── Delete ──
const deleteOpen = ref(false)
const deleteTarget = ref(null)
const deleting = ref(false)

function askDelete(row) {
    deleteTarget.value = row
    deleteOpen.value = true
}

async function confirmDelete() {
    deleting.value = true
    try {
        await api.delete(`${ENDPOINT}/${deleteTarget.value.id}`)
        toast.success('Attendance deleted')
        await load()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to delete')
    } finally {
        deleting.value = false
        deleteOpen.value = false
        deleteTarget.value = null
    }
}

onMounted(async () => {
    await loadLookups()
    load()
})
</script>
