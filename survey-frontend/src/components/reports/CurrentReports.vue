<template>
    <AppLayout>
        <AppCard title="Current Report" subtitle="Submitted claims ordered by submission date" :buttons="true">
            <template #buttons>
                <div class="flex w-full justify-end gap-2 sm:w-auto">
                    <AppButton v-if="canViewCurrent" :variant="viewMode === 'current' ? 'primary' : 'secondary'"
                        size="md"
                        :custom-class="viewMode === 'current' ? 'bg-blue-600 hover:bg-blue-700 focus-visible:ring-blue-500' : ''"
                        @click="setViewMode('current')">
                        <FileText class="h-4 w-4" />
                        Current Reports
                    </AppButton>
                    <AppButton v-if="canViewProcessed" :variant="viewMode === 'forwarded' ? 'primary' : 'secondary'"
                        size="md"
                        :custom-class="viewMode === 'forwarded' ? 'bg-blue-600 hover:bg-blue-700 focus-visible:ring-blue-500' : ''"
                        @click="setViewMode('forwarded')">
                        <Send class="h-4 w-4" />
                        Processed Reports
                    </AppButton>
                    <!-- <AppButton v-if="canViewApproved" :variant="viewMode === 'approved' ? 'primary' : 'secondary'" size="md"
                        :custom-class="viewMode === 'approved' ? 'bg-blue-600 hover:bg-blue-700 focus-visible:ring-blue-500' : ''"
                        @click="setViewMode('approved')">
                        <CheckCircle class="h-4 w-4" />
                        Approved Reports
                    </AppButton> -->
                </div>
            </template>
            <AppTable :columns="columns" :rows="rows" :loading="loading" :show-date-filter="false"
                :default-page-size="10" :show-search="viewMode !== 'approved'" :search-button="viewMode !== 'approved'"
                :server-side="viewMode !== 'approved'" :total-rows="totalRows"
                :onRowClick="canRowClick ? onRowClick : undefined" rowClickExclude="actions" :paginate="true"
                    :rowClass="getRowFlagClass"
                :show-page-size="true" @page-change="handlePageChange" @search="handleSearch">
                <!-- :onRowClick="(row) => router.push('/report/' + row.client?.id)" rowClickExclude="actions"> -->
                <template #client_name="{ row }">
                    <div class="leading-tight">
                        <span class="text-indigo-600 dark:text-indigo-400 font-semibold">{{ row.client_name }}</span>
                        <button v-if="shouldShowRevertReasonButton(row)" type="button"
                            class="block text-left text-xs text-red-600 underline mt-0.5"
                            @click.stop="openRevertReason(row)">
                            (View Revert Reason)
                        </button>
                        <button v-if="shouldShowFlaggedReportButton(row)" type="button"
                            class="block text-left text-xs text-orange-600 underline mt-0.5"
                            @click.stop="openFlaggedReport(row)">
                            Flagged Report
                        </button>
                    </div>
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center justify-center gap-2">
                        <!-- Approve button for forwarded rows when backend signals approval is allowed -->
                        <AppButton
                            v-if="viewMode === 'forwarded' && (row.can_approve || (row.claim_status_detail && row.claim_status_detail.can_approve))"
                            variant="success" size="sm" @click.stop="openApprovePopup(row)">
                            <CheckCircle class="w-4 h-4" />
                            Approve
                        </AppButton>

                        <!-- Fallback approve button for users with approver role (avoid duplicate when forwarded can_approve shown) -->
                        <AppButton
                            v-if="viewMode !== 'approved' && canApproveReport && !(viewMode === 'forwarded' && (row.can_approve || (row.claim_status_detail && row.claim_status_detail.can_approve)))"
                            variant="success" size="sm" @click.stop="openApprovePopup(row)">
                            <CheckCircle class="w-4 h-4" />
                            Approve
                        </AppButton>

                        <AppButton
                            v-if="viewMode !== 'approved' && !isSurveyorRole && !canApproveReport && !(row.can_approve || (row.claim_status_detail && row.claim_status_detail.can_approve))"
                            variant="outline" color="green" size="sm" @click.stop="openForwardPopup(row)">
                            Foward
                        </AppButton>

                        <AppButton type="button" variant="outline" size="sm" @click.stop="openCheckReport(row)">
                            Check Report
                        </AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>

        <AppTeleport v-model="showRevertReason" title="Revert Reason" size="md">
            <div class="space-y-3">
                <div class="text-sm font-semibold text-gray-900 dark:text-white">
                    {{ revertReasonClientName || 'Customer' }}<span v-if="revertReasonSubmittedBy"> - {{
                        revertReasonSubmittedBy
                        }}<span v-if="revertReasonSubmittedByRole">({{ revertReasonSubmittedByRole }})</span></span>
                </div>
                <div class="text-sm text-gray-700 dark:text-gray-200 whitespace-pre-wrap">
                    {{ revertReasonText || 'No revert reason found.' }}
                </div>
                <div class="flex justify-end pt-2">
                    <AppButton variant="secondary" @click="showRevertReason = false">Close</AppButton>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showFlaggedReport" title="Flagged Report" size="lg">
            <div class="space-y-3">
                <div class="text-sm font-semibold text-gray-900 dark:text-white">
                    {{ flaggedReportClientName || 'Customer' }}
                </div>
                <div v-if="flaggedReportReasons.length" class="space-y-2">
                    <div v-for="reason in flaggedReportReasons" :key="reason.title"
                        class="rounded-lg border border-orange-200 bg-orange-50 px-3 py-2 text-sm text-orange-800 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-100">
                        <div class="font-semibold">{{ reason.title }}</div>
                        <div class="mt-1 whitespace-pre-wrap">{{ reason.text }}</div>
                    </div>
                </div>
                <div v-else class="text-sm text-gray-700 dark:text-gray-200">
                    No flag reason found.
                </div>
                <div v-if="flaggedReportClaims.length" class="flex justify-start pt-1">
                    <AppButton variant="outline" color="green" size="sm" @click="openFlaggedClaimsPopup">
                        Check Claims
                    </AppButton>
                </div>
                <div class="flex justify-end pt-2">
                    <AppButton variant="secondary" @click="showFlaggedReport = false">Close</AppButton>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showFlaggedClaimsPopup" :title="flaggedClaimsPopupTitle" size="lg"
            @close="closeFlaggedClaimsPopup">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Claims</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ selectedFlaggedClaims.length }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Total Claimed</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatAmount(selectedFlaggedClaimTotals.claimed) }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Total Assigned</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatAmount(selectedFlaggedClaimTotals.assigned) }}</div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-gray-800 dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3">Claim No</th>
                                <th class="px-4 py-3">Policy No</th>
                                <th class="px-4 py-3">Incident Date</th>
                                <th class="px-4 py-3 text-right">Total Claimed</th>
                                <th class="px-4 py-3 text-right">Total Assigned</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-900">
                            <tr v-for="claim in selectedFlaggedClaims" :key="claim.claim_id || claim.id || claim.claim_no">
                                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ formatClaimValue(claim.claim_no) }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ formatClaimValue(claim.policy_no) }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ formatDateValue(claim.incident_date) }}</td>
                                <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">{{ formatAmountValue(claim.claimed_amount) }}</td>
                                <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">{{ formatAmountValue(claim.assigned_amount) }}</td>
                            </tr>
                            <tr v-if="!selectedFlaggedClaims.length">
                                <td class="px-4 py-6 text-center text-slate-500 dark:text-slate-400" colspan="5">No claims found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showForwardPopup" title="Assign Report" size="md" @close="closeForwardPopup">
            <Forward ref="forwardFormRef" :claimId="selectedClaimId" :loading="forwardSaving"
                @submit="submitForwardForm" @cancel="closeForwardPopup" />
        </AppTeleport>

        <AppTeleport v-model="showApprovePopup" title="Approve Report" size="md" @close="closeApprovePopup">
            <Approve ref="approveFormRef" :claimId="selectedApproveClaimId" @submit="submitApproveForm"
                @cancel="closeApprovePopup" />
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, onMounted, computed, watch, nextTick } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { hasRole } from '@/lib/permissions'
import { useRoute } from 'vue-router'
import router from '@/router'
import { FileText, Send, CheckCircle } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppCard from '../ui/AppCard.vue'
import AppButton from '../ui/AppButton.vue'
import AppTable from '../ui/AppTable.vue'
import AppTeleport from '../ui/AppTeleport.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import Forward from '@/components/forms/Forward.vue'
import Approve from '@/components/forms/Approve.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'

const rows = ref([])
const totalRows = ref(0)
const loading = ref(true)
const viewMode = ref('current') // 'current' | 'forwarded' | 'approved'
const route = useRoute()
const auth = useAuthStore()
const showRevertReason = ref(false)
const revertReasonText = ref('')
const revertReasonClientName = ref('')
const revertReasonSubmittedBy = ref('')
const revertReasonSubmittedByRole = ref('')
const loadingRevertReason = ref(false)
const showForwardPopup = ref(false)
const forwardFormRef = ref(null)
const selectedClaimId = ref(null)
const forwardSaving = ref(false)
const showApprovePopup = ref(false)
const approveFormRef = ref(null)
const selectedApproveClaimId = ref(null)
const showFlaggedReport = ref(false)
const showFlaggedClaimsPopup = ref(false)
const flaggedReportClientName = ref('')
const flaggedReportReasons = ref([])
const flaggedReportClaims = ref([])
const selectedFlaggedClaims = ref([])
const selectedFlaggedClaimsTitle = ref('')
const currentPage = ref(1)
const pageSize = ref(10)
const searchTerm = ref('')
const focusedClaimId = ref(null)
const highlightType = ref(null) // 'forwarded' | null

// Helper functions to format values with "-" for empty/null values
const formatClaimValue = (value) => {
    if (value === null || value === undefined || value === '') return '-'
    return value
}

const formatDateValue = (date) => {
    if (!date) return '-'
    return formatDate(date)
}

const formatAmountValue = (value) => {
    if (value === null || value === undefined || value === '') return '-'
    const numValue = Number(value)
    if (isNaN(numValue)) return '-'
    return formatAmount(numValue)
}

const hasPermission = (perm) => {
    if (auth.user?.role_names?.includes('super_admin')) return true
    return auth.user?.permissions?.includes(perm) ?? false
}

const isSurveyorRole = computed(() => hasRole(auth.user, 'surveyor'))
const canViewCurrent = computed(() => isSurveyorRole.value || hasPermission('current claim report') || hasPermission('view report'))
const canViewProcessed = computed(() => hasPermission('proceed claim report') || hasPermission('view report'))
const canViewApproved = computed(() => hasPermission('approve report') || hasPermission('view report'))
const canCheckReport = computed(() => isSurveyorRole.value || hasPermission('check report') || hasPermission('edit report') || hasPermission('view report'))
const canRowClick = computed(() => canCheckReport.value)
const canApproveReport = computed(() => {
    const roleNames = auth.user?.role_names || []
    return roleNames.includes('approver') || hasRole(auth.user, 'approver')
})

const onRowClick = (row) => {
    if (!canRowClick.value) return
    openCheckReport(row)
}

const getRowClientId = (row) => row?.client?.id || row?.client_id || row?.clientId || null
const getRowClaimId = (row) => row?.claim_id || row?.claimId || row?.id || null
const getRouteClaimId = () => {
    const claimId = route.query.claim_id
    return Array.isArray(claimId) ? claimId[0] : claimId
}

const shouldShowRevertReasonButton = (row) => {
    const revertedAt = row?.__reverted_at || null
    const reason = row?.__revert_reason || null
    if (revertedAt && reason) return true
    const status = row?.claim_status_detail || {}
    if (status?.reverted_at && (status?.reverted_reason || row?.reverted_reason)) return true
    return false
}

const columns = computed(() => {
    const base = [
        { key: 'claim_id', label: 'Claim ID', align: 'center', width: '80px' },
        { key: 'client_name', label: 'Customer Name', align: 'left' },
        { key: 'surveyor', label: 'Surveyor', align: 'left' },
        { key: 'phone', label: 'Phone', align: 'left' },
        { key: 'insurer', label: 'Insurer', align: 'left' },
        { key: 'damage', label: 'Damage', align: 'left' },
    ]

    if (viewMode.value === 'forwarded') {
        base.push({ key: 'forwarded_to', label: 'Forwarded To', align: 'left' })
    }

    base.push({ key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '180px' })
    return base
})

const fetchRows = async ({ page = currentPage.value, perPage = pageSize.value, search = searchTerm.value } = {}) => {
    loading.value = true
    try {
        let url
        if (viewMode.value === 'forwarded') {
            url = '/api/doc/forwarded-reports'
        } else if (viewMode.value === 'approved') {
            url = '/api/claims?approved_only=true&exclude_finance_forwarded=true'
        } else {
            url = '/api/doc/current-reports'
        }

        const params = { page, per_page: perPage }
        if (search) params.search = search
        const clientId = route.query.client_id
        if (clientId) params.client_id = clientId
        const { data } = await api.get(url, { params })
        const payload = data || {}
        rows.value = Array.isArray(payload.data) ? payload.data : Array.isArray(payload) ? payload : []
        const fetchedRowCount = rows.value.length
        totalRows.value = Number(payload.total ?? fetchedRowCount)
        currentPage.value = Number(payload.current_page ?? page)
        pageSize.value = Number(payload.per_page ?? perPage)

        if (viewMode.value === 'current') {
            rows.value = rows.value.map(r => {
                const status = r.claim_status_detail || {}
                const isReverted = status.reverted_at && !status.report_submitted
                
                return isReverted
                    ? {
                        ...r,
                        __reverted: true,
                        __revert_reason: status.reverted_reason || r.reverted_reason || '',
                        __reverted_at: status.reverted_at || null,
                    }
                    : r
            })

            const enrichPromises = rows.value.map(async (r, idx) => {
                try {
                    const claimId = getRowClaimId(r)
                    const hasDisplayData = r.policy_no || r.claim_no || r.insurer || r.damage || r.phone || r.surveyor
                    if (!hasDisplayData && claimId) {
                        try {
                            const resp = await api.get(`/api/claims/${claimId}`)
                            const payload = resp?.data || {}
                            const claim = payload?.claim || payload?.data || payload
                            const client = claim?.client || {}
                            rows.value[idx] = {
                                ...rows.value[idx],
                                claim_id: claim?.id || claimId,
                                policy_no: claim?.policy_detail?.policy_no || claim?.policy_no || rows.value[idx].policy_no,
                                claim_no: claim?.claim_no || rows.value[idx].claim_no,
                                insurer: claim?.insurer || rows.value[idx].insurer,
                                damage: claim?.damageType?.display_name || claim?.damage || rows.value[idx].damage,
                                surveyor: (claim?.surveyors && claim.surveyors[0]?.name) || claim?.surveyor?.name || rows.value[idx].surveyor,
                                phone: client?.c_phone || client?.phone || rows.value[idx].phone,
                            }
                        } catch {
                            // ignore per-row fetch failure
                        }
                    }
                } catch {
                    // ignore
                }
            })
            await Promise.all(enrichPromises)
        }
        // refresh policy flags (visual only)
        void fetchPolicyFlags().catch(() => {})
    } finally {
        loading.value = false
    }
}

const handlePageChange = ({ page, pageSize: nextPageSize }) => {
    if (viewMode.value === 'approved') return
    currentPage.value = page
    pageSize.value = nextPageSize
    void fetchRows({ page, perPage: nextPageSize, search: searchTerm.value })
}

const handleSearch = (query) => {
    if (viewMode.value === 'approved') return
    searchTerm.value = query
    currentPage.value = 1
    void fetchRows({ page: 1, perPage: pageSize.value, search: query })
}

// ─── Policy-level flags state ─────────────────────────────────────────────────
const policyFlagClaimIds = ref(new Set())
const multipleFlagClaimIds = ref(new Set())
const multipleFlagClientIds = ref(new Set())
const policyFlagPolicyNos = ref(new Set())
const multipleFlagPolicyNos = ref(new Set())
const policyFlagDetailsByClaimId = ref(new Map())
const policyFlagDetailsByPolicyNo = ref(new Map())
const multipleFlagDetailsByClaimId = ref(new Map())
const multipleFlagDetailsByClientId = ref(new Map())
const multipleFlagDetailsByPolicyNo = ref(new Map())

// ─── Accident-level flags state ───────────────────────────────────────────────
const accidentFlagClaimIds = ref(new Set())
const accidentFlagDetailsByClaimId = ref(new Map())

// ─── Document-level flags state ───────────────────────────────────────────────
const documentFlagClaimIds = ref(new Set())
const documentFlagDetailsByClaimId = ref(new Map())

const fetchPolicyFlags = async () => {
    try {
        // fetch policy-level claim flags (short incident after policy start)
        const pResp = await api.get('/api/fraud/policy-level', { params: { per_page: 1000 } })
        const pData = pResp?.data?.data || pResp?.data || []
        const pClaimIds = new Set()
        const pPolicyNos = new Set()
        const pByClaimId = new Map()
        const pByPolicyNo = new Map()
        if (Array.isArray(pData)) {
            pData.forEach(item => {
                const id = item.claim_id || item.id || (item.claim && item.claim.id) || null
                if (id) {
                    pClaimIds.add(String(id))
                    pByClaimId.set(String(id), item)
                }
                if (item.policy_no) {
                    pPolicyNos.add(String(item.policy_no))
                    pByPolicyNo.set(String(item.policy_no), item)
                }
            })
        }
        policyFlagClaimIds.value = pClaimIds
        policyFlagPolicyNos.value = pPolicyNos
        policyFlagDetailsByClaimId.value = pByClaimId
        policyFlagDetailsByPolicyNo.value = pByPolicyNo

        // fetch multiple-claims flags
        const mResp = await api.get('/api/fraud/multiple-claims', { params: { per_page: 1000 } })
        const mData = mResp?.data?.data || mResp?.data || []
        const mClaimIds = new Set()
        const mClientIds = new Set()
        const mPolicyNos = new Set()
        const mByClaimId = new Map()
        const mByClientId = new Map()
        const mByPolicyNo = new Map()
        if (Array.isArray(mData)) {
            mData.forEach(item => {
                if (item.client_id) {
                    mClientIds.add(String(item.client_id))
                    mByClientId.set(String(item.client_id), item)
                }
                if (item.policy_no) {
                    mPolicyNos.add(String(item.policy_no))
                    mByPolicyNo.set(String(item.policy_no), item)
                }
                // collect nested claims array if present
                if (Array.isArray(item.claims)) {
                    item.claims.forEach(c => {
                        const cid = c.claim_id || c.id || null
                        if (cid) {
                            mClaimIds.add(String(cid))
                            mByClaimId.set(String(cid), item)
                        }
                        if (c.policy_no) {
                            mPolicyNos.add(String(c.policy_no))
                            mByPolicyNo.set(String(c.policy_no), item)
                        }
                    })
                }
            })
        }
        multipleFlagClaimIds.value = mClaimIds
        multipleFlagClientIds.value = mClientIds
        multipleFlagPolicyNos.value = mPolicyNos
        multipleFlagDetailsByClaimId.value = mByClaimId
        multipleFlagDetailsByClientId.value = mByClientId
        multipleFlagDetailsByPolicyNo.value = mByPolicyNo

        // fetch accident-level flags (repeated garage / driver / license)
        const aResp = await api.get('/api/fraud/accident-level', { params: { per_page: 1000 } })
        const aData = aResp?.data?.data || aResp?.data || []
        const aClaimIds = new Set()
        const aByClaimId = new Map()
        if (Array.isArray(aData)) {
            aData.forEach(item => {
                const id = item.claim_id || item.id || null
                if (id) {
                    aClaimIds.add(String(id))
                    // Group multiple flags per claim
                    if (!aByClaimId.has(String(id))) {
                        aByClaimId.set(String(id), [item])
                    } else {
                        aByClaimId.get(String(id)).push(item)
                    }
                }
            })
        }
        accidentFlagClaimIds.value = aClaimIds
        accidentFlagDetailsByClaimId.value = aByClaimId

        // fetch document-level flags (repeated chassis / engine / assessment gap)
        const dResp = await api.get('/api/fraud/document-level', { params: { per_page: 1000 } })
        const dData = dResp?.data?.data || dResp?.data || []
        const dClaimIds = new Set()
        const dByClaimId = new Map()
        if (Array.isArray(dData)) {
            dData.forEach(item => {
                const id = item.claim_id || item.id || null
                if (id) {
                    dClaimIds.add(String(id))
                    // Group multiple flags per claim
                    if (!dByClaimId.has(String(id))) {
                        dByClaimId.set(String(id), [item])
                    } else {
                        dByClaimId.get(String(id)).push(item)
                    }
                }
            })
        }
        documentFlagClaimIds.value = dClaimIds
        documentFlagDetailsByClaimId.value = dByClaimId
    } catch (e) {
        // ignore failures; flags are optional visual cue
        console.warn('Failed to load policy flags', e)
    }
}

const getRowFlagClass = (row) => {
    if (focusedClaimId.value && String(getRowClaimId(row)) === String(focusedClaimId.value)) {
        if (highlightType.value === 'forwarded') {
            return 'report-row-blink-forwarded bg-purple-200 dark:bg-purple-800/60 outline outline-2 outline-purple-500 outline-offset-[-2px] shadow-sm'
        }
        return 'report-row-blink bg-amber-200 dark:bg-amber-800/60 outline outline-2 outline-amber-500 outline-offset-[-2px] shadow-sm'
    }
    if (row?.__unviewed_forwarded_report) return 'bg-emerald-100 dark:bg-emerald-900/30 hover:bg-emerald-200/60 dark:hover:bg-emerald-900/50'
    if (row?.__unviewed_report) return 'bg-sky-100 dark:bg-sky-900/30 hover:bg-sky-200/60 dark:hover:bg-sky-900/50'

    const claimId = row?.claim_id || row?.claimId || row?.id || null
    const clientId = getRowClientId(row)
    const policyNo = row?.policy_no || row?.policy || row?.policyNo || null

    // Claim-level policy flags (claim tab) → red background
    if (claimId && policyFlagClaimIds.value.has(String(claimId))) return 'bg-red-100 dark:bg-red-900/20 hover:bg-red-200/50 dark:hover:bg-red-900/45'
    if (policyNo && policyFlagPolicyNos.value.has(String(policyNo))) return 'bg-red-100 dark:bg-red-900/20 hover:bg-red-200/50 dark:hover:bg-red-900/45'

    // Accident-level flags → red background
    if (claimId && accidentFlagClaimIds.value.has(String(claimId))) return 'bg-red-100 dark:bg-red-900/20 hover:bg-red-200/50 dark:hover:bg-red-900/45'

    // Document-level flags → red background
    if (claimId && documentFlagClaimIds.value.has(String(claimId))) return 'bg-red-100 dark:bg-red-900/20 hover:bg-red-200/50 dark:hover:bg-red-900/45'

    // Multiple-claims flags → orange background
    if (claimId && multipleFlagClaimIds.value.has(String(claimId))) return 'bg-orange-100 dark:bg-orange-900/20 hover:bg-orange-200/50 dark:hover:bg-orange-900/45'
    if (clientId && multipleFlagClientIds.value.has(String(clientId))) return 'bg-orange-100 dark:bg-orange-900/20 hover:bg-orange-200/50 dark:hover:bg-orange-900/45'
    if (policyNo && multipleFlagPolicyNos.value.has(String(policyNo))) return 'bg-orange-100 dark:bg-orange-900/20 hover:bg-orange-200/50 dark:hover:bg-orange-900/45'

    return ''
}

const getRowFlagKeys = (row) => ({
    claimId: row?.claim_id || row?.claimId || row?.id || null,
    clientId: getRowClientId(row),
    policyNo: row?.policy_no || row?.policy || row?.policyNo || null,
})

const getPolicyFlagDetail = (row) => {
    const { claimId, policyNo } = getRowFlagKeys(row)
    if (claimId && policyFlagDetailsByClaimId.value.has(String(claimId))) {
        return policyFlagDetailsByClaimId.value.get(String(claimId))
    }
    if (policyNo && policyFlagDetailsByPolicyNo.value.has(String(policyNo))) {
        return policyFlagDetailsByPolicyNo.value.get(String(policyNo))
    }
    return null
}

const getMultipleFlagDetail = (row) => {
    const { claimId, clientId, policyNo } = getRowFlagKeys(row)
    if (claimId && multipleFlagDetailsByClaimId.value.has(String(claimId))) {
        return multipleFlagDetailsByClaimId.value.get(String(claimId))
    }
    if (clientId && multipleFlagDetailsByClientId.value.has(String(clientId))) {
        return multipleFlagDetailsByClientId.value.get(String(clientId))
    }
    if (policyNo && multipleFlagDetailsByPolicyNo.value.has(String(policyNo))) {
        return multipleFlagDetailsByPolicyNo.value.get(String(policyNo))
    }
    return null
}

const getAccidentFlagDetails = (row) => {
    const { claimId } = getRowFlagKeys(row)
    if (claimId && accidentFlagDetailsByClaimId.value.has(String(claimId))) {
        return accidentFlagDetailsByClaimId.value.get(String(claimId))
    }
    return null
}

const getDocumentFlagDetails = (row) => {
    const { claimId } = getRowFlagKeys(row)
    if (claimId && documentFlagDetailsByClaimId.value.has(String(claimId))) {
        return documentFlagDetailsByClaimId.value.get(String(claimId))
    }
    return null
}

const formatFlagType = (value) => {
    if (!value) return ''
    return String(value)
        .split('_')
        .map(part => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ')
}

const getFlaggedReportReasons = (row) => {
    const reasons = []
    const policyFlag = getPolicyFlagDetail(row)
    const multipleFlag = getMultipleFlagDetail(row)
    const accidentFlags = getAccidentFlagDetails(row)
    const documentFlags = getDocumentFlagDetails(row)

    if (policyFlag) {
        const days = policyFlag.days_difference ?? null
        const policyDate = formatDate(policyFlag.period_cover_start)
        const incidentDate = formatDate(policyFlag.date_of_incident)
        reasons.push({
            title: 'Policy-level red flag',
            text: days !== null
                ? `Policy date: ${policyDate}.\nIncident date: ${incidentDate}.\n${days} days from policy date to incident date.`
                : `Policy date: ${policyDate}.\nIncident date: ${incidentDate}.\nIncident date is within 30 days of the policy start date.`,
        })
    }

    if (multipleFlag) {
        const count = multipleFlag.claim_count ?? multipleFlag.claims?.length ?? null
        reasons.push({
            title: 'Multiple-claims red flag',
            text: count
                ? `This customer has ${count} claims within 1 year.`
                : 'This customer has multiple claims within 1 year.',
        })
    }

    // Accident-level flags (may have multiple per claim)
    if (accidentFlags && Array.isArray(accidentFlags)) {
        accidentFlags.forEach(flag => {
            const typeName = flag.flag_type_label || formatFlagType(flag.flag_type) || 'Unknown'
            const count = flag.occurrence_count ?? null
            reasons.push({
                title: `Accident-level red flag — ${typeName}`,
                text: flag.flag_reason
                    || (count ? `${typeName} repeated in ${count} reports.` : `${typeName} repetition detected across claims.`),
            })
        })
    }

    // Document-level flags (may have multiple per claim)
    if (documentFlags && Array.isArray(documentFlags)) {
        documentFlags.forEach(flag => {
            const typeName = flag.flag_type_label || formatFlagType(flag.flag_type) || 'Unknown'
            const count = flag.occurrence_count ?? null
            reasons.push({
                title: `Document-level red flag — ${typeName}`,
                text: flag.flag_reason
                    || (count ? `${typeName} repeated across ${count} records.` : `${typeName} repetition detected across policies.`),
            })
        })
    }

    return reasons
}

const shouldShowFlaggedReportButton = (row) => getFlaggedReportReasons(row).length > 0

const getFlaggedClaims = (row) => {
    const multipleFlag = getMultipleFlagDetail(row)
    return Array.isArray(multipleFlag?.claims) ? multipleFlag.claims : []
}

const flaggedClaimsPopupTitle = computed(() => selectedFlaggedClaimsTitle.value || 'Claim Details')
const selectedFlaggedClaimTotals = computed(() => ({
    claimed: selectedFlaggedClaims.value.reduce((sum, item) => sum + Number(item.claimed_amount || 0), 0),
    assigned: selectedFlaggedClaims.value.reduce((sum, item) => sum + Number(item.assigned_amount || 0), 0),
}))

const openFlaggedReport = (row) => {
    flaggedReportClientName.value = row?.client_name || row?.insured_name || 'Customer'
    flaggedReportReasons.value = getFlaggedReportReasons(row)
    flaggedReportClaims.value = getFlaggedClaims(row)
    selectedFlaggedClaimsTitle.value = flaggedReportClientName.value ? `Claim Details - ${flaggedReportClientName.value}` : 'Claim Details'
    showFlaggedReport.value = true
}

const openFlaggedClaimsPopup = () => {
    selectedFlaggedClaims.value = flaggedReportClaims.value
    showFlaggedClaimsPopup.value = true
}

const closeFlaggedClaimsPopup = () => {
    showFlaggedClaimsPopup.value = false
    selectedFlaggedClaims.value = []
}

const formatDate = (date) => {
    if (!date) return '-'
    return formatAdDate(date)
}

const formatAmount = (value) => Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const setViewMode = async (mode) => {
    if (mode === 'current' && !canViewCurrent.value) return
    if (mode === 'forwarded' && !canViewProcessed.value) return
    if (mode === 'approved' && !canViewApproved.value) return
    viewMode.value = mode
    currentPage.value = 1
    await fetchRows({ page: 1, perPage: pageSize.value, search: searchTerm.value })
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

    // Check for highlight type from route query
    const type = route.query.type
    highlightType.value = type === 'forwarded' ? 'forwarded' : null

    if (viewMode.value === 'approved' && canViewCurrent.value) {
        viewMode.value = 'current'
    }

    // Don't filter by search term - show all rows but highlight the specific claim
    // searchTerm.value = String(claimId) // Commented out to show all rows
    currentPage.value = 1
    focusedClaimId.value = null
    await fetchRows({ page: 1, perPage: pageSize.value, search: searchTerm.value })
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

const resolveClaimIdForRow = async (row) => {
    const direct = getRowClaimId(row)
    if (direct) return direct

    const clientId = getRowClientId(row)
    if (!clientId) return null
    const { data } = await api.get(`/api/claims/${clientId}`)
    return data?.claims?.[0]?.id || data?.latestClaim?.id || data?.latest_claim?.id || null
}

const openRevertReason = async (row) => {
    revertReasonClientName.value = row?.client_name || ''
    revertReasonText.value = row?.__revert_reason || row?.claim_status_detail?.reverted_reason || row?.reverted_reason || ''
    revertReasonSubmittedBy.value = ''
    revertReasonSubmittedByRole.value = ''
    showRevertReason.value = true

    // If we already have reason + submitter details from row, no need to refetch.
    if (revertReasonText.value && revertReasonSubmittedBy.value) return

    try {
        loadingRevertReason.value = true
        const claimId = await resolveClaimIdForRow(row)
        if (!claimId) return
        const resp = await api.get(`/api/claims/${claimId}/revert-data`)
        const payload = resp?.data?.data || null
        const reason = payload?.reverted_reason || ''
        const revertedAt = payload?.reverted_at || null
        const submittedBy = payload?.submitted_by || ''
        const submittedByRole = payload?.submitted_by_role || ''
        if (reason && revertedAt) {
            revertReasonText.value = reason
            revertReasonSubmittedBy.value = submittedBy
            revertReasonSubmittedByRole.value = submittedByRole
        }
    } catch (e) {
        console.error('Failed to load revert reason:', e)
    } finally {
        loadingRevertReason.value = false
    }
}

const openForwardPopup = (row) => {
    selectedClaimId.value = getRowClaimId(row)
    showForwardPopup.value = true
}

const openApprovePopup = (row) => {
    const claimId = getRowClaimId(row)
    if (!claimId) {
        toast.error('Claim ID is missing')
        return
    }
    selectedApproveClaimId.value = claimId
    showApprovePopup.value = true
}

const openCheckReport = async (row) => {
    const id = getRowClaimId(row)
    if (!id) {
        toast.error('Missing claim id')
        return
    }
    if (row?.__unviewed_report || row?.__unviewed_forwarded_report) {
        row.__unviewed_report = false
        row.__unviewed_forwarded_report = false
        try {
            await api.post(`/api/notifications/reports/${id}/viewed`)
        } catch {
            // Marking as viewed is best-effort.
        }
    }
    router.push({ name: 'CheckReport', params: { id } })
}

const closeForwardPopup = () => {
    showForwardPopup.value = false
    forwardFormRef.value?.resetForm?.()
}

const closeApprovePopup = () => {
    showApprovePopup.value = false
    approveFormRef.value?.resetForm?.()
}

const submitForwardForm = async (forwardData) => {
    if (forwardSaving.value) return
    forwardSaving.value = true
    try {
        const claimId = selectedClaimId.value
        if (!claimId) return
        const response = await api.post(`/api/claims/${claimId}/forward`, forwardData)
        if (response.data.success) {
            toast.success('Report forwarded successfully')
            closeForwardPopup()
            void fetchRows({ page: currentPage.value, perPage: pageSize.value, search: searchTerm.value }).catch(() => { })
        } else {
            toast.error(response.data.message || 'Failed to forward report')
        }
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to forward report')
        forwardFormRef.value?.setSubmitError?.(error.response?.data?.message || 'An error occurred')
    } finally {
        forwardSaving.value = false
    }
}

const submitApproveForm = async (approveData) => {
    try {
        const claimId = selectedApproveClaimId.value
        if (!claimId) {
            toast.error('Claim ID is missing')
            return
        }

        const response = await api.post(`/api/claims/${claimId}/approve`, approveData)
        if (response.data.success) {
            toast.success('Report approved successfully')
            closeApprovePopup()
            void fetchRows({ page: currentPage.value, perPage: pageSize.value, search: searchTerm.value }).catch(() => { })
        } else {
            toast.error(response.data.message || 'Failed to approve report')
        }
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to approve report')
        approveFormRef.value?.setSubmitError?.(error.response?.data?.message || 'An error occurred')
    }
}

onMounted(async () => {
    // respect ?mode query parameter
    if (route.query.mode === 'forwarded') viewMode.value = 'forwarded'
    if (route.query.mode === 'approved') viewMode.value = 'approved'

    // Auto-select first available tab if current mode is not accessible
    if (viewMode.value === 'current' && !canViewCurrent.value) {
        if (canViewApproved.value) viewMode.value = 'approved'
        else if (canViewProcessed.value) viewMode.value = 'forwarded'
    }
    if (viewMode.value === 'forwarded' && !canViewProcessed.value) {
        if (canViewApproved.value) viewMode.value = 'approved'
        else if (canViewCurrent.value) viewMode.value = 'current'
    }
    if (viewMode.value === 'approved' && !canViewApproved.value) {
        if (canViewCurrent.value) viewMode.value = 'current'
        else if (canViewProcessed.value) viewMode.value = 'forwarded'
    }

    if (!(await focusClaimFromRoute())) {
        await fetchRows({ page: 1, perPage: pageSize.value, search: searchTerm.value })
    }
})

useReloadOnReturn(() => fetchRows())
// react to query changes so navigation opens correct tab
watch(() => route.query.mode, async (m) => {
    if (m === 'forwarded') {
        await setViewMode('forwarded')
    } else if (m === 'approved') {
        await setViewMode('approved')
    } else {
        await setViewMode('current')
    }
    await focusClaimFromRoute()
})

watch(() => route.query.claim_id, async () => {
    await focusClaimFromRoute()
})
</script>

<style>
@keyframes report-row-blink {
    0%, 100% { background-color: rgba(252, 211, 77, 0.95); }
    50% { background-color: rgba(255, 255, 255, 0.2); }
}

@keyframes report-row-blink-forwarded {
    0%, 100% { background-color: rgba(216, 180, 254, 0.95); }
    50% { background-color: rgba(255, 255, 255, 0.2); }
}

.report-row-blink {
    animation: report-row-blink 0.75s ease-in-out 7;
}

.report-row-blink-forwarded {
    animation: report-row-blink-forwarded 0.75s ease-in-out 7;
}
</style>
