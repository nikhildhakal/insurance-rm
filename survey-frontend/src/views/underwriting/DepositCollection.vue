<template>
  <div class="space-y-3">
    <AppCard title="Add Deposit Collection" subtitle="Advance money from a customer, usable later when collecting premium." buttons>
      <template #buttons>
        <div class="w-full sm:w-80"><AppSelect v-model="policyPick" :options="policyOptions" placeholder="Search policy no. or document no." search-placeholder="Type policy no. or document no..." @search="searchPolicies" /></div>
      </template>
      <DepositFormFields :form="form" :client-options="clientOptions" :bank-options="bankOptions" :modes="modes" :client-code="pickedClient?.code || pickedClient?.id || ''" :fiscal-year-name="fiscalYearName" />
      <div class="mt-3 flex justify-end"><AppButton variant="primary" :loading="saving" @click="save">Save</AppButton></div>
    </AppCard>

    <AppCard title="Deposits">
      <AppTable :columns="columns" :rows="rows" :loading="loading" :show-search="true" :search-button="true"
        search-placeholder="Search receipt, customer..." :paginate="true" :server-side="true" :total-rows="total"
        @search="searchRows" @page-change="changePage">
        <template #receipt_no="{ row }"><span class="font-mono">{{ row.receipt_no }}</span></template>
        <template #client_code="{ row }"><span class="font-mono">{{ row.client_code || row.client_id }}</span></template>
        <template #deposit_date="{ row }">{{ formatDateOrEmpty(row.deposit_date) || row.deposit_date }}</template>
        <template #amount="{ row }">{{ money(row.amount) }}</template>
        <template #used_amount="{ row }">{{ money(Number(row.used_amount) + Number(row.refunded_amount)) }}</template>
        <template #remaining="{ row }"><strong>{{ money(row.remaining) }}</strong></template>
        <template #actions="{ row }"><AppButton size="sm" variant="primary" @click="viewRow = row">View</AppButton></template>
      </AppTable>
    </AppCard>

    <PremiumReceiptModal :model-value="!!viewRow" :deposit="viewDeposit" @update:model-value="viewRow = null" />
  </div>
</template>

<script setup>
import { formatDateOrEmpty } from '@/lib/dateFormats'
import { computed, onActivated, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import DepositFormFields, { blankDeposit } from '@/components/underwriting/DepositFormFields.vue'
import PremiumReceiptModal from '@/components/underwriting/PremiumReceiptModal.vue'

defineOptions({ name: '/underwriting/premium-collection/deposit-collection' })
const columns = [
  { key: 'receipt_no', label: 'Deposit Receipt No.' }, { key: 'client_code', label: 'Customer Code' }, { key: 'client_name', label: 'Customer' }, { key: 'fiscal_year', label: 'Fiscal Year' },
  { key: 'deposit_date', label: 'Date' }, { key: 'amount', label: 'Deposit' }, { key: 'used_amount', label: 'Used / Refunded' },
  { key: 'remaining', label: 'Remaining' }, { key: 'actions', label: 'Actions', sortable: false },
]
const modes = ref(['Cash', 'Cheque', 'Bank Advice', 'eSewa', 'Khalti'].map(v => ({ value: v, label: v })))
const blank = blankDeposit
const form = reactive(blank())
const viewRow = ref(null), clients = ref([]), banks = ref([]), fiscalYearName = ref('')
const rows = ref([]), loading = ref(false), saving = ref(false), total = ref(0), page = ref(1), search = ref('')
const money = v => Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const clientOptions = computed(() => clients.value.map(c => ({ value: String(c.id), label: c.c_name })))
const policyPick = ref(''), policyRows = ref([]), policyOptions = computed(() => policyRows.value.map(p => ({ value: String(p.id), label: `${p.policy_number || p.document_no} - ${p.client_name || ''}` })))
let policyTimer
const searchPolicies = q => {
  clearTimeout(policyTimer)
  if (!q || q.length < 2) return
  policyTimer = setTimeout(async () => {
    try { policyRows.value = (await api.get('/api/policies', { params: { search: q, per_page: 20 } })).data.data || [] } catch { policyRows.value = [] }
  }, 300)
}
watch(policyPick, id => {
  const p = policyRows.value.find(x => String(x.id) === String(id))
  if (!p?.client_id) return id && toast.error('This policy has no customer yet.')
  if (!clients.value.some(c => String(c.id) === String(p.client_id))) clients.value.push({ id: p.client_id, c_name: p.client_name, code: p.client_code })
  form.client_id = String(p.client_id)
})
const pickedClient = computed(() => clients.value.find(c => String(c.id) === String(form.client_id)))
const viewDeposit = computed(() => viewRow.value && { ...viewRow.value, bank_label: bankOptions.value.find(o => o.value === String(viewRow.value.bank_account_id))?.label || '' })
const bankOptions = computed(() => banks.value.map(b => ({ value: String(b.id), label: (b.bank_name ? b.bank_name + ' - ' : '') + b.nickname + (b.account_number ? ` (${b.account_number})` : '') })))

const load = async () => {
  loading.value = true
  try {
    const { data } = await api.get('/api/deposit-collections', { params: { page: page.value, search: search.value || undefined } })
    rows.value = data.data || []; total.value = data.total || rows.value.length
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to load deposits') } finally { loading.value = false }
}
const searchRows = v => { search.value = typeof v === 'string' ? v : v?.query || ''; page.value = 1; load() }
const changePage = ({ page: p }) => { page.value = p; load() }
const save = async () => {
  saving.value = true
  try {
    const { data } = await api.post('/api/deposit-collections', form)
    toast.success(`Deposit recorded. Receipt No: ${data.receipt_no}`)
    Object.assign(form, blank())
    await load()
  } catch (e) { toast.error(e.response?.data?.message || 'Could not save deposit.') } finally { saving.value = false }
}
onMounted(async () => {
  try {
    const { data } = await api.get('/api/lookups/payment_methods')
    if (data.length) modes.value = [...new Set(['Cash', ...data.map(m => m.value_en)])].map(v => ({ value: v, label: v }))
  } catch { /* lookup type not created yet: keep defaults */ }
  const [c, b, f] = await Promise.allSettled([
    api.get('/api/policy/clients', { params: { per_page: 1000 } }), api.get('/api/accounting/bank-accounts'), api.get('/api/policy/fiscal-years'),
  ])
  if (c.value) clients.value = c.value.data.data ?? c.value.data
  if (b.value) banks.value = b.value.data
  if (f.value) fiscalYearName.value = (f.value.data.data || []).find(y => String(y.id) === String(f.value.data.default_fiscal_year_id))?.fiscal_year || ''
  await load()
})
onActivated(load)
</script>
