<template>
    <app-layout>
        <div class="workshop-page">
            <!-- Filter bar -->
            <AppCard title="Price History" class="mb-2">
                <div class="flex flex-col gap-4 md:flex-row md:flex-wrap md:items-end">
                    <div class="relative flex-1 min-w-[180px]">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <span class="mr-1">🏢</span> Company Name
                        </label>
                        <input v-model="companySearch" @focus="openCombo = 'company'" @input="onCompanyInput"
                            class="w-full pr-10 px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-colors duration-200"
                            type="text" placeholder="Search company..." />
                        <span class="pointer-events-none absolute right-3 top-[42px] text-gray-400">▾</span>
                        <div v-if="openCombo === 'company'"
                            class="absolute left-0 right-0 z-20 mt-1 max-h-60 overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
                            <div v-if="optionLoading.company" class="px-3 py-2 text-sm text-gray-500">Loading...</div>
                            <button v-for="c in filteredCompanies" :key="c.id" @mousedown.prevent="selectCompany(c)"
                                class="block w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                {{ c.name }}
                            </button>
                            <div v-if="!optionLoading.company && filteredCompanies.length === 0"
                                class="px-3 py-2 text-sm text-gray-500">No matches</div>
                        </div>
                    </div>

                    <div class="relative flex-1 min-w-[180px]">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <span class="mr-1">🚗</span> Model Name
                        </label>
                        <input v-model="modelSearch" @focus="openCombo = 'model'" @input="onModelInput"
                            :disabled="!filters.company_id"
                            class="w-full pr-10 px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-colors duration-200 disabled:bg-gray-100 dark:disabled:bg-gray-700 disabled:text-gray-400 dark:disabled:text-gray-500"
                            type="text" placeholder="Search model..." />
                        <span class="pointer-events-none absolute right-3 top-[42px] text-gray-400">▾</span>
                        <div v-if="openCombo === 'model'"
                            class="absolute left-0 right-0 z-20 mt-1 max-h-60 overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
                            <div v-if="optionLoading.model" class="px-3 py-2 text-sm text-gray-500">Loading...</div>
                            <button v-for="m in filteredModels" :key="m.id" @mousedown.prevent="selectModel(m)"
                                class="block w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                {{ m.name }}
                            </button>
                            <div v-if="!optionLoading.model && filteredModels.length === 0"
                                class="px-3 py-2 text-sm text-gray-500">No matches</div>
                        </div>
                    </div>

                    <div class="relative flex-1 min-w-[180px]">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <span class="mr-1">📅</span> Year
                        </label>
                        <input v-model="yearSearch" @focus="openCombo = 'year'" @input="onYearInput"
                            :disabled="!filters.company_id"
                            class="w-full pr-10 px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-colors duration-200 disabled:bg-gray-100 dark:disabled:bg-gray-700 disabled:text-gray-400 dark:disabled:text-gray-500"
                            type="text" placeholder="Search year..." />
                        <span class="pointer-events-none absolute right-3 top-[42px] text-gray-400">▾</span>
                        <div v-if="openCombo === 'year'"
                            class="absolute left-0 right-0 z-20 mt-1 max-h-60 overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
                            <div v-if="optionLoading.year" class="px-3 py-2 text-sm text-gray-500">Loading...</div>
                            <button v-for="y in filteredYears" :key="y" @mousedown.prevent="selectYear(y)"
                                class="block w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                {{ y }}
                            </button>
                            <div v-if="!optionLoading.year && filteredYears.length === 0"
                                class="px-3 py-2 text-sm text-gray-500">No matches</div>
                        </div>
                    </div>

                    <div class="relative flex-1 min-w-[180px]">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <span class="mr-1">⚙️</span> Item Name
                        </label>
                        <input v-model="itemSearch" @focus="openCombo = 'item'" @input="onItemInput"
                            class="w-full pr-10 px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-colors duration-200"
                            type="text" placeholder="Search item..." />
                        <span class="pointer-events-none absolute right-3 top-[42px] text-gray-400">▾</span>
                        <div v-if="openCombo === 'item'"
                            class="absolute left-0 right-0 z-20 mt-1 max-h-60 overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
                            <div v-if="optionLoading.item" class="px-3 py-2 text-sm text-gray-500">Loading...</div>
                            <button v-for="i in filteredItems" :key="i.id" @mousedown.prevent="selectItem(i)"
                                class="block w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                {{ i.name }}
                            </button>
                            <div v-if="!optionLoading.item && filteredItems.length === 0"
                                class="px-3 py-2 text-sm text-gray-500">No matches</div>
                        </div>
                    </div>

                    <div class="relative flex-1 min-w-[180px]">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <span class="mr-1">📍</span> Location
                        </label>
                        <input v-model="locationSearch" @focus="openCombo = 'location'" @input="onLocationInput"
                            class="w-full pr-10 px-3 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-colors duration-200"
                            type="text" placeholder="Search location..." />
                        <span class="pointer-events-none absolute right-3 top-[42px] text-gray-400">▾</span>
                        <div v-if="openCombo === 'location'"
                            class="absolute left-0 right-0 z-20 mt-1 max-h-60 overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
                            <div v-if="optionLoading.location" class="px-3 py-2 text-sm text-gray-500">Loading...</div>
                            <button v-for="loc in filteredLocations" :key="loc" @mousedown.prevent="selectLocation(loc)"
                                class="block w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                {{ loc }}
                            </button>
                            <div v-if="!optionLoading.location && filteredLocations.length === 0"
                                class="px-3 py-2 text-sm text-gray-500">No matches</div>
                        </div>
                    </div>

                    <button @click="search" :disabled="searchLoading" class="cursor-pointer px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg 
                           transition-all duration-200 disabled:opacity-60 disabled:cursor-not-allowed
                           focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                        <span v-if="searchLoading">Searching…</span>
                        <span v-else>🔍 Search</span>
                    </button>
                </div>
            </AppCard>

            <!-- Results -->
            <AppCard header="none">
                <div class="py-1 border-b border-gray-200 dark:border-gray-700">
                    <p class="text-xs text-gray-600 dark:text-gray-400 md:text-sm">
                        <strong>Company:</strong> {{ activeLabels.company }} |
                        <strong>Model:</strong> {{ activeLabels.model }} |
                        <strong>Year:</strong> {{ activeLabels.year }} |
                        <strong>Item:</strong> {{ activeLabels.item }} |
                        <strong>Location:</strong> {{ activeLabels.location }}
                    </p>
                </div>

                <div v-if="searchLoading" class="py-12 text-center text-gray-500 dark:text-gray-400">
                    Loading...
                </div>

                <div v-else-if="error" class="py-12 text-center text-red-600 dark:text-red-400">
                    {{ error }}
                </div>

                <div v-else-if="records.length === 0 && searched"
                    class="py-12 text-center text-gray-500 dark:text-gray-400">
                    No records found for the selected filters.
                </div>

                <div v-else-if="records.length > 0">
                    <AppTable :columns="columns" :rows="records" :show-search="false" :scroll="false" sortField="date"
                        sortDirection="desc">
                        <template #workshop_name="{ row }">
                            {{ row.workshop?.name }}
                        </template>
                        <template #workshop_location="{ row }">
                            {{ row.workshop?.location }}
                        </template>
                        <template #item_name="{ row }">
                            {{ row.item?.name }}
                        </template>
                        <template #quantity="{ row }">
                            {{ row.quantity }}
                        </template>
                        <template #rate="{ row }">
                            {{ formatCurrency(row.rate) }}
                        </template>
                        <template #quotation_amount="{ row }">
                            {{ formatCurrency(row.quotation_amount) }}
                        </template>
                        <template #assessed_amount="{ row }">
                            {{ formatCurrency(row.assessed_amount) }}
                        </template>
                        <template #date="{ row }">
                            {{ formatDate(row.date) }}
                        </template>
                        <template #bill_type="{ row }">
                            <span :class="['badge', row.bill_type]">{{ row.bill_type?.toUpperCase() }}</span>
                        </template>
                        <template #workshop_type="{ row }">
                            {{ row.workshop?.type }}
                        </template>
                        <template #remarks="{ row }">
                            {{ row.remarks }}
                        </template>
                    </AppTable>
                </div>
            </AppCard>
        </div>
    </app-layout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, reactive, computed, onMounted } from 'vue'
import AppCard from '../ui/AppCard.vue'
import AppTable from '../ui/AppTable.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import api from '@/lib/axios'

const BASE = '/api/market'

// State
const companies = ref([])
const models = ref([])
const years = ref([])
const items = ref([])
const locations = ref([])
const records = ref([])
const searchLoading = ref(false)
const error = ref(null)
const searched = ref(false)
const openCombo = ref(null)
const optionLoading = reactive({
    company: false,
    model: false,
    year: false,
    item: false,
    location: false,
})
const companySearch = ref('')
const modelSearch = ref('')
const yearSearch = ref('')
const itemSearch = ref('')
const locationSearch = ref('')

const filters = reactive({
    company_id: '',
    model_id: '',
    year: '',
    item_id: '',
    location: '',
})

// Table columns configuration
const columns = [
    { key: 'workshop_name', label: 'Workshop Name', sortable: true, width: '200px' },
    { key: 'workshop_location', label: 'Location', sortable: true, width: '150px' },
    { key: 'item_name', label: 'Item Name', sortable: true, width: '180px' },
    { key: 'quantity', label: 'Quantity', align: 'right', width: '100px' },
    { key: 'rate', label: 'Rate', align: 'right', width: '120px' },
    { key: 'quotation_amount', label: 'Quotation Amount', align: 'right', width: '140px' },
    { key: 'assessed_amount', label: 'Assessed Amount', align: 'right', width: '140px' },
    { key: 'date', label: 'Date', sortable: true, width: '120px' },
    { key: 'bill_type', label: 'Bill Type', width: '100px' },
    { key: 'workshop_type', label: 'Workshop Type', width: '130px' },
    { key: 'remarks', label: 'Remarks', width: '200px' }
]

// Computed labels for the results summary line
const activeLabels = computed(() => ({
    company: companies.value.find(c => c.id == filters.company_id)?.name || 'All',
    model: models.value.find(m => m.id == filters.model_id)?.name || 'All',
    year: filters.year || 'All',
    item: items.value.find(i => i.id == filters.item_id)?.name || 'All',
    location: filters.location || 'All',
}))

const filteredCompanies = computed(() => filterList(companies.value, companySearch.value, 'name'))
const filteredModels = computed(() => filterList(models.value, modelSearch.value, 'name'))
const filteredYears = computed(() => filterList(years.value.map(y => ({ value: String(y) })), yearSearch.value, 'value').map(y => y.value))
const filteredItems = computed(() => filterList(items.value, itemSearch.value, 'name'))
const filteredLocations = computed(() =>
    filterList(locations.value.map(l => ({ value: l })), locationSearch.value, 'value').map(l => l.value)
)

function filterList(list, query, key) {
    const q = query.trim().toLowerCase()
    if (!q) return list
    return list.filter(item => String(item[key] ?? '').toLowerCase().includes(q))
}

function onCompanyInput() {
    openCombo.value = 'company'
    filters.company_id = ''
    filters.model_id = ''
    filters.year = ''
    filters.item_id = ''
    filters.location = ''
    modelSearch.value = ''
    yearSearch.value = ''
    itemSearch.value = ''
    locationSearch.value = ''
    models.value = []
    years.value = []
}

function onModelInput() {
    openCombo.value = 'model'
    filters.model_id = ''
    filters.year = ''
    filters.item_id = ''
    filters.location = ''
    yearSearch.value = ''
    itemSearch.value = ''
    locationSearch.value = ''
    years.value = []
}

function onYearInput() {
    openCombo.value = 'year'
    filters.year = ''
    filters.item_id = ''
    filters.location = ''
    itemSearch.value = ''
    locationSearch.value = ''
}

function onItemInput() {
    openCombo.value = 'item'
    filters.item_id = ''
}

function onLocationInput() {
    openCombo.value = 'location'
    filters.location = ''
}

function selectCompany(company) {
    filters.company_id = company.id
    companySearch.value = company.name
    openCombo.value = null
    onCompanyChange()
}

function selectModel(model) {
    filters.model_id = model.id
    modelSearch.value = model.name
    openCombo.value = null
    onModelChange()
}

function selectYear(year) {
    filters.year = String(year)
    yearSearch.value = String(year)
    openCombo.value = null
    onYearChange()
}

function selectItem(item) {
    filters.item_id = item.id
    itemSearch.value = item.name
    openCombo.value = null
}

function selectLocation(loc) {
    filters.location = loc
    locationSearch.value = loc
    openCombo.value = null
}

async function loadModels() {
    if (!filters.company_id) {
        models.value = []
        return
    }
    optionLoading.model = true
    try {
        const { data } = await api.get(`${BASE}/models`, { params: { company_id: filters.company_id } })
        models.value = data
    } finally {
        optionLoading.model = false
    }
}

async function loadYears() {
    if (!filters.company_id) {
        years.value = []
        return
    }
    optionLoading.year = true
    try {
        const params = { company_id: filters.company_id }
        if (filters.model_id) params.model_id = filters.model_id
        const { data } = await api.get(`${BASE}/years`, { params })
        years.value = data
    } finally {
        optionLoading.year = false
    }
}

async function loadItems() {
    optionLoading.item = true
    try {
        const params = {}
        if (filters.company_id) params.company_id = filters.company_id
        if (filters.model_id) params.model_id = filters.model_id
        if (filters.year) params.year = filters.year
        const { data } = await api.get(`${BASE}/items`, { params })
        items.value = data
    } finally {
        optionLoading.item = false
    }
}


async function loadRecords() {
    searchLoading.value = true
    error.value = null
    searched.value = true
    try {
        const params = {}
        if (filters.company_id) params.company_id = filters.company_id
        if (filters.model_id) params.model_id = filters.model_id
        if (filters.year) params.year = filters.year
        if (filters.item_id) params.item_id = filters.item_id
        if (filters.location) params.location = filters.location
        const { data } = await api.get(`${BASE}/records`, { params })
        records.value = data
    } catch (err) {
        error.value = err.response?.data?.message || 'Failed to load records. Please try again.'
        records.value = []
    } finally {
        searchLoading.value = false
    }
}

onMounted(async () => {
    try {
        optionLoading.company = true
        optionLoading.item = true
        const [companiesRes, itemsRes, recordsRes, locationsRes] = await Promise.all([
            api.get(`${BASE}/companies`),
            api.get(`${BASE}/items`),
            api.get(`${BASE}/records`),
            api.get(`${BASE}/locations`),
        ])
        companies.value = companiesRes.data
        items.value = itemsRes.data
        records.value = recordsRes.data
        locations.value = locationsRes.data
        searched.value = true
    } catch (err) {
        console.error('Failed to load initial data:', err)
        error.value = 'Failed to load filter options'
    } finally {
        optionLoading.company = false
        optionLoading.item = false
    }
})

async function onCompanyChange() {
    filters.model_id = ''
    filters.year = ''
    filters.item_id = ''
    filters.location = ''
    models.value = []
    years.value = []
    modelSearch.value = ''
    yearSearch.value = ''
    itemSearch.value = ''
    locationSearch.value = ''
    try {
        await Promise.all([loadModels(), loadYears(), loadItems()])
    } catch (err) {
        console.error('Failed to load company-linked options:', err)
    }
}

async function onModelChange() {
    filters.year = ''
    filters.item_id = ''
    filters.location = ''
    years.value = []
    yearSearch.value = ''
    itemSearch.value = ''
    locationSearch.value = ''
    try {
        await Promise.all([loadYears(), loadItems()])
    } catch (err) {
        console.error('Failed to load years:', err)
    }
}

async function onYearChange() {
    filters.item_id = ''
    filters.location = ''
    itemSearch.value = ''
    locationSearch.value = ''
    try {
        await loadItems()
    } catch (err) {
        console.error('Failed to load items:', err)
    }
}

async function search() {
    await loadRecords()
}

function formatCurrency(val) {
    if (val == null || val === '') return '—'
    return Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2 })
}

function formatDate(val) {
    if (!val) return '—'
    return formatAdDate(val)
}
</script>

<style scoped>
@reference "../../assets/main.css";

.badge {
    @apply inline-block px-2 py-1 rounded-full text-xs font-bold uppercase;
}

.badge.pan {
    @apply bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300;
}

.badge.vat {
    @apply bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300;
}
</style>

<style scoped>
@reference "../../assets/main.css";






.badge {
    @apply inline-block px-2 py-1 rounded-full text-xs font-bold uppercase;
}

.badge.pan {
    @apply bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300;
}

.badge.vat {
    @apply bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300;
}
</style>
