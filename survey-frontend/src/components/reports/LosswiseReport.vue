<template>
    <AppCard title="Incident Wise Report" :no-pad-bottom="true" :show-date-filter="true" default-from="2024-12-02"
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
import api from '@/lib/axios'

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)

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
    datasets: [{ data: values.value, backgroundColor: colors.value, borderRadius: 8 }],
}))

const fetchLossWiseStatistics = async () => {
    try {
        const { data } = await api.get('/api/dashboard/loss-wise-statistics')
        const lossStats = data.data || []
        
        labels.value = lossStats.map(item => item.reason_of_loss || 'Unknown')
        values.value = lossStats.map(item => item.count || 0)
    } catch (error) {
        console.error('Error fetching loss wise statistics:', error)
    } finally {
        loading.value = false
    }
}

onMounted(() => {
    fetchLossWiseStatistics()
})

const options = {
    responsive: true,
    maintainAspectRatio: false,
    layout: { padding: 0 },
    plugins: {
        legend: { display: false },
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
                callback: function (value) {
                    const label = this.getLabelForValue(value)
                    const parts = label.split(' ')
                    return parts.length > 1 ? [parts[0], parts.slice(1).join(' ')] : label
                },
            },
            title: { display: false },
        },
        y: {
            beginAtZero: true,
            grid: { color: '#e5e7eb' },
            ticks: { color: '#94a3b8', font: { size: 12 } },
        },
    },
    onClick: (event, elements) => {
        if (elements.length > 0) {
            const index = elements[0].index
            const reasonOfLoss = labels.value[index]
            router.push(`/report/loss-wise/${encodeURIComponent(reasonOfLoss)}`)
        }
    },
}
</script>
