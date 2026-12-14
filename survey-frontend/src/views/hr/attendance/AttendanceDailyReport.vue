<template>
    <AppLayout>
        <div v-if="error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-300">
            {{ error }}
        </div>

        <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <KpiCard label="Employees" :value="summary.employees" :icon="Users" tone="indigo" />
            <KpiCard label="Present" :value="summary.present" :icon="UserCheck" tone="emerald" />
            <KpiCard label="Absent" :value="summary.absent" :icon="UserX" tone="red" />
            <KpiCard label="On Leave" :value="summary.on_leave" :icon="CalendarDays" tone="amber" />
            <KpiCard label="Late" :value="summary.late" :icon="AlarmClock" tone="amber" />
            <KpiCard label="Checked In Now" :value="summary.checked_in_now" :icon="Clock" tone="sky" />
        </div>

        <AppCard title="Daily Attendance" :subtitle="date ? formatDate(date) : ''">
            <AttendanceReportFilters v-model="filters" :lookups="lookups" class="mb-3">
                <div class="w-full sm:w-40">
                    <AppInput v-model="date" type="date" label="Date" :max="lookups.today" />
                </div>
            </AttendanceReportFilters>
            <AttendanceSessionsTable :rows="rows" :loading="loading" show-employee :export-file-name="`daily-attendance-${date}`" />
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { nextTick, onMounted, ref, watch } from 'vue'
import { AlarmClock, CalendarDays, Clock, UserCheck, UserX, Users } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import KpiCard from '@/components/ui/KpiCard.vue'
import api from '@/lib/axios'
import { formatDate } from '@/views/hr/leaves/leaveFormat'
import AttendanceReportFilters from './AttendanceReportFilters.vue'
import AttendanceSessionsTable from './AttendanceSessionsTable.vue'
import { useAttendanceLookups } from './useAttendanceLookups'

const { lookups, loadLookups } = useAttendanceLookups()
const date = ref('')
const filters = ref({ branch_id: null, hr_department_id: null, employee_id: null })
const rows = ref([])
const summary = ref({ employees: 0, present: 0, absent: 0, on_leave: 0, late: 0, checked_in_now: 0 })
const loading = ref(true)
const error = ref('')
// True while load() writes back the server's date, so the watcher doesn't reload.
let applyingServerDate = false

async function load() {
    loading.value = true
    error.value = ''
    try {
        const { data } = await api.get('/api/hr/attendance/daily', { params: { date: date.value || undefined, ...filters.value } })
        rows.value = data.rows
        summary.value = data.summary
        applyingServerDate = true
        date.value = data.date
        await nextTick()
        applyingServerDate = false
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load attendance'
    } finally {
        loading.value = false
    }
}

watch([date, filters], () => { if (!applyingServerDate && date.value) load() }, { deep: true })

onMounted(async () => {
    await loadLookups()
    if (lookups.value.today) date.value = lookups.value.today // triggers the first load
    else load() // the server defaults to today
})
</script>
