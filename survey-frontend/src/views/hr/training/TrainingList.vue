<template>
    <AppLayout>
        <AppCard title="Trainings" subtitle="Training sessions, their trainer and the employees who attend. Training types are set in HR Settings." buttons>
            <template #buttons>
                <AppButton v-if="canManage" variant="success" size="sm" @click="openCreate">+ Add Training</AppButton>
            </template>

            <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-56"><AppSelect v-model="filters.employee_id" label="Employee" :options="employeeOptions" search-placeholder="All Employees" clearable /></div>
                    <div class="w-full sm:w-48"><AppSelect v-model="filters.training_type_id" label="Training Type" :options="typeOptions" search-placeholder="All Types" clearable /></div>
                    <div class="w-full sm:w-48"><AppSelect v-model="filters.trainer_id" label="Trainer" :options="trainerOptions" search-placeholder="All Trainers" clearable /></div>
                    <div class="w-full sm:w-40"><AppSelect v-model="filters.status" label="Status" :options="TRAINING_STATUS_OPTIONS" :sort-options="false" search-placeholder="All" clearable /></div>
                    <div class="w-36 shrink-0"><AppInput v-model="filters.from" type="date" label="From" /></div>
                    <div class="w-36 shrink-0"><AppInput v-model="filters.to" type="date" label="To" /></div>
                    <div class="ml-auto flex flex-wrap items-center gap-3">
                        <div class="flex gap-2">
                            <AppButton variant="primary" size="sm" :loading="loading" @click="applyFilters">Filter</AppButton>
                            <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Showing {{ total }} {{ total === 1 ? 'training' : 'trainings' }}.</p>
                    </div>
                </div>
            </div>

            <AppTable ref="tableRef" :columns="columns" :rows="rows" :loading="loading" :show-search="false"
                :paginate="true" :server-side="true" :total-rows="total" :default-page-size="pageSize"
                :sort-field="null" :sticky-header="true" max-height="calc(100vh - 16rem)"
                exportable export-file-name="trainings" :export-fetcher="fetchAll"
                @page-change="handlePageChange">
                <template #training_type="{ row }">
                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ row.training_type?.name || '—' }}</span>
                </template>
                <template #trainer="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ trainerName(row.trainer) }}</span>
                </template>
                <template #employees="{ row }">
                    <p class="text-sm text-gray-700 dark:text-gray-300 max-w-xs truncate" :title="employeeList(row)">{{ employeeList(row) }}</p>
                    <p class="text-[11px] text-gray-500">{{ row.employees.length }} employee{{ row.employees.length === 1 ? '' : 's' }}</p>
                </template>
                <template #dates="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ dateRange(row) }}</span>
                </template>
                <template #training_cost="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap tabular-nums">{{ money(row.training_cost) }}</span>
                </template>
                <template #status="{ row }">
                    <span :class="['inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium', statusOption(row.status)?.tone]">{{ statusOption(row.status)?.label || row.status }}</span>
                </template>
                <template #actions="{ row }">
                    <div class="flex justify-end gap-2">
                        <AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton>
                        <AppButton variant="danger" size="sm" @click="askDelete(row)">Delete</AppButton>
                    </div>
                </template>
            </AppTable>

            <AppTeleport v-model="modalOpen" :title="`${editingId ? 'Edit' : 'Add'} Training`" size="lg">
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppSelect v-model="form.training_type_id" label="Training Type" :options="typeOptions" required />
                    <AppSelect v-model="form.trainer_id" label="Trainer" :options="formTrainerOptions" required />
                    <div class="sm:col-span-2">
                        <AppSelect v-model="form.employee_ids" label="Employees" :options="formEmployeeOptions" multiple :close-on-select="false" required />
                    </div>
                    <AppInput v-model="form.start_date" type="date" label="Start Date" required />
                    <AppInput v-model="form.end_date" type="date" label="End Date" required />
                    <AppInput v-model="form.training_cost" type="number" label="Training Cost" />
                    <AppSelect v-model="form.status" label="Status" :options="TRAINING_STATUS_OPTIONS" :sort-options="false" required />
                    <AppInput v-model="form.description" type="textarea" label="Description" class="sm:col-span-2" />
                    <AppInput v-model="form.remarks" type="textarea" label="Remarks" class="sm:col-span-2" />
                </div>
                <template #footer>
                    <AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton>
                    <AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton>
                </template>
            </AppTeleport>

            <AppTeleport v-model="deleteModalOpen" title="Delete Training" size="sm">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Delete this <strong>{{ deleteTarget?.training_type?.name || 'training' }}</strong> training
                    <template v-if="deleteTarget">({{ dateRange(deleteTarget) }})</template>? This cannot be undone.
                </p>
                <template #footer>
                    <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
                    <AppButton variant="danger" :loading="deleting" @click="confirmDelete">Delete</AppButton>
                </template>
            </AppTeleport>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'
import { employeeName, money, TRAINING_STATUS_OPTIONS } from '@/views/hr/core/coreHrConfig'
import { formatDate } from '@/views/hr/leaves/leaveFormat'

/**
 * Trainings: list + filter + add/edit/delete. Each training has a type, a
 * trainer and one or more attending employees.
 */
const endpoint = '/api/hr/trainings'
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const canManage = computed(() => hasPermission(auth.user, 'manage trainings'))

const trainerName = (t) => (t ? [t.first_name, t.last_name].filter(Boolean).join(' ') : '—')
const employeeList = (row) => row.employees.map(employeeName).join(', ') || '—'
const dateRange = (row) => (row.start_date === row.end_date ? formatDate(row.start_date) : `${formatDate(row.start_date)} – ${formatDate(row.end_date)}`)
const statusOption = (value) => TRAINING_STATUS_OPTIONS.find(o => o.value === value)

const columns = computed(() => [
    { key: 'training_type', label: 'Training Type', sortable: false, exportValue: r => r.training_type?.name || '' },
    { key: 'trainer', label: 'Trainer', sortable: false, exportValue: r => trainerName(r.trainer) },
    { key: 'employees', label: 'Employees', sortable: false, exportValue: employeeList },
    { key: 'dates', label: 'Dates', sortable: false, exportValue: dateRange },
    { key: 'training_cost', label: 'Cost', sortable: false, align: 'right', exportValue: r => money(r.training_cost) },
    { key: 'status', label: 'Status', sortable: false, exportValue: r => statusOption(r.status)?.label || r.status },
    ...(canManage.value ? [{ key: 'actions', label: 'Actions', sortable: false, align: 'right' }] : []),
])

// ── Lookups ──
const employees = ref([])
const trainingTypes = ref([])
const trainers = ref([])

async function loadLookups() {
    const [hr, training] = await Promise.allSettled([api.get('/api/hr/lookups'), api.get(`${endpoint}/lookups`)])
    if (hr.status === 'fulfilled') employees.value = hr.value.data.employees || []
    if (training.status === 'fulfilled') {
        trainingTypes.value = training.value.data.training_types
        trainers.value = training.value.data.trainers
    }
}

const employeeOptions = computed(() => employees.value.map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))
const typeOptions = computed(() => trainingTypes.value.map(t => ({ value: t.id, label: t.name })))
const trainerOptions = computed(() => trainers.value.map(t => ({ value: t.id, label: t.is_active ? trainerName(t) : `${trainerName(t)} (inactive)` })))

// The form offers active trainers only, plus whichever one the edited training already has.
const editingTrainerId = ref(null)
const formTrainerOptions = computed(() => trainers.value
    .filter(t => t.is_active || t.id === editingTrainerId.value)
    .map(t => ({ value: t.id, label: t.is_active ? trainerName(t) : `${trainerName(t)} (inactive)` })))

// An edited training may include employees who are no longer active; keep them selectable.
const editingEmployees = ref([])
const formEmployeeOptions = computed(() => [
    ...employeeOptions.value,
    ...editingEmployees.value.filter(e => !employeeOptions.value.some(o => o.value === e.value)),
])

// ── List ──
const FILTER_KEYS = ['employee_id', 'training_type_id', 'trainer_id', 'status', 'from', 'to']
const filters = reactive(Object.fromEntries(FILTER_KEYS.map(k => [k, route.query[k] ?? ''])))
const rows = ref([])
const total = ref(0)
const loading = ref(false)
const currentPage = ref(1)
const pageSize = ref(20)
const tableRef = ref(null)

const buildParams = () => Object.fromEntries(FILTER_KEYS.map(k => [k, filters[k] || undefined]))

async function load() {
    loading.value = true
    try {
        const { data } = await api.get(endpoint, { params: { ...buildParams(), page: currentPage.value, per_page: pageSize.value } })
        rows.value = data.data
        total.value = data.total
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load trainings')
    } finally {
        loading.value = false
    }
}

// Every page for the current filters (the API returns at most 100 rows per page).
async function fetchAll() {
    const all = []
    for (let p = 1; ; p++) {
        const { data } = await api.get(endpoint, { params: { ...buildParams(), page: p, per_page: 100 } })
        all.push(...data.data)
        if (p >= data.last_page) return all
    }
}

async function applyFilters() {
    currentPage.value = 1
    tableRef.value?.resetPagination()
    router.replace({ query: Object.fromEntries(FILTER_KEYS.filter(k => filters[k]).map(k => [k, filters[k]])) })
    await load()
}

async function resetFilters() {
    for (const k of FILTER_KEYS) filters[k] = ''
    await applyFilters()
}

async function handlePageChange({ page, pageSize: size }) {
    currentPage.value = page
    pageSize.value = size
    await load()
}

// ── Add / edit ──
const modalOpen = ref(false)
const editingId = ref(null)
const form = ref({})
const saving = ref(false)

const emptyForm = () => ({
    training_type_id: '', trainer_id: '', employee_ids: [], start_date: '', end_date: '',
    training_cost: '', status: 'pending', description: '', remarks: '',
})

function openCreate() {
    form.value = emptyForm()
    editingId.value = null
    editingTrainerId.value = null
    editingEmployees.value = []
    modalOpen.value = true
}

function openEdit(row) {
    form.value = {
        training_type_id: row.training_type_id ?? '',
        trainer_id: row.trainer_id ?? '',
        employee_ids: row.employees.map(e => String(e.id)),
        start_date: row.start_date?.slice(0, 10) ?? '',
        end_date: row.end_date?.slice(0, 10) ?? '',
        training_cost: row.training_cost ?? '',
        status: row.status,
        description: row.description ?? '',
        remarks: row.remarks ?? '',
    }
    editingId.value = row.id
    editingTrainerId.value = row.trainer_id
    editingEmployees.value = row.employees.map(e => ({ value: e.id, label: e.staff_id ? `${employeeName(e)} (${e.staff_id})` : employeeName(e) }))
    modalOpen.value = true
}

const payload = () => ({
    ...Object.fromEntries(Object.entries(form.value).map(([k, v]) => [k, v === '' ? null : v])),
    employee_ids: form.value.employee_ids.map(Number),
})

async function save() {
    const f = form.value
    if (!f.training_type_id) return toast.error('Training Type is required')
    if (!f.trainer_id) return toast.error('Trainer is required')
    if (!f.employee_ids.length) return toast.error('Select at least one employee')
    if (!f.start_date || !f.end_date) return toast.error('Start and end dates are required')
    if (f.end_date < f.start_date) return toast.error('End date cannot be before the start date')

    saving.value = true
    try {
        if (editingId.value) await api.put(`${endpoint}/${editingId.value}`, payload())
        else await api.post(endpoint, payload())
        toast.success(`Training ${editingId.value ? 'updated' : 'added'}`)
        modalOpen.value = false
        await load()
    } catch (e) {
        const errors = e.response?.data?.errors
        toast.error(errors ? Object.values(errors)[0][0] : (e.response?.data?.message || 'Failed to save'))
    } finally {
        saving.value = false
    }
}

// ── Delete ──
const deleteModalOpen = ref(false)
const deleteTarget = ref(null)
const deleting = ref(false)

function askDelete(row) {
    deleteTarget.value = row
    deleteModalOpen.value = true
}

async function confirmDelete() {
    deleting.value = true
    try {
        await api.delete(`${endpoint}/${deleteTarget.value.id}`)
        toast.success('Training deleted')
        await load()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to delete')
    } finally {
        deleting.value = false
        deleteModalOpen.value = false
        deleteTarget.value = null
    }
}

onMounted(() => Promise.all([loadLookups(), load()]))
</script>
