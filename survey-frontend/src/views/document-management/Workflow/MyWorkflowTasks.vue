<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">My Workflow Tasks</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Documents currently assigned to you for action
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ documents.length }} task{{ documents.length !== 1 ? 's' : '' }}
                    </span>
                </div>
            </div>

            <!-- Loading -->
            <div v-if="loading" class="flex items-center justify-center py-20">
                <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
            </div>

            <!-- Empty -->
            <div v-else-if="documents.length === 0"
                class="flex flex-col items-center justify-center py-20 gap-3 text-gray-400">
                <CheckCircle class="w-10 h-10 opacity-40" />
                <p class="text-base font-medium">All caught up!</p>
                <p class="text-sm">No documents are currently assigned to you.</p>
            </div>

            <!-- Task list -->
            <div v-else class="space-y-4">
                <div
                    v-for="document in documents"
                    :key="document.public_id || document.id"
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">

                    <!-- Document header -->
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 px-5 py-4 border-b border-gray-100 dark:border-gray-800">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
                                    {{ document.name }}
                                </h2>
                                <span v-if="document.category?.name"
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400">
                                    {{ document.category.name }}
                                </span>
                            </div>
                            <p v-if="document.description"
                                class="text-xs text-gray-500 dark:text-gray-400 line-clamp-1">
                                {{ document.description }}
                            </p>
                        </div>

                        <!-- File link -->
                        <a v-if="document.file_url"
                            :href="document.file_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex-shrink-0 inline-flex items-center gap-1.5 text-xs text-indigo-600 dark:text-indigo-400 hover:underline">
                            <ExternalLink class="w-3.5 h-3.5" />
                            Open file
                        </a>
                    </div>

                    <!-- Workflow context -->
                    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                        <div class="flex items-center gap-1.5">
                            <GitBranch class="w-3.5 h-3.5 text-indigo-400" />
                            <span class="font-medium text-gray-700 dark:text-gray-300">
                                {{ document.workflow?.name || 'No workflow' }}
                            </span>
                        </div>
                        <div v-if="document.currentStep" class="flex items-center gap-1.5">
                            <ArrowRight class="w-3.5 h-3.5" />
                            <span>Current step:</span>
                            <span class="font-medium text-indigo-600 dark:text-indigo-400">
                                {{ document.currentStep.name }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <User class="w-3.5 h-3.5" />
                            <span>Created by {{ document.creator?.name || '—' }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Clock class="w-3.5 h-3.5" />
                            <span>{{ formatDate(document.updated_at || document.created_at) }}</span>
                        </div>
                    </div>

                    <!-- Available transitions -->
                    <div class="px-5 py-4">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-3 flex items-center gap-1.5">
                            <Workflow class="w-3.5 h-3.5" />
                            Available Actions
                        </p>

                        <div v-if="transitionsLoading[getKey(document)]"
                            class="flex items-center gap-2 text-xs text-gray-400">
                            <Loader2 class="w-3.5 h-3.5 animate-spin" />
                            Loading transitions...
                        </div>

                        <div v-else-if="!getTransitions(document).length"
                            class="text-xs text-gray-400 italic">
                            No transitions available from this step.
                        </div>

                        <div v-else class="flex flex-wrap gap-2">
                            <button
                                v-for="transition in getTransitions(document)"
                                :key="transition.id"
                                @click="openTransition(document, transition)"
                                :class="transitionButtonClass(transition)"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                <component :is="transitionIcon(transition)" class="w-4 h-4" />
                                {{ transition.name }}
                                <span class="text-xs opacity-70">
                                    → {{ transition.to_step?.name }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transition Modal -->
            <AppTeleport
                v-model="showTransitionModal"
                :title="selectedTransition?.name ?? 'Execute Transition'"
                size="md"
                @close="closeTransitionModal">
                <div class="space-y-4">

                    <!-- Document info -->
                    <div v-if="transitionTarget"
                        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Document</p>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ transitionTarget.name }}
                        </p>
                        <p v-if="selectedTransition" class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                            <span>{{ selectedTransition.from_step?.name }}</span>
                            <ArrowRight class="w-3 h-3" />
                            <span class="text-indigo-500 dark:text-indigo-400">{{ selectedTransition.to_step?.name }}</span>
                        </p>
                    </div>

                    <!-- Recipient selection -->
                    <div v-if="selectedTransition?.requires_recipient" class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Assign To <span class="text-red-500">*</span>
                        </label>
                        <div v-if="assignableUsersLoading"
                            class="flex items-center gap-2 py-3 text-xs text-gray-400">
                            <Loader2 class="w-3.5 h-3.5 animate-spin" />
                            Loading eligible users...
                        </div>
                        <template v-else>
                            <select
                                v-model="transitionForm.user_ids"
                                multiple
                                size="6"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                <option
                                    v-for="user in assignableUsers"
                                    :key="user.id"
                                    :value="user.id">
                                    {{ user.name }}{{ user.role ? ` — ${user.role}` : '' }}
                                </option>
                            </select>
                            <p class="text-xs text-gray-400">Hold Ctrl / Cmd to select multiple.</p>
                            <p v-if="assignableUsers.length === 0" class="text-xs text-amber-600 dark:text-amber-400">
                                No eligible recipients defined for this transition.
                            </p>
                        </template>
                    </div>

                    <!-- Remarks -->
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Remarks</label>
                        <textarea
                            v-model="transitionForm.remarks"
                            rows="3"
                            placeholder="Add any notes or context..."
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                    </div>

                    <p v-if="transitionError" class="text-sm text-red-500">{{ transitionError }}</p>
                </div>
                <template #footer>
                    <AppButton variant="secondary" @click="closeTransitionModal">Cancel</AppButton>
                    <AppButton
                        variant="primary"
                        :loading="transitionSaving"
                        @click="submitTransition">
                        <ArrowRight class="w-4 h-4" />
                        {{ selectedTransition?.name ?? 'Submit' }}
                    </AppButton>
                </template>
            </AppTeleport>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import {
    Loader2, CheckCircle, ExternalLink, GitBranch,
    ArrowRight, User, Clock, Send, ThumbsUp, BadgeCheck,
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

// ---------------------------------------------------------------------------
// Data
// ---------------------------------------------------------------------------
const documents          = ref([])
const loading            = ref(false)
const transitionsCache   = ref({})   // { [docKey]: transitions[] }
const transitionsLoading = ref({})   // { [docKey]: bool }

const getKey = (doc) => doc.public_id || doc.id

const getTransitions = (doc) => transitionsCache.value[getKey(doc)] ?? []

// ---------------------------------------------------------------------------
// Fetch documents (active assignments only)
// ---------------------------------------------------------------------------
const fetchTasks = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/documents/my-tasks')
        documents.value = Array.isArray(data) ? data : (data?.data ?? [])
        // Pre-fetch transitions for all loaded documents in parallel
        await Promise.all(documents.value.map(fetchTransitions))
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load tasks')
    } finally {
        loading.value = false
    }
}

const fetchTransitions = async (doc) => {
    const key = getKey(doc)
    if (transitionsCache.value[key]) return
    transitionsLoading.value = { ...transitionsLoading.value, [key]: true }
    try {
        const { data } = await api.get(
            `/api/document-management/documents/${key}/available-transitions`
        )
        transitionsCache.value = {
            ...transitionsCache.value,
            [key]: Array.isArray(data) ? data : [],
        }
    } catch {
        transitionsCache.value = { ...transitionsCache.value, [key]: [] }
    } finally {
        const updated = { ...transitionsLoading.value }
        delete updated[key]
        transitionsLoading.value = updated
    }
}

// ---------------------------------------------------------------------------
// Transition modal
// ---------------------------------------------------------------------------
const showTransitionModal   = ref(false)
const transitionTarget      = ref(null)
const selectedTransition    = ref(null)
const assignableUsers       = ref([])
const assignableUsersLoading = ref(false)
const transitionSaving      = ref(false)
const transitionError       = ref('')
const transitionForm        = ref({ user_ids: [], remarks: '' })

const openTransition = async (doc, transition) => {
    transitionTarget.value   = doc
    selectedTransition.value = transition
    transitionForm.value     = { user_ids: [], remarks: '' }
    transitionError.value    = ''
    showTransitionModal.value = true

    if (transition.requires_recipient) {
        assignableUsersLoading.value = true
        try {
            const { data } = await api.get(
                `/api/document-management/transitions/${transition.id}/assignable-users`
            )
            assignableUsers.value = Array.isArray(data) ? data : (data?.data ?? [])
        } catch {
            assignableUsers.value = []
        } finally {
            assignableUsersLoading.value = false
        }
    } else {
        assignableUsers.value = []
    }
}

const closeTransitionModal = () => {
    showTransitionModal.value = false
    transitionTarget.value    = null
    selectedTransition.value  = null
    transitionError.value     = ''
}

const submitTransition = async () => {
    if (!transitionTarget.value || !selectedTransition.value) return

    transitionError.value = ''
    const transition = selectedTransition.value
    const userIds    = transitionForm.value.user_ids.map(Number).filter(Boolean)

    if (transition.requires_recipient && userIds.length === 0) {
        transitionError.value = 'Please select at least one recipient.'
        return
    }

    transitionSaving.value = true
    try {
        await api.post(
            `/api/document-management/documents/${getKey(transitionTarget.value)}/transition`,
            {
                transition_id: transition.id,
                user_ids:      userIds,
                remarks:       transitionForm.value.remarks.trim() || null,
            }
        )

        // Remove document from task list since it's no longer assigned to this user
        const key = getKey(transitionTarget.value)
        documents.value = documents.value.filter(d => getKey(d) !== key)
        delete transitionsCache.value[key]

        closeTransitionModal()
        toast.success(`${transition.name} completed`)
    } catch (error) {
        transitionError.value = error.response?.data?.message || 'Failed to execute transition'
        toast.error(transitionError.value)
    } finally {
        transitionSaving.value = false
    }
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const transitionButtonClass = (transition) => {
    const slug = transition.to_step?.slug ?? ''
    if (slug.includes('approv') || transition.to_step?.is_final) {
        return 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 hover:bg-green-100 dark:hover:bg-green-900/30 border border-green-200 dark:border-green-800'
    }
    if (slug.includes('reject') || slug.includes('return')) {
        return 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 border border-red-200 dark:border-red-800'
    }
    return 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-800'
}

const transitionIcon = (transition) => {
    const slug = transition.to_step?.slug ?? ''
    if (slug.includes('approv') || transition.to_step?.is_final) return BadgeCheck
    if (slug.includes('recommend')) return ThumbsUp
    return Send
}

const formatDate = (value) => {
    if (!value) return '—'
    const d = new Date(value)
    if (Number.isNaN(d.getTime())) return '—'
    return d.toLocaleString()
}

onMounted(fetchTasks)
</script>