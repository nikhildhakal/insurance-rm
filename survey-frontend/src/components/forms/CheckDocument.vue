<template>
    <Teleport to="body">
        <Transition name="modal-fade">
            <div v-if="visible" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                @click.self="handleClose">
                <div
                    class="relative w-full max-w-6xl max-h-[80vh] bg-white dark:bg-gray-900 rounded-xl overflow-hidden shadow-2xl flex flex-col">
                    <!-- Header -->
                    <div
                        class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900">
                        <div>
                            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Customer Documents</h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                                View and manage all uploaded documents
                            </p>
                        </div>
                        <button @click="handleClose"
                            class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 flex items-center justify-center text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <!-- Body with scroll -->
                    <div class="flex-1 overflow-y-auto p-6 space-y-6">
                        <!-- Loading State -->
                        <div v-if="loading">
                            <!-- <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div> -->
                        </div>

                        <!-- No Documents -->
                        <div v-else-if="uploadedDocuments.length === 0" class="text-center py-12">
                            <FileText class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                            <p class="text-gray-500 dark:text-gray-400">No documents uploaded yet</p>
                        </div>

                        <!-- Grouped Documents -->
                        <div v-for="(docs, category) in groupedDocuments" :key="category"
                            class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                            <div
                                class="px-4 py-3 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-700">
                                <h3 class="font-semibold text-gray-900 dark:text-white">
                                    {{ formatCategory(category) }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                    {{ docs.length }} file(s)
                                </p>
                            </div>
                            <div class="p-4">
                                <div class="flex flex-wrap gap-4">
                                    <div v-for="doc in docs" :key="doc.id" class="relative group">
                                        <!-- Image Thumbnail -->
                                        <div v-if="isImageType(doc.file_type)" @click="openDocumentModal(doc)"
                                            class="w-28 h-28 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                                            <img :src="getFileUrl(doc)" class="w-full h-full object-cover"
                                                :alt="doc.original_name"
                                                @error="($event) => onImageError($event, doc)" />
                                        </div>

                                        <!-- Non-Image Thumbnail -->
                                        <div v-else @click="openDocumentModal(doc)"
                                            class="w-28 h-28 rounded-lg border border-gray-200 dark:border-gray-700 flex flex-col items-center justify-center bg-gray-50 dark:bg-gray-800 p-3 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all">
                                            <component :is="getFileIcon(doc.file_type)" class="w-10 h-10 mb-2"
                                                :class="getFileIconColor(doc.file_type)" />
                                            <span
                                                class="text-[10px] text-gray-600 dark:text-gray-400 text-center truncate w-full">
                                                {{ doc.original_name }}
                                            </span>
                                        </div>

                                        <!-- File Name Label -->
                                        <p
                                            class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-[112px] truncate text-center">
                                            {{ truncateFileName(doc.original_name) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div
                        class="flex justify-end px-6 py-4 border-t border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900">
                        <AppButton variant="secondary" @click="handleClose"
                            custom-class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600">
                            Close
                        </AppButton>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>

    <!-- Document Preview Modal -->
    <Teleport to="body">
        <Transition name="modal-fade">
            <div v-if="selectedDocument" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/90"
                @click.self="closePreviewModal">
                <div
                    class="relative w-full max-w-6xl max-h-[90vh] flex flex-col md:flex-row bg-gray-900 rounded-xl overflow-hidden shadow-2xl">
                    <!-- Document Viewer -->
                    <div
                        class="flex-1 flex flex-col items-center justify-center p-6 bg-gray-950 overflow-auto gap-4 min-h-[400px]">
                        <!-- Image Viewer -->
                        <template v-if="selectedDocument && isImageFile(selectedDocument)">
                            <img :src="getDocumentContent(selectedDocument)"
                                class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg"
                                :alt="selectedDocument.original_name" @error="onModalImageError" />
                        </template>

                        <!-- PDF Viewer -->
                        <template v-else-if="selectedDocument && isPdfFile(selectedDocument)">
                            <iframe :src="getDocumentContent(selectedDocument)"
                                class="w-full h-[70vh] rounded-lg border-0 bg-gray-800" frameborder="0"></iframe>
                        </template>

                        <!-- Office Documents -->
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

                        <!-- Fallback -->
                        <template v-else>
                            <div class="text-center space-y-4">
                                <FileText class="w-20 h-20 text-gray-400 mx-auto" />
                                <p class="text-white text-lg">{{ selectedDocument.original_name }}</p>
                                <p class="text-gray-400 text-sm">Preview not available. Click below to open file.</p>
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
                            <div class="flex items-center justify-between mb-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                    Document Properties
                                </h3>
                                <button @click="closePreviewModal"
                                    class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 flex items-center justify-center text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                                    <X class="w-4 h-4" />
                                </button>
                            </div>

                            <div class="space-y-5" v-if="selectedDocument">
                                <div>
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File Name
                                    </p>
                                    <p class="text-sm text-gray-900 dark:text-gray-100 break-all">{{
                                        selectedDocument.original_name }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File Size
                                    </p>
                                    <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                        formatFileSize(selectedDocument.file_size) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Type</p>
                                    <p class="text-sm text-gray-900 dark:text-gray-100">{{ selectedDocument.file_type ||
                                        'application/octet-stream' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Category
                                    </p>
                                    <p class="text-sm text-gray-900 dark:text-gray-100">{{
                                        formatCategory(selectedDocument.category) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Uploaded
                                    </p>
                                    <p class="text-sm text-gray-900 dark:text-gray-100">{{ selectedDocument.uploaded_at
                                        ?
                                        formatDate(selectedDocument.uploaded_at) : 'Not yet saved' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { X, Eye, FileText, ExternalLink, File, FileImage, FileText as FileTextIcon } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    clientId: {
        type: [String, Number],
        required: true
    }
})

const emit = defineEmits(['close'])

// State
const loading = ref(false)
const uploadedDocuments = ref([])
const selectedDocument = ref(null)

// Group documents by category
const groupedDocuments = computed(() => {
    const groups = {}
    uploadedDocuments.value.forEach(doc => {
        const category = doc.category || 'Uncategorized'
        if (!groups[category]) groups[category] = []
        groups[category].push(doc)
    })
    return groups
})

// Helper Functions for File URLs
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

    return ''
}

const getDocumentContent = (doc) => {
    if (!doc) return ''
    return getFileUrl(doc)
}

// Type checking helpers
const isImageType = (mimeOrExt) => {
    if (!mimeOrExt) return false
    const v = String(mimeOrExt).toLowerCase()
    return v.startsWith('image/') ||
        ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].some(ext => v.endsWith(ext))
}

const isImageFile = (file) => {
    if (!file) return false
    return isImageType(file.file_type)
}

const isPdfFile = (file) => {
    if (!file) return false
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

const getFileIcon = (fileType) => {
    if (!fileType) return File
    const type = String(fileType).toLowerCase()
    if (type.includes('pdf')) return FileTextIcon
    if (type.includes('image')) return FileImage
    if (type.includes('word') || type.includes('document')) return FileTextIcon
    if (type.includes('excel') || type.includes('sheet')) return FileTextIcon
    return File
}

const getFileIconColor = (fileType) => {
    if (!fileType) return 'text-gray-500'
    const type = String(fileType).toLowerCase()
    if (type.includes('pdf')) return 'text-red-500'
    if (type.includes('image')) return 'text-blue-500'
    if (type.includes('word') || type.includes('document')) return 'text-indigo-500'
    if (type.includes('excel') || type.includes('sheet')) return 'text-green-500'
    return 'text-gray-500'
}

// Formatting helpers
const formatCategory = (category) => {
    if (!category) return ''
    return category.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
}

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

const truncateFileName = (name) => {
    if (!name) return ''
    if (name.length <= 20) return name
    return name.substring(0, 17) + '...'
}

// Image error handling
const onImageError = (event, doc) => {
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
    event.target.style.opacity = '0.15'
}

// Modal actions
const openDocumentModal = (doc) => {
    const docWithUrl = {
        ...doc,
        file_url: getFileUrl(doc)
    }
    selectedDocument.value = docWithUrl
    document.body.style.overflow = 'hidden'
}

const closePreviewModal = () => {
    selectedDocument.value = null
    document.body.style.overflow = ''
}

const handleClose = () => {
    closePreviewModal()
    emit('close')
}

// Fetch documents
const fetchDocuments = async () => {
    if (!props.clientId) return

    loading.value = true
    try {
        const response = await api.get(`/api/clients/${props.clientId}/documents`)
        uploadedDocuments.value = response.data || []
    } catch (error) {
        console.error('Error fetching documents:', error)
        uploadedDocuments.value = []
    } finally {
        loading.value = false
    }
}

// Watch for modal visibility
import { watch } from 'vue'
watch(() => props.visible, (newVal) => {
    if (newVal && props.clientId) {
        fetchDocuments()
    }
})

// Handle Escape key
const handleKeydown = (e) => {
    if (e.key === 'Escape') {
        if (selectedDocument.value) {
            closePreviewModal()
        } else if (props.visible) {
            handleClose()
        }
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleKeydown)
})

// Cleanup on unmount
onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown)
    document.body.style.overflow = ''
})
</script>

<style scoped>
.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: opacity 0.2s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}
</style>