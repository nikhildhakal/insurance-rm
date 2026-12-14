<template>
    <AppLayout>
        <AppCard :title="`Incident Type: ${reasonOfLoss || 'Loss Reason'}`" :subtitle="`Detailed case information for ${reasonOfLoss || 'selected loss reason'}`" :buttons="true">
            <template #buttons>
                <AppButton variant="primary" size="md" @click="goBack">
                    Back
                </AppButton>
            </template>
            <div class="p-2 md:p-2 space-y-2">
                <AppTable
                    :columns="columns"
                    :rows="tableData"
                    :loading="loading"
                    :show-search="true"
                    :show-date-filter="true"
                    :default-from="defaultFrom"
                    :default-to="defaultTo"
                    @filter-change="handleFilterChange"
                />
            </div>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'

const route = useRoute()
const router = useRouter()
const getRouteReason = () => decodeURIComponent(route.query.reason_of_loss || route.query.reasonOfLoss || route.params.reasonOfLoss || '')
const reasonOfLoss = ref(getRouteReason())
const tableData = ref([])
const loading = ref(true)
const defaultFrom = ref(route.query.from || '')
const defaultTo = ref(route.query.to || '')

const columns = [
    { key: 'id', label: 'Customer Id', width: '100px' },
    { key: 'claim_id', label: 'Claim Id', width: '100px' },
    { key: 'c_name', label: 'Customer Name', width: '200px' },
    { key: 'c_phone', label: 'Phone', width: '150px' },
    { key: 'policy_no', label: 'Policy No', width: '150px' },
    { key: 'claim_no', label: 'Claim No', width: '150px' },
    { key: 'surveyor', label: 'Surveyor', width: '150px' },
    { key: 'insurer', label: 'Insurer', width: '150px' },
    { key: 'damage', label: 'Damage', width: '200px' },
    { key: 'reason_of_loss', label: 'Reason of Loss', width: '180px' },
    { key: 'other_reason', label: 'Other Reason', width: '180px' },
    { key: 'claimed_amount', label: 'Claimed Amount', width: '150px', align: 'right' },
    { key: 'assessed_amount', label: 'Assessed Amount', width: '150px', align: 'right' },
    { key: 'status', label: 'Status', width: '150px' },
]

const fetchLossWiseDetails = async (filters = {}) => {
    try {
        loading.value = true
        const { from, to } = filters
        const params = {
            reason_of_loss: reasonOfLoss.value,
            from: from || undefined,
            to: to || undefined,
            branch_id: route.query.branch_id || undefined,
        }

        const { data } = await api.get('/api/dashboard/loss-wise-detail', { params })
        tableData.value = data.clients || []
    } catch (error) {
        console.error('Error fetching loss wise details:', error)
        tableData.value = []
    } finally {
        loading.value = false
    }
}

const handleFilterChange = (filters) => {
    fetchLossWiseDetails(filters)
}

const goBack = () => {
    router.back()
}

onMounted(() => {
    if (reasonOfLoss.value) {
        fetchLossWiseDetails({ from: defaultFrom.value, to: defaultTo.value })
    }
})

watch(() => route.fullPath, () => {
    reasonOfLoss.value = getRouteReason()
    defaultFrom.value = route.query.from || ''
    defaultTo.value = route.query.to || ''
    if (reasonOfLoss.value) {
        fetchLossWiseDetails({ from: defaultFrom.value, to: defaultTo.value })
    }
})
</script>
