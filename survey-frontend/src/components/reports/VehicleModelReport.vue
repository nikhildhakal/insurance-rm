<template>
    <AppCard title="Vehicle Model & Company Report" :no-pad-bottom="true" :show-date-filter="true" default-from="2024-12-02"
        default-to="2025-06-18">
        <div class="h-80">
            <Pie :data="data" :options="options" />
        </div>
    </AppCard>
</template>

<script setup>
import { computed, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { Pie } from 'vue-chartjs'
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    ArcElement,
    CategoryScale,
} from 'chart.js'
import AppCard from '../ui/AppCard.vue'
import api from '@/lib/axios'

ChartJS.register(Title, Tooltip, Legend, ArcElement, CategoryScale)

const router = useRouter()
const labels = ref([])
const values = ref([])
const loading = ref(true)

const colorPalette = [
    '#ef4444', '#f97316', '#eab308', '#22c55e', '#06b6d4', '#3b82f6', '#8b5cf6',
    '#ec4899', '#14b8a6', '#f59e0b', '#6366f1', '#84cc16', '#0ea5e9', '#d946ef'
]

const colors = computed(() => {
    return labels.value.map((_, index) => colorPalette[index % colorPalette.length])
})

const data = computed(() => ({
    labels: labels.value,
    datasets: [{ data: values.value, backgroundColor: colors.value, borderWidth: 2, borderColor: '#ffffff' }],
}))

const fetchVehicleStatistics = async () => {
    try {
        const { data } = await api.get('/api/dashboard/vehicle-statistics')
        const companies = data.companies || []
        
        labels.value = companies.map(item => item.manufacturing_company || 'Unknown')
        values.value = companies.map(item => item.count || 0)
    } catch (error) {
        console.error('Error fetching vehicle statistics:', error)
    } finally {
        loading.value = false
    }
}

onMounted(() => {
    fetchVehicleStatistics()
})

const options = {
    responsive: true,
    maintainAspectRatio: false,
    layout: { padding: 20 },
    plugins: {
        legend: {
            display: true,
            position: 'bottom',
            labels: {
                color: '#64748b',
                font: { size: 12 },
                padding: 15,
                usePointStyle: true,
                pointStyle: 'circle',
            },
        },
        title: { display: false },
        tooltip: { enabled: true },
    },
    onClick: (event, elements) => {
        if (elements.length > 0) {
            const index = elements[0].index
            const company = labels.value[index]
            router.push(`/report/vehicle-model/${encodeURIComponent(company)}`)
        }
    },
}
</script>
