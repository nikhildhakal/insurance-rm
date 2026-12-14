<template>
    <AppCard title="Balance Sheet Snapshot" :subtitle="`As of ${asOfLabel}`">
        <div class="flex flex-wrap items-start justify-between gap-4 mb-4">
            <div class="flex flex-wrap gap-6 text-sm">
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Assets</span>
                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ formatCurrency(totals.assets) }}</p>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Liabilities</span>
                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ formatCurrency(totals.liabilities) }}</p>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Equity</span>
                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ formatCurrency(totals.equity) }}</p>
                </div>
            </div>

            <div v-if="Math.abs(totals.balance_check) > 0.01"
                class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                <AlertTriangle class="w-3.5 h-3.5" />
                Off by {{ formatCurrency(totals.balance_check) }}
            </div>
            <div v-else
                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                <CheckCircle class="w-3.5 h-3.5" />
                Balanced
            </div>
        </div>

        <Bar v-if="chartData.labels.length" :data="chartData" :options="chartOptions" class="max-h-72" />
        <p v-else class="text-sm text-gray-500 dark:text-gray-400 text-center py-8">No balance data available.</p>
    </AppCard>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, watch } from 'vue'
import { Bar } from 'vue-chartjs'
import { Chart, BarElement, CategoryScale, LinearScale, Tooltip, Legend } from 'chart.js'
import { AlertTriangle, CheckCircle } from 'lucide-vue-next'
import AppCard from '@/components/ui/AppCard.vue'
import api from '@/lib/axios'

Chart.register(BarElement, CategoryScale, LinearScale, Tooltip, Legend)

const asOfLabel = ref('')
const totals = ref({ assets: 0, liabilities: 0, equity: 0, balance_check: 0 })
const breakdown = ref({ assets: [], liabilities: [], equity: [] })

const palette = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#a855f7', '#14b8a6', '#f97316']

const chartData = computed(() => {
    const typeKeys = ['assets', 'liabilities', 'equity']
    const labels = ['Assets', 'Liabilities', 'Equity']

    const allSubTypes = new Map()
    typeKeys.forEach(key => {
        breakdown.value[key].forEach(item => {
            if (!allSubTypes.has(item.label)) {
                allSubTypes.set(item.label, palette[allSubTypes.size % palette.length])
            }
        })
    })

    const datasets = Array.from(allSubTypes.entries()).map(([label, color]) => ({
        label,
        backgroundColor: color,
        data: typeKeys.map(key => breakdown.value[key].find(item => item.label === label)?.value ?? 0),
    }))

    return { labels, datasets }
})

const chartOptions = {
    indexAxis: 'y',
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { position: 'bottom' },
        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${formatCurrency(ctx.raw)}` } },
    },
    scales: {
        x: { stacked: true, ticks: { callback: v => v.toLocaleString() } },
        y: { stacked: true },
    },
}

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'NPR', maximumFractionDigits: 0 }).format(value || 0)

const props = defineProps({
    fiscalYearId: { type: String, default: '' },
    periodLabel: { type: String, default: '' },
})
const params = () => (props.fiscalYearId ? { fiscal_year_id: props.fiscalYearId } : {})

watch(() => props.fiscalYearId, async () => {
    const { data } = await api.get('/api/accounting/dashboard/balance-sheet-snapshot', { params: params() })
    totals.value = data.totals
    breakdown.value = data.breakdown
    asOfLabel.value = formatAdDate(data.as_of)
}, { immediate: true })
</script>