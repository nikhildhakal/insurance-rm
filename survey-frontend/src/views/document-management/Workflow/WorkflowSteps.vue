<template>
    <AppLayout>
        <div class="p-4 md:p-6 max-w-2xl mx-auto space-y-6">

            <!-- Header -->
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-3">
                    <router-link to="/docs/workflows" class="hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                        Workflows
                    </router-link>
                    <ChevronRight class="w-4 h-4" />
                    <span class="text-gray-900 dark:text-gray-100 truncate max-w-[160px]">{{ workflowName || 'Workflow' }}</span>
                    <ChevronRight class="w-4 h-4" />
                    <span class="text-gray-900 dark:text-gray-100">Steps</span>
                </div>
                <h1 class="text-xl font-bold">Define Steps</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    Add the stages documents will pass through. At least 2 steps are required.
                </p>
            </div>

            <!-- Step indicator -->
            <StepIndicator :current="2" />

            <!-- Loading -->
            <div v-if="loading" class="flex items-center justify-center py-16">
                <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
            </div>

            <template v-else>
                <!-- Locked notice -->
                <div v-if="isLocked" class="flex items-start gap-3 p-4 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-400 text-sm">
                    <Lock class="w-4 h-4 flex-shrink-0 mt-0.5" />
                    <div>
                        <p class="font-medium">Structure is locked</p>
                        <p class="text-xs mt-0.5 text-amber-600 dark:text-amber-500">This workflow is attached to documents. Steps cannot be added or removed, but names can still be updated.</p>
                    </div>
                </div>

                <!-- Steps list -->
                <div class="space-y-3">
                    <div
                        v-for="(step, index) in steps"
                        :key="step._key"
                        class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">

                        <!-- Step header -->
                        <div class="flex items-center gap-3 px-4 py-3 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-700">
                            <div class="w-7 h-7 rounded-full bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                {{ index + 1 }}
                            </div>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 flex-1">
                                {{ step.name || 'Unnamed step' }}
                            </span>
                            <div class="flex items-center gap-1">
                                <!-- Reorder (only if not locked) -->
                                <template v-if="!isLocked">
                                    <button
                                        type="button"
                                        :disabled="index === 0"
                                        @click="moveStep(index, -1)"
                                        class="p-1 rounded text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                                        <ChevronUp class="w-4 h-4" />
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="index === steps.length - 1"
                                        @click="moveStep(index, 1)"
                                        class="p-1 rounded text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                                        <ChevronDown class="w-4 h-4" />
                                    </button>
                                    <button
                                        v-if="steps.length > 2"
                                        type="button"
                                        @click="removeStep(index)"
                                        class="p-1 rounded text-red-400 hover:text-red-600 transition-colors">
                                        <X class="w-4 h-4" />
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Step fields -->
                        <div class="p-4 space-y-3">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 space-y-1">
                                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Name <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="step.name"
                                        type="text"
                                        placeholder="e.g. Review"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                </div>
                                <div class="w-32 space-y-1">
                                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Slug</label>
                                    <input
                                        v-model="step.slug"
                                        type="text"
                                        placeholder="review"
                                        :disabled="!!step.id && isLocked"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition disabled:opacity-60 disabled:cursor-not-allowed" />
                                </div>
                            </div>

                            <div class="flex items-center gap-5">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        v-model="step.is_initial"
                                        :disabled="isLocked || (initialExists && !step.is_initial)"
                                        class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50 disabled:opacity-60 disabled:cursor-not-allowed"
                                        @change="onInitialChange(index)" />
                                    <span class="text-xs text-gray-600 dark:text-gray-400">Initial step</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        v-model="step.is_final"
                                        :disabled="isLocked"
                                        class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50 disabled:opacity-60 disabled:cursor-not-allowed" />
                                    <span class="text-xs text-gray-600 dark:text-gray-400">Final step</span>
                                </label>
                                <div class="flex items-center gap-1.5 ml-auto">
                                    <span v-if="step.is_initial" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">Initial</span>
                                    <span v-if="step.is_final" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400">Final</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add step -->
                <div v-if="!isLocked" class="space-y-1">
                    <button
                        type="button"
                        :disabled="finalExists"
                        @click="addStep"
                        class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-sm text-gray-500 dark:text-gray-400 hover:border-indigo-300 dark:hover:border-indigo-700 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-gray-200 dark:disabled:hover:border-gray-700 disabled:hover:text-gray-500 dark:disabled:hover:text-gray-400">
                        <PlusCircle class="w-4 h-4" />
                        Add Step
                    </button>
                    <p v-if="finalExists" class="flex items-center gap-1.5 text-xs text-amber-600 dark:text-amber-400 px-1">
                        <AlertCircle class="w-3.5 h-3.5 flex-shrink-0" />
                        Uncheck the final step to add more steps.
                    </p>
                </div>

                <!-- Validation notice -->
                <div v-if="!initialExists && steps.length >= 2"
                    class="flex items-center gap-2 text-xs text-amber-600 dark:text-amber-400 px-1">
                    <AlertCircle class="w-3.5 h-3.5 flex-shrink-0" />
                    Mark exactly one step as the initial step.
                </div>
                <div v-if="!finalExists && steps.length >= 2"
                    class="flex items-center gap-2 text-xs text-amber-600 dark:text-amber-400 px-1">
                    <AlertCircle class="w-3.5 h-3.5 flex-shrink-0" />
                    Mark exactly one step as the final step.
                </div>

                <p v-if="generalError" class="text-sm text-red-500">{{ generalError }}</p>

                <!-- Footer actions -->
                <div class="flex items-center justify-between">
                    <router-link :to="`/docs/workflows/${workflowId}/edit`">
                        <AppButton variant="secondary">
                            <ArrowLeft class="w-4 h-4" /> Back
                        </AppButton>
                    </router-link>
                    <AppButton variant="primary" :loading="saving" @click="save">
                        Next: Define Transitions
                        <ArrowRight class="w-4 h-4" />
                    </AppButton>
                </div>
            </template>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import {
    ChevronRight, ChevronUp, ChevronDown, PlusCircle, X,
    ArrowLeft, ArrowRight, Loader2, Lock, AlertCircle,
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
const isLocked = ref(false)

let stepKey = 0
const blankStep = () => ({
    _key: ++stepKey,
    id: null,
    name: '',
    slug: '',
    is_initial: false,
    is_final: false,
})

const steps = ref([blankStep(), blankStep()])

const initialExists = computed(() => steps.value.some(s => s.is_initial))
const finalExists = computed(() => steps.value.some(s => s.is_final))

// ---------------------------------------------------------------------------
// Load existing workflow
// ---------------------------------------------------------------------------
onMounted(async () => {
    try {
        const { data } = await api.get(`/api/document-management/workflows/${workflowId}`)
        workflowName.value = data.name
        isLocked.value = data.is_in_use || data.is_finalized

        if (data.steps?.length) {
            steps.value = data.steps.map(s => ({
                _key: ++stepKey,
                id: s.id,
                name: s.name,
                slug: s.slug,
                is_initial: s.is_initial,
                is_final: s.is_final,
            }))
        } else {
            // Fresh workflow — pre-populate sensible defaults
            steps.value = [
                { _key: ++stepKey, id: null, name: 'Draft',    slug: 'draft',    is_initial: true,  is_final: false },
                { _key: ++stepKey, id: null, name: 'Approved', slug: 'approved', is_initial: false, is_final: true  },
            ]
        }
    } catch {
        toast.error('Failed to load workflow')
        router.push('/docs/workflows')
    } finally {
        loading.value = false
    }
})

// ---------------------------------------------------------------------------
// Step helpers
// ---------------------------------------------------------------------------
const addStep = () => steps.value.push(blankStep())

const removeStep = (index) => steps.value.splice(index, 1)

const moveStep = (index, dir) => {
    const target = index + dir
    if (target < 0 || target >= steps.value.length) return
    const arr = [...steps.value]
    ;[arr[index], arr[target]] = [arr[target], arr[index]]
    steps.value = arr
}

const onInitialChange = (index) => {
    // Ensure only one initial step
    if (steps.value[index].is_initial) {
        steps.value.forEach((s, i) => {
            if (i !== index) s.is_initial = false
        })
    }
}

// ---------------------------------------------------------------------------
// Slugify helper
// ---------------------------------------------------------------------------
const slugify = (str) => str.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '')

// ---------------------------------------------------------------------------
// Save
// ---------------------------------------------------------------------------
const save = async () => {
    generalError.value = ''

    if (steps.value.length < 2) {
        generalError.value = 'At least 2 steps are required.'
        return
    }
    const initialCount = steps.value.filter(s => s.is_initial).length
    const finalCount   = steps.value.filter(s => s.is_final).length
    if (initialCount !== 1) {
        generalError.value = 'Exactly one step must be marked as initial.'
        return
    }
    if (finalCount !== 1) {
        generalError.value = 'Exactly one step must be marked as final.'
        return
    }
    if (steps.value.some(s => !s.name.trim())) {
        generalError.value = 'All steps must have a name.'
        return
    }

    saving.value = true
    try {
        const payload = steps.value.map((s, i) => ({
            id: s.id,
            name: s.name.trim(),
            slug: s.slug.trim() || slugify(s.name),
            position: i + 1,
            is_initial: s.is_initial,
            is_final: s.is_final,
        }))

        await api.post(`/api/document-management/workflows/${workflowId}/steps`, payload )

        router.push(`/docs/workflows/${workflowId}/transitions`)
    } catch (error) {
        if (error.response?.data?.errors) {
            const messages = Object.values(error.response.data.errors).flat()
            generalError.value = messages.join('; ')
        } else {
            generalError.value = error.response?.data?.message || 'Failed to save steps'
        }
        toast.error(generalError.value)
    } finally {
        saving.value = false
    }
}
</script>