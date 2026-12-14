<template>
    <AppLayout>
        <div class="space-y-6 text-gray-900 dark:text-white">
            <!-- Header Banner -->
            <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight md:text-3xl">Dynamic Summary Report Builder</h1>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Configure advanced filters one-by-one. The live table and Excel sheet will dynamically display only your selected filter fields.</p>
                    </div>
                </div>
            </div>

            <!-- Modern Compact Filters Bar -->
            <div class="bg-gradient-to-r from-white via-slate-50 to-white dark:from-gray-900 dark:via-gray-900 dark:to-gray-800 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-sm p-4">

                <!-- Header -->
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                Filters
                            </h3>
                        </div>

                        <span
                            v-if="selectedSectors.length"
                            class="inline-flex items-center px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 text-xs font-semibold"
                        >
                            {{ selectedSectors.length }} Active
                        </span>
                    </div>

                    <button
                        v-if="selectedSectors.length > 0"
                        @click="resetAllFilters"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 dark:bg-red-900/20 dark:hover:bg-red-900/30 text-red-600 dark:text-red-400 text-xs font-semibold transition"
                    >
                        ✕ Reset All
                    </button>
                </div>

                <!-- Primary Controls -->
                <div class="flex flex-wrap items-end gap-4">

                    <!-- From Date -->
                    <div class="flex flex-col gap-1 min-w-[160px]">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                            From
                        </label>

                        <input
                            v-model="filters.from_date"
                            type="date"
                            @change="onFilterChange"
                            class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:focus:ring-indigo-900 transition"
                        />
                    </div>

                    <!-- To Date -->
                    <div class="flex flex-col gap-1 min-w-[160px]">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                            To
                        </label>

                        <input
                            v-model="filters.to_date"
                            type="date"
                            @change="onFilterChange"
                            class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:focus:ring-indigo-900 transition"
                        />
                    </div>

                    <!-- Divider -->
                    <div class="hidden lg:block h-10 w-px bg-gray-200 dark:bg-gray-700"></div>

                    <!-- Add Filter -->
                    <div class="flex flex-col gap-1 flex-1 min-w-[220px]">
                        <label class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider">
                            + Add Filter
                        </label>

                        <select
                            @change="addFilter"
                            class="h-10 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-white dark:bg-gray-900 px-3 text-sm font-medium text-gray-700 dark:text-gray-200 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:focus:ring-indigo-900 cursor-pointer"
                        >
                            <option value="" disabled selected>
                                Choose a filter...
                            </option>

                            <option
                                v-for="opt in unselectedFilters"
                                :key="opt.key"
                                :value="opt.key"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                </div>

                <!-- Active Filters -->
                <div v-if="selectedSectors.length" class="mt-4 border-t border-gray-200 dark:border-gray-700 pt-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">

                        <div
                            v-for="sector in selectedSectors"
                            :key="sector"
                            class="relative bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl p-3 shadow-sm hover:shadow-md transition"
                        >

                            <!-- Remove -->
                            <button
                                @click="deselectIndicator(sector)"
                                class="absolute top-2 right-2 text-gray-400 hover:text-red-500"
                            >
                                ✕
                            </button>

                            <!-- Label -->
                            <label
                                class="block text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-2"
                            >
                                {{ getFilterLabel(sector) }}
                            </label>

                            <!-- Select -->
                            <select
                                v-if="getFilterType(sector) === 'select'"
                                v-model="filters[sector]"
                                @change="onFilterChange"
                                class="w-full h-9 rounded-lg border border-gray-200 dark:border-gray-700 px-3"
                            >
                                <option value="">All</option>
                                <option
                                    v-for="o in getFilterOptions(sector)"
                                    :key="o.value"
                                    :value="o.value"
                                >
                                    {{ o.label }}
                                </option>
                            </select>

                            <!-- Range -->
                            <div
                                v-else-if="getFilterType(sector) === 'range'"
                                class="space-y-2"
                            >
                                <input
                                    v-model.number="filters[sector + '_min']"
                                    type="number"
                                    :placeholder="getFilterPlaceholderMin(sector)"
                                    @input="onFilterChange"
                                    class="w-full h-10 rounded-lg border border-gray-200 dark:border-gray-700 px-3"
                                />

                                <input
                                    v-model.number="filters[sector + '_max']"
                                    type="number"
                                    :placeholder="getFilterPlaceholderMax(sector)"
                                    @input="onFilterChange"
                                    class="w-full h-10 rounded-lg border border-gray-200 dark:border-gray-700 px-3"
                                />
                            </div>

                            <!-- Date -->
                            <input
                                v-else-if="getFilterType(sector) === 'date'"
                                v-model="filters[sector]"
                                type="date"
                                @change="onFilterChange"
                                class="w-full h-10 rounded-lg border border-gray-200 dark:border-gray-700 px-3"
                            />

                            <!-- Searchable Dropdown -->
                            <AppDatalistInput
                                v-else-if="['surveyor_name', 'workshop_name'].includes(sector)"
                                v-model="filters[sector]"
                                :list-id="`${sector}-options`"
                                :options="getSearchableOptions(sector)"
                                option-label="label"
                                option-value="value"
                                :placeholder="getFilterPlaceholder(sector)"
                                @update:modelValue="onFilterChange"
                            />

                            <!-- Text -->
                            <input
                                v-else
                                v-model="filters[sector]"
                                :type="getFilterType(sector)"
                                :placeholder="getFilterPlaceholder(sector)"
                                @input="onFilterChange"
                                class="w-full h-10 rounded-lg border border-gray-200 dark:border-gray-700 px-3"
                            />

                        </div>
                    </div>
                </div>
            </div>

            <!-- LIVE DYNAMIC TABLE DISPLAY -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold">Matching Claims ({{ totalCount }})</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Live view showing only your chosen column fields.</p>
                    </div>
                    <AppButton
                        @click="exportExcel"
                        variant="primary"
                        :loading="exporting"
                        :disabled="selectedFields.length === 0"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 font-bold text-xs uppercase tracking-wider cursor-pointer shadow-lg"
                    >
                        Export Excel
                    </AppButton>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800/40 text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                            <tr>
                                <th
                                    v-for="field in selectedFields"
                                    :key="field.key"
                                    class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider"
                                >
                                    {{ field.label }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td :colspan="Math.max(1, selectedFields.length)" class="px-6 py-12 text-center">
                                    <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-indigo-500 border-t-transparent"></div>
                                </td>
                            </tr>
                            <tr v-else-if="claimsList.length === 0">
                                <td :colspan="Math.max(1, selectedFields.length)" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No matching claims found. Try adjusting your active filters.
                                </td>
                            </tr>
                            <tr v-else-if="selectedFields.length === 0">
                                <td class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No columns selected. Please choose filters to show corresponding data columns.
                                </td>
                            </tr>
                            <tr
                                v-else
                                v-for="item in claimsList"
                                :key="item.id"
                                class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/50 dark:hover:bg-gray-800/30 text-sm text-gray-700 dark:text-gray-300"
                            >
                                <td
                                    v-for="field in selectedFields"
                                    :key="field.key"
                                    class="px-6 py-4 whitespace-nowrap"
                                >
                                    <template v-if="['claimed_amount', 'quotation_amount', 'assessed_amount', 'settled_amount', 'estimated_loss'].includes(field.key)">
                                        {{ formatCurrency(item[field.key]) }}
                                    </template>
                                    <template v-else>
                                        {{ item[field.key] }}
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Controls -->
                <div v-if="!loading && claimsList.length > 0 && lastPage > 1" class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Rows per page:</span>
                        <select
                            v-model="perPage"
                            @change="() => { currentPage = 1; fetchSummaryData(); }"
                            class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-indigo-500 cursor-pointer"
                        >
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-1">
                        <button
                            @click="setPage(currentPage - 1)"
                            :disabled="currentPage === 1"
                            class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800/50 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                        >
                            Previous
                        </button>
                        <button
                            v-for="p in pageNumbers"
                            :key="p"
                            @click="setPage(p)"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer',
                                currentPage === p
                                    ? 'bg-indigo-600 text-white font-bold'
                                    : 'border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800/50'
                            ]"
                        >
                            {{ p }}
                        </button>
                        <button
                            @click="setPage(currentPage + 1)"
                            :disabled="currentPage === lastPage"
                            class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800/50 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppDatalistInput from '@/components/ui/AppDatalistInput.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

// Active filter keys
const selectedSectors = ref([])
const surveyorOptions = ref([])
const workshopOptions = ref([])

// Dynamic filters configuration
const availableFilters = [
    // 1. Critical Identifiers
    { key: 'claim_no', label: 'Claim Number', type: 'text', placeholder: 'CLM-000001...' },
    { key: 'policy_no', label: 'Policy Number', type: 'text', placeholder: 'Search policy no...' },
    { key: 'client_name', label: 'Customer Name', type: 'text', placeholder: 'Search name...' },
    { key: 'vehicle_no', label: 'Vehicle Registration No', type: 'text', placeholder: 'Search vehicle no...' },
    { key: 'chassis_no', label: 'Chassis Number', type: 'text', placeholder: 'Chassis VIN...' },
    { key: 'engine_no', label: 'Engine Number', type: 'text', placeholder: 'Engine no...' },
    { key: 'incident_date', label: 'Incident Date', type: 'date' },

    // 2. Financial Metrics (Ranges) & Damage
    { key: 'damage_type', label: 'Damage Type', type: 'select', options: [
        { value: 'od', label: 'Own Damage (OD)' },
        { value: 'tp', label: 'Third Party (TP)' },
        { value: 'od_tp', label: 'OD & TP' }
    ] },
    { key: 'claimed_amount', label: 'Claimed Amount (NPR)', type: 'range', placeholderMin: 'Min NPR...', placeholderMax: 'Max NPR...' },
    { key: 'assessed_amount', label: 'Assessed Amount (NPR)', type: 'range', placeholderMin: 'Min NPR...', placeholderMax: 'Max NPR...' },
    { key: 'quotation_amount', label: 'Quotation Amount (NPR)', type: 'range', placeholderMin: 'Min NPR...', placeholderMax: 'Max NPR...' },
    { key: 'settled_amount', label: 'Settled Amount (NPR)', type: 'range', placeholderMin: 'Min NPR...', placeholderMax: 'Max NPR...' },

    // 3. Workshop & Entities
    { key: 'workshop_name', label: 'Workshop Name', type: 'text', placeholder: 'Search workshop name...' },
    { key: 'workshop_location', label: 'Workshop Location', type: 'text', placeholder: 'Location search...' },
    { key: 'workshop_type', label: 'Workshop Type', type: 'select', options: [
        { value: 'authorized', label: 'Authorized Dealer' },
        { value: 'local', label: 'Local Workshop' },
        // { value: 'others', label: 'Others' }
    ] },
    { key: 'surveyor_name', label: 'Surveyor Name', type: 'text', placeholder: 'Search surveyor name...' },
    { key: 'insurer_name', label: 'Insurer Name', type: 'text', placeholder: 'Insurer name...' },

    // 4. Incident & Location Details
    { key: 'reason_of_loss', label: 'Reason of Loss', type: 'text', placeholder: 'Reason...' },
    { key: 'place_of_incident', label: 'Incident Location', type: 'text', placeholder: 'Incident location...' },
    { key: 'survey_place', label: 'Place of Survey', type: 'text', placeholder: 'Survey place...' },
    { key: 'district', label: 'Policy District / City', type: 'text', placeholder: 'District or city...' },

    // 5. Vehicle / Policy Details
    { key: 'make_model', label: 'Vehicle Make / Model', type: 'text', placeholder: 'Make or model...' },
    { key: 'manufactured_year', label: 'Mfg Year', type: 'number', placeholder: 'Exact year...' },
    { key: 'vehicle_type', label: 'Vehicle Type / Use', type: 'select', options: [
        { value: 'private', label: 'Private' },
        { value: 'public', label: 'Public / Commercial' },
        // { value: 'government', label: 'Government' },
        // { value: 'others', label: 'Others' }
    ] },
    { key: 'loading_capacity', label: 'Loading Capacity', type: 'text', placeholder: 'Capacity...' },
    { key: 'horsepower', label: 'Horsepower', type: 'text', placeholder: 'HP...' },
    { key: 'condition', label: 'Vehicle Condition', type: 'text', placeholder: 'e.g. Good...' },
    { key: 'no_of_cylinders', label: 'No of Cylinders', type: 'number', placeholder: 'Cylinders...' },
    { key: 'risk_covered', label: 'Risk Covered', type: 'text', placeholder: 'Risk...' },

    // 6. Additional Driver/Owner Identifiers
    { key: 'driver_name', label: 'Driver Name', type: 'text', placeholder: 'Driver name...' },
    { key: 'license_no', label: 'License Number', type: 'text', placeholder: 'License no...' },
    { key: 'license_category', label: 'License Category', type: 'text', placeholder: 'e.g. B, A...' },
    { key: 'owner_name', label: 'Vehicle Owner Name', type: 'text', placeholder: 'Owner name...' },
    { key: 'client_email', label: 'Customer Email', type: 'text', placeholder: 'Email lookup...' }
]

// Unselected filters computed
const unselectedFilters = computed(() => {
    return availableFilters.filter(opt => !selectedSectors.value.includes(opt.key))
})

// Dynamic columns computed from selected indicators
const selectedFields = computed(() => {
    return selectedSectors.value.map(key => {
        const found = availableFilters.find(f => f.key === key)
        return {
            key: key,
            label: found ? found.label : key
        }
    })
})

// Add dynamic filter card
const addFilter = (e) => {
    const key = e.target.value
    if (key && !selectedSectors.value.includes(key)) {
        selectedSectors.value.push(key)
        e.target.value = ""
        fetchSummaryData()
    }
}

// Deselect and clear card parameters
const deselectIndicator = (key) => {
    selectedSectors.value = selectedSectors.value.filter(s => s !== key)
    if (getFilterType(key) === 'range') {
        filters.value[key + '_min'] = null
        filters.value[key + '_max'] = null
    } else {
        filters.value[key] = ""
    }
    fetchSummaryData()
}

// Helpers for card lookups
const getFilterLabel = (key) => availableFilters.find(f => f.key === key)?.label || key
const getFilterType = (key) => availableFilters.find(f => f.key === key)?.type || 'text'
const getFilterPlaceholder = (key) => availableFilters.find(f => f.key === key)?.placeholder || ''
const getFilterPlaceholderMin = (key) => availableFilters.find(f => f.key === key)?.placeholderMin || 'Min...'
const getFilterPlaceholderMax = (key) => availableFilters.find(f => f.key === key)?.placeholderMax || 'Max...'
const getFilterOptions = (key) => availableFilters.find(f => f.key === key)?.options || []
const getSearchableOptions = (key) => {
    if (key === 'surveyor_name') return surveyorOptions.value
    if (key === 'workshop_name') return workshopOptions.value
    return []
}

// Pinned Dates & Dynamic Filter values
const filters = ref({
    from_date: '',
    to_date: '',
    claim_no: '',
    client_name: '',
    policy_no: '',
    vehicle_type: '',
    workshop_type: '',
    workshop_name: '',
    workshop_location: '',
    make_model: '',
    manufactured_year: null,
    chassis_no: '',
    engine_no: '',
    license_no: '',
    district: '',
    place_of_incident: '',
    client_email: '',
    damage_type: '',
    surveyor_name: '',
    insurer_name: '',
    vehicle_no: '',
    owner_name: '',
    driver_name: '',
    license_category: '',
    reason_of_loss: '',
    survey_place: '',
    loading_capacity: '',
    horsepower: '',
    condition: '',
    no_of_cylinders: null,
    risk_covered: '',
    claimed_amount_min: null,
    claimed_amount_max: null,
    quotation_amount_min: null,
    quotation_amount_max: null,
    settled_amount_min: null,
    settled_amount_max: null,
    assessed_amount_min: null,
    assessed_amount_max: null,
    incident_date: ''
})

// UI data states
const loading = ref(false)
const exporting = ref(false)
const totalCount = ref(0)
const claimsList = ref([])
const financials = ref({
    total_claims: 0,
    total_claimed: 0,
    total_assessed: 0,
    total_paid: 0
})

// Pagination reactive state
const currentPage = ref(1)
const perPage = ref(25)
const lastPage = ref(1)

// Computed page range to display
const pageNumbers = computed(() => {
    const pages = []
    const range = 2
    for (let i = Math.max(1, currentPage.value - range); i <= Math.min(lastPage.value, currentPage.value + range); i++) {
        pages.push(i)
    }
    return pages
})

const setPage = (page) => {
    if (page >= 1 && page <= lastPage.value) {
        currentPage.value = page
        fetchSummaryData()
    }
}

// Default date ranges setup
const initializeDates = () => {
    const to = new Date()
    const from = new Date()
    from.setFullYear(to.getFullYear() - 1)
    
    filters.value.from_date = from.toISOString().split('T')[0]
    filters.value.to_date = to.toISOString().split('T')[0]
}

const normalizeOptionLabel = (value) => String(value || '').trim()

const dedupeOptions = (rows, labelKey = 'name') => {
    const seen = new Set()
    return rows
        .map(row => normalizeOptionLabel(row?.[labelKey]))
        .filter(Boolean)
        .filter(label => {
            const key = label.toLowerCase()
            if (seen.has(key)) return false
            seen.add(key)
            return true
        })
        .map(label => ({ label, value: label }))
        .sort((a, b) => a.label.localeCompare(b.label))
}

const fetchAllPages = async (url, params = {}) => {
    const rows = []
    let page = 1
    let lastPage

    do {
        const { data } = await api.get(url, { params: { ...params, page } })
        const pageRows = Array.isArray(data?.data) ? data.data : []
        rows.push(...pageRows)
        lastPage = Number(data?.last_page || 1)
        page += 1
    } while (page <= lastPage)

    return rows
}

const fetchDropdownOptions = async () => {
    try {
        const [surveyors, inHouseSurveyors, workshopResponse] = await Promise.all([
            fetchAllPages('/api/surveyors', { per_page: 1000 }),
            fetchAllPages('/api/in-house-surveyors', { per_page: 1000 }),
            api.get('/api/workshops')
        ])

        surveyorOptions.value = dedupeOptions([...surveyors, ...inHouseSurveyors], 'name')
        workshopOptions.value = dedupeOptions(Array.isArray(workshopResponse?.data?.data) ? workshopResponse.data.data : [], 'name')
    } catch (error) {
        console.error('Failed to load report dropdown options:', error)
    }
}

// Reset filters back to default
const resetAllFilters = () => {
    selectedSectors.value = []
    filters.value = {
        from_date: '',
        to_date: '',
        claim_no: '',
        client_name: '',
        policy_no: '',
        vehicle_type: '',
        workshop_type: '',
        workshop_name: '',
        workshop_location: '',
        make_model: '',
        manufactured_year: null,
        chassis_no: '',
        engine_no: '',
        license_no: '',
        district: '',
        place_of_incident: '',
        client_email: '',
        damage_type: '',
        surveyor_name: '',
        insurer_name: '',
        vehicle_no: '',
        owner_name: '',
        driver_name: '',
        license_category: '',
        reason_of_loss: '',
        survey_place: '',
        loading_capacity: '',
        horsepower: '',
        condition: '',
        no_of_cylinders: null,
        risk_covered: '',
        claimed_amount_min: null,
        claimed_amount_max: null,
        quotation_amount_min: null,
        quotation_amount_max: null,
        settled_amount_min: null,
        settled_amount_max: null,
        assessed_amount_min: null,
        assessed_amount_max: null
    }
    currentPage.value = 1
    initializeDates()
    void fetchSummaryData()
}

// Debounce trigger helper
let debounceTimer = null
const onFilterChange = () => {
    currentPage.value = 1
    clearTimeout(debounceTimer)
    debounceTimer = setTimeout(() => {
        fetchSummaryData()
    }, 450)
}

// Fetch summaries and claims list
const fetchSummaryData = async () => {
    loading.value = true
    try {
        const params = {
            from_date: filters.value.from_date,
            to_date: filters.value.to_date,
            page: currentPage.value,
            per_page: perPage.value
        }

        // Only pass active indicators parameter values
        selectedSectors.value.forEach(key => {
            if (getFilterType(key) === 'range') {
                if (filters.value[key + '_min'] !== null && filters.value[key + '_min'] !== '') {
                    params[key + '_min'] = filters.value[key + '_min']
                }
                if (filters.value[key + '_max'] !== null && filters.value[key + '_max'] !== '') {
                    params[key + '_max'] = filters.value[key + '_max']
                }
            } else {
                if (filters.value[key] !== null && filters.value[key] !== '') {
                    params[key] = filters.value[key]
                }
            }
        })

        const { data } = await api.get('/api/reports/dynamic-summary', { params })
        
        totalCount.value = data.count
        financials.value = data.summary
        claimsList.value = data.data || []
        currentPage.value = data.meta?.current_page || 1
        lastPage.value = data.meta?.last_page || 1
    } catch (e) {
        console.error(e)
        toast.error('Failed to update live report filters')
    } finally {
        loading.value = false
    }
}

// Dynamic Client-side Excel Export using ExcelJS
const exportExcel = async () => {
    if (exporting.value) return
    
    // Check if total count exceeds 1000 and warn user
    if (totalCount.value > 1000) {
        const confirmExport = confirm(`You are about to export ${totalCount.value} rows. This client-side export may take several seconds and temporarily freeze the page. Do you want to proceed?`);
        if (!confirmExport) return;
    }
    
    exporting.value = true
    
    try {
        // Fetch all matching records from the server for export using the per_page=all parameter
        const params = {
            from_date: filters.value.from_date,
            to_date: filters.value.to_date,
            per_page: 'all'
        }

        // Only pass active indicators parameter values
        selectedSectors.value.forEach(key => {
            if (getFilterType(key) === 'range') {
                if (filters.value[key + '_min'] !== null && filters.value[key + '_min'] !== '') {
                    params[key + '_min'] = filters.value[key + '_min']
                }
                if (filters.value[key + '_max'] !== null && filters.value[key + '_max'] !== '') {
                    params[key + '_max'] = filters.value[key + '_max']
                }
            } else {
                if (filters.value[key] !== null && filters.value[key] !== '') {
                    params[key] = filters.value[key]
                }
            }
        })

        const { data } = await api.get('/api/reports/dynamic-summary', { params })
        const allClaims = data.data || []

        /*
         * INTERIM APPROACH (Client-side ExcelJS Export with >1000-row Confirmation):
         * As we uninstalled phpspreadsheet on the backend to avoid server-side memory bottlenecks
         * and dependency overhead, we perform the XLSX compilation in the browser.
         * To prevent high memory utilization, we check the total count and warn the user.
         */
        const { default: ExcelJS } = await import('exceljs')
        const workbook = new ExcelJS.Workbook()
        const ws = workbook.addWorksheet('Dynamic Report')

        // Build columns dynamically
        ws.columns = selectedFields.value.map(field => {
            let width = 18
            if (['client_name', 'workshop_name', 'workshop_location', 'surveyor_name', 'owner_name', 'driver_name', 'reason_of_loss', 'survey_place'].includes(field.key)) {
                width = 25
            } else if (['manufactured_year', 'no_of_cylinders', 'license_category'].includes(field.key)) {
                width = 12
            }
            return {
                header: field.label,
                key: field.key,
                width: width
            }
        })

        // Insert Title and Period at Row 1
        const fStrDisplay = filters.value.from_date || 'N/A'
        const tStrDisplay = filters.value.to_date || 'N/A'
        const incidentDateDisplay = filters.value.incident_date || null
        const periodLabel = incidentDateDisplay
            ? `Incident Date: ${incidentDateDisplay}`
            : `Claim Registration Period: ${fStrDisplay} to ${tStrDisplay}`
        ws.insertRow(1, [`Dynamic Summary Report | ${periodLabel}`])
        ws.mergeCells(1, 1, 1, Math.max(3, selectedFields.value.length))
        ws.getRow(1).font = { name: 'Arial', size: 12, bold: true }
        ws.getRow(1).alignment = { horizontal: 'center', vertical: 'middle' }
        
        // Blank row at Row 2
        ws.insertRow(2, [])

        // Set columns headers manually at Row 3
        const headerRow = selectedFields.value.map(f => f.label)
        ws.getRow(3).values = headerRow
        ws.getRow(3).font = { bold: true, name: 'Arial', size: 11 }

        // Populate table claims rows starting from Row 4
        allClaims.forEach((item, idx) => {
            const rowData = {}
            selectedFields.value.forEach(field => {
                let val = item[field.key]
                if (['claimed_amount', 'quotation_amount', 'assessed_amount', 'settled_amount', 'estimated_loss'].includes(field.key)) {
                    rowData[field.key] = val !== null && val !== undefined ? Number(val) : 0
                } else {
                    rowData[field.key] = val ?? 'N/A'
                }
            })
            
            const row = ws.getRow(idx + 4)
            selectedFields.value.forEach((field, colIdx) => {
                row.getCell(colIdx + 1).value = rowData[field.key]
            })
        })

        // Apply currency formatting to numeric columns
        selectedFields.value.forEach((field, colIdx) => {
            if (['claimed_amount', 'quotation_amount', 'assessed_amount', 'settled_amount', 'estimated_loss'].includes(field.key)) {
                ws.getColumn(colIdx + 1).numFmt = '"NPR " #,##0.00'
                ws.getColumn(colIdx + 1).alignment = { horizontal: 'right' }
            }
        })

        const buffer = await workbook.xlsx.writeBuffer()
        const blob = new Blob([buffer], {
            type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        })
        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        
        const fStr = filters.value.from_date ? filters.value.from_date.replace(/-/g, '') : ''
        const tStr = filters.value.to_date ? filters.value.to_date.replace(/-/g, '') : ''
        link.download = `dynamic_screener_${fStr}_to_${tStr}.xlsx`
        
        document.body.appendChild(link)
        link.click()
        document.body.removeChild(link)
        URL.revokeObjectURL(url)

        toast.success(`Exported ${claimsList.value.length} claims successfully`)
    } catch (e) {
        console.error(e)
        toast.error('Excel file generation failed')
    } finally {
        exporting.value = false
    }
}

// Currency format utility
const formatCurrency = (val) => {
    if (val === null || val === undefined || isNaN(val)) return 'NPR 0.00'
    return 'NPR ' + Number(val).toLocaleString(undefined, { 
        minimumFractionDigits: 2, 
        maximumFractionDigits: 2 
    })
}

// Mount hook
onMounted(() => {
    initializeDates()
    void fetchDropdownOptions()
    void fetchSummaryData()
})

// Unmount hook - clear debounce timer to prevent memory leaks
onUnmounted(() => {
    if (debounceTimer) {
        clearTimeout(debounceTimer)
    }
})
</script>
