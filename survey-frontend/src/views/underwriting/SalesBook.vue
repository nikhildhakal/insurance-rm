<template>
  <div class="space-y-3">
    <AppCard title="Sales Book (बिक्री खाता)" subtitle="VAT sales register under Rule 23(1)(ja): tax invoices and credit notes for a tax period.">
      <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
        <div class="flex flex-wrap items-end gap-3">
          <div class="w-36"><AppSelect v-model="filters.fiscal_year_id" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select" /></div>
          <div v-if="!pinnedBranch" class="w-72"><AppSelect v-model="filters.branch_id" label="Branch" :options="branchOptions" placeholder="All" /></div>
          <div class="w-36"><AppSelect v-model="nepaliMonth" label="Nepali Month" :options="monthOptions" :sort-options="false" placeholder="Select" /></div>
          <div class="w-40"><AppInput v-model="filters.from" type="date" label="From" /></div>
          <div class="w-40"><AppInput v-model="filters.to" type="date" label="To" /></div>
          <div class="flex items-center gap-2">
            <AppButton variant="primary" size="sm" :loading="loading" @click="view">View</AppButton>
            <AppButton variant="secondary" size="sm" :disabled="!report" @click="print">Print</AppButton>
            <AppButton variant="secondary" size="sm" :disabled="!report || !report.rows.length" @click="exportReport">Export To Excel</AppButton>
          </div>
          <p v-if="report" class="ml-auto self-center text-xs text-slate-500 dark:text-slate-400">
            {{ report.rows.length }} bill{{ report.rows.length === 1 ? '' : 's' }}
          </p>
        </div>
      </div>

      <div v-if="report" class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4 text-slate-900 dark:border-slate-800">
        <div ref="sheet" class="sales-book">
          <div class="sales-book-heading">
            <p class="sales-book-title">बिक्री खाता</p>
            <p>(नियम २३ को उपनियम (१) को खण्ड (ज) संग सम्बन्धित )</p>
            <p class="sales-book-meta">
              <span>करदाता दर्ता नं (PAN) : {{ report.company.pan || '…' }}</span>
              <span>करदाताको नाम: {{ report.company.name || '…' }}</span>
              <span>साल: {{ report.period.year || '…' }}</span>
              <span>महिना: {{ report.period.month || '…' }}</span>
              <span>कर अवधि: {{ report.period.from || '…' }} देखि {{ report.period.to || '…' }} सम्म</span>
            </p>
          </div>
          <table class="sales-book-table">
            <thead>
              <tr>
                <template v-for="column in SALES_BOOK_COLUMNS" :key="column.key">
                  <th v-if="!column.group" rowspan="2">{{ column.label }}</th>
                  <th v-else-if="groupStarts[column.key]" :colspan="groupStarts[column.key].span">{{ groupStarts[column.key].label }}</th>
                </template>
              </tr>
              <tr>
                <th v-for="column in groupedColumns" :key="column.key">{{ column.label }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in report.rows" :key="row.sn">
                <td v-for="column in SALES_BOOK_COLUMNS" :key="column.key" :class="{ amount: isAmountKey(column.key) }">
                  {{ cellText(row, column.key) }}
                </td>
              </tr>
              <tr v-if="!report.rows.length">
                <td :colspan="SALES_BOOK_COLUMNS.length" class="empty">No bills in this period.</td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="5" class="total-label">जम्मा</td>
                <td v-for="column in SALES_BOOK_COLUMNS.slice(5)" :key="column.key" :class="{ amount: isAmountKey(column.key) }">
                  {{ isAmountKey(column.key) ? formatAmount(report.totals[column.key]) : '' }}
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </AppCard>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import { exportExcel } from '@/composables/useTableExport'
import { extractErrorMessage } from '@/composables/accounting/useLedgerReport'
import { NEPALI_MONTHS, bsMonthRange } from '@/lib/irdSalesReport'
import { SALES_BOOK_COLUMNS, SALES_BOOK_GROUPS, formatAmount, isAmountKey, periodHeader, printSheet, rowBsDate } from '@/lib/salesBook'
import { bsDisplayFormat } from '@/lib/dateFormats'
import { useAuthStore } from '@/stores/auth'

defineOptions({ name: '/underwriting/premium-collection/sales-book' })

const auth = useAuthStore()
const monthOptions = NEPALI_MONTHS.map(month => ({ value: month, label: month }))
const groupedColumns = SALES_BOOK_COLUMNS.filter(column => column.group)
// First column of each group => that group, so the top header row draws one spanning cell per group.
const groupStarts = Object.fromEntries(SALES_BOOK_GROUPS.map(group => [groupedColumns.find(column => column.group === group.key).key, group]))

const today = (() => {
  const date = new Date()
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
})()
const filters = reactive({ fiscal_year_id: '', branch_id: '', from: today, to: today })
const nepaliMonth = ref('')
const fiscalYears = ref([]), branches = ref([])
const report = ref(null), loading = ref(false), sheet = ref(null)

// The API pins branch users to their own branch whatever is sent; hide the choice for them.
const pinnedBranch = computed(() => {
  const roles = [auth.user?.role, ...(auth.user?.role_names || [])].filter(Boolean).map(role => String(role).toLowerCase())
  return Boolean(auth.user?.branch_id) && !roles.includes('super_admin')
})
const fiscalYearOptions = computed(() => fiscalYears.value.map(year => ({ value: String(year.id), label: year.fiscal_year })))
const branchOptions = computed(() => [{ value: '', label: 'All' }, ...branches.value.map(branch => ({ value: String(branch.id), label: branch.name }))])
const selectedFiscalYear = computed(() => fiscalYears.value.find(year => String(year.id) === String(filters.fiscal_year_id)) || null)
// Company Settings > Nepali date format, for मिति and the कर अवधि heading.
const bsFormat = computed(() => bsDisplayFormat())

function cellText(row, key) {
  if (isAmountKey(key)) return formatAmount(row[key])
  if (key === 'date') return rowBsDate(row.date, bsFormat.value)
  return row[key] ?? ''
}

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

async function view() {
  if (!filters.fiscal_year_id) return toast.error('Select a fiscal year.')
  loading.value = true
  try {
    const params = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '' && value !== null))
    const { data } = await api.get('/api/sales-book', { params })
    report.value = {
      company: data.company || {},
      rows: data.rows || [],
      totals: data.totals || {},
      period: periodHeader(selectedFiscalYear.value?.fiscal_year, nepaliMonth.value, params.from, params.to, bsFormat.value),
      from: params.from || '',
      to: params.to || '',
    }
  } catch (error) {
    toast.error(extractErrorMessage(error, 'Failed to load the sales book'))
  } finally {
    loading.value = false
  }
}

const print = () => printSheet(sheet.value)

async function exportReport() {
  const { company, period, rows, totals, from, to } = report.value
  const columns = SALES_BOOK_COLUMNS.map(column => ({ ...column, label: column.exportLabel }))
  const totalRow = { sn: '', date: '', invoice_no: 'जम्मा', ...totals }
  const title = `बिक्री खाता - ${company.name || ''} - PAN ${company.pan || ''} - ${period.from || ''} देखि ${period.to || ''} सम्म`
  const dated = rows.map(row => ({ ...row, date: rowBsDate(row.date, bsFormat.value) }))
  await exportExcel(columns, [...dated, totalRow], `sales-book-${from || 'start'}-to-${to || 'today'}`, column => isAmountKey(column.key), { title })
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

<style>
/* Not scoped: the print copy is cloned into <body>, outside this component. Screen styles only;
   print rules are added by printSheet() for the duration of its own print. */
.sales-book { min-width: 1100px; color: #0f172a; font-size: 12px; }
.sales-book-heading { margin-bottom: 12px; text-align: center; line-height: 1.6; }
.sales-book-title { font-size: 16px; font-weight: 700; }
.sales-book-meta { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px 28px; }
.sales-book-table { width: 100%; border-collapse: collapse; }
.sales-book-table th, .sales-book-table td { border: 1px solid #94a3b8; padding: 3px 6px; vertical-align: middle; }
.sales-book-table th { background: #f8fafc; font-weight: 600; text-align: center; }
.sales-book-table td.amount { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.sales-book-table td.empty { padding: 16px; text-align: center; color: #64748b; }
.sales-book-table tfoot td { font-weight: 700; background: #f8fafc; }
.sales-book-table .total-label { text-align: right; }
</style>
