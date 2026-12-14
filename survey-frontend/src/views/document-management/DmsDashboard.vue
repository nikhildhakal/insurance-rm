<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-5">

            <!-- Welcome / context header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">Dashboard</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ isSuperAdmin ? 'System-wide overview' : 'Your documents and activity' }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <p class="text-xs text-gray-400">Last updated {{ formatDate(new Date()) }}</p>
                    <router-link v-if="canCreateMemo" to="/docs/memos/create"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700 transition-colors">
                        <Plus class="w-4 h-4" /> Create Memo
                    </router-link>
                </div>
            </div>

            <!-- ── Top stats row ───────────────────────────────────────────── -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div v-for="stat in topStats" :key="stat.label"
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ stat.label }}</p>
                        <component :is="stat.icon"
                            :class="['w-4 h-4', stat.iconClass]" />
                    </div>
                    <p class="text-2xl font-bold" :class="stat.valueClass">
                        <span v-if="statsLoading" class="inline-block w-8 h-6 bg-gray-100 dark:bg-gray-800 rounded animate-pulse" />
                        <span v-else>{{ stat.value }}</span>
                    </p>
                    <p v-if="stat.sub" class="text-xs text-gray-400">{{ stat.sub }}</p>
                </div>
            </div>

            <!-- Memo center -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Memo Center</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Your internal memo activity</p>
                    </div>
                    <router-link to="/docs/memos" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                        View memos
                    </router-link>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <router-link v-for="item in memoStats" :key="item.label" :to="item.to"
                        class="flex items-center gap-3 rounded-xl border border-gray-100 dark:border-gray-800 p-3 hover:border-indigo-200 dark:hover:border-indigo-800 transition-colors">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center" :class="item.iconWrap">
                            <component :is="item.icon" class="w-4 h-4" />
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ item.label }}</p>
                            <p class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ item.value }}</p>
                        </div>
                    </router-link>
                </div>
            </div>

            <!-- ── Middle row: category chart + workflow pipeline ─────────── -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

                <!-- Category pie chart -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Documents by Category</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ totalFiles }} total</p>
                        </div>
                    </div>
                    <div class="relative h-[220px]">
                        <div v-if="categoriesLoading" class="absolute inset-0 flex items-center justify-center">
                            <Loader2 class="w-5 h-5 animate-spin text-gray-400" />
                        </div>
                        <div v-else-if="!hasChartData" class="absolute inset-0 flex items-center justify-center text-sm text-gray-400">
                            No documents yet
                        </div>
                        <Pie v-else :data="chartData" :options="chartOptions" />
                    </div>
                </div>

                <!-- Workflow pipeline / step breakdown -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5">
                    <div class="mb-4">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Workflow Pipeline</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ isSuperAdmin ? 'All documents by status' : 'Your documents by status' }}
                        </p>
                    </div>
                    <div v-if="statsLoading" class="space-y-3">
                        <div v-for="i in 4" :key="i"
                            class="h-8 bg-gray-100 dark:bg-gray-800 rounded-lg animate-pulse" />
                    </div>
                    <div v-else-if="workflowStats.length === 0"
                        class="flex items-center justify-center h-32 text-sm text-gray-400">
                        No workflow data
                    </div>
                    <div v-else class="space-y-3">
                        <div v-for="item in workflowStats" :key="item.label"
                            class="flex items-center gap-3">
                            <div class="w-28 flex-shrink-0">
                                <p class="text-xs font-medium text-gray-600 dark:text-gray-400 truncate">
                                    {{ item.label }}
                                </p>
                            </div>
                            <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="item.barClass"
                                    :style="{ width: item.pct + '%' }" />
                            </div>
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300 w-8 text-right flex-shrink-0">
                                {{ item.count }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Bottom row: recent docs + expiry + file requests ─────── -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

                <!-- Recent Documents -->
                <div class="lg:col-span-1 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Recent Documents</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Latest activity</p>
                        </div>
                    </div>
                    <div v-if="documentsLoading" class="p-5 space-y-3">
                        <div v-for="i in 4" :key="i" class="h-10 bg-gray-100 dark:bg-gray-800 rounded-lg animate-pulse" />
                    </div>
                    <div v-else-if="recentDocuments.length === 0"
                        class="flex items-center justify-center p-8 text-sm text-gray-400">
                        No documents found
                    </div>
                    <div v-else class="divide-y divide-gray-100 dark:divide-gray-800">
                        <div v-for="doc in recentDocuments" :key="doc.public_id || doc.id"
                            class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                        {{ doc.name }}
                                    </p>
                                    <p class="text-xs text-gray-400 truncate">
                                        {{ doc.category?.name || 'Uncategorized' }}
                                    </p>
                                </div>
                                <span class="flex-shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                    :class="getStatusClass(doc.workflow_status)">
                                    {{ formatStatus(doc.workflow_status) }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-400 mt-1">
                                {{ formatDate(doc.updated_at || doc.created_at) }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Expiring Soon -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Expiring Soon</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Within 30 days</p>
                        </div>
                        <span v-if="expiringDocuments.length"
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400">
                            {{ expiringDocuments.length }}
                        </span>
                    </div>
                    <div v-if="documentsLoading" class="p-5 space-y-3">
                        <div v-for="i in 3" :key="i" class="h-10 bg-gray-100 dark:bg-gray-800 rounded-lg animate-pulse" />
                    </div>
                    <div v-else-if="expiringDocuments.length === 0"
                        class="flex flex-col items-center justify-center p-8 gap-2 text-gray-400">
                        <CheckCircle class="w-7 h-7 opacity-40" />
                        <p class="text-sm">No documents expiring soon</p>
                    </div>
                    <div v-else class="divide-y divide-gray-100 dark:divide-gray-800">
                        <div v-for="doc in expiringDocuments" :key="doc.public_id || doc.id"
                            class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate flex-1">
                                    {{ doc.name }}
                                </p>
                                <span :class="expiryUrgencyClass(doc.expires_at)"
                                    class="flex-shrink-0 text-xs font-semibold px-2 py-0.5 rounded-full">
                                    {{ daysUntil(doc.expires_at) }}d
                                </span>
                            </div>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ doc.category?.name || 'Uncategorized' }} ·
                                Expires {{ formatDate(doc.expires_at) }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- File Requests (admin) / My Assignments (non-admin) -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                            {{ isSuperAdmin ? 'File Requests' : 'Pending My Action' }}
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ isSuperAdmin ? 'Active requests and submissions' : 'Documents waiting for you' }}
                        </p>
                    </div>

                    <!-- Admin: file request list -->
                    <template v-if="isSuperAdmin">
                        <div v-if="fileRequestsLoading" class="p-5 space-y-3">
                            <div v-for="i in 3" :key="i" class="h-10 bg-gray-100 dark:bg-gray-800 rounded-lg animate-pulse" />
                        </div>
                        <div v-else-if="recentFileRequests.length === 0"
                            class="flex items-center justify-center p-8 text-sm text-gray-400">
                            No active file requests
                        </div>
                        <div v-else class="divide-y divide-gray-100 dark:divide-gray-800">
                            <div v-for="req in recentFileRequests" :key="req.id"
                                class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate flex-1">
                                        {{ req.subject }}
                                    </p>
                                    <span :class="req.is_valid
                                        ? 'bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400'
                                        : 'bg-gray-100 dark:bg-gray-800 text-gray-500'"
                                        class="flex-shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded-full">
                                        {{ req.is_valid ? 'Active' : 'Expired' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <p class="text-xs text-gray-400">
                                        {{ req.submission_count ?? 0 }} / {{ req.max_documents }} submissions
                                    </p>
                                    <span v-if="req.pending_count > 0"
                                        class="text-xs font-medium text-amber-600 dark:text-amber-400">
                                        · {{ req.pending_count }} pending review
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Non-admin: documents assigned / pending action -->
                    <template v-else>
                        <div v-if="documentsLoading" class="p-5 space-y-3">
                            <div v-for="i in 3" :key="i" class="h-10 bg-gray-100 dark:bg-gray-800 rounded-lg animate-pulse" />
                        </div>
                        <div v-else-if="pendingActionDocs.length === 0"
                            class="flex flex-col items-center justify-center p-8 gap-2 text-gray-400">
                            <CheckCircle class="w-7 h-7 opacity-40" />
                            <p class="text-sm">Nothing pending your action</p>
                        </div>
                        <div v-else class="divide-y divide-gray-100 dark:divide-gray-800">
                            <div v-for="doc in pendingActionDocs" :key="doc.public_id || doc.id"
                                class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                    {{ doc.name }}
                                </p>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="text-xs text-gray-400">{{ doc.category?.name || 'Uncategorized' }}</span>
                                    <span v-if="doc.currentStep?.name"
                                        class="text-xs text-indigo-500 dark:text-indigo-400">
                                        · {{ doc.currentStep.name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

        </div>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, ref } from 'vue'
import {
    Loader2, CheckCircle, FileText, GitBranch,
    FolderInput, Clock, AlertCircle, Inbox, Send, Plus,
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import { Chart as ChartJS, ArcElement, Tooltip, Legend } from 'chart.js'
import { Pie } from 'vue-chartjs'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import { useDocumentPermissions } from '@/composables/dms/useDocumentPermissions'
import { useAuthStore } from '@/stores/auth'

ChartJS.register(ArcElement, Tooltip, Legend)

const { isSuperAdmin } = useDocumentPermissions()
const auth = useAuthStore()
const canCreateMemo = computed(() => isSuperAdmin.value || auth.user?.permissions?.includes('create document'))

// ---------------------------------------------------------------------------
// Data
// ---------------------------------------------------------------------------
const categories        = ref([])
const documents         = ref([])
const fileRequests      = ref([])
const categoriesLoading = ref(false)
const documentsLoading  = ref(false)
const fileRequestsLoading = ref(false)
const statsLoading      = ref(false)

const stats = ref({
    total_documents:      0,
    pending_documents:    0,
    approved_documents:   0,
    archived_documents:   0,
    expiring_documents:   0,
    active_workflows:     0,
    pending_file_requests: 0,
    assigned_to_me:       0,
    memo_inbox:           0,
    memo_sent:            0,
    memo_drafts:          0,
})

const memoStats = computed(() => [
    {
        label: 'Inbox', value: stats.value.memo_inbox, icon: Inbox,
        iconWrap: 'bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-300',
        to: { path: '/docs/memos', query: { box: 'inbox' } },
    },
    {
        label: 'Sent', value: stats.value.memo_sent, icon: Send,
        iconWrap: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-300',
        to: { path: '/docs/memos', query: { box: 'sent' } },
    },
    {
        label: 'Drafts', value: stats.value.memo_drafts, icon: FileText,
        iconWrap: 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-300',
        to: { path: '/docs/memos', query: { box: 'draft' } },
    },
])

// ---------------------------------------------------------------------------
// Computed — top stats (role-aware)
// ---------------------------------------------------------------------------
const topStats = computed(() => {
    if (isSuperAdmin.value) {
        return [
            {
                label: 'Total Documents',
                value: stats.value.total_documents,
                icon: FileText,
                iconClass: 'text-indigo-500',
                valueClass: 'text-gray-900 dark:text-gray-100',
                sub: `${stats.value.archived_documents} archived`,
            },
            {
                label: 'Pending Approval',
                value: stats.value.pending_documents,
                icon: Clock,
                iconClass: 'text-amber-500',
                valueClass: 'text-amber-600 dark:text-amber-400',
                sub: 'In workflow',
            },
            {
                label: 'Active Workflows',
                value: stats.value.active_workflows,
                icon: GitBranch,
                iconClass: 'text-violet-500',
                valueClass: 'text-gray-900 dark:text-gray-100',
                sub: 'Configured',
            },
            {
                label: 'File Requests',
                value: stats.value.pending_file_requests,
                icon: FolderInput,
                iconClass: 'text-teal-500',
                valueClass: stats.value.pending_file_requests > 0
                    ? 'text-teal-600 dark:text-teal-400'
                    : 'text-gray-900 dark:text-gray-100',
                sub: 'Pending review',
            },
        ]
    }

    return [
        {
            label: 'My Documents',
            value: documents.value.length,
            icon: FileText,
            iconClass: 'text-indigo-500',
            valueClass: 'text-gray-900 dark:text-gray-100',
            sub: 'Created or assigned',
        },
        {
            label: 'Pending My Action',
            value: pendingActionDocs.value.length,
            icon: Clock,
            iconClass: 'text-amber-500',
            valueClass: pendingActionDocs.value.length > 0
                ? 'text-amber-600 dark:text-amber-400'
                : 'text-gray-900 dark:text-gray-100',
            sub: 'Awaiting your action',
        },
        {
            label: 'Approved',
            value: documents.value.filter(d => d.is_finalized).length,
            icon: CheckCircle,
            iconClass: 'text-green-500',
            valueClass: 'text-green-600 dark:text-green-400',
            sub: 'Finalized',
        },
        {
            label: 'Expiring Soon',
            value: expiringDocuments.value.length,
            icon: AlertCircle,
            iconClass: 'text-red-400',
            valueClass: expiringDocuments.value.length > 0
                ? 'text-red-600 dark:text-red-400'
                : 'text-gray-900 dark:text-gray-100',
            sub: 'Within 30 days',
        },
    ]
})

// ---------------------------------------------------------------------------
// Computed — workflow pipeline bars
// ---------------------------------------------------------------------------
const workflowStats = computed(() => {
    const source = isSuperAdmin.value
        ? documents.value
        : documents.value // both use the same fetched list, scoped at API level

    const statusCounts = {}
    for (const doc of source) {
        const s = doc.workflow_status || 'draft'
        statusCounts[s] = (statusCounts[s] || 0) + 1
    }

    const max = Math.max(...Object.values(statusCounts), 1)

    const barClasses = {
        draft:       'bg-gray-400',
        forwarded:   'bg-amber-400',
        recommended: 'bg-blue-400',
        approved:    'bg-green-500',
    }

    return Object.entries(statusCounts)
        .sort((a, b) => b[1] - a[1])
        .map(([status, count]) => ({
            label:    formatStatus(status),
            count,
            pct:      Math.round((count / max) * 100),
            barClass: barClasses[status] ?? 'bg-indigo-400',
        }))
})

// ---------------------------------------------------------------------------
// Computed — derived lists
// ---------------------------------------------------------------------------
const totalFiles = computed(() =>
    categories.value.reduce((t, c) => t + Number(c.file_count || 0), 0))

const hasChartData = computed(() => totalFiles.value > 0)

const recentDocuments = computed(() =>
    [...documents.value]
        .sort((a, b) => new Date(b.updated_at || b.created_at || 0) -
                        new Date(a.updated_at || a.created_at || 0))
        .slice(0, 5)
)

const expiringDocuments = computed(() => {
    const cutoff = new Date()
    cutoff.setDate(cutoff.getDate() + 30)
    return documents.value
        .filter(d => d.expires_at && !d.is_expired && new Date(d.expires_at) <= cutoff)
        .sort((a, b) => new Date(a.expires_at) - new Date(b.expires_at))
        .slice(0, 5)
})

const pendingActionDocs = computed(() =>
    documents.value
        .filter(d => !d.is_finalized && d.workflow_id && d.current_workflow_step_id)
        .slice(0, 5)
)

const recentFileRequests = computed(() =>
    [...fileRequests.value]
        .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
        .slice(0, 5)
)

// ---------------------------------------------------------------------------
// Chart
// ---------------------------------------------------------------------------
const chartColors = [
    '#2563EB', '#16A34A', '#F59E0B', '#DC2626',
    '#7C3AED', '#0891B2', '#DB2777', '#4B5563',
]

const chartData = computed(() => ({
    labels: categories.value.map(c => c.name),
    datasets: [{
        backgroundColor: categories.value.map((_, i) => chartColors[i % chartColors.length]),
        data: categories.value.map(c => Number(c.file_count || 0)),
    }],
}))

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' } },
}

// ---------------------------------------------------------------------------
// Fetch
// ---------------------------------------------------------------------------
const fetchStats = async () => {
    statsLoading.value = true
    try {
        const { data } = await api.get('/api/document-management/dashboard-stats', {
            params: isSuperAdmin.value ? {} : { scope: 'my' },
        })
        stats.value = { ...stats.value, ...data }
    } catch {
        // non-critical — stats are supplementary
    } finally {
        statsLoading.value = false
    }
}

const fetchCategories = async () => {
    categoriesLoading.value = true
    try {
        const { data } = await api.get('/api/document-management/categories')
        categories.value = Array.isArray(data) ? data : (data?.data || [])
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load categories')
    } finally {
        categoriesLoading.value = false
    }
}

const fetchDocuments = async () => {
    documentsLoading.value = true
    try {
        const { data } = await api.get('/api/document-management/documents', {
            params: isSuperAdmin.value ? {} : { scope: 'my' },
        })
        documents.value = Array.isArray(data) ? data : (data?.data || [])
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load documents')
    } finally {
        documentsLoading.value = false
    }
}

const fetchFileRequests = async () => {
    if (!isSuperAdmin.value) return
    fileRequestsLoading.value = true
    try {
        const { data } = await api.get('/api/document-management/file-requests')
        fileRequests.value = Array.isArray(data) ? data : (data?.data || [])
        // Roll up pending submission counts into stats
        stats.value.pending_file_requests = fileRequests.value
            .reduce((sum, r) => sum + (r.pending_count ?? 0), 0)
    } catch {
        // non-critical
    } finally {
        fileRequestsLoading.value = false
    }
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const formatStatus = (status) => {
    const value = status === 'draft' ? 'Pending' : (status || 'Pending')
    return value.split('_').map(p => p.charAt(0).toUpperCase() + p.slice(1)).join(' ')
}

const getStatusClass = (status) => {
    if (status === 'approved')    return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
    if (status === 'recommended') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    if (status === 'forwarded')   return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
    return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
}

const formatDate = (value) => {
    if (!value) return '—'
    const d = new Date(value)
    if (Number.isNaN(d.getTime())) return '—'
    return formatAdDate(d.toISOString())
}

const daysUntil = (dateStr) => {
    const diff = new Date(dateStr) - new Date()
    return Math.ceil(diff / (1000 * 60 * 60 * 24))
}

const expiryUrgencyClass = (dateStr) => {
    const days = daysUntil(dateStr)
    if (days <= 7)  return 'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400'
    if (days <= 14) return 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400'
    return 'bg-yellow-50 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400'
}

onMounted(() => {
    Promise.all([
        fetchStats(),
        fetchCategories(),
        fetchDocuments(),
        fetchFileRequests(),
    ])
})
</script>
