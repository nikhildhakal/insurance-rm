<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Workflows</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Create and manage document approval workflows
                    </p>
                </div>
                <router-link to="/docs/workflow-setup">
                    <AppButton variant="primary">
                        <PlusCircle class="w-4 h-4" /> Create Workflow
                    </AppButton>
                </router-link>
            </div>

            <!-- Table -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                <th class="px-4 md:px-5 py-3 font-semibold">Actions</th>
                                <th class="px-4 md:px-5 py-3 font-semibold">Name</th>
                                <th class="px-4 md:px-5 py-3 font-semibold">Description</th>
                                <th class="px-4 md:px-5 py-3 font-semibold">Steps</th>
                                <th class="px-4 md:px-5 py-3 font-semibold">Transitions</th>
                                <th class="px-4 md:px-5 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="6" class="text-center py-12 text-gray-400">
                                    <Loader2 class="w-6 h-6 animate-spin mx-auto" />
                                </td>
                            </tr>
                            <tr v-else-if="workflows.length === 0">
                                <td colspan="6" class="text-center py-16">
                                    <div class="flex flex-col items-center gap-2 text-gray-400">
                                        <GitBranch class="w-8 h-8 opacity-40" />
                                        <p class="text-sm">No workflows found</p>
                                        <router-link to="/docs/workflows/create"
                                            class="text-xs text-indigo-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                            Create your first workflow
                                        </router-link>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="workflow in workflows"
                                :key="workflow.id"
                                class="border-b border-gray-100 dark:border-gray-800 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">

                                <!-- Actions -->
                                <td class="px-4 md:px-5 py-3">
                                    <div class="flex items-center gap-1">
                                        <router-link :to="`/docs/workflows/${workflow.id}/edit`">
                                            <AppButton variant="icon-primary" title="Edit">
                                                <Pencil class="w-4 h-4" />
                                            </AppButton>
                                        </router-link>
                                        <AppButton variant="icon-secondary" title="View Details" @click="openView(workflow)">
                                            <Eye class="w-4 h-4" />
                                        </AppButton>
                                        <AppButton variant="icon-danger" title="Delete" @click="confirmDelete(workflow)">
                                            <Trash2 class="w-4 h-4" />
                                        </AppButton>
                                    </div>
                                </td>

                                <!-- Name -->
                                <td class="px-4 md:px-5 py-3 font-medium">
                                    {{ workflow.name }}
                                    <span v-if="workflow.is_in_use"
                                        class="ml-1.5 inline-flex items-center gap-0.5 text-xs text-gray-400 dark:text-gray-500"
                                        title="Attached to documents">
                                        <Link class="w-3 h-3" />
                                    </span>
                                </td>

                                <!-- Description -->
                                <td class="px-4 md:px-5 py-3 text-gray-500 dark:text-gray-400 max-w-xs truncate">
                                    {{ workflow.description || '—' }}
                                </td>

                                <!-- Steps -->
                                <td class="px-4 md:px-5 py-3">
                                    <span class="inline-flex items-center gap-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-xs font-medium px-2.5 py-1 rounded-full">
                                        <Layers class="w-3.5 h-3.5" />
                                        {{ workflow.steps_count ?? workflow.steps?.length ?? 0 }}
                                    </span>
                                </td>

                                <!-- Transitions -->
                                <td class="px-4 md:px-5 py-3">
                                    <span class="inline-flex items-center gap-1 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 text-xs font-medium px-2.5 py-1 rounded-full">
                                        <ArrowRight class="w-3.5 h-3.5" />
                                        {{ workflow.transitions_count ?? workflow.transitions?.length ?? 0 }}
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="px-4 md:px-5 py-3">
                                    <span v-if="workflow.is_draft" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-orange-50 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400">
                                        <XCircle class="w-3.5 h-3.5" />
                                        Draft
                                    </span>
                                    <span v-else-if="workflow.is_active"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400">
                                        <CheckCircle class="w-3.5 h-3.5" />
                                        Active
                                    </span>
                                    <span v-else
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400">
                                        <XCircle class="w-3.5 h-3.5" />
                                        Inactive
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- View Detail Modal -->
            <AppTeleport
                v-model="showViewModal"
                :title="viewWorkflow?.name || 'Workflow Details'"
                size="lg"
                @close="closeViewModal">

                <div v-if="viewLoading" class="flex items-center justify-center py-12">
                    <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
                </div>

                <div v-else-if="viewWorkflow" class="space-y-6">

                    <!-- Meta -->
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Description</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ viewWorkflow.description || 'No description' }}</p>
                        </div>
                        <span v-if="viewWorkflow.is_active"
                            class="flex-shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400">
                            <CheckCircle class="w-3.5 h-3.5" /> Active
                        </span>
                        <span v-else
                            class="flex-shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-500">
                            <XCircle class="w-3.5 h-3.5" /> Inactive
                        </span>
                    </div>

                    <!-- Steps -->
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2 mb-3">
                            Steps ({{ viewWorkflow.steps?.length || 0 }})
                        </h3>
                        <div v-if="!viewWorkflow.steps?.length" class="text-sm text-gray-400 italic">No steps defined.</div>
                        <div v-else class="space-y-2">
                            <div
                                v-for="(step, i) in viewWorkflow.steps"
                                :key="step.id"
                                class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700">
                                <div class="w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                    {{ step.position || i + 1 }}
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-sm">{{ step.name }}</p>
                                    <p class="text-xs text-gray-400 font-mono">{{ step.slug }}</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span v-if="step.is_initial"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                                        Initial
                                    </span>
                                    <span v-if="step.is_final"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400">
                                        Final
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Transitions -->
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2 mb-3">
                            Transitions ({{ viewWorkflow.transitions?.length || 0 }})
                        </h3>
                        <div v-if="!viewWorkflow.transitions?.length" class="text-sm text-gray-400 italic">No transitions defined.</div>
                        <div v-else class="space-y-2">
                            <div
                                v-for="transition in viewWorkflow.transitions"
                                :key="transition.id"
                                class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">

                                <!-- Transition header -->
                                <div class="flex flex-wrap items-center gap-3 p-3">
                                    <div class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                        T
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-medium text-sm">{{ transition.name }}</p>
                                        <p class="text-xs text-gray-400 font-mono">{{ transition.slug }}</p>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                        <span>{{ transition.from_step?.name || '—' }}</span>
                                        <ArrowRight class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ transition.to_step?.name || '—' }}</span>
                                    </div>
                                    <span v-if="transition.requires_recipient"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400">
                                        Needs recipient
                                    </span>
                                </div>

                                <!-- Recipients -->
                                <div v-if="transition.requires_recipient"
                                    class="border-t border-gray-100 dark:border-gray-800 px-3 py-2">
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 flex items-center gap-1.5 mb-2">
                                        <Users class="w-3.5 h-3.5" /> Eligible Recipients
                                    </p>
                                    <div v-if="transition.roles?.length || transition.users?.length" class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="role in transition.roles"
                                            :key="'vr-' + role.id"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-xs font-medium">
                                            <Shield class="w-2.5 h-2.5" /> {{ role.name }}
                                        </span>
                                        <span
                                            v-for="user in transition.users"
                                            :key="'vu-' + user.id"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 text-xs font-medium">
                                            <UserCheck class="w-2.5 h-2.5" /> {{ user.name }}
                                        </span>
                                    </div>
                                    <p v-else class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1">
                                        <AlertCircle class="w-3 h-3 flex-shrink-0" />
                                        No recipients defined — any user can receive this document.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <template #footer>
                    <AppButton variant="secondary" @click="closeViewModal">Close</AppButton>
                    <router-link :to="`/docs/workflows/${viewWorkflow?.id}/edit`" @click="closeViewModal">
                        <AppButton variant="primary">
                            <Pencil class="w-4 h-4" /> Edit Workflow
                        </AppButton>
                    </router-link>
                </template>
            </AppTeleport>

            <!-- Delete Modal -->
            <AppTeleport
                v-model="showDeleteModal"
                title="Delete Workflow"
                size="sm"
                @close="closeDeleteModal">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                        <Trash2 class="w-5 h-5 text-red-500" />
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">This action cannot be undone.</p>
                </div>
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Are you sure you want to delete
                    <span class="font-semibold">{{ deleteTarget?.name }}</span>?
                </p>
                <p class="text-xs text-gray-400 mt-2">All associated steps, transitions, and assignments will be removed.</p>
                <template #footer>
                    <AppButton variant="secondary" @click="closeDeleteModal">Cancel</AppButton>
                    <AppButton variant="danger" :loading="deleteSaving" @click="doDelete">Delete</AppButton>
                </template>
            </AppTeleport>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import {
    PlusCircle, Pencil, Trash2, Loader2, Eye,
    CheckCircle, XCircle, Layers, ArrowRight,
    GitBranch, Link, Users, Shield, UserCheck, AlertCircle,
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

// ---------------------------------------------------------------------------
// List
// ---------------------------------------------------------------------------
const workflows = ref([])
const loading = ref(false)

const sortWorkflows = (items) =>
    [...items].sort((a, b) => (a.name || '').localeCompare(b.name || ''))

const fetchWorkflows = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/workflows')
        workflows.value = sortWorkflows(Array.isArray(data) ? data : (data?.data ?? []))
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load workflows')
    } finally {
        loading.value = false
    }
}

// ---------------------------------------------------------------------------
// View modal
// ---------------------------------------------------------------------------
const showViewModal = ref(false)
const viewWorkflow = ref(null)
const viewLoading = ref(false)

const openView = async (workflow) => {
    showViewModal.value = true
    viewWorkflow.value = null
    viewLoading.value = true
    try {
        const { data } = await api.get(`/api/document-management/workflows/${workflow.id}`)
        viewWorkflow.value = data
    } catch {
        toast.error('Failed to load workflow details')
        showViewModal.value = false
    } finally {
        viewLoading.value = false
    }
}

const closeViewModal = () => {
    showViewModal.value = false
    viewWorkflow.value = null
}

// ---------------------------------------------------------------------------
// Delete modal
// ---------------------------------------------------------------------------
const showDeleteModal = ref(false)
const deleteTarget = ref(null)
const deleteSaving = ref(false)

const confirmDelete = (workflow) => {
    deleteTarget.value = workflow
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
        await api.delete(`/api/document-management/workflows/${deleteTarget.value.id}`)
        workflows.value = workflows.value.filter(w => w.id !== deleteTarget.value.id)
        closeDeleteModal()
        toast.success('Workflow deleted')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to delete workflow')
    } finally {
        deleteSaving.value = false
    }
}

// ---------------------------------------------------------------------------
// Init
// ---------------------------------------------------------------------------
onMounted(fetchWorkflows)
</script>