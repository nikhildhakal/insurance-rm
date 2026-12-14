<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">Memos</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Create, receive, and forward internal memos.
                    </p>
                </div>
                <AppButton v-if="canCreate" variant="primary" @click="router.push('/docs/memos/create')">
                    <Plus class="w-4 h-4" /> Create Memo
                </AppButton>
            </div>

            <div class="flex gap-1 p-1 rounded-xl bg-gray-100 dark:bg-gray-900 w-fit">
                <button v-for="tab in tabs" :key="tab.value" type="button"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition-colors"
                    :class="box === tab.value
                        ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-sm'
                        : 'text-gray-500 hover:text-gray-900 dark:hover:text-gray-100'"
                    @click="changeBox(tab.value)">
                    {{ tab.label }}
                </button>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                <div v-if="loading" class="py-16 flex justify-center">
                    <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
                </div>
                <div v-else-if="memos.length === 0" class="py-16 text-center text-gray-400">
                    <Inbox class="w-9 h-9 mx-auto mb-2 opacity-40" />
                    <p class="text-sm">No {{ box }} memos</p>
                </div>
                <div v-else class="divide-y divide-gray-100 dark:divide-gray-800">
                    <div v-for="memo in memos" :key="memo.public_id"
                        class="w-full px-5 py-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-gray-900 dark:text-gray-100 truncate">{{ memo.name }}</p>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300">
                                        {{ memo.current_step?.name || 'Draft' }}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">
                                    {{ memo.description }}
                                </p>
                                <div class="flex flex-wrap items-center gap-3 mt-2 text-xs text-gray-400">
                                    <span>{{ memo.category?.name || 'Uncategorized' }}</span>
                                    <span>{{ box === 'inbox' ? `From ${memo.creator?.name || 'Unknown'}` : `By ${memo.creator?.name || 'Unknown'}` }}</span>
                                    <span v-if="memo.all_attachments_count" class="inline-flex items-center gap-1">
                                        <Paperclip class="w-3.5 h-3.5" /> {{ memo.all_attachments_count }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex-shrink-0 flex flex-col items-end gap-2">
                                <p class="text-xs text-gray-400">{{ formatDate(memo.updated_at) }}</p>
                                <router-link :to="`/docs/memos/${memo.public_id}`"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                    <Eye class="w-3.5 h-3.5" /> View details
                                </router-link>
                                <router-link v-if="box === 'draft'" :to="`/docs/memos/${memo.public_id}/edit`"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-amber-600 dark:text-amber-400 hover:underline">
                                    <Pencil class="w-3.5 h-3.5" /> Edit draft
                                </router-link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, ref, watch } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRoute, useRouter } from 'vue-router'
import { Eye, Inbox, Loader2, Paperclip, Pencil, Plus } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const tabs = [
    { label: 'Inbox', value: 'inbox' },
    { label: 'Sent', value: 'sent' },
    { label: 'Drafts', value: 'draft' },
]
const box = computed(() => tabs.some(tab => tab.value === route.query.box) ? route.query.box : 'inbox')
const canCreate = computed(() => hasRole(auth.user, ['admin', 'super_admin'])
    || auth.user?.permissions?.includes('create document'))
const memos = ref([])
const loading = ref(false)

const fetchMemos = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/memos', { params: { box: box.value } })
        memos.value = Array.isArray(data) ? data : (data?.data || [])
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load memos')
    } finally {
        loading.value = false
    }
}

const changeBox = (value) => router.replace({ path: '/docs/memos', query: { box: value } })
const formatDate = value => value ? formatAdDate(value) : '—'

watch(box, fetchMemos)
onMounted(fetchMemos)
</script>
