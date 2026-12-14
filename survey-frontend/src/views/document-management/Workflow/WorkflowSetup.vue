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
                    <span class="text-gray-900 dark:text-gray-100">{{ isEdit ? 'Edit Workflow' : 'New Workflow' }}</span>
                </div>
                <h1 class="text-xl font-bold">{{ isEdit ? 'Edit Workflow' : 'Create Workflow' }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ isEdit ? 'Update the workflow name and description.' : 'Start by giving your workflow a name and description.' }}
                </p>
            </div>

            <!-- Step indicator -->
            <StepIndicator :current="1" />

            <!-- Form card -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-6 space-y-5">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-3">
                    Basic Information
                </h2>

                <div class="space-y-1.5">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        Workflow Name <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.name"
                        type="text"
                        placeholder="e.g. Document Approval"
                        autofocus
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    <p v-if="errors.name" class="text-xs text-red-500">{{ errors.name }}</p>
                </div>

                <div class="space-y-1.5">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        Description
                    </label>
                    <textarea
                        v-model="form.description"
                        rows="4"
                        placeholder="Describe the purpose of this workflow..."
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                    <p v-if="errors.description" class="text-xs text-red-500">{{ errors.description }}</p>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" v-model="form.is_active" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">Active</span>
                    </label>
                    <span class="text-xs text-gray-400">Inactive workflows won't appear in document creation.</span>
                </div>
            </div>

            <p v-if="generalError" class="text-sm text-red-500">{{ generalError }}</p>

            <!-- Footer actions -->
            <div class="flex items-center justify-between">
                <div class="flex gap-4">
                    <AppButton v-if="isEdit" variant="success" :loading="saving" @click="update">
                        Update
                    </AppButton>
                    <router-link to="/docs/workflows">
                        <AppButton variant="secondary">Cancel</AppButton>
                    </router-link>
                </div>
                <AppButton variant="primary" :loading="saving" @click="save">
                    Next: Define Steps
                    <ArrowRight class="w-4 h-4" />
                </AppButton>
            </div>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ChevronRight, ArrowRight } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import StepIndicator from './components/WorkflowStepIndicator.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const router = useRouter()
const route = useRoute()

// When editing, workflowId is in the route params
const isEdit = !!route.params.id

const form = ref({
    name: '',
    description: '',
    is_active: true,
})

const errors = ref({})
const generalError = ref('')
const saving = ref(false)

onMounted(async () => {
    if (isEdit) {
        try {
            const { data } = await api.get(`/api/document-management/workflows/${route.params.id}`)
            form.value.name = data.name
            form.value.description = data.description ?? ''
            form.value.is_active = data.is_active
        } catch {
            toast.error('Failed to load workflow')
            router.push('/docs/workflows')
        }
    }
})

const update = async () => {
    errors.value = {}
    generalError.value = ''

    if (!form.value.name.trim()) {
        errors.value.name = 'Workflow name is required.'
        return
    }

    saving.value = true
    try {
        await api.put(`/api/document-management/workflows/${route.params.id}`, {
            name: form.value.name.trim(),
            description: form.value.description.trim(),
            is_active: form.value.is_active,
        })
        router.push(`/docs/workflows`)
    } catch (error) {
        if (error.response?.data?.errors) {
            errors.value = Object.fromEntries(
                Object.entries(error.response.data.errors).map(([k, v]) => [k, v[0]])
            )
        }
        generalError.value = error.response?.data?.message || 'Failed to update workflow'
        toast.error(generalError.value)
    } finally {
        saving.value = false
    }
}

const save = async () => {
    errors.value = {}
    generalError.value = ''

    if (!form.value.name.trim()) {
        errors.value.name = 'Workflow name is required.'
        return
    }

    saving.value = true
    try {
        if (isEdit) {
            await api.put(`/api/document-management/workflows/${route.params.id}`, {
                name: form.value.name.trim(),
                description: form.value.description.trim(),
                is_active: form.value.is_active,
            })
            router.push(`/docs/workflows/${route.params.id}/steps`)
        } else {
            const { data } = await api.post('/api/document-management/workflows/draft', {
                name: form.value.name.trim(),
                description: form.value.description.trim(),
                is_active: form.value.is_active,
            })
            router.push(`/docs/workflows/${data.id}/steps`)
        }
    } catch (error) {
        if (error.response?.data?.errors) {
            errors.value = Object.fromEntries(
                Object.entries(error.response.data.errors).map(([k, v]) => [k, v[0]])
            )
        }
        generalError.value = error.response?.data?.message || 'Failed to save workflow'
        toast.error(generalError.value)
    } finally {
        saving.value = false
    }
}
</script>