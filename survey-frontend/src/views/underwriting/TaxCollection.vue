<template>
  <div class="space-y-3">
    <AppCard title="Tax Invoices" subtitle="Tax invoices generated when an approved debit note becomes a policy invoice.">
      <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
        <div class="flex flex-wrap items-end gap-3">
          <div v-if="isAdmin" class="w-full sm:w-28"><AppSelect v-model="fiscalYearFilter" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select Fiscal Year" /></div>
          <div class="w-36 shrink-0"><AppInput v-model="dateFrom" type="date" label="From" :min="dateMin" :max="dateMax" /></div>
          <div class="w-36 shrink-0"><AppInput v-model="dateTo" type="date" label="To" :min="dateMin" :max="dateMax" /></div>
          <div class="w-full sm:w-56"><AppSelect v-model="departmentFilter" label="Department" :options="departmentOptions" placeholder="All Departments" /></div>
          <div class="flex-1 min-w-[12rem]"><AppSelect v-model="productFilter" label="Class" :options="productOptions" placeholder="All Classes" /></div>
          <div class="w-full sm:w-56"><AppSelect v-model="branchFilter" label="Branch" :options="branchOptions" placeholder="All Branches" /></div>
          <div class="w-full sm:w-48"><AppSelect v-model="policyTypeFilter" label="Policy Type" :options="policyTypeOptions" placeholder="All Types" /></div>
          <div class="ml-auto flex flex-wrap items-center gap-3">
            <div class="flex gap-2">
              <AppButton variant="primary" size="sm" :loading="loading" @click="applyFilters">Filter</AppButton>
              <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Showing approved policies from {{ dateFrom ? formatAdDate(dateFrom) : 'all time' }} to {{ dateTo ? formatAdDate(dateTo) : 'today' }}.
            </p>
          </div>
        </div>
      </div>
      <div class="mb-3 flex gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-900" role="tablist" aria-label="Tax invoice status">
        <button type="button" role="tab" :aria-selected="activeTab === 'remaining'" @click="selectTab('remaining')"
          :class="activeTab === 'remaining' ? 'bg-white text-indigo-700 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
          class="rounded-lg px-4 py-2 text-sm font-medium transition-colors">Remaining</button>
        <button type="button" role="tab" :aria-selected="activeTab === 'generated'" @click="selectTab('generated')"
          :class="activeTab === 'generated' ? 'bg-white text-indigo-700 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
          class="rounded-lg px-4 py-2 text-sm font-medium transition-colors">Generated</button>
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
          <div class="flex flex-wrap gap-1">
            <span :class="row.tax_invoice_generated_at ? 'bg-green-50 text-green-700' : 'bg-sky-50 text-sky-700'" class="rounded-full px-2 py-0.5 text-xs">{{ row.tax_invoice_generated_at ? 'Generated' : 'Remaining' }}</span>
          </div>
        </template>
        <template #actions="{ row }"><AppButton size="sm" variant="secondary" @click="openInvoice(row.document_no)">View</AppButton></template>
      </AppTable>
    </AppCard>

    <AppTeleport v-model="viewOpen" title="Tax Invoice" size="lg">
      <div class="space-y-3">
        <p v-if="sourceError" class="text-sm text-red-600">{{ sourceError }}</p>
        <p v-if="finding" class="text-sm text-slate-500">Loading tax invoice...</p>
        <div v-if="source" class="rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700">
          <div class="grid gap-2 sm:grid-cols-2">
            <p><span class="text-slate-500">Debit Note:</span> <strong>{{ source.document_no }}</strong></p>
            <p><span class="text-slate-500">Customer:</span> <strong>{{ source.client?.name || '—' }}</strong></p>
            <p><span class="text-slate-500">Policy:</span> <strong>{{ source.policy_number || '—' }}</strong></p>
            <p><span class="text-slate-500">Status:</span> <strong :class="source.is_approved ? 'text-green-600' : 'text-amber-600'">{{ source.is_approved ? (source.tax_invoice_generated_at ? 'Tax invoice generated' : 'Approved — yet to generate') : 'Not approved yet' }}</strong></p>
          </div>
          <div v-if="source.is_approved" class="mt-4 overflow-x-auto rounded bg-slate-100 p-3 dark:bg-slate-950">
            <div class="tax-invoice-preview mx-auto w-[210mm] bg-white text-gray-950 shadow"><TaxInvoice :data="invoiceData" /></div>
          </div>
        </div>
      </div>
      <template #footer>
        <AppButton variant="ghost" @click="viewOpen = false">Close</AppButton>
        <AppButton v-if="source?.is_approved && !source.tax_invoice_generated_at" variant="primary" :loading="generating" @click="saveInvoice">Generate Tax Invoice</AppButton>
        <AppButton v-if="source?.is_approved" variant="secondary" :disabled="!source.tax_invoice_generated_at" :loading="printing" @click="printInvoice">Print / Download Invoice</AppButton>
      </template>
    </AppTeleport>

    <div v-if="printCopies.length" ref="printPreview" class="tax-invoice-print-source" aria-hidden="true">
      <TaxInvoice
        v-for="(copy, index) in printCopies"
        :key="`${index}-${copy.titleText}-${copy.copyLabel}`"
        :data="invoiceData"
        :title-text="copy.titleText"
        :copy-label="copy.copyLabel"
        :show-receipt="false"
      />
    </div>
  </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { resolveStampDuty, resolveSummaryTotal } from '@/lib/policyPremiumSummary'
import { computed, nextTick, onActivated, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import TaxInvoice from '@/components/underwriting/templates/TaxInvoice.vue'
import { buildTaxInvoiceData } from '@/components/underwriting/templates/data/taxInvoiceRelations'
import { usePolicyLookups } from '@/composables/usePolicyLookups'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'

defineOptions({ name: '/underwriting/premium-collection/tax-invoices' })
const auth = useAuthStore()
const siteSettings = useSiteSettingsStore()
const columns = [
  { key: 'tax_invoice_number', label: 'Tax Invoice No.' }, { key: 'document_no', label: 'Document No.' },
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
const defaultFrom = '2025-01-01', defaultTo = toDateInput(new Date())
const dateFrom = ref(defaultFrom), dateTo = ref(defaultTo)
const fiscalYearFilter = ref(''), departmentFilter = ref(''), productFilter = ref(''), branchFilter = ref(''), policyTypeFilter = ref('')
// Refund/cancellation endorsements produce credit notes, so they never appear here.
const policyTypeOptions = [
  { value: 'fresh_policy', label: 'Fresh Policy' },
  { value: 'renewal_policy', label: 'Renewal Policy' },
  { value: 'additional_policy', label: 'Additional Endorsement' },
  { value: 'endorsement', label: 'Endorsement' },
  { value: 'nil_endorsement', label: 'Nil Endorsement' },
  { value: 'ownership_transfer', label: 'Ownership Transfer' },
]
const policyTypeLabel = (value, endorsementType) => {
  if (value === 'endorsement' && endorsementType === 'nil_endorsement') return 'Nil Endorsement'
  if (!value) return 'Fresh Policy'
  return policyTypeOptions.find(option => option.value === value)?.label || '—'
}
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
const generating = ref(false), viewOpen = ref(false), finding = ref(false), sourceError = ref(''), source = ref(null)
const printPreview = ref(null), printCopies = ref([]), printing = ref(false)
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

  const from = clampDateToFiscalYear(defaultFrom, year)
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
      policy_type: policyTypeFilter.value || undefined,
      generation_status: activeTab.value,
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
  policyTypeFilter.value = ''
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
watch(policyTypeFilter, value => { if (value) applyFilters() })
const openInvoice = async number => {
  viewOpen.value = true
  finding.value = true; sourceError.value = ''; source.value = null
  try {
    const { data } = await api.get('/api/tax-invoices/source', { params: { document_no: number } })
    source.value = data
    if (data.is_approved) {
      await api.post(`/api/tax-invoices/${data.id}/viewed`)
      await load()
    }
  }
  catch (error) { sourceError.value = error.response?.data?.message || 'Debit note not found.' }
  finally { finding.value = false }
}
const invoiceData = computed(() => {
  if (!source.value) return {}
  const s = source.value
  return buildTaxInvoiceData({ policy: s.policy, client: { c_name: s.client?.name, c_phone: s.client?.phone, c_address: s.client?.address, kyc_detail: s.client?.kyc_detail, permanentAddressNp: s.client?.permanentAddressNp }, insurer: {
    logo_url: s.insurer?.logo_url,
    company_name: siteSettings.companyName, name_np: siteSettings.companyNameNepali,
    address: siteSettings.companyAddress, address_np: siteSettings.companyAddressNepali,
    phone: siteSettings.companyPhone,
    fax: siteSettings.companyFax,
    email: siteSettings.companyEmail,
    website: siteSettings.companyWebsite,
    pan: siteSettings.companyPanNo,
    stamp_url: s.insurer?.stamp_url,
    signature_url: auth.user?.digital_signature_url || auth.user?.digital_signature,
  }, calculations: {
    premium_subtotal: s.summary?.premium_total?.amount, vat_amount: s.summary?.vat?.amount, stamp_duty: resolveStampDuty(s.summary, siteSettings.defaultStampDuty), grand_total: resolveSummaryTotal(s.summary, siteSettings.defaultStampDuty) ?? s.summary?.total?.amount,
  }, riskPremium: s.risk_premium, clientName: s.client?.name })
})
const saveInvoice = async () => {
  if (!source.value?.id || generating.value) return
  generating.value = true
  try {
    await api.post(`/api/tax-invoices/${source.value.id}/generate`)
    const { data } = await api.get('/api/tax-invoices/source', { params: { document_no: source.value.document_no } })
    source.value = data // now carries the newly allocated invoice number
    toast.success('Tax invoice generated.')
    await load()
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to generate tax invoice') }
  finally { generating.value = false }
}
const printInvoice = async () => {
  if (!source.value?.id || !source.value?.is_approved || printing.value) return
  printing.value = true
  try {
    const { data } = await api.post(`/api/tax-invoices/${source.value.id}/print`)
    printCopies.value = data.first_print
      ? [
          { titleText: 'कर बिजक', copyLabel: '' },
          { titleText: 'बिजक', copyLabel: '' },
          { titleText: 'बिजक', copyLabel: '' },
        ]
      : [{ titleText: 'कर बिजक', copyLabel: `Copy of origin ${data.copy_number}` }]
    await nextTick()

    const printTarget = printPreview.value?.cloneNode(true)
    if (!printTarget) return
    printTarget.classList.remove('tax-invoice-print-source')
    printTarget.classList.add('tax-invoice-print-target')
    document.body.appendChild(printTarget)
    window.addEventListener('afterprint', () => {
      printTarget.remove()
      printCopies.value = []
    }, { once: true })
    window.print()
    await load()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to print tax invoice')
  } finally {
    printing.value = false
  }
}
onMounted(async () => {
  await Promise.allSettled([loadProducts(), loadBranches(), loadFiscalYears()])
  await load()
  mounted.value = true
})
onActivated(() => { if (mounted.value) load() })
</script>

<style scoped>
.tax-invoice-preview :deep(.payment-receipt) {
  display: none;
}

.tax-invoice-print-source {
  position: fixed;
  top: 0;
  left: -10000px;
  width: 210mm;
}

@media print {
  @page {
    size: A4;
    margin: 8mm 0 !important;
  }

  :global(body) {
    margin: 0 !important;
  }

  :global(body > *:not(.tax-invoice-print-target)) {
    display: none !important;
  }

  :global(body *) {
    visibility: hidden !important;
  }

  :global(.tax-invoice-print-target),
  :global(.tax-invoice-print-target *) {
    visibility: visible !important;
  }

  :global(.tax-invoice-print-target) {
    position: static !important;
    width: 233.3mm !important;
    height: auto !important;
    margin: 0 !important;
    box-shadow: none !important;
    zoom: 0.9 !important;
  }

  :global(.tax-invoice-print-target .tax-invoice),
  :global(.tax-invoice-print-target .payment-receipt) {
    min-height: 297mm !important;
    margin: 0 !important;
    break-inside: avoid !important;
    page-break-inside: avoid !important;
  }

  :global(.tax-invoice-print-target .tax-invoice:not(:last-of-type)) {
    break-after: page !important;
    page-break-after: always !important;
  }

  :global(.tax-invoice-print-target .tax-invoice:last-of-type) {
    break-after: auto !important;
    page-break-after: auto !important;
  }

  :global(.tax-invoice-print-target .payment-receipt) {
    break-before: page !important;
    page-break-before: always !important;
  }
}
</style>
