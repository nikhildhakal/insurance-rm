<template>
  <div class="space-y-3">
    <AppCard title="IRD VAT Sales Report" subtitle="Tax invoices and credit notes in the format IRD Nepal asks for.">
      <div class="mb-3 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950">
        <div class="flex flex-wrap items-end gap-3">
          <div class="w-36"><AppSelect v-model="filters.fiscal_year_id" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select Fiscal Year" /></div>
          <div v-if="!pinnedBranch" class="w-56"><AppSelect v-model="filters.branch_id" label="Branch" :options="branchOptions" placeholder="All" /></div>
          <div class="w-44"><AppSelect v-model="filters.vat_bill" label="Vat Bill" :options="vatBillOptions" :sort-options="false" /></div>
          <div class="w-44"><AppSelect v-model="filters.policy_type" label="Policy Type" :options="policyTypeOptions" :sort-options="false" /></div>
          <div class="w-40"><AppSelect v-model="filters.person" label="Person Selection" :options="personOptions" :sort-options="false" /></div>
          <div class="w-52"><AppInput v-model="filters.person_search" label="Person Search" :disabled="filters.person === 'all'"
            :placeholder="filters.person === 'entered_by' ? 'User name' : 'Customer name or PAN'" /></div>
          <div class="w-36"><AppSelect v-model="nepaliMonth" label="Nepali Month" :options="monthOptions" :sort-options="false" placeholder="Select" /></div>
          <div class="w-40"><AppInput v-model="filters.from" type="date" label="From" /></div>
          <div class="w-40"><AppInput v-model="filters.to" type="date" label="To" /></div>
          <div class="flex items-center gap-3">
            <AppButton variant="primary" size="sm" :loading="loading" @click="view">View</AppButton>
            <AppButton variant="secondary" size="sm" :disabled="!loaded" @click="printReport">Print</AppButton>
            <AppButton variant="secondary" size="sm" :disabled="!loaded || !rows.length" @click="exportReport">Export To Excel</AppButton>
          </div>
          <p v-if="loaded" class="ml-auto text-xs text-slate-500 dark:text-slate-400">
            {{ rows.length }} bill{{ rows.length === 1 ? '' : 's' }} from {{ loaded.from || 'the start of the year' }} to {{ loaded.to || 'today' }}
          </p>
        </div>
      </div>

      <div v-if="loaded && rows.length" class="mb-3 flex flex-wrap gap-x-6 gap-y-1 rounded-lg bg-slate-50 px-4 py-2 text-sm dark:bg-slate-900">
        <span class="font-semibold text-slate-700 dark:text-slate-200">Totals</span>
        <span v-for="column in totalColumns" :key="column.key" class="text-slate-600 dark:text-slate-300">
          {{ column.label }}: <span class="font-mono font-semibold">{{ displayValue(column.key, totals[column.key]) }}</span>
        </span>
      </div>

      <AppTable :columns="IRD_COLUMNS" :rows="rows" :loading="loading" :show-search="false" :paginate="true"
        :default-page-size="50" :sticky-header="true" max-height="calc(100vh - 22rem)">
        <template v-for="column in IRD_COLUMNS" :key="column.key" #[column.key]="{ row }">
          <span :class="isAmountColumn(column) ? 'block whitespace-nowrap text-right font-mono' : 'whitespace-nowrap'">{{ displayValue(column.key, row[column.key]) }}</span>
        </template>
      </AppTable>
    </AppCard>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import { exportExcel } from '@/composables/useTableExport'
import { extractErrorMessage } from '@/composables/accounting/useLedgerReport'
import { escapeHtml } from '@/lib/pdfWindow'
import { printHtml } from '@/lib/printHtml'
import { IRD_COLUMNS, NEPALI_MONTHS, amountTotals, bsMonthRange, displayValue, isAmountColumn } from '@/lib/irdSalesReport'
import { useAuthStore } from '@/stores/auth'

defineOptions({ name: '/underwriting/premium-collection/ird-sales-report' })

const auth = useAuthStore()
const vatBillOptions = [{ value: 'both', label: 'Both' }, { value: 'tax_invoice', label: 'Vat Bill Generated' }, { value: 'credit_note', label: 'Credit Note' }]
const policyTypeOptions = [{ value: 'underwriting', label: 'Underwriting' }, { value: 'inward', label: 'Inward Facultative' }, { value: 'both', label: 'Both' }]
const personOptions = [{ value: 'all', label: 'All' }, { value: 'customer', label: 'Customer' }, { value: 'entered_by', label: 'Entered By' }]
const monthOptions = NEPALI_MONTHS.map(month => ({ value: month, label: month }))
const totalColumns = IRD_COLUMNS.filter(isAmountColumn)

const today = (() => {
  const date = new Date()
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
})()
const filters = reactive({
  fiscal_year_id: '', branch_id: '', vat_bill: 'both', policy_type: 'underwriting',
  person: 'all', person_search: '', from: today, to: today,
})
const nepaliMonth = ref('')
const fiscalYears = ref([]), branches = ref([])
const rows = ref([]), loading = ref(false), loaded = ref(null)

// The API pins branch users to their own branch whatever is sent; hide the choice for them.
const pinnedBranch = computed(() => {
  const roles = [auth.user?.role, ...(auth.user?.role_names || [])].filter(Boolean).map(role => String(role).toLowerCase())
  return Boolean(auth.user?.branch_id) && !roles.includes('super_admin')
})
const fiscalYearOptions = computed(() => fiscalYears.value.map(year => ({ value: String(year.id), label: year.fiscal_year })))
const branchOptions = computed(() => [{ value: '', label: 'All' }, ...branches.value.map(branch => ({ value: String(branch.id), label: branch.name }))])
const selectedFiscalYear = computed(() => fiscalYears.value.find(year => String(year.id) === String(filters.fiscal_year_id)) || null)
const totals = computed(() => amountTotals(rows.value))

// Picking a month fills the dates; once the dates no longer match that month's range, the month is cleared.
watch(nepaliMonth, month => {
  const range = month ? bsMonthRange(selectedFiscalYear.value?.fiscal_year, month) : null
  if (!range) return
  filters.from = range.from
  filters.to = range.to
})
watch(() => [filters.from, filters.to], ([from, to]) => {
  const range = nepaliMonth.value ? bsMonthRange(selectedFiscalYear.value?.fiscal_year, nepaliMonth.value) : null
  if (range && (range.from !== from || range.to !== to)) nepaliMonth.value = ''
})
watch(() => filters.fiscal_year_id, () => { nepaliMonth.value = '' })
watch(() => filters.person, person => { if (person === 'all') filters.person_search = '' })

const params = () => Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '' && value !== null))

async function view() {
  if (!filters.fiscal_year_id) return toast.error('Select a fiscal year.')
  loading.value = true
  try {
    const sent = params()
    const { data } = await api.get('/api/ird-sales-report', { params: sent })
    rows.value = data.rows || []
    loaded.value = sent
  } catch (error) {
    toast.error(extractErrorMessage(error, 'Failed to load the IRD VAT sales report'))
  } finally {
    loading.value = false
  }
}

async function exportReport() {
  if (!rows.value.length) return toast.error('Nothing to export.')
  const { from = '', to = '' } = loaded.value || {}
  const title = `IRD VAT Sales Report - FY ${selectedFiscalYear.value?.fiscal_year || ''}${from || to ? `, ${from} to ${to}` : ''}`
  await exportExcel(IRD_COLUMNS, rows.value, `ird-vat-sales-${from || 'start'}-to-${to || 'today'}`, isAmountColumn, { title })
}

function printReport() {
  if (!loaded.value) return
  const fiscalYear = fiscalYears.value.find(year => String(year.id) === String(loaded.value.fiscal_year_id))
  const title = `IRD VAT Sales Report - FY ${fiscalYear?.fiscal_year || ''}`
  const headings = IRD_COLUMNS.map(column => `<th>${escapeHtml(column.label)}</th>`).join('')
  const body = rows.value.length
    ? rows.value.map(row => `<tr>${IRD_COLUMNS.map(column =>
      `<td>${escapeHtml(displayValue(column.key, row[column.key]))}</td>`).join('')}</tr>`).join('')
    : `<tr><td colspan="${IRD_COLUMNS.length}">No bills in this period.</td></tr>`
  const total = `<tr class="total">${IRD_COLUMNS.map((column, index) => {
    const value = index === 0 ? 'Totals' : isAmountColumn(column) ? displayValue(column.key, totals.value[column.key]) : ''
    return `<td>${escapeHtml(value)}</td>`
  }).join('')}</tr>`
  printHtml(`<!doctype html>
<html><head><meta charset="utf-8"><title>${escapeHtml(title)}</title>
<style>
  @page { size: A3 landscape; margin: 8mm; }
  body { color: #111; font: 8px Arial, sans-serif; }
  h1 { margin: 0 0 4px; font-size: 14px; }
  p { margin: 0 0 8px; color: #555; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #999; padding: 2px 3px; text-align: left; vertical-align: top; }
  th { background: #f3f4f6; }
  td { overflow-wrap: anywhere; }
  tfoot td { font-weight: bold; background: #f3f4f6; }
  tr { break-inside: avoid; }
</style></head><body>
<h1>${escapeHtml(title)}</h1>
<p>${escapeHtml(`${rows.value.length} bill${rows.value.length === 1 ? '' : 's'} from ${loaded.value.from || 'the start of the year'} to ${loaded.value.to || 'today'}`)}</p>
<table><thead><tr>${headings}</tr></thead><tbody>${body}</tbody><tfoot>${total}</tfoot></table>
</body></html>`)
}

onMounted(async () => {
  const [years, branchList] = await Promise.allSettled([api.get('/api/policy/fiscal-years'), api.get('/api/dashboard/branch-options')])
  if (years.status === 'fulfilled') {
    fiscalYears.value = years.value.data.data || []
    filters.fiscal_year_id = years.value.data.default_fiscal_year_id ? String(years.value.data.default_fiscal_year_id) : ''
  } else toast.error('Failed to load fiscal years')
  if (branchList.status === 'fulfilled') branches.value = branchList.value.data.data || []
  else if (!pinnedBranch.value) toast.error('Failed to load branches')
})
</script>
