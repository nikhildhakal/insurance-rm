<template>
  <AppLayout>
    <div class="mx-auto max-w-4xl space-y-4 p-2">
      <AppCard :title="title" subtitle="Pick a current claim customer.">
        <div class="space-y-4">

          <!-- Offline banner -->
          <div v-if="isOffline"
            class="flex items-center gap-2 rounded-xl bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 px-4 py-2 text-sm text-orange-700 dark:text-orange-300">
            <span>📴</span>
            <span>You're offline — showing last cached customers</span>
          </div>

          <!-- GPS Required Banner (new) -->
          <div v-if="!isOffline && !gpsReady && !gpsCheckInProgress"
            class="flex items-center justify-between gap-2 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-300">
            <div class="flex items-center gap-2">
              <span>📍</span>
              <span>Location permission required to upload photos</span>
            </div>
            <AppButton size="sm" variant="primary" :loading="gpsCheckInProgress" @click="enforceGpsPermission">
              Enable GPS
            </AppButton>
          </div>

          <!-- GPS Permission Check In Progress -->
          <div v-if="gpsCheckInProgress"
            class="flex items-center gap-2 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 px-4 py-2 text-sm text-blue-700 dark:text-blue-300">
            <span class="animate-spin">⏳</span>
            <span>Checking location permission...</span>
          </div>

          <!-- GPS Permanently Denied Banner -->
          <div v-if="gpsDenied"
            class="space-y-2 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-300">
            <div class="flex items-start gap-2">
              <span>❌</span>
              <div class="flex-1">
                <p class="font-semibold">Location permission denied</p>
                <p class="text-xs mt-1 opacity-90">
                  Enable it in your device settings:
                </p>
                <div class="text-xs mt-2 space-y-1 opacity-80">
                  <p><strong>Android:</strong> Settings > Apps > [App Name] > Permissions > Location</p>
                  <p><strong>iOS:</strong> Settings > Privacy > Location Services > [App Name]</p>
                </div>
              </div>
            </div>
          </div>

          <AppInput v-model="q" label="Search customer" placeholder="Customer ID, policy no, name or phone"
            @input="onSearchInput" />

          <!-- Loading state -->
          <div v-if="loading" class="flex justify-center py-8">
            <div class="h-6 w-6 animate-spin rounded-full border-2 border-indigo-500 border-t-transparent" />
          </div>

          <!-- Error state -->
          <div v-else-if="error"
            class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-600 dark:text-red-400">
            {{ error }}
          </div>

          <!-- Client list (disabled if no GPS) -->
          <div v-else class="space-y-2" :class="{ 'opacity-50 pointer-events-none': !gpsReady && !gpsDenied }">
            <button v-for="c in clients" :key="c.id" type="button"
              class="w-full rounded-2xl border px-4 py-3 text-left transition-colors" :class="selectedId === c.id
                ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20'
                : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900'" @click="openCamera(c)">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="truncate font-semibold">{{ c.c_name }}</p>
                  <p class="text-xs text-gray-500">
                    ID: {{ c.id }} | Policy: {{ policyNo(c) }} | Claim: {{ claimNo(c) }}
                  </p>
                  <p class="text-xs text-gray-500">Phone: {{ c.c_phone || '—' }}</p>
                </div>
                <ChevronRight class="h-4 w-4 flex-shrink-0 text-gray-400" />
              </div>
            </button>

            <p v-if="!loading && clients.length === 0" class="py-6 text-center text-sm text-gray-400">
              No clients found.
            </p>
          </div>

          <!-- Pagination -->
          <div v-if="!isOffline && pagination.last_page > 1" class="flex items-center justify-between gap-2 pt-2">
            <button
              class="flex items-center gap-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 text-sm font-medium text-gray-700 dark:text-gray-300 disabled:opacity-40 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
              :disabled="pagination.current_page <= 1 || loading" @click="fetchClients(pagination.current_page - 1)">
              <ChevronLeft class="h-4 w-4" /> Prev
            </button>

            <span class="text-xs text-gray-500 dark:text-gray-400">
              Page {{ pagination.current_page }} of {{ pagination.last_page }}
              <span class="hidden sm:inline">({{ pagination.total }} total)</span>
            </span>

            <button
              class="flex items-center gap-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 text-sm font-medium text-gray-700 dark:text-gray-300 disabled:opacity-40 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
              :disabled="pagination.current_page >= pagination.last_page || loading"
              @click="fetchClients(pagination.current_page + 1)">
              Next
              <ChevronRight class="h-4 w-4" />
            </button>
          </div>

        </div>
      </AppCard>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ChevronRight, ChevronLeft } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { cacheFirstPage, getFirstPageCache } from '@/lib/dexiedb'
import { gpsManager } from '@/services/gpsPermissionManager'

// ─── Router / Route ───────────────────────────────────────────────────────────
const router = useRouter()
const route = useRoute()

// ─── State ────────────────────────────────────────────────────────────────────
const q = ref('')
const clients = ref([])
const selectedId = ref(null)
const loading = ref(false)
const error = ref('')
const isOffline = ref(!navigator.onLine)
const pageSize = ref(15)

// GPS State
const gpsReady = ref(false)
const gpsDenied = ref(false)
const gpsCheckInProgress = ref(false)
const gpsPermissionState = ref(null)

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
  per_page: pageSize.value,
})

// ─── Helpers ──────────────────────────────────────────────────────────────────
const policyNo = (c) =>
  c?.policy_details?.[0]?.policy_no || c?.claims?.[0]?.policy_no || c?.latestClaim?.policy_no || '—'

const claimNo = (c) =>
  c?.claims?.[0]?.claim_no || c?.latestClaim?.claim_no || '—'

const mode = computed(() =>
  (route.path || '').includes('upload-documents') ? 'documents' : 'photos'
)

const title = computed(() =>
  mode.value === 'documents' ? 'Upload Claim Documents' : 'Upload Photos'
)

// ─── GPS Permission Management (Enterprise Grade) ────────────────────────────
/**
 * Check GPS permission status without requesting
 * Safe to call multiple times
 */
const checkGpsStatus = async () => {
  try {
    gpsCheckInProgress.value = true
    gpsPermissionState.value = await gpsManager.checkPermission()

    gpsReady.value = gpsPermissionState.value.isGranted
    gpsDenied.value = gpsPermissionState.value.isDenied

    if (gpsReady.value) {
      toast.success('Location permission granted ✓')
    } else if (gpsDenied.value) {
      toast.error('Location permission denied. Please enable in settings.')
    }
  } catch (e) {
    console.error('[CameraHome] GPS check error:', e)
    gpsReady.value = true // Fallback: allow proceeding if check fails
  } finally {
    gpsCheckInProgress.value = false
  }
}

/**
 * Enforce GPS permission with user prompt
 * Blocks camera access until permission is granted
 */
const enforceGpsPermission = async () => {
  if (gpsCheckInProgress.value) return

  try {
    gpsCheckInProgress.value = true

    // First, check current state
    gpsPermissionState.value = await gpsManager.checkPermission()

    if (gpsPermissionState.value.isGranted) {
      gpsReady.value = true
      gpsDenied.value = false
      toast.success('Location already enabled ✓')
      return
    }

    if (gpsPermissionState.value.isDenied) {
      gpsDenied.value = true
      toast.error('Location permission permanently denied. Enable in device settings.')
      return
    }

    // Permission is in 'prompt' state - request it
    const requested = await gpsManager.requestPermission()

    if (requested) {
      gpsReady.value = true
      gpsDenied.value = false
      toast.success('Location enabled! You can now upload photos.')
    } else {
      // User declined the prompt
      gpsDenied.value = true
      toast.error('Location permission required to upload photos.')
    }
  } catch (e) {
    console.error('[CameraHome] GPS request error:', e)
    toast.error('Failed to request location permission')
  } finally {
    gpsCheckInProgress.value = false
  }
}

// ─── Fetch (online) ───────────────────────────────────────────────────────────
let searchDebounce = null

const fetchClients = async (page = 1) => {
  if (isOffline.value) return
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/claims', {
      params: {
        page,
        per_page: pageSize.value,
        search: q.value.trim() || undefined,
      },
    })
    clients.value = Array.isArray(data?.data)
      ? data.data
      : Array.isArray(data) ? data : []

    pagination.value = {
      current_page: data?.current_page || 1,
      last_page: data?.last_page || 1,
      total: data?.total || clients.value.length,
      per_page: data?.per_page || pageSize.value,
    }
    await cacheFirstPage('cameraPages', '/api/claims', {
      page,
      per_page: pageSize.value,
      search: q.value.trim() || undefined,
    }, data)
  } catch (e) {
    if (page === 1) {
      const cached = await getFirstPageCache('cameraPages', '/api/claims', {
        page,
        per_page: pageSize.value,
        search: q.value.trim() || undefined,
      })
      if (cached) {
        clients.value = Array.isArray(cached?.data) ? cached.data : []
        pagination.value = {
          current_page: cached?.current_page || 1,
          last_page: cached?.last_page || 1,
          total: cached?.total || clients.value.length,
          per_page: cached?.per_page || pageSize.value,
        }
        error.value = ''
        return
      }
    }
    error.value = e.response?.data?.message || 'Failed to load customers'
    toast.error(error.value)
  } finally {
    loading.value = false
  }
}

const onSearchInput = () => {
  if (searchDebounce) clearTimeout(searchDebounce)
  searchDebounce = setTimeout(() => fetchClients(1), 350)
}

// ─── Navigation ───────────────────────────────────────────────────────────────
const openCamera = (client) => {
  // Block if GPS not ready
  if (!gpsReady.value) {
    toast.error('📍 Please enable location permission first')
    return
  }

  selectedId.value = client.id
  if (mode.value === 'documents') router.push(`/upload-documents/${client.id}`)
  else router.push(`/mobile/camera/${client.id}`)
}

// ─── Lifecycle ────────────────────────────────────────────────────────────────
onMounted(async () => {
  isOffline.value = !navigator.onLine

  if (isOffline.value) {
    const cached = await getFirstPageCache('cameraPages', '/api/claims', { page: 1, per_page: pageSize.value })
    clients.value = Array.isArray(cached?.data) ? cached.data : []
    // For offline mode, assume GPS is OK (user had it before)
    gpsReady.value = true
  } else {
    // For online mode, enforce GPS from the start
    await checkGpsStatus()
    await fetchClients(1)
  }

  // Handle online/offline events
  const handleOnline = async () => {
    isOffline.value = false
    await checkGpsStatus()
    await fetchClients(1)
  }

  const handleOffline = async () => {
    isOffline.value = true
    const cached = await getFirstPageCache('cameraPages', '/api/claims', { page: 1, per_page: pageSize.value })
    clients.value = Array.isArray(cached?.data) ? cached.data : []
    pagination.value = { current_page: 1, last_page: 1, total: clients.value.length, per_page: pageSize.value }
    // Keep GPS state but allow offline mode regardless
    gpsReady.value = true
  }

  window.addEventListener('online', handleOnline)
  window.addEventListener('offline', handleOffline)

  return () => {
    window.removeEventListener('online', handleOnline)
    window.removeEventListener('offline', handleOffline)
  }
})
</script>