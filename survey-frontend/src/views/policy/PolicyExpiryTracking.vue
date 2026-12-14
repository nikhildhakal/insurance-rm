<template>
  <div class="space-y-3">
    <AppCard title="Policy Expiry Tracking & Renewal Notice">
      <div class="grid gap-3 md:grid-cols-3 xl:grid-cols-5">
        <AppSelect v-model="filters.department_id" label="Department" :options="options('departments')" placeholder="All" clearable />
        <AppSelect v-model="filters.product_id" label="Class" :options="classOptions" placeholder="All" clearable />
        <AppSelect v-model="filters.branch_id" label="Branch" :options="options('branches')" placeholder="All" :clearable="!lists.pinned_branch_id" :disabled="!!lists.pinned_branch_id" />
        <AppSelect v-model="filters.fiscal_year_id" label="Fiscal Year" :options="options('fiscal_years')" placeholder="All" clearable />
        <AppInput v-model="filters.days_below" type="number" min="1" label="Remaining Days Below" placeholder="All" />
        <AppSelect v-model="filters.expiry_month" label="Policy Expiry Month" :options="monthOptions" placeholder="All" clearable />
        <AppInput v-model="filters.from" type="date" label="Expiry Date From" />
        <AppInput v-model="filters.to" type="date" label="Expiry Date To" />
        <AppSelect v-model="filters.field_officer_id" label="Field Officer" :options="options('field_officers')" placeholder="All" clearable />
        <AppSelect v-model="filters.agent_id" label="Agent" :options="options('agents')" placeholder="All" clearable />
        <AppSelect v-model="filters.status" label="Policy Status" :options="statusOptions" placeholder="Open (not renewed or cancelled)" clearable />
        <AppSelect v-model="filters.sort" label="Sort By" :options="sortOptions" />
      </div>
      <div class="mt-3 flex justify-end gap-2">
        <AppButton variant="ghost" @click="reset">Reset</AppButton>
        <AppButton variant="success" :loading="exporting" :disabled="!total" @click="exportRows">Export Excel</AppButton>
        <AppButton variant="primary" :loading="loading" @click="search">Search</AppButton>
      </div>
    </AppCard>

    <AppCard :title="`Policies (${total})`" :buttons="hasTableHorizontalScroll">
      <template #buttons>
        <AppButton size="sm" variant="ghost" :title="tableAtRight ? 'Scroll table to the left' : 'Scroll table to the right'" :aria-label="tableAtRight ? 'Scroll table to the left' : 'Scroll table to the right'" @click="togglePolicyTableScroll">
          <ChevronsLeft v-if="tableAtRight" class="h-4 w-4" />
          <ChevronsRight v-else class="h-4 w-4" />
        </AppButton>
      </template>
      <p v-if="highlightId" class="mb-2 text-sm text-amber-700 dark:text-amber-300">
        Showing the policy from your notification.
        <button type="button" class="underline" @click="reset">Show all</button>
      </p>
      <div ref="policyTableScroll" class="relative overflow-x-auto" @scroll="checkTableScroll">
        <table class="min-w-max w-full border-collapse text-xs">
          <thead>
            <tr class="bg-gray-50 dark:bg-gray-800">
              <th v-for="column in columns" :key="column.key" class="border border-gray-200 px-2 py-2 text-left font-semibold dark:border-gray-700">{{ column.label }}</th>
              <th class="border border-gray-200 px-2 py-2 text-left font-semibold dark:border-gray-700">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading || !rows.length">
              <td :colspan="columns.length + 1" class="px-3 py-8 text-center text-gray-500">{{ loading ? 'Loading…' : 'No policies found' }}</td>
            </tr>
            <template v-else>
              <tr v-for="(row, index) in rows" :key="row.id" :data-policy-id="row.id"
                :class="row.id === highlightId ? 'bg-amber-100 ring-2 ring-inset ring-amber-500 dark:bg-amber-900/40' : 'hover:bg-gray-50 dark:hover:bg-gray-800/60'">
                <td v-for="column in columns" :key="column.key" class="border border-gray-200 px-2 py-1.5 align-top dark:border-gray-700">
                  <span v-if="column.key === 'sn'">{{ (page - 1) * perPage + index + 1 }}</span>
                  <div v-else-if="column.key.endsWith('_sum_insured')">
                    <div v-for="item in row[column.key]" :key="item.label" class="whitespace-nowrap">
                      <span class="font-mono">{{ money(item.amount) }}</span>
                      <span v-if="row[column.key].length > 1" class="ml-1 text-gray-500">{{ item.label }}</span>
                    </div>
                    <span v-if="!row[column.key].length">-</span>
                    <p v-if="column.key === 'renewal_sum_insured' && row.rules_need_review" class="text-amber-600" title="This class has no form fields to calculate">Needs review</p>
                    <p v-else-if="column.key === 'renewal_sum_insured' && row.sum_insured_differs" class="text-amber-600">Differs from previous</p>
                  </div>
                  <span v-else-if="column.key.endsWith('_premium')" class="font-mono">{{ money(row[column.key]) }}</span>
                  <span v-else-if="column.key === 'remaining_days'" :class="row.remaining_days < 0 ? 'text-red-600 font-semibold' : row.status === 'expiring_soon' ? 'text-amber-600 font-semibold' : ''">{{ row.remaining_days }}</span>
                  <span v-else>{{ cell(row, column.key) }}</span>
                </td>
                <td class="border border-gray-200 px-2 py-1.5 dark:border-gray-700">
                  <div class="flex gap-1">
                    <AppButton v-if="canRenew(row) && row.notice_generated" size="sm" variant="primary" :loading="generatingId === row.id" @click="renewWithNotice(row)">Edit Notice</AppButton>
                    <AppButton v-else-if="canRenew(row)" size="sm" variant="primary" :loading="generatingId === row.id" @click="renewWithNotice(row, true)">Generate Notice</AppButton>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <div class="mt-3 flex items-center justify-end gap-2 text-sm">
        <AppButton size="sm" variant="ghost" :disabled="page <= 1 || loading" @click="go(page - 1)">Previous</AppButton>
        <span>Page {{ page }} of {{ lastPage }}</span>
        <AppButton size="sm" variant="ghost" :disabled="page >= lastPage || loading" @click="go(page + 1)">Next</AppButton>
      </div>
    </AppCard>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { exportExcel } from '@/composables/useTableExport'
import { ChevronsLeft, ChevronsRight } from 'lucide-vue-next'

defineOptions({ name: '/underwriting/policy-expiry' })

const PATH = '/underwriting/policy-expiry'
const route = useRoute()
const router = useRouter()
const perPage = 25
const columns = [
  ['sn', 'S.N'], ['branch', 'Branch'], ['fiscal_year', 'Fiscal Year'], ['policy_number', 'Policy No'],
  ['document_no', 'Document Number'], ['department', 'Department'], ['class', 'Class'], ['issued_date', 'Issued Date'],
  ['effective_date', 'Effective Date'], ['expiry_date', 'Expiry Date'], ['remaining_days', 'Remaining Days'],
  ['insured_name', 'Insured Name'], ['insured_contact', 'Insured Contact'], ['bank_name', 'Bank Name'],
  ['care_of_name', 'Care Of Name'], ['field_officer', 'Field Officer'], ['vehicle_no', 'Vehicle No'],
  ['motor_cover_type', 'Motor Cover Type'], ['previous_sum_insured', 'Previous Sum Insured'],
  ['previous_premium', 'Previous Premium'], ['renewal_sum_insured', 'Renewal Notice Sum Insured'],
  ['renewal_premium', 'Renewal Notice Premium'], ['status_label', 'Policy Status'],
].map(([key, label]) => ({ key, label }))
const monthOptions = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
  .map((label, index) => ({ value: index + 1, label }))
const sortOptions = [{ value: 'expiry_date', label: 'Expiry Date' }, { value: 'document_no', label: 'Document Number' }]
const blankFilters = () => ({ department_id: '', product_id: '', branch_id: '', fiscal_year_id: '', expiry_month: '', from: '', to: '', days_below: 45, field_officer_id: '', agent_id: '', status: '', sort: 'expiry_date' })
const filters = reactive(blankFilters())
const lists = ref({})
const rows = ref([])
const total = ref(0)
const page = ref(1)
const lastPage = ref(1)
const loading = ref(false)
const exporting = ref(false)
const highlightId = ref(null)
const generatingId = ref(null)
const policyTableScroll = ref(null)
const hasTableHorizontalScroll = ref(false)
const tableAtRight = ref(false)

const options = key => (lists.value[key] || []).map(item => ({ value: item.id, label: item.name }))
const classOptions = computed(() => (lists.value.products || [])
  .filter(item => !filters.department_id || String(item.department_id) === String(filters.department_id))
  .map(item => ({ value: item.id, label: item.name })))
const statusOptions = computed(() => [
  ...Object.entries(lists.value.statuses || {}).map(([value, label]) => ({ value, label })),
  { value: 'all', label: 'All statuses' },
])
const money = value => Number(value || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 })
const cell = (row, key) => row[key] || '-'
const canRenew = row => row.remaining_days <= 60 && !['renewed', 'cancelled'].includes(row.status)
const params = extra => ({ ...Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '' && value !== null)), ...extra })

function checkTableScroll() {
  const element = policyTableScroll.value
  hasTableHorizontalScroll.value = !!element && element.scrollWidth > element.clientWidth + 1
  tableAtRight.value = !!element && element.scrollLeft >= element.scrollWidth - element.clientWidth - 1
}
function togglePolicyTableScroll() {
  const element = policyTableScroll.value
  if (!element) return
  element.scrollTo({ left: tableAtRight.value ? 0 : element.scrollWidth, behavior: 'smooth' })
}

watch(() => filters.department_id, () => {
  if (filters.product_id && !classOptions.value.some(item => String(item.value) === String(filters.product_id))) filters.product_id = ''
})
watch(rows, () => nextTick(checkTableScroll))

let latest = 0
async function load(query) {
  const current = ++latest
  loading.value = true
  try {
    const { data } = await api.get('/api/policy-expiry', { params: query })
    if (current !== latest) return
    rows.value = data.data
    total.value = data.total
    page.value = data.current_page
    lastPage.value = data.last_page
  } catch (error) {
    if (current === latest) toast.error(error.response?.data?.message || 'Failed to load policies')
  } finally {
    if (current === latest) loading.value = false
  }
}
const go = target => load(params({ per_page: perPage, page: target }))
function search() {
  highlightId.value = null
  // Drop the notification link, so clicking the same notification works again.
  if (route.query.policy_id) router.replace({ path: PATH })
  load(params({ per_page: perPage, page: 1 }))
}
function reset() {
  Object.assign(filters, blankFilters(), { branch_id: lists.value.pinned_branch_id || '' })
  search()
}

async function showPolicy(id) {
  highlightId.value = id
  await load({ policy_id: id, per_page: perPage })
  await nextTick()
  const element = document.querySelector(`[data-policy-id="${id}"]`)
  if (element) element.scrollIntoView({ behavior: 'smooth', block: 'center' })
  else if (!loading.value) toast.error('That policy is not available for your branch.')
}

async function exportRows() {
  exporting.value = true
  try {
    const all = []
    let target = 1
    let last = 1
    do {
      const query = highlightId.value ? { policy_id: highlightId.value } : params()
      const { data } = await api.get('/api/policy-expiry', { params: { ...query, per_page: 1000, page: target } })
      all.push(...data.data)
      last = data.last_page
      target++
    } while (target <= last)
    const text = items => items.map(item => (items.length > 1 ? `${item.label}: ${item.amount}` : item.amount)).join('; ')
    await exportExcel(columns, all.map((row, index) => ({
      ...row, sn: index + 1, previous_sum_insured: text(row.previous_sum_insured), renewal_sum_insured: text(row.renewal_sum_insured),
    })), 'policy-expiry')
  } catch {
    toast.error('Export failed')
  } finally {
    exporting.value = false
  }
}

function renewalDates(row) {
  const expiry = new Date(`${row.expiry_date}T00:00:00`)
  const effective = new Date(expiry)
  effective.setDate(effective.getDate() + 1)
  const renewalExpiry = new Date(effective)
  renewalExpiry.setFullYear(renewalExpiry.getFullYear() + 1)
  const input = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
  return { effective_date: input(effective), expiry_date: input(renewalExpiry) }
}
async function renewWithNotice(row, generate = false) {
  generatingId.value = row.id
  try {
    if (generate) await api.post(`/api/policy-expiry/${row.id}/notice/generate`)
    if (row.status === 'renewal_in_progress') {
      const query = { document_no: row.renewal_document_no, policy_id: row.renewal_policy_id, expiry_notice_policy_id: row.id }
      await router.push({ path: `/underwriting/clients/${row.client_id}/policy/${row.product_code}`, query })
      return
    }
    const { data: created } = await api.post(`/api/policies/${row.id}/renew`, renewalDates(row))
    for (const warning of created.warnings || []) toast.warning(warning, { duration: 15000 })
    const query = { document_no: created.document_no, policy_id: created.id, expiry_notice_policy_id: row.id }
    await router.push(created.client_id
      ? { path: `/underwriting/clients/${created.client_id}/policy/${row.product_code}`, query }
      : { path: `/underwriting/policy/create/${row.product_code}`, query: { ...query, department_id: created.department_id, product_id: created.product_id, branch_id: created.branch_id, fiscal_year_id: created.fiscal_year_id } })
  } catch (error) { toast.error(error.response?.data?.message || 'Unable to renew policy') }
  finally { generatingId.value = null }
}

watch(() => [route.path, route.query.policy_id], ([path, id]) => {
  if (path === PATH && id) showPolicy(Number(id))
})

onMounted(async () => {
  try {
    const { data } = await api.get('/api/policy-expiry/filters')
    lists.value = data
    filters.branch_id = data.pinned_branch_id || ''
  } catch {
    toast.error('Failed to load filters')
  }
  if (route.query.policy_id) showPolicy(Number(route.query.policy_id))
  else search()
  nextTick(checkTableScroll)
})
</script>
