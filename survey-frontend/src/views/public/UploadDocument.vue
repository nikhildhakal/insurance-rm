<template>
    <div class="space-y-6">

        <!-- ───────────────────────────────────────────────
             Uploaded Documents Section
        ─────────────────────────────────────────────────── -->
        <div v-if="uploadedDocuments.length > 0"
            class="w-full bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Uploaded Documents</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Previously uploaded files grouped by category.
                </p>
            </div>

            <div class="p-4 md:p-5">
                <!-- Category blocks: keep heading on its own row, and fit multiple categories per row when space allows -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div v-for="(docs, category) in groupedDocuments" :key="category" class="min-w-0">
                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                            {{ formatCategory(category) }}
                        </h3>

                        <div class="flex flex-wrap gap-3">
                            <div v-for="doc in docs" :key="doc.id" class="relative group">
                                <!-- Image thumbnail -->
                                <!-- Image thumbnail -->
                                <div v-if="isImageType(doc.file_type)" @click="openDocumentModal(doc)"
                                    class="w-24 h-24 rounded-lg overflow-hidden border cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all bg-gray-100 dark:bg-gray-800 flex items-center justify-center relative"
                                    :class="doc.tamper_detected ? 'border-red-400' : 'border-gray-200 dark:border-gray-700'">
                                    <img :src="getFileUrl(doc)" class="w-full h-full object-cover"
                                        :alt="doc.original_name"
                                        @error="($event) => onUploadedImageError($event, doc)" />
                                    <div v-if="doc.tamper_detected"
                                        class="absolute bottom-0 left-0 right-0 bg-red-500/80 text-white text-[9px] text-center py-0.5 font-medium">
                                        ⚠ Modified
                                    </div>
                                    <div v-else-if="doc.tamper_checked"
                                        class="absolute bottom-0 left-0 right-0 bg-green-500/80 text-white text-[9px] text-center py-0.5 font-medium">
                                        ✓ Original
                                    </div>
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
             Document Preview Modal – Shows document directly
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

                        <!-- Document Viewer – Main content area -->
                        <div
                            class="flex-1 flex flex-col items-center justify-center p-6 bg-gray-950 overflow-auto gap-4 min-h-[400px]">

                            <!-- Image Viewer -->
                            <template v-if="selectedDocument && isImageFile(selectedDocument)">
                                <img :src="getDocumentContent(selectedDocument)"
                                    class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg"
                                    :alt="selectedDocument.original_name" @error="onModalImageError" />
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
                        <div
                            class="w-full md:w-80 bg-white dark:bg-gray-900 border-t md:border-t-0 md:border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">
                                    Document Properties
                                </h3>

                                <div class="space-y-5" v-if="selectedDocument">
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File
                                            Name</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100 break-all">{{
                                            selectedDocument.original_name }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Photo
                                            Taken</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">—</p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File
                                            Size</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                            formatFileSize(selectedDocument.file_size) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Type
                                        </p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                            selectedDocument.file_type ||
                                            getFileType(selectedDocument) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Category</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                            formatCategory(selectedDocument.category) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Uploaded</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                            selectedDocument.uploaded_at ?
                                                formatDate(selectedDocument.uploaded_at) : 'Not yet saved' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Modified</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">—</p>
                                    </div>
                                    <div v-if="selectedDocument && !selectedDocument.isPreview">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Integrity Check</p>
                                        <div v-if="selectedDocument.tamper_checked">
                                            <span v-if="selectedDocument.tamper_detected"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                                ⚠ Possibly Modified
                                            </span>
                                            <span v-else
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-yellow-100 dark:bg-yellow-900/40">
                                                <Clock class="w-5 h-5 text-yellow-600 dark:text-yellow-400" :stroke-width="2" />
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
                                    <div v-if="isImageFile(selectedDocument) && selectedDocument.width">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                            Dimensions</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            {{ selectedDocument.width || '—' }} × {{ selectedDocument.height || '—' }}
                                            px
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ───────────────────────────────────────────────
             Check Claim Status Toggle Button
        ─────────────────────────────────────────────────── -->
        <div class="flex justify-start">
            <button type="button" @click="toggleClaimStatus"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors shadow-sm">
                <Eye v-if="!showClaimStatus" class="w-4 h-4" />
                <EyeOff v-else class="w-4 h-4" />
                {{ showClaimStatus ? 'Hide Claim Status' : 'Check Claim Status' }}
            </button>
        </div>

        <!-- ───────────────────────────────────────────────
             Claim Status Display Card
        ─────────────────────────────────────────────────── -->
        <div v-if="showClaimStatus" class="rounded-2xl shadow-sm bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
            <div class="px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Claim Status</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Current claim progress and timeline
                </p>
            </div>

            <div class="p-4 md:p-5">
                <div v-if="claimStatusLoading" class="flex items-center justify-center py-8">
                    <div class="text-sm text-gray-500 dark:text-gray-400">Loading claim status...</div>
                </div>

                <div v-else-if="claimStatusError" class="flex items-center justify-center py-8">
                    <div class="text-sm text-red-500">{{ claimStatusError }}</div>
                </div>

                <div v-else-if="clientClaimStatus" class="space-y-6">
                    <!-- Claim Status Timeline - Grid Layout -->
                    <div v-if="claimStatusSteps.length > 0">
                        <!-- <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Claim Progress</h3> -->
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                            <div v-for="(step, index) in claimStatusSteps" :key="step.key"
                                class="flex flex-col items-center justify-center p-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/50 hover:border-indigo-300 dark:hover:border-indigo-700 transition-colors">
                                <!-- Status Icon -->
                                <div class="flex-shrink-0 mb-2">
                                    <span v-if="getStepStatus(step.key)"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-green-100 dark:bg-green-900/40">
                                        <Check class="w-5 h-5 text-green-600 dark:text-green-400" :stroke-width="2.5" />
                                    </span>
                                    <span v-else
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-yellow-100 dark:bg-yellow-900/40">
                                        <Clock class="w-5 h-5 text-yellow-600 dark:text-yellow-400" :stroke-width="2" />
                                    </span>
                                </div>

                                <!-- Step Label -->
                                <p class="text-xs font-medium text-gray-900 dark:text-gray-100 text-center mb-1">
                                    {{ step.label }}
                                </p>

                                <!-- Date, Duration, or Status -->
                                <template v-if="getStepStatus(step.key)">
                                    <!-- Completed step: show date -->
                                    <p class="text-[10px] text-gray-500 dark:text-gray-400 text-center">
                                        {{ formatStepDate(getStepDate(step.key)) }}
                                    </p>
                                </template>
                                <template v-else>
                                    <!-- Pending step: show duration -->
                                    <p v-if="getStepDuration(step.key, index)" 
                                        class="text-[10px] text-yellow-600 dark:text-yellow-400 text-center font-medium">
                                        {{ getStepDuration(step.key, index) }}
                                    </p>
                                    <span v-else
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400">
                                        Pending
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div v-else class="text-center py-6 text-sm text-gray-500 dark:text-gray-400">
                        No claim status information available
                    </div>
                </div>

                <div v-else class="text-center py-8 text-sm text-gray-500 dark:text-gray-400">
                    No claim status found for this client
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────
             Upload Form
             Removed fields: Performa Invoice, Policies, Claim Form, Police Report
             Removed button: Send Link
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

                    <!-- Performa Invoice  ✂ REMOVED -->
                    <!-- Policies          ✂ REMOVED -->
                    <!-- Claim Form        ✂ REMOVED -->
                    <!-- Police Report     ✂ REMOVED -->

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

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pr-6">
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

                <!-- Send Link button ✂ REMOVED -->

                <template #cancel-label>Reset Form</template>
            </AppForm>
        </div>
    </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, onUnmounted, defineComponent, h } from 'vue'
import { Upload, Plus, X, Eye, EyeOff, FileText, AlertCircle, ExternalLink, Check, Clock } from 'lucide-vue-next'
import AppForm from '@/components/ui/AppForm.vue'
import AppInput from '@/components/ui/AppInput.vue'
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

// Claim Status State
const showClaimStatus = ref(false)
const claimStatusLoading = ref(false)
const claimStatusError = ref('')
const clientClaimStatus = ref(null)
const allClaimStatuses = ref([])

// Only the fields shown on this public page (4 removed: performa_invoice, policy, claim_form, police_report)
const FIXED_FIELDS = ['muchulka', 'quotation', 'driver_license', 'bill_book', 'miscellaneous']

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
        height: null,
    }))

const revokeAll = () => {
    FIXED_FIELDS.forEach(k => filePreviews.value[k].forEach(p => URL.revokeObjectURL(p.url)))
    additionalDocuments.value.forEach(doc => (doc.previews || []).forEach(p => URL.revokeObjectURL(p.url)))
}

// ─── Image error handlers ─────────────────────────────────────────────────────

const onUploadedImageError = (event, doc) => {
    console.error('[PublicUploadDocuments] Failed to load image:', {
        file_path: doc.file_path,
        file_url: doc.file_url,
        original_name: doc.original_name,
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
    console.error('[PublicUploadDocuments] Modal image failed to load')
    event.target.style.opacity = '0.15'
}

// ─── File change handlers ─────────────────────────────────────────────────────

const handleFileChange = (field, event) => {
    const selectedFiles = event.target.files
    if (!selectedFiles || selectedFiles.length === 0) return

    files.value[field] = [...(files.value[field] || []), ...Array.from(selectedFiles)]
    filePreviews.value[field] = [...filePreviews.value[field], ...buildPreviews(selectedFiles)]

    event.target.value = ''
    if (errors.value[field]) errors.value[field] = null
}

const handleAdditionalFileChange = (docId, event) => {
    const selectedFiles = event.target.files
    if (!selectedFiles || selectedFiles.length === 0) return

    const doc = additionalDocuments.value.find(d => d.id === docId)
    if (!doc) return

    doc.file = [...(doc.file || []), ...Array.from(selectedFiles)]
    doc.previews = [...(doc.previews || []), ...buildPreviews(selectedFiles)]

    event.target.value = ''
    if (errors.value[`additional_${docId}_file`]) errors.value[`additional_${docId}_file`] = null
}

const removePreview = (field, index) => {
    URL.revokeObjectURL(filePreviews.value[field][index].url)
    filePreviews.value[field].splice(index, 1)
    files.value[field] = filePreviews.value[field].map(p => p.file)
}

const removeAdditionalPreview = (docId, index) => {
    const doc = additionalDocuments.value.find(d => d.id === docId)
    if (!doc) return
    URL.revokeObjectURL(doc.previews[index].url)
    doc.previews.splice(index, 1)
    doc.file = doc.previews.map(p => p.file)
}

// ─── Preview Modal for unsaved files ─────────────────────────────────────────

const openPreviewModal = (preview) => {
    selectedDocument.value = preview
    document.body.style.overflow = 'hidden'
}

// ─── Document Modal for saved files ──────────────────────────────────────────

const openDocumentModal = (doc) => {
    selectedDocument.value = { ...doc, isPreview: false, file_url: getFileUrl(doc) }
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
    if (!confirm('Are you sure you want to delete this document?')) return
    try {
        await api.delete(`/api/documents/${docId}`)
        uploadedDocuments.value = uploadedDocuments.value.filter(d => d.id !== docId)
    } catch (error) {
        console.error('Error deleting document:', error)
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
        const hasAdditionalFiles = additionalDocuments.value.some(doc => doc.file && doc.file.length > 0)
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

        await fetchUploadedDocuments()
        handleReset()
    } catch (e) {
        if (e.response?.data?.errors) {
            errors.value = e.response.data.errors
        } else {
            errors.value.general = 'Failed to upload documents. Please try again.'
        }
    } finally {
        loading.value = false
    }
}

// ─── Claim Status Functions ───────────────────────────────────────────────────

const claimStatusSteps = computed(() => {
    if (!clientClaimStatus.value?.claim_status_detail) return []

    return [
        { key: 'claim_registration', label: 'Claim Registration' },
        { key: 'survey_deputation', label: 'Survey Deputation' },
        { key: 'report_submitted', label: 'Report Submitted' },
        { key: 'report_checked', label: 'Report Checked' },
        { key: 'claim_approved', label: 'Claim Approved' },
        { key: 'dv_sent_to_client', label: 'DV Sent to Customer' },
        { key: 'dv_signed_from_client', label: 'DV Signed from Customer' },
        { key: 'forward_to_account', label: 'Forward to Account' },
        { key: 'claim_settlement', label: 'Claim Settlement' },
    ]
})

const getStepStatus = (stepKey) => {
    if (!clientClaimStatus.value?.claim_status_detail) return false
    const status = clientClaimStatus.value.claim_status_detail[stepKey]
    return status === true || status === 1
}

const getStepDate = (stepKey) => {
    if (!clientClaimStatus.value?.claim_status_detail) return null
    const dateKey = `${stepKey}_at`
    return clientClaimStatus.value.claim_status_detail[dateKey] || null
}

const formatStepDate = (dateString) => {
    if (!dateString) return '—'
    return `${formatAdDate(dateString)} ${new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}

const parseDate = value => {
    if (!value) return null
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? null : date
}

const getPreviousStepDate = (row, index) => {
    if (!clientClaimStatus.value?.claim_status_detail) return null
    
    const status = clientClaimStatus.value.claim_status_detail
    const steps = claimStatusSteps.value
    
    // For first step, try claim_created_at first, then look for any date
    if (index === 0) {
        const createdAt = parseDate(clientClaimStatus.value.claim_created_at)
        if (createdAt) return createdAt
        return null
    }
    
    // Find the most recent previous completed step
    for (let i = index - 1; i >= 0; i--) {
        const prevStep = steps[i]
        if (!prevStep) continue
        
        const dateKey = `${prevStep.key}_at`
        const date = parseDate(status[dateKey])
        if (date) return date
    }
    
    // Fallback to claim creation date
    const createdAt = parseDate(clientClaimStatus.value.claim_created_at)
    if (createdAt) return createdAt
    
    return null
}

const formatDuration = (start, end) => {
    if (!start || !end || end < start) return ''
    
    const totalMinutes = Math.floor((end - start) / (1000 * 60))
    const days = Math.floor(totalMinutes / (24 * 60))
    const hours = Math.floor((totalMinutes % (24 * 60)) / 60)
    const minutes = totalMinutes % 60
    
    if (days > 0) return `${days}d ${hours}h ${minutes}m`
    if (hours > 0) return `${hours}h ${minutes}m`
    return `${minutes}m`
}

const getStepDuration = (stepKey, index) => {
    if (!clientClaimStatus.value?.claim_status_detail) return ''
    
    const status = clientClaimStatus.value.claim_status_detail
    const isComplete = status[stepKey] === true || status[stepKey] === 1
    
    // For completed steps, show duration between previous and this step
    if (isComplete) {
        const dateKey = `${stepKey}_at`
        const stepDate = parseDate(status[dateKey])
        if (!stepDate) return ''
        
        const prevDate = getPreviousStepDate(clientClaimStatus.value, index)
        if (!prevDate) return ''
        
        return formatDuration(prevDate, stepDate)
    }
    
    // For pending steps, only show duration if ALL previous steps are completed
    // This ensures we only show time for the first pending step after all previous ones are done
    const steps = claimStatusSteps.value
    
    // Check if all previous steps are completed
    const allPreviousComplete = steps.slice(0, index).every(prevStep => {
        const prevStatus = status[prevStep.key]
        return prevStatus === true || prevStatus === 1
    })
    
    // Only show duration if all previous steps are completed
    if (allPreviousComplete && index > 0) {
        const prevDate = getPreviousStepDate(clientClaimStatus.value, index)
        if (prevDate) {
            return formatDuration(prevDate, new Date())
        }
    }
    
    // If any previous step is not completed, return empty string (will show "Pending" badge)
    return ''
}

const toggleClaimStatus = async () => {
    if (showClaimStatus.value) {
        // Hide the claim status
        showClaimStatus.value = false
        return
    }

    // Show the claim status
    claimStatusLoading.value = true
    claimStatusError.value = ''
    showClaimStatus.value = true

    try {
        // Fetch all claim statuses if not already fetched
        if (allClaimStatuses.value.length === 0) {
            const response = await api.get('/api/claim-status-new')
            allClaimStatuses.value = Array.isArray(response.data) ? response.data : []
        }

        // Filter by client ID
        const clientId = parseInt(props.clientId)
        clientClaimStatus.value = allClaimStatuses.value.find(
            claim => parseInt(claim.client_id || claim.id) === clientId
        ) || null

        if (!clientClaimStatus.value) {
            claimStatusError.value = 'No claim status found for this client'
        }
    } catch (error) {
        console.error('Error fetching claim status:', error)
        claimStatusError.value = 'Failed to load claim status. Please try again.'
        clientClaimStatus.value = null
    } finally {
        claimStatusLoading.value = false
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
