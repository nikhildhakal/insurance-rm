<template>
    <div class="space-y-6 pb-10">
        <!-- Header Actions -->
        <div class="flex justify-start">
            <AppButton variant="secondary" size="sm" @click="goToPreliminaryReport">
                Go to Preliminary Report
            </AppButton>
        </div>

        <!-- Status Reports List -->
        <AppCard :title="'Status Reports for: ' + clientName">
            <AppTable :columns="tableColumns" :rows="reports" :show-search="false" :show-page-size="false"
                :default-page-size="10">
                <template #title="{ value }">
                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ value }}</span>
                </template>

                <template #report_date="{ value }">
                    <span class="text-gray-600 dark:text-gray-400">{{ formatDate(value) }}</span>
                </template>

                <template #actions="{ row }">
                    <div class="flex items-center justify-center gap-2">
                        <AppButton @click="editReport(row)" variant="primary" size="xs">
                            <Edit class="w-3 h-3 mr-1" /> Edit
                        </AppButton>
                        <AppButton @click="deleteReport(row.id)" variant="danger" size="xs">
                            <Trash2 class="w-3 h-3 mr-1" /> Delete
                        </AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>

        <!-- Add/Edit Form -->
        <AppCard :title="isEditing ? 'Edit Status Report' : 'Add Status Report'">
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <AppInput v-model="form.title" label="Status/Report Title" placeholder="Enter report title" />
                    <AppInput v-model="form.report_date" label="Report Date" type="date" />
                </div>

                <AppInput v-model="form.remarks" label="Remarks" type="textarea" :rows="2"
                    placeholder="Enter remarks" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Attachment Photos</label>
                        <AppInput type="file" multiple accept="image/*" @change="handleFileUpload" :key="`status_photo_${resetKey}`" />
                        <p class="text-[10px] text-gray-500 mt-1">{{ selectedFilesCount > 0 ? `${selectedFilesCount} files chosen` : 'No file chosen' }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Photos Preview</label>
                        <div class="flex flex-wrap gap-4 min-h-[100px] p-3 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-dashed border-gray-300 dark:border-gray-700">
                            <p v-if="form.photos.length === 0" class="text-xs text-gray-400 italic flex items-center justify-center w-full">No photos uploaded</p>
                            <div v-for="(photo, index) in form.photos" :key="index" class="relative group cursor-pointer"
                                @click="openPhotoModal(photo)">
                                <img :src="getPhotoSrc(photo)" @error="handleImageError" class="w-24 h-24 sm:w-32 sm:h-32 object-cover rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm" />
                                <button @click.stop="removePhoto(index)"
                                    class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full p-1 shadow-lg opacity-0 group-hover:opacity-100 transition-opacity">
                                    <X class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <AppButton v-if="isEditing" @click="resetForm" variant="secondary" size="md">
                        Cancel
                    </AppButton>
                    <AppButton @click="saveReport" variant="primary" :loading="saving" custom-class="px-8">
                        {{ isEditing ? 'Update Details' : 'Save Details' }}
                    </AppButton>
                </div>
            </div>
        </AppCard>

        <!-- Photo Preview Modal with Metadata (same style as UploadPhoto) -->
        <Teleport to="body">
            <Transition name="fade">
                <div v-if="selectedPhoto" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                    @click.self="closePhotoModal">
                    <div class="relative w-full max-w-5xl max-h-[90vh] flex flex-col md:flex-row bg-gray-900 rounded-xl overflow-hidden shadow-2xl">
                        <!-- Close -->
                        <button @click="closePhotoModal" class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white">
                            <X class="w-5 h-5" />
                        </button>

                        <!-- Image Viewer -->
                        <div class="flex-1 flex items-center justify-center p-6 bg-gray-950 overflow-auto">
                            <img :src="getPhotoSrc(selectedPhoto)" @error="handleImageError" class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg" alt="Photo" />
                        </div>

                        <!-- Properties Sidebar -->
                        <div class="w-full md:w-80 bg-white dark:bg-gray-900 border-t md:border-t-0 md:border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Photo Properties</h3>
                                <div class="space-y-5">
                                    <div v-if="resolvedMeta">
                                        <p>
                                            <span
                                                :class="resolvedMeta.ai_flagged ? 'inline-flex rounded-full bg-red-100 px-2 py-1 text-red-700 dark:bg-red-950/40 dark:text-red-200' : 'inline-flex rounded-full bg-gray-100 px-2 py-1 text-gray-700 dark:bg-gray-800 dark:text-gray-200 mb-2'">
                                                Edit/Modified: {{ resolvedMeta.ai_flagged ? 'Yes' : 'No' }}
                                            </span>
                                        </p>
                                        <div class="space-y-2 text-sm text-gray-900 dark:text-gray-100">
                                            <p class="break-all">File Name: {{ resolvedName }}</p>
                                            <p>Taken at: {{ resolvedMeta.taken_at ? formatMetadataDate(resolvedMeta.taken_at) : 'n/a' }}</p>
                                            <p>Camera: {{ [resolvedMeta.camera_make, resolvedMeta.camera_model].filter(Boolean).join(' ') || 'n/a' }}</p>
                                            <p>Location: {{ resolvedMeta.place_name || 'n/a' }}</p>
                                            <p v-if="resolvedMeta.ai_flagged"
                                                class="mt-2 text-xs text-amber-700 dark:text-amber-300 leading-relaxed">
                                                Photos shared through social media (WhatsApp, Messenger, etc.) may also
                                                trigger this flag.
                                                To avoid this, upload directly from your mobile camera or share via
                                                Gmail.
                                            </p>
                                        </div>
                                    </div>
                                    <div v-else>
                                        <p class="text-gray-500">No metadata available for this photo.</p>
                                    </div>
                                </div>
                            </div>
                            <!-- Add a Close button at the bottom of the sidebar -->
                            <div class="p-6 border-t border-gray-200 dark:border-gray-800">
                                <AppButton variant="secondary" class="w-full" @click="closePhotoModal">
                                    Close
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Confirm Modal -->
        <AppTeleport v-model="showConfirmModal" title="Confirm Action" size="sm" @close="showConfirmModal = false">
            <p class="text-gray-700 dark:text-gray-300">{{ confirmMessage }}</p>
            <template #footer>
                <AppButton variant="secondary" @click="showConfirmModal = false">Cancel</AppButton>
                <AppButton variant="danger" @click="handleConfirm">Confirm</AppButton>
            </template>
        </AppTeleport>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Edit, Trash2, X } from 'lucide-vue-next'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'
import * as exifr from 'exifr'
import AppCard from '../ui/AppCard.vue'
import AppInput from '../ui/AppInput.vue'
import AppButton from '../ui/AppButton.vue'
import AppTable from '../ui/AppTable.vue'
import AppTeleport from '../ui/AppTeleport.vue'

const props = defineProps({
    clientId: { type: [String, Number], required: true },
    clientName: { type: String, default: '' }
})

const reports = ref([])
const loading = ref(false)
const saving = ref(false)
const isEditing = ref(false)
const selectedFilesCount = ref(0)
const resetKey = ref(0)

const showConfirmModal = ref(false)
const confirmMessage = ref('')
let confirmAction = null

const selectedPhoto = ref(null)

// ─── EXIF helpers ──────────────────────────

const extractMeta = async (file) => {
    try {
        return await exifr.parse(file, {
            pick: ['DateTimeOriginal', 'DateTime', 'GPSLatitude', 'GPSLongitude', 'Make', 'Model', 'Software'],
        }) || {}
    } catch {
        return {}
    }
}

const isAiFlagged = (exif) => !exif?.Make && !exif?.Model && !exif?.GPSLatitude && !exif?.DateTimeOriginal

const buildExifPayload = (exif) => ({
    taken_at: exif?.DateTimeOriginal ? new Date(exif.DateTimeOriginal).toISOString() : '',
    modified_at: exif?.DateTime ? new Date(exif.DateTime).toISOString() : '',
    gps_latitude: exif?.GPSLatitude ?? '',
    gps_longitude: exif?.GPSLongitude ?? '',
    camera_make: exif?.Make || '',
    camera_model: exif?.Model || '',
    software: exif?.Software || '',
    ai_flagged: isAiFlagged(exif),
    place_name: '',
})

const toDecimal = (coord) => {
    if (!coord) return null
    if (typeof coord === 'string' && coord.includes(',')) {
        coord = coord.split(',').map(n => parseFloat(n.trim()))
    }
    if (Array.isArray(coord) && coord.length >= 3) {
        return coord[0] + (coord[1] / 60) + (coord[2] / 3600)
    }
    return parseFloat(coord)
}

const reverseGeocode = async (lat, lng) => {
    if (!lat || !lng) return ''
    try {
        const dLat = toDecimal(lat)
        const dLng = toDecimal(lng)
        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${dLat}&lon=${dLng}&format=json&zoom=16&addressdetails=1`, {
            headers: { 'Accept-Language': 'en' }
        })
        const data = await res.json()
        return data?.display_name || ''
    } catch {
        return ''
    }
}

// ─── Resolved metadata for the modal ──────────────────────────────────────────

const resolvedMeta = computed(() => {
    if (!selectedPhoto.value) return null
    return selectedPhoto.value.photo_metadata || null
})

const resolvedName = computed(() => {
    if (!selectedPhoto.value) return 'Photo'
    return selectedPhoto.value.original_name || 'Photo'
})

// ─── Image Error Fallback ─────────────────────────────────────────────────────

function handleImageError(event) {
    // Shows a generic image placeholder SVG for unsupported types (like .heic)
    event.target.src = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNCIgaGVpZ2h0PSIyNCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9IiM5Y2EzYWYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cmVjdCB4PSIzIiB5PSIzIiB3aWR0aD0iMTgiIGhlaWdodD0iMTgiIHJ4PSIyIiByeT0iMiI+PC9yZWN0PjxjaXJjbGUgY3g9IjguNSIgY3k9IjguNSIgcj0iMS41Ij48L2NpcmNsZT48cG9seWxpbmUgcG9pbnRzPSIyMSAxNSAxNiAxMCA1IDIxIj48L3BvbHlsaW5lPjwvc3ZnPg=='
    event.target.classList.add('p-8', 'opacity-50')
}

// ─── Modal helpers ────────────────────────────────────────────────────────────

const openPhotoModal = (photo) => {
    selectedPhoto.value = photo
    document.body.style.overflow = 'hidden'
}

const closePhotoModal = () => {
    selectedPhoto.value = null
    document.body.style.overflow = ''
}

const getPhotoSrc = (photo) => {
    if (!photo) return ''
    if (typeof photo === 'string') return photo
    return photo.url || photo.file_url || photo.file_path || ''
}

const formatMetadataDate = (dateStr) => {
    if (!dateStr) return ''
    return new Date(dateStr).toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}

// ─── Confirm dialog helpers ───────────────────────────────────────────────────

const askConfirm = (message, action) => {
    confirmMessage.value = message
    confirmAction = action
    showConfirmModal.value = true
}

const handleConfirm = () => {
    showConfirmModal.value = false
    if (confirmAction) confirmAction()
}

const tableColumns = [
    { key: 'title', label: 'Report Title', align: 'center', sortable: false },
    { key: 'report_date', label: 'Report Date', align: 'center', sortable: false },
    { key: 'remarks', label: 'Remarks', align: 'center', sortable: false },
    { key: 'actions', label: 'Actions', align: 'center', sortable: false }
]

const form = ref({
    id: null,
    title: '',
    report_date: '',
    remarks: '',
    photos: []
})

const resetForm = () => {
    form.value = { id: null, title: '', report_date: '', remarks: '', photos: [] }
    isEditing.value = false
    selectedFilesCount.value = 0
    resetKey.value++
}

const formatDate = (dateString) => {
    if (!dateString) return ''
    const date = new Date(dateString)
    return date.toISOString().split('T')[0]
}

const fetchReports = async () => {
    loading.value = true
    try {
        const { data } = await api.get(`/api/status-reports/${props.clientId}`)
        reports.value = data
    } catch (error) {
        console.error('Error fetching reports:', error)
        toast.error('Failed to load status reports')
    } finally {
        loading.value = false
    }
}

const saveReport = async () => {
    if (!form.value.title || !form.value.report_date) {
        toast.warning('Title and Date are required')
        return
    }

    saving.value = true
    try {
        await api.post(`/api/status-reports/${props.clientId}`, form.value)
        toast.success(isEditing.value ? 'Report updated successfully' : 'Report added successfully')
        resetForm()
        fetchReports()
    } catch (error) {
        console.error('Error saving report:', error)
        toast.error('Failed to save status report')
    } finally {
        saving.value = false
    }
}

const editReport = (report) => {
    isEditing.value = true
    form.value = {
        id: report.id,
        title: report.title,
        report_date: report.report_date.split('T')[0],
        remarks: report.remarks || '',
        photos: report.photos || []
    }
    const formElement = document.querySelector('.pt-4')
    if (formElement) formElement.scrollIntoView({ behavior: 'smooth' })
}

const deleteReport = async (id) => {
    askConfirm('Are you sure you want to delete this report?', async () => {
        try {
            await api.delete(`/api/status-reports/${id}`)
            toast.success('Report deleted successfully')
            fetchReports()
        } catch {
            toast.error('Failed to delete report')
        }
    })
}

const handleFileUpload = async (event) => {
    const files = event.target.files
    if (!files || files.length === 0) return
    selectedFilesCount.value = files.length

    for (let i = 0; i < files.length; i++) {
        const file = files[i]

        const exif = await extractMeta(file)
        const metadata = buildExifPayload(exif)

        if (metadata.gps_latitude && metadata.gps_longitude) {
            metadata.place_name = await reverseGeocode(metadata.gps_latitude, metadata.gps_longitude)
        }

        const reader = new FileReader()
        reader.onload = (e) => {
            form.value.photos.push({
                url: e.target.result,
                original_name: file.name,
                photo_metadata: metadata
            })
        }
        reader.readAsDataURL(file)
    }
}

const removePhoto = (index) => {
    form.value.photos.splice(index, 1)
}

const goToPreliminaryReport = () => {
    toast.info('Go to Preliminary Report - Link will be active soon')
}

const handleKeydown = (e) => {
    if (e.key === 'Escape' && selectedPhoto.value) {
        closePhotoModal()
    }
}

onMounted(() => {
    fetchReports()
    window.addEventListener('keydown', handleKeydown)
})

import { onUnmounted } from 'vue'
onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown)
})
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>