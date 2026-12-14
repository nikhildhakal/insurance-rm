<template>
    <AppCard :title="`Upload Signed DV From ${clientName}`" subtitle="Upload only PDF, max 10MB." back back-label="Back"
        :buttons="true" @back="emit('back')">
        <template #buttons>
            <AppButton variant="outline" color="green" :disabled="!documentUrl" @click="showAssign = true">
                Assign Customer to Accountant
            </AppButton>
        </template>

        <div class="grid gap-4 lg:grid-cols-[0.4fr_0.6fr]">
            <div
                class="space-y-4 rounded-2xl border border-dashed border-blue-200 bg-blue-50/50 p-4 dark:border-blue-900/50 dark:bg-blue-950/20">
                <AppInput type="file" accept="application/pdf" label="Signed DV PDF" @change="onFileChange" />
                <div class="flex flex-wrap items-center gap-3">
                    <AppButton :loading="saving" :disabled="!file" @click="uploadPdf">Upload PDF</AppButton>
                    <p v-if="file" class="text-sm text-gray-600 dark:text-gray-300">{{ file.name }}</p>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">If PDF is not uploaded, assignment stays blocked.
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-950">
                <div class="mb-3 flex items-center justify-between">
                    <h4 class="font-semibold text-gray-900 dark:text-gray-100">Current Signed PDF</h4>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ documentName || 'None' }}</span>
                </div>
                <div v-if="documentUrl" class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
                    <iframe :src="documentUrl" class="h-[420px] w-full bg-white dark:bg-gray-900" />
                </div>
                <div v-else
                    class="flex h-[420px] items-center justify-center rounded-xl border border-dashed border-gray-300 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    No PDF uploaded yet.
                </div>
            </div>
        </div>
    </AppCard>

    <AppTeleport v-model="showAssign" title="Assign Customer" size="md">
        <div class="space-y-6 p-2">
            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">Select
                    Accountant</label>
                <select v-model="assignForm.accountant_id"
                    class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                    <option disabled value="">Choose an accountant</option>
                    <option v-for="a in accountants" :key="a.id" :value="a.id">{{ a.name }}</option>
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">Approver
                    Remarks</label>
                <textarea v-model="assignForm.remarks" rows="4"
                    class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
            </div>
            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">Approval Date</label>
                <AppInput v-model="assignForm.date" type="date" input-class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
            </div>
        </div>
        <template #footer>
            <AppButton variant="ghost" @click="showAssign = false">Cancel</AppButton>
            <AppButton @click="submitAssign">Assign</AppButton>
        </template>
    </AppTeleport>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const props = defineProps({
    clientId: [String, Number],
    clientName: { type: String, default: '' },
})

const emit = defineEmits(['back'])

const file = ref(null)
const saving = ref(false)
const showAssign = ref(false)
const documentUrl = ref('')
const documentName = ref('')
const accountants = ref([])
const assignForm = ref({ accountant_id: '', remarks: '', date: new Date().toLocaleDateString('en-CA') })

const onFileChange = e => { file.value = e.target.files?.[0] || null }

const fetchPdf = async () => {
    const { data } = await api.get(`/api/dv-voucher/${props.clientId}`)
    documentUrl.value = data.document?.file_url || ''
    documentName.value = data.document?.original_name || ''
}

const fetchAccountants = async () => {
    const { data } = await api.get('/api/users', { params: { type: 'accountant' } })
    accountants.value = data || []
    if (accountants.value.length === 1) assignForm.value.accountant_id = accountants.value[0].id
}

const uploadPdf = async () => {
    if (!file.value) return
    saving.value = true
    try {
        const form = new FormData()
        form.append('pdf', file.value)
        const { data } = await api.post(`/api/dv-voucher/${props.clientId}`, form, { headers: { 'Content-Type': 'multipart/form-data' } })
        documentUrl.value = data.document?.file_url || ''
        documentName.value = data.document?.original_name || ''
        file.value = null
        toast.success('PDF uploaded')
    } catch (e) {
        toast.error(e.response?.data?.message || 'Upload failed')
    } finally {
        saving.value = false
    }
}

const submitAssign = async () => {
    if (!documentUrl.value) return toast.error('Upload PDF first')
    if (!assignForm.value.accountant_id) return toast.error('Select accountant')
    try {
        await api.post('/api/assign-accountant', {
            client_id: props.clientId,
            accountant_id: assignForm.value.accountant_id,
            approval_date: assignForm.value.date,
        })
        toast.success('Assigned')
        showAssign.value = false
    } catch (e) {
        toast.error(e.response?.data?.message || 'Assign failed')
    }
}

onMounted(async () => {
    await Promise.all([fetchPdf, fetchAccountants].map(fn => fn()))
})

watch(showAssign, v => {
    if (v) assignForm.value.date = new Date().toLocaleDateString('en-CA')
})
</script>
