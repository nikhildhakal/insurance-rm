<template>
  <div class="space-y-3">
    <AppCard title="Premium Collection" subtitle="Approved policies, with or without a generated tax invoice.">
      <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
        <div class="flex flex-wrap items-end gap-3">
          <div v-if="isAdmin" class="w-full sm:w-28"><AppSelect v-model="fiscalYearFilter" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select Fiscal Year" /></div>
          <div class="w-36 shrink-0"><AppInput v-model="dateFrom" type="date" label="From" :min="dateMin" :max="dateMax" /></div>
          <div class="w-36 shrink-0"><AppInput v-model="dateTo" type="date" label="To" :min="dateMin" :max="dateMax" /></div>
          <div class="w-full sm:w-56"><AppSelect v-model="departmentFilter" label="Department" :options="departmentOptions" placeholder="All Departments" /></div>
          <div class="flex-1 min-w-[12rem]"><AppSelect v-model="productFilter" label="Class" :options="productOptions" placeholder="All Classes" /></div>
          <div class="w-full sm:w-56"><AppSelect v-model="branchFilter" label="Branch" :options="branchOptions" placeholder="All Branches" /></div>
          <div class="ml-auto flex flex-wrap items-center gap-3">
            <div class="flex gap-2">
              <AppButton variant="primary" size="sm" :loading="loading" @click="applyFilters">Filter</AppButton>
              <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Showing tax invoices generated from {{ dateFrom ? formatAdDate(dateFrom) : 'all time' }} to {{ dateTo ? formatAdDate(dateTo) : 'today' }}.
            </p>
          </div>
        </div>
      </div>
      <div class="mb-3 flex gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-900" role="tablist" aria-label="Premium collection status">
        <button type="button" role="tab" :aria-selected="activeTab === 'remaining'" @click="selectTab('remaining')"
          :class="activeTab === 'remaining' ? 'bg-white text-indigo-700 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
          class="rounded-lg px-4 py-2 text-sm font-medium transition-colors">Remaining</button>
        <button type="button" role="tab" :aria-selected="activeTab === 'collected'" @click="selectTab('collected')"
          :class="activeTab === 'collected' ? 'bg-white text-indigo-700 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
          class="rounded-lg px-4 py-2 text-sm font-medium transition-colors">Collected</button>
      </div>
      <AppTable ref="tableRef" :columns="columns" :rows="rows" :loading="loading" :show-search="true" :search-button="true"
        search-placeholder="Search invoice, debit note, customer..." :paginate="true" :server-side="true"
        :total-rows="total" sort-field="id" sort-direction="desc" :sticky-header="true"
        max-height="calc(100vh - 10rem)" @search="searchRows" @page-change="changePage">
        <template #tax_invoice_number="{ row }"><span class="font-mono">{{ row.tax_invoice_number || '—' }}</span></template>
        <template #document_no="{ row }"><span class="font-mono">{{ row.document_no || '—' }}</span></template>
        <template #policy_type="{ row }">{{ policyTypeLabel(row.policy_type, row.endorsement_type) }}</template>
        <template #premium_amount="{ row }">{{ money(row.premium_amount) }}</template>
        <template #total_amount="{ row }">{{ money(row.total_amount) }}</template>
        <template #status_label="{ row }">
          <span :class="row.receipt_no ? 'bg-green-50 text-green-700' : row.tax_invoice_generated_at ? 'bg-amber-50 text-amber-700' : 'bg-sky-50 text-sky-700'" class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs">{{ row.receipt_no || row.tax_invoice_generated_at ? row.status_label : 'Approved' }}</span>
        </template>
        <template #actions="{ row }"><AppButton size="sm" variant="outline" :color="row.receipt_no ? 'green' : 'indigo'" class="whitespace-nowrap" :class="row.receipt_no ? 'hover:!bg-green-600 hover:!text-white' : 'hover:!bg-indigo-600 hover:!text-white'" @click="collectRow = row; row.receipt_no ? (receiptOpen = true) : (collectOpen = true)">{{ row.receipt_no ? (row.premium_collection?.with_tax_invoice ? 'View Tax Invoice & Receipt' : 'View Receipt') : row.tax_invoice_generated_at ? 'Collect Premium' : 'Collect Premium with Tax Invoice' }}</AppButton></template>
      </AppTable>
    </AppCard>

    <PremiumReceiptModal v-model="receiptOpen" :row="collectRow" />
    <PremiumCollectForm v-model="collectOpen" :row="collectRow" :fiscal-year="selectedFiscalYear?.fiscal_year || ''" @save="saveCollection" />
  </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onActivated, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import PremiumReceiptModal from '@/components/underwriting/PremiumReceiptModal.vue'
import PremiumCollectForm from '@/components/underwriting/PremiumCollectForm.vue'
import { usePolicyLookups } from '@/composables/usePolicyLookups'
import { useAuthStore } from '@/stores/auth'

defineOptions({ name: '/underwriting/premium-collection/premium-collection' })
const auth = useAuthStore()
const policyTypeLabels = {
  fresh_policy: 'Fresh Policy',
  renewal_policy: 'Renewal Policy',
  additional_policy: 'Additional Endorsement',
  refund_policy: 'Refund Endorsement',
  cancellation_policy: 'Cancellation Endorsement',
  nil_endorsement: 'Nil Endorsement',
  ownership_transfer: 'Ownership Transfer',
}
const policyTypeLabel = (value, endorsementType) => {
  if (!value) return 'Fresh Policy'
  if (value === 'endorsement') return endorsementType === 'nil_endorsement' ? 'Nil Endorsement' : 'Endorsement'
  return policyTypeLabels[value] || '—'
}
const columns = [
  { key: 'tax_invoice_number', label: 'Tax Invoice No.' }, { key: 'policy_number', label: 'Policy No.' }, { key: 'document_no', label: 'Document No.' },
  { key: 'client_name', label: 'Customer' }, { key: 'product_name', label: 'Class' },
  { key: 'policy_type', label: 'Policy Type', sortable: false },
  { key: 'premium_amount', label: 'Premium' }, { key: 'total_amount', label: 'Total' },
  { key: 'status_label', label: 'Status' }, { key: 'actions', label: 'Actions', sortable: false },
]
const rows = ref([]), loading = ref(false), total = ref(0), page = ref(1), pageSize = ref(10), search = ref('')
const activeTab = ref('remaining')
const tableRef = ref(null)
const branches = ref([]), fiscalYears = ref([]), defaultFiscalYearId = ref('')
const { products, loadProducts } = usePolicyLookups()
const toDateInput = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
const defaultTo = toDateInput(new Date())
const dateFrom = ref('2025-01-01'), dateTo = ref(defaultTo)
const fiscalYearFilter = ref(''), departmentFilter = ref(''), productFilter = ref(''), branchFilter = ref('')
const isAdmin = computed(() => {
  const roles = [auth.user?.role, ...(auth.user?.role_names || [])]
    .filter(Boolean)
    .map(role => String(role).toLowerCase())
  return roles.some(role => ['admin', 'super_admin'].includes(role))
})
const selectedFiscalYear = computed(() => {
  const yearId = isAdmin.value ? fiscalYearFilter.value : defaultFiscalYearId.value
  return fiscalYears.value.find(year => String(year.id) === String(yearId)) || null
})
const dateMin = computed(() => selectedFiscalYear.value?.start_date?.slice(0, 10) || '')
const dateMax = computed(() => selectedFiscalYear.value?.end_date?.slice(0, 10) || '')
const selectedFiscalYearId = computed(() => selectedFiscalYear.value?.id ?? null)
const fiscalYearDateRanges = new Map()
const mounted = ref(false)
let resettingFilters = false
const fiscalYearOptions = computed(() => fiscalYears.value.map(year => ({ value: year.id, label: `${year.fiscal_year}` })))
const branchOptions = computed(() => branches.value.map(branch => ({
  value: branch.id,
  label: branch.code ? `${branch.name} (${branch.code})` : branch.name,
})))
const departmentOptions = computed(() => {
  const seen = new Set()
  return products.value.filter(product => {
    if (seen.has(product.department_id)) return false
    seen.add(product.department_id)
    return true
  }).map(product => ({
    value: product.department_id,
    label: product.department?.name || product.department_name || 'Department',
  }))
})
const productOptions = computed(() => products.value
  .filter(product => !departmentFilter.value || String(product.department_id) === String(departmentFilter.value))
  .map(product => ({ value: product.id, label: product.product_name })))
const collectOpen = ref(false), collectRow = ref(null), receiptOpen = ref(false)
const money = value => Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

function clampDateToFiscalYear(value, year) {
  let date = value || ''
  const min = year?.start_date?.slice(0, 10) || ''
  const max = year?.end_date?.slice(0, 10) || ''

  if (min && (!date || date < min)) date = min
  if (max && (!date || date > max)) date = max
  return date
}

function defaultDateRangeForFiscalYear(year) {
  const start = year?.start_date?.slice(0, 10)
  const end = year?.end_date?.slice(0, 10)
  if (start && end) {
    const today = toDateInput(new Date())
    return { from: start, to: today >= start && today <= end ? today : end }
  }

  const from = clampDateToFiscalYear(defaultTo, year)
  const to = clampDateToFiscalYear(defaultTo, year)
  return from <= to ? { from, to } : { from: to, to: from }
}

watch(selectedFiscalYearId, (yearId, previousYearId) => {
  if (previousYearId && !resettingFilters) {
    fiscalYearDateRanges.set(String(previousYearId), { from: dateFrom.value, to: dateTo.value })
  }
  resettingFilters = false

  if (!yearId) return

  const year = fiscalYears.value.find(item => String(item.id) === String(yearId))
  const range = fiscalYearDateRanges.get(String(yearId)) || defaultDateRangeForFiscalYear(year)
  dateFrom.value = clampDateToFiscalYear(range.from, year)
  dateTo.value = clampDateToFiscalYear(range.to, year)
  if (dateFrom.value > dateTo.value) dateTo.value = year?.end_date?.slice(0, 10) || dateFrom.value

  if (mounted.value) {
    page.value = 1
    load()
  }
})

const load = async () => {
  loading.value = true
  try {
    const { data } = await api.get('/api/tax-invoices', { params: {
      page: page.value, per_page: pageSize.value, search: search.value || undefined,
      fiscal_year_id: (isAdmin.value ? fiscalYearFilter.value : defaultFiscalYearId.value) || undefined,
      department_id: departmentFilter.value || undefined,
      product_id: productFilter.value || undefined,
      branch_id: branchFilter.value || undefined,
      collection_status: activeTab.value,
      from: dateFrom.value || undefined, to: dateTo.value || undefined,
    } })
    rows.value = data.data || []; total.value = data.total || rows.value.length
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to load tax invoices') }
  finally { loading.value = false }
}
const searchRows = value => { search.value = typeof value === 'string' ? value : value?.query || ''; page.value = 1; load() }
const changePage = ({ page: nextPage, pageSize: nextSize }) => { page.value = nextPage; pageSize.value = nextSize; load() }
const selectTab = tab => {
  if (activeTab.value === tab) return
  activeTab.value = tab
  page.value = 1
  tableRef.value?.resetPagination?.()
  load()
}
const applyFilters = () => { page.value = 1; load() }
const resetFilters = () => {
  const defaultYearId = defaultFiscalYearId.value ? String(defaultFiscalYearId.value) : ''
  const currentYearId = selectedFiscalYearId.value ? String(selectedFiscalYearId.value) : ''
  const fiscalYearChanged = Boolean(defaultYearId && currentYearId !== defaultYearId)
  const defaultYear = fiscalYears.value.find(year => String(year.id) === defaultYearId)
  const defaultRange = defaultDateRangeForFiscalYear(defaultYear)

  if (fiscalYearChanged) resettingFilters = true
  if (defaultYearId) fiscalYearDateRanges.delete(defaultYearId)
  fiscalYearFilter.value = defaultYearId
  dateFrom.value = defaultRange.from
  dateTo.value = defaultRange.to
  departmentFilter.value = ''
  productFilter.value = ''
  branchFilter.value = ''
  search.value = ''
  tableRef.value?.clearSearch?.()
  page.value = 1
  if (!fiscalYearChanged) load()
}
const loadBranches = async () => {
  try {
    const { data } = await api.get('/api/dashboard/branch-options')
    branches.value = data.data || []
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load branches')
  }
}
const loadFiscalYears = async () => {
  try {
    const { data } = await api.get('/api/policy/fiscal-years')
    fiscalYears.value = data.data || []
    defaultFiscalYearId.value = data.default_fiscal_year_id || ''
    fiscalYearFilter.value = defaultFiscalYearId.value ? String(defaultFiscalYearId.value) : ''
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load fiscal years')
  }
}
watch(departmentFilter, () => {
  const matchingProducts = products.value.filter(product => String(product.department_id) === String(departmentFilter.value))
  productFilter.value = matchingProducts.length === 1 ? matchingProducts[0].id : ''
  if (matchingProducts.length === 1) applyFilters()
})
watch(productFilter, value => { if (value) applyFilters() })
const saveCollection = async payload => {
  try {
    if (collectRow.value && !collectRow.value.tax_invoice_generated_at) await api.post(`/api/tax-invoices/${collectRow.value.id}/generate`)
    const { data } = await api.post('/api/premium-collections', payload)
    toast.success(`Premium collected. Receipt No: ${data.receipt_no}`)
    collectOpen.value = false
    await load()
  } catch (e) {
    toast.error(e.response?.data?.message || 'Could not save premium collection.')
  }
}
onMounted(async () => {
  await Promise.allSettled([loadProducts(), loadBranches(), loadFiscalYears()])
  await load()
  mounted.value = true
})
onActivated(() => { if (mounted.value) load() })
</script>
