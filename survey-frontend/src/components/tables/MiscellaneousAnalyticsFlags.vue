<template>
    <AppLayout>
        <AppCard :title="cardConfig.title" :subtitle="cardConfig.subtitle" :buttons="true">
            <template #buttons>
                <div class="flex flex-wrap items-center gap-2">
                    <AppButton
                        v-for="filter in filters"
                        :key="filter.value"
                        :variant="activeFilter === filter.value ? 'primary' : 'outline'"
                        :color="activeFilter === filter.value ? undefined : 'indigo'"
                        size="sm"
                        @click="switchFilter(filter.value)"
                    >
                        {{ filter.label }}
                    </AppButton>

                    <AppButton
                        v-if="activeFilter === 'blacklisted_vehicles'"
                        variant="success"
                        size="sm"
                        @click="openAddVehicleModal"
                    >
                        Add Vehicle
                    </AppButton>
                </div>
            </template>

            <div class="p-2 space-y-2">
                <div v-if="error" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ error }}
                </div>

                <AppTable
                    :columns="cardConfig.columns"
                    :rows="rows"
                    :loading="loading"
                    :paginate="true"
                    :show-page-size="true"
                    :default-page-size="10"
                    :show-search="true"
                    :search-button="true"
                    :server-side="true"
                    :total-rows="pagination.total"
                    :scroll="true"
                    :sort-field="sortField"
                    :sort-direction="sortDirection"
                    @page-change="handlePageChange"
                    @search="handleSearch"
                    @sort-change="handleSortChange"
                >
                    <template #investigator_name="{ row }">
                        <div>
                            <div class="font-medium text-slate-900 dark:text-white">{{ row.investigator_name }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">ID: {{ row.investigator_id }}</div>
                        </div>
                    </template>

                    <template #zone_name="{ row }">
                        <span class="inline-flex items-center rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                            {{ row.zone_name }}
                        </span>
                    </template>

                    <template #insured_name="{ row }">
                        <div>
                            <div class="font-medium text-slate-900 dark:text-white">{{ row.insured_name }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ row.phone || '—' }}</div>
                        </div>
                    </template>

                    <template #vehicle_number="{ row }">
                        <span class="font-mono text-xs">{{ row.vehicle_number || '—' }}</span>
                    </template>

                    <template #incident_date="{ row }">
                        <span class="text-xs">{{ formatDate(row.incident_date) }}</span>
                    </template>

                    <template #first_claim_at="{ row }">
                        <span class="text-xs">{{ formatDate(row.first_claim_at) }}</span>
                    </template>

                    <template #last_claim_at="{ row }">
                        <span class="text-xs">{{ formatDate(row.last_claim_at) }}</span>
                    </template>

                    <template #first_incident_at="{ row }">
                        <span class="text-xs">{{ formatDate(row.first_incident_at) }}</span>
                    </template>

                    <template #last_incident_at="{ row }">
                        <span class="text-xs">{{ formatDate(row.last_incident_at) }}</span>
                    </template>

                    <template #claim_count="{ row }">
                        <span class="inline-flex items-center rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">
                            {{ row.claim_count }} claims
                        </span>
                    </template>

                    <template #total_claim_amount="{ row }">
                        <span class="font-semibold text-slate-900 dark:text-white">
                            {{ formatAmount(row.total_claim_amount) }}
                        </span>
                    </template>

                    <template #avg_claim_amount="{ row }">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">
                            {{ formatAmount(row.avg_claim_amount) }}
                        </span>
                    </template>

                    <template #reason="{ row }">
                        <span class="text-xs text-slate-700 dark:text-slate-300">{{ row.reason || '—' }}</span>
                    </template>

                    <template #blacklisted_by_name="{ row }">
                        <span class="text-xs text-slate-700 dark:text-slate-300">{{ row.blacklisted_by_name || '—' }}</span>
                    </template>

                    <template #blacklisted_at="{ row }">
                        <span class="text-xs">{{ formatDate(row.blacklisted_at) }}</span>
                    </template>

                    <template #actions="{ row }">
                        <div class="flex items-center justify-center gap-2">
                            <AppButton
                                v-if="activeFilter !== 'blacklisted_vehicles'"
                                variant="outline"
                                color="green"
                                size="sm"
                                @click.stop="openClaimsPopup(row)"
                            >
                                Check Claims
                            </AppButton>

                            <AppButton
                                v-else
                                variant="outline"
                                color="red"
                                size="sm"
                                @click.stop="confirmRemoveVehicle(row)"
                            >
                                Remove / Unblacklist
                            </AppButton>
                        </div>
                    </template>
                </AppTable>
            </div>
        </AppCard>

        <AppTeleport v-model="showClaimsPopup" :title="detailsTitle" size="xl" @close="closeClaimsPopup">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Claims</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ selectedGroupSummary.claims }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Total Claimed</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatAmount(selectedGroupSummary.total) }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Latest Activity</div>
                        <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatDate(selectedGroupSummary.latest) }}</div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-gray-800 dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3">Claim No</th>
                                <th class="px-4 py-3">Policy No</th>
                                <th class="px-4 py-3">Insured</th>
                                <th class="px-4 py-3">Incident Date</th>
                                <th class="px-4 py-3">Claim Amount</th>
                                <th class="px-4 py-3">Place / Zone</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-900">
                            <tr v-for="claim in selectedGroupClaims" :key="claim.claim_id">
                                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ claim.claim_no }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ claim.policy_no || '—' }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ claim.insured_name || '—' }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ formatDate(claim.incident_date) }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ formatAmount(claim.estimated_loss) }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ claim.place_of_incident || '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <AppButton variant="outline" color="indigo" size="sm" @click="openClaimDetail(claim.claim_id)">
                                        View Details
                                    </AppButton>
                                </td>
                            </tr>
                            <tr v-if="!selectedGroupClaims.length">
                                <td class="px-4 py-6 text-center text-slate-500 dark:text-slate-400" colspan="7">No claims found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showAddVehicleModal" title="Add Vehicle to Blacklist" size="md" @close="closeAddVehicleModal">
            <form class="space-y-4" @submit.prevent="submitBlacklistedVehicle">
                <AppInput v-model="blacklistForm.vehicle_number" label="Vehicle Number" placeholder="Enter vehicle number" required />
                <AppInput
                    v-model="blacklistForm.reason"
                    label="Reason"
                    type="textarea"
                    :rows="4"
                    placeholder="Why is this vehicle blacklisted?"
                />

                <div v-if="formError" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ formError }}
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <AppButton variant="ghost" type="button" @click="closeAddVehicleModal">
                        Cancel
                    </AppButton>
                    <AppButton variant="success" type="submit" :loading="submittingVehicle">
                        Save Vehicle
                    </AppButton>
                </div>
            </form>
        </AppTeleport>

        <AppTeleport v-model="showRemoveModal" title="Remove Blacklisted Vehicle" size="md" @close="closeRemoveModal">
            <div class="space-y-4">
                <p class="text-sm text-slate-700 dark:text-slate-300">
                    Remove <span class="font-semibold">{{ selectedVehicle?.vehicle_number || 'this vehicle' }}</span> from the blacklist?
                </p>

                <div v-if="formError" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ formError }}
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <AppButton variant="ghost" type="button" @click="closeRemoveModal">
                        Cancel
                    </AppButton>
                    <AppButton variant="danger" type="button" :loading="submittingVehicle" @click="removeBlacklistedVehicle">
                        Remove
                    </AppButton>
                </div>
            </div>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, reactive, ref } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

const router = useRouter()

const loading = ref(false)
const error = ref('')
const rows = ref([])
const pagination = ref({ total: 0, current_page: 1, per_page: 10 })
const searchQuery = ref('')
const pageSize = ref(10)
const activeFilter = ref('investigator')
const sortField = ref('claim_count')
const sortDirection = ref('desc')

const showClaimsPopup = ref(false)
const detailsTitle = ref('')
const selectedGroupClaims = ref([])
const selectedGroupSummary = reactive({
    claims: 0,
    total: 0,
    latest: null,
})

const showAddVehicleModal = ref(false)
const showRemoveModal = ref(false)
const selectedVehicle = ref(null)
const submittingVehicle = ref(false)
const formError = ref('')
const blacklistForm = reactive({
    vehicle_number: '',
    reason: '',
})

const FILTER_CONFIG = {
    investigator: {
        title: 'Claims by Investigator',
        subtitle: 'Claims grouped by the investigator assigned to the claim',
        endpoint: '/api/fraud/claims-by-investigator',
        defaultSortField: 'claim_count',
        columns: [
            { key: 'investigator_name', label: 'Investigator', align: 'left', width: '260px' },
            { key: 'claim_count', label: 'Claim Count', align: 'center', width: '130px' },
            { key: 'total_claim_amount', label: 'Total Claimed', align: 'right', width: '150px' },
            { key: 'first_claim_at', label: 'First Claim', align: 'left', width: '140px' },
            { key: 'last_claim_at', label: 'Last Claim', align: 'left', width: '140px' },
            { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '160px' },
        ],
    },
    zones: {
        title: 'High Frequency Zones',
        subtitle: 'Incident locations that repeatedly appear in claims',
        endpoint: '/api/fraud/high-frequency-zones',
        defaultSortField: 'claim_count',
        columns: [
            { key: 'zone_name', label: 'Zone', align: 'left', width: '220px' },
            { key: 'claim_count', label: 'Claim Count', align: 'center', width: '130px' },
            { key: 'total_claim_amount', label: 'Total Claimed', align: 'right', width: '150px' },
            { key: 'first_incident_at', label: 'First Incident', align: 'left', width: '140px' },
            { key: 'last_incident_at', label: 'Last Incident', align: 'left', width: '140px' },
            { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '160px' },
        ],
    },
    repeat_offenders: {
        title: 'Repeat Offenders',
        subtitle: 'Insured parties with repeated claim activity',
        endpoint: '/api/fraud/repeat-offenders',
        defaultSortField: 'claim_count',
        columns: [
            { key: 'insured_name', label: 'Insured', align: 'left', width: '220px' },
            { key: 'claim_count', label: 'Claim Count', align: 'center', width: '130px' },
            { key: 'total_claim_amount', label: 'Total Claimed', align: 'right', width: '150px' },
            { key: 'first_claim_at', label: 'First Claim', align: 'left', width: '140px' },
            { key: 'last_claim_at', label: 'Last Claim', align: 'left', width: '140px' },
            { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '160px' },
        ],
    },
    duplicate_accidents: {
        title: 'Duplicate Accidents',
        subtitle: 'Same vehicle and incident date appearing multiple times',
        endpoint: '/api/fraud/duplicate-accidents',
        defaultSortField: 'claim_count',
        columns: [
            { key: 'vehicle_number', label: 'Vehicle Number', align: 'left', width: '180px' },
            { key: 'incident_date', label: 'Incident Date', align: 'left', width: '140px' },
            { key: 'claim_count', label: 'Claim Count', align: 'center', width: '130px' },
            { key: 'total_claim_amount', label: 'Total Claimed', align: 'right', width: '150px' },
            { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '160px' },
        ],
    },
    suspicious_claimants: {
        title: 'Suspicious Claimants',
        subtitle: 'Claimants whose repeated activity and losses look unusual',
        endpoint: '/api/fraud/suspicious-claimants',
        defaultSortField: 'total_claim_amount',
        columns: [
            { key: 'insured_name', label: 'Insured', align: 'left', width: '220px' },
            { key: 'phone', label: 'Phone', align: 'left', width: '140px' },
            { key: 'claim_count', label: 'Claim Count', align: 'center', width: '130px' },
            { key: 'total_claim_amount', label: 'Total Claimed', align: 'right', width: '150px' },
            { key: 'avg_claim_amount', label: 'Average Claim', align: 'right', width: '150px' },
            { key: 'last_claim_at', label: 'Last Claim', align: 'left', width: '140px' },
            { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '160px' },
        ],
    },
    blacklisted_vehicles: {
        title: 'Blacklisted Vehicles',
        subtitle: 'Manually managed blacklist for suspicious vehicle numbers',
        endpoint: '/api/fraud/blacklisted-vehicles',
        defaultSortField: 'blacklisted_at',
        columns: [
            { key: 'vehicle_number', label: 'Vehicle Number', align: 'left', width: '180px' },
            { key: 'reason', label: 'Reason', align: 'left', width: '300px' },
            { key: 'blacklisted_by_name', label: 'Blacklisted By', align: 'left', width: '180px' },
            { key: 'blacklisted_at', label: 'Blacklisted At', align: 'left', width: '160px' },
            { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '180px' },
        ],
    },
}

const filters = [
    { value: 'investigator', label: 'Claims by Investigator' },
    { value: 'zones', label: 'High Frequency Zones' },
    { value: 'repeat_offenders', label: 'Repeat Offenders' },
    { value: 'duplicate_accidents', label: 'Duplicate Accidents' },
    { value: 'suspicious_claimants', label: 'Suspicious Claimants' },
    { value: 'blacklisted_vehicles', label: 'Blacklisted Vehicles' },
]

const cardConfig = computed(() => FILTER_CONFIG[activeFilter.value])

const detailsTitleLookup = {
    investigator: (row) => `Claims by Investigator: ${row.investigator_name}`,
    zones: (row) => `High Frequency Zone: ${row.zone_name}`,
    repeat_offenders: (row) => `Repeat Offender: ${row.insured_name}`,
    duplicate_accidents: (row) => `Duplicate Accident: ${row.vehicle_number}`,
    suspicious_claimants: (row) => `Suspicious Claimant: ${row.insured_name}`,
}

const fetchData = async (page = 1) => {
    loading.value = true
    error.value = ''

    try {
        const { data } = await api.get(cardConfig.value.endpoint, {
            params: {
                page,
                per_page: pageSize.value,
                search: searchQuery.value || undefined,
                sort_by: sortField.value,
                sort_direction: sortDirection.value,
            },
        })

        rows.value = data.data || []
        pagination.value = {
            total: data.total || 0,
            current_page: data.current_page || 1,
            per_page: data.per_page || pageSize.value,
        }
    } catch (exception) {
        error.value = exception.response?.data?.message || 'Failed to load analytics data'
    } finally {
        loading.value = false
    }
}

const switchFilter = (filter) => {
    if (activeFilter.value === filter) return
    activeFilter.value = filter
    searchQuery.value = ''
    pageSize.value = 10
    sortField.value = FILTER_CONFIG[filter]?.defaultSortField || 'claim_count'
    sortDirection.value = 'desc'
    pagination.value = { total: 0, current_page: 1, per_page: 10 }
    fetchData(1)
}

const handlePageChange = ({ page, pageSize: nextPageSize }) => {
    if (nextPageSize && nextPageSize !== pageSize.value) {
        pageSize.value = nextPageSize
    }
    fetchData(page)
}

const handleSearch = (query) => {
    searchQuery.value = query || ''
    fetchData(1)
}

const handleSortChange = ({ sortBy, sortDirection: nextDirection }) => {
    sortField.value = sortBy || cardConfig.value.defaultSortField || 'claim_count'
    sortDirection.value = nextDirection || 'desc'
    fetchData(1)
}

const openClaimsPopup = (row) => {
    if (!row) return

    selectedGroupClaims.value = row.claims || []
    selectedGroupSummary.claims = row.claim_count || selectedGroupClaims.value.length || 0
    selectedGroupSummary.total = row.total_claim_amount || 0
    selectedGroupSummary.latest = row.last_claim_at || row.last_incident_at || row.blacklisted_at || null
    detailsTitle.value = detailsTitleLookup[activeFilter.value]?.(row) || 'Claim Details'
    showClaimsPopup.value = true
}

const closeClaimsPopup = () => {
    showClaimsPopup.value = false
    selectedGroupClaims.value = []
}

const openClaimDetail = (claimId) => {
    if (!claimId) {
        toast.error('Missing claim id')
        return
    }

    router.push({ name: 'CheckReport', params: { id: claimId } })
}

const openAddVehicleModal = () => {
    formError.value = ''
    blacklistForm.vehicle_number = ''
    blacklistForm.reason = ''
    showAddVehicleModal.value = true
}

const closeAddVehicleModal = () => {
    showAddVehicleModal.value = false
    formError.value = ''
}

const submitBlacklistedVehicle = async () => {
    if (submittingVehicle.value) return
    submittingVehicle.value = true
    formError.value = ''

    try {
        const payload = {
            vehicle_number: blacklistForm.vehicle_number,
            reason: blacklistForm.reason,
        }
        const { data } = await api.post('/api/fraud/blacklisted-vehicles', payload)
        if (data.success) {
            toast.success('Vehicle blacklisted successfully')
            closeAddVehicleModal()
            fetchData(pagination.value.current_page)
        } else {
            formError.value = data.message || 'Failed to blacklist vehicle'
        }
    } catch (exception) {
        formError.value = exception.response?.data?.message || 'Failed to blacklist vehicle'
    } finally {
        submittingVehicle.value = false
    }
}

const confirmRemoveVehicle = (vehicle) => {
    selectedVehicle.value = vehicle
    formError.value = ''
    showRemoveModal.value = true
}

const closeRemoveModal = () => {
    showRemoveModal.value = false
    selectedVehicle.value = null
    formError.value = ''
}

const removeBlacklistedVehicle = async () => {
    if (submittingVehicle.value || !selectedVehicle.value?.id) return
    submittingVehicle.value = true
    formError.value = ''

    try {
        const { data } = await api.delete(`/api/fraud/blacklisted-vehicles/${selectedVehicle.value.id}`)
        if (data.success) {
            toast.success('Vehicle removed from blacklist')
            closeRemoveModal()
            fetchData(pagination.value.current_page)
        } else {
            formError.value = data.message || 'Failed to remove vehicle'
        }
    } catch (exception) {
        formError.value = exception.response?.data?.message || 'Failed to remove vehicle'
    } finally {
        submittingVehicle.value = false
    }
}

const formatDate = (value) => {
    if (!value) return '—'
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? '—' : formatAdDate(date)
}

const formatAmount = (value) => {
    const amount = Number(value || 0)
    return new Intl.NumberFormat('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount)
}

useReloadOnReturn(() => fetchData(pagination.value.current_page))
onMounted(() => {
    fetchData(1)
})
</script>
