<template>
    <AppLayout>
        <AppCard :title="`Assignee: ${assigneeName}`" :subtitle="subtitle" :buttons="true">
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
                    date-column-key="activity_date"
                    :default-from="defaultFrom"
                    :default-to="defaultTo"
                    @filter-change="handleFilterChange"
                />
            </div>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { fetchAllAssigneeClaimDetails } from '@/services/dashboardTopLists'

const route = useRoute()
const router = useRouter()

const userId = ref(route.params.userId || '')
const assigneeName = ref('Loading...')
const assigneeRole = ref('')
const tableData = ref([])
const loading = ref(true)
const defaultFrom = ref(route.query.from || '')
const defaultTo = ref(route.query.to || '')

const columns = [
    { key: 'id', label: 'ID', width: '80px' },
    { key: 'claim_no', label: 'Claim No', width: '140px' },
    { key: 'client_name', label: 'Customer Name', width: '180px' },
    { key: 'insurer', label: 'Insurer', width: '160px' },
    { key: 'claim_type', label: 'Claim Type', width: '140px' },
    { key: 'activity_status', label: 'Status', width: '120px' },
    { key: 'activity_date', label: 'Activity Date', width: '150px' },
    { key: 'deputation_date', label: 'Deputation Date', width: '150px' },
    { key: 'estimated_loss', label: 'Estimated Loss', width: '140px' },
]

const subtitle = computed(() => {
    const role = assigneeRole.value ? `Role: ${assigneeRole.value}` : 'Claim activity detail'
    return `${role} - handled and ongoing claim details`
})

const fetchDetails = async (filters = {}) => {
    loading.value = true
    try {
        const payload = await fetchAllAssigneeClaimDetails(userId.value, filters)
        const user = payload?.user || {}
        assigneeName.value = user.name || 'Assignee'
        assigneeRole.value = user.role || ''
        tableData.value = payload?.claims || []
    } catch (error) {
        console.error('Error fetching assignee claim details:', error)
        assigneeName.value = 'Assignee'
        tableData.value = []
    } finally {
        loading.value = false
    }
}

const handleFilterChange = (filters) => {
    fetchDetails(filters)
}

const goBack = () => {
    router.back()
}

onMounted(() => {
    if (userId.value) {
        fetchDetails({ from: defaultFrom.value, to: defaultTo.value })
    }
})
</script>
