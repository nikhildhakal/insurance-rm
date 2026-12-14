<template>
  <div class="flex flex-wrap items-start gap-3">
    <div class="w-48"><AppInput :model-value="receipt" label="Receipt No." placeholder="Deposit receipt number" :hint="message" @update:model-value="onReceipt" @keydown.enter.prevent="find" /></div>
    <div class="w-40"><AppSelect :model-value="fiscalYearId" label="Fiscal Year" :options="fiscalYears" @update:model-value="onFiscalYear" /></div>
    <div class="w-44"><AppInput :model-value="selected?.remaining ?? ''" label="Deposit Balance" readonly /></div>
    <div class="w-44"><AppInput :model-value="amount" type="number" label="Adjustment Amount" :disabled="!selected" :max="selected?.remaining" @update:model-value="$emit('update:amount', $event)" /></div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import api from '@/lib/axios'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'

const props = defineProps({ selected: { type: Object, default: null }, amount: { type: [String, Number], default: '' } })
const emit = defineEmits(['select', 'update:amount'])

const receipt = ref(''), message = ref(''), fiscalYearId = ref('all'), fiscalYears = ref([{ value: 'all', label: 'All' }])
let request = 0, timer

// A deposit picked elsewhere (history, newly added) fills the receipt field.
watch(() => props.selected, d => { if (d) { receipt.value = d.receipt_no; message.value = '' } }, { immediate: true })

const find = async () => {
  clearTimeout(timer)
  const id = ++request, value = String(receipt.value).trim()
  if (!value) return
  try {
    const { data } = await api.get('/api/deposit-collections', {
      params: { receipt: value, available: 1, per_page: 2, fiscal_year_id: fiscalYearId.value !== 'all' ? fiscalYearId.value : undefined },
    })
    if (id !== request) return
    if (data.total === 1) return emit('select', data.data[0])
    message.value = data.total ? 'Several deposits match. Select the fiscal year or enter the full receipt number.' : 'No deposit with a balance found.'
  } catch { if (id === request) message.value = 'Could not load the deposit.' }
}
const search = () => {
  request++
  clearTimeout(timer)
  message.value = ''
  emit('select', null)
  timer = setTimeout(find, 400)
}
const onReceipt = value => { receipt.value = value; search() }
const onFiscalYear = value => { fiscalYearId.value = value || 'all'; search() }

onMounted(async () => {
  try {
    const { data } = await api.get('/api/policy/fiscal-years')
    fiscalYears.value = [{ value: 'all', label: 'All' }, ...(data.data || []).map(y => ({ value: String(y.id), label: y.fiscal_year }))]
  } catch { /* keep "All" */ }
})
onBeforeUnmount(() => { request++; clearTimeout(timer) })
</script>
