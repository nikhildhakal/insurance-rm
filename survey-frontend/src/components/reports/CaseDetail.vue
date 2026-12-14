<template>
    <AppCard title="Case Details">
        <div class="space-y-4 sm:space-y-6">
            <!-- Filters - Exact Layout -->
            <div class="flex flex-col sm:flex-row sm:flex-wrap gap-3 items-start sm:items-end">
                <!-- From Date -->
                <div class="flex items-center gap-2 no-print">
                    <span class="text-xs text-gray-600 dark:text-gray-400 font-medium">From</span>
                    <AppInput v-model="fromDate" type="date" input-class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100" />
                </div>

                <!-- To Date -->
                <div class="flex items-center gap-2 no-print">
                    <span class="text-xs text-gray-600 dark:text-gray-400 font-medium">To</span>
                    <AppInput v-model="toDate" type="date" input-class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100" />
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-2 sm:ml-auto self-end">
                    <button @click="applyFilter" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors">
                        <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                    </button>
                    <button @click="resetFilter" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors">
                        <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Chart -->
            <div class="mt-4 sm:mt-8">
                <div class="relative overflow-x-auto">
                    <!-- Y-axis labels -->
                    <div
                        class="absolute left-0 sm:-left-16 top-0 h-56 sm:h-72 flex flex-col justify-between text-right pr-2">
                        <span v-for="label in yAxisLabels" :key="label"
                            class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 font-medium">
                            {{ label }}
                        </span>
                    </div>

                    <!-- Chart area -->
                    <div
                        class="border-b border-l border-gray-300 dark:border-gray-600 pl-10 sm:pl-4 pt-4 min-w-[360px] sm:min-w-0">
                        <div class="flex items-end gap-4 sm:gap-12 h-56 sm:h-72 px-3 sm:px-8 pb-4">
                            <div v-for="(item, idx) in chartData" :key="idx"
                                class="flex-1 flex flex-col items-center gap-2 sm:gap-4 group min-w-0">
                                <!-- Bar -->
                                <div class="w-8 sm:w-16 rounded-lg hover:brightness-110 transition-all cursor-pointer shadow-sm"
                                    :style="{
                                        height: (item.value / maxValue * (windowWidth < 640 ? 170 : 220)) + 'px',
                                        backgroundColor: item.color
                                    }" :title="`${item.label}: ${item.value}`">
                                </div>

                                <!-- Percentage Badge -->
                                <div v-if="item.percentage"
                                    class="text-[10px] sm:text-xs font-bold text-gray-700 dark:text-gray-200">
                                    {{ item.percentage }}%
                                </div>

                                <!-- Label -->
                                <span
                                    class="text-[10px] sm:text-sm text-gray-700 dark:text-gray-300 font-medium text-center leading-tight break-words whitespace-pre-line">
                                    {{ item.label }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- X-axis baseline -->
                    <div class="ml-10 sm:ml-4 border-t border-gray-300 dark:border-gray-600"></div>

                    <!-- Legend -->
                    <div class="flex items-center gap-3 mt-4 sm:mt-6 ml-10 sm:ml-4">
                        <span class="w-4 h-4 rounded-full bg-blue-500"></span>
                        <span class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 font-medium">Number of
                            Cases</span>
                    </div>
                </div>
            </div>
        </div>
    </AppCard>
</template>

<script setup>
import AppInput from '@/components/ui/AppInput.vue'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import AppCard from '../ui/AppCard.vue'
import { fetchCaseDetailStats } from '@/services/dashboardTopLists'

const fromDate = ref(null)
const toDate = ref(null)

const chartData = ref([
    { label: 'Registered Cases', value: 0, percentage: 0, color: '#3b82f6' },
    { label: 'Submitted Cases', value: 0, percentage: 0, color: '#10b981' },
    { label: 'Ongoing Cases', value: 0, percentage: 0, color: '#f59e0b' },
    { label: 'Settled\nCases', value: 0, percentage: 0, color: '#a855f7' },
])

const maxValue = computed(() => Math.max(...chartData.value.map(d => d.value)))

const yAxisLabels = computed(() => {
    const max = maxValue.value
    return [max, Math.round(max * 0.75), Math.round(max * 0.5), Math.round(max * 0.25), 0]
})

const windowWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1024)
const onResize = () => {
    windowWidth.value = window.innerWidth
}

const loadCaseDetailStats = async ({ from, to } = {}) => {
    try {
        const stats = await fetchCaseDetailStats({ from, to })
        const total = stats.total_cases || 1
        
        chartData.value[0].value = stats.registered_cases || 0
        chartData.value[0].percentage = total > 0 ? ((stats.registered_cases || 0) / total * 100).toFixed(1) : 0
        
        chartData.value[1].value = stats.submitted_cases || 0
        chartData.value[1].percentage = total > 0 ? ((stats.submitted_cases || 0) / total * 100).toFixed(1) : 0
        
        chartData.value[2].value = stats.ongoing_cases || 0
        chartData.value[2].percentage = total > 0 ? ((stats.ongoing_cases || 0) / total * 100).toFixed(1) : 0
        
        chartData.value[3].value = stats.settled_cases || 0
        chartData.value[3].percentage = total > 0 ? ((stats.settled_cases || 0) / total * 100).toFixed(1) : 0
    } catch (error) {
        console.error('Failed to load case detail stats:', error)
    }
}

const applyFilter = () => {
    loadCaseDetailStats({ from: fromDate.value, to: toDate.value })
}

const resetFilter = () => {
    fromDate.value = null
    toDate.value = null
    loadCaseDetailStats()
}

onMounted(() => {
    window.addEventListener('resize', onResize)
    loadCaseDetailStats()
})
onUnmounted(() => window.removeEventListener('resize', onResize))
</script>
