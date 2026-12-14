<template>
    <AppLayout>
        <AppCard :title="cardConfig.title" :subtitle="cardConfig.subtitle" :buttons="true">
            <template #buttons>
                <AppButton v-for="filter in filters" :key="filter.value"
                    :variant="activeFilter === filter.value ? 'primary' : 'outline'"
                    :color="activeFilter === filter.value ? undefined : 'indigo'" size="sm"
                    @click="switchFilter(filter.value)">
                    {{ filter.label }}
                </AppButton>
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
                    <template #claim_id="{ row }">
                        <span class="font-mono text-xs">{{ row.claim_id }}</span>
                    </template>

                    <template #policy_no="{ row }">
                        <span class="font-mono text-xs">{{ row.policy_no || '—' }}</span>
                    </template>

                    <template #vehicle_number="{ row }">
                        <span class="font-mono text-xs">{{ row.vehicle_number || '—' }}</span>
                    </template>

                    <template #chassis_no="{ row }">
                        <span class="font-mono text-xs">{{ row.chassis_no || '—' }}</span>
                    </template>

                    <template #engine_no="{ row }">
                        <span class="font-mono text-xs">{{ row.engine_no || '—' }}</span>
                    </template>

                    <template #quotation_amount="{ row }">
                        <span class="font-mono text-xs">{{ formatAmount(row.quotation_amount) }}</span>
                    </template>

                    <template #assessed_amount="{ row }">
                        <span class="font-mono text-xs">{{ formatAmount(row.assessed_amount) }}</span>
                    </template>

                    <template #difference_amount="{ row }">
                        <span class="font-mono text-xs font-semibold text-rose-600 dark:text-rose-400">
                            {{ formatAmount(row.difference_amount) }}
                        </span>
                    </template>

                    <template #difference_percent="{ row }">
                        <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">
                            {{ formatPercent(row.difference_percent) }}
                        </span>
                    </template>

                    <template #flag_type="{ row }">
                        <span :class="flagTypeBadgeClass(row.flag_type)">
                            {{ row.flag_type_label || formatFlagType(row.flag_type) }}
                        </span>
                    </template>

                    <template #flag_reason="{ row }">
                        <span class="text-xs text-slate-700 dark:text-slate-300">{{ row.flag_reason }}</span>
                    </template>

                    <template #occurrence_count="{ row }">
                        <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">
                            {{ row.occurrence_count }} records
                        </span>
                    </template>

                    <template #accident_date="{ row }">
                        <span class="text-xs">{{ formatDate(row.accident_date) }}</span>
                    </template>
                </AppTable>
            </div>
        </AppCard>

        <AppTeleport v-model="showForwardPopup" title="Assign Report" size="md" @close="closeForwardPopup">
            <Forward ref="forwardFormRef" :claimId="selectedClaimId" :loading="forwardSaving"
                @submit="submitForwardForm" @cancel="closeForwardPopup" />
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, ref } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import Forward from '@/components/forms/Forward.vue'
import api from '@/lib/axios'

const loading = ref(false)
const error = ref('')
const rows = ref([])
const pagination = ref({ total: 0, current_page: 1, per_page: 10 })
const searchQuery = ref('')
const pageSize = ref(10)
const activeFilter = ref('all')
const sortField = ref('occurrence_count')
const sortDirection = ref('desc')
const showForwardPopup = ref(false)
const forwardFormRef = ref(null)
const selectedClaimId = ref(null)
const forwardSaving = ref(false)

const amountFormatter = new Intl.NumberFormat('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
})

// ==================== ERROR HANDLING UTILITY ====================
const getErrorMessage = (err, fallback = 'An unexpected error occurred') => {
    if (!err) return fallback

    // Axios error with response
    if (err.response?.data) {
        const data = err.response.data
        return data.message || data.error || JSON.stringify(data) || fallback
    }

    // Network error (request made but no response)
    if (err.request) {
        return 'Network error. Please check your internet connection and try again.'
    }

    // Standard JavaScript error
    return err.message || fallback
}

// ==================== FILTER CONFIG ====================
const FILTER_CONFIG = {
    all: {
        title: 'Document-Level Fraud Flags',
        subtitle: 'Repeated chassis and engine patterns across policies',
        flagType: null,
        defaultSortField: 'occurrence_count',
        defaultSortDirection: 'desc',
        columns: [
            { key: 'claim_id', label: 'Claim ID', align: 'left', width: '120px' },
            { key: 'policy_no', label: 'Policy No', align: 'left', width: '140px' },
            { key: 'vehicle_number', label: 'Vehicle No', align: 'left', width: '150px' },
            { key: 'chassis_no', label: 'Chassis No', align: 'left', width: '180px' },
            { key: 'engine_no', label: 'Engine No', align: 'left', width: '180px' },
            { key: 'flag_type', label: 'Flag Type', align: 'center', width: '140px' },
            { key: 'flag_reason', label: 'Flag Reason', align: 'left', width: '320px' },
            { key: 'occurrence_count', label: 'Occurrence Count', align: 'center', width: '150px' },
            { key: 'accident_date', label: 'Accident Date', align: 'left', width: '140px' },
        ],
    },
    chassis: {
        title: 'Chassis Repetition Flags',
        subtitle: 'Same chassis number appears in multiple policies',
        flagType: 'chassis',
        defaultSortField: 'occurrence_count',
        defaultSortDirection: 'desc',
        columns: [
            { key: 'claim_id', label: 'Claim ID', align: 'left', width: '120px' },
            { key: 'policy_no', label: 'Policy No', align: 'left', width: '140px' },
            { key: 'vehicle_number', label: 'Vehicle No', align: 'left', width: '150px' },
            { key: 'chassis_no', label: 'Chassis No', align: 'left', width: '180px' },
            { key: 'engine_no', label: 'Engine No', align: 'left', width: '180px' },
            { key: 'flag_type', label: 'Flag Type', align: 'center', width: '140px' },
            { key: 'flag_reason', label: 'Flag Reason', align: 'left', width: '320px' },
            { key: 'occurrence_count', label: 'Occurrence Count', align: 'center', width: '150px' },
            { key: 'accident_date', label: 'Accident Date', align: 'left', width: '140px' },
        ],
    },
    engine: {
        title: 'Engine Repetition Flags',
        subtitle: 'Same engine number appears in multiple policies',
        flagType: 'engine',
        defaultSortField: 'occurrence_count',
        defaultSortDirection: 'desc',
        columns: [
            { key: 'claim_id', label: 'Claim ID', align: 'left', width: '120px' },
            { key: 'policy_no', label: 'Policy No', align: 'left', width: '140px' },
            { key: 'vehicle_number', label: 'Vehicle No', align: 'left', width: '150px' },
            { key: 'chassis_no', label: 'Chassis No', align: 'left', width: '180px' },
            { key: 'engine_no', label: 'Engine No', align: 'left', width: '180px' },
            { key: 'flag_type', label: 'Flag Type', align: 'center', width: '140px' },
            { key: 'flag_reason', label: 'Flag Reason', align: 'left', width: '320px' },
            { key: 'occurrence_count', label: 'Occurrence Count', align: 'center', width: '150px' },
            { key: 'accident_date', label: 'Accident Date', align: 'left', width: '140px' },
        ],
    },
    quotation_gap: {
        title: 'Quotation Gap Flags',
        subtitle: 'Claims where quotation and assessed amounts differ significantly',
        flagType: 'quotation_gap',
        defaultSortField: 'difference_amount',
        defaultSortDirection: 'desc',
        columns: [
            { key: 'claim_id', label: 'Claim ID', align: 'left', width: '120px' },
            { key: 'policy_no', label: 'Policy No', align: 'left', width: '140px' },
            { key: 'vehicle_number', label: 'Vehicle No', align: 'left', width: '150px' },
            { key: 'quotation_amount', label: 'Initial Quotation', align: 'right', width: '150px' },
            { key: 'assessed_amount', label: 'Final Quotation', align: 'right', width: '150px' },
            { key: 'difference_amount', label: 'Difference', align: 'right', width: '150px' },
            { key: 'difference_percent', label: 'Difference %', align: 'center', width: '130px' },
            { key: 'flag_type', label: 'Flag Type', align: 'center', width: '150px' },
            { key: 'flag_reason', label: 'Flag Reason', align: 'left', width: '320px' },
            { key: 'accident_date', label: 'Accident Date', align: 'left', width: '140px' },
        ],
    },
}

const filters = [
    { value: 'all', label: 'All' },
    { value: 'chassis', label: 'Chassis' },
    { value: 'engine', label: 'Engine' },
    { value: 'quotation_gap', label: 'Quotation Gap' },
]

const cardConfig = computed(() => FILTER_CONFIG[activeFilter.value])

// ==================== DATA FETCHING ====================
const fetchData = async (page = 1) => {
    loading.value = true
    error.value = ''

    try {
        const { data } = await api.get('/api/fraud/document-level', {
            params: {
                page,
                per_page: pageSize.value,
                search: searchQuery.value || undefined,
                flag_type: cardConfig.value.flagType || undefined,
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
        console.error('Failed to fetch document-level fraud data:', exception)
        error.value = getErrorMessage(exception, 'Failed to load document-level fraud data')
        rows.value = []
        pagination.value.total = 0
    } finally {
        loading.value = false
    }
}

// ==================== HANDLERS ====================
const switchFilter = (filter) => {
    if (activeFilter.value === filter) return
    activeFilter.value = filter
    searchQuery.value = ''
    pageSize.value = 10
    sortField.value = FILTER_CONFIG[filter]?.defaultSortField || 'occurrence_count'
    sortDirection.value = FILTER_CONFIG[filter]?.defaultSortDirection || 'desc'
    pagination.value = { total: 0, current_page: 1, per_page: 10 }
    fetchData(1)
}

const handlePageChange = ({ page, pageSize: next }) => {
    if (next && next !== pageSize.value) {
        pageSize.value = next
    }
    fetchData(page)
}

const handleSearch = (query) => {
    searchQuery.value = query?.trim() || ''
    fetchData(1)
}

const handleSortChange = ({ sortBy, sortDirection: nextDirection }) => {
    sortField.value = sortBy || 'occurrence_count'
    sortDirection.value = nextDirection || 'desc'
    fetchData(1)
}

// ==================== FORMATTERS ====================
const formatDate = (value) => (value ? formatAdDate(value) : '—')

const formatAmount = (value) => {
    if (value === null || value === undefined || value === '') {
        return '—'
    }
    const number = Number(value)
    if (Number.isNaN(number)) {
        return '—'
    }
    return amountFormatter.format(number)
}

const formatPercent = (value) => {
    if (value === null || value === undefined || value === '') {
        return '—'
    }
    const number = Number(value)
    if (Number.isNaN(number)) {
        return '—'
    }
    return `${amountFormatter.format(number)}%`
}

const formatFlagType = (value) => {
    if (!value) return '—'
    return String(value)
        .split('_')
        .map(part => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ')
}

const flagTypeBadgeClass = (value) => {
    const base = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold'
    const classes = {
        chassis: 'bg-amber-100 text-amber-700',
        engine: 'bg-indigo-100 text-indigo-700',
        quotation_gap: 'bg-rose-100 text-rose-700',
        photo_reuse: 'bg-emerald-100 text-emerald-700',
    }
    return `${base} ${classes[value] || 'bg-slate-100 text-slate-700'}`
}

// ==================== FORWARD POPUP ====================
const closeForwardPopup = () => {
    showForwardPopup.value = false
    forwardFormRef.value?.resetForm?.()
}

const submitForwardForm = async (forwardData) => {
    if (forwardSaving.value) return
    forwardSaving.value = true
    error.value = ''

    try {
        const { data } = await api.post(`/api/claims/${selectedClaimId.value}/forward`, forwardData)

        if (data?.success) {
            toast.success('Report forwarded successfully')
            closeForwardPopup()
            fetchData(pagination.value.current_page)
        } else {
            const msg = data?.message || 'Failed to forward report'
            toast.error(msg)
            forwardFormRef.value?.setSubmitError?.(msg)
        }
    } catch (exception) {
        console.error('Forward submission failed:', exception)
        const errorMsg = getErrorMessage(exception, 'Failed to forward report')
        toast.error(errorMsg)
        forwardFormRef.value?.setSubmitError?.(errorMsg)
    } finally {
        forwardSaving.value = false
    }
}

useReloadOnReturn(() => fetchData(pagination.value.current_page))
onMounted(() => fetchData())
</script>