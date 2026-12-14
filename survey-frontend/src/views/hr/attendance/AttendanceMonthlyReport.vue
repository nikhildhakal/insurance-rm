<template>
    <AppLayout>
        <div v-if="error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-300">
            {{ error }}
        </div>

        <AppCard title="Monthly Attendance" :subtitle="monthLabel">
            <AttendanceReportFilters v-model="filters" :lookups="lookups" class="mb-3">
                <label class="block w-full sm:w-40">
                    <span class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Month</span>
                    <input v-model="month" type="month" :max="maxMonth"
                        class="h-[34px] w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </label>
            </AttendanceReportFilters>

            <div class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-gray-600 dark:text-gray-400">
                <span v-for="(label, code) in LEGEND" :key="code" class="inline-flex items-center gap-1">
                    <span :class="['inline-flex h-4 w-4 items-center justify-center rounded text-[10px] font-semibold', codeTone(code)]">{{ code }}</span>
                    {{ label }}
                </span>
            </div>

            <AppTable :columns="columns" :rows="tableRows" :loading="loading" scroll search-placeholder="Search employee…"
                :default-page-size="25" exportable :export-file-name="`monthly-attendance-${month}`">
                <template #employee_name="{ row }">
                    <p class="whitespace-nowrap font-medium text-gray-800 dark:text-gray-100">{{ row.employee_name }}</p>
                    <p class="whitespace-nowrap text-[11px] text-gray-500">{{ [row.staff_id, row.branch].filter(Boolean).join(' · ') }}</p>
                </template>
                <template v-for="d in days" :key="d.day" #[`header-d${d.day}`]>
                    <div :class="['text-center leading-tight', d.weekday === 'Sat' ? 'text-red-500' : '']">
                        <div>{{ d.day }}</div>
                        <div class="text-[10px] font-normal normal-case">{{ d.weekday }}</div>
                    </div>
                </template>
                <template v-for="d in days" :key="`c${d.day}`" #[`d${d.day}`]="{ value }">
                    <span v-if="value" :class="['mx-auto flex h-5 w-5 items-center justify-center rounded text-[11px] font-semibold', codeTone(value)]">{{ value }}</span>
                </template>
            </AppTable>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import api from '@/lib/axios'
import AttendanceReportFilters from './AttendanceReportFilters.vue'
import { useAttendanceLookups } from './useAttendanceLookups'

const LEGEND = { P: 'Present', A: 'Absent', L: 'Leave', H: 'Holiday', O: 'Off Day', '-': 'Not employed' }
const TONES = {
    P: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    A: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
    L: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
    H: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300',
    O: 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
}
const codeTone = (code) => TONES[code] || 'text-gray-400'

const { lookups, loadLookups } = useAttendanceLookups()
const now = new Date()
const maxMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
const month = ref(maxMonth)
const filters = ref({ branch_id: null, hr_department_id: null, employee_id: null })
const days = ref([])
const rows = ref([])
const loading = ref(true)
const error = ref('')

const monthLabel = computed(() => (month.value
    ? new Date(`${month.value}-01T00:00:00`).toLocaleDateString('en-US', { month: 'long', year: 'numeric' }) : ''))

const columns = computed(() => [
    { key: 'employee_name', label: 'Employee', width: '190px' },
    ...days.value.map(d => ({
        key: `d${d.day}`, label: `${d.day} ${d.weekday}`, width: '38px', align: 'center', sortable: false, numeric: false,
    })),
    { key: 'worked_days', label: 'Worked Days', width: '70px', align: 'right' },
    { key: 'absent_days', label: 'Absent', width: '60px', align: 'right' },
    { key: 'leave_days', label: 'Leave', width: '60px', align: 'right' },
    { key: 'total_worked_hours', label: 'Worked Hours', width: '80px', align: 'right', numeric: false },
])

// Flatten the per-day codes into d01…d31 so AppTable can render (and export) them as columns.
const tableRows = computed(() => rows.value.map(r => ({
    ...r,
    ...Object.fromEntries(Object.entries(r.days).map(([day, code]) => [`d${day}`, code])),
})))

async function load() {
    if (!month.value) return
    loading.value = true
    error.value = ''
    try {
        const { data } = await api.get('/api/hr/attendance/monthly', { params: { month: month.value, ...filters.value } })
        days.value = data.days
        rows.value = data.rows
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load attendance'
    } finally {
        loading.value = false
    }
}

watch([month, filters], load, { deep: true })

onMounted(() => {
    loadLookups()
    load()
})
</script>
