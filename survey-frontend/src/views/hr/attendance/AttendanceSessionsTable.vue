<template>
    <AppTable :columns="columns" :rows="rows" :loading="loading" :show-search="showEmployee" search-placeholder="Search employee…"
        :default-page-size="25" scroll exportable :export-file-name="exportFileName">
        <template #filters><slot name="filters" /></template>
        <template #attendance_date="{ row }">
            <span class="whitespace-nowrap font-medium text-gray-800 dark:text-gray-100">{{ formatDate(row.attendance_date) }}</span>
        </template>
        <template #employee_name="{ row }">
            <p class="font-medium text-gray-800 dark:text-gray-100">{{ row.employee_name }}</p>
            <p class="text-[11px] text-gray-500">{{ [row.staff_id, row.branch].filter(Boolean).join(' · ') }}</p>
        </template>
        <template #status="{ row }">
            <span :class="['whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-medium', statusTone(row.status)]">{{ row.status }}</span>
        </template>
        <template #clock_in="{ row }">
            <AttendancePunch v-if="row.clock_in" :time="row.clock_in" :photo="row.clock_in_photo_url" :lat="row.clock_in_latitude" :lng="row.clock_in_longitude" />
            <span v-else class="text-gray-400">—</span>
        </template>
        <template #clock_out="{ row }">
            <AttendancePunch v-if="row.clock_out" :time="row.clock_out" :photo="row.clock_out_photo_url" :lat="row.clock_out_latitude" :lng="row.clock_out_longitude" />
            <span v-else-if="row.is_open" class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300">Open</span>
            <span v-else class="text-gray-400">—</span>
        </template>
        <template #edited_by="{ row }">
            <span class="text-[11px] text-gray-500">{{ row.edited_by || '—' }}</span>
        </template>
        <template #actions="{ row }"><slot name="actions" :row="row" /></template>
        <template v-for="key in DURATION_KEYS" :key="key" #[key]="{ row }">
            <span class="block text-right tabular-nums">{{ key === 'total_work' && row.is_open ? '—' : dur(row[key]) }}</span>
        </template>
    </AppTable>
</template>

<script setup>
import { computed } from 'vue'
import AppTable from '@/components/ui/AppTable.vue'
import { formatDate } from '@/views/hr/leaves/leaveFormat'
import AttendancePunch from './AttendancePunch.vue'

// One row per check-in session. Used by My Attendance (own rows) and the
// daily report (all employees, with employee and status columns) and Update Attendance (with actions).
const props = defineProps({
    rows: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    showEmployee: { type: Boolean, default: false },
    exportFileName: { type: String, default: 'attendance' },
    // Adds "Edited By" and an actions column (rendered by the #actions slot).
    withActions: { type: Boolean, default: false },
})

const DURATION_KEYS = ['time_late', 'early_leaving', 'overtime', 'total_work']
const dur = (v) => (!v || v === '00:00' ? '—' : v)

const columns = computed(() => [
    props.showEmployee
        ? { key: 'employee_name', label: 'Employee', width: '200px', exportValue: r => r.employee_name }
        : { key: 'attendance_date', label: 'Date', width: '110px' },
    ...(props.showEmployee ? [
        { key: 'department', label: 'Department', width: '140px' },
        { key: 'status', label: 'Status', width: '90px' },
    ] : []),
    { key: 'clock_in', label: 'Check In', width: '120px', numeric: false },
    { key: 'clock_out', label: 'Check Out', width: '120px', numeric: false },
    { key: 'time_late', label: 'Late', width: '70px', align: 'right', numeric: false },
    { key: 'early_leaving', label: 'Early Leave', width: '90px', align: 'right', numeric: false },
    { key: 'overtime', label: 'Overtime', width: '80px', align: 'right', numeric: false },
    { key: 'total_work', label: 'Worked', width: '80px', align: 'right', numeric: false },
    ...(props.withActions ? [
        { key: 'edited_by', label: 'Edited By', width: '110px' },
        { key: 'actions', label: '', width: '80px', sortable: false, export: false },
    ] : []),
])

const statusTone = (status) => ({
    Present: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    Absent: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
    'On Leave': 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
    Holiday: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300',
}[status] || 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300')
</script>
