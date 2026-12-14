<template>
    <AppLayout>
        <div class="space-y-2">
            <section class="grid grid-cols-2 gap-2 xl:grid-cols-4">
                <article v-for="card in cards" :key="card.label"
                    class="group relative flex h-full flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-transform duration-200 hover:-translate-y-1 dark:border-slate-800 dark:bg-slate-950">
                    <div :class="['absolute inset-x-0 top-0 h-1 bg-gradient-to-r', card.accent]" />
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ card.label }}</p>
                        <p class="text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                            {{ card.value }}
                        </p>
                    </div>
                </article>
            </section>

            <section class="space-y-2">
                <div class="grid grid-cols-1 gap-2 xl:grid-cols-2 items-start">
                    <div v-if="visibleReportCount >= 1" class="flex h-full min-h-0 md:min-h-[420px]">
                        <LosswiseReport class="h-full w-full" />
                    </div>
                    <div v-if="visibleReportCount >= 2" class="flex h-full min-h-0 md:min-h-[420px]">
                        <ClaimDuration class="h-full w-full" />
                    </div>
                    <div v-if="visibleReportCount >= 3" class="flex h-full min-h-0 md:min-h-[420px]">
                        <LossSettlement class="h-full w-full" />
                    </div>
                    <div v-if="visibleReportCount >= 4" class="flex h-full min-h-0 md:min-h-[420px]">
                        <CaseDetail class="h-full w-full" />
                    </div>
                    <div v-if="visibleReportCount >= 5" class="flex h-full min-h-0 md:min-h-[420px]">
                        <ManufacturedYearReport class="h-full w-full" />
                    </div>
                    <div v-if="visibleReportCount >= 6" class="flex h-full min-h-0 md:min-h-[420px]">
                        <VehicleModelReport class="h-full w-full" />
                    </div>
                    <div v-if="visibleReportCount >= 7" class="flex h-full min-h-0 md:min-h-[420px]">
                        <BranchReport class="h-full w-full" />
                    </div>
                    <div v-if="visibleReportCount >= 8" class="flex h-full min-h-0 md:min-h-[420px]">
                        <PlaceOfIncidentReport class="h-full w-full" />
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-2 xl:grid-cols-2">
                <article v-for="panel in panels" :key="panel.title"
                    class="group relative flex h-full flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-transform duration-200 hover:-translate-y-1 dark:border-slate-800 dark:bg-gray-900">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <h2 class="text-lg font-semibold text-slate-900 sm:whitespace-nowrap dark:text-slate-50">
                                {{ panel.title }}
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ panel.subtitle }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">From</span>
                                <div class="w-full sm:w-[136px]">
                                    <AppInput v-model="panel.from" type="date" size="sm" input-class="!py-1.5 h-8" />
                                </div>
                            </div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">To</span>
                                <div class="w-full sm:w-[136px]">
                                    <AppInput v-model="panel.to" type="date" size="sm" input-class="!py-1.5 h-8" />
                                </div>
                            </div>
                            <div class="flex items-center gap-2 no-print">
                                <AppButton
                                    v-if="panel.title === 'No Claim Reports' || panel.title === 'Top Workshops' || panel.title === 'Top Surveyors' || panel.title === 'Assignee Details'"
                                    variant="outline" size="sm" @click="openViewAll(panel)">
                                    View All
                                </AppButton>
                                <button type="button" @click="applyPanelFilter(panel)"
                                    class="h-8 w-8 rounded-lg border border-violet-200 bg-violet-50 text-violet-600 transition-colors hover:bg-violet-100 dark:border-violet-900/50 dark:bg-violet-900/20 dark:text-violet-300">
                                    <Filter class="mx-auto h-4 w-4" />
                                </button>
                                <button type="button" @click="resetPanelFilter(panel)"
                                    class="h-8 w-8 rounded-lg border border-red-200 bg-red-50 text-red-600 transition-colors hover:bg-red-100 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-300">
                                    <Trash2 class="mx-auto h-4 w-4" />
                                </button>
                                <div v-if="panel.title === 'Assignee Details'" class="flex items-center gap-2 ml-2">
                                    <select v-model="claimStatusPagination.pageSize"
                                        @change="claimStatusPagination.currentPage = 1"
                                        class="px-2 py-1 rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-purple-500">
                                        <option :value="5">5</option>
                                        <option :value="10">10</option>
                                        <option :value="20">20</option>
                                    </select>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ getClaimStatusPaginationInfo() }}
                                    </span>
                                    <button @click="claimStatusPagination.currentPage--"
                                        :disabled="claimStatusPagination.currentPage === 1"
                                        class="h-8 w-8 rounded-lg border border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                        <svg class="mx-auto h-4 w-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>
                                    <button @click="claimStatusPagination.currentPage++"
                                        :disabled="claimStatusPagination.currentPage === getClaimStatusTotalPages()"
                                        class="h-8 w-8 rounded-lg border border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                        <svg class="mx-auto h-4 w-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 min-h-0 flex-1">
                        <template v-if="panel.kind === 'chart'">
                            <div class="flex h-full flex-col items-center justify-center gap-4 py-4">
                                <div class="flex items-center gap-4 text-sm text-slate-500 dark:text-slate-400">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-3 w-10 rounded-sm bg-[#7f78ea]" />
                                        Private
                                    </span>
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-3 w-10 rounded-sm bg-[#f4b74d]" />
                                        Commercial
                                    </span>
                                </div>

                                <div :style="panel.chartStyle" class="relative h-64 w-64 rounded-full shadow-inner">
                                    <div
                                        class="absolute left-1/2 top-1/2 h-28 w-28 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white dark:bg-slate-950" />
                                </div>
                            </div>
                        </template>

                        <AppTable v-else :columns="panel.columns"
                            :rows="panel.title === 'Assignee Details' ? getClaimStatusPaginatedRows : panel.rows"
                            :loading="getPanelLoading(panel)"
                            :scroll="false" :paginate="false" :show-search="false" :show-date-filter="false"
                            :show-page-size="false" class="h-full !bg-transparent dark:!bg-transparent" />
                    </div>
                </article>

                <!-- Place AllAssigneeDetails in the same grid so it appears side-by-side with Assignee Details -->
                <AllAssigneeDetails />
            </section>
        </div>

        <AppTeleport v-model="showViewAll" :title="viewAllTitle" size="xl">
            <div class="space-y-3">
                <AppTable :columns="viewAllColumns" :rows="viewAllRows" :loading="loadingViewAll" :scroll="false" :paginate="true"
                    :show-search="true" :show-date-filter="false" :show-page-size="true"
                    class="h-full !bg-transparent dark:!bg-transparent" />
                <div class="flex justify-end pt-2">
                    <AppButton variant="secondary" @click="showViewAll = false">Close</AppButton>
                </div>
            </div>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { reactive, ref, onMounted, computed, nextTick } from 'vue'
import { Filter, Trash2 } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import LosswiseReport from '@/components/reports/LosswiseReport.vue'
import ClaimDuration from '@/components/reports/ClaimDuration.vue'
import LossSettlement from '@/components/reports/LossSettlement.vue'
import CaseDetail from '@/components/reports/CaseDetail.vue'
import ManufacturedYearReport from '@/components/reports/ManufacturedYearReport.vue'
import VehicleModelReport from '@/components/reports/VehicleModelReport.vue'
import BranchReport from '@/components/reports/BranchReport.vue'
import PlaceOfIncidentReport from '@/components/reports/PlaceOfIncidentReport.vue'
import AllAssigneeDetails from '@/components/dashboard/AllAssigneeDetails.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { fetchNoClaimSurveyorSummary, fetchNoClaimSurveyorSummaryWithLimit, fetchTopSurveyors, fetchTopWorkshops, fetchTopSurveyorsWithLimit, fetchTopWorkshopsWithLimit, fetchTopClaimStatusUsers, fetchTopClaimStatusUsersWithLimit, fetchAdminDashboardStats, fetchPortfolioStats } from '@/services/dashboardTopLists'

const topWorkshopsRows = ref([])
const topSurveyorsRows = ref([])
const topClaimStatusRows = ref([])
const noClaimRows = ref([])
const loadingWorkshops = ref(true)
const loadingSurveyors = ref(true)
const loadingClaimStatus = ref(true)
const loadingNoClaims = ref(true)
const showViewAll = ref(false)
const viewAllTitle = ref('')
const viewAllColumns = ref([])
const viewAllRows = ref([])
const loadingViewAll = ref(false)
const loadingDashboardStats = ref(true)
const loadingPortfolio = ref(true)
const visibleReportCount = ref(0)
const portfolioData = ref({
    private_count: 0,
    commercial_count: 0,
    total_count: 0,
    private_percentage: 0,
    commercial_percentage: 0,
})

const claimStatusPagination = ref({
    currentPage: 1,
    pageSize: 5
})

const cards = ref([
    {
        label: 'Total Surveyors',
        value: '0',
        accent: 'from-indigo-500 via-violet-500 to-sky-500',
    },
    {
        label: 'Open Cases',
        value: '0',
        accent: 'from-cyan-500 via-sky-500 to-blue-500',
    },
    {
        label: 'Reports Submitted',
        value: '0',
        accent: 'from-emerald-500 via-teal-500 to-cyan-500',
    },
    {
        label: 'Pending Review',
        value: '0',
        accent: 'from-amber-500 via-orange-500 to-rose-500',
    },
])

const panels = reactive([
    {
        title: 'Portfolio Report',
        subtitle: 'Overview of current portfolio mix',
        kind: 'chart',
        from: '',
        to: '',
        chartStyle: {
            aspectRatio: '1 / 1',
            background: 'conic-gradient(#e5e7eb 0 100%)',
        },
        chartClass: '',
    },
    {
        title: 'No Claim Reports',
        subtitle: 'Surveyor-wise no claim summary',
        kind: 'table',
        from: '',
        to: '',
        columns: [
            { key: 'surveyor', label: 'Surveyor Name' },
            { key: 'ongoing', label: 'Ongoing Cases' },
            { key: 'handled', label: 'Cases Handled' },
            { key: 'noclaim', label: 'No Claims Handled' },
        ],
        rows: noClaimRows,
    },
    {
        title: 'Top Workshops',
        subtitle: 'Workshop performance summary',
        kind: 'table',
        from: '',
        to: '',
        columns: [
            { key: 'workshop', label: 'Workshop Name' },
            { key: 'handled', label: 'Cases Handled' },
            { key: 'ongoing', label: 'Ongoing Cases' },
            { key: 'score', label: 'Score (%)' },
        ],
        rows: topWorkshopsRows,
    },
    {
        title: 'Top Surveyors',
        subtitle: 'Surveyor ranking summary',
        kind: 'table',
        from: '',
        to: '',
        columns: [
            { key: 'surveyor', label: 'Surveyor Name' },
            { key: 'handled', label: 'Cases Handled' },
            { key: 'ongoing', label: 'Ongoing Cases' },
            { key: 'score', label: 'Score (%)' },
        ],
        rows: topSurveyorsRows,
    },
    {
        title: 'Assignee Details',
        subtitle: 'Non-surveyor claim activity summary',
        kind: 'table',
        from: '',
        to: '',
        columns: [
            { key: 'user', label: 'User Name' },
            { key: 'role', label: 'Role' },
            { key: 'handled', label: 'Cases Handled' },
            { key: 'ongoing', label: 'Ongoing Cases' },
        ],
        rows: topClaimStatusRows,
    },
])

const getClaimStatusPaginatedRows = computed(() => {
    const start = (claimStatusPagination.value.currentPage - 1) * claimStatusPagination.value.pageSize
    const end = start + claimStatusPagination.value.pageSize
    return topClaimStatusRows.value.slice(start, end)
})

const getClaimStatusTotalPages = () => {
    return Math.ceil(topClaimStatusRows.value.length / claimStatusPagination.value.pageSize) || 1
}

const getClaimStatusPaginationInfo = () => {
    const start = (claimStatusPagination.value.currentPage - 1) * claimStatusPagination.value.pageSize + 1
    const end = Math.min(claimStatusPagination.value.currentPage * claimStatusPagination.value.pageSize, topClaimStatusRows.value.length)
    return `${start}-${end} of ${topClaimStatusRows.value.length}`
}

const getPanelLoading = (panel) => {
    if (panel.title === 'No Claim Reports') return loadingNoClaims.value
    if (panel.title === 'Top Workshops') return loadingWorkshops.value
    if (panel.title === 'Top Surveyors') return loadingSurveyors.value
    if (panel.title === 'Assignee Details') return loadingClaimStatus.value
    if (panel.title === 'Portfolio Report') return loadingPortfolio.value
    return false
}

const loadTopWorkshops = async (panel) => {
    loadingWorkshops.value = true
    try {
        topWorkshopsRows.value = await fetchTopWorkshops({ from: panel?.from, to: panel?.to })
    } finally {
        loadingWorkshops.value = false
    }
}

const loadTopSurveyors = async (panel) => {
    loadingSurveyors.value = true
    try {
        topSurveyorsRows.value = await fetchTopSurveyors({ from: panel?.from, to: panel?.to })
    } finally {
        loadingSurveyors.value = false
    }
}

const loadNoClaimSummary = async (panel) => {
    loadingNoClaims.value = true
    try {
        noClaimRows.value = await fetchNoClaimSurveyorSummary({ from: panel?.from, to: panel?.to })
    } finally {
        loadingNoClaims.value = false
    }
}

const loadTopClaimStatusUsers = async (panel) => {
    loadingClaimStatus.value = true
    try {
        topClaimStatusRows.value = await fetchTopClaimStatusUsers({ from: panel?.from, to: panel?.to })
    } finally {
        loadingClaimStatus.value = false
    }
}

const loadPortfolioStats = async (panel) => {
    loadingPortfolio.value = true
    try {
        const stats = await fetchPortfolioStats({ from: panel?.from, to: panel?.to })
        portfolioData.value = stats
        
        // Update chartStyle with dynamic percentages
        const privatePercentage = stats.private_percentage || 0
        const commercialPercentage = stats.commercial_percentage || 0
        const privateEnd = privatePercentage
        const commercialEnd = privatePercentage + commercialPercentage
        
        panel.chartStyle.background = `conic-gradient(#7f78ea 0 ${privateEnd}%, #f4b74d ${privateEnd}% ${commercialEnd}%)`
    } finally {
        loadingPortfolio.value = false
    }
}

const openViewAll = async (panel) => {
    if (!panel?.title) return
    viewAllTitle.value = panel.title
    viewAllColumns.value = panel.columns || []
    viewAllRows.value = []
    loadingViewAll.value = true
    showViewAll.value = true

    try {
        if (panel.title === 'No Claim Reports') {
            viewAllRows.value = await fetchNoClaimSurveyorSummaryWithLimit({ from: panel?.from, to: panel?.to, limit: 0 })
            return
        }
        if (panel.title === 'Top Workshops') {
            viewAllRows.value = await fetchTopWorkshopsWithLimit({ from: panel?.from, to: panel?.to, limit: 0 })
            return
        }
        if (panel.title === 'Top Surveyors') {
            viewAllRows.value = await fetchTopSurveyorsWithLimit({ from: panel?.from, to: panel?.to, limit: 0 })
            return
        }
        if (panel.title === 'Assignee Details') {
            viewAllRows.value = await fetchTopClaimStatusUsersWithLimit({ from: panel?.from, to: panel?.to, limit: 0 })
        }
    } finally {
        loadingViewAll.value = false
    }
}

const applyPanelFilter = async (panel) => {
    if (!panel?.title) return
    if (panel.title === 'No Claim Reports') return loadNoClaimSummary(panel)
    if (panel.title === 'Top Workshops') return loadTopWorkshops(panel)
    if (panel.title === 'Top Surveyors') return loadTopSurveyors(panel)
    if (panel.title === 'Assignee Details') return loadTopClaimStatusUsers(panel)
    if (panel.title === 'Portfolio Report') return loadPortfolioStats(panel)
}

const resetPanelFilter = async (panel) => {
    if (!panel?.title) return
    panel.from = ''
    panel.to = ''
    return applyPanelFilter(panel)
}

const loadDashboardStats = async () => {
    loadingDashboardStats.value = true
    try {
        const stats = await fetchAdminDashboardStats()
        cards.value[0].value = String(stats.total_surveyors || 0)
        cards.value[1].value = String(stats.open_cases || 0)
        cards.value[2].value = String(stats.reports_submitted || 0)
        cards.value[3].value = String(stats.pending_review || 0)
    } finally {
        loadingDashboardStats.value = false
    }
}

const waitForNextFrame = () => new Promise((resolve) => {
    if (typeof window === 'undefined' || !window.requestAnimationFrame) {
        resolve()
        return
    }

    window.requestAnimationFrame(() => resolve())
})

const revealReportsTopToBottom = async () => {
    const totalReports = 8

    for (let index = 1; index <= totalReports; index += 1) {
        visibleReportCount.value = index
        await nextTick()
        await waitForNextFrame()
    }
}

const runDashboardLoad = async (loader) => {
    try {
        await loader()
    } catch (error) {
        console.error('Error loading admin dashboard section:', error)
    }
}

onMounted(async () => {
    const noClaimPanel = panels.find(p => p.title === 'No Claim Reports')
    const workshopsPanel = panels.find(p => p.title === 'Top Workshops')
    const surveyorsPanel = panels.find(p => p.title === 'Top Surveyors')
    const claimStatusPanel = panels.find(p => p.title === 'Assignee Details')
    const portfolioPanel = panels.find(p => p.title === 'Portfolio Report')

    await runDashboardLoad(loadDashboardStats)
    await revealReportsTopToBottom()
    await runDashboardLoad(() => loadPortfolioStats(portfolioPanel))
    await runDashboardLoad(() => loadNoClaimSummary(noClaimPanel))
    await runDashboardLoad(() => loadTopWorkshops(workshopsPanel))
    await runDashboardLoad(() => loadTopSurveyors(surveyorsPanel))
    await runDashboardLoad(() => loadTopClaimStatusUsers(claimStatusPanel))
})
</script>
