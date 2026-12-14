<template>
    <AppCard :title="page.title" :subtitle="page.subtitle" buttons>
        <template #buttons>
            <AppButton v-if="canManage" variant="success" size="sm" @click="openCreate">+ Add {{ page.singular }}</AppButton>
        </template>

        <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
            <div class="flex flex-wrap items-end gap-3">
                <div v-if="!employeeId" class="w-full sm:w-56"><AppSelect v-model="filters.employee_id" label="Employee" :options="employeeOptions" search-placeholder="All Employees" clearable /></div>
                <div v-for="ef in page.extraFilters || []" :key="ef.key" class="w-full sm:w-56"><AppSelect v-model="filters[ef.key]" :label="ef.label" :options="selectOptions(ef)" :search-placeholder="`All ${ef.label}s`" clearable /></div>
                <div v-if="page.statusOptions" class="w-full sm:w-44"><AppSelect v-model="filters.status" label="Status" :options="page.statusOptions" :sort-options="false" search-placeholder="All" clearable /></div>
                <div class="w-36 shrink-0"><AppInput v-model="filters.from" type="date" label="From" /></div>
                <div class="w-36 shrink-0"><AppInput v-model="filters.to" type="date" label="To" /></div>
                <div class="ml-auto flex flex-wrap items-center gap-3">
                    <div class="flex gap-2">
                        <AppButton variant="primary" size="sm" :loading="loading" @click="applyFilters">Filter</AppButton>
                        <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Showing {{ total }} {{ total === 1 ? page.singular.toLowerCase() : (page.plural || page.title).toLowerCase() }}.</p>
                </div>
            </div>
        </div>

        <AppTable ref="tableRef" :columns="columns" :rows="rows" :loading="loading" :show-search="false"
            :paginate="true" :server-side="true" :total-rows="total" :default-page-size="pageSize"
            :sort-field="null" :sticky-header="true" max-height="calc(100vh - 16rem)"
            exportable :export-file-name="page.resource" :export-fetcher="fetchAll"
            @page-change="handlePageChange">
            <template v-for="col in pageColumns" :key="col.key" #[col.key]="{ row }">
                <template v-if="col.employee">
                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ employeeName(row[col.key]) }}</p>
                    <p v-if="row[col.key]?.staff_id" class="font-mono text-[11px] text-gray-500">{{ row[col.key].staff_id }}</p>
                </template>
                <span v-else-if="col.status" :class="['inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium', statusClass(row.status)]">{{ col.value(row) }}</span>
                <p v-else-if="col.truncate" class="text-sm text-gray-600 dark:text-gray-400 max-w-xs truncate" :title="col.value(row)">{{ col.value(row) || '—' }}</p>
                <span v-else :class="['text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap', col.align === 'right' && 'tabular-nums']">{{ col.value(row) }}</span>
            </template>
            <template #actions="{ row }">
                <div class="flex justify-end gap-2">
                    <AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton>
                    <AppButton variant="danger" size="sm" @click="askDelete(row)">Delete</AppButton>
                </div>
            </template>
        </AppTable>

        <AppTeleport v-model="modalOpen" :title="`${editingId ? 'Edit' : 'Add'} ${page.singular}`" size="lg">
            <div class="grid gap-3 sm:grid-cols-2">
                <template v-for="field in formFields" :key="field.key">
                    <AppSelect v-if="field.type === 'select'" v-model="form[field.key]" :label="field.label"
                        :required="field.required" :hint="field.hint" :options="selectOptions(field)"
                        :sort-options="!field.options" :clearable="!field.required" />
                    <AppInput v-else v-model="form[field.key]" :label="field.label" :required="field.required"
                        :type="field.type || 'text'" :hint="field.hint" :class="field.span === 2 && 'sm:col-span-2'" />
                </template>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton>
                <AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="deleteModalOpen" :title="`Delete ${page.singular}`" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete this {{ page.singular.toLowerCase() }}<template v-if="deleteTarget?.employee || deleteTarget?.complainant"> for
                    <strong>{{ employeeName(deleteTarget.employee || deleteTarget.complainant) }}</strong></template>? This cannot be undone.
            </p>
            <template #footer>
                <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="confirmDelete">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppCard>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'
import { coreHrPage, employeeName, vehicleLabel } from '@/views/hr/core/coreHrConfig'

/**
 * List + filter + add/edit/delete for one Core HR record type (`resource`,
 * a key of coreHrConfig.js). CoreHrPage remounts it when the type changes.
 * With `employeeId` (the employee profile) it lists only that employee's
 * records, hides the employee column and picker, and leaves the URL alone.
 */
const props = defineProps({
    resource: { type: String, required: true },
    employeeId: { type: Number, default: null },
})
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const page = coreHrPage(props.resource)
const endpoint = `/api/hr/core/${page.resource}`
const canManage = computed(() => hasPermission(auth.user, `manage ${page.resource}`))

// On a profile the employee is implied; complaints keep both sides since the employee may be either.
const pageColumns = props.employeeId ? page.columns.filter(c => c.key !== 'employee') : page.columns
const formFields = props.employeeId ? page.fields.filter(f => f.key !== 'employee_id') : page.fields

const columns = computed(() => [
    ...pageColumns.map(c => ({ key: c.key, label: c.label, sortable: false, align: c.align, exportValue: c.value })),
    ...(canManage.value ? [{ key: 'actions', label: 'Actions', sortable: false, align: 'right' }] : []),
])

const statusClass = (status) => page.statusOptions?.find(o => o.value === status)?.tone || page.statusOptions?.[0]?.tone

// ── Lookups (employees, types, departments, branches) ──
const lookups = ref({})
async function loadLookups() {
    try {
        const { data } = await api.get('/api/hr/lookups')
        lookups.value = data
    } catch {
        // Selects fall back to empty options; the list itself still works.
    }
}

const employeeOptions = computed(() => (lookups.value.employees || []).map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))

const SOURCE_LABELS = {
    departments: d => d.name,
    branches: b => b.branch_name_english,
    award_types: t => t.name,
    warning_types: t => t.name,
    termination_types: t => t.name,
    travel_types: t => t.name,
    vehicles: v => (v.is_active === false ? `${vehicleLabel(v)} (inactive)` : vehicleLabel(v)),
}

// The record being edited may point at an employee who is no longer active; keep them selectable.
const editingEmployees = ref([])
function selectOptions(field) {
    if (field.options) return field.options
    if (field.source === 'employees') {
        const options = employeeOptions.value
        const extra = editingEmployees.value.filter(e => !options.some(o => o.value === e.value))
        return [...options, ...extra]
    }
    return (lookups.value[field.source] || []).map(o => ({ value: o.id, label: SOURCE_LABELS[field.source](o) }))
}

// ── List ──
const FILTER_KEYS = ['employee_id', 'status', 'from', 'to', ...(page.extraFilters || []).map(f => f.key)]
const filters = reactive(Object.fromEntries(FILTER_KEYS.map(k => [k, props.employeeId ? '' : (route.query[k] ?? '')])))
if (props.employeeId) filters.employee_id = props.employeeId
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
        toast.error(e.response?.data?.message || `Failed to load ${page.title.toLowerCase()}`)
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
    if (!props.employeeId) router.replace({ query: Object.fromEntries(FILTER_KEYS.filter(k => filters[k]).map(k => [k, filters[k]])) })
    await load()
}

async function resetFilters() {
    for (const k of FILTER_KEYS) filters[k] = ''
    if (props.employeeId) filters.employee_id = props.employeeId
    await applyFilters()
}

async function handlePageChange({ page: p, pageSize: size }) {
    currentPage.value = p
    pageSize.value = size
    await load()
}

// ── Add / edit ──
const modalOpen = ref(false)
const editingId = ref(null)
const form = ref({})
const saving = ref(false)

const emptyForm = () => ({
    ...Object.fromEntries(page.fields.map(f => [f.key, f.default ?? ''])),
    ...(props.employeeId && page.fields.some(f => f.key === 'employee_id') ? { employee_id: props.employeeId } : {}),
    // A complaint added from a profile defaults to this employee as the complainant.
    ...(props.employeeId && page.resource === 'complaints' ? { complaint_from: props.employeeId } : {}),
})

function openCreate() {
    form.value = emptyForm()
    editingId.value = null
    editingEmployees.value = []
    modalOpen.value = true
}

function openEdit(row) {
    const f = emptyForm()
    for (const key of Object.keys(f)) {
        const value = row[key]
        // Dates come back as YYYY-MM-DD (or a full timestamp); <input type="date"> wants YYYY-MM-DD.
        f[key] = typeof value === 'string' && /^\d{4}-\d{2}-\d{2}T/.test(value) ? value.slice(0, 10) : (value ?? f[key])
    }
    form.value = f
    editingId.value = row.id
    editingEmployees.value = [row.employee, row.complainant, row.accused]
        .filter(Boolean)
        .map(e => ({ value: e.id, label: e.staff_id ? `${employeeName(e)} (${e.staff_id})` : employeeName(e) }))
    modalOpen.value = true
}

const payload = () => Object.fromEntries(Object.entries(form.value).map(([k, v]) => [k, v === '' ? null : v]))

async function save() {
    const missing = formFields.find(f => f.required && !String(form.value[f.key] ?? '').trim())
    if (missing) return toast.error(`${missing.label} is required`)
    const invalid = page.validate?.(form.value)
    if (invalid) return toast.error(invalid)

    saving.value = true
    try {
        if (editingId.value) await api.put(`${endpoint}/${editingId.value}`, payload())
        else await api.post(endpoint, payload())
        toast.success(`${page.singular} ${editingId.value ? 'updated' : 'added'}`)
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
        toast.success(`${page.singular} deleted`)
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
