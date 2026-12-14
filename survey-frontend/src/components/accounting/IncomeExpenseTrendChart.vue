<template>
    <AppCard title="Income vs Expense" :subtitle="fiscalYearId ? periodLabel : 'Last 6 months'">
        <div class="min-h-[220px]">
            <Bar v-if="chartData.labels.length" :data="chartData" :options="chartOptions" class="max-h-80" />
            <p v-else class="text-sm text-gray-500 dark:text-gray-400 text-center py-8">No data for this period.</p>
        </div>
    </AppCard>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Bar } from 'vue-chartjs'
import { Chart, BarElement, CategoryScale, LinearScale, Tooltip, Legend } from 'chart.js'
import AppCard from '@/components/ui/AppCard.vue'
import api from '@/lib/axios'

Chart.register(BarElement, CategoryScale, LinearScale, Tooltip, Legend)

const raw = ref({ labels: [], income: [], expense: [] })

const chartData = computed(() => ({
    labels: raw.value.labels,
    datasets: [
        { label: 'Income', backgroundColor: '#10b981', data: raw.value.income, borderRadius: 6 },
        { label: 'Expense', backgroundColor: '#ef4444', data: raw.value.expense, borderRadius: 6 },
    ],
}))

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() } } },
    minBarLength: 1,
}

const props = defineProps({
    fiscalYearId: { type: String, default: '' },
    periodLabel: { type: String, default: '' },
})
const params = () => (props.fiscalYearId ? { fiscal_year_id: props.fiscalYearId } : {})

watch(() => props.fiscalYearId, async () => {
    const { data } = await api.get('/api/accounting/dashboard/income-expense-trend', { params: { months: 6, ...params() } })
    raw.value = data
}, { immediate: true })
</script>