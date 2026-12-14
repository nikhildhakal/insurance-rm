<template>
    <AppCard title="Loss Reasons and Settlement">
        <div class="space-y-5">
            <!-- Compact Filters - Responsive wrapping -->
            <div class="flex flex-wrap items-center gap-1.5 pb-1">
                <!-- Branch -->
                <div class="relative">
                    <select v-model="filters.branchId"
                        class="w-32 px-1.5 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="">All</option>
                        <option v-for="branch in branchOptions" :key="branch.id" :value="branch.id">
                            {{ branch.name }}
                        </option>
                    </select>
                </div>

                <!-- From Date - Month Only -->
                <div
                    class="flex items-center gap-1 bg-gray-50 dark:bg-gray-800 px-2 py-0.5 rounded-lg border border-gray-300 dark:border-gray-600">
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">From</span>
                    <input type="month" v-model="filters.fromMonth"
                        class="w-24 px-0.5 py-1 text-xs bg-transparent text-gray-900 dark:text-gray-100 focus:outline-none" />
                </div>

                <!-- To Date - Month Only -->
                <div
                    class="flex items-center gap-1 bg-gray-50 dark:bg-gray-800 px-2 py-0.5 rounded-lg border border-gray-300 dark:border-gray-600">
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">To</span>
                    <input type="month" v-model="filters.toMonth"
                        class="w-24 px-0.5 py-1 text-xs bg-transparent text-gray-900 dark:text-gray-100 focus:outline-none" />
                </div>

                <!-- Chart/Table Toggle -->
                <div class="flex gap-1 ml-auto">
                    <button @click="viewMode = 'chart'"
                        :class="['flex items-center gap-1 px-2 py-1.5 rounded-lg text-xs font-medium transition-all',
                            viewMode === 'chart'
                                ? 'bg-blue-500 text-white shadow-sm'
                                : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600']">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                        Chart
                    </button>
                    <button @click="viewMode = 'table'"
                        :class="['flex items-center gap-1 px-2 py-1.5 rounded-lg text-xs font-medium transition-all',
                            viewMode === 'table'
                                ? 'bg-blue-500 text-white shadow-sm'
                                : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600']">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        Table
                    </button>
                </div>
            </div>

            <!-- Chart View - Multi Series Line Chart -->
            <div v-if="loading" class="py-16 text-center text-sm text-gray-500 dark:text-gray-400">
                Loading loss settlement data...
            </div>

            <div v-else-if="error" class="py-16 text-center text-sm text-red-500">
                {{ error }}
            </div>

            <div v-else-if="viewMode === 'chart'" class="mt-4">
                <div class="relative overflow-x-auto">
                    <!-- Y-axis labels -->
                    <div class="absolute left-0 top-0 h-64 sm:h-72 flex flex-col justify-between text-right pr-2">
                        <span v-for="label in yAxisLabels" :key="label"
                            class="text-[10px] text-gray-500 dark:text-gray-400 font-medium">
                            {{ label }}
                        </span>
                    </div>

                    <!-- Chart Container -->
                    <div class="ml-8 sm:ml-10 border-l border-b border-gray-200 dark:border-gray-700 min-w-[520px] sm:min-w-0">
                        <div class="relative h-64 sm:h-72 w-full">
                            <!-- Grid Lines -->
                            <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                                <div v-for="i in 4" :key="i" class="border-t border-gray-100 dark:border-gray-800">
                                </div>
                            </div>

                            <!-- SVG Chart -->
                            <svg class="w-full h-full" viewBox="0 0 900 280" preserveAspectRatio="none">
                                <!-- Lines for each loss reason -->
                                <polyline v-for="series in lineSeries" :key="series.reason" :points="series.points"
                                    :stroke="series.color" :stroke-width="2" fill="none" stroke-linecap="round"
                                    stroke-linejoin="round" class="transition-all duration-300" opacity="0.8" />

                                <!-- Data Points -->
                                <g v-for="series in lineSeries" :key="`points-${series.reason}`">
                                    <circle v-for="(point, idx) in series.pointsArray" :key="idx" :cx="point.x"
                                        :cy="point.y" :r="3" :fill="series.color" stroke="white" stroke-width="1.5"
                                        class="cursor-pointer transition-all duration-200 hover:r-5"
                                        @mouseenter="showTooltip($event, series.reason, months[idx], point.value)"
                                        @mouseleave="hideTooltip"
                                        @click="navigateToDetail(series.reason, months[idx], months[idx])" />
                                </g>
                            </svg>

                            <!-- X-axis labels - Month Only -->
                            <div class="flex justify-around pt-2 text-[10px] text-gray-500 dark:text-gray-400">
                                <span v-for="month in monthLabels" :key="month"
                                    class="text-center w-16 truncate font-medium">
                                    {{ month }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Custom Tooltip -->
                    <div v-if="tooltip.visible"
                        class="fixed z-50 bg-gray-900 dark:bg-gray-950 text-white rounded-lg shadow-xl px-3 py-2 text-xs pointer-events-none"
                        :style="{ top: tooltip.y + 'px', left: tooltip.x + 'px', transform: 'translate(-50%, -120%)' }">
                        <div class="font-semibold text-sm mb-1">{{ tooltip.reason }}</div>
                        <div class="flex items-center gap-2 text-gray-300">
                            <span class="text-[10px] uppercase tracking-wide">Month:</span>
                            <span>{{ tooltip.month }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-gray-300 mt-0.5">
                            <span class="text-[10px] uppercase tracking-wide">Cases:</span>
                            <span class="font-bold text-white">{{ tooltip.cases }}</span>
                        </div>
                        <div
                            class="absolute left-1/2 -bottom-1 w-2 h-2 bg-gray-900 dark:bg-gray-950 rotate-45 -translate-x-1/2">
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="flex flex-wrap gap-4 mt-5 ml-8 sm:ml-10 justify-start">
                        <div v-for="series in lineSeries" :key="series.reason"
                            class="flex items-center gap-2 px-2 py-1 rounded hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors cursor-pointer"
                            @click="toggleSeries(series.reason)">
                            <span class="w-3 h-3 rounded-full"
                                :style="{ backgroundColor: series.color, opacity: series.visible ? 1 : 0.3 }"></span>
                            <span class="text-xs text-gray-700 dark:text-gray-300"
                                :class="{ 'line-through opacity-50': !series.visible }">
                                {{ series.reason }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table View -->
            <div v-else class="mt-2">
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th
                                    class="text-left font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 py-2.5 px-3">
                                    S.N</th>
                                <th
                                    class="text-left font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 py-2.5 px-3">
                                    Reason of Loss</th>
                                <th
                                    class="text-left font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 py-2.5 px-3">
                                    No. of Cases</th>
                                <th
                                    class="text-left font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 py-2.5 px-3">
                                    Claimed Amount</th>
                                <th
                                    class="text-left font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 py-2.5 px-3">
                                    Settlement Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, i) in filteredTableData" :key="i"
                                class="cursor-pointer border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                                @click="navigateToDetail(row.reason)">
                                <td class="py-2 px-3 text-gray-700 dark:text-gray-300">{{ row.sn }}</td>
                                <td class="py-2 px-3 text-gray-700 dark:text-gray-300 font-medium">
                                    <span :title="getOtherReasonTitle(row)">{{ row.reason }}</span>
                                </td>
                                <td class="py-2 px-3 text-gray-700 dark:text-gray-300">{{ row.cases }}</td>
                                <td class="py-2 px-3 text-gray-700 dark:text-gray-300">{{ formatCurrency(row.claimed) }}
                                </td>
                                <td class="py-2 px-3 text-gray-700 dark:text-gray-300">{{ formatCurrency(row.settlement)
                                    }}</td>
                            </tr>
                            <tr
                                class="bg-gray-50 dark:bg-gray-800/80 font-semibold border-t-2 border-gray-200 dark:border-gray-700">
                                <td colspan="2" class="py-2.5 px-3 text-gray-700 dark:text-gray-300">Total</td>
                                <td class="py-2.5 px-3 text-gray-700 dark:text-gray-300">{{ totalCases }}</td>
                                <td class="py-2.5 px-3 text-gray-700 dark:text-gray-300">{{ formatCurrency(totalClaimed)
                                    }}</td>
                                <td class="py-2.5 px-3 text-gray-700 dark:text-gray-300">{{
                                    formatCurrency(totalSettlement) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppCard>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import AppCard from '../ui/AppCard.vue'
import api from '@/lib/axios'

const router = useRouter()

// State
const viewMode = ref('chart')
const filters = ref({
    branchId: '',
    fromMonth: '',
    toMonth: ''
})

const tooltip = ref({
    visible: false,
    x: 0,
    y: 0,
    reason: '',
    month: '',
    cases: 0
})

const hiddenSeries = ref(new Set())
const loading = ref(false)
const error = ref('')
const tableRows = ref([])
const monthlyRows = ref([])
const branchOptions = ref([])
const initialized = ref(false)

const reasonColors = {
    'Accidental cause': '#3b82f6',
    'Natural peril': '#8b5cf6',
    'Human negligence': '#f59e0b',
    'Mechanical/Electrical failure': '#06b6d4',
    'Intentional act / malicious act': '#ef4444',
    Other: '#10b981',
}

const setDefaultMonths = () => {
    const end = new Date()
    const start = new Date(end.getFullYear(), end.getMonth() - 11, 1)
    filters.value.fromMonth = `${start.getFullYear()}-${String(start.getMonth() + 1).padStart(2, '0')}`
    filters.value.toMonth = `${end.getFullYear()}-${String(end.getMonth() + 1).padStart(2, '0')}`
}

// Toggle series visibility
const toggleSeries = (reason) => {
    if (hiddenSeries.value.has(reason)) {
        hiddenSeries.value.delete(reason)
    } else {
        hiddenSeries.value.add(reason)
    }
}

// Generate months between from and to dates
const months = computed(() => {
    const monthsList = []
    if (!filters.value.fromMonth || !filters.value.toMonth) return monthsList

    const start = new Date(filters.value.fromMonth + '-01')
    const end = new Date(filters.value.toMonth + '-01')

    let current = new Date(start)
    while (current <= end) {
        monthsList.push(`${current.getFullYear()}-${String(current.getMonth() + 1).padStart(2, '0')}`)
        current.setMonth(current.getMonth() + 1)
    }

    // Ensure we have at least 1 month
    if (monthsList.length === 0 && filters.value.fromMonth) monthsList.push(filters.value.fromMonth)

    return monthsList
})

// Month labels (MMM YY format)
const monthLabels = computed(() => {
    return months.value.map(month => {
        const [year, monthNumber] = month.split('-').map(Number)
        const date = new Date(year, monthNumber - 1, 1)
        return date.toLocaleString('default', { month: 'short', year: '2-digit' })
    })
})

// Loss reasons from IncidentDetails.vue options, with custom/unlisted values grouped under Other.
const lossReasons = computed(() => {
    return tableRows.value.map(row => ({
        name: row.reason,
        color: reasonColors[row.reason] || '#64748b',
    }))
})

const monthlyCaseData = computed(() => {
    const data = {}
    for (const reason of lossReasons.value) {
        data[reason.name] = months.value.map(month => {
            const item = monthlyRows.value.find(row => row.reason === reason.name && row.month === month)
            return Number(item?.cases || 0)
        })
    }
    return data
})

// Max Y value for chart scaling
const maxYValue = computed(() => {
    let max = 0
    for (const reason of lossReasons.value) {
        if (!hiddenSeries.value.has(reason.name)) {
            const reasonMax = Math.max(...(monthlyCaseData.value[reason.name] || [0]))
            max = Math.max(max, reasonMax)
        }
    }
    return Math.ceil(Math.max(max, 10) / 10) * 10
})

// Y-axis labels
const yAxisLabels = computed(() => {
    const max = maxYValue.value
    return [max, Math.round(max * 0.75), Math.round(max * 0.5), Math.round(max * 0.25), 0].map(v => {
        if (v >= 1000) return (v / 1000).toFixed(0) + 'K'
        return v.toString()
    })
})

// Prepare line series for SVG
const lineSeries = computed(() => {
    const width = 900
    const height = 280
    const padding = { left: 30, right: 20, top: 15, bottom: 20 }
    const chartWidth = width - padding.left - padding.right
    const chartHeight = height - padding.top - padding.bottom

    const maxValue = maxYValue.value
    const pointsCount = months.value.length
    const xStep = pointsCount > 1 ? chartWidth / (pointsCount - 1) : chartWidth

    return lossReasons.value
        .filter(reason => !hiddenSeries.value.has(reason.name))
        .map(reason => {
            const values = monthlyCaseData.value[reason.name] || []
            const pointsArray = values.map((value, idx) => {
                const x = padding.left + (idx * xStep)
                const y = padding.top + chartHeight - (value / maxValue * chartHeight)
                return { x, y, value }
            })

            const points = pointsArray.map(p => `${p.x},${p.y}`).join(' ')

            return {
                reason: reason.name,
                color: reason.color,
                points,
                pointsArray,
                visible: true
            }
        })
})

// Table data aggregated from monthly data
const filteredTableData = computed(() => {
    return tableRows.value
})

const totalCases = computed(() => filteredTableData.value.reduce((sum, row) => sum + row.cases, 0))
const totalClaimed = computed(() => filteredTableData.value.reduce((sum, row) => sum + row.claimed, 0))
const totalSettlement = computed(() => filteredTableData.value.reduce((sum, row) => sum + row.settlement, 0))

// Tooltip handlers
const showTooltip = (event, reason, monthLabel, cases) => {
    tooltip.value = {
        visible: true,
        x: event.clientX,
        y: event.clientY,
        reason: reason,
        month: monthLabel,
        cases: cases
    }
}

const hideTooltip = () => {
    tooltip.value.visible = false
}

// Formatting utilities
const formatCurrency = (value) => {
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(Number(value) || 0)
}

const toMonthEndDate = (month) => {
    if (!month) return ''
    const [year, monthNumber] = month.split('-').map(Number)
    const lastDay = new Date(year, monthNumber, 0).getDate()
    return `${year}-${String(monthNumber).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`
}

const fetchLossSettlement = async () => {
    loading.value = true
    error.value = ''

    try {
        const params = {
            from: filters.value.fromMonth ? `${filters.value.fromMonth}-01` : undefined,
            to: toMonthEndDate(filters.value.toMonth),
            branch_id: filters.value.branchId || undefined,
        }
        const { data } = await api.get('/api/dashboard/loss-settlement-statistics', { params })
        tableRows.value = data?.data || []
        monthlyRows.value = data?.monthly || []
    } catch (err) {
        console.error('Error fetching loss settlement statistics:', err)
        error.value = 'Failed to load loss settlement data'
    } finally {
        loading.value = false
    }
}

const navigateToDetail = (reason, fromMonth = filters.value.fromMonth, toMonth = filters.value.toMonth) => {
    const query = {
        reason_of_loss: reason,
    }
    if (fromMonth) query.from = `${fromMonth}-01`
    if (toMonth) query.to = toMonthEndDate(toMonth)
    if (filters.value.branchId) query.branch_id = filters.value.branchId

    router.push({
        path: '/report/loss-wise',
        query,
    })
}

const fetchBranchOptions = async () => {
    try {
        const { data } = await api.get('/api/dashboard/branch-options')
        branchOptions.value = data?.data || []
    } catch (err) {
        console.error('Error fetching branch options:', err)
        branchOptions.value = []
    }
}

const getOtherReasonTitle = (row) => {
    if (row.reason !== 'Other' || !row.other_reasons?.length) return ''
    return `Other reasons: ${row.other_reasons.join(', ')}`
}

watch([
    () => filters.value.fromMonth,
    () => filters.value.toMonth,
    () => filters.value.branchId,
], () => {
    if (!initialized.value) return
    hiddenSeries.value.clear()
    fetchLossSettlement()
})

onMounted(() => {
    setDefaultMonths()
    initialized.value = true
    fetchBranchOptions()
    fetchLossSettlement()
})
</script>
