<template>
<div class="w-full space-y-2">
            <!-- Search / Filter Bar - Combined row - Responsive -->
        <div class="flex flex-col sm:flex-row flex-wrap items-start sm:items-center gap-3 justify-between">
            <!-- Left side: Search and filters -->
            <div class="flex flex-col sm:flex-row flex-wrap items-start sm:items-center gap-3 w-full sm:w-auto">
                <!-- Search Input -->
                <div v-if="showSearch" class="w-full sm:w-100">
                    <div class="flex items-center gap-2">
                        <AppInput v-model="searchQuery" :icon="SearchIcon" icon-position="left"
                            :placeholder="searchPlaceholder" size="sm" input-class="!py-1.5 h-7"
                            @enter="submitSearch" />
                        <button v-if="searchButton" type="button" @click="submitSearch"
                            class="h-7 px-3 rounded-lg bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700">
                            Search
                        </button>
                        <button v-if="searchButton && searchQuery" type="button" @click="clearSearch"
                            class="h-7 px-3 rounded-lg bg-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-400 dark:bg-gray-600 dark:text-gray-100 dark:hover:bg-gray-500">
                            Reset
                        </button>
                    </div>
                </div>
                <slot name="filters" />

                <!-- Date Range Filter -->
                <div v-if="showDateFilter" class="flex flex-wrap items-center gap-2">
                    <span class="text-sm text-gray-500 dark:text-gray-400">From</span>
                    <div class="w-32.5 sm:w-37.5">
                        <AppInput v-model="dateFrom" type="date" :error="dateFromError" size="sm"
                            input-class="!py-1.5 h-7 cursor-pointer" placeholder="DD/MM/YYYY" />
                    </div>
                    <span class="text-sm text-gray-500 dark:text-gray-400">To</span>
                    <div class="w-32.5 sm:w-37.5">
                        <AppInput v-model="dateTo" type="date" :error="dateToError" size="sm"
                            input-class="!py-1.5 h-7 cursor-pointer" placeholder="DD/MM/YYYY" />
                    </div>
                    <button @click="applyDateFilter"
                        class="p-1.5 rounded-lg bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors cursor-pointer"
                        title="Apply filter">
                        <FilterIcon class="w-4 h-4" />
                    </button>
                    <button @click="clearDateFilter"
                        class="p-1.5 rounded-lg bg-red-50 dark:bg-red-900/30 text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/50 transition-colors cursor-pointer"
                        title="Clear filter">
                        <TrashIcon class="w-4 h-4" />
                    </button>
                </div>

                <!-- Export -->
                <div v-if="exportable" class="no-print flex items-center gap-2">
                    <button v-for="fmt in exportButtons" :key="fmt.id"
                        type="button" @click="handleExport(fmt.id)" :disabled="!!exporting || loading"
                        :class="fmt.class"
                        class="inline-flex items-center gap-1.5 h-7 px-3 rounded-lg text-xs font-medium disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer"
                        :title="`Export all matching rows as ${fmt.label}`">
                        <Loader2 v-if="exporting === fmt.id" class="w-4 h-4 animate-spin" />
                        <DownloadIcon v-else class="w-4 h-4" />
                        {{ fmt.label }}
                    </button>
                </div>
            </div>

            <!-- Right side: Pagination info and page size -->
            <div v-if="paginate && showPageSize"
                class="flex items-center gap-3 text-xs text-gray-600 dark:text-gray-400 w-full sm:w-auto justify-between sm:justify-end">
                <button v-if="canScrollX" type="button" @click="toggleScrollEnd"
                    :title="atRightEnd ? 'Scroll to left' : 'Scroll to right'"
                    :aria-label="atRightEnd ? 'Scroll to left' : 'Scroll to right'"
                    class="no-print p-1 rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700">
                    <ChevronsLeft v-if="atRightEnd" class="w-4 h-4" />
                    <ChevronsRight v-else class="w-4 h-4" />
                </button>
                <div class="flex items-center gap-2 no-print">
                    <span>Show</span>
                    <select v-model="pageSize" @change="resetPagination"
                        class="px-2 py-1 rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option :value="10">10</option>
                        <option :value="20">20</option>
                        <option :value="50">50</option>
                        <option :value="100">100</option>
                    </select>
                </div>
                <div>
                    {{ paginationInfo }}
                </div>
            </div>
        </div>

        <!-- Error messages row -->
        <div v-if="(dateFromError || dateToError) && showDateFilter" class="flex gap-3">
            <div class="text-xs text-red-500">
                {{ dateFromError || dateToError }}
            </div>
        </div>

        <!-- Top horizontal scrollbar, synchronized with the table below -->
        <div v-if="tableScrollWidth > 0" ref="topScrollRef" class="overflow-x-auto" @scroll="syncFromTop">
            <div :style="{ width: `${tableScrollWidth}px`, height: '1px' }"></div>
        </div>

        <!-- Table - Responsive wrapper -->
        <div class="relative rounded-lg border border-gray-300 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden">
            <div
                ref="tableScrollRef"
                class="relative overflow-x-auto"
                :class="stickyHeader ? 'overflow-y-auto' : ''"
                :style="stickyHeader ? { maxHeight } : {}"
                @scroll="syncFromTable"
            >
                <table ref="tableRef" :class="scroll ? 'w-max min-w-full' : 'w-full'" class="text-xs font-sans border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-900"
                        :class="stickyHeader && isGroupedHeader ? 'sticky top-0 z-10' : ''">
                        <tr v-for="(headerRow, headerRowIndex) in headerCellRows" :key="headerRowIndex">
                            <template v-for="cell in headerRow" :key="cell.key">
                                <!-- Group heading over adjacent columns -->
                                <th v-if="!cell.column" :colspan="cell.colspan"
                                    class="py-1 px-2 text-center font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-800"
                                    :class="cell === headerRow[headerRow.length - 1] ? 'border-r-0' : ''">
                                    {{ cell.label }}
                                </th>
                                <th v-for="col in [cell.column]" v-else :key="col.key" :colspan="cell.colspan" :rowspan="cell.rowspan" :class="[
                                    'py-1 px-2 font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400',
                                    'border border-gray-300 dark:border-gray-800 overflow-hidden',
                                    stickyHeader && !isGroupedHeader
                                        ? 'sticky top-0 z-10 bg-gray-50 dark:bg-gray-900 shadow-[inset_0_-1px_0_#d1d5db] dark:shadow-[inset_0_-1px_0_#1f2937]'
                                        : '',
                                    getHeaderAlignment(col),
                                    col === columns[0] ? 'border-l-0' : '',
                                    col === columns[columns.length - 1] ? 'border-r-0' : '',
                                    col.sortable !== false
                                        ? 'cursor-pointer select-none hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors'
                                        : '',
                                    col.pinned ? ['sticky z-20! bg-gray-50 dark:bg-gray-900', PINNED_EDGE] : '',
                                    col.headerClass || ''
                                ]" :style="[colStyle(col), pinStyle(col)]" @click="col.sortable !== false ? handleSort(col.key) : null">
                                    <slot :name="`header-${col.key}`" :column="col" :sort-key="sortKey"
                                        :sort-order="sortOrder">
                                        <div class="flex items-start min-w-0" :class="getHeaderFlexClass(col)">
                                            <span class="wrap-break-word">
                                                {{ col.label }}
                                                <span v-if="col.sortable !== false && sortKey === col.key"
                                                    class="inline-flex align-middle">
                                                    <svg v-if="sortOrder === 'asc'" class="w-3 h-3" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M5 15l7-7 7 7" />
                                                    </svg>
                                                    <svg v-else-if="sortOrder === 'desc'" class="w-3 h-3" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </span>
                                                <span v-else-if="col.sortable !== false"
                                                    class="inline-flex align-middle opacity-30">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                                    </svg>
                                                </span>
                                            </span>
                                        </div>
                                    </slot>
                                </th>
                            </template>
                        </tr>
                    </thead>

                    <tbody>
                        <!-- Loading state -->
                        <tr v-if="loading">
                            <td :colspan="columns.length"
                                class="py-12 text-center border border-gray-300 dark:border-gray-800 border-l-0 border-r-0 border-b-0">
                                <Loader2 class="w-6 h-6 animate-spin text-purple-500 mx-auto" />
                            </td>
                        </tr>

                        <!-- Data rows -->
                        <template v-else>
                            <tr v-for="(row, rowIndex) in paginatedRows" :key="rowIndex"
                                :data-row-id="getRowIdentifier(row)"
                                @mouseenter="emit('row-hover', row)"
                                @mouseleave="emit('row-leave', row)"
                                :ref="(el) => { if (isRowHighlighted(row)) setRowRef(el, getRowIdentifier(row)) }"
                                :class="[
                                    // optional custom row class (function or string)
                                    typeof rowClass === 'function' ? rowClass(row) : rowClass,
                                    onRowClick ? 'cursor-pointer' : '',
                                    !hasBgClass(row) ? 'even:bg-gray-50/70 dark:even:bg-gray-800/25 hover:bg-gray-50 dark:hover:bg-gray-800/50' : '',
                                    isRowHighlighted(row) ? 'highlighted-row' : '',
                                    'transition-colors'
                                ]">

                                <template v-for="(col, colIndex) in columns" :key="col.key">
                                <td v-if="shouldRenderCell(col, row, rowIndex)" :rowspan="getRowspan(col, row, rowIndex)" :class="[
                                    'py-1 px-2 align-top text-gray-700 dark:text-gray-300',
                                    'border border-gray-300 dark:border-gray-800',
                                    getCellAlignment(col, row[col.key]),
                                    col.bold ? 'font-semibold' : '',
                                    colIndex === 0 ? 'border-l-0' : '',
                                    colIndex === columns.length - 1 ? 'border-r-0' : '',
                                    rowIndex === paginatedRows.length - 1 ? 'border-b-0' : '',
                                    col.pinned ? ['sticky z-5', PINNED_EDGE, pinnedCellBg(row, rowIndex)] : '',
                                    col.cellClass || ''
                                ]" :style="pinStyle(col)" @click="handleRowClick(row, col.key)">

                                    <div class="wrap-break-word" :class="getCellContentClass(col, row[col.key])">
                                        <slot :name="col.key" :value="row[col.key]" :row="row">
                                            <span v-if="showSearch && searchQuery && row[col.key] != null && !isNumericCell(col, row[col.key])"
                                                v-html="highlight(String(row[col.key]))" />
                                            <span v-else :class="isNumericCell(col, row[col.key]) ? 'block text-right' : ''">
                                                {{ isNumericCell(col, row[col.key]) ? formatNepaliNumberForDisplay(row[col.key]) : row[col.key] ?? '—' }}
                                            </span>
                                        </slot>
                                    </div>
                                </td>
                                </template>
                            </tr>

                            <tr v-if="!paginatedRows || paginatedRows.length === 0">
                                <td :colspan="columns.length"
                                    class="py-8 text-center text-gray-400 dark:text-gray-600 border border-gray-300 dark:border-gray-800 border-l-0 border-r-0 border-b-0">
                                    {{ getEmptyMessage() }}
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <div v-if="paginate && totalPages > 1" class="border-t border-gray-300 dark:border-gray-800 px-3 py-2">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                        <span>Showing</span>
                        <span class="font-medium">{{ startIndex + 1 }}</span>
                        <span>to</span>
                        <span class="font-medium">{{ Math.min(endIndex, totalFiltered) }}</span>
                        <span>of</span>
                        <span class="font-medium">{{ totalFiltered }}</span>
                        <span>entries</span>
                    </div>

                    <div class="flex items-center gap-1">
                        <!-- First page -->
                        <button @click="goToPage(1)" :disabled="currentPage === 1"
                            class="p-1.5 rounded-lg text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                            :class="{ 'cursor-pointer': currentPage !== 1 }">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                            </svg>
                        </button>

                        <!-- Previous page -->
                        <button @click="goToPage(currentPage - 1)" :disabled="currentPage === 1"
                            class="p-1.5 rounded-lg text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                            :class="{ 'cursor-pointer': currentPage !== 1 }">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>

                        <!-- Page numbers -->
                        <div class="flex items-center gap-1 flex-wrap justify-center">
                            <template v-for="page in visiblePages" :key="page">
                                <button v-if="page !== '...'" @click="goToPage(page)"
                                    class="min-w-8 h-8 px-2 rounded-lg text-sm font-medium transition-colors"
                                    :class="currentPage === page
                                        ? 'bg-purple-600 text-white cursor-default'
                                        : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer'
                                        ">
                                    {{ page }}
                                </button>
                                <span v-else class="px-1 text-gray-500 dark:text-gray-400">...</span>
                            </template>
                        </div>

                        <!-- Next page -->
                        <button @click="goToPage(currentPage + 1)" :disabled="currentPage === totalPages"
                            class="p-1.5 rounded-lg text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                            :class="{ 'cursor-pointer': currentPage !== totalPages }">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
                        </button>

                        <!-- Last page -->
                        <button @click="goToPage(totalPages)" :disabled="currentPage === totalPages"
                            class="p-1.5 rounded-lg text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                            :class="{ 'cursor-pointer': currentPage !== totalPages }">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
 import { nextTick, onMounted, onUnmounted, ref, computed, watch } from 'vue'
import { Search as SearchIcon, Filter as FilterIcon, Trash as TrashIcon, Download as DownloadIcon, Loader2, ChevronsLeft, ChevronsRight } from 'lucide-vue-next'
import AppInput from './AppInput.vue'
import { exportCsv, exportExcel } from '@/composables/useTableExport'
import { formatNepaliNumberForDisplay } from '@/lib/numberFormatter'
import { headerRows } from '@/lib/tableHeader'

const props = defineProps({
    columns: {
        type: Array,
        required: true
    },
    rows: {
        type: Array,
        default: () => []
    },
    // true  → horizontal scrollbar, columns use their defined widths (px or %)
    // false → fits container, columns stretch to fill, width prop ignored
    scroll: {
        type: Boolean,
        default: false
    },
    // Whether to show the search input field
    showSearch: {
        type: Boolean,
        default: true
    },
    searchPlaceholder: {
        type: String,
        default: 'Search cases...'
    },
    // Whether to show date range filter
    showDateFilter: {
        type: Boolean,
        default: false
    },
    // Date column key to filter on
    dateColumnKey: {
        type: String,
        default: 'reg_date'
    },
    // Default from date (YYYY-MM-DD)
    defaultFrom: {
        type: String,
        default: ''
    },
    // Default to date (YYYY-MM-DD)
    defaultTo: {
        type: String,
        default: ''
    },
    // Default page size
    defaultPageSize: {
        type: Number,
        default: 10
    },
    // Whether to paginate rows (when false, hides pagination UI and shows all rows)
    paginate: {
        type: Boolean,
        default: true
    },
    // Whether to show the page size selector and pagination info in the header
    showPageSize: {
        type: Boolean,
        default: true
    },
    searchButton: {
        type: Boolean,
        default: false
    },
    serverSide: {
        type: Boolean,
        default: false
    },
    totalRows: {
        type: Number,
        default: 0
    },
    sortField: {
        type: String,
        default: "id",
    },
    sortDirection: {
        type: String,
        default: "asc",
    },
    onRowClick: { type: Function, default: null },
    rowClickExclude: { type: String, default: '' },
    // rowClass: optional function or string to apply custom classes to each <tr>
    rowClass: { type: [Function, String], default: null },
    // highlightRowId: claim_id or row identifier to highlight and scroll to
    highlightRowId: { type: [String, Number], default: null },
    loading: {
        type: Boolean,
        default: false
    },
    stickyHeader: {
        type: Boolean,
        default: true
    },
    // Max height of the table body area before it scrolls vertically
    maxHeight: {
        type: String,
        default: '70vh'
    },
    // Widths for column `size: 'small' | 'medium' | 'large'`. Override any/all, e.g. { large: '320px' }
    columnSizes: {
        type: Object,
        default: () => ({})
    },
    // Show the Export CSV button
    exportable: {
        type: Boolean,
        default: false
    },
    exportFileName: {
        type: String,
        default: 'export'
    },
    // serverSide only: async ({ search, from, to, sortBy, sortDirection }) => Array of ALL matching rows.
    // Without it, serverSide tables export only the rows currently on screen.
    exportFetcher: {
        type: Function,
        default: null
    },
})

const emit = defineEmits(['filter-change', 'page-change', 'search', 'sort-change', 'row-hover', 'row-leave'])

// Row highlighting state
const rowRefs = ref(new Map())
const highlightTimeout = ref(null)

const isRowHighlighted = (row) => {
    if (!props.highlightRowId) return false
    const rowId = getRowIdentifier(row)
    return String(rowId) === String(props.highlightRowId)
}

const setRowRef = (el, rowId) => {
    if (el) {
        rowRefs.value.set(rowId, el)
    } else {
        rowRefs.value.delete(rowId)
    }
}

const scrollToHighlightedRow = () => {
    if (!props.highlightRowId) return
    const rowId = String(props.highlightRowId)
    const rowEl = rowRefs.value.get(rowId)
    if (rowEl) {
        setTimeout(() => {
            rowEl.scrollIntoView({ behavior: 'smooth', block: 'center' })
        }, 100)
    }
}

watch(() => props.highlightRowId, (newId, oldId) => {
    if (newId && newId !== oldId) {
        // Clear previous timeout
        if (highlightTimeout.value) clearTimeout(highlightTimeout.value)
        // Scroll after a short delay to ensure DOM is updated
        setTimeout(scrollToHighlightedRow, 150)
        // Remove highlight after 5 seconds
        highlightTimeout.value = setTimeout(() => {
            // The parent should clear highlightRowId
        }, 5000)
    }
})

// Pagination state
const currentPage = ref(1)
const pageSize = ref(props.defaultPageSize)

const dateFrom = ref(props.defaultFrom || '')
const dateTo = ref(props.defaultTo || '')
const dateFromError = ref('')
const dateToError = ref('')
const isDateFilterActive = ref(false)

const validateDates = () => {
    let isValid = true
    dateFromError.value = ''
    dateToError.value = ''

    if (dateFrom.value && dateTo.value) {
        const fromDate = new Date(dateFrom.value)
        const toDate = new Date(dateTo.value)

        if (fromDate > toDate) {
            dateToError.value = 'To date must be after from date'
            isValid = false
        }
    }

    return isValid
}

const applyDateFilter = () => {
    if (!validateDates()) {
        return
    }

    isDateFilterActive.value = true
    resetPagination()
    emit('filter-change', { from: dateFrom.value, to: dateTo.value })
}

const clearDateFilter = () => {
    dateFrom.value = props.defaultFrom || ''
    dateTo.value = props.defaultTo || ''
    dateFromError.value = ''
    dateToError.value = ''
    isDateFilterActive.value = false
    resetPagination()
    emit('filter-change', { from: '', to: '', cleared: true })
}

const searchQuery = ref('')
const topScrollRef = ref(null)
const tableScrollRef = ref(null)
const tableRef = ref(null)
const tableScrollWidth = ref(0)
let tableResizeObserver = null

// Columns with `group` get a second header row (see lib/tableHeader). Only the first column can be pinned with these.
const headerCellRows = computed(() => headerRows(props.columns))
const isGroupedHeader = computed(() => headerCellRows.value.length > 1)

// Columns with `pinned: true` stay on the left during horizontal scroll (list them first).
const PINNED_EDGE = 'shadow-[inset_-1px_0_0_#d1d5db] dark:shadow-[inset_-1px_0_0_#1f2937]'
const pinnedOffsets = ref({})
const pinStyle = (col) => (col.pinned ? { left: `${pinnedOffsets.value[col.key] || 0}px` } : {})
// Pinned cells need an opaque background so scrolled cells don't show through.
const pinnedCellBg = (row, rowIndex) => {
    if (hasBgClass(row)) return 'bg-inherit'
    return rowIndex % 2 ? 'bg-gray-50 dark:bg-gray-800' : 'bg-white dark:bg-gray-900'
}
const updatePinnedOffsets = () => {
    const headers = tableRef.value?.tHead?.rows[0]?.cells
    if (!headers) return
    let left = 0
    const offsets = {}
    props.columns.forEach((col, index) => {
        if (!col.pinned || !headers[index]) return
        offsets[col.key] = left
        left += headers[index].offsetWidth
    })
    pinnedOffsets.value = offsets
}

const canScrollX = ref(false)
const atRightEnd = ref(false)
const updateScrollState = () => {
    const el = tableScrollRef.value
    if (!el) return
    canScrollX.value = el.scrollWidth > el.clientWidth + 1
    atRightEnd.value = el.scrollLeft >= el.scrollWidth - el.clientWidth - 1
}
const toggleScrollEnd = () => {
    const el = tableScrollRef.value
    if (el) el.scrollLeft = atRightEnd.value ? 0 : el.scrollWidth
}

const updateTableScrollWidth = async () => {
    await nextTick()
    const el = tableScrollRef.value
    // The top bar is wider than the table viewport (border, vertical scrollbar). Pad its spacer by
    // that difference so both have the same maximum scroll; otherwise syncing pulls the table back.
    tableScrollWidth.value = el ? el.scrollWidth + el.parentElement.offsetWidth - el.clientWidth : 0
}
const syncFromTop = () => {
    if (tableScrollRef.value) tableScrollRef.value.scrollLeft = topScrollRef.value?.scrollLeft || 0
}
const syncFromTable = () => {
    updateScrollState()
    if (topScrollRef.value) topScrollRef.value.scrollLeft = tableScrollRef.value?.scrollLeft || 0
}

onMounted(() => {
    updateTableScrollWidth()
    tableResizeObserver = new ResizeObserver(() => {
        updateTableScrollWidth()
        updatePinnedOffsets()
        updateScrollState()
    })
    if (tableRef.value) tableResizeObserver.observe(tableRef.value)
    if (tableScrollRef.value) tableResizeObserver.observe(tableScrollRef.value)
})
onUnmounted(() => tableResizeObserver?.disconnect())
watch(() => [props.rows, props.columns, props.loading], () => nextTick(updatePinnedOffsets), { flush: 'post' })

const filteredRows = computed(() => {
    if (props.serverSide) return props.rows
    let result = props.rows

    // Apply search filter
    if (props.showSearch && searchQuery.value.trim()) {
        const q = searchQuery.value.trim().toLowerCase()
        result = result.filter(row =>
            props.columns.some(col => {
                const val = row[col.key]
                if (val == null) return false
                return String(val).toLowerCase().includes(q)
            })
        )
    }

    // Apply date range filter
    if (props.showDateFilter && isDateFilterActive.value && (dateFrom.value || dateTo.value)) {
        result = result.filter(row => {
            const dateValue = row[props.dateColumnKey]
            if (!dateValue) return false

            const rowDate = new Date(dateValue)
            if (isNaN(rowDate.getTime())) return true // Skip invalid dates

            if (dateFrom.value && dateTo.value) {
                const fromDate = new Date(dateFrom.value)
                const toDate = new Date(dateTo.value)
                toDate.setHours(23, 59, 59, 999)
                return rowDate >= fromDate && rowDate <= toDate
            } else if (dateFrom.value) {
                const fromDate = new Date(dateFrom.value)
                return rowDate >= fromDate
            } else if (dateTo.value) {
                const toDate = new Date(dateTo.value)
                toDate.setHours(23, 59, 59, 999)
                return rowDate <= toDate
            }

            return true
        })
    }

    return result
})

const totalFiltered = computed(() => (props.serverSide ? props.totalRows : filteredRows.value.length))
const totalPages = computed(() => (props.paginate ? (Math.ceil(totalFiltered.value / pageSize.value) || 1) : 1))

const startIndex = computed(() => (currentPage.value - 1) * pageSize.value)
const endIndex = computed(() => startIndex.value + pageSize.value)

const paginatedRows = computed(() => {
    if (props.serverSide) return sortedRows.value
    if (!props.paginate) return sortedRows.value
    const start = startIndex.value
    const end = endIndex.value
    const sorted = sortedRows.value
    return sorted.slice(start, end)
})

const paginationInfo = computed(() => {
    if (totalFiltered.value === 0) return '0 of 0'
    const start = startIndex.value + 1
    const end = props.serverSide ? Math.min(startIndex.value + paginatedRows.value.length, totalFiltered.value) : Math.min(endIndex.value, totalFiltered.value)
    return `${start}-${end} of ${totalFiltered.value}`
})

// Reset to first page when data changes
watch([filteredRows, pageSize], () => {
    if (!props.serverSide) currentPage.value = 1
})

watch(pageSize, () => {
    if (props.serverSide) emit('page-change', { page: 1, pageSize: pageSize.value })
})

const resetPagination = () => {
    currentPage.value = 1
}

const goToPage = (page) => {
    if (page < 1 || page > totalPages.value) return
    currentPage.value = page
    emit('page-change', { page, pageSize: pageSize.value })
}

const submitSearch = () => {
    if (!props.searchButton) return
    emit('search', searchQuery.value.trim())
    currentPage.value = 1
}


// Visible page numbers with ellipsis
const visiblePages = computed(() => {
    const total = totalPages.value
    const current = currentPage.value
    const delta = 2
    const range = []
    const rangeWithDots = []
    let l

    for (let i = 1; i <= total; i++) {
        if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
            range.push(i)
        }
    }

    range.forEach((i) => {
        if (l) {
            if (i - l === 2) {
                rangeWithDots.push(l + 1)
            } else if (i - l !== 1) {
                rangeWithDots.push('...')
            }
        }
        rangeWithDots.push(i)
        l = i
    })

    return rangeWithDots
})

const getEmptyMessage = () => {
    if (props.showDateFilter && isDateFilterActive.value && (dateFrom.value || dateTo.value)) {
        if (searchQuery.value) {
            return `No results for "${searchQuery.value}" in the selected date range`
        }
        return 'No data available in the selected date range'
    }
    if (props.showSearch && searchQuery.value) {
        return `No results for "${searchQuery.value}"`
    }
    return 'No data available'
}

const highlight = (text) => {
    const q = searchQuery.value.trim()
    if (!q) return text
    const escaped = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
    return text.replace(
        new RegExp(`(${escaped})`, 'gi'),
        '<mark class="text-inherit bg-transparent">$1</mark>'
    )
}
const hasBgClass = (row) => {
    if (!props.rowClass) return false
    const res = typeof props.rowClass === 'function' ? props.rowClass(row) : props.rowClass
    return !!(res && (res.includes('bg-') || res.includes('dark:bg-')))
}

const getRowIdentifier = (row) => row?.claim_id ?? row?.claimId ?? row?.id ?? row?.client_id ?? ''

const DEFAULT_COLUMN_SIZES = { small: '80px', medium: '150px', large: '250px' }
const sizeMap = computed(() => ({ ...DEFAULT_COLUMN_SIZES, ...props.columnSizes }))

// Width priority:
//   1. col.width  (explicit px/%; only applied when `scroll` is true, as before)
//   2. col.size   ('small' | 'medium' | 'large' -> widths from the `columnSizes` prop; applied in both modes)
const colStyle = (col) => {
    if (props.scroll && col.width) return { width: col.width }
    const size = col.size && sizeMap.value[col.size]
    if (size) return { width: size, minWidth: size }
    return {}
}

const getHeaderAlignment = (col) => {
    const align = col.headerAlign || col.align || 'left'
    return align === 'right' ? 'text-right' : align === 'center' ? 'text-center' : 'text-left'
}

const getHeaderFlexClass = (col) => {
    const align = col.headerAlign || col.align || 'left'
    return align === 'right' ? 'justify-end' : align === 'center' ? 'justify-center' : 'justify-start'
}

const getCellAlignment = (col, value) => {
    if (isNumericCell(col, value)) return 'text-right'
    const align = col.cellAlign || col.align || 'left'
    return align === 'right' ? 'text-right' : align === 'center' ? 'text-center' : 'text-left'
}

const getCellContentClass = (col, value) => {
    if (isNumericCell(col, value)) return 'flex justify-end'
    const align = col.cellAlign || col.align || 'left'
    return align === 'right' ? 'flex justify-end' : align === 'center' ? 'flex justify-center' : ''
}

const shouldRenderCell = (col, row, rowIndex) => {
    if (!col.rowspanKey) return true
    const previous = paginatedRows.value[rowIndex - 1]
    return rowIndex === 0 || String(previous?.[col.rowspanKey]) !== String(row[col.rowspanKey])
}

const getRowspan = (col, row, rowIndex) => {
    if (!col.rowspanKey || !shouldRenderCell(col, row, rowIndex)) return undefined
    const groupValue = String(row[col.rowspanKey])
    let count = 0
    for (let index = rowIndex; index < paginatedRows.value.length; index += 1) {
        if (String(paginatedRows.value[index]?.[col.rowspanKey]) !== groupValue) break
        count += 1
    }
    return count || 1
}

const contactColumnPattern = /(?:phone|mobile|contact|telephone|fax|(?:^|[^a-z])tel(?:$|[^a-z]))/i
const identifierColumnPattern = /(?:^|[\s_-])(id|code|no|number|serial|year)(?:$|[\s_-])/i
const numericValuePattern = /^[-+]?\d[\d,]*(?:\.\d+)?$/

const isNumericColumn = (column) => {
    const description = `${column.key || ''} ${column.label || ''}`
    if (contactColumnPattern.test(description) || identifierColumnPattern.test(description)) return false
    return column.numeric === true || column.type === 'number'
}

const isNumericCell = (column, value) => {
    if (column.numeric === false || column.type === 'tel') return false
    if (isNumericColumn(column)) return true

    const description = `${column.key || ''} ${column.label || ''}`
    if (contactColumnPattern.test(description) || identifierColumnPattern.test(description)) return false
    if (typeof value === 'number') return Number.isFinite(value)

    return /amount|premium|loss|rate|percent|percentage|quantity|qty|total|sum insured|insured value/i.test(description) &&
        typeof value === 'string' &&
        numericValuePattern.test(value.trim())
}

const sortKey = ref(props.sortField)
const sortOrder = ref(props.sortDirection)

watch(() => props.sortField, (value) => {
    sortKey.value = value
})

watch(() => props.sortDirection, (value) => {
    sortOrder.value = value
})

const sortData = (data, key, order) => {
    if (!order || !key) return data

    return [...data].sort((a, b) => {
        let aVal = a[key]
        let bVal = b[key]

        if (aVal == null) return order === 'asc' ? 1 : -1
        if (bVal == null) return order === 'asc' ? -1 : 1

        // Date column detection
        const isDateCol =
            key.includes('date') ||
            key.includes('Date') ||
            (/^\d{4}-\d{2}-\d{2}/.test(String(aVal)) && /^\d{4}-\d{2}-\d{2}/.test(String(bVal)))

        if (isDateCol) {
            const dA = new Date(aVal)
            const dB = new Date(bVal)
            if (!isNaN(dA) && !isNaN(dB)) return order === 'asc' ? dA - dB : dB - dA
        }

        // Numeric
        const nA = parseFloat(aVal)
        const nB = parseFloat(bVal)
        if (!isNaN(nA) && !isNaN(nB) && String(aVal).trim() !== '' && String(bVal).trim() !== '') {
            return order === 'asc' ? nA - nB : nB - nA
        }

        // Generic date fallback
        const dA = new Date(aVal)
        const dB = new Date(bVal)
        if (!isNaN(dA) && !isNaN(dB)) return order === 'asc' ? dA - dB : dB - dA

        // String
        return order === 'asc'
            ? String(aVal).toLowerCase().localeCompare(String(bVal).toLowerCase())
            : String(bVal).toLowerCase().localeCompare(String(aVal).toLowerCase())
    })
}

// sortedRows operates on already-filtered data
const sortedRows = computed(() => {
    if (!sortKey.value || !sortOrder.value) return filteredRows.value
    const col = props.columns.find(c => c.key === sortKey.value)
    if (col?.sortFunction) return col.sortFunction([...filteredRows.value], sortOrder.value)
    return sortData(filteredRows.value, sortKey.value, sortOrder.value)
})
const clearSearch = () => {
    searchQuery.value = ''
    currentPage.value = 1
    if (props.searchButton) {
        emit('search', '')
    }
}
const exporting = ref('') // '' | 'csv' | 'excel'

const exportButtons = [
    {
        id: 'csv',
        label: 'CSV',
        class: 'bg-sky-50 text-sky-700 hover:bg-sky-100 dark:bg-sky-900/30 dark:text-sky-400 dark:hover:bg-sky-900/50',
    },
    {
        id: 'excel',
        label: 'Excel',
        class: 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-400 dark:hover:bg-emerald-900/50',
    },
]

const handleExport = async (format) => {
    if (exporting.value) return
    exporting.value = format
    try {
        let rows
        if (props.serverSide && props.exportFetcher) {
            rows = await props.exportFetcher({
                search: searchQuery.value.trim(),
                from: isDateFilterActive.value ? dateFrom.value : '',
                to: isDateFilterActive.value ? dateTo.value : '',
                sortBy: sortKey.value,
                sortDirection: sortOrder.value,
            })
        } else {
            // client-side: full filtered + sorted set; serverSide fallback: current page only
            rows = sortedRows.value
        }
        if (format === 'excel') {
            await exportExcel(props.columns, rows || [], props.exportFileName, isNumericCell)
        } else {
            exportCsv(props.columns, rows || [], props.exportFileName)
        }
    } catch (e) {
        console.error(`${format} export failed`, e)
    } finally {
        exporting.value = ''
    }
}

const handleSort = (key) => {
    if (sortKey.value === key) {
        if (sortOrder.value === 'asc') sortOrder.value = 'desc'
        else if (sortOrder.value === 'desc') { sortOrder.value = null; sortKey.value = null }
        else sortOrder.value = 'asc'
    } else {
        sortKey.value = key
        sortOrder.value = 'asc'
    }
    // Reset to first page when sorting
    currentPage.value = 1

    if (props.serverSide) {
        emit('sort-change', {
            sortBy: sortKey.value,
            sortDirection: sortOrder.value,
        })
    }
}

// Watch for search query changes to reset pagination
watch(searchQuery, () => {
    if (!props.serverSide) currentPage.value = 1
})

const handleRowClick = (row, colKey) => {
    if (colKey === props.rowClickExclude) return
    if (props.onRowClick) props.onRowClick(row)
}

defineExpose({
    resetSort: () => { sortKey.value = null; sortOrder.value = null },
    setSort: (key, order = 'asc') => { sortKey.value = key; sortOrder.value = order },
    clearSearch: () => { searchQuery.value = '' },
    clearDateFilter: () => { clearDateFilter() },
    applyDateFilter: () => { applyDateFilter() },
    resetPagination: () => { resetPagination() },
    goToPage: (page) => { goToPage(page) }
})
</script>

<style scoped>
.highlighted-row {
    animation: highlight-blink 2s ease-in-out 3;
    background-color: rgba(99, 102, 241, 0.2) !important;
}

:deep(.dark) .highlighted-row {
    background-color: rgba(99, 102, 241, 0.3) !important;
}

@keyframes highlight-blink {
    0%, 100% {
        background-color: rgba(99, 102, 241, 0.2);
    }
    50% {
        background-color: rgba(99, 102, 241, 0.4);
    }
}
</style>
