<template>
    <div class="space-y-6">

        <!-- ───────────────────────────────────────────────
             Uploaded Documents Section
        ─────────────────────────────────────────────────── -->
        <div v-if="uploadedDocuments.length > 0"
            class="w-full bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Uploaded documents</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Previously uploaded files grouped by category.
                </p>
            </div>

            <div class="p-4 md:p-5">
                <div class="grid grid-cols-2 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                    <div v-for="(docs, category) in groupedDocuments" :key="category" class="min-w-0">
                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                            {{ formatCategory(category) }}
                        </h3>

                        <div class="flex flex-wrap gap-3">
                            <div v-for="doc in docs" :key="doc.id" class="relative group">

                                <!-- Image thumbnail -->
                                <!-- Image thumbnail -->
                                <div v-if="isImageType(doc.file_type)" @click="openDocumentModal(doc)"
                                    class="w-24 h-24 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                                    <img :src="getFileUrl(doc)" class="w-full h-full object-cover"
                                        :alt="doc.original_name"
                                        @error="($event) => onUploadedImageError($event, doc)" />
                                </div>

                                <!-- PDF / other file icon -->
                                <div v-else @click="openDocumentModal(doc)"
                                    class="w-24 h-24 rounded-lg border border-gray-200 dark:border-gray-700 flex flex-col items-center justify-center bg-gray-50 dark:bg-gray-800 p-2 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all">
                                    <FileText class="w-8 h-8 mb-1" :class="{
                                        'text-red-500': getFileIconType(doc.file_type) === 'pdf',
                                        'text-green-500': getFileIconType(doc.file_type) === 'excel',
                                        'text-blue-500': getFileIconType(doc.file_type) === 'word',
                                        'text-gray-500': getFileIconType(doc.file_type) === 'file',
                                    }" />
                                    <span
                                        class="text-[10px] text-gray-600 dark:text-gray-400 text-center truncate w-full">
                                        {{ doc.original_name }}
                                    </span>
                                </div>

                                <!-- Delete button -->
                                <button @click.stop="deleteDocument(doc.id)"
                                    class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-200 hover:bg-red-600 shadow-md z-10"
                                    title="Delete document">
                                    <X class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────
             Document Preview Modal
        ─────────────────────────────────────────────────── -->
        <Teleport to="body">
            <Transition name="fade">
                <div v-if="selectedDocument" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                    @click.self="closeDocumentModal">
                    <div
                        class="relative w-full max-w-6xl max-h-[90vh] flex flex-col md:flex-row bg-gray-900 rounded-xl overflow-hidden shadow-2xl">

                        <!-- Close button -->
                        <button @click="closeDocumentModal"
                            class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors">
                            <X class="w-5 h-5" />
                        </button>

                        <!-- Document Viewer -->
                        <div
                            class="flex-1 flex flex-col items-center justify-center p-6 bg-gray-950 overflow-auto gap-4 min-h-[400px]">

                            <template v-if="selectedDocument && isImageFile(selectedDocument)">
                                <img :src="getDocumentContent(selectedDocument)"
                                    class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg"
                                    :alt="selectedDocument.original_name" @error="onModalImageError" />
                            </template>

                            <template v-else-if="selectedDocument && isPdfFile(selectedDocument)">
                                <iframe :src="getDocumentContent(selectedDocument)"
                                    class="w-full h-[70vh] rounded-lg border-0 bg-gray-800" frameborder="0"></iframe>
                            </template>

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
                        <div
                            class="w-full md:w-80 bg-white dark:bg-gray-900 border-t md:border-t-0 md:border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">
                                    Document Properties
                                </h3>

                                <div class="space-y-5" v-if="selectedDocument">

                                    <!-- File Name -->
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File
                                            Name</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100 break-all">{{
                                            selectedDocument.original_name }}</p>
                                    </div>

                                    <!-- Photo Taken (from EXIF) -->
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Photo
                                            Taken</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ selectedDocument.exif_data?.DateTimeOriginal
                                                || selectedDocument.exif_data?.CreateDate
                                                || '—' }}
                                        </p>
                                    </div>

                                    <!-- Camera (from EXIF) -->
                                    <div v-if="selectedDocument.exif_data?.Make || selectedDocument.exif_data?.Model">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Camera</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ [selectedDocument.exif_data?.Make,
                                            selectedDocument.exif_data?.Model].filter(Boolean).join(' ')
                                            }}
                                        </p>
                                    </div>

                                    <!-- Software (from EXIF) -->
                                    <div v-if="selectedDocument.exif_data?.Software">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Software</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ selectedDocument.exif_data.Software }}
                                        </p>
                                    </div>

                                    <!-- GPS Location (from EXIF) -->
                                    <div v-if="selectedDocument.exif_data?.GPSLatitude">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Location</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ selectedDocument.exif_data.GPSLatitude }}, {{
                                                selectedDocument.exif_data.GPSLongitude }}
                                        </p>
                                    </div>

                                    <!-- File Size -->
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File
                                            Size</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                            formatFileSize(selectedDocument.file_size) }}</p>
                                    </div>

                                    <!-- Type -->
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Type
                                        </p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                            selectedDocument.file_type ||
                                            getFileType(selectedDocument) }}</p>
                                    </div>

                                    <!-- Category -->
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Category</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                            formatCategory(selectedDocument.category) }}</p>
                                    </div>

                                    <!-- Uploaded -->
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Uploaded</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ selectedDocument.uploaded_at ? formatDate(selectedDocument.uploaded_at) :
                                                'Not yet saved' }}
                                        </p>
                                    </div>

                                    <!-- Modified (from EXIF) -->
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Modified</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ selectedDocument.exif_data?.ModifyDate || '—' }}
                                        </p>
                                    </div>

                                    <!-- Dimensions -->
                                    <div v-if="isImageFile(selectedDocument) && selectedDocument.image_width">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Dimensions</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ selectedDocument.image_width || '—' }} × {{ selectedDocument.image_height
                                                || '—' }} px
                                        </p>
                                    </div>

                                    <!-- Integrity Check -->
                                    <div v-if="selectedDocument && !selectedDocument.isPreview">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Integrity Check</p>
                                        <div v-if="selectedDocument.tamper_checked">
                                            <span v-if="selectedDocument.tamper_detected"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                                ⚠ Possibly Modified
                                            </span>
                                            <span v-else
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                                ✓ Original
                                            </span>
                                            <ul v-if="selectedDocument.tamper_detected && selectedDocument.tamper_reasons?.length"
                                                class="mt-2 space-y-1">
                                                <li v-for="reason in selectedDocument.tamper_reasons" :key="reason"
                                                    class="text-xs text-red-600 dark:text-red-400 flex items-start gap-1">
                                                    <span class="mt-0.5 shrink-0">•</span>
                                                    <span>{{ reason }}</span>
                                                </li>
                                            </ul>
                                        </div>
                                        <p v-else class="text-sm text-gray-400">Not checked</p>
                                    </div>

                                </div>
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
            <p class="text-gray-700 dark:text-gray-300">Are you sure you want to delete this document?</p>
            <template #footer>
                <AppButton variant="secondary" @click="showDeleteConfirm = false">Cancel</AppButton>
                <AppButton variant="danger" @click="confirmDeleteDocument">Delete</AppButton>
            </template>
        </AppTeleport>

        <!-- ───────────────────────────────────────────────
             Upload Form
        ─────────────────────────────────────────────────── -->
        <div class="rounded-2xl shadow-sm">
            <AppForm title="Document Management" subtitle="Upload and preview required customer documentation."
                submit-label="Upload All Documents" :loading="loading" :columns="2" max-width="full"
                @submit="handleSubmit" @cancel="handleReset">
                <template #fields>
                    <div v-if="errors.general" class="col-span-full">
                        <p class="text-sm text-red-500 flex items-center gap-1">
                            <AlertCircle class="w-4 h-4 flex-shrink-0" /> {{ errors.general }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Performa Invoice" hint="Multiple photos"
                            :error="errors.performa_invoice" :multiple="true" :key="`performa_invoice_${resetKey}`"
                            @change="handleFileChange('performa_invoice', $event)" />
                        <FilePreviewList :previews="filePreviews.performa_invoice"
                            @remove="removePreview('performa_invoice', $event)" @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Policies" hint="Multiple photos" :error="errors.policy"
                            :multiple="true" :key="`policy_${resetKey}`" @change="handleFileChange('policy', $event)" />
                        <FilePreviewList :previews="filePreviews.policy" @remove="removePreview('policy', $event)"
                            @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Claim Form" hint="Multiple photos" :error="errors.claim_form"
                            :multiple="true" :key="`claim_form_${resetKey}`"
                            @change="handleFileChange('claim_form', $event)" />
                        <FilePreviewList :previews="filePreviews.claim_form"
                            @remove="removePreview('claim_form', $event)" @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Police Report" hint="Multiple photos" :error="errors.police_report"
                            :multiple="true" :key="`police_report_${resetKey}`"
                            @change="handleFileChange('police_report', $event)" />
                        <FilePreviewList :previews="filePreviews.police_report"
                            @remove="removePreview('police_report', $event)" @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Muchulka" hint="Multiple photos" :error="errors.muchulka"
                            :multiple="true" :key="`muchulka_${resetKey}`"
                            @change="handleFileChange('muchulka', $event)" />
                        <FilePreviewList :previews="filePreviews.muchulka" @remove="removePreview('muchulka', $event)"
                            @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Quotation" hint="Multiple photos" :error="errors.quotation"
                            :multiple="true" :key="`quotation_${resetKey}`"
                            @change="handleFileChange('quotation', $event)" />
                        <FilePreviewList :previews="filePreviews.quotation" @remove="removePreview('quotation', $event)"
                            @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Driver License" hint="Front and Back scans"
                            :error="errors.driver_license" :multiple="true" :key="`driver_license_${resetKey}`"
                            @change="handleFileChange('driver_license', $event)" />
                        <FilePreviewList :previews="filePreviews.driver_license"
                            @remove="removePreview('driver_license', $event)" @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Bill Book" hint="All relevant pages" :error="errors.bill_book"
                            :multiple="true" :key="`bill_book_${resetKey}`"
                            @change="handleFileChange('bill_book', $event)" />
                        <FilePreviewList :previews="filePreviews.bill_book" @remove="removePreview('bill_book', $event)"
                            @preview="openPreviewModal" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <AppInput type="file" label="Miscellaneous" hint="Other supporting files"
                            :error="errors.miscellaneous" :multiple="true" :key="`miscellaneous_${resetKey}`"
                            @change="handleFileChange('miscellaneous', $event)" />
                        <FilePreviewList :previews="filePreviews.miscellaneous"
                            @remove="removePreview('miscellaneous', $event)" @preview="openPreviewModal" />
                    </div>

                    <template v-for="doc in additionalDocuments" :key="doc.id">
                        <div class="col-span-full">
                            <div
                                class="relative border border-gray-200 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800/50 p-5 mt-2">
                                <button type="button" @click="removeDocument(doc.id)"
                                    class="absolute top-3 right-3 inline-flex items-center justify-center w-6 h-6 rounded-full bg-red-100 hover:bg-red-200 text-red-500 hover:text-red-700 transition-colors"
                                    title="Remove document">
                                    <X class="w-3.5 h-3.5" />
                                </button>
                                <div class="grid grid-cols-2 gap-4 pr-6">
                                    <AppInput type="text" label="Document Heading"
                                        placeholder="e.g. Insurance Certificate, Medical Report..."
                                        v-model="doc.heading" :error="errors[`additional_${doc.id}_heading`]" />
                                    <div class="flex flex-col gap-2">
                                        <AppInput type="file" label="Choose Files"
                                            hint="Images, PDF, Excel, Word, TXT files (max 20MB each)" :multiple="true"
                                            :key="`additional_${doc.id}_${resetKey}`"
                                            :error="errors[`additional_${doc.id}_file`]"
                                            @change="handleAdditionalFileChange(doc.id, $event)" />
                                        <FilePreviewList :previews="doc.previews"
                                            @remove="removeAdditionalPreview(doc.id, $event)"
                                            @preview="openPreviewModal" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div class="col-span-full mt-2">
                        <button type="button" @click="addMoreDocument"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/20 dark:text-indigo-400 dark:hover:bg-indigo-900/40 rounded-lg border border-indigo-200 dark:border-indigo-800 transition-colors">
                            <Plus class="w-4 h-4" />
                            Add More Document
                        </button>
                    </div>
                </template>

                <template #submit-icon>
                    <Upload class="w-3.5 h-3.5" />
                </template>

                <template #before-cancel>
                    <AppButton type="button" variant="success" size="md" @click="openPublicUploadLink"
                        class="shrink-0 whitespace-nowrap">
                        <ExternalLink class="w-3.5 h-3.5 mr-1" />
                        Send Link 
                    </AppButton>
                </template>
                <template #cancel-label>Reset Form</template>
            </AppForm>
        </div>
    </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, onUnmounted, defineComponent, h } from 'vue'
import { Upload, Plus, X, Eye, FileText, AlertCircle, ExternalLink } from 'lucide-vue-next'
import AppForm from '@/components/ui/AppForm.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'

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
const uploadedDocuments = ref([])
const showDeleteConfirm = ref(false)
const documentToDelete = ref(null)

// Fixed-category file data + object-URL previews
const FIXED_FIELDS = ['performa_invoice', 'policy', 'claim_form', 'police_report', 'muchulka', 'quotation', 'driver_license', 'bill_book', 'miscellaneous']

const makeEmptyFiles = () => Object.fromEntries(FIXED_FIELDS.map(k => [k, []]))
const makeEmptyPreviews = () => Object.fromEntries(FIXED_FIELDS.map(k => [k, []]))

const files = ref(makeEmptyFiles())
const filePreviews = ref(makeEmptyPreviews())

// Dynamic additional documents
const additionalDocuments = ref([])
let nextDocId = 1

// ─── Helper Functions for File URLs ───────────────────────────────────────────

const getFileUrl = (doc) => {
    if (!doc) return ''

    if (doc.file_url && doc.file_url.startsWith('http')) {
        return doc.file_url
    }

    if (doc.file_path) {
        let cleanPath = doc.file_path
        if (cleanPath.startsWith('storage/')) {
            cleanPath = cleanPath.substring(8)
        }
        const baseUrl = import.meta.env.VITE_API_BASE_URL || window.location.origin
        return `${baseUrl}/storage/${cleanPath}`
    }

    if (doc.url) {
        return doc.url
    }

    return ''
}

const getDocumentContent = (doc) => {
    if (!doc) return ''
    if (doc.isPreview && doc.url) return doc.url
    return getFileUrl(doc)
}

// ─── Type checking helpers ────────────────────────────────────────────────────

const isImageType = (mimeOrExt) => {
    if (!mimeOrExt) return false
    const v = String(mimeOrExt).toLowerCase()
    return (
        v.startsWith('image/') ||
        ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].some(ext => v.endsWith(ext))
    )
}

const getFileIconType = (type) => {
    if (!type) return 'file'
    const value = String(type).toLowerCase()
    if (value.includes('pdf')) return 'pdf'
    if (value.includes('excel') || value.includes('spreadsheet') || value.includes('xls')) return 'excel'
    if (value.includes('word') || value.includes('document') || value.includes('doc')) return 'word'
    return 'file'
}

const isImageFile = (file) => {
    if (!file) return false
    if (file.isPreview) return file.isImage
    return isImageType(file.file_type)
}

const isPdfFile = (file) => {
    if (!file) return false
    if (file.isPreview) {
        return file.type === 'application/pdf' || file.name?.toLowerCase().endsWith('.pdf')
    }
    const type = (file.file_type || '').toLowerCase()
    const name = (file.original_name || '').toLowerCase()
    return type === 'application/pdf' || name.endsWith('.pdf')
}

const isOfficeFile = (file) => {
    if (!file) return false
    const type = (file.file_type || '').toLowerCase()
    const name = (file.original_name || '').toLowerCase()
    return type.includes('word') || type.includes('excel') || type.includes('spreadsheet') ||
        name.endsWith('.doc') || name.endsWith('.docx') || name.endsWith('.xls') || name.endsWith('.xlsx')
}

const getFileType = (file) => {
    if (file.isPreview) return file.type
    return file.file_type || 'application/octet-stream'
}

// ─── Formatting helpers ───────────────────────────────────────────────────────

const formatFileSize = (bytes) => {
    if (!bytes || bytes === 0) return '0 Bytes'
    const k = 1024
    const sizes = ['Bytes', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`
}

const formatDate = (dateString) => {
    if (!dateString) return '—'
    return `${formatAdDate(dateString)} ${new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}

const formatCategory = (category) => {
    if (!category) return ''
    return category.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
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
    FIXED_FIELDS.forEach(k => filePreviews.value[k].forEach(p => URL.revokeObjectURL(p.url)))
    additionalDocuments.value.forEach(doc => (doc.previews || []).forEach(p => URL.revokeObjectURL(p.url)))
}

// ─── Image error handlers ─────────────────────────────────────────────────────

const onUploadedImageError = (event, doc) => {
    console.error('[DocumentManagement] Failed to load image:', {
        file_path: doc.file_path,
        file_url: doc.file_url,
        original_name: doc.original_name
    })

    const cleanPath = doc.file_path?.replace(/^storage\//, '')
    const altUrl = `${window.location.origin}/storage/${cleanPath}`

    if (event.target.src !== altUrl && altUrl !== 'undefined/storage/undefined') {
        event.target.src = altUrl
        return
    }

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
    console.error('[DocumentManagement] Modal image failed to load')
    event.target.style.opacity = '0.15'
}

// ─── File change handlers ─────────────────────────────────────────────────────

const handleFileChange = (field, event) => {
    const selectedFiles = event.target.files
    if (!selectedFiles || selectedFiles.length === 0) return

    const existingFiles = files.value[field] || []
    const newFiles = Array.from(selectedFiles)
    files.value[field] = [...existingFiles, ...newFiles]

    const newPreviews = buildPreviews(selectedFiles)
    filePreviews.value[field] = [...filePreviews.value[field], ...newPreviews]

    event.target.value = ''
    if (errors.value[field]) errors.value[field] = null
}

const handleAdditionalFileChange = (docId, event) => {
    const selectedFiles = event.target.files
    if (!selectedFiles || selectedFiles.length === 0) return

    const doc = additionalDocuments.value.find(d => d.id === docId)
    if (!doc) return

    const existingFiles = doc.file || []
    const newFiles = Array.from(selectedFiles)
    doc.file = [...existingFiles, ...newFiles]

    const newPreviews = buildPreviews(selectedFiles)
    doc.previews = [...(doc.previews || []), ...newPreviews]

    event.target.value = ''
    if (errors.value[`additional_${docId}_file`]) errors.value[`additional_${docId}_file`] = null
}

const removePreview = (field, index) => {
    URL.revokeObjectURL(filePreviews.value[field][index].url)
    filePreviews.value[field].splice(index, 1)
    const remaining = filePreviews.value[field].map(p => p.file)
    files.value[field] = remaining
}

const removeAdditionalPreview = (docId, index) => {
    const doc = additionalDocuments.value.find(d => d.id === docId)
    if (!doc) return
    URL.revokeObjectURL(doc.previews[index].url)
    doc.previews.splice(index, 1)
    const remaining = doc.previews.map(p => p.file)
    doc.file = remaining
}

// ─── Preview Modal for unsaved files ─────────────────────────────────────────

const openPreviewModal = (preview) => {
    selectedDocument.value = preview
    document.body.style.overflow = 'hidden'
}

// ─── Document Modal for saved files ──────────────────────────────────────────

const openDocumentModal = (doc) => {
    const docWithUrl = {
        ...doc,
        isPreview: false,
        file_url: getFileUrl(doc)
    }
    selectedDocument.value = docWithUrl
    document.body.style.overflow = 'hidden'
}

const closeDocumentModal = () => {
    selectedDocument.value = null
    document.body.style.overflow = ''
}

// ─── Additional document management ──────────────────────────────────────────

const addMoreDocument = () => {
    additionalDocuments.value.push({ id: nextDocId++, heading: '', file: [], previews: [] })
}

const removeDocument = (docId) => {
    const doc = additionalDocuments.value.find(d => d.id === docId)
    if (doc) (doc.previews || []).forEach(p => URL.revokeObjectURL(p.url))
    additionalDocuments.value = additionalDocuments.value.filter(d => d.id !== docId)
    Object.keys(errors.value).forEach(key => {
        if (key.includes(`additional_${docId}`)) delete errors.value[key]
    })
}

// ─── Uploaded documents ───────────────────────────────────────────────────────

const groupedDocuments = computed(() => {
    const groups = {}
    uploadedDocuments.value.forEach(doc => {
        if (!groups[doc.category]) groups[doc.category] = []
        groups[doc.category].push(doc)
    })
    return groups
})

const fetchUploadedDocuments = async () => {
    try {
        const response = await api.get(`/api/clients/${props.clientId}/documents`)

        uploadedDocuments.value = response.data
    } catch (error) {
        console.error('Error fetching documents:', error)
    }
}

const deleteDocument = async (docId) => {
    showDeleteConfirm.value = true
    documentToDelete.value = docId
}

const confirmDeleteDocument = async () => {
    try {
        await api.delete(`/api/documents/${documentToDelete.value}`)
        uploadedDocuments.value = uploadedDocuments.value.filter(d => d.id !== documentToDelete.value)
        toast.success('Document deleted successfully')
        showDeleteConfirm.value = false
        documentToDelete.value = null
    } catch (error) {
        console.error('Error deleting document:', error)
        toast.error('Error deleting document')
    }
}

// ─── Form reset ───────────────────────────────────────────────────────────────

const handleReset = () => {
    revokeAll()
    files.value = makeEmptyFiles()
    filePreviews.value = makeEmptyPreviews()
    additionalDocuments.value = []
    nextDocId = 1
    errors.value = {}
    resetKey.value++
}

// ─── Send Link — opens PublicUploadDocuments page in a new tab ────────────────
const openPublicUploadLink = async () => {
    try {
        const response = await api.post(`/api/clients/${props.clientId}/generate-upload-link`)
        const token = response.data.token
        const base = window.location.origin
        // Routes to PublicUploadDocuments.vue via /upload/:clientId/:token (shorter token generated)
        const link = `${base}/upload/${props.clientId}/${token}`
        window.open(link, '_blank', 'noopener,noreferrer')
    } catch (error) {
        console.error('Failed to generate upload link:', error)
        alert('Failed to generate upload link. Please try again.')
    }
}

// ─── Submit ───────────────────────────────────────────────────────────────────

const handleSubmit = async () => {
    errors.value = {}
    loading.value = true

    try {
        let hasError = false
        additionalDocuments.value.forEach(doc => {
            if (!doc.heading.trim()) {
                errors.value[`additional_${doc.id}_heading`] = 'Document heading is required'
                hasError = true
            }
            if (!doc.file || doc.file.length === 0) {
                errors.value[`additional_${doc.id}_file`] = 'Please select at least one file'
                hasError = true
            }
        })
        if (hasError) { loading.value = false; return }

        const hasFixedFiles = Object.values(files.value).some(f => f && f.length > 0)
        const hasAdditionalFiles = additionalDocuments.value.length > 0 && additionalDocuments.value.some(doc => doc.file && doc.file.length > 0)
        if (!hasFixedFiles && !hasAdditionalFiles) {
            errors.value.general = 'Please select at least one file to upload'
            loading.value = false
            return
        }

        const formData = new FormData()
        formData.append('client_id', props.clientId)
        if (props.claimId) {
            formData.append('claim_id', props.claimId)
        }

        Object.entries(files.value).forEach(([category, fileArray]) => {
            if (!fileArray || fileArray.length === 0) return
            fileArray.forEach(file => {
                formData.append('files[]', file)
                formData.append('categories[]', category)
            })
        })

        additionalDocuments.value.forEach(doc => {
            if (!doc.file || doc.file.length === 0) return
            doc.file.forEach(f => {
                formData.append('files[]', f)
                formData.append('categories[]', doc.heading)
            })
        })

        await api.post('/api/documents', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })

        toast.success('Documents uploaded successfully')
        await fetchUploadedDocuments()
        handleReset()
    } catch (e) {
        if (e.response?.data?.errors) {
            errors.value = e.response.data.errors
        } else {
            errors.value.general = 'Failed to upload documents. Please try again.'
            toast.error('Error saving data')
        }
    } finally {
        loading.value = false
    }
}

// ─── Lifecycle ────────────────────────────────────────────────────────────────

onMounted(() => fetchUploadedDocuments())
onUnmounted(() => {
    revokeAll()
    document.body.style.overflow = ''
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
