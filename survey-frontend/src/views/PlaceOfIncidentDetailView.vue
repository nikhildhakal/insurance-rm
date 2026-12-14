<template>
    <AppLayout>
        <AppCard :title="`Place of Incident: ${placeName}`" :subtitle="`Detailed case information for ${placeName}`" :buttons="true">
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
                    @filter-change="handleFilterChange"
                />
            </div>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'

const route = useRoute()
const router = useRouter()
const placeName = ref(decodeURIComponent(route.params.place || ''))
const tableData = ref([])
const loading = ref(true)

const columns = [
    { key: 'id', label: 'Customer Id', width: '100px' },
    { key: 'c_name', label: 'Customer Name', width: '200px' },
    { key: 'c_phone', label: 'Phone', width: '150px' },
    { key: 'policy_no', label: 'Policy No', width: '150px' },
    { key: 'claim_no', label: 'Claim No', width: '150px' },
    { key: 'surveyor', label: 'Surveyor', width: '150px' },
    { key: 'insurer', label: 'Insurer', width: '150px' },
    { key: 'damage', label: 'Damage', width: '200px' },
]

const fetchPlaceDetails = async (filters = {}) => {
    try {
        loading.value = true
        const { from, to } = filters
        let url = `/api/dashboard/place-of-incident-detail/${encodeURIComponent(placeName.value)}`
        
        if (from || to) {
            const params = new URLSearchParams()
            if (from) params.append('from', from)
            if (to) params.append('to', to)
            url += `?${params.toString()}`
        }
        
        const { data } = await api.get(url)
        tableData.value = data.clients || []
    } catch (error) {
        console.error('Error fetching place of incident details:', error)
        tableData.value = []
    } finally {
        loading.value = false
    }
}

const handleFilterChange = (filters) => {
    fetchPlaceDetails(filters)
}

const goBack = () => {
    router.back()
}

onMounted(() => {
    if (route.params.place) {
        placeName.value = decodeURIComponent(route.params.place)
        fetchPlaceDetails()
    }
})
</script>
