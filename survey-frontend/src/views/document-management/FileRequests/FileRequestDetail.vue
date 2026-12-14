<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-3">
                        <router-link
                            to="/docs/file-requests"
                            class="hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                            File Requests
                        </router-link>
                        <ChevronRight class="w-4 h-4" />
                        <span class="text-gray-900 dark:text-gray-100 truncate max-w-[200px]">
                            {{ fileRequest?.subject || 'Loading...' }}
                        </span>
                    </div>
                    <h1 class="text-xl font-bold">{{ fileRequest?.subject || '—' }}</h1>
                    <p v-if="fileRequest?.description"
                        class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ fileRequest.description }}
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <AppButton variant="secondary" @click="copyLink" title="Copy shareable link">
                        <Copy class="w-4 h-4" /> Copy Link
                    </AppButton>
                    <router-link :to="`/docs/file-requests/${route.params.id}/edit`">
                        <AppButton variant="primary">
                            <Pencil class="w-4 h-4" /> Edit
                        </AppButton>
                    </router-link>
                </div>
            </div>

            <!-- Loading -->
            <div v-if="loading" class="flex items-center justify-center py-16">
                <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
            </div>

            <template v-else-if="fileRequest">

                <!-- Info cards row -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Status -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Status</p>
                        <div class="mt-2">
                            <span :class="statusBadgeClass" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium">
                                <component :is="statusIcon" class="w-3.5 h-3.5" />
                                {{ statusLabel }}
                            </span>
                        </div>
                    </div>

                    <!-- Submissions -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Submissions</p>
                        <div class="flex items-end gap-1 mt-1">
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                                {{ submissions.length }}
                            </p>
                            <p class="text-sm text-gray-400 mb-0.5">/ {{ fileRequest.max_documents }}</p>
                        </div>
                        <div class="mt-2 h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all"
                                :class="progressBarClass"
                                :style="{ width: submissionProgress + '%' }" />
                        </div>
                    </div>

                    <!-- Expiry -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Expires</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100 mt-1">
                            {{ fileRequest.expires_at ? formatDate(fileRequest.expires_at) : 'Never' }}
                        </p>
                        <p v-if="fileRequest.expires_at && !fileRequest.is_expired"
                            class="text-xs text-gray-400 mt-0.5">
                            {{ daysRemaining(fileRequest.expires_at) }}
                        </p>
                    </div>

                    <!-- Limits -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Limits</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100 mt-1">
                            {{ formatKb(fileRequest.max_file_size_kb) }} per file
                        </p>
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            <span
                                v-for="ext in fileRequest.allowed_extensions"
                                :key="ext"
                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                                {{ ext }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Submissions section -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">

                    <!-- Submissions header + filter -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-b border-gray-200 dark:border-gray-800">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Submissions
                            <span class="ml-1.5 text-gray-400 font-normal">{{ filteredSubmissions.length }}</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <!-- Status filter tabs -->
                            <div class="flex items-center rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-xs">
                                <button
                                    v-for="tab in statusTabs"
                                    :key="tab.value"
                                    @click="statusFilter = tab.value"
                                    :class="[
                                        'px-3 py-1.5 font-medium transition-colors',
                                        statusFilter === tab.value
                                            ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400'
                                            : 'text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800',
                                    ]">
                                    {{ tab.label }}
                                    <span v-if="tab.count" class="ml-1 text-gray-400">({{ tab.count }})</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Empty state -->
                    <div v-if="filteredSubmissions.length === 0" class="text-center py-16">
                        <div class="flex flex-col items-center gap-2 text-gray-400">
                            <InboxIcon class="w-8 h-8 opacity-40" />
                            <p class="text-sm">
                                {{ statusFilter === 'all' ? 'No submissions yet' : `No ${statusFilter} submissions` }}
                            </p>
                            <p v-if="statusFilter === 'all'" class="text-xs">
                                Share the link to start collecting files
                            </p>
                        </div>
                    </div>

                    <!-- Submissions table -->
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                    <th class="px-5 py-3 font-semibold">Actions</th>
                                    <th class="px-5 py-3 font-semibold">File</th>
                                    <th class="px-5 py-3 font-semibold">Uploader</th>
                                    <th class="px-5 py-3 font-semibold">Status</th>
                                    <th class="px-5 py-3 font-semibold">Submitted</th>
                                    <th class="px-5 py-3 font-semibold hidden lg:table-cell">Reviewed By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="submission in filteredSubmissions"
                                    :key="submission.id"
                                    class="border-b border-gray-100 dark:border-gray-800 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">

                                    <!-- Actions -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="flex items-center gap-1">
                                            <!-- Download -->
                                            <a
                                                v-if="submission.file_url"
                                                :href="submission.file_url"
                                                target="_blank"
                                                rel="noopener noreferrer">
                                                <AppButton variant="icon-secondary" title="Download file">
                                                    <Download class="w-4 h-4" />
                                                </AppButton>
                                            </a>
                                            <!-- Approve -->
                                            <AppButton
                                                v-if="submission.status === 'pending'"
                                                variant="icon-primary"
                                                title="Approve"
                                                @click="openReview(submission, 'approve')">
                                                <CheckCircle class="w-4 h-4" />
                                            </AppButton>
                                            <!-- Reject -->
                                            <AppButton
                                                v-if="submission.status === 'pending'"
                                                variant="icon-danger"
                                                title="Reject"
                                                @click="openReview(submission, 'reject')">
                                                <XCircle class="w-4 h-4" />
                                            </AppButton>
                                        </div>
                                    </td>

                                    <!-- File -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-0.5">
                                            <div class="flex items-center gap-2">
                                                <FileText class="w-4 h-4 text-gray-400 flex-shrink-0" />
                                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate max-w-[180px]">
                                                    {{ submission.original_name }}
                                                </p>
                                            </div>
                                            <p class="text-xs text-gray-400 pl-6">
                                                {{ submission.mime_type }} · {{ formatBytes(submission.file_size) }}
                                            </p>
                                        </div>
                                    </td>

                                    <!-- Uploader -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-0.5">
                                            <p class="text-sm text-gray-700 dark:text-gray-300">
                                                {{ submission.uploader_name || 'Anonymous' }}
                                            </p>
                                            <p v-if="submission.uploader_email"
                                                class="text-xs text-gray-400">
                                                {{ submission.uploader_email }}
                                            </p>
                                        </div>
                                    </td>

                                    <!-- Status -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-1">
                                            <span :class="submissionStatusClass(submission.status)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium">
                                                <component :is="submissionStatusIcon(submission.status)" class="w-3.5 h-3.5" />
                                                {{ capitalize(submission.status) }}
                                            </span>
                                            <p v-if="submission.reviewer_remarks"
                                                class="text-xs text-gray-400 italic max-w-[160px] truncate"
                                                :title="submission.reviewer_remarks">
                                                {{ submission.reviewer_remarks }}
                                            </p>
                                        </div>
                                    </td>

                                    <!-- Submitted -->
                                    <td class="px-5 py-4 align-top">
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ formatDate(submission.created_at) }}
                                        </p>
                                    </td>

                                    <!-- Reviewed By -->
                                    <td class="px-5 py-4 align-top hidden lg:table-cell">
                                        <div v-if="submission.reviewed_by" class="space-y-0.5">
                                            <p class="text-sm text-gray-700 dark:text-gray-300">
                                                {{ submission.reviewed_by?.name || '—' }}
                                            </p>
                                            <p class="text-xs text-gray-400">
                                                {{ formatDate(submission.reviewed_at) }}
                                            </p>
                                        </div>
                                        <span v-else class="text-xs text-gray-400">—</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- Review Modal (approve / reject) -->
            <AppTeleport
                v-model="showReviewModal"
                :title="reviewAction === 'approve' ? 'Approve Submission' : 'Reject Submission'"
                size="sm"
                @close="closeReviewModal">

                <div class="space-y-4">
                    <!-- File info -->
                    <div v-if="reviewTarget"
                        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                        <div class="flex items-center gap-2">
                            <FileText class="w-4 h-4 text-gray-400 flex-shrink-0" />
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                {{ reviewTarget.original_name }}
                            </p>
                        </div>
                        <p class="text-xs text-gray-400 mt-1 pl-6">
                            {{ reviewTarget.uploader_name || 'Anonymous' }}
                            <span v-if="reviewTarget.uploader_email"> · {{ reviewTarget.uploader_email }}</span>
                        </p>
                    </div>

                    <!-- Icon + message -->
                    <div class="flex items-center gap-3">
                        <div :class="[
                            'w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0',
                            reviewAction === 'approve'
                                ? 'bg-green-100 dark:bg-green-900/30'
                                : 'bg-red-100 dark:bg-red-900/30',
                        ]">
                            <CheckCircle v-if="reviewAction === 'approve'" class="w-5 h-5 text-green-500" />
                            <XCircle v-else class="w-5 h-5 text-red-500" />
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ reviewAction === 'approve'
                                ? 'This submission will be marked as approved.'
                                : 'This submission will be marked as rejected.' }}
                        </p>
                    </div>

                    <!-- Remarks -->
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Remarks <span class="text-gray-400 font-normal">(optional)</span>
                        </label>
                        <textarea
                            v-model="reviewRemarks"
                            rows="3"
                            :placeholder="reviewAction === 'approve'
                                ? 'Add any approval notes...'
                                : 'Explain why this submission is being rejected...'"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                    </div>
                </div>

                <template #footer>
                    <AppButton variant="secondary" @click="closeReviewModal">Cancel</AppButton>
                    <AppButton
                        :variant="reviewAction === 'approve' ? 'primary' : 'danger'"
                        :loading="reviewSaving"
                        @click="submitReview">
                        <CheckCircle v-if="reviewAction === 'approve'" class="w-4 h-4" />
                        <XCircle v-else class="w-4 h-4" />
                        {{ reviewAction === 'approve' ? 'Approve' : 'Reject' }}
                    </AppButton>
                </template>
            </AppTeleport>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import {
    ChevronRight, Loader2, Copy, Pencil, Download,
    CheckCircle, XCircle, Clock, FileText, InboxIcon,
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const route = useRoute()

// ---------------------------------------------------------------------------
// Data
// ---------------------------------------------------------------------------
const loading     = ref(false)
const fileRequest = ref(null)
const submissions = ref([])
const statusFilter = ref('all')

// ---------------------------------------------------------------------------
// Fetch
// ---------------------------------------------------------------------------
const fetchDetail = async () => {
    loading.value = true
    try {
        const { data } = await api.get(`/api/document-management/file-requests/${route.params.id}`)
        fileRequest.value = data
        submissions.value = data.submissions ?? []
    } catch {
        toast.error('Failed to load file request')
    } finally {
        loading.value = false
    }
}

// ---------------------------------------------------------------------------
// Computed
// ---------------------------------------------------------------------------
const pendingCount  = computed(() => submissions.value.filter(s => s.status === 'pending').length)
const approvedCount = computed(() => submissions.value.filter(s => s.status === 'approved').length)
const rejectedCount = computed(() => submissions.value.filter(s => s.status === 'rejected').length)

const statusTabs = computed(() => [
    { value: 'all',      label: 'All',      count: submissions.value.length },
    { value: 'pending',  label: 'Pending',  count: pendingCount.value  },
    { value: 'approved', label: 'Approved', count: approvedCount.value },
    { value: 'rejected', label: 'Rejected', count: rejectedCount.value },
])

const filteredSubmissions = computed(() => {
    if (statusFilter.value === 'all') return submissions.value
    return submissions.value.filter(s => s.status === statusFilter.value)
})

const submissionProgress = computed(() => {
    if (!fileRequest.value?.max_documents) return 0
    return Math.min(100, Math.round((submissions.value.length / fileRequest.value.max_documents) * 100))
})

const progressBarClass = computed(() => {
    const p = submissionProgress.value
    if (p >= 100) return 'bg-red-500'
    if (p >= 75)  return 'bg-amber-500'
    return 'bg-green-500'
})

const statusLabel = computed(() => {
    if (!fileRequest.value) return '—'
    if (!fileRequest.value.is_active) return 'Inactive'
    if (fileRequest.value.is_expired) return 'Expired'
    return 'Active'
})

const statusBadgeClass = computed(() => {
    if (!fileRequest.value) return ''
    if (!fileRequest.value.is_active) return 'bg-gray-100 dark:bg-gray-800 text-gray-500'
    if (fileRequest.value.is_expired)  return 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400'
    return 'bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400'
})

const statusIcon = computed(() => {
    if (!fileRequest.value) return Clock
    if (!fileRequest.value.is_active) return XCircle
    if (fileRequest.value.is_expired)  return Clock
    return CheckCircle
})

// ---------------------------------------------------------------------------
// Review modal
// ---------------------------------------------------------------------------
const showReviewModal = ref(false)
const reviewTarget   = ref(null)
const reviewAction   = ref('approve') // 'approve' | 'reject'
const reviewRemarks  = ref('')
const reviewSaving   = ref(false)

const openReview = (submission, action) => {
    reviewTarget.value  = submission
    reviewAction.value  = action
    reviewRemarks.value = ''
    showReviewModal.value = true
}

const closeReviewModal = () => {
    showReviewModal.value = false
    reviewTarget.value    = null
    reviewRemarks.value   = ''
}

const submitReview = async () => {
    if (!reviewTarget.value) return
    reviewSaving.value = true
    try {
        const { data } = await api.post(
            `/api/document-management/file-requests/${route.params.id}/submissions/${reviewTarget.value.id}/${reviewAction.value}`,
            { remarks: reviewRemarks.value.trim() || null }
        )
        // Update submission in list
        const idx = submissions.value.findIndex(s => s.id === reviewTarget.value.id)
        if (idx !== -1) submissions.value[idx] = data

        closeReviewModal()
        toast.success(`Submission ${reviewAction.value === 'approve' ? 'approved' : 'rejected'}`)
    } catch (error) {
        toast.error(error.response?.data?.message || `Failed to ${reviewAction.value} submission`)
    } finally {
        reviewSaving.value = false
    }
}

// ---------------------------------------------------------------------------
// Copy link
// ---------------------------------------------------------------------------
const copyLink = () => {
    if (!fileRequest.value?.public_id) return
    const url = `${window.location.origin}/docs/file-request/${fileRequest.value.public_id}`
    navigator.clipboard.writeText(url)
    toast.success('Link copied to clipboard')
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const formatDate = (value) => {
    if (!value) return '—'
    return new Date(value).toLocaleString(undefined, {
        year: 'numeric', month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit',
    })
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

const formatBytes = (bytes) => {
    if (!bytes) return '—'
    const units = ['B', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(1024))
    return `${(bytes / Math.pow(1024, i)).toFixed(1)} ${units[i]}`
}

const capitalize = (str) =>
    str ? str.charAt(0).toUpperCase() + str.slice(1) : ''

const submissionStatusClass = (status) => {
    if (status === 'approved') return 'bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400'
    if (status === 'rejected') return 'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400'
    return 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400'
}

const submissionStatusIcon = (status) => {
    if (status === 'approved') return CheckCircle
    if (status === 'rejected') return XCircle
    return Clock
}

onMounted(fetchDetail)
</script>