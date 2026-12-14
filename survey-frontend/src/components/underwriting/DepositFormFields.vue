<template>
  <div class="space-y-3">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <AppInput model-value="" label="Receipt No." placeholder="Auto generated" readonly />
      <AppInput v-model="form.date" type="date" label="Date" />
      <AppInput :model-value="fiscalYearName" label="Fiscal Year" readonly />
      <div class="lg:col-span-2">
        <AppSelect v-model="form.client_id" label="Insured Name" :options="clientOptions" :disabled="lockClient" placeholder="Search insured name or customer id" search-placeholder="Type name or customer id..." />
      </div>
      <AppInput :model-value="clientCode" label="Customer Code" readonly />
      <AppSelect v-model="form.payment_mode" label="Payment Method" :options="modes" />
      <AppInput v-model="form.amount" type="number" label="Deposit Amount" />
      <template v-if="form.payment_mode === 'Cheque'">
        <AppInput v-model="form.cheque_number" label="Cheque Number *" placeholder="Cheque no." />
        <AppInput v-model="form.cheque_date" type="date" label="Cheque Date *" />
      </template>
    </div>

    <div v-if="bankLike" class="grid gap-3 sm:grid-cols-3">
      <AppSelect v-model="form.bank" label="Bank *" :options="bankNames" placeholder="Select bank" />
      <AppInput v-model="form.bank_account_number" label="Bank Account Number *" />
      <AppInput v-model="form.bank_account_name" label="Bank Account Name *" />
    </div>

    <fieldset class="rounded border border-slate-200 p-3 dark:border-slate-700">
      <legend class="px-1 text-xs text-slate-500">Conductor Details</legend>
      <div v-if="copyFrom" class="mb-2 flex justify-end">
        <AppButton size="sm" variant="secondary" @click="copyConductor">Same as Premium Collection conductor</AppButton>
      </div>
      <div class="grid gap-3 sm:grid-cols-3">
        <AppInput v-model="form.first_name" label="First Name" />
        <AppInput v-model="form.middle_name" label="Middle Name" />
        <AppInput v-model="form.last_name" label="Last Name" />
        <AppSelect v-model="form.gender" label="Gender" :options="genders" placeholder="---Select----" />
        <AppInput v-model="form.contact" label="Contact Number" />
        <AppInput v-model="form.address" label="Address" />
        <AppInput v-model="form.citizenship_no" label="Citizenship No." />
        <AppInput v-model="form.occupation" label="Occupation" />
        <AppInput v-model="form.father_name" label="Father Name" />
      </div>
    </fieldset>

    <div class="grid gap-3">
      <AppSelect v-model="form.bank_account_id" label="Bank (Deposit To) *" :options="bankOptions" placeholder="Select bank account" />
      <AppInput v-model="form.remarks" label="Remarks" />
    </div>
  </div>
</template>

<script>
export const CONDUCTOR_KEYS = ['first_name', 'middle_name', 'last_name', 'gender', 'contact', 'address', 'citizenship_no', 'occupation', 'father_name']
export const blankDeposit = () => ({
  client_id: '', date: new Date().toISOString().slice(0, 10), payment_mode: 'Bank Advice', bank_account_id: '', amount: '', remarks: '',
  cheque_number: '', cheque_date: new Date().toISOString().slice(0, 10), bank: '', bank_account_number: '', bank_account_name: '',
  ...Object.fromEntries(CONDUCTOR_KEYS.map(k => [k, ''])),
})
</script>

<script setup>
import { computed, ref } from 'vue'
import api from '@/lib/axios'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppButton from '@/components/ui/AppButton.vue'

const props = defineProps({
  form: { type: Object, required: true },
  clientOptions: { type: Array, default: () => [] },
  bankOptions: { type: Array, default: () => [] },
  modes: { type: Array, default: () => [] },
  clientCode: { type: [String, Number], default: '' },
  fiscalYearName: { type: String, default: '' },
  lockClient: Boolean,
  copyFrom: { type: Object, default: null }, // conductor to copy from (premium collection form)
})
const bankNames = ref([])
api.get('/api/lookups/bank_finances').then(({ data }) => { bankNames.value = data.map(b => ({ value: b.value_en, label: b.value_en })) }).catch(() => {})
const genders = [{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }, { value: 'other', label: 'Other' }]
const bankLike = computed(() => ['Cheque', 'Bank Advice'].includes(props.form.payment_mode))
const copyConductor = () => CONDUCTOR_KEYS.forEach(k => { props.form[k] = props.copyFrom?.[k] ?? '' })
</script>
