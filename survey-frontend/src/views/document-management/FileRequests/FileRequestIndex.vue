<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">File Requests</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Generate links to collect documents from others
                    </p>
                </div>
                <router-link to="/docs/file-requests/create">
                    <AppButton variant="primary">
                        <PlusCircle class="w-4 h-4" /> New Request
                    </AppButton>
                </router-link>
            </div>

            <!-- Stats row -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ requests.length }}</p>
                </div>
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Active</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400 mt-1">{{ activeCount }}</p>
                </div>
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Expired</p>
                    <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ expiredCount }}</p>
                </div>
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Pending Review</p>
                    <p class="text-2xl font-bold text-indigo-600 dark:text-indigo-400 mt-1">{{ pendingReviewCount }}</p>
                </div>
            </div>

            <!-- Search + filter -->
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search by subject or email..."
                        class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                </div>
                <select
                    v-model="statusFilter"
                    class="px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="expired">Expired</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <!-- Table -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                <th class="px-5 py-3.5 font-semibold">Actions</th>
                                <th class="px-5 py-3.5 font-semibold">Subject</th>
                                <th class="px-5 py-3.5 font-semibold">Limits</th>
                                <th class="px-5 py-3.5 font-semibold">Extensions</th>
                                <th class="px-5 py-3.5 font-semibold">Submissions</th>
                                <th class="px-5 py-3.5 font-semibold">Status</th>
                                <th class="px-5 py-3.5 font-semibold">Expires</th>
                                <th class="px-5 py-3.5 font-semibold hidden lg:table-cell">Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="8" class="text-center py-12 text-gray-400">
                                    <Loader2 class="w-6 h-6 animate-spin mx-auto" />
                                </td>
                            </tr>
                            <tr v-else-if="filteredRequests.length === 0">
                                <td colspan="8" class="text-center py-16">
                                    <div class="flex flex-col items-center gap-2 text-gray-400">
                                        <FolderInput class="w-8 h-8 opacity-40" />
                                        <p class="text-sm">No file requests found</p>
                                        <router-link
                                            to="/docs/file-requests/create"
                                            class="text-xs text-indigo-500 hover:text-indigo-600 transition-colors">
                                            Create your first request
                                        </router-link>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="req in filteredRequests"
                                :key="req.id"
                                class="border-b border-gray-100 dark:border-gray-800 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">

                                <!-- Actions -->
                                <td class="px-5 py-4 align-top">
                                    <div class="flex items-center gap-1 flex-wrap w-[100px]">
                                        <!-- Copy link -->
                                        <AppButton
                                            variant="icon-secondary"
                                            title="Copy link"
                                            @click="copyLink(req)">
                                            <Copy class="w-4 h-4" />
                                        </AppButton>
                                        <!-- View submissions -->
                                        <router-link :to="`/docs/file-requests/${req.id}`">
                                            <AppButton variant="icon-secondary" title="View submissions">
                                                <Eye class="w-4 h-4" />
                                            </AppButton>
                                        </router-link>
                                        <!-- Edit -->
                                        <router-link :to="`/docs/file-requests/${req.id}/edit`">
                                            <AppButton variant="icon-primary" title="Edit">
                                                <Pencil class="w-4 h-4" />
                                            </AppButton>
                                        </router-link>
                                        <!-- Delete -->
                                        <AppButton
                                            variant="icon-danger"
                                            title="Delete"
                                            @click="confirmDelete(req)">
                                            <Trash2 class="w-4 h-4" />
                                        </AppButton>
                                    </div>
                                </td>

                                <!-- Subject -->
                                <td class="px-5 py-4 align-top">
                                    <div class="space-y-1">
                                        <p class="font-medium text-gray-900 dark:text-gray-100">
                                            {{ req.subject }}
                                        </p>
                                        <p v-if="req.email"
                                            class="text-xs text-gray-500 dark:text-gray-400 line-clamp-1">
                                            {{ req.email }}
                                        </p>
                                        <p v-if="req.description"
                                            class="text-xs text-gray-500 dark:text-gray-400 line-clamp-1">
                                            {{ req.description }}
                                        </p>
                                    </div>
                                </td>

                                <!-- Limits -->
                                <td class="px-5 py-4 align-top">
                                    <div class="space-y-1 text-xs text-gray-500 dark:text-gray-400">
                                        <div class="flex items-center gap-1">
                                            <FileUp class="w-3.5 h-3.5" />
                                            {{ req.max_documents }} file{{ req.max_documents > 1 ? 's' : '' }}
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <HardDrive class="w-3.5 h-3.5" />
                                            {{ formatKb(req.max_file_size_kb) }} max
                                        </div>
                                    </div>
                                </td>

                                <!-- Extensions -->
                                <td class="px-5 py-4 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="ext in req.allowed_extensions"
                                            :key="ext"
                                            class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                                            {{ ext }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Submissions -->
                                <td class="px-5 py-4 align-top">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                {{ req.submission_count ?? 0 }}
                                            </span>
                                            <span class="text-xs text-gray-400">
                                                / {{ req.max_documents }}
                                            </span>
                                        </div>
                                        <!-- Mini progress bar -->
                                        <div class="w-20 h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all"
                                                :class="submissionProgressClass(req)"
                                                :style="{ width: submissionProgress(req) + '%' }" />
                                        </div>
                                    </div>
                                </td>

                                <!-- Status -->
                                <td class="px-5 py-4 align-top">
                                    <span :class="statusBadgeClass(req)" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium">
                                        <component :is="statusIcon(req)" class="w-3.5 h-3.5" />
                                        {{ statusLabel(req) }}
                                    </span>
                                </td>

                                <!-- Expires -->
                                <td class="px-5 py-4 align-top">
                                    <div v-if="req.expires_at" class="space-y-0.5">
                                        <p class="text-sm text-gray-700 dark:text-gray-300">
                                            {{ formatDate(req.expires_at) }}
                                        </p>
                                        <p v-if="!req.is_expired" class="text-xs text-gray-400">
                                            {{ daysRemaining(req.expires_at) }}
                                        </p>
                                    </div>
                                    <span v-else class="text-xs text-gray-400">Never</span>
                                </td>

                                <!-- Created -->
                                <td class="px-5 py-4 align-top hidden lg:table-cell">
                                    <div class="space-y-0.5">
                                        <p class="text-sm text-gray-700 dark:text-gray-300">
                                            {{ req.creator?.name || '—' }}
                                        </p>
                                        <p class="text-xs text-gray-400">
                                            {{ formatDate(req.created_at) }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Delete Modal -->
            <AppTeleport v-model="showDeleteModal" title="Delete File Request" size="sm" @close="closeDeleteModal">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                        <Trash2 class="w-5 h-5 text-red-500" />
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">This action cannot be undone.</p>
                </div>
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Are you sure you want to delete
                    <span class="font-semibold">{{ deleteTarget?.subject }}</span>?
                </p>
                <p class="text-xs text-gray-400 mt-2">
                    All submissions associated with this request will also be removed.
                </p>
                <template #footer>
                    <AppButton variant="secondary" @click="closeDeleteModal">Cancel</AppButton>
                    <AppButton variant="danger" :loading="deleteSaving" @click="doDelete">Delete</AppButton>
                </template>
            </AppTeleport>

        </div>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onActivated } from 'vue'
import {
    PlusCircle, Search, Loader2, Copy, Eye, Pencil, Trash2,
    FolderInput, FileUp, HardDrive, CheckCircle, XCircle, Clock,
} from 'lucide-vue-next'
import { useRoute } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const route = useRoute()

// ---------------------------------------------------------------------------
// List
// ---------------------------------------------------------------------------
const requests = ref([])
const loading = ref(false)
const search = ref('')
const statusFilter = ref('')

const isMyDocumentsMode = computed(() =>
        route.meta?.documentScope === 'my')



const activeCount = computed(() =>
    requests.value.filter(r => r.is_valid).length)

const expiredCount = computed(() =>
    requests.value.filter(r => r.is_expired).length)

const pendingReviewCount = computed(() =>
    requests.value.reduce((sum, r) => sum + (r.pending_count ?? 0), 0))

const filteredRequests = computed(() => {
    const q = search.value.trim().toLowerCase()
    return requests.value.filter(req => {
        const matchSearch = !q || [req.subject, req.email, req.description]
            .filter(Boolean)
            .some(v => v.toLowerCase().includes(q))

        const matchStatus = !statusFilter.value ||
            (statusFilter.value === 'active'   && req.is_valid) ||
            (statusFilter.value === 'expired'  && req.is_expired) ||
            (statusFilter.value === 'inactive' && !req.is_active && !req.is_expired)

        return matchSearch && matchStatus
    })
})

const fetchRequests = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/file-requests', {
            params: isMyDocumentsMode.value ? { scope: 'my' } : {},
        })
        requests.value = Array.isArray(data) ? data : (data?.data ?? [])
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load file requests')
    } finally {
        loading.value = false
    }
}

// ---------------------------------------------------------------------------
// Delete
// ---------------------------------------------------------------------------
const showDeleteModal = ref(false)
const deleteTarget = ref(null)
const deleteSaving = ref(false)

const confirmDelete = (req) => {
    deleteTarget.value = req
    showDeleteModal.value = true
}

const closeDeleteModal = () => {
    showDeleteModal.value = false
    deleteTarget.value = null
}

const doDelete = async () => {
    if (!deleteTarget.value) return
    deleteSaving.value = true
    try {
        await api.delete(`/api/document-management/file-requests/${deleteTarget.value.id}`)
        requests.value = requests.value.filter(r => r.id !== deleteTarget.value.id)
        closeDeleteModal()
        toast.success('File request deleted')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to delete request')
    } finally {
        deleteSaving.value = false
    }
}

// ---------------------------------------------------------------------------
// Copy link
// ---------------------------------------------------------------------------
const copyLink = (req) => {
    const url = `${window.location.origin}/docs/file-request/${req.public_id}`
    navigator.clipboard.writeText(url)
    toast.success('Link copied to clipboard')
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const formatDate = (value) => {
    if (!value) return '—'
    return formatAdDate(value)
}

const daysRemaining = (expiresAt) => {
    const diff = Math.ceil((new Date(expiresAt) - new Date()) / (1000 * 60 * 60 * 24))
    if (diff <= 0) return 'Expired'
    if (diff === 1) return '1 day left'
    return `${diff} days left`
}

const formatKb = (kb) => {
    if (!kb) return '—'
    if (kb < 1024) return `${kb} KB`
    return `${(kb / 1024).toFixed(0)} MB`
}

const submissionProgress = (req) => {
    const count = req.submission_count ?? 0
    const max   = req.max_documents ?? 1
    return Math.min(100, Math.round((count / max) * 100))
}

const submissionProgressClass = (req) => {
    const pct = submissionProgress(req)
    if (pct >= 100) return 'bg-red-500'
    if (pct >= 75)  return 'bg-amber-500'
    return 'bg-green-500'
}

const statusLabel = (req) => {
    if (!req.is_active) return 'Inactive'
    if (req.is_expired) return 'Expired'
    return 'Active'
}

const statusBadgeClass = (req) => {
    if (!req.is_active) return 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400'
    if (req.is_expired) return 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400'
    return 'bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400'
}

const statusIcon = (req) => {
    if (!req.is_active) return XCircle
    if (req.is_expired) return Clock
    return CheckCircle
}

// The page stays cached in its tab, so reload each time it is shown.
onActivated(fetchRequests)
</script>