<template>
    <AppLayout>
        <div v-if="error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-300">
            {{ error }}
        </div>

        <!-- Profile -->
        <AppCard header="none">
            <div v-if="loading" class="py-8 text-center text-sm text-gray-500">Loading…</div>
            <div v-else-if="profile" class="flex flex-col gap-5 md:flex-row md:items-center">
                <img v-if="profile.photo_url" :src="profile.photo_url" alt="Profile photo"
                    class="h-20 w-20 shrink-0 rounded-full object-cover ring-2 ring-indigo-100 dark:ring-indigo-900" />
                <div v-else class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-2xl font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                    {{ initials }}
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-xs text-gray-500">{{ greeting }},</p>
                        <AppButton v-if="canViewProfile" variant="secondary" size="sm" @click="router.push('/hr/my-profile')">
                            <UserRound class="h-4 w-4" /> Profile
                        </AppButton>
                    </div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ profile.full_name }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ [profile.designation, profile.department].filter(Boolean).join(' · ') || 'Employee' }}
                    </p>
                    <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-2 text-xs sm:grid-cols-3 lg:grid-cols-6">
                        <div v-for="item in details" :key="item.label" class="min-w-0">
                            <dt class="text-gray-500">{{ item.label }}</dt>
                            <dd class="truncate font-medium text-gray-800 dark:text-gray-200" :title="item.value">{{ item.value || '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div v-if="!loading && balances.length" class="mt-4 border-t border-gray-100 pt-3 dark:border-gray-800">
                <p class="mb-2 text-xs text-gray-500">Leave balance{{ data.fiscal_year ? ` · ${data.fiscal_year.name}` : '' }}</p>
                <div class="flex flex-wrap gap-2">
                    <div v-for="b in balances" :key="b.leave_type_id"
                        class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs dark:border-gray-800">
                        <span class="text-gray-600 dark:text-gray-400">{{ b.leave_type }}</span>
                        <span class="ml-2 font-semibold tabular-nums text-gray-900 dark:text-gray-100">
                            {{ b.tracked ? `${formatDays(available(b))} / ${formatDays(b.allocated_days)}` : `${formatDays(b.used_days)} used` }}
                        </span>
                    </div>
                </div>
            </div>
        </AppCard>

        <!-- Today's attendance -->
        <AppCard v-if="data.can.clock_attendance && attendance" class="mt-4" header="none">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div :class="['flex h-10 w-10 shrink-0 items-center justify-center rounded-full',
                        attendance.is_clocked_in ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400']">
                        <Clock class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                            {{ attendance.is_clocked_in ? `Checked in at ${openSession?.clock_in}` : attendance.last_clock_out ? `Checked out at ${attendance.last_clock_out}` : 'Not checked in today' }}
                        </p>
                        <p class="text-xs text-gray-500">
                            {{ attendance.shift ? `Shift ${attendance.shift.in} – ${attendance.shift.out}` : 'No shift today' }}
                            <template v-if="attendance.total_work !== '00:00'"> · Worked {{ attendance.total_work }}</template>
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <AppButton variant="secondary" size="sm" @click="router.push('/hr/my-attendance')">My Attendance</AppButton>
                    <AppButton size="sm" :variant="attendance.is_clocked_in ? 'danger' : 'success'"
                        @click="router.push({ path: '/hr/my-attendance', query: { action: attendance.is_clocked_in ? 'out' : 'in' } })">
                        <component :is="attendance.is_clocked_in ? LogOut : LogIn" class="h-4 w-4" />
                        {{ attendance.is_clocked_in ? 'Check Out' : 'Check In' }}
                    </AppButton>
                </div>
            </div>
        </AppCard>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Recent leave -->
            <AppCard title="Recent Leave" subtitle="Your latest leave requests." buttons>
                <template #buttons>
                    <AppButton v-if="data.can.request_leave" size="sm" :disabled="loading" @click="showLeave = true">
                        <CalendarPlus class="h-4 w-4" /> Request Leave
                    </AppButton>
                </template>
                <div v-if="loading" class="py-6 text-center text-sm text-gray-500">Loading…</div>
                <div v-else-if="!data.recent_leaves.length" class="py-6 text-center text-sm text-gray-500">No leave requests yet</div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-800">
                                <th class="py-2 pr-3 font-medium">Type</th>
                                <th class="py-2 pr-3 font-medium">Period</th>
                                <th class="py-2 pr-3 text-right font-medium">Days</th>
                                <th class="py-2 text-right font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="l in data.recent_leaves" :key="l.id" class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                                <td class="py-2 pr-3 font-medium text-gray-800 dark:text-gray-100">{{ l.leave_type || '—' }}</td>
                                <td class="whitespace-nowrap py-2 pr-3 tabular-nums">{{ formatPeriod(l) }}</td>
                                <td class="py-2 pr-3 text-right tabular-nums">{{ formatDays(l.total_days) }}</td>
                                <td class="py-2 text-right">
                                    <span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium', leaveStatusClass(l.status)]">{{ leaveStatusLabel(l.status) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>

            <!-- Travel history -->
            <AppCard title="Travel History" subtitle="Your latest travel requests." buttons>
                <template #buttons>
                    <AppButton v-if="data.can.request_travel" size="sm" :disabled="loading" @click="showTravel = true">
                        <Plane class="h-4 w-4" /> Request Travel
                    </AppButton>
                </template>
                <div v-if="loading" class="py-6 text-center text-sm text-gray-500">Loading…</div>
                <div v-else-if="!data.recent_travels.length" class="py-6 text-center text-sm text-gray-500">No travel requests yet</div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-800">
                                <th class="py-2 pr-3 font-medium">Visit</th>
                                <th class="py-2 pr-3 font-medium">Dates</th>
                                <th class="py-2 pr-3 font-medium">Mode</th>
                                <th class="py-2 text-right font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="t in data.recent_travels" :key="t.id" class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                                <td class="py-2 pr-3">
                                    <p class="font-medium text-gray-800 dark:text-gray-100">{{ t.place_of_visit }}</p>
                                    <p class="text-[11px] text-gray-500">{{ t.purpose_of_visit }}</p>
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3 tabular-nums">{{ travelPeriod(t) }}</td>
                                <td class="py-2 pr-3">{{ modeLabel(t.travel_mode) }}</td>
                                <td class="py-2 text-right">
                                    <span :class="['whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-medium', travelStatus(t.status).tone]">{{ travelStatus(t.status).label }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>
        </div>

        <!-- Vehicle logbook -->
        <AppCard v-if="data.can.submit_logbook" class="mt-4" title="Vehicle Logbook" subtitle="Your latest vehicle log entries." buttons>
            <template #buttons>
                <AppButton size="sm" :disabled="loading" @click="showLogbook = true">
                    <Car class="h-4 w-4" /> Add Log
                </AppButton>
            </template>
            <div v-if="loading" class="py-6 text-center text-sm text-gray-500">Loading…</div>
            <div v-else-if="!data.recent_logbooks?.length" class="py-6 text-center text-sm text-gray-500">No vehicle logs yet</div>
            <div v-else class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-800">
                            <th class="py-2 pr-3 font-medium">Vehicle</th>
                            <th class="py-2 pr-3 font-medium">Visit</th>
                            <th class="py-2 pr-3 font-medium">Date</th>
                            <th class="py-2 pr-3 text-right font-medium">Km</th>
                            <th class="py-2 pr-3 text-right font-medium">Fuel Qty</th>
                            <th class="py-2 text-right font-medium">Fuel Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in data.recent_logbooks" :key="l.id" class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                            <td class="whitespace-nowrap py-2 pr-3 font-medium text-gray-800 dark:text-gray-100">{{ l.vehicle_no || '—' }}</td>
                            <td class="py-2 pr-3">
                                <p class="font-medium text-gray-800 dark:text-gray-100">{{ l.visit_location }}</p>
                                <p class="text-[11px] text-gray-500">{{ l.purpose_of_visit }}</p>
                            </td>
                            <td class="whitespace-nowrap py-2 pr-3 tabular-nums">{{ formatDate(l.log_date) }}</td>
                            <td class="whitespace-nowrap py-2 pr-3 text-right tabular-nums">
                                {{ num(l.starting_km) }} – {{ l.ending_km != null ? num(l.ending_km) : '?' }}
                                <p v-if="l.distance_km != null" class="text-[11px] text-gray-500">{{ num(l.distance_km) }} km</p>
                            </td>
                            <td class="py-2 pr-3 text-right tabular-nums">{{ num(l.fuel_quantity) }}</td>
                            <td class="py-2 text-right tabular-nums">{{ num(l.fuel_amount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppCard>

        <LeaveRequestForm v-if="profile" v-model="showLeave" :employee-id="profile.id"
            :lookups="data.lookups" :leave-types="data.lookups.leave_types" @saved="load" />
        <TravelRequestForm v-model="showTravel" :travel-types="data.lookups.travel_types" @saved="load" />
        <LogbookEntryForm v-model="showLogbook" :vehicles="data.lookups.vehicles || []" @saved="load" />
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { CalendarPlus, Car, Clock, LogIn, LogOut, Plane, UserRound } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'
import LeaveRequestForm from '@/views/hr/leaves/LeaveRequestForm.vue'
import TravelRequestForm from '@/views/hr/travels/TravelRequestForm.vue'
import LogbookEntryForm from '@/views/hr/logbook/LogbookEntryForm.vue'
import { formatDate, formatDays, formatPeriod, statusClass as leaveStatusClass, statusLabel as leaveStatusLabel } from '@/views/hr/leaves/leaveFormat'
import { TRAVEL_MODE_OPTIONS, TRAVEL_STATUS_OPTIONS } from '@/views/hr/core/coreHrConfig'

const router = useRouter()
const auth = useAuthStore()
const canViewProfile = computed(() => hasPermission(auth.user, ['view own employee profile', 'view employees']))
const loading = ref(true)
const error = ref('')
const showLeave = ref(false)
const showTravel = ref(false)
const showLogbook = ref(false)
const data = ref({
    profile: null,
    can: { request_leave: false, request_travel: false, submit_logbook: false, clock_attendance: false },
    attendance_today: null,
    fiscal_year: null,
    leave_balances: [],
    recent_leaves: [],
    recent_travels: [],
    recent_logbooks: [],
    lookups: { fiscal_years: [], leave_types: [], travel_types: [], vehicles: [] },
})

const profile = computed(() => data.value.profile)
const balances = computed(() => data.value.leave_balances)
const attendance = computed(() => data.value.attendance_today)
const openSession = computed(() => attendance.value?.sessions.find(s => s.is_open))
const initials = computed(() => (profile.value?.full_name || '?').split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase())
const greeting = computed(() => {
    const h = new Date().getHours()
    return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening'
})
const details = computed(() => [
    { label: 'Staff ID', value: profile.value?.staff_id },
    { label: 'Branch', value: profile.value?.branch },
    { label: 'Email', value: profile.value?.email },
    { label: 'Phone', value: profile.value?.contact_no },
    { label: 'Joined', value: profile.value?.joining_date ? formatDate(profile.value.joining_date) : null },
    { label: 'Office Shift', value: profile.value?.office_shift },
])

const num = (v, digits = 0) => (v == null || v === '' ? '—' : Number(v).toLocaleString('en-IN', { minimumFractionDigits: digits, maximumFractionDigits: 2 }))
// Remaining minus pending: what can still be requested.
const available = (b) => Number(b.remaining_days) - Number(b.pending_days)
const travelPeriod = (t) => (t.start_date === t.end_date ? formatDate(t.start_date) : `${formatDate(t.start_date)} – ${formatDate(t.end_date)}`)
const modeLabel = (mode) => TRAVEL_MODE_OPTIONS.find(o => o.value === mode)?.label.replace(/^By /, '') || '—'
const travelStatus = (status) => TRAVEL_STATUS_OPTIONS.find(o => o.value === status) || { label: status || '—', tone: '' }

async function load() {
    error.value = ''
    try {
        const { data: res } = await api.get('/api/hr/me')
        data.value = res
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load your dashboard'
    } finally {
        loading.value = false
    }
}

onMounted(load)
</script>
