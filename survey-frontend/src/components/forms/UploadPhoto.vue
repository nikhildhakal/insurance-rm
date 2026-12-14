<template>
    <div class="space-y-6">

        <!-- ───────────────────────────────────────────────
             Uploaded Photos Section
        ─────────────────────────────────────────────────── -->
        <div v-if="displayPhotos.length > 0"
            class="w-full bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="flex items-center justify-between gap-3 px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Uploaded Photos</h2>
                <button v-if="uploadedPhotos.length > 0" type="button"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-green-600 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-green-700"
                    @click.stop.prevent="openAiDetectionModal">
                    <Eye class="w-4 h-4" />
                    Check AI Detection
                </button>
            </div>

            <div>
            </div>

            <div class="p-4 md:p-5">
                <div class="flex flex-wrap gap-3">
                    <div v-for="doc in displayPhotos" :key="doc.id" class="relative group">
                        <!-- Image thumbnail -->
                        <div @click="openDocumentModal(doc)"
                            class="w-24 h-24 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                            <img :src="getFileUrl(doc)" class="w-full h-full object-cover" :alt="doc.original_name"
                                @error="($event) => onUploadedImageError($event, doc)" />
                        </div>

                        <!-- Delete button -->
                        <button @click.stop="deleteDocument(doc.id)"
                            class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-200 hover:bg-red-600 shadow-md z-10"
                            title="Delete photo">
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="uploadedPhotos.length > 0" class="px-4 md:px-5 pb-4 md:pb-5">
                <div
                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/60 px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">Map photo to a bill</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Link any uploaded photo to a bill number from Add Items.
                        </p>
                    </div>
                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                        <AppButton variant="success" size="sm" class="w-full sm:w-auto" :disabled="!claimId"
                            @click="openBillLinkModal">
                            <FileText class="w-4 h-4" />
                            Add Bill Details
                        </AppButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────
             Document Preview Modal – Shows document directly
        ─────────────────────────────────────────────────── -->
        <Teleport to="body">
            <Transition name="fade">
                <div v-if="selectedDocument"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 modal-avoid-keyboard"
                    @click.self="closeDocumentModal">
                    <div
                        class="relative w-full max-w-6xl max-h-[90vh] flex flex-col md:flex-row bg-gray-900 rounded-xl overflow-hidden shadow-2xl">
                        <!-- Close button -->
                        <!-- Delete button -->
                        <button @click="deleteDocument(selectedDocument.id); closeDocumentModal()"
                            class="absolute top-4 left-4 z-10 flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white rounded-full px-3 py-1.5 text-xs font-semibold">
                            🗑 Delete
                        </button>
                        <!-- Close button -->
                        <button @click="closeDocumentModal"
                            class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors">
                            <X class="w-5 h-5" />
                        </button>

                        <!-- Document Viewer – Main content area -->
                        <div
                            class="flex-1 flex flex-col items-center justify-center p-6 bg-gray-950 overflow-auto gap-4 min-h-[400px]">

                            <!-- Image Viewer -->
                            <template v-if="selectedDocument && isImageFile(selectedDocument)">
                                <img :src="getDocumentContent(selectedDocument)"
                                    class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg"
                                    :alt="selectedDocument.original_name" @error="onModalImageError" />

                                <!-- Actions for previewed (unsaved) files -->
                                <div v-if="selectedDocument && selectedDocument.isPreview"
                                    class="w-full flex items-center justify-center gap-3 mt-4">
                                    <AppButton variant="secondary" @click="retryPreview">Retry</AppButton>
                                    <AppButton variant="primary" @click="takeNext">Take Next</AppButton>
                                    <AppButton variant="success" @click="uploadNow" :loading="loading">Upload Now
                                    </AppButton>
                                </div>
                            </template>

                            <!-- PDF Viewer using iframe -->
                            <template v-else-if="selectedDocument && isPdfFile(selectedDocument)">
                                <iframe :src="getDocumentContent(selectedDocument)"
                                    class="w-full h-[70vh] rounded-lg border-0 bg-gray-800" frameborder="0"></iframe>
                            </template>

                            <!-- Office Documents (Word/Excel) -->
                            <template v-else-if="selectedDocument && isOfficeFile(selectedDocument)">
                                <div class="w-full text-center space-y-4">
                                    <FileText class="w-20 h-20 text-gray-400 mx-auto" />
                                    <p class="text-white text-lg">{{ selectedDocument.original_name }}</p>
                                    <p class="text-gray-400 text-sm">Preview not available for this file type.</p>
                                    <a :href="getDocumentContent(selectedDocument)" target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 rounded-lg text-white transition-colors">
                                        <ExternalLink class="w-4 h-4" />
                                        Open File in New Tab
                                    </a>
                                </div>
                            </template>

                            <!-- Fallback for other file types -->
                            <template v-else>
                                <div class="text-center space-y-4">
                                    <FileText class="w-20 h-20 text-gray-400 mx-auto" />
                                    <p class="text-white text-lg">{{ selectedDocument.original_name }}</p>
                                    <p class="text-gray-400 text-sm">Preview not available. Click below to open file.
                                    </p>
                                    <a :href="getDocumentContent(selectedDocument)" target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 rounded-lg text-white transition-colors">
                                        <Eye class="w-4 h-4" />
                                        Open File
                                    </a>
                                </div>
                            </template>
                        </div>

                        <!-- Properties Sidebar -->
                        <!-- Properties Sidebar -->
                        <div
                            class="w-full md:w-80 bg-white dark:bg-gray-900 border-t md:border-t-0 md:border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Photo Properties
                                </h3>
                                <div class="space-y-5">
                                    <div v-if="selectedDocument.photo_metadata">
                                        <p>
                                            <span
                                                :class="selectedDocument.photo_metadata.ai_flagged ? 'inline-flex rounded-full bg-red-100 px-2 py-1 text-red-700 dark:bg-red-950/40 dark:text-red-200' : 'inline-flex rounded-full bg-gray-100 px-2 py-1 text-gray-700 dark:bg-gray-800 dark:text-gray-200 mb-2'">
                                                Edit/Modifed: {{ selectedDocument.photo_metadata.ai_flagged ? 'Yes' :
                                                    'No' }}
                                            </span>
                                        </p>
                                        <div class="space-y-2 text-sm text-gray-900 dark:text-gray-100">
                                            <p class="break-all">File Name: {{ selectedDocument.original_name }}</p>

                                            <p>Taken at: {{ selectedDocument.photo_metadata.taken_at ?
                                                formatDate(selectedDocument.photo_metadata.taken_at) : 'n/a' }}</p>
                                            <p>Camera: {{ [selectedDocument.photo_metadata.camera_make,
                                            selectedDocument.photo_metadata.camera_model].filter(Boolean).join(' ')
                                                || 'n/a' }}</p>
                                            <p>Location: {{ selectedDocument.photo_metadata?.place_name || 'n/a' }}</p>
                                            <p v-if="selectedDocument.photo_metadata?.ai_flagged"
                                                class="mt-2 text-xs text-amber-700 dark:text-amber-300 leading-relaxed">
                                                Photos shared through social media (WhatsApp, Messenger, etc.) may also
                                                trigger this flag.
                                                To avoid this, upload directly from your mobile camera or share via
                                                Gmail.
                                            </p>
                                        </div>
                                    </div>

                                </div>
                            </div>
                            <div class="p-6 border-t border-gray-200 dark:border-gray-800">
                                <AppButton variant="secondary" class="w-full" @click="closeDocumentModal">
                                    Close
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ───────────────────────────────────────────────
             Delete Confirmation Modal
        ─────────────────────────────────────────────────── -->
        <AppTeleport v-model="showDeleteConfirm" title="Confirm Delete" size="sm" @close="showDeleteConfirm = false">
            <p class="text-gray-700 dark:text-gray-300">Are you sure you want to delete this photo?</p>
            <template #footer>
                <AppButton variant="secondary" @click="showDeleteConfirm = false">Cancel</AppButton>
                <AppButton variant="danger" @click="confirmDeleteDocument">Delete</AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="showAiDetectionModal" title="AI Detection" size="xl"
            @close="showAiDetectionModal = false">
            <div class="space-y-4">
                <div v-for="photo in uploadedPhotos" :key="photo.id"
                    class="grid grid-cols-1 gap-4 rounded-xl border border-gray-200 p-4 dark:border-gray-800 md:grid-cols-2">
                    <div>
                        <p class="mb-2 text-sm font-semibold text-gray-900 dark:text-white">Original</p>
                        <img :src="getFileUrl(photo)" :alt="photo.original_name"
                            class="max-h-72 w-full rounded-lg object-contain bg-gray-100 dark:bg-gray-800" />
                        <p class="mt-2 truncate text-xs text-gray-500 dark:text-gray-400">{{ photo.original_name }}</p>
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-semibold text-gray-900 dark:text-white">AI Detection</p>
                        <img v-if="photo.prediction?.processed_image_url"
                            :src="photo.prediction.processed_image_url" alt="AI detection result"
                            class="max-h-72 w-full rounded-lg border border-cyan-300 object-contain bg-gray-100 dark:border-cyan-800 dark:bg-gray-800" />
                        <div v-else
                            class="flex min-h-72 items-center justify-center rounded-lg border border-dashed border-gray-300 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            {{ photo.prediction?.status === 'failed' ? 'AI detection failed' : 'No AI detection image' }}
                        </div>
                    </div>
                </div>
            </div>
        </AppTeleport>

        <!-- ───────────────────────────────────────────────
             Bill Link Modal
        ─────────────────────────────────────────────────── -->
        <AppTeleport v-model="showBillLinkModal" title="Add Bill Details" size="xl" @close="closeBillLinkModal">
            <div class="space-y-4">
                <div v-if="billDetailsError"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-950/30 dark:text-red-300">
                    {{ billDetailsError }}
                </div>

                <div v-if="!claimId"
                    class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-200">
                    A claim ID is required to load bill details.
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Photos</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Select the photo you want to link.
                                </p>
                            </div>
                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                {{ uploadedPhotos.length }} total
                            </span>
                        </div>

                        <button v-for="photo in uploadedPhotos" :key="photo.id" type="button"
                            @click="selectBillPhoto(photo)" :class="[
                                'w-full flex items-center gap-3 rounded-xl border px-3 py-3 text-left transition-colors',
                                selectedBillPhoto?.id === photo.id
                                    ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950/30'
                                    : 'border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/60'
                            ]">
                            <div
                                class="w-14 h-14 shrink-0 rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                <img :src="getFileUrl(photo)" :alt="photo.original_name"
                                    class="w-full h-full object-cover" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                        {{ photo.original_name }}
                                    </p>
                                    <span v-if="photo.bill_no"
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        <FileText class="w-3 h-3" />
                                        {{ photo.bill_no }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                    {{ (photo.photo_metadata?.captured_at || photo.captured_at)
                                        ? formatDate(photo.photo_metadata?.captured_at || photo.captured_at)
                                        : 'No capture date' }}
                                </p>
                            </div>
                        </button>
                    </div>

                    <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
                        <div v-if="selectedBillPhoto" class="space-y-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-20 h-20 shrink-0 rounded-xl overflow-hidden bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                    <img :src="getFileUrl(selectedBillPhoto)" :alt="selectedBillPhoto.original_name"
                                        class="w-full h-full object-cover" />
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                                        {{ selectedBillPhoto.original_name }}
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ (selectedBillPhoto.photo_metadata?.captured_at ||
                                            selectedBillPhoto.captured_at)
                                            ? formatDate(selectedBillPhoto.photo_metadata?.captured_at ||
                                                selectedBillPhoto.captured_at)
                                            : 'No capture date available' }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Current bill:
                                        <span class="font-semibold text-gray-700 dark:text-gray-200">
                                            {{ selectedBillPhoto.bill_no || 'Unlinked' }}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            <AppSelect v-model="selectedBillNo" label="Bill Details" :options="billDetailOptions"
                                placeholder="Select a bill number"
                                :disabled="billDetailsLoading || billDetailOptions.length === 0 || !claimId"
                                :error="billDetailsLoading ? '' : billDetailsError"
                                :hint="billDetailsLoading ? 'Loading bill details…' : 'Changes are saved immediately.'"
                                @update:modelValue="handleBillSelectionChange" />

                            <div v-if="billDetailsLoading"
                                class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                                <Loader2 class="w-4 h-4 animate-spin" />
                                Loading bill details…
                            </div>

                            <div v-else-if="billDetailOptions.length === 0"
                                class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                No bill details found yet. Add items first, then return here to link photos.
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <AppButton variant="secondary" size="sm"
                                    :disabled="!selectedBillPhoto.bill_no && !selectedBillNo" :loading="savingBillLink"
                                    @click="clearBillLink">
                                    Clear Link
                                </AppButton>

                                <p class="text-xs text-gray-500 dark:text-gray-400 text-right">
                                    Links are stored on the photo record, so the mapping stays with the claim.
                                </p>
                            </div>
                        </div>

                        <div v-else
                            class="flex h-full min-h-[240px] items-center justify-center rounded-xl border border-dashed border-gray-300 dark:border-gray-700 px-4 text-sm text-gray-500 dark:text-gray-400">
                            Select a photo from the left to link it to a bill.
                        </div>
                    </div>
                </div>
            </div>
        </AppTeleport>

        <!-- ───────────────────────────────────────────────
             Upload Form
        ─────────────────────────────────────────────────── -->
        <div class="rounded-2xl shadow-sm">
            <AppForm title="Upload Photos" subtitle="Upload multiple photos for this customer."
                submit-label="Upload Photos" :loading="loading" :columns="1" max-width="full" @submit="handleSubmit"
                @cancel="handleReset">
                <template #fields>
                    <div v-if="errors.general" class="col-span-full">
                        <p class="text-sm text-red-500 flex items-center gap-1">
                            <AlertCircle class="w-4 h-4 flex-shrink-0" /> {{ errors.general }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Select Photos" hint="Multiple image files (JPG, PNG, GIF, etc.)"
                            :error="errors.files" :multiple="true" :key="`photo_upload_${resetKey}`"
                            @change="handleFileChange($event)" accept="image/*" />
                        <FilePreviewList :previews="filePreviews" @remove="removePreview($event)"
                            @preview="openPreviewModal" />

                    </div>
                </template>

                <template #submit-icon>
                    <Upload class="w-3.5 h-3.5" />
                </template>

                <template #cancel-label>Reset Form</template>
            </AppForm>
        </div>
    </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, onUnmounted, watch, defineComponent, h } from 'vue'
import { Upload, X, Eye, FileText, AlertCircle, ExternalLink, Loader2 } from 'lucide-vue-next'
import AppForm from '@/components/ui/AppForm.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { toast } from 'vue-sonner'
import * as exifr from 'exifr'
import api from '@/lib/axios'
import { getQueuedPhotos, removeQueuedPhoto, syncQueuedPhotos } from '@/lib/photoQueue'

// ─── Inline file preview list sub-component ───────────────────────────────────
const FilePreviewList = defineComponent({
    name: 'FilePreviewList',
    props: {
        previews: { type: Array, default: () => [] },
    },
    emits: ['remove', 'preview'],
    setup(props, { emit }) {
        const handlePreview = (preview) => {
            emit('preview', preview)
        }

        return () => {
            if (!props.previews || props.previews.length === 0) return null
            return h('div', { class: 'flex flex-wrap gap-2' },
                props.previews.map((p, i) =>
                    h('div', { key: i, class: 'relative group/preview' }, [
                        h('div', {
                            onClick: () => handlePreview(p),
                            class: 'w-20 h-20 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 flex items-center justify-center cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all',
                        }, [
                            p.isImage
                                ? h('img', { src: p.url, alt: p.name, class: 'w-full h-full object-cover' })
                                : h('div', { class: 'flex flex-col items-center justify-center p-1 w-full h-full' }, [
                                    h(FileText, {
                                        class: `
                                            w-7 h-7 mb-1
                                            ${p.type?.includes('pdf')
                                                ? 'text-red-500'
                                                : p.type?.includes('excel') ||
                                                    p.type?.includes('sheet')
                                                    ? 'text-green-500'
                                                    : p.type?.includes('word') ||
                                                        p.type?.includes('document')
                                                        ? 'text-blue-500'
                                                        : 'text-gray-500'
                                            }
                                        `
                                    }),
                                    h('span', { class: 'text-[9px] text-gray-500 dark:text-gray-400 truncate w-full text-center px-1' }, p.name),
                                ]),
                        ]),
                        h('button', {
                            type: 'button',
                            onClick: (e) => {
                                e.stopPropagation()
                                emit('remove', i)
                            },
                            class: 'absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover/preview:opacity-100 transition-all duration-150 hover:bg-red-600 shadow z-10',
                            title: 'Remove file',
                        }, [h(X, { class: 'w-3 h-3' })]),
                    ])
                )
            )
        }
    },
})

// ─── Props & emits ─────────────────────────────────────────────────────────────
const props = defineProps({
    clientId: { type: [String, Number], required: true },
    claimId: { type: [String, Number], default: null },
})
defineEmits(['cancel'])

// ─── State ─────────────────────────────────────────────────────────────────────
const resetKey = ref(0)
const loading = ref(false)
const errors = ref({})
const selectedDocument = ref(null)
const uploadedDocuments = ref([]) // All documents fetched
const uploadedPhotos = computed(() => uploadedDocuments.value.filter(doc => isImageFile(doc)))
const pendingPhotos = ref([])
const displayPhotos = computed(() => [...pendingPhotos.value, ...uploadedPhotos.value])
const showDeleteConfirm = ref(false)
const documentToDelete = ref(null)
const showBillLinkModal = ref(false)
const showAiDetectionModal = ref(false)
const billDetailsLoading = ref(false)
const savingBillLink = ref(false)
const billDetailsError = ref('')
const billDetails = ref([])
const selectedBillPhoto = ref(null)
const selectedBillNo = ref('')
const duplicateConflicts = ref([])
const suspiciousOpen = ref([])
const duplicateOpen = ref([])

const files = ref([]) // For new files to upload
const filePreviews = ref([]) // For new file previews

const openAiDetectionModal = () => {
    showAiDetectionModal.value = true
}

// ─── Helper Functions for File URLs (CRITICAL FIX) ────────────────────────────

/**
 * Get the full URL for a document - FIXED VERSION
 */
const getFileUrl = (doc) => {
    if (!doc) return ''

    // If the document has a file_url, use it
    if (doc.file_url) {
        return doc.file_url
    }

    // If we have a file_path, construct the URL
    if (doc.file_path) {
        // Remove any 'storage/' prefix if it exists twice
        let cleanPath = doc.file_path
        if (cleanPath.startsWith('storage/')) {
            cleanPath = cleanPath.substring(8)
        }

        // Get base URL from environment or window location
        const baseUrl = import.meta.env.VITE_API_BASE_URL || window.location.origin
        const url = `${baseUrl}/storage/${cleanPath}`

        return url
    }

    // Fallback for preview objects
    if (doc.url) {
        return doc.url
    }

    return ''
}

/**
 * Get document content for modal - FIXED VERSION
 */
const getDocumentContent = (doc) => {
    if (!doc) return ''

    // For preview objects
    if (doc.isPreview && doc.url) {
        return doc.url
    }

    // For saved documents
    return getFileUrl(doc)
}

// ─── Type checking helpers ───────────────────────────────────────────────────

const isImageType = (mimeOrExt) => {
    if (!mimeOrExt) return false
    const v = String(mimeOrExt).toLowerCase()
    return (
        v.startsWith('image/') ||
        ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].some(ext => v.endsWith(ext))
    )
}


const isImageFile = (file) => {
    if (!file) return false
    if (file.isPreview) return file.isImage
    return isImageType(file.photo_metadata?.file_type || file.file_type)
}

const isPdfFile = (file) => {
    if (!file) return false
    if (file.isPreview) {
        return file.type === 'application/pdf' || file.name?.toLowerCase().endsWith('.pdf')
    }
    const type = (file.photo_metadata?.file_type || file.file_type || '').toLowerCase()
    const name = (file.original_name || '').toLowerCase()
    return type === 'application/pdf' || name.endsWith('.pdf')
}

const isOfficeFile = (file) => {
    if (!file) return false
    const type = (file.photo_metadata?.file_type || file.file_type || '').toLowerCase()
    const name = (file.original_name || '').toLowerCase()
    return type.includes('word') || type.includes('excel') || type.includes('spreadsheet') ||
        name.endsWith('.doc') || name.endsWith('.docx') || name.endsWith('.xls') || name.endsWith('.xlsx')
}


const extractMeta = async (file) => exifr.parse(file, {
    pick: ['DateTimeOriginal', 'DateTime', 'GPSLatitude', 'GPSLongitude', 'Make', 'Model', 'Software'],
}) || {}

const hashFile = async (file) => {
    const buffer = await file.arrayBuffer()
    const digest = await crypto.subtle.digest('SHA-256', buffer)
    return Array.from(new Uint8Array(digest)).map(b => b.toString(16).padStart(2, '0')).join('')
}

const isAiFlagged = (exif) => !exif?.Make && !exif?.Model && !exif?.GPSLatitude && !exif?.DateTimeOriginal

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

const buildExifPayload = (exif) => ({
    taken_at: exif?.DateTimeOriginal ? new Date(exif.DateTimeOriginal).toISOString() : '',
    gps_latitude: toDecimal(exif?.GPSLatitude) ?? '',
    gps_longitude: toDecimal(exif?.GPSLongitude) ?? '',
    camera_make: exif?.Make || '',
    camera_model: exif?.Model || '',
    software: exif?.Software || '',
    ai_flagged: isAiFlagged(exif) ? '1' : '0',
    raw_exif: JSON.stringify(exif || {}),
    modified_at: exif?.DateTime ? new Date(exif.DateTime).toISOString() : '',

})

const buildUploadMetadata = async (file) => {
    const exif = await extractMeta(file)
    return {
        sha256: await hashFile(file),
        exif: buildExifPayload(exif),
    }
}

// ─── Formatting helpers ───────────────────────────────────────────────────────


const formatDate = (dateString) => {
    if (!dateString) return '—'
    return `${formatAdDate(dateString)} ${new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}







const formatCurrency = (value) => {
    const number = Number(value) || 0
    return number % 1 === 0 ? String(number) : number.toFixed(2)
}

const normalizeBillDetails = (items) => {
    const billMap = new Map()

    for (const item of Array.isArray(items) ? items : []) {
        const billNo = String(item?.bill_no || '').trim()
        if (!billNo) continue

        const key = billNo.toLowerCase()
        const existing = billMap.get(key) || {
            bill_no: billNo,
            item_names: [],
            total_amount: 0,
            types: new Set(),
        }

        if (item?.item_name) existing.item_names.push(String(item.item_name).trim())

        const amount = Number(item?.claimed_amount)
        if (Number.isFinite(amount)) existing.total_amount += amount

        if (item?.type) existing.types.add(String(item.type).toUpperCase())

        billMap.set(key, existing)
    }

    return Array.from(billMap.values()).sort((left, right) =>
        left.bill_no.localeCompare(right.bill_no, undefined, { numeric: true, sensitivity: 'base' })
    )
}

const buildBillDetailLabel = (detail) => {
    const pieces = []
    if (detail.item_names.length > 0) {
        pieces.push(detail.item_names.filter(Boolean).join(', '))
    }
    if (detail.types.size > 0) {
        pieces.push(Array.from(detail.types).join(' / '))
    }
    const amountText = formatCurrency(detail.total_amount)
    if (amountText !== '0') {
        pieces.push(`Claimed ${amountText}`)
    }

    return pieces.length > 0 ? `${detail.bill_no} — ${pieces.join(' • ')}` : detail.bill_no
}

const billDetailOptions = computed(() =>
    normalizeBillDetails(billDetails.value).map(detail => ({
        label: buildBillDetailLabel(detail),
        value: detail.bill_no,
    }))
)

const syncSelectedBillPhoto = () => {
    if (!selectedBillPhoto.value) return
    const latest = uploadedPhotos.value.find(photo => String(photo.id) === String(selectedBillPhoto.value.id))
    if (latest) {
        selectedBillPhoto.value = latest
        selectedBillNo.value = latest.bill_no || ''
    } else {
        selectedBillPhoto.value = null
        selectedBillNo.value = ''
    }
}

const selectBillPhoto = (photo) => {
    if (!photo) return
    selectedBillPhoto.value = photo
    selectedBillNo.value = photo.bill_no || ''
}

const fetchBillDetails = async () => {
    if (!props.claimId) {
        billDetails.value = []
        billDetailsError.value = ''
        return
    }

    billDetailsLoading.value = true
    billDetailsError.value = ''

    try {
        const response = await api.get(`/api/loss-assessment-items/${props.clientId}`, {
            params: { claim_id: props.claimId },
        })
        billDetails.value = Array.isArray(response.data) ? response.data : []
    } catch (error) {
        console.error('[UploadPhoto] Failed to load bill details:', error)
        billDetails.value = []
        billDetailsError.value = error.response?.data?.message || 'Unable to load bill details right now.'
    } finally {
        billDetailsLoading.value = false
    }
}

const openBillLinkModal = async () => {
    if (!props.claimId) {
        toast.error('Claim ID is required to load bill details.')
        return
    }

    showBillLinkModal.value = true

    if (!billDetails.value.length) {
        await fetchBillDetails()
    }

    if (!selectedBillPhoto.value && uploadedPhotos.value.length > 0) {
        selectBillPhoto(uploadedPhotos.value[0])
    } else {
        syncSelectedBillPhoto()
    }
}

const closeBillLinkModal = () => {
    showBillLinkModal.value = false
    selectedBillPhoto.value = null
    selectedBillNo.value = ''
    billDetailsError.value = ''
}

const persistBillLink = async (billNo) => {
    if (!selectedBillPhoto.value) return

    savingBillLink.value = true
    const photoId = selectedBillPhoto.value.id

    try {
        const { data } = await api.patch(`/api/photos/${photoId}/bill-link`, {
            bill_no: billNo || null,
        })

        const updatedPhoto = data.photo || {}
        uploadedDocuments.value = uploadedDocuments.value.map((photo) =>
            String(photo.id) === String(photoId)
                ? { ...photo, ...updatedPhoto }
                : photo
        )

        const refreshedPhoto = uploadedDocuments.value.find(photo => String(photo.id) === String(photoId))
        if (refreshedPhoto) {
            selectBillPhoto(refreshedPhoto)
        }

        toast.success(billNo ? 'Bill linked to photo successfully' : 'Bill link cleared')
    } catch (error) {
        console.error('[UploadPhoto] Failed to update bill link:', error)
        toast.error(error.response?.data?.message || 'Unable to update photo bill link.')
        await fetchUploadedDocuments()
        syncSelectedBillPhoto()
    } finally {
        savingBillLink.value = false
    }
}

const handleBillSelectionChange = async (value) => {
    if (!selectedBillPhoto.value) return
    const nextBillNo = value || ''
    selectedBillNo.value = nextBillNo
    await persistBillLink(nextBillNo)
}

const clearBillLink = async () => {
    if (!selectedBillPhoto.value) return
    if (!selectedBillPhoto.value.bill_no) return
    await persistBillLink('')
}

// ─── Preview helpers ──────────────────────────────────────────────────────────

const buildPreviews = (fileList) =>
    Array.from(fileList).map(f => ({
        name: f.name,
        type: f.type,
        url: URL.createObjectURL(f),
        isImage: f.type.startsWith('image/'),
        file: f,
        isPreview: true,
        file_size: f.size,
        original_name: f.name,
        category: 'unsaved',
        width: null,
        height: null
    }))

const revokeAll = () => {
    filePreviews.value.forEach(p => URL.revokeObjectURL(p.url))
}

const removeQueuedFile = (file) => {
    const index = files.value.findIndex(f => f === file || f.name === file.name)
    if (index !== -1) {
        URL.revokeObjectURL(filePreviews.value[index]?.url)
        files.value.splice(index, 1)
        filePreviews.value.splice(index, 1)
    }
    duplicateConflicts.value = duplicateConflicts.value.filter(item => item.file !== file)
}


// ─── Image error handlers (UPDATED) ───────────────────────────────────────────

const onUploadedImageError = (event, doc) => {
    console.error('[UploadPhoto] Failed to load image:', {
        file_path: doc.file_path,
        file_url: doc.file_url,
        original_name: doc.original_name
    })

    // Try alternative URL construction
    const cleanPath = doc.file_path?.replace(/^storage\//, '')
    const altUrl = `${window.location.origin}/storage/${cleanPath}`

    // Attempt to load with alternative URL if not already trying
    if (event.target.src !== altUrl && altUrl !== 'undefined/storage/undefined') {
        event.target.src = altUrl
        return
    }

    // Show fallback icon if still failing
    event.target.style.display = 'none'
    const parent = event.target.parentElement
    if (parent) {
        parent.innerHTML = `
            <div class="w-full h-full flex flex-col items-center justify-center p-2 bg-gray-100 dark:bg-gray-800">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span class="text-xs text-gray-500 text-center truncate w-full px-1">${doc.original_name || 'Image'}</span>
            </div>
        `
    }
}

const onModalImageError = (event) => {
    console.error('[UploadPhoto] Modal image failed to load')
    event.target.style.opacity = '0.15'
}

// ─── File change handlers ──────────────────────────────────────────────────────
const handleFileChange = (event) => {
    const selectedFiles = event.target.files
    if (!selectedFiles || selectedFiles.length === 0) return

    files.value = [...files.value, ...Array.from(selectedFiles)]
    filePreviews.value = [...filePreviews.value, ...buildPreviews(selectedFiles)]

    event.target.value = '' // Clear the input so the same file can be selected again
    if (errors.value.files) errors.value.files = null
}

const removePreview = (index) => {
    URL.revokeObjectURL(filePreviews.value[index].url)
    filePreviews.value.splice(index, 1)
    files.value.splice(index, 1)
}

// ─── Preview Modal for unsaved files ────────────────────────────────────────────
const openPreviewModal = (preview) => {
    selectedDocument.value = preview
    document.body.style.overflow = 'hidden'
}

// Retry (remove) a previewed file, keeping UI consistent
const retryPreview = () => {
    const idx = filePreviews.value.findIndex(p => p === selectedDocument.value)
    if (idx !== -1) removePreview(idx)
    closeDocumentModal()
}
//test comment
// Close preview modal and allow taking next photo without removing preview
const takeNext = () => {
    closeDocumentModal()
}

// Trigger immediate upload for pending files (uses existing handleSubmit)
const uploadNow = async () => {
    closeDocumentModal()
    await handleSubmit()
}

// ─── Document Modal for saved files (UPDATED) ─────────────────────────────────
const openDocumentModal = (doc) => {
    const docWithUrl = {
        ...doc,
        isPreview: false,
        file_url: getFileUrl(doc),
        captured_at: doc.photo_metadata?.captured_at || doc.captured_at || doc.created_at || null,
        latitude: doc.photo_metadata?.latitude ?? doc.latitude ?? null,
        longitude: doc.photo_metadata?.longitude ?? doc.longitude ?? null,
        location_accuracy: doc.photo_metadata?.location_accuracy ?? doc.location_accuracy ?? null,
    }
    selectedDocument.value = docWithUrl
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', handleDocumentKeydown)
}

const closeDocumentModal = () => {
    selectedDocument.value = null
    document.body.style.overflow = ''
    window.removeEventListener('keydown', handleDocumentKeydown)
}

const handleDocumentKeydown = (e) => {
    if (e.key === 'Escape' && selectedDocument.value) {
        closeDocumentModal()
    }
}

// ─── Uploaded documents fetching (UPDATED with debugging) ─────────────────────
const fetchUploadedDocuments = async () => {
    try {
        const response = await api.get(`/api/clients/${props.clientId}/photos`, {
            params: props.claimId ? { claim_id: props.claimId } : {},
        })
        uploadedDocuments.value = response.data
    } catch (error) {
        console.error('Error fetching photos:', error)
    }
}

const refreshPendingPhotos = () => {
    pendingPhotos.value = getQueuedPhotos(props.clientId).map(item => ({
        id: item.id,
        original_name: item.file_name,
        file_type: item.file_type,
        file_size: null,
        file_path: null,
        file_url: item.data_url,
        uploaded_at: item.metadata?.captured_at || item.created_at,
        captured_at: item.metadata?.captured_at || item.created_at,
        latitude: item.metadata?.latitude || null,
        longitude: item.metadata?.longitude || null,
        location_accuracy: item.metadata?.accuracy || null,
        category: 'pending',
        pending: true,
    }))
}

const deleteDocument = async (docId) => {
    const pending = pendingPhotos.value.find(d => String(d.id) === String(docId))
    if (pending) {
        removeQueuedPhoto(docId)
        refreshPendingPhotos()
        toast.success('Pending photo removed')
        return
    }
    showDeleteConfirm.value = true
    documentToDelete.value = docId
}

const confirmDeleteDocument = async () => {
    try {
        await api.delete(`/api/photos/${documentToDelete.value}`)
        uploadedDocuments.value = uploadedDocuments.value.filter(d => d.id !== documentToDelete.value)
        toast.success('Photo deleted successfully')
        showDeleteConfirm.value = false
        documentToDelete.value = null
    } catch (error) {
        console.error('Error deleting document:', error)
        toast.error('Error deleting photo')
    }
}

// ─── Form reset ────────────────────────────────────────────────────────────────
const handleReset = () => {
    revokeAll()
    files.value = []
    filePreviews.value = []
    duplicateConflicts.value = []
    suspiciousOpen.value = []
    duplicateOpen.value = []
    errors.value = {}
    resetKey.value++
}

// ─── Submit ────────────────────────────────────────────────────────────────────
const handleSubmit = async () => {
    errors.value = {}
    loading.value = true

    try {
        if (files.value.length === 0) {
            errors.value.files = 'Please select at least one photo to upload'
            loading.value = false
            return
        }
        if (!props.claimId) {
            errors.value.general = 'Claim ID is required to upload photos'
            toast.error(errors.value.general)
            loading.value = false
            return
        }

        const queue = [...files.value]
        let uploadedCount = 0

        for (const file of queue) {
            const preview = filePreviews.value.find(p => p.file === file || p.original_name === file.name)
            const metadata = await buildUploadMetadata(file)
            const extra = preview?.metadata || {}
            const lat = preview?.latitude ?? extra.latitude ?? ''
            const lon = preview?.longitude ?? extra.longitude ?? ''
            const place = preview?.place_name ?? extra.place_name ?? ''
            const captured = preview?.captured_at ?? extra.captured_at ?? ''
            const accuracy = preview?.location_accuracy ?? extra.accuracy ?? ''

            const formData = new FormData()
            formData.append('claim_id', props.claimId)
            formData.append('force', '1')
            formData.append('files[]', file)
            formData.append('metadata[0][sha256]', metadata.sha256)
            formData.append('metadata[0][exif][taken_at]', metadata.exif.taken_at)
            formData.append('metadata[0][exif][gps_latitude]', metadata.exif.gps_latitude)
            formData.append('metadata[0][exif][gps_longitude]', metadata.exif.gps_longitude)
            formData.append('metadata[0][exif][camera_make]', metadata.exif.camera_make)
            formData.append('metadata[0][exif][camera_model]', metadata.exif.camera_model)
            formData.append('metadata[0][exif][modified_at]', metadata.exif.modified_at)
            formData.append('metadata[0][exif][ai_flagged]', metadata.exif.ai_flagged)
            formData.append('metadata[0][exif][raw_exif]', metadata.exif.raw_exif)
            formData.append('metadata[0][latitude]', lat === null || lat === undefined ? '' : String(lat))
            formData.append('metadata[0][longitude]', lon === null || lon === undefined ? '' : String(lon))
            if (place) formData.append('metadata[0][place_name]', place)
            if (captured) formData.append('metadata[0][captured_at]', captured)
            if (accuracy) formData.append('metadata[0][location_accuracy]', String(accuracy))

            await api.post('/api/photos', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            })
            removeQueuedFile(file)
            uploadedCount++
        }

        if (uploadedCount > 0) toast.success('Photos uploaded successfully')
        await fetchUploadedDocuments()
        handleReset()
    } catch (e) {
        if (e.response?.data?.errors) {
            errors.value = e.response.data.errors
        } else {
            errors.value.general = 'Failed to upload photos. Please try again.'
            toast.error('Error saving data')
        }
    } finally {
        loading.value = false
    }
}



// ─── Lifecycle ─────────────────────────────────────────────────────────────────
const syncAndReload = async () => {
    if (navigator.onLine) await syncQueuedPhotos(props.clientId)
    await fetchUploadedDocuments()
    refreshPendingPhotos()
}

watch(
    () => [props.clientId, props.claimId],
    async () => {
        if (props.claimId) {
            await fetchBillDetails()
        } else {
            billDetails.value = []
            billDetailsError.value = ''
        }
    },
    { immediate: true }
)

watch(uploadedPhotos, () => {
    if (showBillLinkModal.value) {
        syncSelectedBillPhoto()
    }
})

onMounted(() => {
    syncAndReload()
    window.addEventListener('online', syncAndReload)
})
onUnmounted(() => {
    revokeAll()
    document.body.style.overflow = ''
    window.removeEventListener('online', syncAndReload)
})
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
