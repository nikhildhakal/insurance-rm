<template>
    <AppLayout>
        <div class="p-4 md:p-6 max-w-3xl mx-auto space-y-6">

            <!-- Header -->
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-3">
                    <router-link to="/docs/workflows" class="hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                        Workflows
                    </router-link>
                    <ChevronRight class="w-4 h-4" />
                    <span class="text-gray-900 dark:text-gray-100 truncate max-w-[160px]">{{ workflowName || 'Workflow' }}</span>
                    <ChevronRight class="w-4 h-4" />
                    <span class="text-gray-900 dark:text-gray-100">Transitions</span>
                </div>
                <h1 class="text-xl font-bold">Define Transitions</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    Define how documents move between steps and who is eligible to receive them.
                </p>
            </div>

            <!-- Step indicator -->
            <StepIndicator :current="3" />

            <!-- Loading -->
            <div v-if="loading" class="flex items-center justify-center py-16">
                <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
            </div>

            <template v-else>
                <!-- Transitions list -->
                <div class="space-y-4">
                    <div
                        v-for="(transition, index) in transitions"
                        :key="transition._key"
                        class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">

                        <!-- Transition header -->
                        <div class="flex items-center gap-3 px-4 py-3 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-700">
                            <div class="w-7 h-7 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                T{{ index + 1 }}
                            </div>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 flex-1">
                                {{ transition.name || 'Unnamed transition' }}
                            </span>
                            <button
                                type="button"
                                @click="removeTransition(index)"
                                class="p-1 rounded text-red-400 hover:text-red-600 transition-colors">
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Transition fields -->
                        <div class="p-4 space-y-4">

                            <!-- Name + slug -->
                            <div class="flex items-center gap-2">
                                <div class="flex-1 space-y-1">
                                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                        Transition Name <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="transition.name"
                                        type="text"
                                        placeholder="e.g. Forward for Review"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                </div>
                                <div class="w-36 space-y-1">
                                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Slug</label>
                                    <input
                                        v-model="transition.slug"
                                        type="text"
                                        placeholder="forward"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                </div>
                            </div>

                            <!-- From → To + requires_recipient -->
                            <div class="flex flex-wrap items-end gap-3">
                                <div class="flex-1 min-w-[130px] space-y-1">
                                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">From Step</label>
                                    <select
                                        v-model="transition.from_step_id"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                        <option value="" disabled>Select step</option>
                                        <option v-for="step in workflowSteps" :key="step.id" :value="step.id">
                                            {{ step.name }}
                                        </option>
                                    </select>
                                </div>
                                <div class="flex items-center pb-2.5">
                                    <ArrowRight class="w-5 h-5 text-gray-400" />
                                </div>
                                <div class="flex-1 min-w-[130px] space-y-1">
                                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">To Step</label>
                                    <select
                                        v-model="transition.to_step_id"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                        <option value="" disabled>Select step</option>
                                        <option v-for="step in workflowSteps" :key="step.id" :value="step.id">
                                            {{ step.name }}
                                        </option>
                                    </select>
                                </div>
                                <div class="flex items-center pb-2.5">
                                    <label class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400 cursor-pointer whitespace-nowrap">
                                        <input
                                            type="checkbox"
                                            v-model="transition.requires_recipient"
                                            class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50"
                                            @change="!transition.requires_recipient && (transition.role_ids = [], transition.user_ids = [])" />
                                        Needs recipient
                                    </label>
                                </div>
                            </div>

                            <!-- Eligible recipients -->
                            <div v-if="transition.requires_recipient"
                                class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                                <div class="px-3 py-2 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-700">
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                        <Users class="w-3.5 h-3.5" />
                                        Eligible Recipients
                                        <span class="font-normal text-gray-400 dark:text-gray-500">— who can receive the document at the destination step</span>
                                    </p>
                                </div>
                                <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <!-- Roles -->
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400 flex items-center gap-1">
                                            <Shield class="w-3 h-3" /> By Role
                                        </label>
                                        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-2 space-y-1 max-h-36 overflow-y-auto">
                                            <p v-if="availableRoles.length === 0" class="text-xs text-gray-400 italic px-1 py-0.5">
                                                No roles available
                                            </p>
                                            <label
                                                v-for="role in availableRoles"
                                                :key="role.id"
                                                class="flex items-center gap-2 px-1.5 py-1 rounded hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer group">
                                                <input
                                                    type="checkbox"
                                                    :value="role.id"
                                                    v-model="transition.role_ids"
                                                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50" />
                                                <span class="text-xs text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-gray-100 leading-tight">
                                                    {{ role.display_name }}
                                                </span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Users -->
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400 flex items-center gap-1">
                                            <UserCheck class="w-3 h-3" /> Specific Users
                                        </label>
                                        <div class="relative">
                                            <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" />
                                            <input
                                                v-model="transition._userSearch"
                                                type="text"
                                                placeholder="Search users..."
                                                class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                        </div>
                                        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-2 space-y-1 max-h-28 overflow-y-auto">
                                            <p v-if="filteredUsers(transition).length === 0" class="text-xs text-gray-400 italic px-1 py-0.5">
                                                {{ transition._userSearch ? 'No users match' : 'No users available' }}
                                            </p>
                                            <label
                                                v-for="user in filteredUsers(transition)"
                                                :key="user.id"
                                                class="flex items-center gap-2 px-1.5 py-1 rounded hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer group">
                                                <input
                                                    type="checkbox"
                                                    :value="user.id"
                                                    v-model="transition.user_ids"
                                                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50" />
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-xs text-gray-700 dark:text-gray-300 leading-tight truncate">{{ user.name }}</p>
                                                    <p class="text-xs text-gray-400 truncate leading-tight">{{ user.role }}</p>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Summary chips -->
                                <div v-if="transition.role_ids.length || transition.user_ids.length"
                                    class="px-3 pb-3 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="roleId in transition.role_ids"
                                        :key="'r-' + roleId"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-xs font-medium">
                                        <Shield class="w-2.5 h-2.5" />
                                        {{ getRoleName(roleId) }}
                                        <button type="button" @click="transition.role_ids = transition.role_ids.filter(id => id !== roleId)"
                                            class="ml-0.5 hover:text-indigo-800 dark:hover:text-indigo-200">
                                            <X class="w-3 h-3" />
                                        </button>
                                    </span>
                                    <span
                                        v-for="userId in transition.user_ids"
                                        :key="'u-' + userId"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 text-xs font-medium">
                                        <UserCheck class="w-2.5 h-2.5" />
                                        {{ getUserName(userId) }}
                                        <button type="button" @click="transition.user_ids = transition.user_ids.filter(id => id !== userId)"
                                            class="ml-0.5 hover:text-violet-800 dark:hover:text-violet-200">
                                            <X class="w-3 h-3" />
                                        </button>
                                    </span>
                                </div>
                                <div v-else class="px-3 pb-3">
                                    <p class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1">
                                        <AlertCircle class="w-3 h-3 flex-shrink-0" />
                                        No recipients defined — any user will be able to receive this document.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add transition -->
                <button
                    type="button"
                    @click="addTransition"
                    class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-sm text-gray-500 dark:text-gray-400 hover:border-indigo-300 dark:hover:border-indigo-700 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                    <PlusCircle class="w-4 h-4" />
                    Add Transition
                </button>

                <p v-if="generalError" class="text-sm text-red-500">{{ generalError }}</p>

                <!-- Footer actions -->
                <div class="flex items-center justify-between">
                    <router-link :to="`/docs/workflows/${workflowId}/steps`">
                        <AppButton variant="secondary">
                            <ArrowLeft class="w-4 h-4" /> Back
                        </AppButton>
                    </router-link>
                    <AppButton variant="primary" :loading="saving" @click="save">
                        <CheckCircle class="w-4 h-4" />
                        {{ isNew ? 'Create Workflow' : 'Save Changes' }}
                    </AppButton>
                </div>
            </template>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import {
    ChevronRight, ArrowLeft, ArrowRight, PlusCircle, X,
    Users, Shield, UserCheck, Search, AlertCircle, Loader2, CheckCircle,
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import StepIndicator from './components/WorkflowStepIndicator.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const router = useRouter()
const route = useRoute()
const workflowId = route.params.id

const loading = ref(true)
const saving = ref(false)
const generalError = ref('')
const workflowName = ref('')
const isNew = ref(false) // true when coming from a fresh create flow

const workflowSteps = ref([])
const availableRoles = ref([])
const availableUsers = ref([])

let tKey = 0
const blankTransition = () => ({
    _key: ++tKey,
    id: null,
    name: '',
    slug: '',
    from_step_id: '',
    to_step_id: '',
    requires_recipient: true,
    role_ids: [],
    user_ids: [],
    _userSearch: '',
})

const transitions = ref([blankTransition()])

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const getRoleName = (id) => availableRoles.value.find(r => r.id === id)?.display_name ?? `Role #${id}`
const getUserName = (id) => availableUsers.value.find(u => u.id === id)?.name ?? `User #${id}`

const filteredUsers = (transition) => {
    const q = (transition._userSearch ?? '').toLowerCase().trim()
    if (!q) return availableUsers.value
    return availableUsers.value.filter(
        u => u.name.toLowerCase().includes(q) || (u.email ?? '').toLowerCase().includes(q)
    )
}

const slugify = (str) => str.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '')

const addTransition = () => transitions.value.push(blankTransition())
const removeTransition = (index) => transitions.value.splice(index, 1)

// ---------------------------------------------------------------------------
// Load
// ---------------------------------------------------------------------------
onMounted(async () => {
    try {
        const [workflowRes, rolesRes, usersRes] = await Promise.all([
            api.get(`/api/document-management/workflows/${workflowId}`),
            api.get('/api/roles'),
            api.get('/api/users/assignable'),
        ])

        const workflow = workflowRes.data
        workflowName.value = workflow.name
        workflowSteps.value = workflow.steps ?? []
        availableRoles.value = rolesRes.data
        availableUsers.value = usersRes.data?.data ?? usersRes.data

        // Detect if this is a brand new workflow (no transitions yet)
        isNew.value = !workflow.transitions?.length

        if (workflow.transitions?.length) {
            transitions.value = workflow.transitions.map(t => ({
                _key: ++tKey,
                id: t.id,
                name: t.name,
                slug: t.slug,
                from_step_id: t.from_step_id,
                to_step_id: t.to_step_id,
                requires_recipient: t.requires_recipient,
                role_ids: t.roles?.map(r => r.id) ?? [],
                user_ids: t.users?.map(u => u.id) ?? [],
                _userSearch: '',
            }))
        } else {
            // Pre-populate one transition between initial and final step
            const initial = workflowSteps.value.find(s => s.is_initial)
            const final = workflowSteps.value.find(s => s.is_final)
            transitions.value = [{
                _key: ++tKey,
                id: null,
                name: '',
                slug: '',
                from_step_id: initial?.id ?? '',
                to_step_id: final?.id ?? '',
                requires_recipient: true,
                role_ids: [],
                user_ids: [],
                _userSearch: '',
            }]
        }
    } catch {
        toast.error('Failed to load workflow')
        router.push('/docs/workflows')
    } finally {
        loading.value = false
    }
})

// ---------------------------------------------------------------------------
// Save
// ---------------------------------------------------------------------------
const save = async () => {
    generalError.value = ''

    if (transitions.value.length < 1) {
        generalError.value = 'At least 1 transition is required.'
        return
    }
    if (transitions.value.some(t => !t.name.trim())) {
        generalError.value = 'All transitions must have a name.'
        return
    }
    if (transitions.value.some(t => !t.from_step_id || !t.to_step_id)) {
        generalError.value = 'All transitions must have a From and To step selected.'
        return
    }

    saving.value = true
    try {
        const payload = transitions.value.map(t => ({
            id: t.id,
            name: t.name.trim(),
            slug: t.slug.trim() || slugify(t.name),
            from_step_id: t.from_step_id,
            to_step_id: t.to_step_id,
            requires_recipient: t.requires_recipient,
            role_ids: t.role_ids,
            user_ids: t.user_ids,
        }))

        await api.post(`/api/document-management/workflows/${workflowId}/transitions`, payload)

        toast.success(isNew.value ? 'Workflow created successfully' : 'Workflow updated successfully')
        router.push('/docs/workflows')
    } catch (error) {
        if (error.response?.data?.errors) {
            const messages = Object.values(error.response.data.errors).flat()
            generalError.value = messages.join('; ')
        } else {
            generalError.value = error.response?.data?.message || 'Failed to save transitions'
        }
        toast.error(generalError.value)
    } finally {
        saving.value = false
    }
}
</script>