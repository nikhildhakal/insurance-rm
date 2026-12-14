<template>
    <AppLayout>
        <AppCard title="Registered Cases" subtitle="List of all registered insurance cases" :buttons="true">
            <template v-if="canCreateClaim || canExportClaim" #buttons>
                <AppButton v-if="canCreateClaim" variant="primary" size="md" @click="handleAddRegistration">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Register Claim
                </AppButton>
                <AppButton v-if="canExportClaim" variant="secondary" size="md" @click="handleExport">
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

            <AppTable :columns="columns" :rows="formattedRows" :loading="loading" :show-date-filter="false"
    :paginate="true" :show-page-size="true" :default-page-size="10" :show-search="true"
    :search-button="true" :server-side="true" :total-rows="pagination.total"
    @page-change="handlePageChange" @search="handleSearch" :scroll="false" sort-field="__order" sort-direction="asc">
                    <template #policy_no="{ row }">
                        <span class="font-mono text-xs">{{ row.policy_no || '—' }}</span>
                    </template>


                    <template #insured_name="{ row }">
                        <span class="font-semibold">{{ row.insured_name }}</span>
                    </template>

                    <template v-if="canEditClaim || canAttachPolicy" #actions="{ row }">
                        <div class="flex items-center gap-2 no-print">
                            <AppButton v-if="canEditClaim" variant="outline" size="xs" @click="editCase(row)">Edit
                            </AppButton>
                            <AppButton v-if="canAttachPolicy" variant="secondary" size="xs" @click="attachPolicy(row)">
                                Attach Policy
                            </AppButton>
                        </div>
                    </template>

                    <template #reg_date="{ row }">
                        <span class="text-xs">{{ formatDate(row.reg_date) }}</span>
                    </template>

                    <template #est_loss="{ row }">
                        <span class="font-medium">{{ formatCurrency(row.est_loss) }}</span>
                    </template>

                    <template #deputation="{ row }">
                        <span v-if="row.deputation" class="text-xs text-green-600">{{ formatDateTime(row.deputation)
                        }}</span>
                        <span v-else class="text-gray-400">—</span>
                    </template>

                    <template #surveyor="{ row }">
                        <div class="flex items-center justify-between gap-2">
                            <span v-if="row.surveyor" class="text-sm font-medium text-purple-600 dark:text-purple-400">
                                {{ row.surveyor }}
                            </span>
                            <span v-else class="text-gray-400 text-sm">Not Assigned</span>
                            <AppButton variant="ghost" size="xs" @click="assignSurveyor(row)"
                                :title="row.surveyor ? 'Change Surveyor' : 'Assign Surveyor'">
                                <Pencil class="w-3 h-3" />
                            </AppButton>
                        </div>
                    </template>
                </AppTable>

            </div>
        </AppCard>

     
        <!-- Edit Case Modal -->
        <AppTeleport v-model="showEditModal" title="Edit Case Details" size="lg">
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Insured Name <span class="text-red-500">*</span></label>
                        <input v-model="editForm.c_name" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Code</label>
                        <input v-model="editForm.code" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">
                            Phone <span class="text-red-500">*</span>
                        </label>
                        <input v-model="editForm.c_phone" type="tel" maxlength="10" @input="validatePhone"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm"
                            placeholder="98XXXXXXXX" />

                        <p v-if="phoneError" class="text-xs text-red-500 mt-1">{{ phoneError }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Address <span class="text-red-500">*</span></label>
                        <input v-model="editForm.c_address" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Email <span class="text-red-500">*</span></label>
                        <input v-model="editForm.email" type="email"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Insurer <span class="text-red-500">*</span></label>
                        <input v-model="editForm.insurer" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Damage Type <span class="text-red-500">*</span></label>
                        <select v-model="editForm.damage"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50">
                            <option value="">Select Damage Type</option>
                            <option value="od">OD</option>
                            <option value="tp">TP</option>
                            <option value="od_tp">OD & TP</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Estimated Loss </label>
                        <input v-model="editForm.estimated_loss" type="number" step="0.01"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Loss Type</label>
                        <textarea v-model="editForm.loss_reason" rows="2"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm"></textarea>
                    </div>
                </div>
                <p v-if="editError" class="text-sm text-red-500">{{ editError }}</p>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closeEditModal">Cancel</AppButton>
                <AppButton variant="primary" :loading="editSaving" @click="saveEdit">Save Changes</AppButton>
            </template>
        </AppTeleport>

        <!-- Attach Policy Modal -->
       <AppTeleport v-model="showPolicyModal" title="Add Customer Policy" size="lg">
            <div class="space-y-4">
                <div v-if="policies.length > 0" class="space-y-2">
                    <div class="space-y-2">
                        <div v-for="policy in policies" :key="policy.id"
                            class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                            <div class="flex items-center gap-3">
                                <FileText class="w-5 h-5 text-purple-600" />
                                <div>
                                    <p class="text-sm font-medium">{{ policy.name }}</p>
                                    <p class="text-xs text-gray-500">{{ formatDate(policy.uploaded_at) }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 no-print">
                                <AppButton variant="outline" size="xs" @click="viewPdf(policy)">View</AppButton>
                                <AppButton variant="icon-danger" size="xs" @click="confirmDeletePolicy(policy)">
                                    <Trash2 class="w-4 h-4" />
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="grid gap-3">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Document Title</label>
                            <input v-model="documentTitle" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50"
                                placeholder="Enter a document title" />
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 text-center">
                            <div @dragover.prevent @drop.prevent="handleDrop" @click="triggerFileInput"
                                class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-6 cursor-pointer hover:border-purple-500 transition-colors">
                                <svg class="w-10 h-10 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <p class="text-sm text-gray-600 dark:text-gray-400">Drag & drop PDF here or click to
                                    upload</p>
                                <p class="text-xs text-gray-500 mt-1">Only PDF files (Max 10MB)</p>
                            </div>
                            <input ref="fileInput" type="file" accept=".pdf" @change="handleFileSelect"
                                class="hidden" />

                            <div v-if="selectedFile" class="mt-4 p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 no-print">
                                        <FileText class="w-4 h-4 text-purple-600" />
                                        <span class="text-sm font-medium">{{ selectedFile.name }}</span>
                                    </div>
                                    <button @click="selectedFile = null" class="text-red-500 hover:text-red-700">
                                        <X class="w-4 h-4" />
                                    </button>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">{{ (selectedFile.size / 1024).toFixed(2) }} KB</p>
                            </div>
                        </div>
                    </div>
                </div>

                <p v-if="policyError" class="text-sm text-red-500">{{ policyError }}</p>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closePolicyModal">Close</AppButton>
                <AppButton variant="primary" :loading="policySaving" @click="uploadPolicy" :disabled="!selectedFile">
                    Upload Document
                </AppButton>
            </template>
        </AppTeleport>

        <!-- PDF Viewer Modal -->
        <AppTeleport v-model="showPdfModal" :title="currentPdfName" size="lg">
            <div class="h-[70vh]">
                <iframe :src="currentPdfUrl" class="w-full h-full" frameborder="0"></iframe>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="closePdfModal">Close</AppButton>
                <a :href="currentPdfUrl" download class="inline-flex">
                    <AppButton variant="primary">Download</AppButton>
                </a>
            </template>
        </AppTeleport>

        <!-- Delete Confirmation Modal -->
        <AppTeleport v-model="showDeleteConfirmModal" title="Delete Policy" size="sm">
            <div class="text-center py-4">
                <Trash2 class="w-12 h-12 text-red-500 mx-auto mb-4" />
                <p class="text-gray-700 dark:text-gray-300 mb-2">Are you sure you want to delete this policy?</p>
                <p class="text-sm text-gray-500">This action cannot be undone.</p>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="showDeleteConfirmModal = false">Cancel</AppButton>
                <AppButton variant="danger" @click="deletePolicy">Delete</AppButton>
            </template>
        </AppTeleport>


        <AppTeleport v-model="showRegistrationModal" title="Register a New Claim" size="lg">
            <div class="relative overflow-x-hidden">
                <RegistrationForm ref="registrationFormRef" :initial-data="registrationFormData"
                    :fiscal-year="fiscalYear" :insurer="registrationInsurer" :loading="registrationSaving" @submit="saveRegistration" @cancel="showRegistrationModal = false"
                    @update:form-data="registrationFormData = $event" />
            </div>

        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { hasRole } from '@/lib/permissions'
import { Pencil, FileText, X, Trash2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import { useSurveyorsStore } from '@/stores/surveyors'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { cacheFirstPage, getFirstPageCache } from '@/lib/dexiedb'
import RegistrationForm from '../forms/RegistrationForm.vue'


const auth = useAuthStore()
const loading = ref(false)
const error = ref('')
const clients = ref([])
const surveyors = ref([])
const siteSettings = useSiteSettingsStore()
const pageSize = ref(10)
const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 20 })

const policies = ref([])
const showPdfModal = ref(false)
const currentPdfUrl = ref('')
const currentPdfName = ref('')
const documentTitle = ref('')
const phoneError = ref('')
const fiscalYear = ref('')

// const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))
const canCreateClaim = computed(() => auth.user?.permissions?.includes('create claim') || isSuperAdmin.value)
const canExportClaim = computed(() => auth.user?.permissions?.includes('export claim') || isSuperAdmin.value)
const canEditClaim = computed(() => auth.user?.permissions?.includes('edit claim') || isSuperAdmin.value)
const canAttachPolicy = computed(() => auth.user?.permissions?.includes('attach-policy claim') || isSuperAdmin.value)

// ─── Assign Surveyor ──────────────────────────────────────────────────────────
const showAssignModal = ref(false)
const selectedCase = ref(null)
const assignForm = ref({
    surveyor_id: '',
    deputation_date: new Date().toISOString().split('T')[0],
    deputation_time: new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' })
})
const assignError = ref('')

// ─── Delete Policy ────────────────────────────────────────────────────────────
const showDeleteConfirmModal = ref(false)
const policyToDelete = ref(null)

// ─── Edit Case ────────────────────────────────────────────────────────────────
const showEditModal = ref(false)
const editForm = ref({})
const editSaving = ref(false)
const editError = ref('')
const currentEditId = ref(null)

// ─── Attach Policy ────────────────────────────────────────────────────────────
const showPolicyModal = ref(false)
const currentPolicyCase = ref(null)
const selectedFile = ref(null)
const fileInput = ref(null)
const policySaving = ref(false)
const policyError = ref('')

// ─── Register Claim (was "deputation" — now consistently "registration") ──────
// ✅ FIX 3: All refs now share the same "registration" prefix, matching the template.
const showRegistrationModal = ref(false)
const registrationFormRef = ref(null)
const registrationSaving = ref(false)

const registrationInsurer = ref('')
const registrationReasonOptions = ref([])

const registrationFormData = ref({
    client_name: '',
    address: '',
    phone: '',
    email: '',
    insurer: '',
    damage: '',
    estimated_loss: '',
    policy_number: '',
    remarks: '',
    select_reason: '',
    surveyor: '',
    files: []
})

// ─── Table columns ────────────────────────────────────────────────────────────
const columns = [
    { key: 'claim_no', label: 'Claim Number', align: 'left', width: '150px' },
    { key: 'policy_no', label: 'Policy No', align: 'left', width: '150px' },
    { key: 'insured_name', label: 'Insured Name', align: 'left', width: '200px' },

    { key: 'reg_date', label: 'Reg Date', align: 'left', width: '150px' },
    { key: 'est_loss', label: 'Est Loss', align: 'right', width: '120px' },
    { key: 'c_address', label: 'Address', align: 'left', width: '180px' },
    { key: 'c_phone', label: 'Phone', align: 'left', width: '130px' },
    { key: 'damage', label: 'Damage', align: 'center', width: '100px' },
    { key: 'actions', label: 'Actions', align: 'center', width: '170px', sortable: false },
]


const fetchRegistrationData = async () => {
    try {
        const response = await api.get('/api/deputation-data')
        const { insurer, claim_types } = response.data

        registrationInsurer.value = insurer
        registrationReasonOptions.value = claim_types.map(type => ({ value: type, label: type }))
    } catch (err) {
        console.error('Failed to fetch registration data:', err)
        toast.error('Could not load form options. Please try again.')
    }
}
const validatePhone = () => {
    let phone = editForm.value.c_phone || ''
    // Allow only numbers
    editForm.value.c_phone = phone.replace(/\D/g, '')

    // Clear error if valid
    if (editForm.value.c_phone.length === 10) {
        phoneError.value = ''
    }
}

const handleAddRegistration = async () => {
    // Fetch dropdown options + insurer first, THEN open the modal so the
    // RegistrationForm receives the populated props on first render.
    await fetchRegistrationData()

    registrationFormData.value = {
        client_name: '',
        address: '',
        phone: '',
        email: '',
        insurer: registrationInsurer.value,   // pre-fill insurer from API
        damage: '',
        estimated_loss: '',
        policy_number: '',
        remarks: '',
        select_reason: '',
        surveyor: '',
        files: []
    }

    showRegistrationModal.value = true
}

const saveRegistration = async () => {
   
    if (registrationSaving.value) return
    registrationSaving.value = true
    try {
        const form = new FormData()
        const data = registrationFormRef.value.localForm  // claim_no is already in here

        Object.entries(data).forEach(([key, val]) => {
            if (key !== 'files') form.append(key, val ?? '')
        })

        data.files?.forEach(file => form.append('files[]', file))

        await api.post('/api/registration', form, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })

        toast.success('Registration created successfully.')
        showRegistrationModal.value = false
        await fetchClients()
    } catch (e) {
        if (e.response?.data?.errors) {
            registrationFormRef.value?.setErrors(e.response.data.errors)
        } else {
            toast.error(e.response?.data?.message ?? 'Something went wrong.')
        }
    } finally {
        registrationSaving.value = false
    }
}

// ─── Computed rows ────────────────────────────────────────────────────────────
const formattedRows = computed(() => {
    const rows = []
    let order = 0
    clients.value.forEach(client => {
        if (client.claims && client.claims.length > 0) {
            client.claims.forEach(claim => {
                // Match the specific policy for this claim, fallback to first in array
                const matchedPolicy = claim.policy_detail_id
                    ? (client.policy_details ?? []).find(p => p.id === claim.policy_detail_id)
                    : (client.policy_details ?? [])[0]

                // Pull surveyors from pivot, fallback to client's single surveyor
                const claimSurveyors = claim.surveyors?.length
                    ? claim.surveyors
                    : (client.surveyor ? [client.surveyor] : [])

                rows.push({
                    __order: order++,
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
                        || claim.damage
                        || ({ 1: 'OD', 2: 'TP', 3: 'OD & TP' }[claim.damage_id] ?? '—'),
                    deputation: claim.assigned_surveyor_id ? claim.deputation_date : null,
                    surveyors: claimSurveyors,
                    assigned_surveyor_id: claim.assigned_surveyor_id,
                    withdraw: claim.withdraw ?? false
                })
            })
        }
    })
    return rows
})
const searchQuery = ref('')

// ─── Policy helpers ───────────────────────────────────────────────────────────
const confirmDeletePolicy = (policy) => {
    policyToDelete.value = policy
    showDeleteConfirmModal.value = true
}

const fetchPolicies = async (claimId) => {
    try {
        const { data } = await api.get(`/api/policies/${claimId}`)
        if (data.success) policies.value = data.policies
    } catch (e) {
        console.error('Failed to fetch policies', e)
    }
}

// ─── Formatters ───────────────────────────────────────────────────────────────
const formatDate = (date) => {
    if (!date) return '—'
    return formatAdDate(date)
}

const formatDateTime = (date) => {
    if (!date) return '—'
    return new Date(date).toLocaleString('en-GB')
}

const formatCurrency = (amount) => {
    if (!amount) return '—'
    return new Intl.NumberFormat('en-NP', { style: 'currency', currency: 'NPR' }).format(amount)
}

// ─── Data fetching ────────────────────────────────────────────────────────────
const fetchClients = async (page = pagination.value.current_page) => {
    loading.value = true
    error.value = ''
    try {
        const params = { page, per_page: pageSize.value, search: searchQuery.value.trim() || undefined }
        const { data } = await api.get('/api/claims-only', { params })

        // ✅ TRANSFORM THE API RESPONSE
        // API returns claims array directly, need to group by client
        let claimsArray = []

        if (Array.isArray(data)) {
            // If API returns array directly
            claimsArray = data
        } else if (data && Array.isArray(data.data)) {
            // If API returns paginated response with data property
            claimsArray = data.data
            pagination.value = {
                current_page: data.current_page || 1,
                last_page: data.last_page || 1,
                total: data.total || claimsArray.length,
                per_page: data.per_page || pageSize.value,
            }
        } else if (data && Array.isArray(data.claims)) {
            // Alternative structure
            claimsArray = data.claims
        } else {
            claimsArray = []
        }

        // Group claims by client_id
        const clientsMap = new Map()

        claimsArray.forEach(claim => {
            if (!clientsMap.has(claim.client_id)) {
                clientsMap.set(claim.client_id, {
                    id: claim.client_id,
                    c_name: claim.client?.c_name || '',
                    code: claim.client?.code || '',
                    c_address: claim.client?.c_address || '',
                    c_phone: claim.client?.c_phone || '',
                    email: claim.client?.email || null,
                    claims: [],
                    policy_details: claim.policy_detail ? [claim.policy_detail] : [],
                    surveyor: null
                })
            }

            const client = clientsMap.get(claim.client_id)
            client.claims.push({
                ...claim,
                damage_type: claim.damage_type,
                surveyors: claim.surveyors || []
            })

            // Add policy detail if not already present
            if (claim.policy_detail && !client.policy_details.find(p => p.id === claim.policy_detail.id)) {
                client.policy_details.push(claim.policy_detail)
            }
        })

        clients.value = Array.from(clientsMap.values())

        // If pagination wasn't set from response, calculate it
        if (!pagination.value.total) {
            const totalClaims = claimsArray.length
            pagination.value = {
                current_page: 1,
                last_page: 1,
                total: totalClaims,
                per_page: pageSize.value,
            }
        }

        await cacheFirstPage('claimPages', '/api/claims-only', params, data)
    } catch (e) {
        console.error('Fetch error:', e)
        if (page === 1) {
            const cached = await getFirstPageCache('claimPages', '/api/claims-only', {
                page,
                per_page: pageSize.value,
                search: searchQuery.value.trim() || undefined,
            })
            if (cached) {
                // Also need to transform cached data
                let cachedClaims = []
                if (Array.isArray(cached)) {
                    cachedClaims = cached
                } else if (cached && Array.isArray(cached.data)) {
                    cachedClaims = cached.data
                }

                const cachedClientsMap = new Map()
                cachedClaims.forEach(claim => {
                    if (!cachedClientsMap.has(claim.client_id)) {
                        cachedClientsMap.set(claim.client_id, {
                            id: claim.client_id,
                            c_name: claim.client?.c_name || '',
                            c_address: claim.client?.c_address || '',
                            c_phone: claim.client?.c_phone || '',
                            email: claim.client?.email || null,
                            claims: [],
                            policy_details: claim.policy_detail ? [claim.policy_detail] : [],
                            surveyor: null
                        })
                    }
                    const client = cachedClientsMap.get(claim.client_id)
                    client.claims.push({
                        ...claim,
                        damage_type: claim.damage_type,
                        surveyors: claim.surveyors || []
                    })
                    if (claim.policy_detail && !client.policy_details.find(p => p.id === claim.policy_detail.id)) {
                        client.policy_details.push(claim.policy_detail)
                    }
                })
                clients.value = Array.from(cachedClientsMap.values())
                pagination.value = {
                    current_page: cached?.current_page || 1,
                    last_page: cached?.last_page || 1,
                    total: cached?.total || clients.value.length,
                    per_page: cached?.per_page || pageSize.value,
                }
                error.value = ''
                return
            }
        }
        error.value = e.response?.data?.message || 'Failed to load registered cases'
        toast.error(error.value)
    } finally {
        loading.value = false
    }
}




const handlePageChange = async ({ page, pageSize: nextPageSize }) => {
    if (nextPageSize && nextPageSize !== pageSize.value) pageSize.value = nextPageSize
    await fetchClients(page)
}

const handleSearch = async (query) => {
    searchQuery.value = query || ''
    await fetchClients(1)
}

const fetchSurveyors = async () => {
    try {
        surveyors.value = await useSurveyorsStore().load()
    } catch (e) {
        console.error('Failed to load surveyors', e)
    }
}

// ─── Export ───────────────────────────────────────────────────────────────────
const handleExport = async () => {
    const { default: ExcelJS } = await import('exceljs')
    const workbook = new ExcelJS.Workbook()
    const ws = workbook.addWorksheet('Registered Cases')

    ws.columns = [
        { header: 'Policy No', key: 'policy_no', width: 20 },
        { header: 'Claim No', key: 'claim_no', width: 20 },
        { header: 'Insured Name', key: 'insured_name', width: 25 },
        { header: 'Reg Date', key: 'reg_date', width: 15 },
        { header: 'Est Loss', key: 'est_loss', width: 15 },
        { header: 'Address', key: 'c_address', width: 25 },
        { header: 'Phone', key: 'c_phone', width: 15 },
        { header: 'Damage', key: 'damage', width: 15 },
        { header: 'Deputation', key: 'deputation', width: 20 },
        { header: 'Surveyor', key: 'surveyor', width: 20 },
    ]

    ws.getRow(1).font = { bold: true }

    formattedRows.value.forEach(row => {
        ws.addRow({
            policy_no: row.policy_no,
            claim_no: row.claim_no,
            insured_name: row.insured_name,
            reg_date: formatDate(row.reg_date),
            est_loss: row.est_loss,
            c_address: row.c_address,
            c_phone: row.c_phone,
            damage: row.damage,
            deputation: formatDateTime(row.deputation),
            surveyor: row.surveyor || 'Not Assigned',
        })
    })

    const buffer = await workbook.xlsx.writeBuffer()
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `registered_cases_${new Date().toISOString().split('T')[0]}.xlsx`
    a.click()
    URL.revokeObjectURL(url)
    toast.success('Export successful')
}

// ─── Surveyor assignment ──────────────────────────────────────────────────────
const assignSurveyor = (row) => {
    selectedCase.value = row
    assignForm.value = {
        surveyor_id: '',
        deputation_date: new Date().toISOString().split('T')[0],
        deputation_time: new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' })
    }
    assignError.value = ''
    showAssignModal.value = true
}



// ─── Edit Case ────────────────────────────────────────────────────────────────
const editCase = (row) => {
    currentEditId.value = row.id
    editForm.value = {
        c_name: row.client_data?.c_name || '',
        code: row.client_data?.code || '',
        c_phone: row.client_data?.c_phone || '',
        c_address: row.client_data?.c_address || '',
        email: row.client_data?.email || '',
        insurer: row.claim_data?.insurer || '',
        damage: row.claim_data?.damage_type?.name
            || row.claim_data?.damage
            || (row.damage === 'OD' ? 'od' : row.damage === 'TP' ? 'tp' : row.damage === 'OD & TP' ? 'od_tp' : ''),
        estimated_loss: row.claim_data?.estimated_loss || '',
        loss_reason: row.claim_data?.loss_reason || ''
    }
    editError.value = ''
    showEditModal.value = true
}

const closeEditModal = () => {
    showEditModal.value = false
    currentEditId.value = null
}

const saveEdit = async () => {
    editError.value = ''
    phoneError.value = ''   // reset phone error

    // === PHONE VALIDATION BLOCK ===
    const phone = editForm.value.c_phone?.trim() || ''

    if (!phone) {
        editError.value = 'Phone number is required'
        return
    }

    if (phone.length !== 10 || !/^\d{10}$/.test(phone)) {
        phoneError.value = 'Phone number must be exactly 10 digits'
        editError.value = 'Please fix the phone number error'
        return   // ← This stops the submission
    }
    // === END OF VALIDATION ===

    editSaving.value = true
    try {
        await api.put(`/api/claims/${currentEditId.value}`, editForm.value)
        toast.success('Case updated successfully')
        await fetchClients()
        closeEditModal()
    } catch (e) {
        editError.value = e.response?.data?.message || 'Failed to update case'
        toast.error(editError.value)
    } finally {
        editSaving.value = false
    }
}

// ─── Attach / upload policy ───────────────────────────────────────────────────
const attachPolicy = async (row) => {
    currentPolicyCase.value = row
    selectedFile.value = null
    documentTitle.value = ''
    policyError.value = ''
    await fetchPolicies(row.id)
    showPolicyModal.value = true
}

const viewPdf = (policy) => {
    currentPdfName.value = policy.name
    currentPdfUrl.value = policy.url
    showPolicyModal.value = false
    setTimeout(() => { showPdfModal.value = true }, 100)
}

const closePdfModal = () => {
    showPdfModal.value = false
}

const deletePolicy = async () => {
    if (!policyToDelete.value) return
    try {
        await api.delete(`/api/documents/${policyToDelete.value.id}`)
        toast.success('Document deleted successfully')
        await fetchPolicies(currentPolicyCase.value.id)
        showDeleteConfirmModal.value = false
        policyToDelete.value = null
    } catch {
        toast.error('Failed to delete document')
    }
}

const closePolicyModal = () => {
    showPolicyModal.value = false
    currentPolicyCase.value = null
    selectedFile.value = null
    documentTitle.value = ''
}

const triggerFileInput = () => fileInput.value?.click()

const handleFileSelect = (event) => {
    const file = event.target.files[0]
    if (!file || file.type !== 'application/pdf') {
        policyError.value = 'Please select a valid PDF file'
        return
    }
    if (file.size > 10 * 1024 * 1024) {
        policyError.value = 'File size must be less than 10MB'
        return
    }
    selectedFile.value = file
}

const handleDrop = (event) => {
    const file = event.dataTransfer.files[0]
    if (!file || file.type !== 'application/pdf') {
        policyError.value = 'Please drop a valid PDF file'
        return
    }
    if (file.size > 10 * 1024 * 1024) {
        policyError.value = 'File size must be less than 10MB'
        return
    }
    selectedFile.value = file
}

const uploadPolicy = async () => {
    if (!selectedFile.value) return
    policySaving.value = true
    const formData = new FormData()
    formData.append('policy_pdf', selectedFile.value)
    formData.append('claim_id', currentPolicyCase.value.id)
    formData.append('document_title', documentTitle.value || selectedFile.value.name)

    try {
        await api.post('/api/upload-policy', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        toast.success('Document uploaded successfully')
        await fetchPolicies(currentPolicyCase.value.id)
        selectedFile.value = null
        documentTitle.value = ''
    } catch (e) {
        policyError.value = e.response?.data?.message || 'Failed to upload document'
        toast.error(policyError.value)
    } finally {
        policySaving.value = false
    }
}

useReloadOnReturn(() => fetchClients())
onMounted(async () => {
    fetchClients()
    fetchSurveyors()

    // fetch fiscal year from site settings
    try {
        const all = await siteSettings.loadAllSettings()
        const fy = all.find(s => s.type === 'fiscal_year')
        fiscalYear.value = fy?.value ?? ''
    } catch (e) {
        console.error('Failed to load fiscal year', e)
    }
})
</script>
