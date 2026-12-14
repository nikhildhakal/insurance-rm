<template>
    <AppCard header="none">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Chart of Accounts Breakdown</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ activeType === 'expenses' ? 'Expense' : 'Income' }} by sub-type · {{ periodLabel || 'this month' }}
                </p>
            </div>

            <div class="flex rounded-lg bg-gray-100 p-1 dark:bg-gray-900 text-xs font-medium">
                <button type="button"
                    class="px-3 py-1.5 rounded-md transition"
                    :class="activeType === 'expenses' ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300' : 'text-gray-500'"
                    @click="setType('expenses')">
                    Expenses
                </button>
                <button type="button"
                    class="px-3 py-1.5 rounded-md transition"
                    :class="activeType === 'income' ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300' : 'text-gray-500'"
                    @click="setType('income')">
                    Income
                </button>
            </div>
        </div>

        <div v-if="items.length" class="flex flex-col sm:flex-row items-center gap-6">
            <div class="w-48 h-48 flex-shrink-0">
                <Doughnut :data="chartData" :options="chartOptions" />
            </div>

            <div class="flex-1 w-full space-y-2">
                <div v-for="(item, i) in items" :key="item.label" class="flex items-center justify-between gap-3 text-sm">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" :style="{ backgroundColor: palette[i % palette.length] }" />
                        <span class="truncate text-gray-700 dark:text-gray-300">{{ item.label }}</span>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="font-medium text-gray-900 dark:text-gray-100">{{ formatCurrency(item.value) }}</span>
                        <span class="text-gray-400 text-xs w-10 text-right">{{ pct(item.value) }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <p v-else class="text-sm text-gray-500 dark:text-gray-400 text-center py-8">
            No {{ activeType }} recorded for this period.
        </p>
    </AppCard>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Doughnut } from 'vue-chartjs'
import { Chart, ArcElement, Tooltip, Legend } from 'chart.js'
import AppCard from '@/components/ui/AppCard.vue'
import api from '@/lib/axios'

Chart.register(ArcElement, Tooltip, Legend)

const props = defineProps({
    fiscalYearId: { type: String, default: '' },
    periodLabel: { type: String, default: '' },
})
const params = () => (props.fiscalYearId ? { fiscal_year_id: props.fiscalYearId } : {})

const activeType = ref('expenses')
const items = ref([])
const total = ref(0)

const palette = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#a855f7', '#14b8a6', '#94a3b8']

const chartData = computed(() => ({
    labels: items.value.map(i => i.label),
    datasets: [{
        data: items.value.map(i => i.value),
        backgroundColor: items.value.map((_, i) => palette[i % palette.length]),
        borderWidth: 0,
    }],
}))

const chartOptions = {
    responsive: true,
    maintainAspectRatio: true,
    cutout: '70%',
    plugins: {
        legend: { display: false }, // custom legend list below handles this instead
        tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${formatCurrency(ctx.raw)}` } },
    },
}

const pct = (value) => total.value > 0 ? Math.round((value / total.value) * 100) : 0

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'NPR', maximumFractionDigits: 0 }).format(value || 0)

const loadBreakdown = async (type = activeType.value, range = 'this_month') => {
    const { data } = await api.get('/api/accounting/dashboard/chart-of-accounts-breakdown', {
        params: { type, range, ...params() },
    })
    items.value = data.items
    total.value = data.total
}

const setType = async (type) => {
    activeType.value = type
    await loadBreakdown(type)
}

watch(() => props.fiscalYearId, () => loadBreakdown(), { immediate: true })

defineExpose({ loadBreakdown })
</script>