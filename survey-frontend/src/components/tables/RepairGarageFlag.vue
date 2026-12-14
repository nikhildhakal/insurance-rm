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

                    <template #garage_name="{ row }">
                        <span class="text-xs">{{ row.garage_name || '—' }}</span>
                    </template>

                    <template #flag_type="{ row }">
                        <span :class="flagTypeBadgeClass(row.flag_type)">
                            {{ row.flag_type_label || formatFlagType(row.flag_type) }}
                        </span>
                    </template>

                    <template #flag_reason="{ row }">
                        <span v-if="activeFilter === 'ratings'" :class="getRiskBadgeClass(row.flag_reason)">
                            {{ row.flag_reason }}
                        </span>
                        <span v-else class="text-xs text-slate-700 dark:text-slate-300">{{ row.flag_reason }}</span>
                    </template>

                    <template #avg_rating="{ row }">
                        <span class="font-semibold text-slate-900 dark:text-white">{{ row.avg_rating }} / 100</span>
                    </template>

                    <template #occurrence_count="{ row }">
                        <span v-if="activeFilter === 'ratings'" class="text-xs">
                            {{ row.occurrence_count }} ratings
                        </span>
                        <span v-else class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">
                            {{ row.occurrence_count }} reports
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
const activeFilter = ref('garage')
const sortField = ref('occurrence_count')
const sortDirection = ref('desc')

const showForwardPopup = ref(false)
const forwardFormRef = ref(null)
const selectedClaimId = ref(null)
const forwardSaving = ref(false)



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

const FILTER_CONFIG = {
    garage: {
        title: 'Garage Repetition Flags',
        subtitle: 'Same garage appears in multiple accident reports',
        flagType: 'garage',
        columns: [
            { key: 'claim_id', label: 'Claim ID', align: 'left', width: '140px' },
            { key: 'policy_no', label: 'Policy No', align: 'left', width: '140px' },
            { key: 'garage_name', label: 'Garage Name', align: 'left', width: '220px' },
            { key: 'flag_type', label: 'Flag Type', align: 'center', width: '140px' },
            { key: 'flag_reason', label: 'Flag Reason', align: 'left', width: '320px' },
            { key: 'occurrence_count', label: 'Occurrence Count', align: 'center', width: '150px' },
            { key: 'accident_date', label: 'Accident Date', align: 'left', width: '140px' },
        ],
    },
    ratings: {
        title: 'Workshop Ratings',
        subtitle: 'Average workshop fairness ratings from surveyor feedback',
        flagType: 'ratings',
        columns: [
            { key: 'garage_name', label: 'Workshop Name', align: 'left', width: '250px' },
            { key: 'avg_rating', label: 'Average Rating', align: 'center', width: '150px' },
            { key: 'flag_reason', label: 'Risk/Status Level', align: 'center', width: '180px' },
            { key: 'occurrence_count', label: 'No. of Ratings', align: 'center', width: '150px' },
        ],
    },
}

const filters = [
    { value: 'garage', label: 'Garage' },
    { value: 'ratings', label: 'Ratings' },
]

const cardConfig = computed(() => FILTER_CONFIG[activeFilter.value])

const fetchData = async (page = 1) => {
    loading.value = true
    error.value = ''

    try {
        const { data } = await api.get('/api/fraud/accident-level', {
            params: {
                page,
                per_page: pageSize.value,
                search: searchQuery.value || undefined,
                flag_type: cardConfig.value.flagType || undefined,
                sort_by: sortField.value,
                sort_direction: sortDirection.value,
            },
        })

        rows.value = data.data
        pagination.value = {
            total: data.total,
            current_page: data.current_page,
            per_page: data.per_page,
        }
    } catch (exception) {
        error.value = exception.response?.data?.message || 'Failed to load repair garage fraud data'
    } finally {
        loading.value = false
    }
}

const switchFilter = (filter) => {
    if (activeFilter.value === filter) return
    activeFilter.value = filter
    searchQuery.value = ''
    pageSize.value = 10
    sortField.value = 'occurrence_count'
    sortDirection.value = 'desc'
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
    searchQuery.value = query || ''
    fetchData(1)
}

const handleSortChange = ({ sortBy, sortDirection: nextDirection }) => {
    sortField.value = sortBy || 'occurrence_count'
    sortDirection.value = nextDirection || 'desc'
    fetchData(1)
}

const formatDate = (value) => (value ? formatAdDate(value) : '—')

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
        garage: 'bg-amber-100 text-amber-700',
        driver: 'bg-indigo-100 text-indigo-700',
        license: 'bg-emerald-100 text-emerald-700',
    }

    return `${base} ${classes[value] || 'bg-slate-100 text-slate-700'}`
}

const getRiskBadgeClass = (riskLevel) => {
    const base = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold'
    const classes = {
        'High Risk': 'bg-red-100 text-red-700',
        'Moderate': 'bg-amber-100 text-amber-700',
        'Normal': 'bg-blue-100 text-blue-700',
        'Excellent': 'bg-green-100 text-green-700',
    }

    return `${base} ${classes[riskLevel] || 'bg-slate-100 text-slate-700'}`
}

useReloadOnReturn(() => fetchData(pagination.value.current_page))
onMounted(() => fetchData())
</script>
