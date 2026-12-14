<template>
    <AppLayout>
        <div class="space-y-6">
            <AppCard title="Auto Plus" :buttons="true">
                <template #buttons>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton variant="secondary" @click="router.push('/submitted-reports?type=auto_plus')">
                            Submitted Reports
                        </AppButton>
                        <AppButton variant="primary" @click="router.push('/add-auto-plus')">
                            Add Auto Plus
                        </AppButton>
                    </div>
                </template>

                <template #default>
                    <div class="flex flex-col gap-3 pb-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-end sm:max-w-xl">
                            <div class="w-full sm:w-[360px]">
                                <AppInput v-model="searchQuery" placeholder="Search customer, policy, claim or phone"
                                    size="sm" input-class="!py-1.5 h-[32px]" @enter="fetchClients(1)" />
                            </div>
                            <AppButton variant="primary" size="sm" @click="fetchClients(1)">Search</AppButton>
                            <AppButton v-if="searchQuery.trim()" variant="secondary" size="sm" @click="clearSearch">
                                Clear
                            </AppButton>
                        </div>

                        <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <span>{{ startRow }}-{{ endRow }} of {{ pagination.total }}</span>
                            <span>Show</span>
                            <select v-model.number="pageSize" @change="changePageSize"
                                class="rounded border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-800">
                                <option :value="10">10</option>
                                <option :value="20">20</option>
                                <option :value="50">50</option>
                                <option :value="100">100</option>
                            </select>
                            <span>{{ pagination.current_page }} / {{ pagination.last_page }}</span>
                            <AppButton variant="secondary" size="xs" :disabled="pagination.current_page <= 1"
                                @click="goToPage(pagination.current_page - 1)">Prev</AppButton>
                            <AppButton variant="secondary" size="xs"
                                :disabled="pagination.current_page >= pagination.last_page"
                                @click="goToPage(pagination.current_page + 1)">Next</AppButton>
                        </div>
                    </div>

                    <AppTable :columns="columns" :rows="filteredClients" :loading="loading" :paginate="false"
                        :show-search="false" :show-page-size="false" sortField="id" sortDirection="asc"
                        :onRowClick="(row) => router.push('/auto-plus/report/' + row.id)"
                        rowClickExclude="action"
                        :rowClass="getRowHighlightClass">
                        <template #c_name="{ value }">
                            <span class="text-indigo-500 text-sm font-semibold">{{ value }}</span>
                        </template>
                        <template #policy_no="{ row }">
                            <span class="font-mono text-xs">{{ row.policy_details?.[0]?.policy_no || '—' }}</span>
                        </template>
                        <template #claim_no="{ row }">
                            <span class="font-mono text-xs">{{ row.claims?.[0]?.claim_no || row.latestClaim?.claim_no ||
                                row.latest_claim?.claim_no || '—' }}</span>
                        </template>
                        <template #claim_id="{ row }">
                            <span class="font-mono text-xs">{{ row.claims?.[0]?.id || row.latestClaim?.id ||
                                row.latest_claim?.id || '—' }}</span>
                        </template>
                        <template #insurer="{ row }">
                            <span class="text-gray-600 dark:text-gray-400">{{ row.claims?.[0]?.insurer || row.latestClaim?.insurer || row.latest_claim?.insurer || '—' }}</span>
                        </template>
                        <template #damage="{ row }">
                            <span class="text-gray-600 dark:text-gray-400">
                                {{ row.claims?.[0]?.damageType?.display_name || row.claims?.[0]?.damage_type?.display_name || row.latestClaim?.damageType?.display_name || row.latest_claim?.damage_type?.display_name || '—' }}
                            </span>
                        </template>
                        <template #action="{ row }">
                            <div class="flex items-center gap-1">
                                <AppButton
                                    v-if="canAssign"
                                    variant="icon-primary"
                                    size="xs"
                                    title="Assign Surveyor"
                                    @click.stop="openAssignModal(row)"
                                >
                                    <UserPlus class="w-4 h-4" />
                                </AppButton>
                                <AppButton
                                    v-if="!row.report_submitted && canSubmit(row)"
                                    variant="icon-success"
                                    size="xs"
                                    title="Submit"
                                    :loading="submittingReport && selectedSubmitRow?.id === row.id"
                                    @click.stop="openSubmitModal(row)"
                                >
                                    <CheckSquare class="w-4 h-4" />
                                </AppButton>
                                <AppButton
                                    v-if="canDelete"
                                    variant="icon-danger"
                                    size="xs"
                                    title="Delete"
                                    @click.stop="handleDelete(row)"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </AppButton>
                            </div>
                        </template>
                    </AppTable>
                </template>
            </AppCard>
        </div>

        <!-- Assign Surveyor Modal -->
        <AppTeleport v-model="showAssignModal" title="Assign Surveyor" size="md">
            <div class="space-y-4">
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                    <p class="text-sm font-medium text-blue-700 dark:text-blue-400">Customer: {{ selectedAssignRow?.c_name }}</p>
                    <p class="text-xs text-blue-600 dark:text-blue-500">Claim: {{ selectedAssignRow?.claim_no || '—' }}</p>
                </div>

                <div class="space-y-1.5">
                    <label class="text-sm font-medium">Select Surveyor <span class="text-red-500">*</span></label>
                    <select
                        v-model="assignForm.surveyor_id"
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm"
                    >
                        <option value="">Select a surveyor</option>
                        <option v-for="user in assignableUsers" :key="user.id" :value="user.id">
                            {{ user.name }} ({{ user.role }})
                        </option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="text-sm font-medium">Deputation Date <span class="text-red-500">*</span></label>
                    <input
                        v-model="assignForm.deputation_date"
                        type="date"
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm"
                    />
                </div>

                <div class="space-y-1.5">
                    <label class="text-sm font-medium">Deputation Time</label>
                    <input
                        v-model="assignForm.deputation_time"
                        type="time"
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm"
                    />
                </div>

                <p v-if="assignError" class="text-sm text-red-500">{{ assignError }}</p>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closeAssignModal">Cancel</AppButton>
                <AppButton variant="primary" :loading="assignSaving" @click="saveAssignment">Assign Surveyor</AppButton>
            </template>
        </AppTeleport>

        <!-- Submit Report Modal -->
        <AppTeleport v-model="showSubmitModal" title="Submit Report" size="md">
            <div class="space-y-3 text-sm text-gray-700 dark:text-gray-200">
                <p>After you submit this auto plus report, it will be overseen by the insurance staff and may be reverted if any fix is needed.</p>
                <p>This action marks the report as submitted.</p>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="showSubmitModal = false">Cancel</AppButton>
                <AppButton variant="success" color="green" :loading="submittingReport" @click="handleSubmit">
                    Submit
                </AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRoute, useRouter } from 'vue-router'
import { CheckSquare, Trash2, UserPlus } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '../../layouts/AppLayout.vue'
import AppButton from '../../components/ui/AppButton.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppInput from '../../components/ui/AppInput.vue'
import AppTable from '../../components/ui/AppTable.vue'
import AppTeleport from '../../components/ui/AppTeleport.vue'
import api from '../../lib/axios'
import { useAuthStore } from '../../stores/auth'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const clients = ref([])
const claimType = computed(() => {
    const type = route.query.type || 'auto_plus'
    const typeMap = {
        'general_claims': 1,
        'general': 1,
        'no_claims': 2,
        'no_claim': 2,
        'knock_for_knock': 3,
        'auto_plus': 4
    }
    return typeMap[type] || parseInt(type) || 1
})
const loading = ref(true)
const focusedClaimId = ref(null)
const highlightType = ref(null)
const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 10 })
const pageSize = ref(10)
const searchQuery = ref('')

const showAssignModal = ref(false)
const showSubmitModal = ref(false)
const assignSaving = ref(false)
const assignError = ref('')
const submittingReport = ref(false)
const selectedAssignRow = ref(null)
const selectedSubmitRow = ref(null)
const assignableUsers = ref([])

const assignForm = ref({
    surveyor_id: '',
    deputation_date: new Date().toISOString().split('T')[0],
    deputation_time: new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' })
})

const canAssign = computed(() => hasRole(auth.user, ['super_admin', 'admin']) || auth.user?.permissions?.includes('assign surveyor'))
const canDelete = computed(() => hasRole(auth.user, ['super_admin', 'admin']))

const getRowHighlightClass = (row) => {
    if (!focusedClaimId.value) return ''

    const isClaimMatch = row.claims?.some(claim => String(claim.id) === String(focusedClaimId.value)) ||
                        String(row.latestClaim?.id) === String(focusedClaimId.value) ||
                        String(row.latest_claim?.id) === String(focusedClaimId.value)

    if (isClaimMatch) {
        if (highlightType.value === 'forwarded') {
            return 'report-row-blink-forwarded bg-purple-200 dark:bg-purple-800/60 outline outline-2 outline-purple-500 outline-offset-[-2px] shadow-sm'
        }
        return 'report-row-blink bg-amber-200 dark:bg-amber-800/60 outline outline-2 outline-amber-500 outline-offset-[-2px] shadow-sm'
    }
    return ''
}

const filteredClients = computed(() => {
    const clientId = route.query.client_id
    const result = clientId ? clients.value.filter(c => String(c.id) === String(clientId)) : clients.value
    return result
})
const startRow = computed(() => pagination.value.total ? ((pagination.value.current_page - 1) * pagination.value.per_page) + 1 : 0)
const endRow = computed(() => Math.min(pagination.value.current_page * pagination.value.per_page, pagination.value.total))

const columns = [
    { key: 'id', label: 'Customer Id', sortable: true },
    { key: 'c_name', label: 'Customer Name', sortable: false },
    { key: 'policy_no', label: 'Policy No', sortable: false },
    { key: 'claim_no', label: 'Claim No', sortable: false },
    { key: 'claim_id', label: 'Claim ID', sortable: false },
    { key: 'c_address', label: 'Address', sortable: false },
    { key: 'c_phone', label: 'Phone', sortable: false },
    { key: 'insurer', label: 'Insurer', sortable: false },
    { key: 'damage', label: 'Damage', sortable: false },
    { key: 'action', label: 'Action', sortable: false },
]

const getClaimIdFromRow = (row) => row?.claims?.[0]?.id || row?.latestClaim?.id || row?.latest_claim?.id || null

const canSubmit = (row) => {
    const claim = row.claims?.[0] || row.latestClaim
    const assignedSurveyors = claim?.surveyors || row.assigned_surveyors || []
    const currentUserId = auth.user?.id
    
    // Check if report is already submitted
    if (claim?.status?.report_submitted || row.report_submitted) {
        return false
    }

    // Surveyor can only submit if assigned to this claim
    if (hasRole(auth.user, ['surveyor', 'in_house_surveyor'])) {
        return assignedSurveyors.some(surveyor => surveyor.id === currentUserId)
    }
    
    // Admin/super_admin can always submit
    return true
}

const fetchAssignableUsers = async () => {
    if (!canAssign.value) return

    try {
        const { data } = await api.get('/api/users/assignable')
        const users = Array.isArray(data?.data) ? data.data : []
        assignableUsers.value = users.filter(user => ['surveyor', 'in_house_surveyor'].includes(user.role))
    } catch (error) {
        console.error('Failed to fetch assignable users:', error)
    }
}

const openAssignModal = (row) => {
    selectedAssignRow.value = row
    assignError.value = ''
    assignForm.value = {
        surveyor_id: '',
        deputation_date: new Date().toISOString().split('T')[0],
        deputation_time: new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' })
    }
    showAssignModal.value = true
}

const closeAssignModal = () => {
    showAssignModal.value = false
    selectedAssignRow.value = null
}

const saveAssignment = async () => {
    assignError.value = ''

    const claimId = getClaimIdFromRow(selectedAssignRow.value)
    if (!claimId) {
        assignError.value = 'No claim found for this client'
        return
    }
    if (!assignForm.value.surveyor_id) {
        assignError.value = 'Please select a surveyor'
        return
    }
    if (!assignForm.value.deputation_date) {
        assignError.value = 'Please select deputation date'
        return
    }

    assignSaving.value = true
    try {
        await api.post('/api/assign-surveyor', {
            claim_id: claimId,
            surveyor_ids: [assignForm.value.surveyor_id],
            deputation_date: assignForm.value.deputation_date,
            deputation_time: assignForm.value.deputation_time
        })
        toast.success('Surveyor assigned successfully')
        closeAssignModal()
        await fetchClients()
    } catch (error) {
        console.error('Failed to assign surveyor:', error)
        assignError.value = error.response?.data?.message || 'Failed to assign surveyor'
        toast.error(assignError.value)
    } finally {
        assignSaving.value = false
    }
}

const fetchClients = async (page = pagination.value.current_page) => {
    loading.value = true
    try {
        let { data } = await api.get('/api/assigned-claims', {
            params: {
                page,
                per_page: pageSize.value,
                search: searchQuery.value.trim() || undefined,
                sub_type: claimType.value
            }
        })
        
     

        // ✅ TRANSFORM: API returns claims directly, convert to client structure
        let claimsArray = []
        let paginationData = {}

        if (data && data.data && Array.isArray(data.data)) {
            claimsArray = data.data
            paginationData = {
                current_page: data.current_page || 1,
                last_page: data.last_page || 1,
                total: data.total || claimsArray.length,
                per_page: data.per_page || pageSize.value,
            }
        } else if (Array.isArray(data)) {
            claimsArray = data
            paginationData = {
                current_page: 1,
                last_page: 1,
                total: claimsArray.length,
                per_page: claimsArray.length || pageSize.value,
            }
        }
        

        // Group claims by client_id
        const clientsMap = new Map()

        claimsArray.forEach(claim => {
            if (!claim?.client) return

            if (!clientsMap.has(claim.client_id)) {
                clientsMap.set(claim.client_id, {
                    id: claim.client_id,
                    c_name: claim.client?.c_name || '',
                    c_address: claim.client?.c_address || '',
                    c_phone: claim.client?.c_phone || '',
                    email: claim.client?.email || null,
                    claims: [],
                    policy_details: claim.policy_detail ? [claim.policy_detail] : [],
                    latestClaim: claim,
                    latest_claim: claim,
                    assigned_surveyors: claim.surveyors || [],
                    report_submitted: claim.status?.report_submitted || false
                })
            }

            const client = clientsMap.get(claim.client_id)
            client.claims.push({
                ...claim,
                damage_type: claim.damage_type,
                surveyors: claim.surveyors || [],
                status: claim.status
            })

            if (claim.policy_detail && !client.policy_details.find(p => p.id === claim.policy_detail.id)) {
                client.policy_details.push(claim.policy_detail)
            }
        })

        clients.value = Array.from(clientsMap.values())
        pagination.value = paginationData
        pageSize.value = pagination.value.per_page
        
      

    } catch (e) {
        console.error('❌ AutoPlus - Failed to fetch auto plus clients:', e)
      
    } finally {
        loading.value = false
    }
}

const goToPage = async (page) => {
    if (page < 1 || page > pagination.value.last_page) return
    await fetchClients(page)
}
const changePageSize = async () => fetchClients(1)
const clearSearch = async () => {
    searchQuery.value = ''
    await fetchClients(1)
}

const openSubmitModal = (row) => {
    if (!canSubmit(row)) {
        toast.error('You are not assigned to this claim')
        return
    }
    selectedSubmitRow.value = row
    showSubmitModal.value = true
}

const handleSubmit = async () => {
    const row = selectedSubmitRow.value
    if (!row) return
    const claimId = getClaimIdFromRow(row)
    if (!claimId) {
        toast.error('No claim found for this customer')
        return
    }
    submittingReport.value = true
    try {
        await api.post(`/api/claims/${claimId}/submit`, { _method: 'PUT', report_submitted: 1 })
        toast.success('Report submitted successfully')
        showSubmitModal.value = false
        await fetchClients() // Refresh the list after submission
    } catch (e) {
        console.error('Failed to submit report:', e)
        toast.error(e?.response?.data?.message || 'Failed to submit report')
    } finally {
        submittingReport.value = false
    }
}

const handleDelete = async (row) => {
    if (!confirm('Are you sure you want to delete this customer?')) return
    try {
        await api.delete(`/api/clients/${row.id}`)
        toast.success('Customer deleted successfully')
        await fetchClients()
    } catch (e) {
        console.error('Failed to delete client:', e)
        toast.error('Failed to delete customer')
    }
}

const scrollToFocusedRow = async () => {
    await nextTick()
    window.setTimeout(() => {
        const id = focusedClaimId.value
        if (!id) return

        // First try to find by exact data-row-id match
        let rowElement = document.querySelector(`[data-row-id="${String(id)}"]`)

        // If not found and we're looking for a claim_id, find the row that contains this claim
        if (!rowElement && clients.value.length > 0) {
            const matchingClient = clients.value.find(client => {
                return client.claims?.some(claim => String(claim.id) === String(id)) ||
                       String(client.latestClaim?.id) === String(id) ||
                       String(client.latest_claim?.id) === String(id)
            })

            if (matchingClient) {
                // Find the row element for this client
                rowElement = document.querySelector(`[data-row-id="${String(matchingClient.id)}"]`)
            }
        }

        rowElement?.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
        })
    }, 80)
}

const focusClaimFromRoute = async () => {
    const clientId = route.query.client_id
    const claimId = route.query.claim_id

    if (!clientId && !claimId) {
        focusedClaimId.value = null
        highlightType.value = null
        return false
    }

    const type = route.query.type
    highlightType.value = type === 'forwarded' ? 'forwarded' : null

    focusedClaimId.value = null
    await fetchClients(1)

    const activeId = claimId && !clientId ? String(claimId) : clientId ? String(clientId) : null
    if (activeId) {
        focusedClaimId.value = activeId
    }

    await scrollToFocusedRow()
    window.setTimeout(() => {
        if (String(focusedClaimId.value) === String(activeId)) {
            focusedClaimId.value = null
            highlightType.value = null
        }
    }, 4500)
    return true
}

onMounted(async () => {
    const hasFocusParams = await focusClaimFromRoute()
    
    // If no focus parameters, fetch all data
    if (!hasFocusParams) {
        await fetchClients(1)
    }
    
    await fetchAssignableUsers()
})

watch(() => [route.query.client_id, route.query.claim_id, route.query.type], async () => {
    await focusClaimFromRoute()
})
</script>

<style scoped>
.background-report-renderer {
    position: fixed;
    top: 0;
    left: -100000px;
    width: 210mm;
    pointer-events: none;
}
</style>