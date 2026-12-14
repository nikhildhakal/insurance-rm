<template>
    <AppLayout>
        <AppCard title="Employees" subtitle="Search, filter and manage employee records." buttons>
            <template #buttons>
                <AppButton v-if="canManage" variant="primary" size="sm" @click="router.push('/hr/employees/create')">
                    Add Employee
                </AppButton>
            </template>

            <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-48"><AppSelect v-model="filters.hr_department_id" label="Department" :options="departmentOptions" search-placeholder="All Departments" clearable /></div>
                    <div class="w-full sm:w-48"><AppSelect v-model="filters.designation_id" label="Designation" :options="designationOptions" search-placeholder="All Designations" clearable /></div>
                    <div class="w-full sm:w-48"><AppSelect v-model="filters.branch_id" label="Branch" :options="branchOptions" search-placeholder="All Branches" clearable /></div>
                    <div class="w-full sm:w-40"><AppSelect v-model="filters.employee_status_id" label="Employee Status" :options="statusOptions" search-placeholder="All Statuses" clearable /></div>
                    <div class="w-full sm:w-32"><AppSelect v-model="filters.is_active" label="Active" :options="activeOptions" :sort-options="false" search-placeholder="All" clearable /></div>
                    <div class="ml-auto flex flex-wrap items-center gap-3">
                        <div class="flex gap-2">
                            <AppButton variant="primary" size="sm" :loading="loading" @click="applyFilters">Filter</AppButton>
                            <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ filterSummary }}</p>
                    </div>
                </div>
            </div>

            <AppTable ref="tableRef" :columns="columns" :rows="rows" :loading="loading"
                :show-search="true" :search-button="true" search-placeholder="Name, staff ID, email or phone"
                :paginate="true" :server-side="true" :total-rows="total" :default-page-size="pageSize"
                sort-field="name" sort-direction="asc"
                :sticky-header="true" max-height="calc(100vh - 14rem)"
                exportable export-file-name="employees" :export-fetcher="fetchAllEmployees"
                @search="handleSearch" @page-change="handlePageChange" @sort-change="handleSortChange">
                <template #staff_id="{ row }">
                    <span class="font-mono text-xs text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ row.staff_id || '—' }}</span>
                </template>
                <template #name="{ row }">
                    <router-link :to="`/hr/employees/${row.id}/profile`" class="text-sm font-medium text-gray-900 hover:text-indigo-600 hover:underline dark:text-gray-100 dark:hover:text-indigo-400 whitespace-nowrap">{{ row.name || '—' }}</router-link>
                </template>
                <template #email="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ row.email || '—' }}</span>
                </template>
                <template #contact_no="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ row.contact_no || '—' }}</span>
                </template>
                <template #department="{ row }">
                    <span v-if="row.department" class="inline-flex rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700 dark:bg-sky-900/30 dark:text-sky-400">
                        {{ row.department }}
                    </span>
                    <span v-else class="text-sm text-gray-400">—</span>
                </template>
                <template #designation="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ row.designation || '—' }}</span>
                </template>
                <template #branch="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ row.branch || '—' }}</span>
                </template>
                <template #joining_date="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ formatDate(row.joining_date) }}</span>
                </template>
                <template #status="{ row }">
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ row.status || '—' }}</span>
                </template>
                <template #is_active="{ row }">
                    <span :class="['inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium', row.is_active
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                        : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300']">
                        {{ row.is_active ? 'Active' : 'Inactive' }}
                    </span>
                </template>
                <template #actions="{ row }">
                    <div class="flex justify-end">
                        <AppButton variant="primary" size="sm" @click="router.push(`/hr/employees/${row.id}/profile`)">{{ canManage ? 'Edit' : 'View' }}</AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const canManage = computed(() => hasPermission(auth.user, 'manage employees'))

const FILTER_KEYS = ['hr_department_id', 'designation_id', 'branch_id', 'employee_status_id']
const activeOptions = [
    { value: '1', label: 'Active' },
    { value: '0', label: 'Inactive' },
]

// dd/mm/yyyy, matching the policy list.
const formatDate = (value) => {
    const m = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})/)
    return m ? `${m[3]}/${m[2]}/${m[1]}` : '—'
}

const columns = [
    { key: 'staff_id', label: 'Staff ID', sortable: true },
    { key: 'name', label: 'Name', sortable: true, size: 'medium' },
    { key: 'email', label: 'Email', sortable: false, size: 'medium' },
    { key: 'contact_no', label: 'Contact No.', sortable: false },
    { key: 'department', label: 'Department', sortable: false, size: 'medium' },
    { key: 'designation', label: 'Designation', sortable: false, size: 'medium' },
    { key: 'branch', label: 'Branch', sortable: false, size: 'medium' },
    { key: 'joining_date', label: 'Joining Date', sortable: true, exportValue: r => (r.joining_date ? formatDate(r.joining_date) : '') },
    { key: 'status', label: 'Employee Status', sortable: false },
    { key: 'is_active', label: 'Active', sortable: false, exportValue: r => (r.is_active ? 'Active' : 'Inactive') },
    { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
// Table column key -> API sort_by.
const SORT_MAP = { name: 'first_name', staff_id: 'staff_id', joining_date: 'joining_date' }

// Filters live in the URL so returning from the edit page restores them.
const toNumber = (v) => (v === undefined || v === '' ? '' : Number(v))
const filters = reactive({
    ...Object.fromEntries(FILTER_KEYS.map(k => [k, toNumber(route.query[k])])),
    is_active: route.query.is_active ?? '',
})
const searchQuery = ref('')
const currentPage = ref(1)
const pageSize = ref(20)
const sort = ref({ by: 'first_name', direction: 'asc' })

const rows = ref([])
const total = ref(0)
const loading = ref(false)
const tableRef = ref(null)
const lookups = ref({ departments: [], designations: [], branches: [], employee_statuses: [] })

const departmentOptions = computed(() => lookups.value.departments.map(d => ({ value: d.id, label: d.name })))
const designationOptions = computed(() => lookups.value.designations
    .filter(d => !filters.hr_department_id || String(d.hr_department_id) === String(filters.hr_department_id))
    .map(d => ({ value: d.id, label: d.name })))
const branchOptions = computed(() => lookups.value.branches.map(b => ({ value: b.id, label: b.branch_name_english })))
const statusOptions = computed(() => lookups.value.employee_statuses.map(s => ({ value: s.id, label: s.title })))

const filterSummary = computed(() => {
    const labelOf = (options, value) => options.find(o => value !== '' && value != null && String(o.value) === String(value))?.label
    const parts = [
        labelOf(departmentOptions.value, filters.hr_department_id),
        labelOf(designationOptions.value, filters.designation_id),
        labelOf(branchOptions.value, filters.branch_id),
        labelOf(statusOptions.value, filters.employee_status_id),
        labelOf(activeOptions, filters.is_active),
    ].filter(Boolean)
    return `Showing ${total.value} employee${total.value === 1 ? '' : 's'}${parts.length ? ` · ${parts.join(', ')}` : ''}.`
})

const buildParams = () => {
    const params = { search: searchQuery.value || undefined, is_active: filters.is_active || undefined }
    for (const k of FILTER_KEYS) params[k] = filters[k] || undefined
    return { ...params, sort_by: sort.value.by, sort_direction: sort.value.direction }
}

async function loadEmployees() {
    loading.value = true
    try {
        const { data } = await api.get('/api/hr/employees', {
            params: { ...buildParams(), page: currentPage.value, per_page: pageSize.value },
        })
        rows.value = data.data
        total.value = data.total
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load employees')
    } finally {
        loading.value = false
    }
}

// Every page for the current search, filters and sort (the API caps per_page at 100).
async function fetchAllEmployees() {
    try {
        const all = []
        let page = 1
        let lastPage = 1
        do {
            const { data } = await api.get('/api/hr/employees', { params: { ...buildParams(), per_page: 100, page } })
            all.push(...data.data)
            lastPage = data.last_page ?? 1
            page += 1
        } while (page <= lastPage)
        return all
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to export employees')
        throw e
    }
}

function syncUrl() {
    const query = Object.fromEntries(
        [...FILTER_KEYS, 'is_active'].filter(k => filters[k] !== '' && filters[k] != null).map(k => [k, filters[k]]),
    )
    router.replace({ query })
}

async function applyFilters() {
    currentPage.value = 1
    tableRef.value?.resetPagination()
    syncUrl()
    await loadEmployees()
}

// Set while Reset clears several filters, so the watcher doesn't reload once per filter.
let resetting = false

async function resetFilters() {
    resetting = true
    for (const k of FILTER_KEYS) filters[k] = ''
    filters.is_active = ''
    searchQuery.value = ''
    tableRef.value?.clearSearch?.()
    await nextTick()
    resetting = false
    await applyFilters()
}

async function handleSearch(query) {
    searchQuery.value = query
    currentPage.value = 1
    await loadEmployees()
}

async function handlePageChange({ page, pageSize: nextPageSize }) {
    currentPage.value = page
    pageSize.value = nextPageSize
    await loadEmployees()
}

async function handleSortChange({ sortBy, sortDirection }) {
    sort.value = sortBy && sortDirection
        ? { by: SORT_MAP[sortBy] || 'first_name', direction: sortDirection }
        : { by: 'first_name', direction: 'asc' }
    currentPage.value = 1
    await loadEmployees()
}

// Dropdown filters apply immediately; a designation from another department no longer applies.
watch(() => filters.hr_department_id, () => {
    if (filters.designation_id && !designationOptions.value.some(o => String(o.value) === String(filters.designation_id))) filters.designation_id = ''
})
watch(() => [...FILTER_KEYS.map(k => filters[k]), filters.is_active], () => {
    if (!resetting) applyFilters()
})

onMounted(async () => {
    loadEmployees()
    try {
        const { data } = await api.get('/api/hr/lookups')
        lookups.value = data
    } catch {
        // Filters stay empty; the list still loads.
    }
})
</script>
