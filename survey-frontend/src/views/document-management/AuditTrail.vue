<template>
    <AppLayout>
        <div class="p-4 md:p-6">
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden">
                <div class="px-4 md:px-5 py-4 border-b border-gray-200 dark:border-gray-800">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Document &amp; Memo Audit Trails</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Creation, editing, circulation, attachment, and approval history</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                <th class="px-4 md:px-5 py-3 font-medium">Action Date</th>
                                <th class="px-4 md:px-5 py-3 font-medium">Name</th>
                                <th class="px-4 md:px-5 py-3 font-medium">Type</th>
                                <th class="px-4 md:px-5 py-3 font-medium">Category</th>
                                <th class="px-4 md:px-5 py-3 font-medium">Operation</th>
                                <th class="px-4 md:px-5 py-3 font-medium">By</th>
                                <th class="px-4 md:px-5 py-3 font-medium">To User</th>
                                <th class="px-4 md:px-5 py-3 font-medium">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="8" class="px-4 md:px-5 py-8 text-center text-gray-500">
                                    Loading...
                                </td>
                            </tr>
                            <tr v-else-if="auditTrails.length === 0">
                                <td colspan="8" class="px-4 md:px-5 py-8 text-center text-gray-500">
                                    No audit trails found
                                </td>
                            </tr>
                            <tr v-for="row in auditTrails" :key="row.id"
                                class="border-b border-gray-100 dark:border-gray-800 last:border-0">
                                <td class="px-4 md:px-5 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ formatDate(row.acted_at || row.created_at) }}
                                </td>
                                <td class="px-4 md:px-5 py-3">
                                    <router-link v-if="isViewableMemo(row.document)"
                                        :to="`/docs/memos/${row.document.public_id}`"
                                        class="block font-medium text-indigo-600 dark:text-indigo-400 hover:underline truncate max-w-[260px]">
                                        {{ row.document?.name || '-' }}
                                    </router-link>
                                    <p v-else class="font-medium text-gray-900 dark:text-gray-100 truncate max-w-[260px]">
                                        {{ row.document?.name || '-' }}
                                    </p>
                                    <p v-if="row.document?.deleted_at" class="text-xs text-red-500 mt-0.5">Deleted</p>
                                </td>
                                <td class="px-4 md:px-5 py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium"
                                        :class="row.document?.document_type === 'memo'
                                            ? 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300'
                                            : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'">
                                        {{ row.document?.document_type === 'memo' ? 'Memo' : 'Document' }}
                                    </span>
                                </td>
                                <td class="px-4 md:px-5 py-3 text-gray-600 dark:text-gray-300">
                                    {{ row.document?.category?.name || 'Uncategorized' }}
                                </td>
                                <td class="px-4 md:px-5 py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium"
                                        :class="getActionClass(row)">
                                        {{ formatAction(row) }}
                                    </span>
                                </td>
                                <td class="px-4 md:px-5 py-3 text-gray-600 dark:text-gray-300">
                                    {{ row.from_user?.name || 'System' }}
                                </td>
                                <td class="px-4 md:px-5 py-3 text-gray-600 dark:text-gray-300">
                                    {{ row.to_user?.name || '-' }}
                                </td>
                                <td class="px-4 md:px-5 py-3 text-gray-600 dark:text-gray-300">
                                    {{ row?.remarks || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="pagination.last_page > 1"
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 md:px-5 py-4 border-t border-gray-200 dark:border-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Showing {{ pagination.from || 0 }} to {{ pagination.to || 0 }} of {{ pagination.total || 0 }}
                    </p>
                    <div class="flex flex-wrap items-center gap-1">
                        <button type="button" :disabled="pagination.current_page <= 1 || loading"
                            class="px-3 py-1.5 rounded-md border border-gray-200 dark:border-gray-700 text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                            @click="goToPage(pagination.current_page - 1)">
                            Previous
                        </button>
                        <button v-for="page in pageNumbers" :key="page" type="button"
                            class="min-w-9 px-3 py-1.5 rounded-md border text-sm"
                            :class="page === pagination.current_page
                                ? 'border-indigo-600 bg-indigo-600 text-white'
                                : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300'"
                            :disabled="loading"
                            @click="goToPage(page)">
                            {{ page }}
                        </button>
                        <button type="button" :disabled="pagination.current_page >= pagination.last_page || loading"
                            class="px-3 py-1.5 rounded-md border border-gray-200 dark:border-gray-700 text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                            @click="goToPage(pagination.current_page + 1)">
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
<script setup>
import { computed, onMounted, ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const auditTrails = ref([])
const loading = ref(false)
const pagination = ref({
    current_page: 1,
    last_page: 1,
    from: 0,
    to: 0,
    total: 0,
})

const pageNumbers = computed(() => {
    const current = Number(pagination.value.current_page || 1)
    const last = Number(pagination.value.last_page || 1)
    const start = Math.max(1, current - 2)
    const end = Math.min(last, current + 2)

    return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

const fetchAuditTrails = async (page = 1) => {
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/audit-trails', {
            params: { page },
        })
        auditTrails.value = Array.isArray(data?.data) ? data.data : []
        pagination.value = {
            current_page: Number(data?.current_page || 1),
            last_page: Number(data?.last_page || 1),
            from: Number(data?.from || 0),
            to: Number(data?.to || 0),
            total: Number(data?.total || 0),
        }
    } catch (error) {
        console.error(error)
        toast.error(error.response?.data?.message || 'Failed to load audit trails')
    } finally {
        loading.value = false
    }
}

const goToPage = (page) => {
    const nextPage = Number(page)
    if (!nextPage || nextPage < 1 || nextPage > pagination.value.last_page || nextPage === pagination.value.current_page) {
        return
    }

    fetchAuditTrails(nextPage)
}

const memoActionLabels = {
    memo_created: 'Memo Created',
    memo_updated: 'Memo Updated',
    memo_deleted: 'Memo Deleted',
    memo_attachment_removed: 'Attachment Removed',
    memo_attachment_downloaded: 'Attachment Downloaded',
}

const formatAction = (row) => {
    if (row?.transition?.name) return row.transition.name
    if (memoActionLabels[row?.action]) return memoActionLabels[row.action]

    const value = row?.action || '-'
    return value.split(/[_-]+/).map(part => part.charAt(0).toUpperCase() + part.slice(1)).join(' ')
}

const getActionClass = (row) => {
    const action = row?.action
    if (action === 'memo_created') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
    if (action === 'memo_updated') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    if (action === 'memo_deleted' || action === 'memo_attachment_removed') return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300'
    if (action === 'memo_attachment_downloaded') return 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300'
    if (row?.transition) return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
    if (action === 'approve') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
    if (action === 'recommend') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    if (action === 'forward') return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
    return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
}

const isViewableMemo = (document) => document?.document_type === 'memo'
    && document.public_id
    && !document.deleted_at

const formatDate = (value) => {
    if (!value) return '-'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return '-'
    return date.toLocaleString()
}

onMounted(() => fetchAuditTrails())
</script>
