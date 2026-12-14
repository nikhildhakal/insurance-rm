<template>
    <AppLayout>
        <div class="p-4 md:p-6 max-w-5xl mx-auto space-y-5">
            <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                <router-link to="/docs/memos" class="hover:text-indigo-600">Memos</router-link>
                <ChevronRight class="w-4 h-4" />
                <span>Memo Detail</span>
            </div>

            <div v-if="loading" class="py-20 flex justify-center">
                <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
            </div>

            <template v-else-if="memo">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ memo.name }}</h1>
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300">
                                {{ memo.current_step?.name || 'Draft' }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            {{ memo.category?.name }} · Created by {{ memo.creator?.name || 'Unknown' }} · {{ formatDate(memo.created_at) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <AppButton v-if="isDraft" variant="secondary" @click="router.push(`/docs/memos/${memo.public_id}/edit`)">
                            <Pencil class="w-4 h-4" /> Edit Draft
                        </AppButton>
                        <AppButton v-if="availableTransitions.length" variant="primary" @click="openForward()">
                            <Forward class="w-4 h-4" /> {{ isDraft ? 'Send Memo' : 'Forward' }}
                        </AppButton>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <div class="lg:col-span-2 space-y-5">
                        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5">
                            <h2 class="text-sm font-semibold border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">Memo</h2>
                            <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-6">{{ memo.description }}</p>
                        </section>

                        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5">
                            <h2 class="text-sm font-semibold mb-4">Circulation History</h2>
                            <div v-if="!memo.transition_events?.length" class="text-sm text-gray-400 py-5 text-center">
                                This memo has not been sent yet.
                            </div>
                            <div v-else class="space-y-5">
                                <div v-for="event in memo.transition_events" :key="event.public_id" class="relative pl-7">
                                    <div class="absolute left-1 top-1.5 w-3 h-3 rounded-full bg-indigo-500" />
                                    <div class="absolute left-[9px] top-4 bottom-[-22px] w-px bg-gray-200 dark:bg-gray-700" />
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-1">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ event.transition?.name || 'Workflow action' }} by {{ event.actor?.name || 'System' }}
                                            </p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                To {{ recipientNames(event) }}
                                            </p>
                                        </div>
                                        <span class="text-xs text-gray-400">{{ formatDateTime(event.acted_at) }}</span>
                                    </div>
                                    <p v-if="event.remarks" class="text-sm text-gray-600 dark:text-gray-400 mt-2 whitespace-pre-wrap">{{ event.remarks }}</p>
                                    <AttachmentList v-if="event.attachments?.length" :attachments="event.attachments" class="mt-3"
                                        @download="downloadAttachment" />
                                </div>
                            </div>
                        </section>
                    </div>

                    <div class="space-y-5">
                        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5">
                            <h2 class="text-sm font-semibold mb-3">Original Attachments</h2>
                            <p v-if="!memo.attachments?.length" class="text-sm text-gray-400">No attachments</p>
                            <AttachmentList v-else :attachments="memo.attachments" @download="downloadAttachment" />
                        </section>

                        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 space-y-3">
                            <h2 class="text-sm font-semibold">Workflow</h2>
                            <div>
                                <p class="text-xs text-gray-400">Workflow</p>
                                <p class="text-sm font-medium mt-0.5">{{ memo.workflow?.name || 'Not selected' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-400">Current step</p>
                                <p class="text-sm font-medium mt-0.5">{{ memo.current_step?.name || 'Draft' }}</p>
                            </div>
                            <div v-if="memo.active_assignments?.length">
                                <p class="text-xs text-gray-400">Assigned to</p>
                                <p class="text-sm font-medium mt-0.5">
                                    {{ memo.active_assignments.map(item => item.assignee?.name).filter(Boolean).join(', ') }}
                                </p>
                            </div>
                        </section>
                    </div>
                </div>
            </template>

            <AppTeleport v-model="showForward" :title="isDraft ? 'Send Memo' : 'Forward Memo'" size="lg" @close="closeForward">
                <div class="space-y-5">
                    <div v-if="availableTransitions.length > 1" class="space-y-1.5">
                        <label class="text-sm font-medium">Action</label>
                        <select v-model="form.transition_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" @change="loadRecipients">
                            <option v-for="transition in availableTransitions" :key="transition.id" :value="transition.id">
                                {{ transition.name }}
                            </option>
                        </select>
                    </div>

                    <div v-if="selectedTransition?.requires_recipient" class="space-y-2">
                        <label class="text-sm font-medium">Recipients <span class="text-red-500">*</span></label>
                        <div v-if="recipientsLoading" class="py-6 flex justify-center"><Loader2 class="w-5 h-5 animate-spin" /></div>
                        <div v-else class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                            <div class="px-3 py-2 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-700">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                    <Users class="w-3.5 h-3.5" />
                                    Eligible Recipients
                                    <span class="font-normal text-gray-400 dark:text-gray-500">— configured by the selected workflow action</span>
                                </p>
                            </div>

                            <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <label class="text-xs font-medium text-gray-600 dark:text-gray-400 flex items-center gap-1">
                                        <Shield class="w-3 h-3" /> By Role
                                    </label>
                                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-2 space-y-1 max-h-36 overflow-y-auto">
                                        <p v-if="recipientRoles.length === 0" class="text-xs text-gray-400 italic px-1 py-0.5">
                                            No roles available
                                        </p>
                                        <label v-for="role in recipientRoles" :key="role.id"
                                            class="flex items-center gap-2 px-1.5 py-1 rounded hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer group"
                                            :class="{ 'opacity-50 cursor-not-allowed': !role.user_ids?.length }">
                                            <input v-model="form.role_ids" type="checkbox" :value="role.id"
                                                :disabled="!role.user_ids?.length"
                                                class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50" />
                                            <span class="flex-1 min-w-0 text-xs text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-gray-100 leading-tight truncate">
                                                {{ role.display_name || role.name }}
                                            </span>
                                            <span class="text-[10px] text-gray-400 whitespace-nowrap">
                                                {{ role.user_ids?.length || 0 }} {{ role.user_ids?.length === 1 ? 'user' : 'users' }}
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <label class="text-xs font-medium text-gray-600 dark:text-gray-400 flex items-center gap-1">
                                        <UserCheck class="w-3 h-3" /> Specific Users
                                    </label>
                                    <div class="relative">
                                        <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" />
                                        <input v-model="recipientSearch" type="text" placeholder="Search users..."
                                            class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-2 space-y-1 max-h-28 overflow-y-auto">
                                        <p v-if="filteredSpecificRecipients.length === 0" class="text-xs text-gray-400 italic px-1 py-0.5">
                                            {{ recipientSearch ? 'No users match' : 'No users available' }}
                                        </p>
                                        <label v-for="user in filteredSpecificRecipients" :key="user.id"
                                            class="flex items-center gap-2 px-1.5 py-1 rounded hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer group">
                                            <input v-model="form.specific_user_ids" type="checkbox" :value="user.id"
                                                class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50" />
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs text-gray-700 dark:text-gray-300 leading-tight truncate">{{ user.name }}</p>
                                                <p v-if="user.email" class="text-xs text-gray-400 truncate leading-tight">{{ user.email }}</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div v-if="form.role_ids.length || form.specific_user_ids.length" class="px-3 pb-3 space-y-2">
                                <div class="flex flex-wrap gap-1.5">
                                    <span v-for="role in selectedRecipientRoles" :key="`r-${role.id}`"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-xs font-medium">
                                        <Shield class="w-2.5 h-2.5" />
                                        {{ role.display_name || role.name }}
                                        <button type="button" class="ml-0.5 hover:text-indigo-800 dark:hover:text-indigo-200"
                                            @click="form.role_ids = form.role_ids.filter(id => id !== role.id)">
                                            <X class="w-3 h-3" />
                                        </button>
                                    </span>
                                    <span v-for="user in selectedSpecificRecipients" :key="`u-${user.id}`"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 text-xs font-medium">
                                        <UserCheck class="w-2.5 h-2.5" />
                                        {{ user.name }}
                                        <button type="button" class="ml-0.5 hover:text-violet-800 dark:hover:text-violet-200"
                                            @click="form.specific_user_ids = form.specific_user_ids.filter(id => id !== user.id)">
                                            <X class="w-3 h-3" />
                                        </button>
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ selectedRecipientIds.length }} unique {{ selectedRecipientIds.length === 1 ? 'recipient' : 'recipients' }} selected
                                </p>
                            </div>
                            <p v-else class="px-3 pb-3 text-xs text-amber-600 dark:text-amber-400">
                                Select at least one role or specific user.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Remarks</label>
                        <textarea v-model="form.remarks" rows="4" maxlength="5000" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-y" placeholder="Add forwarding remarks…" />
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium">Additional attachments</label>
                        <input type="file" multiple @change="selectForwardFiles"
                            class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-600" />
                        <div v-if="form.attachments.length" class="space-y-1">
                            <div v-for="(file, index) in form.attachments" :key="`${file.name}-${index}`" class="flex justify-between gap-3 text-sm rounded-lg bg-gray-50 dark:bg-gray-800 px-3 py-2">
                                <span class="truncate">{{ file.name }}</span>
                                <button type="button" class="text-red-500" @click="form.attachments.splice(index, 1)"><X class="w-4 h-4" /></button>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400">Up to 10 files, 50 MB each.</p>
                    </div>

                    <p v-if="forwardError" class="text-sm text-red-500">{{ forwardError }}</p>
                </div>
                <template #footer>
                    <AppButton variant="secondary" @click="closeForward">Cancel</AppButton>
                    <AppButton variant="primary" :loading="forwarding" @click="submitForward">
                        {{ selectedTransition?.name || 'Submit' }}
                    </AppButton>
                </template>
            </AppTeleport>
        </div>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, defineComponent, h, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ChevronRight, Download, File, Forward, Loader2, Pencil, Search, Shield, UserCheck, Users, X } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

const AttachmentList = defineComponent({
    props: { attachments: { type: Array, default: () => [] } },
    emits: ['download'],
    setup(props, { emit }) {
        return () => h('div', { class: 'space-y-2' }, props.attachments.map(attachment =>
            h('button', {
                type: 'button',
                class: 'w-full flex items-center gap-2 text-left rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-2 hover:border-indigo-300 dark:hover:border-indigo-700',
                onClick: () => emit('download', attachment),
            }, [
                h(File, { class: 'w-4 h-4 text-indigo-500 flex-shrink-0' }),
                h('span', { class: 'text-sm truncate flex-1' }, attachment.original_name),
                h(Download, { class: 'w-4 h-4 text-gray-400 flex-shrink-0' }),
            ])
        ))
    },
})

const route = useRoute()
const router = useRouter()
const memo = ref(null)
const loading = ref(true)
const availableTransitions = ref([])
const showForward = ref(false)
const recipientRoles = ref([])
const specificRecipients = ref([])
const recipientSearch = ref('')
const recipientsLoading = ref(false)
const forwarding = ref(false)
const forwardError = ref('')
const form = reactive({ transition_id: '', role_ids: [], specific_user_ids: [], remarks: '', attachments: [] })
const isDraft = computed(() => !memo.value?.transition_events?.length)
const selectedTransition = computed(() => availableTransitions.value.find(item => item.id === Number(form.transition_id)))
const filteredSpecificRecipients = computed(() => {
    const search = recipientSearch.value.trim().toLowerCase()
    if (!search) return specificRecipients.value
    return specificRecipients.value.filter(user =>
        user.name?.toLowerCase().includes(search) || user.email?.toLowerCase().includes(search),
    )
})
const selectedRecipientRoles = computed(() => recipientRoles.value.filter(role =>
    form.role_ids.some(id => Number(id) === Number(role.id)),
))
const selectedSpecificRecipients = computed(() => specificRecipients.value.filter(user =>
    form.specific_user_ids.some(id => Number(id) === Number(user.id)),
))
const selectedRecipientIds = computed(() => {
    const roleUserIds = selectedRecipientRoles.value.flatMap(role => role.user_ids || [])
    return [...new Set([...roleUserIds, ...form.specific_user_ids].map(Number).filter(Number.isInteger))]
})

const fetchMemo = async () => {
    loading.value = true
    try {
        const [{ data: memoData }, { data: transitionData }] = await Promise.all([
            api.get(`/api/document-management/memos/${route.params.id}`),
            api.get(`/api/document-management/documents/${route.params.id}/available-transitions`),
        ])
        memo.value = memoData
        availableTransitions.value = Array.isArray(transitionData) ? transitionData : (transitionData?.data || [])
        if (route.query.send === '1' && availableTransitions.value.length) {
            await openForward()
            router.replace({ path: route.path })
        }
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load memo')
        router.push('/docs/memos')
    } finally {
        loading.value = false
    }
}

const openForward = async () => {
    if (!availableTransitions.value.length) return
    form.transition_id = availableTransitions.value[0].id
    form.role_ids = []
    form.specific_user_ids = []
    form.remarks = ''
    form.attachments = []
    recipientSearch.value = ''
    forwardError.value = ''
    showForward.value = true
    await loadRecipients()
}

const closeForward = () => { showForward.value = false }
const loadRecipients = async () => {
    form.role_ids = []
    form.specific_user_ids = []
    recipientRoles.value = []
    specificRecipients.value = []
    recipientSearch.value = ''
    if (!selectedTransition.value?.requires_recipient) return
    recipientsLoading.value = true
    try {
        const { data } = await api.get(`/api/document-management/transitions/${selectedTransition.value.id}/assignable-users`)
        if (Array.isArray(data)) {
            specificRecipients.value = data
        } else {
            recipientRoles.value = data?.roles || []
            specificRecipients.value = data?.specific_users || []
        }
    } catch {
        toast.error('Failed to load eligible recipients')
    } finally {
        recipientsLoading.value = false
    }
}

const selectForwardFiles = event => {
    const selected = Array.from(event.target.files || [])
    if (form.attachments.length + selected.length > 10) {
        toast.error('You can add at most 10 attachments per action')
    } else {
        form.attachments.push(...selected)
    }
    event.target.value = ''
}

const submitForward = async () => {
    forwardError.value = ''
    if (selectedTransition.value?.requires_recipient && !selectedRecipientIds.value.length) {
        forwardError.value = 'Select at least one recipient.'
        return
    }
    forwarding.value = true
    try {
        const payload = new FormData()
        payload.append('transition_id', String(form.transition_id))
        selectedRecipientIds.value.forEach(id => payload.append('user_ids[]', String(id)))
        if (form.remarks.trim()) payload.append('remarks', form.remarks.trim())
        form.attachments.forEach(file => payload.append('attachments[]', file))
        await api.post(`/api/document-management/documents/${memo.value.public_id}/transition`, payload)
        toast.success(isDraft.value ? 'Memo sent' : 'Memo forwarded')
        closeForward()
        await fetchMemo()
    } catch (error) {
        forwardError.value = error.response?.data?.message || 'Failed to submit memo'
    } finally {
        forwarding.value = false
    }
}

const downloadAttachment = async attachment => {
    try {
        const { data } = await api.get(
            `/api/document-management/memos/${memo.value.public_id}/attachments/${attachment.public_id}`,
            { responseType: 'blob' },
        )
        const url = URL.createObjectURL(data)
        const link = document.createElement('a')
        link.href = url
        link.download = attachment.original_name
        link.click()
        URL.revokeObjectURL(url)
    } catch {
        toast.error('Failed to download attachment')
    }
}

const recipientNames = event => {
    const names = (event.actions || []).map(action => action.to_user?.name).filter(Boolean)
    return names.length ? names.join(', ') : 'No recipient'
}
const formatDate = value => value ? formatAdDate(value) : '—'
const formatDateTime = value => value ? new Date(value).toLocaleString() : '—'

onMounted(fetchMemo)
</script>
