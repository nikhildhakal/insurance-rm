<template>
    <AppCard :title="awaiting ? 'Awaiting My Approval' : 'Leave Requests'"
        :subtitle="awaiting ? 'Pending leave you decide as the employee\'s incharge or approver.' : 'Approve, reject or cancel employee leave.'" buttons>
        <template #buttons>
            <AppButton v-if="canManage" variant="primary" size="sm" @click="formOpen = true">New Leave</AppButton>
        </template>

        <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
            <div class="flex flex-wrap items-end gap-3">
                <div v-if="!awaiting" class="w-full sm:w-36"><AppSelect v-model="filters.status" label="Status" :options="STATUS_OPTIONS" :sort-options="false" search-placeholder="All" clearable /></div>
                <div v-if="!employeeId && employeeOptions.length" class="w-full sm:w-52"><AppSelect v-model="filters.employee_id" label="Employee" :options="employeeOptions" search-placeholder="All Employees" clearable /></div>
                <div class="w-full sm:w-44"><AppSelect v-model="filters.leave_type_id" label="Leave Type" :options="leaveTypeOptions" search-placeholder="All Types" clearable /></div>
                <div class="w-full sm:w-32"><AppSelect v-model="filters.fiscal_year_id" label="Fiscal Year" :options="fiscalYearOptions" :sort-options="false" search-placeholder="All" clearable /></div>
                <div class="w-36 shrink-0"><AppInput v-model="filters.from" type="date" label="From" /></div>
                <div class="w-36 shrink-0"><AppInput v-model="filters.to" type="date" label="To" /></div>
                <div class="ml-auto flex flex-wrap items-center gap-3">
                    <div class="flex gap-2">
                        <AppButton variant="primary" size="sm" :loading="loading" @click="applyFilters">Filter</AppButton>
                        <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Showing {{ total }} leave request{{ total === 1 ? '' : 's' }}.</p>
                </div>
            </div>
        </div>

        <AppTable ref="tableRef" :columns="columns" :rows="rows" :loading="loading" :show-search="false"
            :paginate="true" :server-side="true" :total-rows="total" :default-page-size="pageSize"
            :sort-field="null" :sticky-header="true" max-height="calc(100vh - 16rem)"
            exportable export-file-name="leave-requests" :export-fetcher="fetchAll"
            @page-change="handlePageChange">
            <template #employee_name="{ row }">
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ row.employee_name || '—' }}</p>
                <p v-if="row.staff_id" class="font-mono text-[11px] text-gray-500">{{ row.staff_id }}</p>
            </template>
            <template #leave_type="{ row }">
                <span class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ row.leave_type || '—' }}</span>
            </template>
            <template #period="{ row }">
                <span class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ formatPeriod(row) }}</span>
                <p v-if="row.leave_reason" class="text-[11px] text-gray-500 max-w-xs truncate" :title="row.leave_reason">{{ row.leave_reason }}</p>
            </template>
            <template #total_days="{ row }">
                <span class="text-sm tabular-nums">{{ formatDays(row.total_days) }}</span>
            </template>
            <template #status="{ row }">
                <span :class="['inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium', statusClass(row.status)]">{{ statusLabel(row.status) }}</span>
            </template>
            <template #approver="{ row }">
                <template v-if="row.status === 'pending'">
                    <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ row.approver?.name || 'HR' }}</p>
                    <p v-if="row.approver" class="text-[11px] text-gray-500 whitespace-nowrap">{{ row.approver.via }}</p>
                </template>
                <span v-else class="text-gray-400">—</span>
            </template>
            <template #history="{ row }">
                <p class="text-xs text-gray-600 dark:text-gray-400 min-w-48">
                    Requested by {{ row.requested_by || '—' }} · {{ formatDateTime(row.created_at) }}
                </p>
                <p v-if="row.decided_by" class="text-xs text-gray-600 dark:text-gray-400 min-w-48">
                    {{ statusLabel(row.status) }} by {{ row.decided_by }} · {{ formatDateTime(row.decided_at) }}
                </p>
                <p v-if="row.remarks" class="text-[11px] text-gray-500 max-w-xs truncate" :title="row.remarks">“{{ row.remarks }}”</p>
            </template>
            <template #actions="{ row }">
                <div class="flex gap-1.5">
                    <AppButton v-if="row.can?.approve" variant="success" size="sm" @click="openDecision(row, 'approve')">Approve</AppButton>
                    <AppButton v-if="row.can?.reject" variant="danger" size="sm" @click="openDecision(row, 'reject')">Reject</AppButton>
                    <AppButton v-if="row.can?.cancel" variant="secondary" size="sm" @click="openDecision(row, 'cancel')">Cancel</AppButton>
                </div>
            </template>
        </AppTable>

        <AppTeleport v-model="decisionOpen" :title="DECISIONS[decision.mode]?.title" size="sm">
            <div v-if="decision.leave" class="space-y-3">
                <dl class="grid grid-cols-[7rem_1fr] gap-y-1 text-sm">
                    <dt class="text-gray-500">Employee</dt><dd class="font-medium">{{ decision.leave.employee_name }}</dd>
                    <dt class="text-gray-500">Leave type</dt><dd>{{ decision.leave.leave_type }}</dd>
                    <dt class="text-gray-500">Period</dt><dd>{{ formatPeriod(decision.leave) }}</dd>
                    <dt class="text-gray-500">Days</dt><dd>{{ formatDays(decision.leave.total_days) }}</dd>
                    <template v-if="decision.leave.leave_reason">
                        <dt class="text-gray-500">Reason</dt><dd class="whitespace-pre-line">{{ decision.leave.leave_reason }}</dd>
                    </template>
                </dl>
                <p v-if="decision.mode === 'cancel' && decision.leave.status === 'approved'" class="text-xs text-amber-700 dark:text-amber-400">
                    This leave is approved; cancelling returns {{ formatDays(decision.leave.total_days) }} day(s) to the employee's balance.
                </p>
                <div>
                    <label for="leave-decision-remarks" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Remarks <span v-if="decision.mode === 'reject'" class="text-red-500">*</span>
                    </label>
                    <textarea id="leave-decision-remarks" v-model="decision.remarks" rows="3" maxlength="255"
                        :placeholder="decision.mode === 'reject' ? 'Why is this leave being rejected?' : 'Optional'"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 dark:border-gray-700 dark:bg-gray-800" />
                </div>
            </div>
            <template #footer>
                <AppButton variant="ghost" @click="decisionOpen = false">Close</AppButton>
                <AppButton :variant="DECISIONS[decision.mode]?.variant" :loading="deciding"
                    :disabled="decision.mode === 'reject' && !decision.remarks.trim()" @click="submitDecision">
                    {{ DECISIONS[decision.mode]?.button }}
                </AppButton>
            </template>
        </AppTeleport>

        <LeaveRequestForm v-model="formOpen" :lookups="lookups" :leave-types="leaveTypes" :employee-id="employeeId" @saved="applyFilters" />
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
import LeaveRequestForm from '@/views/hr/leaves/LeaveRequestForm.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'
import { STATUS_OPTIONS, formatDate, formatDays, formatPeriod, statusClass, statusLabel } from '@/views/hr/leaves/leaveFormat'

// With `employeeId` (the employee profile) only that employee's leave is listed and the URL is left alone.
const props = defineProps({
    lookups: { type: Object, required: true },
    leaveTypes: { type: Array, required: true },
    employeeId: { type: Number, default: null },
    // Only pending leave the signed-in user decides (?awaiting=me).
    awaiting: { type: Boolean, default: false },
})

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const canManage = computed(() => hasPermission(auth.user, 'manage leaves'))

const DECISIONS = {
    approve: { title: 'Approve Leave', button: 'Approve', variant: 'success', done: 'Leave approved' },
    reject: { title: 'Reject Leave', button: 'Reject', variant: 'danger', done: 'Leave rejected' },
    cancel: { title: 'Cancel Leave', button: 'Cancel Leave', variant: 'danger', done: 'Leave cancelled' },
}

const formatDateTime = (value) => (value ? `${formatDate(value)} ${String(value).slice(11, 16)}` : '')

const historyText = (r) => [
    `Requested by ${r.requested_by || '—'} ${formatDateTime(r.created_at)}`,
    r.decided_by ? `${statusLabel(r.status)} by ${r.decided_by} ${formatDateTime(r.decided_at)}` : null,
    r.remarks ? `Remarks: ${r.remarks}` : null,
].filter(Boolean).join('; ')

const allColumns = [
    { key: 'employee_name', label: 'Employee', sortable: false, size: 'medium', exportValue: r => [r.employee_name, r.staff_id].filter(Boolean).join(' · ') },
    { key: 'leave_type', label: 'Leave Type', sortable: false },
    { key: 'period', label: 'Period', sortable: false, size: 'medium', exportValue: r => formatPeriod(r) },
    { key: 'total_days', label: 'Days', sortable: false, exportValue: r => formatDays(r.total_days) },
    { key: 'status', label: 'Status', sortable: false, exportValue: r => statusLabel(r.status) },
    { key: 'approver', label: 'Approver', sortable: false, exportValue: r => (r.status === 'pending' ? (r.approver ? `${r.approver.name} (${r.approver.via})` : 'HR') : '') },
    { key: 'actions', label: 'Actions', sortable: false },
    { key: 'history', label: 'History', sortable: false, size: 'medium', exportValue: historyText },
]
const columns = props.employeeId ? allColumns.filter(c => c.key !== 'employee_name') : allColumns

const FILTER_KEYS = ['status', 'employee_id', 'leave_type_id', 'fiscal_year_id', 'from', 'to']
// Filters live in the URL (alongside ?tab=requests) so a refresh keeps them.
const filters = reactive(Object.fromEntries(FILTER_KEYS.map(k => [k, props.employeeId ? '' : (route.query[k] ?? '')])))
if (props.employeeId) filters.employee_id = props.employeeId

const rows = ref([])
const total = ref(0)
const loading = ref(false)
const currentPage = ref(1)
const pageSize = ref(20)
const tableRef = ref(null)

const employeeOptions = computed(() => (props.lookups.employees || []).map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))
const leaveTypeOptions = computed(() => props.leaveTypes.map(t => ({ value: t.id, label: t.is_active ? t.name : `${t.name} (inactive)` })))
const fiscalYearOptions = computed(() => (props.lookups.fiscal_years || []).map(fy => ({ value: fy.id, label: fy.fiscal_year })))

const buildParams = () => ({
    ...Object.fromEntries(FILTER_KEYS.map(k => [k, filters[k] || undefined])),
    awaiting: props.awaiting ? 'me' : undefined,
})

async function load() {
    loading.value = true
    try {
        const { data } = await api.get('/api/hr/leaves', { params: { ...buildParams(), page: currentPage.value, per_page: pageSize.value } })
        rows.value = data.data
        total.value = data.total
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load leave requests')
    } finally {
        loading.value = false
    }
}

// Every page for the current filters (the API returns at most 100 rows per page).
async function fetchAll() {
    const all = []
    let page = 1
    let lastPage
    try {
        do {
            const { data } = await api.get('/api/hr/leaves', { params: { ...buildParams(), per_page: 100, page } })
            all.push(...data.data)
            lastPage = data.last_page ?? 1
            page += 1
        } while (page <= lastPage)
        return all
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to export leave requests')
        throw e
    }
}

async function applyFilters() {
    currentPage.value = 1
    tableRef.value?.resetPagination()
    if (!props.employeeId) router.replace({ query: { tab: props.awaiting ? 'awaiting' : 'requests', ...Object.fromEntries(FILTER_KEYS.filter(k => filters[k]).map(k => [k, filters[k]])) } })
    await load()
}

async function resetFilters() {
    for (const k of FILTER_KEYS) filters[k] = ''
    if (props.employeeId) filters.employee_id = props.employeeId
    await applyFilters()
}

async function handlePageChange({ page, pageSize: size }) {
    currentPage.value = page
    pageSize.value = size
    await load()
}

const formOpen = ref(false)
const decisionOpen = ref(false)
const deciding = ref(false)
const decision = reactive({ mode: 'approve', leave: null, remarks: '' })

function openDecision(leave, mode) {
    Object.assign(decision, { mode, leave, remarks: '' })
    decisionOpen.value = true
}

async function submitDecision() {
    deciding.value = true
    try {
        await api.post(`/api/hr/leaves/${decision.leave.id}/${decision.mode}`, { remarks: decision.remarks.trim() || null })
        toast.success(DECISIONS[decision.mode].done)
        decisionOpen.value = false
        await load()
    } catch (e) {
        const errors = e.response?.data?.errors
        toast.error(errors ? Object.values(errors)[0][0] : (e.response?.data?.message || 'Action failed'))
    } finally {
        deciding.value = false
    }
}

onMounted(load)
</script>
