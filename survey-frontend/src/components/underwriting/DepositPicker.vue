<template>
  <div class="space-y-2 rounded border border-slate-200 p-2 dark:border-slate-700">
    <div v-if="searchable" class="flex flex-wrap gap-3">
      <div class="w-56"><AppInput v-model="search" :label="history ? 'Deposit Receipt No' : 'Search Deposit'" :placeholder="history ? 'Search receipt no.' : 'Receipt no., client name or code'" @keydown.enter.prevent="reload" /></div>
      <div class="w-44"><AppSelect v-model="fiscalYearId" label="Fiscal Year" :options="fiscalYears" /></div>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-sky-100 text-xs uppercase dark:bg-slate-800">
          <tr><th v-for="h in heads" :key="h" class="px-2 py-2 text-left">{{ h }}</th></tr>
        </thead>
        <tbody>
          <template v-for="d in rows" :key="d.id">
          <tr class="border-t border-slate-200 dark:border-slate-700" :class="d.id === selectedId && 'bg-emerald-50 dark:bg-emerald-900/30'">
            <td class="px-2 py-2">{{ d.receipt_no }}</td>
            <td class="px-2 py-2">{{ d.client_name }}<span v-if="d.client_code" class="text-slate-500"> ({{ d.client_code }})</span></td>
            <td class="px-2 py-2">{{ formatDateOrEmpty(d.deposit_date) }}</td>
            <td class="px-2 py-2">{{ d.fiscal_year }}</td>
            <td class="px-2 py-2">{{ d.payment_mode }}</td>
            <td class="px-2 py-2">{{ d.amount }}</td>
            <td class="px-2 py-2">{{ d.remaining }}</td>
            <td class="px-2 py-2">
              <AppButton v-if="Number(d.remaining) > 0" size="sm" :variant="d.id === selectedId ? 'primary' : 'secondary'" @click="$emit('select', d)">{{ d.id === selectedId ? 'Selected' : 'Adjust' }}</AppButton>
              <span v-else class="text-xs text-slate-500">No balance</span>
            </td>
          </tr>
          <tr v-if="history">
            <td :colspan="heads.length" class="px-6 pb-2 text-xs text-slate-500">
              <p v-for="a in d.adjustments" :key="a.id">Used {{ a.amount }} on {{ formatDateOrEmpty(a.collection_date || a.created_at) }} — Premium Receipt {{ a.receipt_no || '-' }}, Policy {{ a.policy_number || '-' }}</p>
              <p v-if="Number(d.refunded_amount) > 0">Refunded {{ d.refunded_amount }}</p>
              <p v-if="!d.adjustments?.length && !(Number(d.refunded_amount) > 0)">Not used yet.</p>
            </td>
          </tr>
          </template>
          <tr v-if="!rows.length"><td :colspan="heads.length" class="px-2 py-3 text-center text-slate-500">{{ loading ? 'Loading...' : 'No deposits found.' }}</td></tr>
        </tbody>
      </table>
    </div>
    <div v-if="searchable && lastPage > 1" class="flex items-center justify-end gap-2 text-sm">
      <AppButton size="sm" variant="ghost" :disabled="loading || page <= 1" @click="load(page - 1)">Prev</AppButton>
      <span>Page {{ page }} of {{ lastPage }} ({{ total }})</span>
      <AppButton size="sm" variant="ghost" :disabled="loading || page >= lastPage" @click="load(page + 1)">Next</AppButton>
    </div>
  </div>
</template>

<script setup>
import { formatDateOrEmpty } from '@/lib/dateFormats'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppButton from '@/components/ui/AppButton.vue'

const SMALL = 5, PER_PAGE = 10
const props = defineProps({ clientId: { type: [Number, String], required: true }, selectedId: { type: Number, default: null }, history: Boolean })
defineEmits(['select'])

const heads = ['Receipt No.', 'Client', 'Date', 'Fiscal Year', 'Method', 'Amount', 'Balance', 'Action']
const rows = ref([]), searchable = ref(!props.history), loading = ref(true)
const page = ref(1), lastPage = ref(1), total = ref(0)
const search = ref(''), fiscalYearId = ref('all'), fiscalYears = ref([{ value: 'all', label: 'All' }])
let request = 0, timer

const fetchDeposits = async params => (await api.get('/api/deposit-collections', { params: { ...(props.history ? { client_id: props.clientId, with_history: 1 } : { prefer_client_id: props.clientId, available: 1 }), ...params } })).data
const show = data => { rows.value = data.data; page.value = data.current_page; lastPage.value = data.last_page; total.value = data.total }
const load = async (p = 1) => {
  const id = ++request
  loading.value = true
  try {
    const data = await fetchDeposits({
      page: p, per_page: PER_PAGE, search: search.value.trim() || undefined,
      fiscal_year_id: fiscalYearId.value && fiscalYearId.value !== 'all' ? fiscalYearId.value : undefined,
    })
    if (id === request) show(data)
  } catch { toast.error('Could not load deposits.') }
  finally { if (id === request) loading.value = false }
}
const reload = () => { clearTimeout(timer); load() }

onMounted(async () => {
  try {
    const data = await fetchDeposits({ per_page: SMALL })
    if (props.history && data.total <= SMALL) { show(data); loading.value = false; return }
    // Adjusting searches every client's deposits, so it stays on "All" fiscal years.
    try {
      const { data: fy } = await api.get('/api/policy/fiscal-years')
      fiscalYears.value = [{ value: 'all', label: 'All' }, ...(fy.data || []).map(y => ({ value: String(y.id), label: y.fiscal_year }))]
      if (props.history) fiscalYearId.value = String(fy.default_fiscal_year_id || 'all')
    } catch { /* keep "All" */ }
    searchable.value = true
    watch(fiscalYearId, reload)
    watch(search, () => { clearTimeout(timer); timer = setTimeout(load, 300) })
    await load()
  } catch { loading.value = false; toast.error('Could not load deposits.') }
})
onBeforeUnmount(() => clearTimeout(timer))
</script>
