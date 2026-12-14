<template>
    <AppCard title="Branch Case Statistics" :no-pad-bottom="true" :show-date-filter="true" default-from="2024-12-02"
        default-to="2025-06-18">
        <div class="h-80">
            <Bar :data="data" :options="options" />
        </div>
    </AppCard>
</template>

<script setup>
import { computed, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { Bar } from 'vue-chartjs'
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
} from 'chart.js'
import AppCard from '../ui/AppCard.vue'
import { fetchBranchStatistics } from '@/services/dashboardTopLists'

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)

const router = useRouter()

const labels = ref([])
const handledValues = ref([])
const ongoingValues = ref([])
const assessedLossValues = ref([])
const loading = ref(true)

const data = computed(() => ({
    labels: labels.value,
    datasets: [
        {
            label: 'Completed/Settled',
            data: handledValues.value,
            backgroundColor: '#10b981',
            borderRadius: 8,
            yAxisID: 'y',
        },
        {
            label: 'Ongoing',
            data: ongoingValues.value,
            backgroundColor: '#3b82f6',
            borderRadius: 8,
            yAxisID: 'y',
        },
        {
            label: 'Assessed Loss',
            data: assessedLossValues.value,
            backgroundColor: '#f59e0b',
            borderRadius: 8,
            yAxisID: 'y1',
        },
    ],
}))

const fetchBranchData = async () => {
    try {
        const data = await fetchBranchStatistics()
        
        labels.value = data.map(item => item.branch || 'Unknown')
        handledValues.value = data.map(item => item.handled || 0)
        ongoingValues.value = data.map(item => item.ongoing || 0)
        assessedLossValues.value = data.map(item => item.assessed_loss || 0)
    } catch (error) {
        console.error('Error fetching branch statistics:', error)
    } finally {
        loading.value = false
    }
}

onMounted(() => {
    fetchBranchData()
})

const options = {
    responsive: true,
    maintainAspectRatio: false,
    layout: { padding: 0 },
    plugins: {
        legend: {
            display: true,
            position: 'top',
            labels: {
                color: '#64748b',
                font: { size: 12 },
                padding: 20,
            },
        },
        title: { display: false },
        tooltip: { enabled: true },
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: {
                color: '#64748b',
                font: { size: 12 },
                autoSkip: false,
                padding: 8,
                maxRotation: 45,
                minRotation: 45,
            },
            title: { display: false },
            // Group bars by branch with no gap between bars of same branch
            categoryPercentage: 0.8,
            barPercentage: 1.0,
        },
        y: {
            type: 'linear',
            display: true,
            position: 'left',
            beginAtZero: true,
            grid: { color: '#e5e7eb' },
            ticks: { color: '#94a3b8', font: { size: 12 } },
            title: {
                display: true,
                text: 'Number of Cases',
                color: '#64748b',
                font: { size: 12 },
            },
        },
        y1: {
            type: 'linear',
            display: true,
            position: 'right',
            beginAtZero: true,
            grid: { drawOnChartArea: false },
            ticks: { color: '#f59e0b', font: { size: 12 } },
            title: {
                display: true,
                text: 'Assessed Loss (NRS)',
                color: '#f59e0b',
                font: { size: 12 },
            },
        },
    },
    onClick: (event, elements) => {
        if (elements.length > 0) {
            const index = elements[0].index
            const branch = labels.value[index]
            router.push(`/report/branch/${encodeURIComponent(branch)}`)
        }
    },
}
</script>
