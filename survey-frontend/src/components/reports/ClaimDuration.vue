<template>
    <Card title="Claim Duration">
        <div class="mb-3 flex flex-wrap items-center gap-1.5 text-xs">
            <span class="text-gray-500 dark:text-gray-400">From</span>
            <div class="w-[100px] sm:w-[120px]">
                <AppInput v-model="dateFrom" type="date" input-class="h-7 w-full rounded border border-gray-300 bg-white px-1.5 text-xs text-gray-700 outline-none transition-colors focus:border-purple-500 focus:ring-1 focus:ring-purple-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
            </div>
            <span class="text-gray-500 dark:text-gray-400">To</span>
            <div class="w-[100px] sm:w-[120px]">
                <AppInput v-model="dateTo" type="date" input-class="h-7 w-full rounded border border-gray-300 bg-white px-1.5 text-xs text-gray-700 outline-none transition-colors focus:border-purple-500 focus:ring-1 focus:ring-purple-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
            </div>
            <button type="button" @click="applyDateFilter"
                class="h-7 w-7 rounded bg-purple-50 text-purple-600 transition-colors hover:bg-purple-100 dark:bg-purple-900/30 dark:text-purple-400 dark:hover:bg-purple-900/50"
                title="Apply filter">
                <Filter class="mx-auto h-3.5 w-3.5" />
            </button>
            <button type="button" @click="clearDateFilter"
                class="h-7 w-7 rounded bg-red-50 text-red-500 transition-colors hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400 dark:hover:bg-red-900/50"
                title="Clear filter">
                <Trash2 class="mx-auto h-3.5 w-3.5" />
            </button>
            <select v-model="pageSize" @change="currentPage = 1"
                class="h-7 rounded border border-gray-300 bg-white px-1.5 text-xs text-gray-700 outline-none focus:ring-1 focus:ring-purple-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                <option :value="5">5</option>
                <option :value="10">10</option>
                <option :value="20">20</option>
            </select>
            <span class="text-gray-600 dark:text-gray-400">{{ paginationInfo }}</span>
            <button type="button" @click="goToPage(currentPage - 1)" :disabled="currentPage <= 1"
                class="h-7 w-7 rounded border border-gray-200 bg-gray-50 text-gray-600 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                <ChevronLeft class="mx-auto h-3.5 w-3.5" />
            </button>
            <button type="button" @click="goToPage(currentPage + 1)" :disabled="currentPage >= totalPages"
                class="h-7 w-7 rounded border border-gray-200 bg-gray-50 text-gray-600 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                <ChevronRight class="mx-auto h-3.5 w-3.5" />
            </button>
        </div>

        <p v-if="dateError" class="mb-3 text-xs text-red-500">{{ dateError }}</p>

        <Table :columns="columns" :rows="paginatedRows" :loading="loading" :scroll="false" :show-search="false"
            :show-date-filter="false" :paginate="false" :show-page-size="false">
            <template #surveyorHolding="{ value }">
                <span
                    class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300">
                    {{ value }}
                </span>
            </template>
            <template #claimDuration="{ value }">
                <span
                    class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-orange-50 dark:bg-orange-900/30 text-orange-700 dark:text-orange-300">
                    {{ value }}
                </span>
            </template>
        </Table>
    </Card>
</template>

<script setup>
import AppInput from '@/components/ui/AppInput.vue'
import { computed, onMounted, ref } from 'vue'
import { ChevronLeft, ChevronRight, Filter, Trash2 } from 'lucide-vue-next'
import Card from '../ui/AppCard.vue'
import Table from '../ui/AppTable.vue'
import { fetchClaimDurationStats } from '@/services/dashboardTopLists'

const columns = [
    {
        key: 'policyNo',
        label: 'Policy No.',
        align: 'left',
    },
    {
        key: 'client',
        label: 'Customer',
        align: 'left',
    },
    {
        key: 'caseRegistration',
        label: 'Case Reg.',
        align: 'left',
        cellClass: 'hidden sm:table-cell',
        headerClass: 'hidden sm:table-cell'
    },
    {
        key: 'surveyorHolding',
        label: 'Surveyor',
        align: 'left',
    },
    {
        key: 'claimDuration',
        label: 'Duration',
        align: 'left',
    }
]

const claimRows = ref([])
const loading = ref(false)
const dateFrom = ref('')
const dateTo = ref('')
const dateError = ref('')
const currentPage = ref(1)
const pageSize = ref(5)

const totalRows = computed(() => claimRows.value.length)
const totalPages = computed(() => Math.max(1, Math.ceil(totalRows.value / Number(pageSize.value))))
const startIndex = computed(() => (currentPage.value - 1) * Number(pageSize.value))
const endIndex = computed(() => Math.min(startIndex.value + Number(pageSize.value), totalRows.value))
const paginatedRows = computed(() => claimRows.value.slice(startIndex.value, endIndex.value))
const paginationInfo = computed(() => {
    if (!totalRows.value) return '0-0 of 0'
    return `${startIndex.value + 1}-${endIndex.value} of ${totalRows.value}`
})

const loadClaimDurations = async ({ from, to } = {}) => {
    loading.value = true
    currentPage.value = 1

    try {
        claimRows.value = await fetchClaimDurationStats({ from, to })
    } catch (error) {
        console.error('Failed to load claim duration statistics:', error)
        claimRows.value = []
    } finally {
        loading.value = false
    }
}

const validateDates = () => {
    dateError.value = ''

    if (dateFrom.value && dateTo.value && new Date(dateFrom.value) > new Date(dateTo.value)) {
        dateError.value = 'To date must be after from date'
        return false
    }

    return true
}

const applyDateFilter = () => {
    if (!validateDates()) return
    loadClaimDurations({ from: dateFrom.value, to: dateTo.value })
}

const clearDateFilter = () => {
    dateFrom.value = ''
    dateTo.value = ''
    dateError.value = ''
    loadClaimDurations()
}

const goToPage = (page) => {
    if (page < 1 || page > totalPages.value) return
    currentPage.value = page
}

onMounted(() => {
    loadClaimDurations()
})
</script>
