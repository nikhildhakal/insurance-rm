<template>
    <NoClaims v-if="claimType === 2" />
    <KnockForKnock v-else-if="claimType === 3" />
    <AutoPlus v-else-if="claimType === 4" />
    <AppLayout v-else>
        <div class="space-y-6">
            <AppCard :title="pageTitle" :buttons="true">
                <template #buttons>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton variant="secondary" @click="router.push('/submitted-reports')">
                            Submitted Reports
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
                        :onRowClick="(row) => router.push('/report/' + row.id)" rowClickExclude="action"
                        :rowClass="getRowFlagClass">

                        <template #c_name="{ row, value }">
                            <div class="leading-tight">
                                <span class="text-indigo-500 text-sm font-semibold">{{ value }}</span>
                                <button v-if="hasRevertReason(row)"
                                    class="block text-left text-xs text-red-600 underline mt-0.5" type="button"
                                    @click.stop="openRevertReason(row)">
                                    (View Revert Reason)
                                </button>
                            </div>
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

                        <template #c_address="{ value }">
                            <span class="text-gray-600 dark:text-gray-400">{{ value }}</span>
                        </template>

                        <template #c_phone="{ value }">
                            <span class="text-gray-600 dark:text-gray-400">{{ value }}</span>
                        </template>

                        <template #insurer="{ row }">
                            <span class="text-gray-600 dark:text-gray-400">{{ row.claims?.[0]?.insurer ||
                                row.latestClaim?.insurer || row.latest_claim?.insurer || '—' }}</span>
                        </template>

                        <template #damage="{ row }">
                            <span class="text-gray-600 dark:text-gray-400">
                                {{ row.claims?.[0]?.damageType?.display_name ||
                                    row.claims?.[0]?.damage_type?.display_name || row.latestClaim?.damageType?.display_name
                                    || row.latest_claim?.damage_type?.display_name || '—' }}
                            </span>
                        </template>

                        <template #action="{ row }">
                            <div class="flex items-center gap-1">
                             
                                <AppButton variant="icon-primary" size="xs" title="Customer Follow Up"
                                    @click.stop="openFollowUpModal(row)">
                                    <Calendar class="w-4 h-4" />
                                </AppButton>
                                <AppButton variant="icon-success" size="xs" title="Download Report"
                                    :loading="downloadingClientId === row.id" @click.stop="downloadReport(row)">
                                    <Download class="w-4 h-4" />
                                </AppButton>
                                <AppButton variant="icon-warning" size="xs" title="Preliminary Report"
                                    @click.stop="router.push(`/preliminary-report/${row.id}`)">
                                    <FileText class="w-4 h-4" />
                                </AppButton>

                                <AppButton variant="icon-primary" size="xs" title="Submit"
                                    @click.stop="openSubmitModal(row)">
                                    <CheckSquare class="w-4 h-4" />
                                </AppButton>
                                <AppButton v-if="isAdmin" variant="icon-danger" size="xs" title="Delete"
                                    @click.stop="handleDelete(row)">
                                    <Trash2 class="w-4 h-4" />
                                </AppButton>
                            </div>
                        </template>

                    </AppTable>
                </template>
            </AppCard>
        </div>

        <div class="background-report-renderer" aria-hidden="true">
            <ReportDocument v-if="backgroundReportReady" ref="backgroundReportRef" :client="reportClient"
                :claim="reportClaim" :policy="reportPolicy" :vehicle="reportVehicle" :license="reportLicense"
                :police-report="reportPoliceReport" :incident="reportIncident" :survey-visits="reportSurveyVisits"
                :is-downloading="true" :show-actions="false" />
        </div>

        <!-- Client Follow Up Modal -->
        <AppTeleport v-model="showFollowUpModal" :title="`Customer Follow Up - ${selectedClient?.c_name}`" size="lg"
            @close="closeFollowUpModal">
            <div v-if="followUpLoading" class="flex items-center justify-center py-12">
                <div class="text-gray-500">Loading status reports...</div>
            </div>
            <div v-else-if="statusReports.length === 0" class="text-center py-12">
                <p class="text-gray-500">No status reports found for this customer.</p>
            </div>
            <div v-else class="space-y-6">
                <div v-for="report in statusReports" :key="report.id"
                    class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                    <!-- Report Title and Date -->
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ report.title || 'Untitled Report' }}
                            </h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                <span class="font-medium">Date:</span> {{ formatAdDate(report.report_date) }}
                            </p>
                        </div>
                    </div>

                    <!-- Remarks -->
                    <div v-if="report.remarks" class="mb-3">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remarks:</p>
                        <p class="text-sm text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 p-2 rounded">{{
                            report.remarks }}</p>
                    </div>

                    <!-- Photos/Documents -->
                    <div v-if="report.photos && report.photos.length > 0" class="mt-4">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Attachments:</p>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                            <div v-for="(photo, idx) in report.photos" :key="idx" class="relative group cursor-pointer"
                                @click="openPhotoModal(photo)">
                                <img v-if="isImageUrl(photo)" :src="photo" :alt="`Photo ${idx + 1}`"
                                    class="w-full h-24 object-cover rounded border border-gray-200 dark:border-gray-700 group-hover:opacity-75 transition">
                                <div v-else
                                    class="w-full h-24 flex items-center justify-center bg-gray-200 dark:bg-gray-700 rounded border border-gray-200 dark:border-gray-700 group-hover:bg-gray-300 dark:group-hover:bg-gray-600 transition">
                                    <span
                                        class="text-xs text-gray-600 dark:text-gray-400 text-center px-2">Document</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppTeleport>

        <!-- Photo/Document Viewer Modal -->
        <AppTeleport v-model="showPhotoModal" :title="isImageUrl(selectedPhoto) ? 'View Image' : 'View Document'"
            size="xl" @close="closePhotoModal">
            <div class="flex items-center justify-center">
                <img v-if="isImageUrl(selectedPhoto)" :src="selectedPhoto" :alt="'Attachment'"
                    class="max-w-full max-h-[70vh] rounded-lg shadow-lg">
                <div v-else class="flex flex-col items-center justify-center py-16 text-center">
                    <FileText class="w-16 h-16 text-gray-400 mb-4" />
                    <p class="text-gray-600 dark:text-gray-400">Document preview not available</p>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showRevertReasonModal" title="Revert Reason" size="md" @close="closeRevertReason">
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
                    <AppButton variant="secondary" @click="showRevertReasonModal = false">Close</AppButton>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showSubmitModal" title="Submit Report" size="md">
            <div class="space-y-3 text-sm text-gray-700 dark:text-gray-200">
                <p>After you submit this report, it will be overseen by the insurance staff and may be reverted if any
                    fix is
                    needed.</p>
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
import { formatAdDate } from '@/lib/dateFormats'
import { ref, onMounted, computed, watch, nextTick } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRouter, useRoute } from 'vue-router'
import AppLayout from '../../layouts/AppLayout.vue'
import AppButton from '../../components/ui/AppButton.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppInput from '../../components/ui/AppInput.vue'
import AppTable from '../../components/ui/AppTable.vue'
import AppTeleport from '../../components/ui/AppTeleport.vue'
import api from '../../lib/axios'
import { cacheFirstPage, getFirstPageCache } from '../../lib/dexiedb'
import { useAuthStore } from '../../stores/auth'
import { useReportData } from '../../composables/useReportData'
import ReportDocument from '../../components/reports/ReportDocument.vue'
import NoClaims from './NoClaims.vue'
import KnockForKnock from './KnockForKnock.vue'
import AutoPlus from './AutoPlus.vue'
import { toast } from 'vue-sonner'
import { Calendar, Download, FileText, CheckSquare, Trash2 } from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
// In your Vue component, update claimType to use number
const claimType = computed(() => {
    const type = route.query.type || '1';
    // Map string names to IDs if needed
    const typeMap = {
        'general_claims': 1,
        'general': 1,
        'no_claims': 2,
        'no_claim': 2,
        'knock_for_knock': 3,
        'auto_plus': 4
    };
    return typeMap[type] || parseInt(type) || 1;
});

const pageTitle = computed(() => {
    const t = String(route.query.type || '')
    const titles = {
        'general_claims': 'General Claims',
        'general': 'General Claims',
        'no_claims': 'No Claims',
        'no_claim': 'No Claims',
        'knock_for_knock': 'Knock for Knock',
        'auto_plus': 'Auto Plus'
    }
    return titles[t] || 'Current Reports'
})
const clients = ref([])
const loading = ref(true)
const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 10 })
const pageSize = ref(10)
const searchQuery = ref('')
const downloadingClientId = ref(null)
const backgroundReportClientId = ref(null)
const backgroundReportRef = ref(null)

const {
    client: reportClient,
    claim: reportClaim,
    policy: reportPolicy,
    vehicle: reportVehicle,
    license: reportLicense,
    policeReport: reportPoliceReport,
    incident: reportIncident,
    surveyVisits: reportSurveyVisits,
    loading: reportLoading,
    error: reportError,
    refresh: refreshBackgroundReport,
    hasData: reportHasData
} = useReportData(backgroundReportClientId)

const showFollowUpModal = ref(false)
const selectedClient = ref(null)
const statusReports = ref([])
const followUpLoading = ref(false)
const showPhotoModal = ref(false)
const selectedPhoto = ref(null)
const showRevertReasonModal = ref(false)
const showSubmitModal = ref(false)
const submittingReport = ref(false)
const selectedSubmitRow = ref(null)
const revertReasonText = ref('')
const revertReasonClientName = ref('')
const revertReasonSubmittedBy = ref('')
const revertReasonSubmittedByRole = ref('')
const focusedClaimId = ref(null)
const highlightType = ref(null)

const REVERT_CACHE_KEY = 'reverted_reports_cache_v1'
const readRevertCache = () => {
    try {
        const raw = localStorage.getItem(REVERT_CACHE_KEY)
        const parsed = raw ? JSON.parse(raw) : []
        return Array.isArray(parsed) ? parsed : []
    } catch {
        return []
    }
}
const writeRevertCache = (items) => {
    try {
        localStorage.setItem(REVERT_CACHE_KEY, JSON.stringify(items || []))
    } catch {
        // ignore cache write errors
    }
}
const getCachedByClientId = (clientId) => readRevertCache().find(i => String(i.client_id) === String(clientId)) || null

const isAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))



const isSubmittedClaim = (claim) => {
    const submitted = claim?.status?.report_submitted ?? claim?.claim_status?.report_submitted ?? claim?.report_submitted
    return submitted === 1 || submitted === true || submitted === '1'
}

const onlyUnsubmittedClients = (rows) => {
    return (Array.isArray(rows) ? rows : [])
        .map((client) => {
            if (Array.isArray(client?.claims) && client.claims.length) {
                const claims = client.claims.filter(claim => !isSubmittedClaim(claim))
                return claims.length ? { ...client, claims } : null
            }

            const fallbackClaim = client?.latestClaim || client?.latest_claim
            return fallbackClaim && isSubmittedClaim(fallbackClaim) ? null : client
        })
        .filter(Boolean)
}

const filteredClients = computed(() => {
    const clientId = route.query.client_id

    if (clientId) {
        return clients.value.filter(c => String(c.id) === String(clientId))
    }

    return clients.value
})

const getRowFlagClass = (row) => {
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
watch(claimType, () => fetchClients(1))
const startRow = computed(() => pagination.value.total ? ((pagination.value.current_page - 1) * pagination.value.per_page) + 1 : 0)
const endRow = computed(() => Math.min(pagination.value.current_page * pagination.value.per_page, pagination.value.total))

const backgroundReportReady = computed(() =>
    backgroundReportClientId.value &&
    !reportLoading.value &&
    !reportError.value &&
    reportHasData.value &&
    reportClient.value &&
    String(reportClient.value?.id) === String(backgroundReportClientId.value)
)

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

const getClaimIdFromRow = (row) => {
    return row?.claims?.[0]?.id || row?.latestClaim?.id || row?.latest_claim?.id || row?.id || null
}

const hasRevertReason = (row) => {
    if (!row?.id) return false
    return Boolean(getCachedByClientId(row.id))
}

const closeRevertReason = () => {
    showRevertReasonModal.value = false
    revertReasonText.value = ''
    revertReasonClientName.value = ''
    revertReasonSubmittedBy.value = ''
    revertReasonSubmittedByRole.value = ''
}

const openRevertReason = async (row) => {
    const cached = getCachedByClientId(row?.id)
    revertReasonClientName.value = row?.c_name || cached?.client_name || ''
    revertReasonText.value = cached?.reverted_reason || ''
    revertReasonSubmittedBy.value = cached?.submitted_by || ''
    revertReasonSubmittedByRole.value = cached?.submitted_by_role || ''
    showRevertReasonModal.value = true

    if (revertReasonText.value && revertReasonSubmittedBy.value) return

    try {
        const claimId = cached?.claim_id || getClaimIdFromRow(row)
        if (!claimId) return
        const resp = await api.get(`/api/claims/${claimId}/revert-data`)
        const payload = resp.data?.data || null
        revertReasonText.value = payload?.reverted_reason || revertReasonText.value || ''
        revertReasonSubmittedBy.value = payload?.submitted_by || revertReasonSubmittedBy.value || ''
        revertReasonSubmittedByRole.value = payload?.submitted_by_role || revertReasonSubmittedByRole.value || ''

        if (payload?.reverted_reason || payload?.submitted_by || payload?.submitted_by_role) {
            const items = readRevertCache()
            const clientId = row?.id
            const idx = items.findIndex(i => String(i.client_id) === String(clientId))
            const next = {
                client_id: clientId,
                claim_id: claimId,
                client_name: revertReasonClientName.value || row?.c_name || '',
                reverted_reason: revertReasonText.value || '',
                reverted_at: payload?.reverted_at || null,
                submitted_by: revertReasonSubmittedBy.value || '',
                submitted_by_role: revertReasonSubmittedByRole.value || '',
            }
            if (idx >= 0) items[idx] = { ...items[idx], ...next }
            else items.unshift(next)
            writeRevertCache(items.slice(0, 200))
        }
    } catch (e) {
        console.error('Failed to load revert reason:', e)
    }
}

const fetchClients = async (page = pagination.value.current_page) => {
    loading.value = true
    try {
        const { data } = await api.get('/api/assigned-claims', {
            params: { page, per_page: pageSize.value, search: searchQuery.value.trim() || undefined, sub_type: claimType.value }
        })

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
                })
            }

            const client = clientsMap.get(claim.client_id)
            client.claims.push({
                ...claim,
                damage_type: claim.damage_type,
                surveyors: claim.surveyors || []
            })

            if (claim.policy_detail && !client.policy_details.find(p => p.id === claim.policy_detail.id)) {
                client.policy_details.push(claim.policy_detail)
            }
        })

        clients.value = onlyUnsubmittedClients(Array.from(clientsMap.values()))
        pagination.value = paginationData
        pageSize.value = pagination.value.per_page

        await cacheFirstPage('currentClientPages', '/api/assigned-claims', {
            page,
            per_page: pageSize.value,
            search: searchQuery.value.trim() || undefined,
            sub_type: claimType.value,
        }, data)
    } catch (e) {
        console.error('Failed to fetch clients:', e)
        if (page === 1) {
            const cached = await getFirstPageCache('currentClientPages', '/api/assigned-claims', {
                page,
                per_page: pageSize.value,
                search: searchQuery.value.trim() || undefined,
                sub_type: claimType.value,
            })
            if (cached) {
                let cachedClaims = []
                if (cached && cached.data && Array.isArray(cached.data)) {
                    cachedClaims = cached.data
                } else if (Array.isArray(cached)) {
                    cachedClaims = cached
                }

                const clientsMap = new Map()
                cachedClaims.forEach(claim => {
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
                        })
                    }
                    const client = clientsMap.get(claim.client_id)
                    client.claims.push(claim)
                    if (claim.policy_detail && !client.policy_details.find(p => p.id === claim.policy_detail.id)) {
                        client.policy_details.push(claim.policy_detail)
                    }
                })
                clients.value = onlyUnsubmittedClients(Array.from(clientsMap.values()))
                pagination.value = {
                    current_page: cached?.current_page || 1,
                    last_page: cached?.last_page || 1,
                    total: cached?.total || clients.value.length,
                    per_page: cached?.per_page || pageSize.value,
                }
                return
            }
        }
        toast.error('Failed to load customers')
    } finally {
        loading.value = false
    }
}

const goToPage = async (page) => {
    if (page < 1 || page > pagination.value.last_page) return
    await fetchClients(page)
}

const changePageSize = async () => {
    await fetchClients(1)
}

const clearSearch = async () => {
    searchQuery.value = ''
    await fetchClients(1)
}

const waitForAnimationFrame = () => new Promise(resolve => requestAnimationFrame(resolve))

const waitForBackgroundReport = (clientId) => {
    return new Promise((resolve, reject) => {
        if (reportError.value) {
            reject(reportError.value)
            return
        }

        if (backgroundReportReady.value && reportClient.value && String(reportClient.value?.id) === String(clientId)) {
            resolve()
            return
        }

        let stop = null
        const timeout = window.setTimeout(() => {
            if (stop) stop()
            reject(new Error('Timed out loading report data'))
        }, 30000)

        stop = watch(
            [backgroundReportReady, reportError, () => reportClient.value],
            () => {
                if (reportError.value) {
                    window.clearTimeout(timeout)
                    stop()
                    reject(reportError.value)
                    return
                }

                if (backgroundReportReady.value && reportClient.value && String(reportClient.value?.id) === String(clientId)) {
                    window.clearTimeout(timeout)
                    stop()
                    resolve()
                    return
                }
            }
        )
    })
}

const getExposedElement = (exposed) => exposed?.value ?? exposed

const extractPdfStyles = () => {
    let styles = ''
    Array.from(document.styleSheets).forEach(sheet => {
        try {
            Array.from(sheet.cssRules).forEach(rule => {
                styles += rule.cssText + '\n'
            })
        } catch {
            // Cross-origin stylesheets cannot be read; skip them.
        }
    })
    return styles
}

const downloadReport = async (row) => {
    if (!row?.id) {
        toast.error('Customer ID is missing')
        return
    }

    downloadingClientId.value = row.id
    const pdfWindow = window.open('', '_blank')
    if (pdfWindow) {
        pdfWindow.document.write(`
        <html>
        <body style="
            font-family:sans-serif;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            height:100vh;
            margin:0;
            background:#f8fafc;
            gap:16px;
        ">
            <div style="
                width:48px;
                height:48px;
                border:5px solid #cbd5e1;
                border-top:5px solid #2563eb;
                border-radius:50%;
                animation:spin 1s linear infinite;
            "></div>

            <p style="
                color:#475569;
                font-size:16px;
                margin:0;
                animation:pulse 1.5s ease-in-out infinite;
            ">
                Generating PDF, please wait...
            </p>

            <style>
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }

                @keyframes pulse {
                    0%, 100% { opacity: 0.5; }
                    50% { opacity: 1; }
                }
            </style>
        </body>
        </html>
    `)
    }
    try {
        backgroundReportClientId.value = row.id
        await nextTick()

        // Only refresh if data is not already loaded
        if (!reportHasData.value || String(reportClient.value?.id) !== String(row.id)) {
            await refreshBackgroundReport()
        }

        if (reportError.value) {
            throw reportError.value
        }

        if (!reportClient.value?.id) {
            throw new Error('Report data not found')
        }

        await waitForBackgroundReport(row.id)
        await nextTick()
        await waitForAnimationFrame()
        await waitForAnimationFrame()

        const reportElement = getExposedElement(backgroundReportRef.value?.mainReportContainer)
        if (!reportElement) {
            throw new Error('Report renderer is not ready')
        }

        const clientName = (reportClient.value?.c_name || row.c_name || 'survey').replace(/\s+/g, '_')
        const date = new Date().toISOString().split('T')[0]
        const response = await api.post('/api/reports/generate-pdf', {
            html: reportElement.innerHTML,
            styles: extractPdfStyles(),
            filename: `${clientName}_${date}`,
        }, { responseType: 'blob' })

        const blobUrl = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
        if (pdfWindow) {
            pdfWindow.location.href = blobUrl
        } else {
            const a = document.createElement('a')
            a.href = blobUrl
            a.download = `${clientName}_Report_${date}.pdf`
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
        }
    } catch (e) {
        pdfWindow?.close()
        console.error('Failed to download report:', e)
        toast.error('Failed to download report')
    } finally {
        downloadingClientId.value = null
    }
}

const openSubmitModal = (row) => {
    selectedSubmitRow.value = row
    showSubmitModal.value = true
}

const handleSubmit = async () => {
    const row = selectedSubmitRow.value
    if (!row) return
    submittingReport.value = true
    try {
        const claimId = row.claims?.[0]?.id || row.latestClaim?.id || row.latest_claim?.id
        if (!claimId) {
            toast.error('No claim found for this customer')
            return
        }

        // commented to skip the get api call when report is submited and call submit api only and added 6 lines code just after end of commented part
        // backgroundReportClientId.value = row.id
        // await nextTick()

        // // Only load if data is not already cached
        // if (!reportHasData.value || String(reportClient.value?.id) !== String(row.id)) {
        //     await refreshBackgroundReport()
        // }

        // if (reportError.value) throw reportError.value

        // await waitForBackgroundReport(row.id)
        // await nextTick()
        // await waitForAnimationFrame()
        // await waitForAnimationFrame()

        // const clientName = (reportClient.value?.c_name || row.c_name || 'survey').replace(/\s+/g, '_')
        // const now = new Date()
        // const date = now.toISOString().split('T')[0]

        // const reportEl = getExposedElement(backgroundReportRef.value?.mainReportContainer)
        // const annexEl = getExposedElement(backgroundReportRef.value?.annexContainer)
        // const photosEl = getExposedElement(backgroundReportRef.value?.photoContainer)

        // const reportBlob = await generatePDFBlob(reportEl, { allowEmpty: false })
        // if (!reportBlob) {
        //     toast.error('Failed to generate report PDF for submission')
        //     return
        // }
        // const annexBlob = await generatePDFBlob(annexEl, { allowEmpty: true })
        // const photosBlob = await generatePDFBlob(photosEl, { allowEmpty: true })

        // const formData = new FormData()
        // formData.append('_method', 'PUT')
        // formData.append('report_submitted', '1')
        // formData.append('report_submitted_at', now.toISOString().slice(0, 19).replace('T', ' '))
        // formData.append('report_pdf', reportBlob, `${clientName}_Survey_Report_${date}.pdf`)
        // if (annexBlob) formData.append('annex_pdf', annexBlob, `${clientName}_Annexes_${date}.pdf`)
        // if (photosBlob) formData.append('photos_pdf', photosBlob, `${clientName}_Photos_${date}.pdf`)

        // await api.post(`/api/claims/${claimId}/submit`, formData)
        const now = new Date()

        await api.post(`/api/claims/${claimId}/submit`, {
            report_submitted: 1,
            report_submitted_at: now.toISOString().slice(0, 19).replace('T', ' '),
        })

        toast.success('Report submitted successfully')
        showSubmitModal.value = false

        // Remove submitted client from local state
        const index = clients.value.findIndex(c => c.id === row.id)
        if (index !== -1) {
            clients.value.splice(index, 1)
            pagination.value.total -= 1
        }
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

        const index = clients.value.findIndex(c => c.id === row.id)
        if (index !== -1) {
            clients.value.splice(index, 1)
            pagination.value.total -= 1
        }
    } catch (e) {
        console.error('Failed to delete client:', e)
        toast.error('Failed to delete customer')
    }
}

const isImageUrl = (url) => {
    if (!url) return false
    return url.startsWith('data:image') || /\.(jpg|jpeg|png|gif|webp)$/i.test(url)
}

const openFollowUpModal = async (row) => {
    selectedClient.value = row
    showFollowUpModal.value = true
    followUpLoading.value = true
    try {
        const { data } = await api.get(`/api/status-reports/${row.id}`)
        statusReports.value = data || []
    } catch (e) {
        console.error('Failed to fetch status reports:', e)
        toast.error('Failed to fetch status reports')
        statusReports.value = []
    } finally {
        followUpLoading.value = false
    }
}

const closeFollowUpModal = () => {
    showFollowUpModal.value = false
    selectedClient.value = null
    statusReports.value = []
}

const openPhotoModal = (photo) => {
    selectedPhoto.value = photo
    showPhotoModal.value = true
}

const closePhotoModal = () => {
    showPhotoModal.value = false
    selectedPhoto.value = null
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
    if (![2, 3, 4].includes(claimType.value)) {
        if (!(await focusClaimFromRoute())) {
            fetchClients()
        }
    }
})
watch(() => [route.query.client_id, route.query.claim_id, route.query.type], async () => {
    if (![2, 3, 4].includes(claimType.value)) {
        await focusClaimFromRoute()
    }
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
