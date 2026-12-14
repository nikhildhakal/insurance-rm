<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Deleted Documents</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Documents that have been deleted
                    </p>
                </div>
            </div>

            <div v-if="!canViewDocuments"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view deleted documents.
                </p>
            </div>

            <template v-else>
                <!-- Search -->
                <div class="relative max-w-md">
                    <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search deleted documents..."
                        autocomplete="off"
                        class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        Total: {{ documents.length }}
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                        Showing: {{ filteredDocuments.length }}
                    </span>
                </div>

                <!-- Bulk action bar -->
                <Transition
                    enter-active-class="transition-all duration-200"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition-all duration-150"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-2">
                    <div v-if="selectedKeys.length > 0"
                        class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
                        <p class="text-sm font-medium text-red-700 dark:text-red-400">
                            {{ selectedKeys.length }} document{{ selectedKeys.length > 1 ? 's' : '' }} selected
                        </p>
                        <div class="flex items-center gap-2">
                            <AppButton variant="secondary" @click="clearSelection">
                                Deselect All
                            </AppButton>
                            <AppButton variant="danger" @click="confirmBulkDelete()">
                                <Trash2 class="w-4 h-4" />
                                Delete Permanently
                            </AppButton>
                        </div>
                    </div>
                </Transition>

                <!-- Table -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="overflow-x-auto min-h-[60vh]">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-800 text-left">
                                    <!-- Select all checkbox -->
                                    <th class="px-5 py-3.5 w-10">
                                        <input
                                            type="checkbox"
                                            :checked="isAllSelected"
                                            :indeterminate="isSomeSelected"
                                            @change="toggleSelectAll"
                                            class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50 cursor-pointer" />
                                    </th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400 w-24">Actions</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Document</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Category</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Workflow</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Deleted</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400 hidden lg:table-cell">Audit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="loading">
                                    <td colspan="7" class="text-center py-12 text-gray-400">
                                        <Loader2 class="w-6 h-6 animate-spin mx-auto" />
                                    </td>
                                </tr>
                                <tr v-else-if="filteredDocuments.length === 0">
                                    <td colspan="7" class="text-center py-16">
                                        <div class="flex flex-col items-center gap-2 text-gray-400">
                                            <ArchiveX class="w-8 h-8 opacity-40" />
                                            <p class="text-sm">No deleted documents found</p>
                                        </div>
                                    </td>
                                </tr>
                                <tr
                                    v-for="document in filteredDocuments"
                                    :key="document.public_id || document.id"
                                    :class="[
                                        'border-b border-gray-100 dark:border-gray-800 last:border-0 transition-colors',
                                        isSelected(document)
                                            ? 'bg-red-50/50 dark:bg-red-900/10'
                                            : 'hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                    ]">

                                    <!-- Row checkbox -->
                                    <td class="px-5 py-4 align-top">
                                        <input
                                            type="checkbox"
                                            :checked="isSelected(document)"
                                            @change="toggleSelect(document)"
                                            class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50 cursor-pointer" />
                                    </td>

                                    <!-- Actions -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="flex items-center gap-1">
                                            <AppButton
                                                v-if="canRestoreDocumentItem(document)"
                                                variant="icon-secondary"
                                                title="Restore Document"
                                                @click="confirmRestore(document)">
                                                <ArchiveRestore class="w-4 h-4" />
                                            </AppButton>
                                            <AppButton
                                                v-if="isSuperAdmin"
                                                variant="icon-danger"
                                                title="Delete Permanently"
                                                @click="confirmBulkDelete([document])">
                                                <Trash2 class="w-4 h-4" />
                                            </AppButton>
                                        </div>
                                    </td>

                                    <!-- Document -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-1">
                                            <p class="font-medium text-gray-900 dark:text-gray-100">
                                                {{ document.name }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 whitespace-normal break-words">
                                                {{ document.description }}
                                            </p>
                                            <a v-if="document.file_url"
                                                :href="document.file_url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:underline">
                                                <ExternalLink class="w-3.5 h-3.5" />
                                                Open file
                                            </a>
                                        </div>
                                    </td>

                                    <!-- Category -->
                                    <td class="px-5 py-4 align-top">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            {{ document.category?.name || 'Uncategorized' }}
                                        </span>
                                    </td>

                                    <!-- Workflow -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-1">
                                            <span v-if="document.workflow?.name"
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400">
                                                {{ document.workflow.name }}
                                            </span>
                                            <span v-else class="text-xs text-gray-400">—</span>
                                            <p v-if="document.currentStep?.name"
                                                class="text-xs text-gray-500 dark:text-gray-400">
                                                Step: {{ document.currentStep.name }}
                                            </p>
                                        </div>
                                    </td>

                                    <!-- Deleted info -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-1">
                                            <p class="text-sm text-gray-900 dark:text-gray-100">
                                                {{ document.deleter?.name || '—' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ formatDate(document.deleted_at) }}
                                            </p>
                                        </div>
                                    </td>

                                    <!-- Audit -->
                                    <td class="px-5 py-4 align-top hidden lg:table-cell">
                                        <div class="space-y-1">
                                            <p class="text-sm text-gray-900 dark:text-gray-100">
                                                Created by {{ document.creator?.name || '—' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ formatDate(document.created_at) }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Restore Confirmation Modal -->
                <AppTeleport
                    v-model="showRestoreModal"
                    title="Restore Document"
                    size="sm"
                    @close="closeRestoreModal">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                            <ArchiveRestore class="w-5 h-5 text-indigo-500" />
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            The document will be restored to the active documents list.
                        </p>
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Are you sure you want to restore
                        <span class="font-semibold">{{ restoreTarget?.name }}</span>
                        from the trash?
                    </p>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeRestoreModal">Cancel</AppButton>
                        <AppButton variant="primary" :loading="restoreSaving" @click="restoreDocument">
                            <ArchiveRestore class="w-4 h-4" /> Restore
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Bulk / Single Permanent Delete Modal -->
                <AppTeleport
                    v-model="showBulkDeleteModal"
                    title="Delete Permanently"
                    size="sm"
                    @close="closeBulkDeleteModal">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                            <Trash2 class="w-5 h-5 text-red-500" />
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">This cannot be undone. All files will be erased.</p>
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Permanently delete
                        <span class="font-semibold">
                            {{ bulkDeleteTargets.length === 1
                                ? bulkDeleteTargets[0]?.name
                                : `${bulkDeleteTargets.length} documents` }}
                        </span>?
                    </p>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeBulkDeleteModal">Cancel</AppButton>
                        <AppButton variant="danger" :loading="bulkDeleteSaving" @click="doBulkDelete">
                            <Trash2 class="w-4 h-4" /> Delete Permanently
                        </AppButton>
                    </template>
                </AppTeleport>
            </template>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import {
    Search, Loader2, ArchiveX, ArchiveRestore,
    ExternalLink, Trash2,
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { useDocumentPermissions } from '@/composables/dms/useDocumentPermissions'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const { isSuperAdmin, canViewDocuments, canEditDocument } = useDocumentPermissions()

// ---------------------------------------------------------------------------
// List
// ---------------------------------------------------------------------------
const documents = ref([])
const loading   = ref(false)
const search    = ref('')

const filteredDocuments = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return documents.value
    return documents.value.filter(doc =>
        [doc.name, doc.description, doc.category?.name,
         doc.workflow?.name, doc.deleter?.name]
            .filter(Boolean)
            .some(v => String(v).toLowerCase().includes(q))
    )
})

const fetchDocuments = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/documents', {
            params: { trashed: 1 },
        })
        documents.value = Array.isArray(data) ? data : (data?.data ?? [])
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load deleted documents')
    } finally {
        loading.value = false
    }
}

const getKey = (doc) => doc.public_id || doc.id

// ---------------------------------------------------------------------------
// Selection
// ---------------------------------------------------------------------------
const selectedKeys = ref([])

const isSelected     = (doc) => selectedKeys.value.includes(getKey(doc))
const isAllSelected  = computed(() =>
    filteredDocuments.value.length > 0 &&
    filteredDocuments.value.every(d => selectedKeys.value.includes(getKey(d)))
)
const isSomeSelected = computed(() =>
    selectedKeys.value.length > 0 && !isAllSelected.value
)

const toggleSelect = (doc) => {
    const key = getKey(doc)
    if (selectedKeys.value.includes(key)) {
        selectedKeys.value = selectedKeys.value.filter(k => k !== key)
    } else {
        selectedKeys.value.push(key)
    }
}

const toggleSelectAll = () => {
    if (isAllSelected.value) {
        clearSelection()
    } else {
        selectedKeys.value = filteredDocuments.value.map(getKey)
    }
}

const clearSelection = () => { selectedKeys.value = [] }

// ---------------------------------------------------------------------------
// Permissions
// ---------------------------------------------------------------------------
const canRestoreDocumentItem = () => isSuperAdmin.value || canEditDocument.value

// ---------------------------------------------------------------------------
// Restore
// ---------------------------------------------------------------------------
const showRestoreModal = ref(false)
const restoreTarget   = ref(null)
const restoreSaving   = ref(false)

const confirmRestore = (doc) => {
    restoreTarget.value   = doc
    showRestoreModal.value = true
}

const closeRestoreModal = () => {
    showRestoreModal.value = false
    restoreTarget.value   = null
}

const restoreDocument = async () => {
    if (!restoreTarget.value) return
    restoreSaving.value = true
    try {
        const key = getKey(restoreTarget.value)
        await api.post(`/api/document-management/documents/${key}/restore`)
        documents.value = documents.value.filter(d => getKey(d) !== key)
        selectedKeys.value = selectedKeys.value.filter(k => k !== key)
        closeRestoreModal()
        toast.success('Document restored')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to restore document')
    } finally {
        restoreSaving.value = false
    }
}

// ---------------------------------------------------------------------------
// Bulk / single permanent delete
// ---------------------------------------------------------------------------
const showBulkDeleteModal = ref(false)
const bulkDeleteTargets   = ref([])
const bulkDeleteSaving    = ref(false)

// Accepts either a selection array (single doc) or uses selectedKeys
const confirmBulkDelete = (docs = null) => {
    if (docs) {
        // Single row delete button
        bulkDeleteTargets.value = docs
    } else {
        // Bulk action bar
        bulkDeleteTargets.value = documents.value.filter(d =>
            selectedKeys.value.includes(getKey(d))
        )
    }
    showBulkDeleteModal.value = true
}

const closeBulkDeleteModal = () => {
    showBulkDeleteModal.value = false
    bulkDeleteTargets.value   = []
}

const doBulkDelete = async () => {
    if (!bulkDeleteTargets.value.length) return
    bulkDeleteSaving.value = true
    try {
        await Promise.all(
            bulkDeleteTargets.value.map(doc =>
                api.delete(`/api/document-management/documents/${getKey(doc)}/force`)
            )
        )

        const deletedKeys = bulkDeleteTargets.value.map(getKey)
        documents.value    = documents.value.filter(d => !deletedKeys.includes(getKey(d)))
        selectedKeys.value = selectedKeys.value.filter(k => !deletedKeys.includes(k))

        closeBulkDeleteModal()
        toast.success(
            bulkDeleteTargets.value.length === 1
                ? 'Document permanently deleted'
                : `Documents permanently deleted`
        )
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to delete documents')
    } finally {
        bulkDeleteSaving.value = false
    }
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const formatDate = (value) => {
    if (!value) return '—'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return '—'
    return date.toLocaleString()
}

onMounted(fetchDocuments)
</script>