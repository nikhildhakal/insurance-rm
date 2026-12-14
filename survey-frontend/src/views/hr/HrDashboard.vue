<template>
    <AppLayout>
        <div v-if="error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-300">
            {{ error }}
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <KpiCard v-for="card in cards" :key="card.label" :label="card.label" :value="loading ? '…' : card.value"
                :icon="card.icon" :tone="card.tone" :subtext="card.subtext" :second-subtext="card.secondSubtext"
                :to="card.can ? card.to : null" :link-text="card.linkText" />
        </div>

        <div class="grid grid-cols-1 gap-4 mt-4 lg:grid-cols-3">
            <AppCard v-for="group in breakdowns" :key="group.title" :title="group.title" :subtitle="group.subtitle">
                <div v-if="loading" class="py-6 text-center text-sm text-gray-500">Loading…</div>
                <div v-else-if="!group.rows.length" class="py-6 text-center text-sm text-gray-500">No employees yet</div>
                <ul v-else class="space-y-2.5">
                    <li v-for="row in group.rows" :key="row.label">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="truncate text-gray-700 dark:text-gray-300">{{ row.label }}</span>
                            <span class="font-semibold tabular-nums">{{ row.total }}</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <div class="h-full rounded-full bg-indigo-500 dark:bg-indigo-400"
                                :style="{ width: barWidth(row.total) }" />
                        </div>
                    </li>
                </ul>
            </AppCard>
        </div>

        <div class="grid grid-cols-1 gap-4 mt-4 lg:grid-cols-2">
            <AppCard v-for="list in lists" :key="list.title" :title="list.title" :subtitle="list.subtitle">
                <div v-if="loading" class="py-6 text-center text-sm text-gray-500">Loading…</div>
                <div v-else-if="!list.rows.length" class="py-6 text-center text-sm text-gray-500">{{ list.empty }}</div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="text-left text-gray-500 border-b border-gray-200 dark:border-gray-800">
                                <th class="py-2 pr-3 font-medium">Name</th>
                                <th class="py-2 pr-3 font-medium">Department</th>
                                <th class="py-2 pr-3 font-medium">Branch</th>
                                <th class="py-2 font-medium text-right">{{ list.dateLabel }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="e in list.rows" :key="e.id" class="border-b border-gray-100 dark:border-gray-800 last:border-0">
                                <td class="py-2 pr-3">
                                    <p class="font-medium text-gray-800 dark:text-gray-100 whitespace-nowrap">{{ e.name || '—' }}</p>
                                    <p class="text-[11px] text-gray-500">{{ e.designation || e.staff_id || '' }}</p>
                                </td>
                                <td class="py-2 pr-3">{{ e.department || '—' }}</td>
                                <td class="py-2 pr-3">{{ e.branch || '—' }}</td>
                                <td class="py-2 text-right tabular-nums whitespace-nowrap">{{ e[list.dateKey] || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Users, UserCheck, CalendarOff, CalendarClock, Plane, Building2, Landmark, Car } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import KpiCard from '@/components/ui/KpiCard.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'

const loading = ref(true)
const error = ref('')
const data = ref({
    kpis: {
        total_employees: 0, active_employees: 0, inactive_employees: 0, joined_this_month: 0, departments: 0, designations: 0,
        present_today: 0, on_leave_today: 0, pending_leaves: 0, pending_travels: 0,
        branches: 0, branches_with_employees: 0, vehicles: 0, logbook_entries_this_month: 0,
    },
    by_department: [],
    by_branch: [],
    by_gender: [],
    recent_joiners: [],
    upcoming_exits: [],
})

const kpis = computed(() => data.value.kpis)

const auth = useAuthStore()
const can = (...permissions) => hasPermission(auth.user, permissions)
const plural = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`

// Top row: each card links to the page behind its number when the user can open it.
const cards = computed(() => {
    const k = kpis.value
    return [
        {
            label: 'Employees', value: k.total_employees, icon: Users, tone: 'indigo',
            subtext: `${k.active_employees} active · ${k.inactive_employees} inactive`,
            secondSubtext: `${k.joined_this_month} joined this month`,
            to: '/hr/employees', can: can('view employees'), linkText: 'View employees',
        },
        {
            label: 'Present Today', value: k.present_today, icon: UserCheck, tone: 'emerald',
            subtext: k.active_employees ? `${Math.round((k.present_today / k.active_employees) * 100)}% of active employees` : 'No active employees',
            to: '/hr/attendance/daily', can: can('view attendances'), linkText: 'Daily attendance',
        },
        {
            label: 'On Leave Today', value: k.on_leave_today, icon: CalendarOff, tone: 'sky',
            subtext: 'Approved leave covering today',
            to: { path: '/hr/leaves', query: { tab: 'requests', status: 'approved' } }, can: can('view leaves'), linkText: 'Leave requests',
        },
        {
            label: 'Pending Leaves', value: k.pending_leaves, icon: CalendarClock, tone: k.pending_leaves ? 'red' : 'amber',
            subtext: k.pending_leaves ? 'Awaiting approval' : 'Nothing to approve',
            to: { path: '/hr/leaves', query: { tab: 'requests', status: 'pending' } }, can: can('view leaves'), linkText: 'Review leaves',
        },
        {
            label: 'Pending Travels', value: k.pending_travels, icon: Plane, tone: k.pending_travels ? 'red' : 'amber',
            subtext: k.pending_travels ? 'Awaiting approval' : 'Nothing to approve',
            to: { path: '/hr/core/travels', query: { status: 'pending' } }, can: can('view travels', 'manage travels'), linkText: 'Review travels',
        },
        {
            label: 'Departments', value: k.departments, icon: Building2, tone: 'amber',
            subtext: plural(k.designations, 'designation'),
            to: { path: '/hr/settings', query: { tab: 'departments' } }, can: can('manage hr settings'), linkText: 'Manage departments',
        },
        {
            label: 'Branches', value: k.branches, icon: Landmark, tone: 'indigo',
            subtext: `${k.branches_with_employees} with employees`,
            to: '/underwriting/branches', can: can('view policy'), linkText: 'Manage branches',
        },
        {
            label: 'Vehicles', value: k.vehicles, icon: Car, tone: 'emerald',
            subtext: `${k.logbook_entries_this_month} log ${k.logbook_entries_this_month === 1 ? 'entry' : 'entries'} this month`,
            to: '/hr/logbook', can: can('view logbooks', 'manage logbooks'), linkText: 'Vehicle logbook',
        },
    ]
})

const breakdowns = computed(() => [
    { title: 'By Department', subtitle: 'Headcount per HR department', rows: data.value.by_department },
    { title: 'By Branch', subtitle: 'Headcount per branch', rows: data.value.by_branch },
    { title: 'By Gender', subtitle: 'Workforce composition', rows: data.value.by_gender },
])

const lists = computed(() => [
    { title: 'Recent Joiners', subtitle: 'Latest five by joining date', rows: data.value.recent_joiners, dateKey: 'joining_date', dateLabel: 'Joined', empty: 'No joiners recorded' },
    { title: 'Upcoming Exits', subtitle: 'Exit date within 30 days', rows: data.value.upcoming_exits, dateKey: 'exit_date', dateLabel: 'Exit', empty: 'No exits in the next 30 days' },
])

const barWidth = (total) => {
    const max = kpis.value.total_employees || 1
    return `${Math.max(4, Math.round((total / max) * 100))}%`
}

onMounted(async () => {
    try {
        const { data: payload } = await api.get('/api/hr/dashboard')
        data.value = payload
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load HR dashboard.'
    } finally {
        loading.value = false
    }
})
</script>
