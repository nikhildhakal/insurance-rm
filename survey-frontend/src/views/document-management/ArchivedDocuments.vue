<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Archived Documents</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Documents that have been sent to the archive
                    </p>
                </div>
            </div>

            <div v-if="!canViewDocuments"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view archived documents.
                </p>
            </div>

            <template v-else>
                <!-- Search -->
                <div class="relative max-w-md">
                    <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search archived documents..."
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

                <!-- Table -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="overflow-x-auto min-h-[60vh]">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-800 text-left">
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400 w-24">Actions</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Document</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Category</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Workflow</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Archived</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400 hidden lg:table-cell">Audit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="loading">
                                    <td colspan="6" class="text-center py-12 text-gray-400">
                                        <Loader2 class="w-6 h-6 animate-spin mx-auto" />
                                    </td>
                                </tr>
                                <tr v-else-if="filteredDocuments.length === 0">
                                    <td colspan="6" class="text-center py-16">
                                        <div class="flex flex-col items-center gap-2 text-gray-400">
                                            <ArchiveX class="w-8 h-8 opacity-40" />
                                            <p class="text-sm">No archived documents found</p>
                                        </div>
                                    </td>
                                </tr>
                                <tr
                                    v-for="document in filteredDocuments"
                                    :key="document.public_id || document.id"
                                    class="border-b border-gray-100 dark:border-gray-800 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">

                                    <!-- Actions -->
                                    <td class="px-5 py-4 align-top w-24">
                                        <AppButton
                                            v-if="canUnarchiveDocumentItem(document)"
                                            variant="icon-secondary"
                                            title="Remove from archive"
                                            @click="confirmUnarchive(document)">
                                            <ArchiveRestore class="w-4 h-4" /> Restore
                                        </AppButton>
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

                                    <!-- Archived info -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-1">
                                            <p class="text-sm text-gray-900 dark:text-gray-100">
                                                {{ document.archivedBy?.name || document.archived_by?.name || '—' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ formatDate(document.archived_at) }}
                                            </p>
                                            <p v-if="document.archive_reason"
                                                class="text-xs text-gray-400 dark:text-gray-500 italic truncate max-w-[180px]"
                                                :title="document.archive_reason">
                                                {{ document.archive_reason }}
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

                <!-- Unarchive Confirmation Modal -->
                <AppTeleport
                    v-model="showUnarchiveModal"
                    title="Remove from Archive"
                    size="sm"
                    @close="closeUnarchiveModal">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                            <ArchiveRestore class="w-5 h-5 text-indigo-500" />
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            The document will be restored to the active documents list.
                        </p>
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Are you sure you want to remove
                        <span class="font-semibold">{{ unarchiveTarget?.name }}</span>
                        from the archive?
                    </p>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeUnarchiveModal">Cancel</AppButton>
                        <AppButton variant="primary" :loading="unarchiveSaving" @click="doUnarchive">
                            <ArchiveRestore class="w-4 h-4" /> Restore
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
    Search, Loader2, ArchiveX, ArchiveRestore, ExternalLink,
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
const loading = ref(false)
const search = ref('')

const filteredDocuments = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return documents.value
    return documents.value.filter(doc =>
        [doc.name, doc.description, doc.category?.name, doc.workflow?.name,
         doc.archivedBy?.name, doc.archive_reason]
            .filter(Boolean)
            .some(v => String(v).toLowerCase().includes(q))
    )
})

const fetchDocuments = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/documents', {
            params: { archived: 1 },
        })
        documents.value = Array.isArray(data) ? data : (data?.data ?? [])
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load archived documents')
    } finally {
        loading.value = false
    }
}

// ---------------------------------------------------------------------------
// Permissions
// ---------------------------------------------------------------------------
const canUnarchiveDocumentItem = () => {
    return isSuperAdmin.value || canEditDocument.value
}

// ---------------------------------------------------------------------------
// Unarchive
// ---------------------------------------------------------------------------
const showUnarchiveModal = ref(false)
const unarchiveTarget = ref(null)
const unarchiveSaving = ref(false)

const confirmUnarchive = (doc) => {
    unarchiveTarget.value = doc
    showUnarchiveModal.value = true
}

const closeUnarchiveModal = () => {
    showUnarchiveModal.value = false
    unarchiveTarget.value = null
}

const doUnarchive = async () => {
    if (!unarchiveTarget.value) return
    unarchiveSaving.value = true
    try {
        const key = unarchiveTarget.value.public_id || unarchiveTarget.value.id
        await api.post(`/api/document-management/documents/${key}/unarchive`)
        // Remove from list since it's no longer archived
        documents.value = documents.value.filter(
            d => (d.public_id || d.id) !== key
        )
        closeUnarchiveModal()
        toast.success('Document restored from archive')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to restore document')
    } finally {
        unarchiveSaving.value = false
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