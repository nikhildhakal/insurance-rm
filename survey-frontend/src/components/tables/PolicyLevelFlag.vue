<template>
    <AppLayout>
        <!-- AppCard: add :buttons="true" to enable the right-side header slot -->
        <AppCard :title="cardConfig.title" :subtitle="cardConfig.subtitle" :buttons="true">
            <!-- Filter buttons rendered in AppCard's #buttons slot (right side of header) -->
            <template #buttons>
                <AppButton v-for="f in filters" :key="f.value"
                    :variant="activeFilter === f.value ? 'primary' : 'outline'"
                    :color="activeFilter === f.value ? undefined : 'indigo'" size="sm" @click="switchFilter(f.value)">
                    {{ f.label }}
                </AppButton>
            </template>

            <div class="p-2 space-y-2">
                <div v-if="error" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ error }}
                </div>

                <!-- AppTable: columns swap based on activeFilter -->
                <AppTable :columns="cardConfig.columns" :rows="rows" :loading="loading" :paginate="true"
                    :show-page-size="true" :default-page-size="10" :show-search="true" :search-button="true"
                    :server-side="true" :total-rows="pagination.total" :scroll="false" @page-change="handlePageChange"
                    @search="handleSearch">
                    <!-- Shared slots used by all 3 views -->
                    <template #claim_no="{ row }">
                        <span class="font-mono text-xs">{{ row.claim_no }}</span>
                    </template>
                    <template #policy_no="{ row }">
                        <span class="font-mono text-xs">{{ row.policy_no }}</span>
                    </template>
                    <template #date_of_incident="{ row }">
                        <span class="text-xs">{{ formatDate(row.date_of_incident) }}</span>
                    </template>
                    <template #period_cover_start="{ row }">
                        <span class="text-xs">{{ formatDate(row.period_cover_start) }}</span>
                    </template>

                    <!-- "Claim" view: days badge (only relevant for policy-level) -->
                    <template #days_difference="{ row }">
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                            {{ row.days_difference }} days
                        </span>
                    </template>

                    <!-- "Highest Claims" view: claim amount badge -->
                    <template #claim_amount="{ row }">
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                            {{ formatAmount(row.claim_amount) }}
                        </span>
                    </template>

                    <!-- "Multiple Claims" view: count badge -->
                    <template #claim_count="{ row }">
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                            {{ row.claim_count }} claims
                        </span>
                    </template>

                    <!-- Actions: same for all 3 views -->
                    <template #actions="{ row }">
                        <div class="flex items-center justify-center gap-2">
                            <AppButton variant="outline" color="green" size="sm"
                                @click.stop="openClaimsPopup(row)">
                                Check Claims
                            </AppButton>
                        </div>
                    </template>
                </AppTable>
            </div>
        </AppCard>

        <!-- Forward popup: unchanged -->
        <AppTeleport v-model="showClaimsPopup" :title="claimsPopupTitle" size="xl" @close="closeClaimsPopup">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Claims</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ selectedClaims.length }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Total Claimed</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatAmount(selectedClaimTotals.claimed) }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Total Assigned</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatAmount(selectedClaimTotals.assigned) }}</div>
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
                            <tr v-for="claim in selectedClaims" :key="claim.claim_id">
                                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ claim.claim_no }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ claim.policy_no || '—' }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ formatDate(claim.incident_date) }}</td>
                                <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">{{ formatAmount(claim.claimed_amount) }}</td>
                                <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">{{ formatAmount(claim.assigned_amount) }}</td>
                            </tr>
                            <tr v-if="!selectedClaims.length">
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
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import Forward from '@/components/forms/Forward.vue'
import api from '@/lib/axios'


// ─── Table state ─────────────────────────────────────────────────────────────
const loading = ref(false)
const error = ref('')
const rows = ref([])
const pagination = ref({ total: 0, current_page: 1, per_page: 10 })
const searchQuery = ref('')
const pageSize = ref(10)

// ─── Forward popup state ──────────────────────────────────────────────────────
const showForwardPopup = ref(false)
const showClaimsPopup = ref(false)
const forwardFormRef = ref(null)
const selectedClaimId = ref(null)
const selectedClaims = ref([])
const selectedClaimsTitle = ref('')
const forwardSaving = ref(false)

// ─── Filter state ─────────────────────────────────────────────────────────────
// 'claim'    → Policy-Level: incident within 30 days of policy start
// 'highest'  → Highest Claims: top claim amounts per insured
// 'multiple' → Multiple Claims: insureds with repeated claims
const activeFilter = ref('claim')

const filters = [
    { value: 'claim', label: 'Claim' },
    { value: 'highest', label: 'Highest Claims' },
    { value: 'multiple', label: 'Multiple Claims' },
]

// ─── Per-filter config: title, subtitle, columns, API endpoint ────────────────
const FILTER_CONFIG = {
    claim: {
        title: 'Policy-Level Fraud Flags',
        subtitle: 'Claims with incident within 30 days of policy start',
        // API endpoint for policy-level fraud
        endpoint: '/api/fraud/policy-level',
        columns: [
            { key: 'claim_no', label: 'Claim No', align: 'left' },
            { key: 'policy_no', label: 'Policy No', align: 'left' },
            { key: 'insured_name', label: 'Insured Name', align: 'left' },
            { key: 'phone', label: 'Phone', align: 'left' },
            { key: 'damage_type', label: 'Damage', align: 'left' },
            { key: 'period_cover_start', label: 'Policy Start', align: 'left' },
            { key: 'date_of_incident', label: 'Incident Date', align: 'left' },
            { key: 'days_difference', label: 'Days After Start', align: 'center' },
        ],
    },
    highest: {
        title: 'Highest Claim Amounts',
        subtitle: 'Claims of 1 lakh and above, sorted by amount',
        // API endpoint for highest claims fraud signals
        endpoint: '/api/fraud/highest-claims',
        columns: [
            { key: 'claim_no', label: 'Claim No', align: 'left' },
            { key: 'policy_no', label: 'Policy No', align: 'left' },
            { key: 'insured_name', label: 'Insured Name', align: 'left' },
            { key: 'phone', label: 'Phone', align: 'left' },
            { key: 'damage_type', label: 'Damage', align: 'left' },
            { key: 'claim_amount', label: 'Claim Amount', align: 'center' },
        ],
    },
    multiple: {
        title: 'Multiple Claims',
        subtitle: 'Same customer with multiple claims within 1 year',
        // API endpoint for multiple/repeat claims fraud signals
        endpoint: '/api/fraud/multiple-claims',
        columns: [
            { key: 'policy_no', label: 'Policy No', align: 'left' },
            { key: 'insured_name', label: 'Insured Name', align: 'left' },
            { key: 'phone', label: 'Phone', align: 'left' },
            { key: 'claim_count', label: 'No. of Claims', align: 'center' },
            { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '200px' },
        ],
    },
}

// Active config drives title, subtitle, columns, endpoint in the template
const cardConfig = computed(() => FILTER_CONFIG[activeFilter.value])

// ─── Data fetching ────────────────────────────────────────────────────────────
const fetchData = async (page = 1) => {
    loading.value = true
    error.value = ''
    try {
        // Endpoint switches based on active filter
        const { data } = await api.get(cardConfig.value.endpoint, {
            params: {
                page,
                per_page: pageSize.value,
                search: searchQuery.value || undefined,
            },
        })
        rows.value = data.data
        pagination.value = {
            total: data.total,
            current_page: data.current_page,
            per_page: data.per_page,
        }
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load data'
    } finally {
        loading.value = false
    }
}

// ─── Filter switch: reset pagination + search, then reload ───────────────────
const switchFilter = (filter) => {
    if (activeFilter.value === filter) return
    activeFilter.value = filter
    searchQuery.value = ''
    pageSize.value = 10
    pagination.value = { total: 0, current_page: 1, per_page: 10 }
    fetchData(1)
}

// ─── Pagination / search handlers (unchanged logic) ──────────────────────────
const handlePageChange = ({ page, pageSize: next }) => {
    if (next && next !== pageSize.value) pageSize.value = next
    fetchData(page)
}

const handleSearch = (query) => {
    searchQuery.value = query || ''
    fetchData(1)
}

// ─── Row actions ──────────────────────────────────────────────────────────────
const formatDate = (d) => d ? formatAdDate(d) : '—'
const formatAmount = (value) => Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const selectedClaimTotals = computed(() => ({
    claimed: selectedClaims.value.reduce((sum, item) => sum + Number(item.claimed_amount || 0), 0),
    assigned: selectedClaims.value.reduce((sum, item) => sum + Number(item.assigned_amount || 0), 0),
}))
const claimsPopupTitle = computed(() => selectedClaimsTitle.value || 'Claim Details')

const openClaimsPopup = (row) => {
    selectedClaims.value = row?.claims || []
    selectedClaimsTitle.value = row?.insured_name ? `Claim Details - ${row.insured_name}` : 'Claim Details'
    showClaimsPopup.value = true
}

const closeClaimsPopup = () => {
    showClaimsPopup.value = false
    selectedClaims.value = []
    selectedClaimsTitle.value = ''
}

const closeForwardPopup = () => {
    showForwardPopup.value = false
    forwardFormRef.value?.resetForm?.()
}

const submitForwardForm = async (forwardData) => {
    if (forwardSaving.value) return
    forwardSaving.value = true
    try {
        const { data } = await api.post(`/api/claims/${selectedClaimId.value}/forward`, forwardData)
        if (data.success) {
            toast.success('Report forwarded successfully')
            closeForwardPopup()
            fetchData(pagination.value.current_page)
        } else {
            toast.error(data.message || 'Failed to forward report')
        }
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to forward report')
        forwardFormRef.value?.setSubmitError?.(e.response?.data?.message || 'An error occurred')
    } finally {
        forwardSaving.value = false
    }
}

useReloadOnReturn(() => fetchData(pagination.value.current_page))
onMounted(() => fetchData())
</script>
