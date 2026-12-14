<template>
  <AppTeleport :model-value="modelValue" :title="viewOnly ? 'View Premium Collection' : 'Premium Collection'" size="xl" @update:model-value="$emit('update:modelValue', $event)">
    <fieldset v-if="row" :disabled="viewOnly" class="min-w-0 space-y-4 border-0 p-0" :class="viewOnly && 'pointer-events-none opacity-90'">
      <div class="grid gap-3 sm:grid-cols-4">
        <AppInput v-model="form.date" type="date" label="Date" />
        <AppInput v-model="form.vat_bill" label="Vat Bill" readonly />
        <AppInput v-model="form.receipt_no" label="Receipt No" placeholder="Auto generated" readonly />
        <AppInput v-model="form.fiscal_year" label="Vat Bill Issued Fiscal Year" readonly />
      </div>

      <div class="overflow-x-auto rounded border border-slate-200 dark:border-slate-700">
        <table class="w-full text-sm">
          <thead class="bg-sky-100 text-xs uppercase dark:bg-slate-800">
            <tr><th v-for="h in heads" :key="h" class="px-2 py-2 text-left">{{ h }}</th></tr>
          </thead>
          <tbody>
            <tr>
              <td class="px-2 py-2">{{ row.tax_invoice_number }}</td><td class="px-2 py-2">{{ row.policy_number }}</td>
              <td class="px-2 py-2">{{ row.document_no }}</td><td class="px-2 py-2">{{ row.client_name }}</td>
              <td class="px-2 py-2 text-right">{{ row.total_amount }}</td>
              <td class="px-2 py-2">{{ formatDateOrEmpty(row.policy_issue_date || row.created_at) }}</td>
              <td class="px-2 py-2">{{ formatDateOrEmpty(row.tax_invoice_generated_at || row.tax_invoice_date || row.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <fieldset class="rounded border border-slate-200 p-3 dark:border-slate-700">
        <legend class="px-1 text-xs text-slate-500">Conductor Details</legend>
        <div class="grid gap-3 sm:grid-cols-3">
          <AppInput v-model="form.first_name" label="First Name *" />
          <AppInput v-model="form.middle_name" label="Middle Name" />
          <AppInput v-model="form.last_name" label="Last Name *" />
          <AppSelect v-model="form.gender" label="Gender *" :options="genders" placeholder="---Select----" />
          <AppInput v-model="form.contact" label="Contact Number" />
          <AppInput v-model="form.address" label="Address *" />
          <AppInput v-model="form.citizenship_no" label="Citizenship No." />
          <AppInput v-model="form.occupation" label="Occupation" />
          <AppInput v-model="form.father_name" label="Father Name" />
        </div>
      </fieldset>

      <div class="space-y-2 rounded border border-slate-200 p-3 dark:border-slate-700">
        <div class="flex items-center justify-between">
          <p class="text-xs text-slate-500">Payments (premium {{ premium }})</p>
          <AppButton v-if="!viewOnly" size="sm" variant="primary" @click="addLine">+ Add Payment</AppButton>
        </div>
        <div v-for="(l, i) in lines" :key="i" class="flex flex-wrap items-start gap-3 rounded border border-slate-200 p-2 dark:border-slate-700">
          <div class="w-48"><AppSelect v-model="l.method" label="Payment Methods" :options="modes" /></div>
          <div class="w-40"><AppInput v-model="l.amount" type="number" label="Amount" /></div>
          <template v-if="l.method === 'Cheque'">
            <div class="w-48"><AppInput v-model="l.cheque_number" label="Cheque Number" placeholder="Cheque no." /></div>
            <div class="w-44"><AppInput v-model="l.cheque_date" type="date" label="Cheque Date" /></div>
          </template>
          <template v-if="bankLike(l)">
            <div class="w-56"><AppSelect v-model="l.bank" label="Bank *" :options="bankNames" placeholder="Select bank" /></div>
            <div class="w-52"><AppInput v-model="l.bank_account_number" label="Bank Account Number *" /></div>
            <div class="w-52"><AppInput v-model="l.bank_account_name" label="Bank Account Name *" /></div>
          </template>
          <AppButton v-if="lines.length > 1 && !viewOnly" class="ml-auto mt-6" size="sm" variant="ghost" @click="lines.splice(i, 1)">Remove</AppButton>
        </div>
        <div v-if="viewOnly && Number(adjustAmount) > 0" class="w-40"><AppInput :model-value="adjustAmount" label="Deposit Adjust" readonly /></div>
      </div>

      <div class="grid gap-3 sm:grid-cols-3">
        <div class="sm:col-span-3"><AppSelect v-model="form.deposit_bank" label="Bank (Deposit To) *" :options="bankOptions" option-label="label" option-value="value" placeholder="Select bank account" /></div>
      </div>

      <div v-if="!viewOnly" class="space-y-2">
        <div class="flex flex-wrap gap-2">
          <AppButton size="sm" variant="secondary" :loading="checkingDeposit" @click="onDepositClick">Adjust from Deposit</AppButton>
          <AppButton size="sm" variant="ghost" @click="showHistory = true">Deposit History</AppButton>
        </div>
        <DepositLookup v-if="showDeposit" :key="pickerKey" v-model:amount="adjustAmount" :selected="deposit" @select="deposit = $event" />
      </div>

      <div class="overflow-x-auto rounded border border-slate-200 dark:border-slate-700">
        <table class="w-full text-sm">
          <thead class="bg-sky-100 text-xs uppercase dark:bg-slate-800"><tr><th class="px-3 py-2 text-left">Premium Received Through</th><th class="px-3 py-2 text-right">Amount</th></tr></thead>
          <tbody>
            <tr v-for="(l, i) in summaryLines" :key="i" class="border-t border-slate-200 dark:border-slate-700">
              <td class="px-3 py-2">{{ l.method }}<span v-if="l.cheque_number" class="text-slate-500"> (Cheque {{ l.cheque_number }})</span></td>
              <td class="px-3 py-2 text-right">{{ money(l.amount) }}</td>
            </tr>
            <tr v-if="Number(adjustAmount) > 0" class="border-t border-slate-200 dark:border-slate-700"><td class="px-3 py-2">Deposit Adjust</td><td class="px-3 py-2 text-right">{{ money(adjustAmount) }}</td></tr>
            <tr class="border-t border-slate-200 dark:border-slate-700"><td class="px-3 py-2">Misc. Adjustment (max ±5)</td><td class="px-3 py-2 text-right">{{ money(miscAdjustment) }}</td></tr>
            <tr class="border-t-2 border-emerald-500 bg-emerald-50 text-base font-bold text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200">
              <td class="px-3 py-3">Total Received Amount</td><td class="px-3 py-3 text-right">{{ money(totalReceived) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </fieldset>
    <AppTeleport v-model="showHistory" title="Deposit History" size="xl">
      <DepositPicker v-if="showHistory && row" history :client-id="row.client_id" :selected-id="deposit?.id" @select="adjustFromHistory" />
    </AppTeleport>
    <AppTeleport v-model="showNoDeposit" title="No Deposit Found" size="sm">
      <p class="text-sm">No deposit with an available balance found. Please add deposit info.</p>
      <template #footer>
        <AppButton variant="primary" @click="openNewDeposit">OK</AppButton>
      </template>
    </AppTeleport>
    <AppTeleport v-model="showNewDeposit" title="Add Deposit" size="lg">
      <DepositFormFields :form="depForm" :client-options="depClientOptions" :bank-options="bankOptions" :modes="modes" :fiscal-year-name="fiscalYear" lock-client :copy-from="form" />
      <template #footer>
        <AppButton variant="ghost" @click="showNewDeposit = false">Cancel</AppButton>
        <AppButton variant="primary" :loading="savingDeposit" @click="saveNewDeposit">Save Deposit</AppButton>
      </template>
    </AppTeleport>
    <template #footer>
      <AppButton variant="ghost" @click="$emit('update:modelValue', false)">Close</AppButton>
      <AppButton v-if="!viewOnly" variant="primary" @click="submit">Save Premium Collection</AppButton>
    </template>
  </AppTeleport>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { formatDateOrEmpty } from '@/lib/dateFormats'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppButton from '@/components/ui/AppButton.vue'
import DepositPicker from '@/components/underwriting/DepositPicker.vue'
import DepositLookup from '@/components/underwriting/DepositLookup.vue'
import DepositFormFields, { blankDeposit } from '@/components/underwriting/DepositFormFields.vue'

const props = defineProps({ modelValue: Boolean, row: { type: Object, default: null }, fiscalYear: { type: String, default: '' } })
const emit = defineEmits(['update:modelValue', 'save'])

const heads = ['Bill No.', 'Policy No.', 'Document No.', 'Insured Name', 'Total Amount', 'Policy Issue Date', 'Vat Bill Date']
const genders = [{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }, { value: 'other', label: 'Other' }]
const defaultModes = ['Cash', 'Cheque', 'Bank Advice', 'eSewa', 'Khalti'].map(v => ({ value: v, label: v }))
const modes = ref(defaultModes)
const today = () => new Date().toISOString().slice(0, 10)
const day = v => (v ? String(v).slice(0, 10) : '')
const blank = () => ({
  date: today(), vat_bill: '', receipt_no: '', fiscal_year: '', first_name: '', middle_name: '', last_name: '', gender: '',
  contact: '', address: '', citizenship_no: '', occupation: '', father_name: '', 
  deposit_bank: '',
})
const form = reactive(blank())
const bankAccounts = ref([]), bankNames = ref([])
api.get('/api/lookups/bank_finances').then(({ data }) => { bankNames.value = data.map(b => ({ value: b.value_en, label: b.value_en })) }).catch(() => {})
const bankOptions = computed(() => bankAccounts.value.map(b => ({
  value: String(b.id),
  label: (b.bank_name ? b.bank_name + ' - ' : '') + b.nickname + (b.account_number ? ` (${b.account_number})` : ''),
})))
onMounted(async () => {
  try {
    const { data } = await api.get('/api/lookups/payment_methods')
    if (data.length) {
      modes.value = data.map(m => ({ value: m.value_en, label: m.value_en }))
      if (!modes.value.some(m => m.value.toLowerCase() === 'cash')) modes.value.unshift({ value: 'Cash', label: 'Cash' })
    }
  } catch { /* lookup type not created yet: keep defaults */ }
  try { bankAccounts.value = (await api.get('/api/accounting/bank-accounts')).data } catch { bankAccounts.value = [] }
})

const newLine = () => ({ method: 'Bank Advice', amount: '', cheque_number: '', cheque_date: today(), bank: '', bank_account_number: '', bank_account_name: '' })
const bankLike = l => ['Cheque', 'Bank Advice'].includes(l.method)
const lines = ref([newLine()])
const addLine = () => lines.value.push(newLine())
const adjustAmount = ref(''), deposit = ref(null), showDeposit = ref(false), pickerKey = ref(0)
const showNoDeposit = ref(false), checkingDeposit = ref(false), showHistory = ref(false)
const adjustFromHistory = d => { deposit.value = d; showDeposit.value = true; showHistory.value = false }
const showNewDeposit = ref(false), savingDeposit = ref(false), depForm = reactive(blankDeposit())
const depClientOptions = computed(() => [{ value: String(props.row?.client_id || ''), label: props.row?.client_name || '' }])
const onDepositClick = async () => {
  if (showDeposit.value) { showDeposit.value = false; return clearDeposit() }
  checkingDeposit.value = true
  try {
    const { data } = await api.get('/api/deposit-collections', { params: { available: 1, per_page: 1 } })
    if (data.total) showDeposit.value = true
    else showNoDeposit.value = true
  } catch (e) {
    toast.error(e.response?.data?.message || 'Could not load deposits.')
  } finally { checkingDeposit.value = false }
}
const openNewDeposit = () => {
  showNoDeposit.value = false
  Object.assign(depForm, blankDeposit(), { client_id: String(props.row?.client_id || '') })
  showNewDeposit.value = true
}
const saveNewDeposit = async () => {
  savingDeposit.value = true
  try {
    const { data } = await api.post('/api/deposit-collections', depForm)
    toast.success(`Deposit recorded. Receipt No: ${data.receipt_no}`)
    showNewDeposit.value = false
    pickerKey.value++
    showDeposit.value = true
    deposit.value = data
  } catch (e) {
    const err = e.response?.data?.errors
    toast.error((err && Object.values(err)[0]?.[0]) || e.response?.data?.message || 'Could not save deposit.')
  } finally { savingDeposit.value = false }
}
const clearDeposit = () => { deposit.value = null; adjustAmount.value = '' }
const money = v => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const summaryLines = computed(() => lines.value.filter(l => Number(l.amount) > 0))
const premium = computed(() => Number(props.row?.total_amount || 0))
const received = computed(() => Math.round((lines.value.reduce((t, l) => t + Number(l.amount || 0), 0) + Number(adjustAmount.value || 0)) * 100) / 100)
const miscAdjustment = computed(() => viewOnly.value ? Number(props.row.premium_collection.misc_adjustment || 0) : Math.round((premium.value - received.value) * 100) / 100)
const totalReceived = computed(() => viewOnly.value ? Number(props.row.premium_collection.amount || 0) + miscAdjustment.value : received.value + (Math.abs(miscAdjustment.value) <= 5 ? miscAdjustment.value : 0))
watch(deposit, d => { adjustAmount.value = d ? Math.min(d.remaining, Math.max(0, premium.value - lines.value.reduce((t, l) => t + Number(l.amount || 0), 0))) : '' })
const submit = () => {
  if (Number(adjustAmount.value) > Number(deposit.value?.remaining ?? Infinity) && !viewOnly.value) return toast.error(`Deposit balance is only ${deposit.value.remaining}.`)
  if (!form.deposit_bank) return toast.error('Select the bank (Deposit To).')
  if (!lines.value.some(l => Number(l.amount) > 0) && !(Number(adjustAmount.value) > 0)) return toast.error('Enter a payment amount.')
  for (const l of lines.value.filter(x => Number(x.amount) > 0)) {
    if (bankLike(l) && !(l.bank && l.bank_account_number && l.bank_account_name)) return toast.error(`Bank, Account Number and Account Name are required for ${l.method}.`)
    if (l.method === 'Cheque' && !(l.cheque_number && l.cheque_date)) return toast.error('Cheque Number and Cheque Date are required.')
  }
  if (Math.abs(miscAdjustment.value) > 5) return toast.error('Amount received must match the premium within Rs. 5.')
  emit('save', {
    ...form, tax_invoice_id: props.row?.id, amount: received.value, with_tax_invoice: !props.row?.tax_invoice_generated_at,
    payments: lines.value.filter(l => Number(l.amount) > 0).map(l => ({
      ...l, cheque_number: l.method === 'Cheque' ? l.cheque_number : null, cheque_date: l.method === 'Cheque' ? l.cheque_date : null,
      bank: bankLike(l) ? l.bank : null, bank_account_number: bankLike(l) ? l.bank_account_number : null, bank_account_name: bankLike(l) ? l.bank_account_name : null,
    })),
    deposit_collection_id: deposit.value?.id, adjust_amount: Number(adjustAmount.value) > 0 ? adjustAmount.value : undefined,
  })
}
const viewOnly = computed(() => !!props.row?.premium_collection)
watch(() => [props.modelValue, props.row], () => {
  if (!props.modelValue || !props.row) return
  clearDeposit(); showDeposit.value = false
  const c = props.row.premium_collection
  if (c) {
    lines.value = (c.payments || []).map(p => ({ method: p.method, amount: p.amount, cheque_number: p.cheque_number || '', cheque_date: day(p.cheque_date), bank: p.bank || '', bank_account_number: p.bank_account_number || '', bank_account_name: p.bank_account_name || '' }))
    adjustAmount.value = c.adjust_amount || ''
    // collections saved before split payments have no lines: rebuild one from the old fields
    if (!lines.value.length && Number(c.amount || 0) > Number(c.adjust_amount || 0)) lines.value = [{ method: c.payment_mode, amount: Math.round((Number(c.amount || 0) - Number(c.adjust_amount || 0)) * 100) / 100, cheque_number: c.cheque_number || '', cheque_date: day(c.cheque_date) }]
  } else lines.value = [newLine()]
  if (c) return Object.assign(form, blank(), c, { date: c.date, deposit_bank: c.bank_account_id ? String(c.bank_account_id) : '', vat_bill: props.row.tax_invoice_number || '', fiscal_year: props.fiscalYear })
  Object.assign(form, blank(), {
    vat_bill: props.row.tax_invoice_number || '', fiscal_year: props.fiscalYear,
    contact: props.row.client_phone || '',
  })
  autoBank()
})
const autoBank = () => { if (!viewOnly.value && !form.deposit_bank && bankAccounts.value.length === 1) form.deposit_bank = String(bankAccounts.value[0].id) }
watch(bankAccounts, autoBank)
</script>
