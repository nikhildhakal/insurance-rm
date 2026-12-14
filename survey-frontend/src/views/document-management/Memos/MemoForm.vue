<template>
    <AppLayout>
        <div class="p-4 md:p-6 max-w-3xl mx-auto space-y-5">
            <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                <router-link to="/docs/memos?box=draft" class="hover:text-indigo-600">Memos</router-link>
                <ChevronRight class="w-4 h-4" />
                <span>{{ isEdit ? 'Edit Draft' : 'Create Memo' }}</span>
            </div>

            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ isEdit ? 'Edit Memo Draft' : 'Create Memo' }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Save it as a draft or continue to the workflow send step.</p>
            </div>

            <div v-if="loading" class="py-16 flex justify-center">
                <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
            </div>

            <form v-else class="space-y-5" @submit.prevent="save(false)">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Category <span class="text-red-500">*</span></label>
                            <select v-model="form.category_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                <option value="" disabled>Select category</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Workflow</label>
                            <select v-model="form.workflow_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" :disabled="Boolean(existingWorkflowId)">
                                <option value="">Select later</option>
                                <option v-for="workflow in workflows" :key="workflow.id" :value="workflow.id">{{ workflow.name }}</option>
                            </select>
                            <p class="text-xs text-gray-400">A workflow is required before the memo can be sent.</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Subject <span class="text-red-500">*</span></label>
                        <input v-model="form.subject" maxlength="255" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" placeholder="Memo subject" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Memo body <span class="text-red-500">*</span></label>
                        <textarea v-model="form.body" rows="10" maxlength="5000" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-y" placeholder="Write the memo content…" />
                        <p class="text-xs text-gray-400 text-right">{{ form.body.length }} / 5000</p>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 space-y-4">
                    <div>
                        <h2 class="text-sm font-semibold">Attachments</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Up to 10 files, 50 MB each.</p>
                    </div>
                    <input type="file" multiple @change="selectFiles"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-600 dark:file:bg-indigo-900/30 dark:file:text-indigo-300" />
                    <div v-if="existingAttachments.length || files.length" class="space-y-2">
                        <div v-for="attachment in existingAttachments" :key="attachment.public_id"
                            class="flex items-center justify-between gap-3 rounded-lg bg-gray-50 dark:bg-gray-800 px-3 py-2">
                            <span class="text-sm truncate">{{ attachment.original_name }}</span>
                            <button type="button" class="text-red-500 hover:text-red-700" @click="removeExisting(attachment)">
                                <X class="w-4 h-4" />
                            </button>
                        </div>
                        <div v-for="(file, index) in files" :key="`${file.name}-${index}`"
                            class="flex items-center justify-between gap-3 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 px-3 py-2">
                            <span class="text-sm truncate">{{ file.name }}</span>
                            <button type="button" class="text-red-500 hover:text-red-700" @click="files.splice(index, 1)">
                                <X class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <p v-if="error" class="text-sm text-red-500">{{ error }}</p>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3">
                    <AppButton v-if="isEdit" type="button" variant="danger" :loading="deleting" @click="deleteDraft">
                        <Trash2 class="w-4 h-4" /> Delete Draft
                    </AppButton>
                    <AppButton type="button" variant="secondary" @click="router.push('/docs/memos?box=draft')">Cancel</AppButton>
                    <AppButton type="submit" variant="secondary" :loading="saving && !sending">Save Draft</AppButton>
                    <AppButton type="button" variant="primary" :loading="saving && sending" @click="save(true)">
                        <Send class="w-4 h-4" /> Save &amp; Continue to Send
                    </AppButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ChevronRight, Loader2, Send, Trash2, X } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import api from '@/lib/axios'

const route = useRoute()
const router = useRouter()
const isEdit = computed(() => Boolean(route.params.id))
const loading = ref(true)
const saving = ref(false)
const deleting = ref(false)
const sending = ref(false)
const error = ref('')
const categories = ref([])
const workflows = ref([])
const files = ref([])
const existingAttachments = ref([])
const existingWorkflowId = ref(null)
const form = reactive({ category_id: '', subject: '', body: '', workflow_id: '' })

const load = async () => {
    loading.value = true
    try {
        const requests = [
            api.get('/api/document-management/categories'),
            api.get('/api/document-management/memo-workflows'),
        ]
        if (isEdit.value) requests.push(api.get(`/api/document-management/memos/${route.params.id}`))
        const [categoryResponse, workflowResponse, memoResponse] = await Promise.all(requests)
        categories.value = Array.isArray(categoryResponse.data) ? categoryResponse.data : (categoryResponse.data?.data || [])
        workflows.value = Array.isArray(workflowResponse.data) ? workflowResponse.data : (workflowResponse.data?.data || [])
        if (memoResponse) {
            const memo = memoResponse.data
            form.category_id = memo.category_id
            form.subject = memo.name || ''
            form.body = memo.description || ''
            form.workflow_id = memo.workflow_id || ''
            existingWorkflowId.value = memo.workflow_id
            existingAttachments.value = memo.attachments || []
        }
    } catch (requestError) {
        toast.error(requestError.response?.data?.message || 'Failed to load memo form')
        if (isEdit.value) router.push('/docs/memos?box=draft')
    } finally {
        loading.value = false
    }
}

const selectFiles = event => {
    const selected = Array.from(event.target.files || [])
    if (files.value.length + existingAttachments.value.length + selected.length > 10) {
        toast.error('A memo can have at most 10 original attachments')
        event.target.value = ''
        return
    }
    files.value.push(...selected)
    event.target.value = ''
}

const removeExisting = async attachment => {
    try {
        await api.delete(`/api/document-management/memos/${route.params.id}/attachments/${attachment.public_id}`)
        existingAttachments.value = existingAttachments.value.filter(item => item.public_id !== attachment.public_id)
        toast.success('Attachment removed')
    } catch (requestError) {
        toast.error(requestError.response?.data?.message || 'Failed to remove attachment')
    }
}

const save = async continueToSend => {
    error.value = ''
    sending.value = continueToSend
    if (!form.category_id || !form.subject.trim() || !form.body.trim()) {
        error.value = 'Category, subject, and memo body are required.'
        return
    }
    if (continueToSend && !form.workflow_id) {
        error.value = 'Select a workflow before continuing to send.'
        return
    }

    saving.value = true
    try {
        const payload = new FormData()
        payload.append('category_id', String(form.category_id))
        payload.append('subject', form.subject.trim())
        payload.append('body', form.body.trim())
        if (form.workflow_id) payload.append('workflow_id', String(form.workflow_id))
        files.value.forEach(file => payload.append('attachments[]', file))
        if (isEdit.value) payload.append('_method', 'PUT')

        const { data } = isEdit.value
            ? await api.post(`/api/document-management/memos/${route.params.id}`, payload)
            : await api.post('/api/document-management/memos', payload)

        toast.success(isEdit.value ? 'Memo draft updated' : 'Memo draft created')
        await router.push(continueToSend
            ? { path: `/docs/memos/${data.public_id}`, query: { send: '1' } }
            : { path: '/docs/memos', query: { box: 'draft' } })
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'Failed to save memo'
    } finally {
        saving.value = false
    }
}

const deleteDraft = async () => {
    if (!window.confirm('Delete this memo draft?')) return
    deleting.value = true
    try {
        await api.delete(`/api/document-management/memos/${route.params.id}`)
        toast.success('Memo draft deleted')
        await router.push({ path: '/docs/memos', query: { box: 'draft' } })
    } catch (requestError) {
        toast.error(requestError.response?.data?.message || 'Failed to delete memo draft')
    } finally {
        deleting.value = false
    }
}

onMounted(load)
</script>
