<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'

const active = ref('policy')
const activeDocumentTab = ref('documents')
const loading = ref(false)
const saving = ref(false)
const forms = reactive({ policy: { components: [], codes: {}, formats: {}, separator: '/', sequence_length: 6 }, document: { components: [], codes: {}, formats: {}, separator: '/', sequence_length: 6 } })
const options = [
  ['client_id', 'Customer ID'], ['document_type_code', 'Document Type Code'], ['branch_code', 'Branch Code'], ['department_code', 'Department Code'], ['class_code', 'Class Code'],
  ['policy_type_code', 'Policy Type Code'], ['sequence', 'Auto Number'], ['fiscal_year', 'Fiscal Year'], ['policy_number', 'Policy Number'],
]
const defaultDocumentComponents = ['department_code', 'class_code', 'document_type_code', 'branch_code', 'sequence', 'fiscal_year']
const defaultCodes = {
  draft: 'DRAFT', debit_note: 'DRNOTE', inward_facultative: 'IF',
  inward_fresh: '51', inward_renewal: '52', inward_additional: '53', inward_nill: '54', inward_refund: '55', inward_cancellation: '56',
  fresh_policy: '01', renewal_policy: '02', endorsement: '03',
  additional_endorsement: '03', refund_endorsement: '03', cancellation_endorsement: '03', ownership_transfer_endorsement: '03', nil_endorsement: '03',
  additional_endorsement_prefix: 'ADD', refund_endorsement_prefix: 'REF', cancellation_endorsement_prefix: 'CAN', ownership_transfer_endorsement_prefix: 'OWN', nil_endorsement_prefix: 'NIL',
  tax_invoice: 'TI', credit_note: 'CN', premium_collection: 'PPR', deposit_collection: 'DCR',
}
const endorsementFormat = 'Branch Code / Department Code / Class Code / Prefix / Code (03) / Endorsement Number (Auto Generated) / Fiscal Year'
const documentTabs = [
  { id: 'documents', label: 'Documents', title: 'Document Control', rows: [['draft', 'Draft Policy', 'Department Code / Class Code / Branch Code / Draft Number (Auto Generated) / Fiscal Year'], ['debit_note', 'Debit Note', 'Department Code / Class Code / Branch Code / Debit Note Number (Auto Generated) / Fiscal Year']] },
  { id: 'policy-types', label: 'Policy Types', title: 'Policy Type', rows: [['fresh_policy', 'Fresh Policy', 'Branch Code / Department Code / Class Code / Policy Type Code / Fresh Policy Number (Auto Generated) / Fiscal Year'], ['renewal_policy', 'Renewal Policy', 'Branch Code / Department Code / Class Code / Policy Type Code / Renewal Policy Number (Auto Generated) / Fiscal Year'], ['endorsement', 'Endorsement', 'Branch Code / Department Code / Class Code / Policy Type Code / Endorsement Policy Number (Auto Generated) / Fiscal Year']] },
  { id: 'endorsements', label: 'Endorsement Types', title: 'Endorsement Type', rows: [['additional_endorsement', 'Additional Endorsement', endorsementFormat], ['refund_endorsement', 'Refund Endorsement', endorsementFormat], ['cancellation_endorsement', 'Cancellation Endorsement', endorsementFormat], ['ownership_transfer_endorsement', 'Ownership Transfer Endorsement', endorsementFormat], ['nil_endorsement', 'Nil Endorsement', endorsementFormat]] },
  { id: 'sales-invoices', label: 'Sales Invoices', title: 'Sales Invoice', rows: [['tax_invoice', 'Tax Invoice', 'Branch Code / Invoice Number (Auto Generated) / Fiscal Year'], ['credit_note', 'Credit Note (Sales Return)', 'Branch Code / Credit Note Number (Auto Generated) / Fiscal Year']] },
  { id: 'vat-bills', label: 'VAT Bills', title: 'VAT Bill', rows: [['vat_bill', 'VAT Bill', 'Invoice Number (Auto Generated) / Fiscal Year']] },
  { id: 'receipts', label: 'Receipts', title: 'Premium Collection Receipt', rows: [['premium_collection', 'Premium Collection', 'Branch Code / Receipt Number (Auto Generated) / Fiscal Year'], ['deposit_collection', 'Deposit Collection', 'Branch Code / Receipt Number (Auto Generated) / Fiscal Year']] },
  { id: 'inward-facultative', label: 'Inward Facultive Document', title: 'Inward Facultative Document No', rows: [['inward_fresh', 'Inward Fresh'], ['inward_renewal', 'Inward Renewal'], ['inward_additional', 'Inward Additional'], ['inward_nill', 'Inward Nill'], ['inward_refund', 'Inward Refund'], ['inward_cancellation', 'Inward Cancellation']].map(([code, label]) => [code, label, 'Department Code / Class Code / Document Type Code / Auto Number / Fiscal Year']) },
]
const separators = [{ value: '-', label: 'Hyphen (-)' }, { value: '/', label: 'Slash (/)' }, { value: 'none', label: 'No separator' }]
const inwardFormat = computed(() => forms.document.formats.inward_facultative)
const inwardOptions = options.filter(option => !['policy_number', 'policy_type_code'].includes(option[0]))
const inwardFormatDescription = computed(() => {
  const componentLabels = inwardFormat.value.components.map(component => component === 'document_type_code'
    ? 'Document Type Code'
    : component === 'sequence'
      ? 'Inward Facultative Number (Auto Generated)'
      : inwardOptions.find(option => option[0] === component)?.[1] || component)
  return componentLabels.join(inwardFormat.value.separator === 'none' ? '' : inwardFormat.value.separator)
})
function normalizeInwardComponents(components) {
  const next = [...(components || [])]
  if (!next.includes('document_type_code')) {
    const index = next.indexOf('branch_code')
    next.splice(index === -1 ? next.length : index, 0, 'document_type_code')
  }
  return [...new Set(next)]
}
function normalizeDocumentComponents(components) {
  const next = [...(components || [])]
  for (const component of ['department_code', 'class_code']) {
    if (!next.includes(component)) {
      const index = next.indexOf('document_type_code')
      next.splice(index === -1 ? 0 : index, 0, component)
    }
  }
  return [...new Set(next)]
}
async function load() {
  loading.value = true
  try {
    const { data } = await api.get('/api/numbering-settings')
    data.forEach(item => {
      const components = item.type === 'document' ? normalizeDocumentComponents(item.components?.length <= 1 ? defaultDocumentComponents : item.components) : (item.components || []).filter(value => value !== 'policy_number')
      const codes = { ...(item.type === 'document' ? defaultCodes : {}), ...item.codes }
      const formats = item.type === 'document'
        ? {
            ...item.formats,
            inward_facultative: {
              components: normalizeInwardComponents(item.formats?.inward_facultative?.components || components),
              separator: item.formats?.inward_facultative?.separator || item.separator || '/',
              sequence_length: item.formats?.inward_facultative?.sequence_length || item.sequence_length || 6,
            },
          }
        : (item.formats || {})
      forms[item.type] = { components, codes, formats, separator: item.separator === '-' ? '/' : (item.separator || '/'), sequence_length: item.sequence_length || 6 }
    })
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to load numbering settings') }
  finally { loading.value = false }
}
async function save() {
  saving.value = true
  try { await api.put(`/api/numbering-settings/${active.value}`, forms[active.value]); toast.success('Numbering settings saved') }
  catch (error) { toast.error(error.response?.data?.message || 'Failed to save numbering settings') }
  finally { saving.value = false }
}
onMounted(load)
function orderOf(value) { const index = forms[active.value].components.indexOf(value); return index === -1 ? '' : index + 1 }
function toggleComponent(value) {
  const components = forms[active.value].components
  forms[active.value].components = components.includes(value) ? components.filter(item => item !== value) : [...components, value]
}
function setOrder(value, order) {
  const components = forms[active.value].components.filter(item => item !== value)
  const index = Math.max(0, Math.min(components.length, Number(order) - 1))
  components.splice(index, 0, value)
  forms[active.value].components = components
}
function inwardOrderOf(value) { const index = inwardFormat.value.components.indexOf(value); return index === -1 ? '' : index + 1 }
function toggleInwardComponent(value) {
  const components = inwardFormat.value.components
  inwardFormat.value.components = components.includes(value) ? components.filter(item => item !== value) : [...components, value]
}
function setInwardOrder(value, order) {
  const components = inwardFormat.value.components.filter(item => item !== value)
  components.splice(Math.max(0, Math.min(components.length, Number(order) - 1)), 0, value)
  inwardFormat.value.components = components
}
const visibleOptions = computed(() => active.value === 'policy' ? options.filter(option => !['policy_number', 'document_type_code'].includes(option[0])) : options)
const codeOptions = computed(() => active.value === 'policy'
  ? [['fresh_policy', 'Fresh Policy'], ['renewal_policy', 'Renewal Policy'], ['endorsement', 'Endorsement']]
  : [['draft', 'Draft Policy'], ['debit_note', 'Debit Note'], ['tax_invoice', 'Tax Invoice'], ['credit_note', 'Credit Note'], ['premium_collection', 'Premium Collection'], ['deposit_collection', 'Deposit Collection']])
// VAT Bill deliberately shares Tax Invoice numbering and code.
const numberingCodeKey = code => code === 'vat_bill' ? 'tax_invoice' : code
</script>

<template>
  <AppCard title="Numbering System" subtitle="Configure automatic policy and document numbers.">
    <div class="mb-4 flex gap-2 border-b border-gray-200 dark:border-gray-700">
      <button v-for="tab in [{ id: 'policy', label: 'Policy No' }, { id: 'document', label: 'Document No' }]" :key="tab.id" type="button" class="border-b-2 px-4 py-2 text-sm font-medium" :class="active === tab.id ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500'" @click="active = tab.id">{{ tab.label }}</button>
    </div>
    <div v-if="loading" class="py-6 text-center text-sm text-gray-500">Loading...</div>
    <div v-else class="space-y-5">
      <div v-if="active === 'document'" class="flex gap-1 overflow-x-auto border-b border-gray-200 dark:border-gray-700" role="tablist" aria-label="Document numbering categories">
        <button v-for="tab in documentTabs" :key="tab.id" type="button" class="whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium" :class="activeDocumentTab === tab.id ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500'" @click="activeDocumentTab = tab.id">{{ tab.label }}</button>
      </div>
      <div v-if="active === 'document'" class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
        <div class="grid grid-cols-[1.4fr_0.5fr_2fr] bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-300"><span>{{ documentTabs.find(tab => tab.id === activeDocumentTab)?.title }}</span><span>{{ activeDocumentTab === 'endorsements' ? 'Prefix / Code' : 'Code' }}</span><span>Numbering System</span></div>
        <div v-for="row in documentTabs.find(tab => tab.id === activeDocumentTab)?.rows" :key="row[0]" class="grid grid-cols-[1.4fr_0.5fr_2fr] items-center gap-2 border-t border-gray-200 px-4 py-3 text-sm dark:border-gray-700"><span>{{ row[1] }}</span><span class="flex gap-1"><input v-if="activeDocumentTab === 'endorsements'" v-model="forms.document.codes[`${row[0]}_prefix`]" aria-label="Prefix" class="w-16 min-w-0 rounded border border-gray-300 bg-transparent px-2 py-1 font-mono text-sm dark:border-gray-600 dark:text-gray-100" maxlength="30" /><input v-model="forms.document.codes[numberingCodeKey(row[0])]" aria-label="Code" class="w-16 min-w-0 rounded border border-gray-300 bg-transparent px-2 py-1 font-mono text-sm dark:border-gray-600 dark:text-gray-100" maxlength="30" /></span><span class="text-gray-500 dark:text-gray-400">{{ activeDocumentTab === 'inward-facultative' ? inwardFormatDescription : row[2] }}</span></div>
      </div>
      <div v-if="active === 'document' && activeDocumentTab === 'inward-facultative'" class="space-y-4 rounded-lg border border-indigo-200 p-4 dark:border-indigo-900">
        <div>
          <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Inward Facultative Document Format</h3>
          <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Configure this format independently from other document numbers.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <AppSelect v-model="inwardFormat.separator" label="Separator" :options="separators" />
          <AppSelect v-model="inwardFormat.sequence_length" label="Auto Number Length" :options="[4, 5, 6, 7, 8].map(value => ({ value, label: String(value) }))" />
        </div>
        <div>
          <p class="mb-2 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-300"><span>Number components</span><span class="text-xs font-medium">Preview: {{ inwardFormatDescription || '—' }}</span></p>
          <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <label v-for="option in inwardOptions" :key="option[0]" class="flex items-center justify-between gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-700">
              <span class="flex items-center gap-2"><input :checked="inwardFormat.components.includes(option[0])" :disabled="['document_type_code', 'sequence'].includes(option[0])" type="checkbox" @change="toggleInwardComponent(option[0])" />{{ option[0] === 'document_type_code' ? 'Document Type Code' : option[0] === 'sequence' ? 'Inward Facultative Number' : option[1] }}</span><input v-if="inwardOrderOf(option[0])" class="w-14 rounded border border-gray-300 bg-transparent px-2 py-1 text-center text-gray-700 dark:border-gray-600 dark:text-gray-200" type="number" min="1" :value="inwardOrderOf(option[0])" @change="setInwardOrder(option[0], $event.target.value)" />
            </label>
          </div>
        </div>
      </div>
      <div v-if="active !== 'document' || activeDocumentTab !== 'inward-facultative'" class="grid gap-4 sm:grid-cols-2">
        <AppSelect v-model="forms[active].separator" label="Separator" :options="separators" />
        <AppSelect v-model="forms[active].sequence_length" label="Auto Number Length" :options="[4, 5, 6, 7, 8].map(value => ({ value, label: String(value) }))" />
      </div>
      <div v-if="active !== 'document' || activeDocumentTab !== 'inward-facultative'">
        <p class="mb-2 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-300"><span>Number components</span><span class="text-xs font-medium text-gray-700 dark:text-gray-200">Preview: {{ forms[active].components.join(forms[active].separator === 'none' ? '' : forms[active].separator) || '—' }}</span></p>
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
          <label v-for="option in visibleOptions" :key="option[0]" class="flex items-center justify-between gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-700">
            <span class="flex items-center gap-2"><input :checked="forms[active].components.includes(option[0])" type="checkbox" @change="toggleComponent(option[0])" />{{ option[1] }}</span><input v-if="orderOf(option[0])" class="w-14 rounded border border-gray-300 bg-transparent px-2 py-1 text-center text-gray-700 dark:border-gray-600 dark:text-gray-200" type="number" min="1" :value="orderOf(option[0])" @change="setOrder(option[0], $event.target.value)" />
          </label>
        </div>
      </div>
      <div v-if="active === 'policy' && forms[active].components.includes('policy_type_code')" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <AppInput v-for="option in codeOptions" :key="option[0]" v-model="forms[active].codes[option[0]]" :label="`${option[1]} Code`" placeholder="e.g. 01 or PPR" />
      </div>
      <div class="flex justify-end"><AppButton variant="primary" :loading="saving" @click="save">Save</AppButton></div>
    </div>
  </AppCard>
</template>
