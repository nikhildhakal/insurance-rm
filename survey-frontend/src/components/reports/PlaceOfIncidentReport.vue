<template>
    <AppCard title="Place of Incident Report" :no-pad-bottom="true" :show-date-filter="true" default-from="2024-12-02"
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
import { fetchPlaceOfIncidentStatistics } from '@/services/dashboardTopLists'

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)

const router = useRouter()

const labels = ref([])
const values = ref([])
const loading = ref(true)

const data = computed(() => ({
    labels: labels.value,
    datasets: [{ data: values.value, backgroundColor: '#7f78ea', borderRadius: 8 }],
}))

const fetchPlaceData = async () => {
    try {
        const data = await fetchPlaceOfIncidentStatistics()
        
        labels.value = data.map(item => item.place_of_survey || 'Unknown')
        values.value = data.map(item => item.count || 0)
    } catch (error) {
        console.error('Error fetching place of incident statistics:', error)
    } finally {
        loading.value = false
    }
}

onMounted(() => {
    fetchPlaceData()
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
            },
            title: { display: false },
        },
        y: {
            beginAtZero: true,
            grid: { color: '#e5e7eb' },
            ticks: { color: '#94a3b8', font: { size: 12 } },
            title: {
                display: true,
                text: 'Number of Incidents',
                color: '#64748b',
                font: { size: 12 },
            },
        },
    },
    onClick: (event, elements) => {
        if (elements.length > 0) {
            const index = elements[0].index
            const place = labels.value[index]
            router.push(`/report/place-of-incident/${encodeURIComponent(place)}`)
        }
    },
}
</script>
