<template>
    <AppLayout>
        <AppCard :title="`Manufactured Year: ${year}`" :subtitle="`Detailed vehicle information for ${year}`" :buttons="true">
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
                    date-column-key="registered_date"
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
const year = ref(route.params.year || '')
const tableData = ref([])
const loading = ref(true)

const columns = [
    { key: 'id', label: 'ID', width: '80px' },
    { key: 'vehicle_number', label: 'Registration No', width: '150px' },
    { key: 'manufacturing_company', label: 'Company', width: '150px' },
    { key: 'make_model', label: 'Model', width: '150px' },
    { key: 'manufactured_year', label: 'Year', width: '100px' },
    { key: 'registered_date', label: 'Registration Date', width: '150px' },
    { key: 'chassis_no', label: 'Chassis No', width: '150px' },
    { key: 'engine_no', label: 'Engine No', width: '150px' },
]

const fetchVehicleDetails = async (filters = {}) => {
    try {
        loading.value = true
        const { from, to } = filters
        let url = `/api/dashboard/vehicles-by-year/${year.value}`
        
        if (from || to) {
            const params = new URLSearchParams()
            if (from) params.append('from', from)
            if (to) params.append('to', to)
            url += `?${params.toString()}`
        }
        
        const { data } = await api.get(url)
        tableData.value = data.vehicles || []
    } catch (error) {
        console.error('Error fetching vehicle details:', error)
        tableData.value = []
    } finally {
        loading.value = false
    }
}

const handleFilterChange = (filters) => {
    fetchVehicleDetails(filters)
}

const goBack = () => {
    router.back()
}

onMounted(() => {
    if (route.params.year) {
        year.value = route.params.year
        fetchVehicleDetails()
    }
})
</script>
