<template>
    <section class="grid grid-cols-1 gap-2">
        <article
            class="group relative flex h-full flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-transform duration-200 hover:-translate-y-1 dark:border-slate-800 dark:bg-gray-900">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold text-slate-900 sm:whitespace-nowrap dark:text-slate-50">
                        All Assignee Details
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        All users claim activity summary including surveyors
                    </p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <span class="text-sm font-medium text-slate-600 dark:text-slate-300">From</span>
                        <div class="w-full sm:w-[136px]">
                            <AppInput v-model="filters.from" type="date" size="sm" input-class="!py-1.5 h-8" />
                        </div>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <span class="text-sm font-medium text-slate-600 dark:text-slate-300">To</span>
                        <div class="w-full sm:w-[136px]">
                            <AppInput v-model="filters.to" type="date" size="sm" input-class="!py-1.5 h-8" />
                        </div>
                    </div>
                    <div class="flex items-center gap-2 no-print">
                        <button type="button" @click="loadRows"
                            class="h-8 w-8 rounded-lg border border-violet-200 bg-violet-50 text-violet-600 transition-colors hover:bg-violet-100 dark:border-violet-900/50 dark:bg-violet-900/20 dark:text-violet-300">
                            <Filter class="mx-auto h-4 w-4" />
                        </button>
                        <button type="button" @click="resetFilters"
                            class="h-8 w-8 rounded-lg border border-red-200 bg-red-50 text-red-600 transition-colors hover:bg-red-100 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-300">
                            <Trash2 class="mx-auto h-4 w-4" />
                        </button>
                        <div class="flex items-center gap-2 ml-2">
                            <select v-model="pagination.pageSize" @change="pagination.currentPage = 1"
                                class="px-2 py-1 rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option :value="5">5</option>
                                <option :value="10">10</option>
                                <option :value="20">20</option>
                            </select>
                            <span class="text-xs text-gray-600 dark:text-gray-400">
                                {{ paginationInfo }}
                            </span>
                            <button @click="pagination.currentPage--" :disabled="pagination.currentPage === 1"
                                class="h-8 w-8 rounded-lg border border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                <ChevronLeft class="mx-auto h-4 w-4" />
                            </button>
                            <button @click="pagination.currentPage++" :disabled="pagination.currentPage === totalPages"
                                class="h-8 w-8 rounded-lg border border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                <ChevronRight class="mx-auto h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 min-h-0 flex-1">
                <AppTable
                    :columns="columns"
                    :rows="paginatedRows"
                    :loading="loading"
                    :scroll="false"
                    :paginate="false"
                    :show-search="false"
                    :show-date-filter="false"
                    :show-page-size="false"
                    :on-row-click="openAssigneeDetail"
                    class="h-full !bg-transparent dark:!bg-transparent"
                />
            </div>
        </article>
    </section>

    <!-- view-all modal removed — dashboard shows paginated data directly -->
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ChevronLeft, ChevronRight, Filter, Trash2 } from 'lucide-vue-next'
import AppInput from '@/components/ui/AppInput.vue'
import AppTable from '@/components/ui/AppTable.vue'
import { fetchAllAssigneeDetailsWithLimit } from '@/services/dashboardTopLists'

const router = useRouter()

const filters = reactive({
    from: '',
    to: '',
})

const columns = [
    { key: 'user', label: 'User Name' },
    { key: 'role', label: 'Role' },
    { key: 'handled', label: 'Cases Handled' },
    { key: 'ongoing', label: 'Ongoing Cases' },
]

const rows = ref([])
const loading = ref(true)
const pagination = ref({
    currentPage: 1,
    pageSize: 5,
})

const paginatedRows = computed(() => {
    const start = (pagination.value.currentPage - 1) * pagination.value.pageSize
    const end = start + pagination.value.pageSize
    return rows.value.slice(start, end)
})

const totalPages = computed(() => Math.ceil(rows.value.length / pagination.value.pageSize) || 1)

const paginationInfo = computed(() => {
    if (!rows.value.length) return '0-0 of 0'

    const start = (pagination.value.currentPage - 1) * pagination.value.pageSize + 1
    const end = Math.min(pagination.value.currentPage * pagination.value.pageSize, rows.value.length)
    return `${start}-${end} of ${rows.value.length}`
})

// AFTER
const loadRows = async () => {
    loading.value = true
    try {
        const fetched = await fetchAllAssigneeDetailsWithLimit({ from: filters.from, to: filters.to, limit: 0 })

        rows.value = (fetched || []).map(r => {
            const copy = Object.assign({}, r)
            if (copy.user && typeof copy.user === 'object') {
                copy.user = copy.user.name || copy.user.full_name || copy.user.username || String(copy.user)
            }
            return copy
        })
        pagination.value.currentPage = 1
    } finally {
        loading.value = false
    }
}

const resetFilters = async () => {
    filters.from = ''
    filters.to = ''
    await loadRows()
}

// removed separate "View All" modal — data is loaded into the dashboard with client-side pagination

// AFTER
const openAssigneeDetail = (row) => {
    if (!row) return

    const userId = row.id
    if (!userId) {
        console.error('Cannot determine user id for row:', row)
        return
    }

    router.push({
        path: `/report/all-assignee/${userId}`,
        query: {
            ...(filters.from ? { from: filters.from } : {}),
            ...(filters.to   ? { to:   filters.to   } : {}),
        },
    })
}

// Add watchers for automatic date filtering
onMounted(() => {
    loadRows()
})
</script>
