<template>
  <AppLayout>
    <div class="mx-auto max-w-4xl space-y-4 p-4">
      <AppCard :title="client?.c_name || 'Camera Upload'"
        :subtitle="client ? `Customer ID: ${clientId} | Policy: ${policyNo}` : `Customer ID: ${clientId}`" :buttons="true">
        <template #buttons>
          <AppButton variant="primary" size="sm" @click="$router.push(`/upload-photos/${clientId}`)">
            📁 Upload Photo from device
          </AppButton>
        </template>
        <div class="space-y-4">

          <!-- GPS Required Banner (new - shows if not ready) -->
          <div v-if="!gpsReady && !gpsCheckInProgress"
            class="flex items-center justify-between gap-2 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-300">
            <div class="flex items-center gap-2">
              <span>📍</span>
              <span>Location permission required to upload photos</span>
            </div>
            <AppButton size="sm" variant="primary" :loading="gpsCheckInProgress" @click="enforceGpsPermission">
              Enable GPS
            </AppButton>
          </div>

          <!-- GPS Check In Progress -->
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

          <!-- Action buttons -->
          <div class="flex gap-2">
            <AppButton class="flex-1" variant="primary" :disabled="busy || !gpsReady" :loading="busy && capturing"
              @click="capture">
              📷 Take Photo
            </AppButton>
            <AppButton v-if="staged.length > 0" class="flex-1" variant="success" :disabled="busy"
              :loading="busy && uploading" @click="uploadAll">
              ☁️ Upload All ({{ staged.length }})
            </AppButton>
            <AppButton v-else class="flex-1" variant="secondary" :disabled="busy" @click="syncNow">
              🔄 Sync Offline
            </AppButton>
          </div>

          <!-- Staged photos buffer (CamScanner style) -->
          <div v-if="staged.length > 0" class="space-y-2">
            <div class="flex items-center justify-between">
              <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                Staged Photos ({{ staged.length }})
              </h3>
              <button class="text-xs text-red-500 hover:underline" :disabled="busy" @click="clearAll">
                Clear All
              </button>
            </div>

            <!-- Horizontal scroll strip like CamScanner -->
            <div class="flex gap-3 overflow-x-auto pb-2">
              <div v-for="(item, index) in staged" :key="item.id"
                class="relative flex-shrink-0 w-28 h-36 rounded-xl overflow-hidden border-2 border-blue-400 dark:border-blue-500 shadow-md group">
                <img :src="item.preview" class="w-full h-full object-cover" :alt="`Photo ${index + 1}`" />
                <!-- Index badge -->
                <div
                  class="absolute top-1 left-1 bg-blue-600 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center">
                  {{ index + 1 }}
                </div>
                <!-- Delete button -->
                <button
                  class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs shadow-lg opacity-0 group-hover:opacity-100 transition-opacity"
                  :disabled="busy" @click="removeStaged(item.id)">
                  ✕
                </button>
                <!-- Tap to preview -->
                <button class="absolute inset-0 w-full h-full" @click="previewPhoto(item)" />
              </div>

              <!-- Add more button -->
              <button
                class="flex-shrink-0 w-28 h-36 rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 flex flex-col items-center justify-center text-gray-400 dark:text-gray-500 hover:border-blue-400 hover:text-blue-400 transition-colors"
                :disabled="busy || !gpsReady" @click="capture">
                <span class="text-2xl">+</span>
                <span class="text-xs mt-1">Add Photo</span>
              </button>
            </div>

            <!-- Upload progress -->
            <div v-if="uploadProgress.total > 0" class="rounded-xl bg-blue-50 dark:bg-blue-900/20 p-3">
              <div class="flex justify-between text-xs text-blue-700 dark:text-blue-300 mb-1">
                <span>Uploading {{ uploadProgress.done }} of {{ uploadProgress.total }}</span>
                <span>{{ Math.round((uploadProgress.done / uploadProgress.total) * 100) }}%</span>
              </div>
              <div class="w-full bg-blue-200 dark:bg-blue-800 rounded-full h-1.5">
                <div class="bg-blue-600 h-1.5 rounded-full transition-all duration-300"
                  :style="{ width: `${(uploadProgress.done / uploadProgress.total) * 100}%` }" />
              </div>
            </div>

            <div v-if="duplicateConflicts.length"
              class="space-y-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-200">
              <div v-for="dup in duplicateConflicts" :key="dup.id"
                class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <p class="font-semibold">{{ dup.fileName }} has been used in other claims.</p>
                  <p class="text-xs opacity-80">Original: {{ dup.original_name || 'Unknown' }}</p>
                </div>
                <div class="flex gap-2">
                  <AppButton size="sm" variant="secondary" @click="skipDuplicate(dup)">Skip</AppButton>
                  <AppButton size="sm" variant="primary" @click="uploadDuplicateAnyway(dup)">Upload Anyway</AppButton>
                </div>
              </div>
            </div>
          </div>

          <!-- Empty state (only show when no staged AND no uploaded photos) -->
          <div v-else-if="uploadedPhotos.length === 0 && pending.length === 0"
            class="rounded-2xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-gray-700"
            :class="{ 'cursor-pointer hover:border-blue-400 hover:text-blue-400 transition-colors': gpsReady }"
            @click="gpsReady && capture">
            <div class="text-4xl mb-2">📷</div>
            <div v-if="gpsReady">Tap to take your first photo</div>
            <div v-else class="text-red-500">Enable location to take photos</div>
          </div>

          <!-- Offline pending queue -->
          <div v-if="pending.length > 0" class="space-y-2">
            <h3 class="text-sm font-semibold text-orange-600 dark:text-orange-400">
              ⏳ Pending Offline Sync ({{ pending.length }})
            </h3>
            <div class="grid grid-cols-3 gap-2">
              <div v-for="item in pending" :key="item.id"
                class="relative group w-24 h-24 rounded-lg overflow-hidden border border-orange-300 dark:border-orange-700">
                <img :src="item.preview" class="w-full h-full object-cover" />
                <div class="absolute inset-0 bg-orange-500/10" />
              </div>
            </div>
          </div>

          <!-- Uploaded Photos Section -->
          <div v-if="uploadedPhotos.length > 0"
            class="w-full bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
              <h2 class="text-base font-bold text-gray-900 dark:text-white">
                Uploaded Photos ({{ uploadedPhotos.length }})
              </h2>
            </div>
            <div class="p-4 md:p-5">
              <div class="flex flex-wrap gap-3 pt-3">
                <div v-for="doc in uploadedPhotos" :key="doc.id" class="relative group w-24">
                  <div
                    class="w-24 h-24 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all bg-gray-100 dark:bg-gray-800 flex items-center justify-center relative"
                    @click="openDocumentModal(doc)" @contextmenu.prevent="togglePhotoSelected(doc.id)"
                    @touchstart="onTouchStart(doc.id)" @touchend="onTouchEnd" @touchmove="onTouchEnd">
                    <!-- Loading placeholder -->
                    <div :id="`placeholder-${doc.id}`"
                      class="absolute inset-0 flex flex-col items-center justify-center bg-gray-100 dark:bg-gray-800 z-10">
                      <svg class="w-8 h-8 text-gray-300 dark:text-gray-600 animate-pulse" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                      </svg>
                      <span class="text-[10px] text-gray-400 mt-1">Loading...</span>
                    </div>
                    <!-- Actual image -->
                    <img :src="getFileUrl(doc)"
                      class="w-full h-full object-cover absolute inset-0 z-20 opacity-0 transition-opacity duration-300"
                      :alt="doc.original_name" loading="lazy" @load="($event) => {
                        $event.target.style.opacity = '1'
                        const ph = document.getElementById(`placeholder-${doc.id}`)
                        if (ph) ph.style.display = 'none'
                      }" @error="($event) => {
                        const ph = document.getElementById(`placeholder-${doc.id}`)
                        if (ph) ph.style.display = 'none'
                        onUploadedImageError($event, doc)
                      }" />
                  </div>

                  <!-- Suspicious badge -->
                  <button v-if="doc.photo_metadata?.ai_flagged" type="button"
                    class="mt-1 inline-flex w-full items-center justify-center rounded-full bg-amber-500 px-2 py-1 text-[10px] font-semibold text-white shadow"
                    @click.stop="toggleSuspicious(doc.id)">
                    Suspicious
                  </button>
                  <div v-if="doc.photo_metadata?.ai_flagged && suspiciousOpen.includes(String(doc.id))"
                    class="mt-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-200">
                    <div v-for="reason in getSuspiciousReasons(doc)" :key="reason">{{ reason }}</div>
                  </div>

                  <!-- Duplicate badge -->
                  <button v-if="doc.photo_metadata?.duplicate_of" type="button"
                    class="mt-1 inline-flex w-full items-center justify-center rounded-full bg-red-500 px-2 py-1 text-[10px] font-semibold text-white shadow"
                    @click.stop="toggleDuplicate(doc.id)">
                    Duplicate
                  </button>
                  <div v-if="doc.photo_metadata?.duplicate_of && duplicateOpen.includes(String(doc.id))"
                    class="mt-1 rounded-lg border border-red-200 bg-red-50 px-2 py-1 text-[10px] text-red-900 dark:border-red-900/40 dark:bg-red-950/30 dark:text-red-200">
                    This photo has been used in other claims.
                  </div>

                  <!-- X delete — desktop hover + mobile tap-selected -->
                  <button
                    class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-200 hover:bg-red-600 shadow-md z-30"
                    :class="{ '!opacity-100': selectedPhotoIds.includes(String(doc.id)) }" title="Delete photo"
                    @click.stop="deleteDocument(doc.id)">
                    <X class="w-3.5 h-3.5" />
                  </button>

                  <!-- Delete label — mobile tap-selected only -->
                  <button v-if="selectedPhotoIds.includes(String(doc.id))"
                    class="absolute -top-2 -left-2 flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white rounded-full px-2 py-0.5 text-[10px] font-semibold shadow-md z-30"
                    @click.stop="deleteDocument(doc.id)">
                    🗑 Delete
                  </button>
                </div>
              </div>
            </div>
          </div>

        </div>
      </AppCard>
    </div>

    <!-- Full screen preview modal (staged photos) -->
    <Teleport to="body">
      <div v-if="previewItem" class="fixed inset-0 z-50 bg-black/90 flex flex-col items-center justify-center p-4"
        @click.self="previewItem = null">
        <img :src="previewItem.preview" class="max-w-full max-h-[80vh] rounded-2xl object-contain shadow-2xl" />
        <div class="flex gap-3 mt-4">
          <button class="bg-red-500 hover:bg-red-600 text-white px-6 py-2 rounded-full text-sm font-semibold"
            @click="removeStaged(previewItem.id); previewItem = null">
            🗑 Delete
          </button>
          <button class="bg-white/20 hover:bg-white/30 text-white px-6 py-2 rounded-full text-sm font-semibold"
            @click="previewItem = null">
            Close
          </button>
        </div>
      </div>
    </Teleport>

    <!-- Full screen modal for uploaded photos -->
    <Teleport to="body">
      <Transition name="fade">
        <div v-if="selectedDocument" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
          @click.self="selectedDocument = null">
          <div
            class="relative w-full max-w-6xl max-h-[90vh] flex flex-col md:flex-row bg-gray-900 rounded-xl overflow-hidden shadow-2xl">
            <button
              class="absolute top-4 left-4 z-10 flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white rounded-full px-3 py-1.5 text-xs font-semibold"
              @click="deleteDocument(selectedDocument.id); selectedDocument = null">🗑 Delete</button>
            <!-- Close -->
            <button
              class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white"
              @click="selectedDocument = null">
              <X class="w-5 h-5" />
            </button>
            <!-- Image -->
            <div class="flex-1 flex items-center justify-center p-6 bg-gray-950 overflow-auto min-h-[300px]">
              <img :src="getFileUrl(selectedDocument)"
                class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg"
                :alt="selectedDocument.original_name" @error="($event) => $event.target.style.opacity = '0.2'" />
            </div>
            <!-- Properties Sidebar -->
            <div
              class="w-full md:w-80 bg-white dark:bg-gray-900 border-t md:border-t-0 md:border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
              <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Photo Properties</h3>
                <div class="space-y-5" v-if="selectedDocument">

                  <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File Name</p>
                    <p class="text-sm text-gray-900 dark:text-gray-100 break-all">{{ selectedDocument.original_name }}
                    </p>
                  </div>

                  <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Photo Taken</p>
                    <p class="text-sm text-gray-900 dark:text-gray-100">
                      {{ selectedDocument.photo_metadata?.taken_at
                        ? formatDate(selectedDocument.photo_metadata.taken_at)
                        : (selectedDocument.photo_metadata?.captured_at || selectedDocument.captured_at)
                          ? formatDate(selectedDocument.photo_metadata?.captured_at || selectedDocument.captured_at)
                          : 'N/A' }}
                    </p>
                  </div>

                  <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Location</p>
                    <p class="text-sm text-gray-900 dark:text-gray-100">
                      {{ selectedDocument.photo_metadata?.place_name || selectedDocument.place_name || 'N/A' }}
                    </p>
                  </div>

                  <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Camera</p>
                    <p class="text-sm text-gray-900 dark:text-gray-100">
                      {{ [selectedDocument.photo_metadata?.camera_make, selectedDocument.photo_metadata?.camera_model]
                        .filter(Boolean).join(' ') || 'N/A' }}
                    </p>
                  </div>

                  <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Modified / Edited</p>
                    <span
                      :class="selectedDocument.photo_metadata?.ai_flagged
                        ? 'inline-flex rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-950/40 dark:text-amber-200'
                        : 'inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300'">
                      {{ selectedDocument.photo_metadata?.ai_flagged ? 'Yes' : 'No' }}
                    </span>
                    <p v-if="selectedDocument.photo_metadata?.ai_flagged"
                      class="mt-2 text-xs text-amber-700 dark:text-amber-300 leading-relaxed">
                      Photos shared through social media (WhatsApp, Messenger, etc.) may also trigger this flag.
                      To avoid this, upload directly from your mobile camera or share via Gmail.
                    </p>
                  </div>

                </div>
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Delete confirmation -->
    <AppTeleport v-model="showDeleteConfirm" title="Confirm Delete" size="sm" @close="showDeleteConfirm = false">
      <p class="text-gray-700 dark:text-gray-300">Are you sure you want to delete this photo?</p>
      <template #footer>
        <AppButton variant="secondary" @click="showDeleteConfirm = false">Cancel</AppButton>
        <AppButton variant="danger" @click="confirmDelete">Delete</AppButton>
      </template>
    </AppTeleport>
  </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { Camera, CameraResultType, CameraSource } from '@capacitor/camera'
import { toast } from 'vue-sonner'
import { X } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import * as exifr from 'exifr'
import api from '@/lib/axios'
import {
  enqueuePhoto,
  getQueuedPhotos,
  syncQueuedPhotos,
} from '@/lib/photoQueue'
import { gpsManager } from '@/services/gpsPermissionManager'
// ─── Route ─────────────────────────────────────────────────────────────────────
const route = useRoute()
const clientId = route.params.clientId

// ─── State ─────────────────────────────────────────────────────────────────────
const client = ref(null)
const busy = ref(false)
const capturing = ref(false)
const uploading = ref(false)
const location = ref(null)
const pending = ref([])
const previewItem = ref(null)
const staged = ref([])
const uploadProgress = ref({ done: 0, total: 0 })
const duplicateConflicts = ref([])
const suspiciousOpen = ref([])
const duplicateOpen = ref([])
const selectedPhotoIds = ref([])
const uploadedDocs = ref([])
const selectedDocument = ref(null)
const showDeleteConfirm = ref(false)
const docToDelete = ref(null)

// GPS State
const gpsReady = ref(false)
const gpsDenied = ref(false)
const gpsCheckInProgress = ref(false)
const gpsPermissionState = ref(null)

// ─── Computed ──────────────────────────────────────────────────────────────────
const uploadedPhotos = computed(() => uploadedDocs.value.filter(d => isImageFile(d)))
const policyNo = computed(
  () => client.value?.policy_details?.[0]?.policy_no || client.value?.claims?.[0]?.policy_no || '—'
)

// ─── File helpers ──────────────────────────────────────────────────────────────
const isImageFile = (doc) => {
  const type = (doc.photo_metadata?.file_type || doc.file_type || '').toLowerCase()
  return type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].some(e => type.endsWith(e))
}

const getFileUrl = (doc) => {
  if (!doc) return ''
  if (doc.file_url) return doc.file_url
  if (doc.file_path) {
    const clean = doc.file_path.replace(/^storage\//, '')
    const base = import.meta.env.VITE_API_BASE_URL || window.location.origin
    return `${base}/storage/${clean}`
  }
  return doc.url || ''
}

const onUploadedImageError = (event, doc) => {
  const clean = doc.file_path?.replace(/^storage\//, '')
  const alt = `${window.location.origin}/storage/${clean}`
  if (event.target.src !== alt) { event.target.src = alt; return }
  event.target.style.opacity = '0.2'
}

// ─── Formatting helpers ────────────────────────────────────────────────────────
const formatDate = (dateString) => {
  if (!dateString) return '—'
  return `${formatAdDate(dateString)} ${new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}


// ─── Suspicious / duplicate helpers ───────────────────────────────────────────
const getSuspiciousReasons = (photo) => {
  const meta = photo?.photo_metadata || {}
  const reasons = []
  if (!meta.camera_make) reasons.push('Make: camera manufacturer not found')
  if (!meta.camera_model) reasons.push('Model: camera model not found')
  if (!meta.latitude && !meta.longitude) reasons.push('GPS: location coordinates not found')
  if (!meta.taken_at) reasons.push('DateTimeOriginal: capture date not found')
  return reasons
}

const toggleSuspicious = (id) => {
  const key = String(id)
  suspiciousOpen.value = suspiciousOpen.value.includes(key)
    ? suspiciousOpen.value.filter(v => v !== key)
    : [...suspiciousOpen.value, key]
}

const toggleDuplicate = (id) => {
  const key = String(id)
  duplicateOpen.value = duplicateOpen.value.includes(key)
    ? duplicateOpen.value.filter(v => v !== key)
    : [...duplicateOpen.value, key]
}

const togglePhotoSelected = (id) => {
  const key = String(id)
  selectedPhotoIds.value = selectedPhotoIds.value.includes(key)
    ? selectedPhotoIds.value.filter(v => v !== key)
    : [...selectedPhotoIds.value, key]
}

// ─── EXIF / hash helpers ───────────────────────────────────────────────────────
const hashFile = async (file) => {
  const buffer = await file.arrayBuffer()
  const digest = await crypto.subtle.digest('SHA-256', buffer)
  return Array.from(new Uint8Array(digest)).map(b => b.toString(16).padStart(2, '0')).join('')
}

// ─── GPS Permission Management (Enterprise Grade) ────────────────────────────
/**
 * Check GPS permission status on mount
 * Enforces GPS before user can take photos
 */
const checkGpsStatus = async () => {
  try {
    gpsCheckInProgress.value = true
    gpsPermissionState.value = await gpsManager.checkPermission()

    gpsReady.value = gpsPermissionState.value.isGranted
    gpsDenied.value = gpsPermissionState.value.isDenied

    if (gpsReady.value) {
      // Successfully have GPS
    } else if (gpsDenied.value) {
      // Permanently denied
      console.warn('[CameraReview] GPS permission denied')
    } else {
      // Prompt state - show user message
      console.info('[CameraReview] GPS permission needed')
    }
  } catch (e) {
    console.error('[CameraReview] GPS check error:', e)
    // Fallback to allowing capture (could be a check failure)
    gpsReady.value = true
  } finally {
    gpsCheckInProgress.value = false
  }
}

/**
 * Enforce GPS permission with user interaction
 * Blocks photo capture until permission is granted
 */
const enforceGpsPermission = async () => {
  if (gpsCheckInProgress.value) return

  try {
    gpsCheckInProgress.value = true

    // First check current state
    gpsPermissionState.value = await gpsManager.checkPermission()

    if (gpsPermissionState.value.isGranted) {
      // Already granted
      gpsReady.value = true
      gpsDenied.value = false
      toast.success('Location already enabled ✓')
      return
    }

    if (gpsPermissionState.value.isDenied) {
      // Permanently denied
      gpsDenied.value = true
      toast.error('Location permission permanently denied. Enable in device settings.')
      return
    }

    // Permission is in 'prompt' state - request it
    const requested = await gpsManager.requestPermission()

    if (requested) {
      gpsReady.value = true
      gpsDenied.value = false
      toast.success('Location enabled! You can now take photos.')
    } else {
      // User declined the permission prompt
      gpsDenied.value = true
      toast.error('Location permission required to take photos.')
    }
  } catch (e) {
    console.error('[CameraReview] GPS request error:', e)
    toast.error('Failed to request location permission')
  } finally {
    gpsCheckInProgress.value = false
  }
}

// ─── Fetch uploaded photos ─────────────────────────────────────────────────────
const fetchUploaded = async () => {
  try {
    const { data } = await api.get(`/api/clients/${clientId}/photos`)
    uploadedDocs.value = data
  } catch (e) {
    console.error('fetch failed:', e)
  }
}

// ─── Modal helpers ─────────────────────────────────────────────────────────────
const openDocumentModal = (doc) => {
  selectedPhotoIds.value = selectedPhotoIds.value.filter(v => v !== String(doc.id))
  selectedDocument.value = {
    ...doc,
    captured_at: doc.photo_metadata?.captured_at || doc.captured_at || doc.created_at || null,
    uploaded_at: doc.photo_metadata?.uploaded_at || doc.uploaded_at || doc.created_at || null,
    place_name: doc.photo_metadata?.place_name || doc.place_name || null,
    image_width: doc.photo_metadata?.image_width || doc.image_width || null,
    image_height: doc.photo_metadata?.image_height || doc.image_height || null,
  }
}

const deleteDocument = (id) => {
  docToDelete.value = id
  showDeleteConfirm.value = true
}

const confirmDelete = async () => {
  try {
    await api.delete(`/api/photos/${docToDelete.value}`)
    uploadedDocs.value = uploadedDocs.value.filter(d => d.id !== docToDelete.value)
    toast.success('Photo deleted')
  } catch {
    toast.error('Delete failed')
  } finally {
    showDeleteConfirm.value = false
    docToDelete.value = null
  }
}

// ─── Offline pending ───────────────────────────────────────────────────────────
const refreshPending = () => {
  pending.value = getQueuedPhotos(clientId).map(item => ({ ...item, preview: item.data_url }))
}

const queueDuplicate = (item, metadata, original_name) => {
  if (duplicateConflicts.value.some(d => d.id === item.id)) return
  duplicateConflicts.value.push({
    id: item.id,
    fileName: item.fileName,
    blob: item.blob,
    fileType: item.fileType,
    metadata,
    original_name,
  })
}

const removeStagedById = (id) => { staged.value = staged.value.filter(i => i.id !== id) }
const clearDuplicate = (id) => { duplicateConflicts.value = duplicateConflicts.value.filter(i => i.id !== id) }

// ─── Camera capture ────────────────────────────────────────────────────────────
const capture = async () => {
  if (busy.value || !gpsReady.value) return
  busy.value = true
  capturing.value = true

  try {
    // Open camera + get GPS in parallel — don't wait for GPS before camera opens
    const [photoResult, locationResult] = await Promise.allSettled([
      Camera.getPhoto({
        quality: 85,
        resultType: CameraResultType.Uri,
        source: CameraSource.Camera,
      }),
      gpsManager.getLocation({ timeout: 8000, enableHighAccuracy: true }),
    ])

    // If user cancelled or camera failed
    if (photoResult.status === 'rejected') {
      if (photoResult.reason?.message !== 'User cancelled photos app') {
        toast.error(photoResult.reason?.message || 'Capture failed')
      }
      return
    }

    const resolvedLocation = locationResult.status === 'fulfilled' ? locationResult.value : null
    location.value = resolvedLocation

    const photo = photoResult.value
    const res = await fetch(photo.webPath)
    const blob = await res.blob()

    // Extract EXIF from blob (works on Android, mostly stripped on iOS)
    let exif = {}
    try {
      exif = await exifr.parse(blob, {
        pick: ['DateTimeOriginal', 'DateTime', 'GPSLatitude', 'GPSLongitude', 'Make', 'Model', 'Software'],
      }) || {}
    } catch {
      exif = {}
    }

    const dataUrl = await new Promise((resolve, reject) => {
      const reader = new FileReader()
      reader.onload = () => resolve(String(reader.result || ''))
      reader.onerror = () => reject(reader.error)
      reader.readAsDataURL(blob)
    })

    // Prefer EXIF GPS, fall back to device GPS
    const metadata = {
      latitude: exif?.GPSLatitude ?? resolvedLocation?.latitude ?? '',
      longitude: exif?.GPSLongitude ?? resolvedLocation?.longitude ?? '',
      accuracy: resolvedLocation?.accuracy ?? '',
      camera_make: exif?.Make || '',
      camera_model: exif?.Model || '',
      software: exif?.Software || '',
      taken_at: exif?.DateTimeOriginal ? new Date(exif.DateTimeOriginal).toISOString() : '',
      modified_at: exif?.DateTime ? new Date(exif.DateTime).toISOString() : '',
      raw_exif: exif,
    }

    staged.value.push({
      id: `staged-${Date.now()}-${Math.random().toString(16).slice(2)}`,
      preview: dataUrl,
      blob,
      metadata,
      fileName: `camera-${Date.now()}.jpg`,
      fileType: blob.type || 'image/jpeg',
    })

    toast.success(`Photo ${staged.value.length} added${resolvedLocation ? ' 📍' : ' (no GPS)'}`)

  } catch (e) {
    if (e?.message !== 'User cancelled photos app') {
      toast.error(e?.message || 'Capture failed')
    }
  } finally {
    busy.value = false
    capturing.value = false
  }
}

const removeStaged = (id) => { staged.value = staged.value.filter(i => i.id !== id) }
const clearAll = () => {
  staged.value = []
  duplicateConflicts.value = []
  suspiciousOpen.value = []
  duplicateOpen.value = []
  uploadProgress.value = { done: 0, total: 0 }
}
const previewPhoto = (item) => { previewItem.value = item }

// ─── Upload all staged ─────────────────────────────────────────────────────────
const uploadAll = async () => {
  if (!staged.value.length || busy.value) return
  busy.value = true
  uploading.value = true
  uploadProgress.value = { done: 0, total: staged.value.length }

  const toUpload = [...staged.value]
  const failed = []

  for (const item of toUpload) {
    try {
      const geoMeta = item.metadata || {}
      const sha256 = await hashFile(item.blob)

      const exifPayload = {
        taken_at: geoMeta.taken_at || '',
        modified_at: geoMeta.modified_at || '',
        gps_latitude: String(geoMeta.latitude || ''),
        gps_longitude: String(geoMeta.longitude || ''),
        camera_make: geoMeta.camera_make || '',
        camera_model: geoMeta.camera_model || '',
        software: geoMeta.software || '',
        ai_flagged: (!geoMeta.camera_make && !geoMeta.camera_model && !geoMeta.latitude && !geoMeta.taken_at) ? '1' : '0',
        raw_exif: JSON.stringify(geoMeta.raw_exif || {}),
      }

      if (navigator.onLine) {
        const file = new File([item.blob], item.fileName, { type: item.fileType })
        const formData = new FormData()
        formData.append('client_id', clientId)
        formData.append('files[]', file)
        formData.append('metadata[0][sha256]', sha256)
        formData.append('metadata[0][exif][taken_at]', exifPayload.taken_at)
        formData.append('metadata[0][exif][modified_at]', exifPayload.modified_at)
        formData.append('metadata[0][exif][gps_latitude]', exifPayload.gps_latitude)
        formData.append('metadata[0][exif][gps_longitude]', exifPayload.gps_longitude)
        formData.append('metadata[0][exif][camera_make]', exifPayload.camera_make)
        formData.append('metadata[0][exif][camera_model]', exifPayload.camera_model)
        formData.append('metadata[0][exif][software]', exifPayload.software)
        formData.append('metadata[0][exif][ai_flagged]', exifPayload.ai_flagged)
        formData.append('metadata[0][exif][raw_exif]', exifPayload.raw_exif)
        formData.append('metadata[0][latitude]', String(geoMeta.latitude || ''))
        formData.append('metadata[0][longitude]', String(geoMeta.longitude || ''))
        if (geoMeta.accuracy) formData.append('metadata[0][location_accuracy]', String(geoMeta.accuracy))
        await api.post('/api/photos', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
      } else {
        const file = new File([item.blob], item.fileName, { type: item.fileType })
        await enqueuePhoto({ clientId, file, metadata: { sha256, ...geoMeta, exif: exifPayload } })
      }

      removeStagedById(item.id)
      uploadProgress.value.done++

    } catch (e) {
      if (e.response?.status === 409) {
        queueDuplicate(item, { sha256: await hashFile(item.blob), ...item.metadata }, e.response.data?.original_name)
        uploadProgress.value.done++
        continue
      }
      failed.push(item)
      uploadProgress.value.done++
    }
  }

  await fetchUploaded()
  refreshPending()

  if (failed.length === 0) {
    toast.success(`All ${toUpload.length} photos uploaded!`)
    uploadProgress.value = { done: 0, total: 0 }
  } else {
    toast.error(`${failed.length} photo(s) failed — saved for offline sync`)
  }

  busy.value = false
  uploading.value = false
}

// ─── Skip / upload duplicate ───────────────────────────────────────────────────
const skipDuplicate = (dup) => {
  removeStagedById(dup.id)
  clearDuplicate(dup.id)
}

const uploadDuplicateAnyway = async (dup) => {
  if (!dup) return
  busy.value = true
  uploading.value = true
  try {
    const geoMeta = dup.metadata || {}
    const sha256 = geoMeta.sha256 || await hashFile(dup.blob)

    const exifPayload = {
      taken_at: geoMeta.taken_at || '',
      modified_at: geoMeta.modified_at || '',
      gps_latitude: String(geoMeta.latitude || ''),
      gps_longitude: String(geoMeta.longitude || ''),
      camera_make: geoMeta.camera_make || '',
      camera_model: geoMeta.camera_model || '',
      software: geoMeta.software || '',
      ai_flagged: (!geoMeta.camera_make && !geoMeta.camera_model && !geoMeta.latitude && !geoMeta.taken_at) ? '1' : '0',
      raw_exif: JSON.stringify(geoMeta.raw_exif || {}),
    }

    const file = new File([dup.blob], dup.fileName, { type: dup.fileType })
    const formData = new FormData()
    formData.append('client_id', clientId)
    formData.append('force', '1')
    formData.append('files[]', file)
    formData.append('metadata[0][sha256]', sha256)
    formData.append('metadata[0][exif][taken_at]', exifPayload.taken_at)
    formData.append('metadata[0][exif][modified_at]', exifPayload.modified_at)
    formData.append('metadata[0][exif][gps_latitude]', exifPayload.gps_latitude)
    formData.append('metadata[0][exif][gps_longitude]', exifPayload.gps_longitude)
    formData.append('metadata[0][exif][camera_make]', exifPayload.camera_make)
    formData.append('metadata[0][exif][camera_model]', exifPayload.camera_model)
    formData.append('metadata[0][exif][software]', exifPayload.software)
    formData.append('metadata[0][exif][ai_flagged]', exifPayload.ai_flagged)
    formData.append('metadata[0][exif][raw_exif]', exifPayload.raw_exif)
    formData.append('metadata[0][latitude]', String(geoMeta.latitude || ''))
    formData.append('metadata[0][longitude]', String(geoMeta.longitude || ''))
    if (geoMeta.accuracy) formData.append('metadata[0][location_accuracy]', String(geoMeta.accuracy))

    await api.post('/api/photos', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
    skipDuplicate(dup)
    await fetchUploaded()
    refreshPending()
    toast.success('Photo uploaded')
  } catch (e) {
    toast.error(e.response?.data?.message || 'Upload failed')
  } finally {
    busy.value = false
    uploading.value = false
  }
}

// ─── Sync offline ──────────────────────────────────────────────────────────────
const syncNow = async () => {
  busy.value = true
  try {
    await syncQueuedPhotos(clientId)
    await fetchUploaded()
    refreshPending()
    toast.success('Synced')
  } catch {
    toast.error('Sync failed')
  } finally {
    busy.value = false
  }
}

const onOnline = async () => {
  await syncQueuedPhotos(clientId)
  await fetchUploaded()
  refreshPending()
}

// ─── Long press for mobile multi-select ───────────────────────────────────────
let longPressTimer = null
const onTouchStart = (id) => { longPressTimer = setTimeout(() => togglePhotoSelected(id), 500) }
const onTouchEnd = () => { if (longPressTimer) clearTimeout(longPressTimer) }

// ─── Lifecycle ─────────────────────────────────────────────────────────────────
onMounted(async () => {
  // Enforce GPS permission immediately on mount
  await checkGpsStatus()

  if (navigator.onLine) await syncQueuedPhotos(clientId)

  await fetchUploaded()
  refreshPending()
  window.addEventListener('online', onOnline)
})

onBeforeUnmount(() => window.removeEventListener('online', onOnline))
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>