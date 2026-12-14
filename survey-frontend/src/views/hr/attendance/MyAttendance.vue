<template>
    <AppLayout>
        <div v-if="error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-300">
            {{ error }}
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-5">
            <!-- Today -->
            <AppCard class="lg:col-span-2" title="Today" :subtitle="today ? formatDate(today.date) : ''" buttons>
                <template #buttons>
                    <AppButton variant="secondary" size="sm" @click="router.push('/')">
                        <ArrowLeft class="h-4 w-4" /> Dashboard
                    </AppButton>
                </template>
                <div v-if="loading && !today" class="py-6 text-center text-sm text-gray-500">Loading…</div>
                <div v-else-if="today" class="space-y-4">
                    <div class="flex items-center gap-3">
                        <span :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                            today.is_clocked_in ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300']">
                            <span :class="['h-2 w-2 rounded-full', today.is_clocked_in ? 'bg-green-500' : 'bg-gray-400']" />
                            {{ today.is_clocked_in ? `Checked in since ${openSession?.clock_in}` : 'Not checked in' }}
                        </span>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-xs sm:grid-cols-4 lg:grid-cols-2">
                        <div v-for="item in todayDetails" :key="item.label">
                            <dt class="text-gray-500">{{ item.label }}</dt>
                            <dd class="font-medium tabular-nums text-gray-800 dark:text-gray-200">{{ item.value || '—' }}</dd>
                        </div>
                    </dl>
                    <p v-if="today.requires_office_ip" class="text-xs text-amber-700 dark:text-amber-400">
                        You can only check in or out from the office network.
                    </p>
                </div>
            </AppCard>

            <!-- Check in / out -->
            <AppCard class="lg:col-span-3" :title="actionTitle" subtitle="Take a photo and confirm your location.">
                <div v-if="!today" class="py-6 text-center text-sm text-gray-500">Loading…</div>
                <div v-else-if="!capturing" class="flex flex-col items-center gap-3 py-6">
                    <AppButton size="lg" :variant="today.is_clocked_in ? 'danger' : 'success'" @click="capturing = true">
                        <component :is="today.is_clocked_in ? LogOut : LogIn" class="h-5 w-5" /> {{ actionTitle }}
                    </AppButton>
                </div>
                <div v-else class="space-y-4">
                    <CameraCapture v-model="photo" auto-start :disabled="saving" :error-text="err('photo')" />
                    <GeoLocationFields v-model="location" :disabled="saving" :error-text="err('latitude') || err('longitude')" />

                    <p v-if="formError" class="text-sm text-red-600 dark:text-red-400">{{ formError }}</p>
                    <div class="flex flex-wrap gap-2">
                        <AppButton :variant="today.is_clocked_in ? 'danger' : 'success'" :loading="saving" :disabled="!photo || !location" @click="submit">
                            <component :is="today.is_clocked_in ? LogOut : LogIn" class="h-4 w-4" /> Confirm {{ actionTitle }}
                        </AppButton>
                        <AppButton variant="secondary" :disabled="saving" @click="cancel">Cancel</AppButton>
                    </div>
                </div>
            </AppCard>
        </div>

        <!-- Month -->
        <AppCard class="mt-4" title="My Attendance" subtitle="Each row is one check-in / check-out." buttons>
            <template #buttons>
                <input v-model="month" type="month" :max="currentMonth"
                    class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    @change="load" />
            </template>
            <AttendanceSessionsTable :rows="records" :loading="loading" :export-file-name="`my-attendance-${month}`" />
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed, onDeactivated, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { ArrowLeft, LogIn, LogOut } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { formatDate } from '@/views/hr/leaves/leaveFormat'
import CameraCapture from './CameraCapture.vue'
import GeoLocationFields from './GeoLocationFields.vue'
import AttendanceSessionsTable from './AttendanceSessionsTable.vue'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const error = ref('')
const today = ref(null)
const records = ref([])
const now = new Date()
const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
const month = ref(currentMonth)

// Opened from the dashboard's Check In / Check Out button: go straight to the camera.
const capturing = ref(Boolean(route.query.action))
const photo = ref(null)
const location = ref(null)
const saving = ref(false)
const errors = ref({})
const formError = ref('')

const err = (key) => errors.value[key]?.[0]
const openSession = computed(() => today.value?.sessions.find(s => s.is_open))
const actionTitle = computed(() => (today.value?.is_clocked_in ? 'Check Out' : 'Check In'))
const todayDetails = computed(() => [
    { label: 'Office Shift', value: today.value?.shift ? `${today.value.shift.in} – ${today.value.shift.out}` : 'Off day' },
    { label: 'First Check In', value: today.value?.first_clock_in },
    { label: 'Last Check Out', value: today.value?.last_clock_out },
    { label: 'Worked Today', value: today.value?.total_work },
])

async function load() {
    error.value = ''
    loading.value = true
    try {
        const { data } = await api.get('/api/hr/me/attendance', { params: { month: month.value } })
        today.value = data.today
        records.value = data.records
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load your attendance'
    } finally {
        loading.value = false
    }
}

async function submit() {
    if (!photo.value || !location.value) return
    const checkingOut = today.value.is_clocked_in
    saving.value = true
    errors.value = {}
    formError.value = ''
    try {
        const body = new FormData()
        body.append('latitude', location.value.latitude)
        body.append('longitude', location.value.longitude)
        body.append('photo', photo.value, 'attendance.jpg')
        const { data } = await api.post(`/api/hr/me/attendance/${checkingOut ? 'clock-out' : 'clock-in'}`, body)

        toast.success(checkingOut ? `Checked out at ${data.attendance.clock_out}` : `Checked in at ${data.attendance.clock_in}`)
        today.value = data.today
        cancel()
        if (month.value === currentMonth) load()
    } catch (e) {
        errors.value = e.response?.data?.errors || {}
        formError.value = errors.value.attendance?.[0] || (e.response?.status === 422 ? '' : e.response?.data?.message || 'Could not save. Try again.')
        // State changed elsewhere (e.g. another tab): refresh so the right action shows.
        if (errors.value.attendance) load()
    } finally {
        saving.value = false
    }
}

function cancel() {
    capturing.value = false
    photo.value = null
    errors.value = {}
    formError.value = ''
    if (route.query.action) router.replace({ query: {} })
}

// The page stays cached in its tab: follow later Check In / Out links, and release the camera when hidden.
watch(() => route.query.action, (action) => { if (action) capturing.value = true })
onDeactivated(() => {
    capturing.value = false
    photo.value = null
})

onMounted(load)
</script>
