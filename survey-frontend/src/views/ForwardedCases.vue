<template>
    <AppLayout>
        <AppCard :title="cardTitle" :subtitle="cardSubtitle" :buttons="true">
            <template #buttons>
                <AppButton v-if="!isAccountantOrFinancer" variant="primary" size="md" @click="goBack">
                    Back
                </AppButton>
                <AppButton v-if="isAccountantOrFinancer" variant="secondary" size="md" @click="handleExport">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export
                </AppButton>
            </template>

            <div class="p-2 md:p-2 space-y-2">
                <div v-if="error"
                    class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ error }}
                </div>

                <AppTable :columns="columns" :rows="formattedRows" :loading="loading" :scroll="false" :show-search="true"
                    sort-field="__order" sort-direction="asc" :rowClass="getRowClass">

                    <template #policy_no="{ row }">
                        <span class="font-mono text-xs">{{ row.policy_no || '—' }}</span>
                    </template>

                    <template #claim_no="{ row }">
                        <span class="font-mono text-xs">{{ row.claim_no || '—' }}</span>
                    </template>

                    <template #insured_name="{ row }">
                        <span class="font-semibold">{{ row.insured_name }}</span>
                    </template>

                    <template #reg_date="{ row }">
                        <span class="text-xs">{{ formatDate(row.reg_date) }}</span>
                    </template>

                    <template #est_loss="{ row }">
                        <span class="font-medium">{{ formatCurrency(row.est_loss) }}</span>
                    </template>

                    <template #damage="{ row }">
                        <span class="text-xs">{{ row.damage }}</span>
                    </template>

                    <template #actions="{ row }">
                        <AppButton v-if="canViewSignedDv" variant="outline" color="green" size="xs" @click="openSignedDv(row)" class="mr-2">
                            Signed DV
                        </AppButton>
                        <AppButton v-if="canViewClaimNote" variant="outline" size="xs" class="mr-2" @click="goToClaimNote(row)">
                            Claim Note
                        </AppButton>
                        <AppButton v-if="canUploadReceipt" variant="outline" color="indigo" size="xs" @click="openUploadDocument(row)" >
                            Upload Receipt
                        </AppButton>
                    </template>

                </AppTable>
            </div>
        </AppCard>

        <AppTeleport v-model="showSignedDvModal" title="Signed DV Voucher" size="lg">
            <div class="space-y-4 sm:space-y-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold">{{ signedDvClientName || 'Customer' }}</p>
                        <p class="truncate text-sm text-gray-500">{{ signedDvFileName || 'No PDF uploaded yet' }}</p>
                    </div>
                    <AppButton v-if="signedDvUrl" variant="outline" size="sm" @click="downloadSignedDv">Download
                    </AppButton>
                </div>
                <div v-if="signedDvLoading" class="py-12 text-center">
                    <Loader2 class="mx-auto h-6 w-6 animate-spin text-purple-500" />
                </div>
                <div v-else-if="signedDvUrl"
                    class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800">
                    <iframe :src="signedDvUrl" class="h-[72vh] w-full bg-white" />
                </div>
                <div v-else class="grid gap-4 lg:grid-cols-[0.9fr_1.1fr]">
                    <div
                        class="space-y-4 rounded-2xl border border-dashed border-blue-200 bg-blue-50/60 p-4 sm:p-5 dark:border-blue-900/50 dark:bg-blue-950/20">
                        <AppInput type="file" accept="application/pdf" label="Signed DV PDF" hint="PDF only, max 10MB."
                            @change="onSignedDvFileChange" />
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <AppButton class="w-full sm:w-auto" :loading="signedDvSaving" :disabled="!signedDvFile"
                                @click="uploadSignedDv">
                                Upload PDF
                            </AppButton>
                            <p v-if="signedDvFile"
                                class="w-full rounded-xl bg-white px-3 py-2 text-sm text-gray-700 ring-1 ring-gray-200 dark:bg-gray-900 dark:text-gray-200 dark:ring-gray-800">
                                {{ signedDvFile.name }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="flex min-h-[280px] items-center justify-center rounded-2xl border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 sm:min-h-[420px]">
                        No PDF uploaded yet.
                    </div>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showUploadDocumentModal" title="Receipt Management" size="xl">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Left Side: Upload Form -->
                <div class="space-y-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Upload New Receipt</h3>
                    
                    <div v-if="uploadErrors.general" class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {{ uploadErrors.general }}
                    </div>

                    <div class="space-y-4">
                        <div class="flex flex-col gap-2">
                            <AppInput
                                type="file"
                                label="Receipt Upload"
                                hint="PDF/Image only (jpg, jpeg, png), max 10MB."
                                :error="uploadErrors.receipt_upload"
                                :multiple="true"
                                :key="`receipt_upload_${uploadResetKey}`"
                                @change="handleUploadFileChange('receipt_upload', $event)"
                            />
                            <div v-if="uploadFilePreviews.receipt_upload && uploadFilePreviews.receipt_upload.length > 0" class="flex flex-wrap gap-2">
                                <div
                                    v-for="(preview, index) in uploadFilePreviews.receipt_upload"
                                    :key="index"
                                    class="relative group"
                                >
                                    <div
                                        @click="openUploadPreviewModal(preview)"
                                        class="w-20 h-20 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 flex items-center justify-center cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all"
                                    >
                                        <img
                                            v-if="preview.isImage"
                                            :src="preview.url"
                                            class="w-full h-full object-cover"
                                            :alt="preview.name"
                                        />
                                        <div v-else class="flex flex-col items-center justify-center p-1 w-full h-full">
                                            <FileText class="w-7 h-7 text-red-500" />
                                            <span class="text-[9px] text-gray-500 truncate w-full text-center px-1">{{ preview.name }}</span>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeUploadPreview('receipt_upload', index)"
                                        class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-150 hover:bg-red-600 shadow z-10"
                                    >
                                        <X class="w-3 h-3" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <AppInput v-model="uploadDocumentForm.remark" label="Remark" type="textarea" :rows="4"
                            placeholder="Enter your remark..." :error="uploadErrors.remark" />
                        <AppInput v-model="uploadDocumentForm.date" label="Date" type="date" :error="uploadErrors.date" />
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <AppButton class="w-full sm:w-auto" :loading="uploadDocumentSaving"
                            :disabled="!hasUploadFiles"
                            @click="uploadDocument">
                            Upload Receipt
                        </AppButton>
                    </div>
                </div>

                <!-- Right Side: Uploaded Receipts -->
                <div class="space-y-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Uploaded Receipts</h3>
                    
                    <div v-if="viewReceiptLoading" class="py-12 text-center">
                        <Loader2 class="mx-auto h-6 w-6 animate-spin text-purple-500" />
                    </div>
                    <div v-else-if="receiptDocuments.length === 0" class="text-center py-12 text-gray-500 border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-xl">
                        No receipt documents uploaded yet.
                    </div>
                    <div v-else class="space-y-4 max-h-[500px] overflow-y-auto">
                        <div
                            v-for="doc in receiptDocuments"
                            :key="doc.id"
                            class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden hover:border-indigo-300 dark:hover:border-indigo-600 transition-colors"
                        >
                            <!-- File Preview Section -->
                            <div class="bg-gray-50 dark:bg-gray-800 p-3">
                                <div class="flex items-start gap-3">
                                    <!-- Thumbnail -->
                                    <div
                                        @click="openReceiptDocumentModal(doc)"
                                        class="w-20 h-20 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-900 flex items-center justify-center cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all flex-shrink-0"
                                    >
                                        <img
                                            v-if="isReceiptImage(doc)"
                                            :src="getReceiptFileUrl(doc)"
                                            class="w-full h-full object-cover"
                                            :alt="doc.original_name"
                                        />
                                        <div v-else class="flex flex-col items-center justify-center p-1 w-full h-full">
                                            <FileText class="w-6 h-6 text-red-500" />
                                            <span class="text-[8px] text-gray-500 text-center truncate w-full mt-1">{{ doc.original_name }}</span>
                                        </div>
                                    </div>

                                    <!-- Document Info -->
                                    <div class="flex-1 min-w-0">
                                        <h4 class="font-medium text-gray-900 dark:text-white text-sm mb-1 truncate">{{ doc.original_name }}</h4>
                                        <div class="grid grid-cols-2 gap-2 text-xs">
                                            <div>
                                                <p class="text-gray-500">Uploaded</p>
                                                <p class="text-gray-900 dark:text-gray-100">{{ formatDate(doc.uploaded_at) }}</p>
                                            </div>
                                            <div>
                                                <p class="text-gray-500">Size</p>
                                                <p class="text-gray-900 dark:text-gray-100">{{ formatFileSize(doc.file_size) }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Receipt Details Section -->
                            <div class="p-3 bg-white dark:bg-gray-900">
                                <div class="grid grid-cols-1 gap-2 text-xs">
                                    <div v-if="doc.receipt_remark">
                                        <p class="text-gray-500">Remark</p>
                                        <p class="text-gray-900 dark:text-gray-100 whitespace-pre-wrap">{{ doc.receipt_remark }}</p>
                                    </div>
                                    <div v-if="doc.receipt_uploaded_date">
                                        <p class="text-gray-500">Receipt Date</p>
                                        <p class="text-gray-900 dark:text-gray-100">{{ formatDate(doc.receipt_uploaded_date) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppTeleport>

        <!-- Document Preview Modal -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="selectedUploadPreview"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                    @click.self="closeUploadPreviewModal"
                >
                    <div class="relative w-full max-w-4xl max-h-[90vh] flex flex-col bg-gray-900 rounded-xl overflow-hidden shadow-2xl">
                        <button
                            @click="closeUploadPreviewModal"
                            class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors"
                        >
                            <X class="w-5 h-5" />
                        </button>
                        <div class="flex-1 flex items-center justify-center p-6 bg-gray-950 overflow-auto min-h-[400px]">
                            <img
                                v-if="selectedUploadPreview.isImage"
                                :src="selectedUploadPreview.url"
                                class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg"
                                :alt="selectedUploadPreview.name"
                            />
                            <div v-else class="text-center space-y-4">
                                <FileText class="w-20 h-20 text-gray-400 mx-auto" />
                                <p class="text-white text-lg">{{ selectedUploadPreview.name }}</p>
                                <p class="text-gray-400 text-sm">Preview not available for this file type.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Receipt Document Preview Modal -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="selectedReceiptDocument"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                    @click.self="closeReceiptDocumentModal"
                >
                    <div
                        class="relative w-full max-w-6xl max-h-[90vh] flex flex-col md:flex-row bg-gray-900 rounded-xl overflow-hidden shadow-2xl"
                    >
                        <button
                            @click="closeReceiptDocumentModal"
                            class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors"
                        >
                            <X class="w-5 h-5" />
                        </button>

                        <!-- Document Viewer -->
                        <div class="flex-1 flex flex-col items-center justify-center p-6 bg-gray-950 overflow-auto gap-4 min-h-[400px]">
                            <template v-if="isReceiptImage(selectedReceiptDocument)">
                                <img
                                    :src="getReceiptFileUrl(selectedReceiptDocument)"
                                    class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg"
                                    :alt="selectedReceiptDocument.original_name"
                                />
                            </template>
                            <template v-else-if="isReceiptPdf(selectedReceiptDocument)">
                                <iframe
                                    :src="getReceiptFileUrl(selectedReceiptDocument)"
                                    class="w-full h-[70vh] rounded-lg border-0 bg-gray-800"
                                ></iframe>
                            </template>
                            <template v-else>
                                <div class="text-center space-y-4">
                                    <FileText class="w-20 h-20 text-gray-400 mx-auto" />
                                    <p class="text-white text-lg">{{ selectedReceiptDocument.original_name }}</p>
                                    <p class="text-gray-400 text-sm">Preview not available for this file type.</p>
                                    <a
                                        :href="getReceiptFileUrl(selectedReceiptDocument)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 rounded-lg text-white transition-colors"
                                    >
                                        Open File in New Tab
                                    </a>
                                </div>
                            </template>
                        </div>

                        <!-- Properties Sidebar -->
                        <div class="w-full md:w-80 bg-white dark:bg-gray-900 border-t md:border-t-0 md:border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">
                                    Document Properties
                                </h3>
                                <div class="space-y-5">
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File Name</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100 break-all">{{ selectedReceiptDocument.original_name }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">File Size</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{ formatFileSize(selectedReceiptDocument.file_size) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Type</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{ selectedReceiptDocument.file_type || '—' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Category</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{ formatCategory(selectedReceiptDocument.category) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Uploaded</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{ formatDate(selectedReceiptDocument.uploaded_at) }}</p>
                                    </div>
                                    <div v-if="selectedReceiptDocument.receipt_remark">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Remark</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100 whitespace-pre-wrap">{{ selectedReceiptDocument.receipt_remark }}</p>
                                    </div>
                                    <div v-if="selectedReceiptDocument.receipt_uploaded_date">
                                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Receipt Date</p>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">{{ formatDate(selectedReceiptDocument.receipt_uploaded_date) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, nextTick, watch } from 'vue'
import { hasRole } from '@/lib/permissions'
import { Loader2, X, FileText } from 'lucide-vue-next'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'


const router = useRouter()
const auth = useAuthStore()

// ─── Role check ─────────────────────────────────────────────────────────────────
const isAccountantOrFinancer = computed(() => {
    return auth.user?.role_names?.includes('accountant') || auth.user?.role_names?.includes('financer')
})

const isAdminLike = computed(() => hasRole(auth.user, ['super_admin', 'admin']))
const canViewSignedDv = computed(() => auth.user?.permissions?.includes('view signed dv') || auth.user?.permissions?.includes('upload discharge voucher') || isAdminLike.value)
const canViewClaimNote = computed(() => auth.user?.permissions?.includes('view claim note') || isAdminLike.value)
const canUploadReceipt = computed(() => {
    if (isAdminLike.value) return true
    if (isAccountantOrFinancer.value) return true
    return auth.user?.permissions?.includes('upload receipt')
})

// ─── Conditional title/subtitle ─────────────────────────────────────────────────
const cardTitle = computed(() => isAccountantOrFinancer.value ? 'Forwarded Cases' : 'Forwarded Cases')
const cardSubtitle = computed(() => isAccountantOrFinancer.value ? 'List of cases for approved and forwarded to accountant' : 'List of all forwarded cases to finance/accountant')

// ─── State ────────────────────────────────────────────────────────────────────
const loading = ref(false)
const error = ref('')
const clients = ref([])
const showSignedDvModal = ref(false)
const signedDvLoading = ref(false)
const signedDvSaving = ref(false)
const signedDvClientId = ref('')
const signedDvClientName = ref('')
const signedDvUrl = ref('')
const signedDvFileName = ref('')
const signedDvFile = ref(null)
const showUploadDocumentModal = ref(false)
const uploadDocumentSaving = ref(false)
const uploadDocumentClientId = ref('')
const uploadDocumentClaimId = ref('')
const uploadDocumentForm = ref({
    remark: '',
    date: new Date().toISOString().split('T')[0]
})
const uploadResetKey = ref(0)
const uploadErrors = ref({})
const uploadFiles = ref({
    receipt_upload: []
})
const uploadFilePreviews = ref({
    receipt_upload: []
})
const selectedUploadPreview = ref(null)
const viewReceiptLoading = ref(false)
const receiptDocuments = ref([])
const selectedReceiptDocument = ref(null)
const pageOpenedAt = new Date().toISOString()
const lastOpenedAt = ref('')
const focusedClaimId = ref(null)
const highlightType = ref(null)

// ─── Computed ─────────────────────────────────────────────────────────────────
const hasUploadFiles = computed(() => {
    return Object.values(uploadFiles.value).some(files => files && files.length > 0)
})

// ─── Table columns ────────────────────────────────────────────────────────────
const columns = [
    { key: 'policy_no', label: 'Policy No', align: 'left', width: '150px' },
    { key: 'claim_no', label: 'Claim No', align: 'left', width: '150px' },
    { key: 'insured_name', label: 'Insured Name', align: 'left', width: '200px' },
    { key: 'reg_date', label: 'Reg Date', align: 'left', width: '130px' },
    { key: 'est_loss', label: 'Est Loss', align: 'right', width: '120px' },
    { key: 'c_address', label: 'Address', align: 'left', width: '180px' },
    { key: 'c_phone', label: 'Phone', align: 'left', width: '130px' },
    { key: 'damage', label: 'Damage', align: 'center', width: '100px' },
    { key: 'actions', label: 'Actions', align: 'center', width: '120px', sortable: false },
]

// ─── Formatted rows ───────────────────────────────────────────────────────────
const lastOpenedKey = () => `forwarded_cases_last_opened_at_${auth.user?.id || 'guest'}`
const parseDateTime = (value) => {
    const timestamp = Date.parse(value || '')
    return Number.isNaN(timestamp) ? 0 : timestamp
}
const isNewForwardToAccount = (claim) => {
    const status = claim?.status || {}
    if (!(status.forward_to_account === true || status.forward_to_account === 1)) return false
    const forwardedAt = parseDateTime(status.forward_to_account_at)
    const previousOpen = parseDateTime(lastOpenedAt.value)
    return !!forwardedAt && !!previousOpen && forwardedAt >= previousOpen
}

const formattedRows = computed(() => {
    const rows = []
    let order = 0
    clients.value.forEach(client => {
        if (!client.claims?.length) return
        client.claims.forEach(claim => {
            const matchedPolicy = claim.policy_detail_id
                ? (client.policy_details ?? []).find(p => p.id === claim.policy_detail_id)
                : (client.policy_details ?? [])[0]

            rows.push({
                __order: order++,
                __new_forward_to_account: isNewForwardToAccount(claim),
                id: claim.id,
                client_id: client.id,
                client_data: client,
                claim_data: claim,
                policy_no: matchedPolicy?.policy_no || 'N/A',
                claim_no: claim.claim_no || 'N/A',
                insured_name: client.c_name,
                reg_date: claim.created_at,
                est_loss: claim.estimated_loss,
                c_address: client.c_address,
                c_phone: client.c_phone,
                damage: claim.damageType?.display_name
                    || claim.damage_type?.display_name
                    || claim.damage_type?.name
                    || ({ 1: 'OD', 2: 'TP', 3: 'OD & TP' }[claim.damage_id] ?? '—'),
                withdraw: claim.withdraw ?? false,
            })
        })
    })
    return rows
})

// ─── Navigation ───────────────────────────────────────────────────────────────
const getRowClass = (row) => {
    if (focusedClaimId.value && String(row.id) === String(focusedClaimId.value)) {
        return 'report-row-blink outline outline-2 outline-amber-500 outline-offset-[-2px] shadow-sm'
    }
    if (row?.__new_forward_to_account) {
        return 'bg-emerald-100 dark:bg-emerald-900/30 hover:bg-emerald-200/60 dark:hover:bg-emerald-900/50'
    }
    return ''
}

const goToClaimNote = (row) => {
    router.push(`/claims/${row.id}/note`)
}

const goBack = () => {
    router.push('/claim-note?source=approved-report')
}

const openSignedDv = async (row) => {
    signedDvClientId.value = row.client_id
    signedDvClientName.value = row.insured_name
    signedDvUrl.value = ''
    signedDvFileName.value = ''
    signedDvFile.value = null
    showSignedDvModal.value = true
    signedDvLoading.value = true
    try {
        const { data } = await api.get(`/api/dv-voucher/${row.client_id}`)
        signedDvUrl.value = data.document?.file_url || ''
        signedDvFileName.value = data.document?.original_name || ''
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load signed DV')
    } finally {
        signedDvLoading.value = false
    }
}

const onSignedDvFileChange = e => {
    signedDvFile.value = e.target.files?.[0] || null
}

const uploadSignedDv = async () => {
    if (!signedDvFile.value) return
    signedDvSaving.value = true
    try {
        const form = new FormData()
        form.append('pdf', signedDvFile.value)
        const { data } = await api.post(`/api/dv-voucher/${signedDvClientId.value}`, form, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        signedDvUrl.value = data.document?.file_url || ''
        signedDvFileName.value = data.document?.original_name || ''
        signedDvFile.value = null
        toast.success('PDF uploaded')
    } catch (e) {
        toast.error(e.response?.data?.message || 'Upload failed')
    } finally {
        signedDvSaving.value = false
    }
}

const downloadSignedDv = () => {
    if (!signedDvUrl.value) return
    window.open(signedDvUrl.value, '_blank')
}

const openUploadDocument = async (row) => {
    uploadDocumentClientId.value = row.client_id
    uploadDocumentClaimId.value = row.id
    uploadDocumentForm.value = {
        remark: '',
        date: new Date().toISOString().split('T')[0]
    }
    uploadFiles.value = { receipt_upload: [] }
    uploadFilePreviews.value = { receipt_upload: [] }
    uploadErrors.value = {}
    uploadResetKey.value++
    showUploadDocumentModal.value = true

    // Fetch existing receipt documents
    await fetchReceiptDocuments(row.client_id)
}

const fetchReceiptDocuments = async (clientId) => {
    viewReceiptLoading.value = true
    try {
        const { data } = await api.get(`/api/clients/${clientId}/documents`, {
            params: { category: 'receipt_upload' }
        })
        receiptDocuments.value = data.filter(doc => doc.category === 'receipt_upload')
    } catch (e) {
        console.error('Failed to load receipt documents:', e)
    } finally {
        viewReceiptLoading.value = false
    }
}

// ─── File handling functions ────────────────────────────────────────────────────

const buildUploadPreviews = (fileList) =>
    Array.from(fileList).map(f => ({
        name: f.name,
        type: f.type,
        url: URL.createObjectURL(f),
        isImage: f.type.startsWith('image/'),
        file: f,
    }))

const handleUploadFileChange = (field, event) => {
    const selectedFiles = event.target.files
    if (!selectedFiles || selectedFiles.length === 0) return

    uploadFiles.value[field] = [...(uploadFiles.value[field] || []), ...Array.from(selectedFiles)]
    uploadFilePreviews.value[field] = [...uploadFilePreviews.value[field], ...buildUploadPreviews(selectedFiles)]

    event.target.value = ''
    if (uploadErrors.value[field]) uploadErrors.value[field] = null
}

const removeUploadPreview = (field, index) => {
    URL.revokeObjectURL(uploadFilePreviews.value[field][index].url)
    uploadFilePreviews.value[field].splice(index, 1)
    uploadFiles.value[field] = uploadFilePreviews.value[field].map(p => p.file)
}

const openUploadPreviewModal = (preview) => {
    selectedUploadPreview.value = preview
    document.body.style.overflow = 'hidden'
}

const closeUploadPreviewModal = () => {
    selectedUploadPreview.value = null
    document.body.style.overflow = ''
}

const uploadDocument = async () => {
    uploadErrors.value = {}
    uploadDocumentSaving.value = true

    try {
        const hasFiles = Object.values(uploadFiles.value).some(files => files && files.length > 0)
        if (!hasFiles) {
            uploadErrors.value.general = 'Please select at least one file to upload'
            uploadDocumentSaving.value = false
            return
        }

        const formData = new FormData()
        formData.append('client_id', uploadDocumentClientId.value)
        formData.append('claim_id', uploadDocumentClaimId.value || '')
        formData.append('remark', uploadDocumentForm.value.remark || '')
        formData.append('date', uploadDocumentForm.value.date || '')

        Object.entries(uploadFiles.value).forEach(([category, fileArray]) => {
            if (!fileArray || fileArray.length === 0) return
            fileArray.forEach(file => {
                formData.append('files[]', file)
                formData.append('categories[]', category)
            })
        })

        await api.post('/api/documents', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })

         toast.success('Document uploaded successfully')
         
         // Reset form and refresh receipt documents
         resetUploadDocumentForm()
         await fetchReceiptDocuments(uploadDocumentClientId.value)

         // Refresh forwarded list so this claim disappears once a receipt exists.
         await fetchClients()
     } catch (e) {
         if (e.response?.data?.errors) {
             uploadErrors.value = e.response.data.errors
         } else {
            uploadErrors.value.general = e.response?.data?.message || 'Failed to upload documents. Please try again.'
            toast.error(uploadErrors.value.general)
        }
    } finally {
        uploadDocumentSaving.value = false
    }
}

const resetUploadDocumentForm = () => {
    // Revoke all object URLs
    Object.values(uploadFilePreviews.value).forEach(previews => {
        previews.forEach(p => URL.revokeObjectURL(p.url))
    })

    uploadFiles.value = { receipt_upload: [] }
    uploadFilePreviews.value = { receipt_upload: [] }
    uploadErrors.value = {}
    uploadDocumentForm.value = {
        remark: '',
        date: new Date().toISOString().split('T')[0]
    }
    uploadDocumentClaimId.value = ''
    uploadResetKey.value++
}

// ─── View Receipt functions ─────────────────────────────────────────────────────

const getReceiptFileUrl = (doc) => {
    if (!doc) return ''
    if (doc.file_url && doc.file_url.startsWith('http')) {
        return doc.file_url
    }
    if (doc.file_path) {
        let cleanPath = doc.file_path
        if (cleanPath.startsWith('storage/')) {
            cleanPath = cleanPath.substring(8)
        }
        const baseUrl = import.meta.env.VITE_API_BASE_URL || window.location.origin
        return `${baseUrl}/storage/${cleanPath}`
    }
    return ''
}

const isReceiptImage = (doc) => {
    if (!doc) return false
    const type = (doc.file_type || '').toLowerCase()
    const name = (doc.original_name || '').toLowerCase()
    return type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].some(ext => name.endsWith(ext))
}

const isReceiptPdf = (doc) => {
    if (!doc) return false
    const type = (doc.file_type || '').toLowerCase()
    const name = (doc.original_name || '').toLowerCase()
    return type === 'application/pdf' || name.endsWith('.pdf')
}

const openReceiptDocumentModal = (doc) => {
    selectedReceiptDocument.value = { ...doc, file_url: getReceiptFileUrl(doc) }
    document.body.style.overflow = 'hidden'
}

const closeReceiptDocumentModal = () => {
    selectedReceiptDocument.value = null
    document.body.style.overflow = ''
}

const formatCategory = (category) => {
    if (!category) return ''
    return category.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
}

// ─── Formatters ───────────────────────────────────────────────────────────────
const formatDate = (date) => {
    if (!date) return '—'
    return formatAdDate(date)
}

const formatCurrency = (amount) => {
    if (!amount) return '—'
    return new Intl.NumberFormat('en-NP', { style: 'currency', currency: 'NPR' }).format(amount)
}

const formatFileSize = (bytes) => {
    if (!bytes || bytes === 0) return '0 Bytes'
    const k = 1024
    const sizes = ['Bytes', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`
}

// ─── Data fetching ────────────────────────────────────────────────────────────
const fetchClients = async () => {
    loading.value = true
    error.value = ''
    try {
        const params = { status: 'forwarded', finance_only: true }
        // If I'm not finance/accountant, show the cases I forwarded (outbox view).
        if (!isAccountantOrFinancer.value) params.forwarded_by_me = true
        const clientId = router.currentRoute.value.query.client_id
        if (clientId) params.client_id = clientId
        const { data } = await api.get('/api/claims', { params })
        clients.value = data
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load forwarded cases'
        toast.error(error.value)
    } finally {
        loading.value = false
    }
}

// ─── Export ───────────────────────────────────────────────────────────────────
const handleExport = async () => {
        const { default: ExcelJS } = await import('exceljs')

    const workbook = new ExcelJS.Workbook()
    const ws = workbook.addWorksheet('Forwarded Cases')

    // Define columns
    ws.columns = [
        { header: 'Policy No', key: 'policy_no', width: 20 },
        { header: 'Claim No', key: 'claim_no', width: 20 },
        { header: 'Insured Name', key: 'insured_name', width: 30 },
        { header: 'Reg Date', key: 'reg_date', width: 15 },
        { header: 'Est Loss', key: 'est_loss', width: 15 },
        { header: 'Address', key: 'c_address', width: 30 },
        { header: 'Phone', key: 'c_phone', width: 15 },
        { header: 'Damage', key: 'damage', width: 15 },
    ]

    // Style header row
    const headerRow = ws.getRow(1)
    headerRow.font = { bold: true, size: 12 }
    headerRow.fill = {
        type: 'pattern',
        pattern: 'solid',
        fgColor: { argb: 'FFE0E0E0' }
    }

    // Add data rows
    formattedRows.value.forEach(row => {
        ws.addRow({
            policy_no: row.policy_no,
            claim_no: row.claim_no,
            insured_name: row.insured_name,
            reg_date: formatDate(row.reg_date),
            est_loss: formatCurrency(row.est_loss),
            c_address: row.c_address,
            c_phone: row.c_phone,
            damage: row.damage,
        })
    })

    // Generate and download
    const buffer = await workbook.xlsx.writeBuffer()
    const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `forwarded_cases_${new Date().toISOString().split('T')[0]}.xlsx`
    a.click()
    URL.revokeObjectURL(url)
    toast.success('Export successful')
}

// ─── Focus and scroll to claim from notification ─────────────────────────────
const getRouteClaimId = () => {
    const claimId = router.currentRoute.value.query.claim_id
    return Array.isArray(claimId) ? claimId[0] : claimId
}

const scrollToFocusedRow = async () => {
    await nextTick()
    window.setTimeout(() => {
        const id = focusedClaimId.value
        if (!id) return
        document.querySelector(`[data-row-id="${String(id)}"]`)?.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
        })
    }, 80)
}

const focusClaimFromRoute = async () => {
    const claimId = getRouteClaimId()
    if (!claimId) {
        focusedClaimId.value = null
        highlightType.value = null
        return false
    }

    const type = router.currentRoute.value.query.type
    highlightType.value = type === 'forwarded' ? 'forwarded' : null

    await fetchClients()
    focusedClaimId.value = String(claimId)
    await scrollToFocusedRow()
    window.setTimeout(() => {
        if (String(focusedClaimId.value) === String(claimId)) {
            focusedClaimId.value = null
            highlightType.value = null
        }
    }, 4500)
    return true
}

// ─── Lifecycle ────────────────────────────────────────────────────────────────
onMounted(async () => {
    lastOpenedAt.value = localStorage.getItem(lastOpenedKey()) || ''

    // Check if we have a claim_id in the route (from notification click)
    const route = router.currentRoute.value
    if (route.query.claim_id) {
        await focusClaimFromRoute()
    } else {
        await fetchClients()
    }

    localStorage.setItem(lastOpenedKey(), pageOpenedAt)
})

// Watch for route changes (when clicking notification while already on page)
watch(() => router.currentRoute.value.query.claim_id, async () => {
    await focusClaimFromRoute()
})
</script>

<style>
@keyframes report-row-blink {
    0%, 100% { background-color: rgba(252, 211, 77, 0.95); }
    50% { background-color: rgba(255, 255, 255, 0.2); }
}

.report-row-blink {
    animation: report-row-blink 0.75s ease-in-out 7;
}
</style>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
