<script setup>
import AppInput from '@/components/ui/AppInput.vue'
import { computed, onMounted, ref, watch } from 'vue'
import { Copy, Loader2, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

const records       = ref([])
const products      = ref([])
const loading       = ref(false)
const initialLoading = ref(true)
const saving        = ref(false)
const deleteTarget  = ref(null)
const editDraft     = ref(null)
const fiscalYear    = ref('')
const savedYears    = ref([])
const treatyTypes   = ref([])
const treatyTypeDraft = ref(null)
const treatyTypeSaving = ref(false)
const treatyTypeSequenceChanged = ref(false)
const treatyTypeSequenceDrafts = ref(new Map())
const treatyTypeDeleteTarget = ref(null)
const treatyAddDraft = ref(null)
const treatySaving = ref(false)
const treatyDeleteTarget = ref(null)
const copyDraft = ref(null)
const copyingTreaty = ref(false)
const treatyFilters = ref({ department_id: '', product_id: '', calculation_type: '' })
const appliedTreatyFilters = ref({ department_id: '', product_id: '', calculation_type: '' })

// Tracks which saved (has row.id) rows are currently in edit mode.
// Rows without an id (newly added, unsaved) are always editable.
const editingIds = ref(new Set())

const emptyRow = () => ({
  id: null,
  department_id: '',
  product_id: '',
  date: '',
  year: '',
  direct_cession_percentage: '',
  direct_cession_maximum_si_limit: '',
  retention_percentage: '',
  retention_maximum_si_limit: '',
  risk_type: '',
  quota_share_percentage: '',
  quota_share_maximum_si_limit: '',
  surplus: '',
  total_treaty_limit: '',
})

const settingNumericFields = [
  'direct_cession_percentage',
  'direct_cession_maximum_si_limit',
  'retention_percentage',
  'retention_maximum_si_limit',
  'quota_share_percentage',
  'quota_share_maximum_si_limit',
  'surplus',
  'total_treaty_limit',
]
const formatSettingNumber = value => {
  if (value === null || value === '') return null
  const number = Number(String(value).replace(/,/g, ''))
  return Number.isFinite(number) ? number.toFixed(4) : null
}
const formatFieldLabel = field => ({
  direct_cession_percentage: 'Direct Session Percentage',
  direct_cession_maximum_si_limit: 'Direct Session Maximum SI Limit',
}[field] || field.replaceAll('_', ' ').replace(/\b\w/g, value => value.toUpperCase()))

// Department options (Motor Insurance hidden)
const departmentOptions = computed(() => {
  const seen = new Set()
  return products.value
    .filter(p => { if (seen.has(p.department_id)) return false; seen.add(p.department_id); return true })
    .map(p => ({ value: p.department_id, label: p.department?.name || p.department_name }))
})

const fiscalYearOptions = computed(() =>
  savedYears.value.map(y => ({ value: y, label: y }))
)
const treatyTypeOptions = computed(() => treatyTypes.value.map(type => ({ value: type.name, label: type.name })))
const calculationTypeOptions = [
  { value: 'Premium', label: 'Premium' },
  { value: 'Third Party', label: 'Third Party' },
  { value: 'RSD/MD/ST', label: 'RSD/MD/ST' },
  { value: 'Personal Accident', label: 'Personal Accident' },
]
const copyCalculationTypeOptions = [{ value: '', label: 'Keep source calculation type' }, ...calculationTypeOptions]
const filterClassOptions = computed(() => products.value
  .filter(product => !treatyFilters.value.department_id || String(product.department_id) === String(treatyFilters.value.department_id))
  .map(product => ({ value: product.id, label: product.product_name })))
const filteredRecords = computed(() => records.value.filter(row => {
  const filters = appliedTreatyFilters.value
  return (!filters.department_id || String(row.department_id) === String(filters.department_id))
    && (!filters.product_id || String(row.product_id) === String(filters.product_id))
    && (!filters.calculation_type || row.calculation_type === filters.calculation_type)
}))
const distributionTypeOptions = [
  { value: 'Reinsurance', label: 'Reinsurance' },
  { value: 'Claim', label: 'Claim' },
]

// Per-row product options scoped to that row's department
function productOptionsFor(row) {
  return products.value
    .filter(p => String(p.department_id) === String(row.department_id))
    .map(p => ({ value: p.id, label: p.product_name }))
}
const copySourceRows = computed(() => {
  const draft = copyDraft.value
  if (!draft) return []
  return records.value.filter(row => String(row.department_id) === String(draft.source_department_id)
    && (!draft.source_product_id || String(row.product_id) === String(draft.source_product_id)))
})
const copySourceClassOptions = computed(() => [
  { value: '', label: 'All classes' },
  ...(copyDraft.value?.source_department_id ? productOptionsFor({ department_id: copyDraft.value.source_department_id }) : []),
])
function applyTreatyFilters() { appliedTreatyFilters.value = { ...treatyFilters.value } }
function resetTreatyFilters() {
  treatyFilters.value = { department_id: '', product_id: '', calculation_type: '' }
  appliedTreatyFilters.value = { department_id: '', product_id: '', calculation_type: '' }
}

const deleteModalOpen = computed({
  get: () => Boolean(deleteTarget.value),
  set: v => { if (!v) deleteTarget.value = null },
})
const editModalOpen = computed({
  get: () => Boolean(editDraft.value),
  set: value => { if (!value) editDraft.value = null },
})
const treatyTypeModalOpen = computed({
  get: () => Boolean(treatyTypeDraft.value),
  set: value => { if (!value) treatyTypeDraft.value = null },
})
const treatyTypeDeleteModalOpen = computed({
  get: () => Boolean(treatyTypeDeleteTarget.value),
  set: value => { if (!value) treatyTypeDeleteTarget.value = null },
})
const treatyAddModalOpen = computed({
  get: () => Boolean(treatyAddDraft.value),
  set: value => { if (!value) treatyAddDraft.value = null },
})
const treatyDeleteModalOpen = computed({
  get: () => Boolean(treatyDeleteTarget.value),
  set: value => { if (!value) treatyDeleteTarget.value = null },
})
const copyModalOpen = computed({
  get: () => Boolean(copyDraft.value),
  set: value => { if (!value) copyDraft.value = null },
})

async function loadTreatyTypes() {
  try {
    const { data } = await api.get('/api/treaty-types')
    treatyTypes.value = data.data || data
  } catch { toast.error('Failed to load treaty types') }
}

function addTreatyType() { treatyTypeSequenceChanged.value = false; treatyTypeSequenceDrafts.value = new Map(); treatyTypeDraft.value = { name: '', sequence: treatyTypes.value.length + 1, isNew: true } }
function editTreatyType(type) { treatyTypeSequenceChanged.value = false; treatyTypeSequenceDrafts.value = new Map(); treatyTypeDraft.value = { ...type } }

async function saveTreatyType() {
  const name = treatyTypeDraft.value?.name?.trim()
  const sequence = Number(treatyTypeDraft.value?.sequence)
  if (!name) {
    if (treatyTypeSequenceChanged.value) {
      return saveTreatyTypeSequences()
    }
    else toast.error('Enter treaty type name.')
    return
  }
  if (!Number.isInteger(sequence) || sequence < 1) return toast.error('Enter a valid sequence number.')
  treatyTypeSaving.value = true
  try {
    const draft = treatyTypeDraft.value
    const { data } = draft.id
      ? await api.put(`/api/treaty-types/${draft.id}`, { name, sequence })
      : await api.post('/api/treaty-types', { name, sequence })
    if (draft.id) treatyTypes.value = treatyTypes.value.map(item => item.id === draft.id ? data : item)
    else treatyTypes.value = [...treatyTypes.value, data].sort((a, b) => a.sequence - b.sequence)
    treatyTypeDraft.value = { name: '', sequence: treatyTypes.value.length + 1, isNew: true }
    treatyTypeSequenceChanged.value = false
    treatyTypeSequenceDrafts.value = new Map()
    toast.success('Treaty type saved')
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to save treaty type') }
  finally { treatyTypeSaving.value = false }
}

function updateTreatyTypeSequence(type, event) {
  treatyTypeSequenceChanged.value = true
  if (event.target.value === '') return
  const sequence = Number(event.target.value)
  if (!Number.isInteger(sequence) || sequence < 1) {
    event.target.value = type.sequence
    return toast.error('Enter a valid sequence number.')
  }
  type.sequence = sequence
  const drafts = new Map(treatyTypeSequenceDrafts.value)
  drafts.set(type.id, sequence)
  treatyTypeSequenceDrafts.value = drafts
  treatyTypeSequenceChanged.value = true
}

async function saveTreatyTypeSequences() {
  treatyTypeSaving.value = true
  try {
    for (const [id, sequence] of treatyTypeSequenceDrafts.value) {
      const type = treatyTypes.value.find(item => item.id === id)
      if (type) await api.put(`/api/treaty-types/${id}`, { name: type.name, sequence })
    }
    await loadTreatyTypes()
    treatyTypeSequenceChanged.value = false
    treatyTypeSequenceDrafts.value = new Map()
    toast.success('Saved successfully')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save sequence')
  } finally {
    treatyTypeSaving.value = false
  }
}

async function deleteTreatyType(type) {
  treatyTypeDeleteTarget.value = type
}

async function confirmDeleteTreatyType() {
  const type = treatyTypeDeleteTarget.value
  if (!type) return
  try {
    await api.delete(`/api/treaty-types/${type.id}`)
    treatyTypes.value = treatyTypes.value.filter(item => item.id !== type.id)
    toast.success('Treaty type deleted')
  } catch { toast.error('Failed to delete treaty type') }
  finally { treatyTypeDeleteTarget.value = null }
}

const rowNumber = row => records.value.findIndex(item => item === row) + 1

// Returns true when the row should render editable inputs instead of plain text.
// New/unsaved rows (no id yet) are always in edit mode.
function isEditing(row) {
  return !row.id || editingIds.value.has(row.id)
}

// Toggles edit mode for a saved row (rows without an id are always editable, so no-op).

function openEdit(row) {
  editDraft.value = {
    ...row,
    sortOrder: rowNumber(row),
  }
}

async function saveEdit() {
  const draft = editDraft.value
  if (!draft) return
  if (!draft.id) {
    if (!draft.department_id || !draft.product_id) return toast.error('Select department and product.')
    const newRow = { ...draft }
    delete newRow.sortOrder
    delete newRow.isNew
    recalcTotalTreatyLimit(newRow)
    records.value.push(newRow)
    if (await saveRecords()) editDraft.value = null
    return
  }
  const row = records.value.find(item => item.id === draft.id)
  if (!row) return
  const fields = [
    'department_id', 'product_id', 'risk_type',
    'direct_cession_percentage', 'direct_cession_maximum_si_limit',
    'retention_percentage', 'retention_maximum_si_limit',
    'quota_share_percentage', 'quota_share_maximum_si_limit', 'surplus',
  ]
  fields.forEach(key => { row[key] = draft[key] })
  recalcTotalTreatyLimit(row)
  patchSortOrder(row, draft.sortOrder)
  if (await saveRecords()) editDraft.value = null
}

function departmentLabel(row) {
  const match = departmentOptions.value.find(o => String(o.value) === String(row.department_id))
  return match ? match.label : '-'
}

function productLabel(row) {
  const match = productOptionsFor(row).find(o => String(o.value) === String(row.product_id))
  return match ? match.label : '-'
}

function patchSortOrder(row, value) {
  const current = records.value.findIndex(item => item === row)
  if (current < 0) return
  const target = Math.min(records.value.length, Math.max(1, Number(value || 1)))
  if (target === current + 1) return
  const rows = records.value.filter(item => item !== row)
  rows.splice(target - 1, 0, row)
  records.value = rows
}

function recalcTotalTreatyLimit(row) {
  row.total_treaty_limit = [
    row.direct_cession_maximum_si_limit,
    row.retention_maximum_si_limit,
    row.quota_share_maximum_si_limit,
    row.surplus,
  ].reduce((t, v) => t + (Number(v) || 0), 0)
}

async function loadProducts() {
  try {
    const { data } = await api.get('/api/products', { params: { per_page: 100 } })
    products.value = data.data || data
  } catch {
    toast.error('Failed to load products')
  }
}

async function loadFiscalYears() {
  try {
    const { data } = await api.get('/api/fiscal-years', { params: { per_page: 1000 } })
    const years = data.data || data
    savedYears.value = years.map(item => item.fiscal_year).filter(Boolean)
    fiscalYear.value = years.find(item => item.is_default)?.fiscal_year || savedYears.value[0] || ''
  } catch {
    savedYears.value = []
  }
}

// Loads ALL records — no filters required
async function loadRecords() {
  if (!fiscalYear.value) return
  loading.value = true
  try {
    const { data } = await api.get('/api/treaties', { params: { year: fiscalYear.value } })
    const rows = data.data || data
    records.value = rows.map(row => {
      const normalizedRow = {
        ...row,
        department_id: row.department_id ?? row.department?.id ?? '',
        product_id:    row.product_id    ?? row.product?.id    ?? '',
        retention_percentage: row.retention_percentage ?? '',
        retention_maximum_si_limit: row.retention_maximum_si_limit ?? row.retention ?? '',
        risk_type: row.risk_type ?? '',
      }
      settingNumericFields.forEach(key => {
        normalizedRow[key] = formatSettingNumber(normalizedRow[key]) ?? ''
      })
      return normalizedRow
    })
    records.value.forEach(recalcTotalTreatyLimit)
    // All freshly loaded (saved) rows start in view mode.
    editingIds.value = new Set()
  } catch {
    toast.error('Failed to load treaty setup')
    records.value = []
  } finally {
    loading.value = false
  }
}

function patch(row, key, value) {
  row[key] = value
  if (key !== 'total_treaty_limit') recalcTotalTreatyLimit(row)
}

// Changing a row's department resets that row's product
function onRowDepartmentChange(row, value) {
  row.department_id = value
  row.product_id = ''
}

function addRow() {
  if (!fiscalYear.value) return toast.error('Select fiscal year first.')
  const row = { ...emptyRow(), year: fiscalYear.value }
  recalcTotalTreatyLimit(row)
  editDraft.value = { ...row, sortOrder: records.value.length + 1, isNew: true }
}

function addTreaty() {
  treatyAddDraft.value = {
    treaty_type: '',
    department_id: '',
    product_id: '',
    year: fiscalYear.value || '',
    amount_limit: '',
    percent_limit: '',
    calculation_type: '',
    sequence: Math.max(0, ...records.value.map(row => Number(row.sequence) || 0)) + 1,
    distribution_type: '',
    disabled: false,
  }
}

function editTreaty(row) {
  treatyAddDraft.value = { ...row }
}

function deleteTreaty(row) {
  treatyDeleteTarget.value = row
}

function openCopyTreaty() {
  if (!fiscalYear.value) return toast.error('Select fiscal year first.')
  copyDraft.value = { source_department_id: '', source_product_id: '', target_department_id: '', target_product_id: '', calculation_type: '' }
}

async function copyTreatySetup() {
  const draft = copyDraft.value
  if (!draft?.source_department_id || !draft.target_department_id || !draft.target_product_id) {
    return toast.error('Select source and target department and class.')
  }
  const sourceRows = copySourceRows.value
  if (!sourceRows.length) return toast.error('No treaty setup found for the selected source.')
  const sameScope = String(draft.source_department_id) === String(draft.target_department_id)
    && (!draft.source_product_id || String(draft.source_product_id) === String(draft.target_product_id))
  if (sameScope && !draft.calculation_type) return toast.error('Select a different calculation type when copying to the same class.')
  if (sameScope && sourceRows.every(row => row.calculation_type === draft.calculation_type)) return toast.error('Select a different calculation type when copying to the same class.')
  copyingTreaty.value = true
  try {
    let sequence = Math.max(0, ...records.value.map(row => Number(row.sequence) || 0))
    for (const row of sourceRows) {
      await api.post('/api/treaties', {
        department_id: draft.target_department_id,
        product_id: draft.target_product_id,
        treaty_type: row.treaty_type,
        year: fiscalYear.value,
        amount_limit: row.amount_limit || null,
        percent_limit: row.percent_limit || null,
        calculation_type: draft.calculation_type || row.calculation_type || null,
        sequence: ++sequence,
        distribution_type: row.distribution_type || null,
        disabled: row.disabled,
      })
    }
    await loadRecords()
    copyDraft.value = null
    toast.success(`${sourceRows.length} treaty setup row(s) copied successfully`)
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to copy treaty setup')
  } finally {
    copyingTreaty.value = false
  }
}

async function saveTreaty() {
  const draft = treatyAddDraft.value
  if (!draft) return
  if (!draft.treaty_type || !draft.department_id || !draft.product_id || !draft.year) {
    return toast.error('Select treaty type, department, class, and fiscal year.')
  }
  if (!Number.isInteger(Number(draft.sequence)) || Number(draft.sequence) < 1) {
    return toast.error('Enter a valid sequence number.')
  }
  treatySaving.value = true
  try {
    const request = draft.id
      ? api.put(`/api/treaties/${draft.id}`, {
        ...draft,
        sequence: Number(draft.sequence),
        amount_limit: draft.amount_limit || null,
        percent_limit: draft.percent_limit || null,
      })
      : api.post('/api/treaties', {
      ...draft,
      sequence: Number(draft.sequence),
      amount_limit: draft.amount_limit || null,
      percent_limit: draft.percent_limit || null,
      })
    await request
    await loadFiscalYears()
    if (fiscalYear.value !== draft.year) fiscalYear.value = draft.year
    else await loadRecords()
    treatyAddDraft.value = null
    toast.success(draft.id ? 'Treaty updated successfully' : 'Treaty added successfully')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to add treaty')
  } finally {
    treatySaving.value = false
  }
}

async function confirmDeleteTreaty() {
  const treaty = treatyDeleteTarget.value
  if (!treaty) return
  try {
    await api.delete(`/api/treaties/${treaty.id}`)
    await loadRecords()
    toast.success('Treaty deleted successfully')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete treaty')
  } finally {
    treatyDeleteTarget.value = null
  }
}

function removeRow(row) {
  if (row.id) {
    deleteTarget.value = row
  } else {
    records.value = records.value.filter(item => item !== row)
  }
}

async function confirmDeleteRow() {
  if (!deleteTarget.value) return
  const row = deleteTarget.value
  try {
    await api.delete(`/api/reinsurance-settings/${row.id}`)
    records.value = records.value.filter(item => item !== row)
    toast.success('Row deleted')
  } catch {
    toast.error('Failed to delete row')
  } finally {
    deleteTarget.value = null
  }
}

async function saveRecords() {
  if (!fiscalYear.value) {
    toast.error('Select fiscal year first.')
    return false
  }
  const missingScope = records.value.some(r => !r.department_id || !r.product_id)
  if (missingScope) {
    toast.error('Select department and product for every row.')
    return false
  }
  saving.value = true
  try {
    records.value.forEach(row => { row.year = fiscalYear.value })
    records.value.forEach(recalcTotalTreatyLimit)
    const normalizedRecords = records.value.map(row => {
      const normalizedRow = { ...row }
      settingNumericFields.forEach(key => {
        normalizedRow[key] = formatSettingNumber(row[key])
      })
      return normalizedRow
    })
    records.value = normalizedRecords
    await api.post('/api/reinsurance-settings/bulk', { records: normalizedRecords })
    await loadFiscalYears()
    await loadRecords()
    toast.success('Treaty setup saved')
    return true
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save')
    return false
  } finally {
    saving.value = false
  }
}

watch(fiscalYear, loadRecords)

onMounted(async () => {
  try {
    await Promise.all([loadProducts(), loadFiscalYears(), loadTreatyTypes()])
  } finally {
    initialLoading.value = false
  }
})
</script>

<template>
  <AppLayout>
    <AppCard title="Treaty Setup" :buttons="true">
      <template #buttons>
        <AppButton variant="success" class="mr-2" @click="addTreaty"><Plus class="mr-1 h-4 w-4" /> Add Treaty</AppButton>
        <AppButton variant="secondary" class="mr-2" @click="openCopyTreaty"><Copy class="mr-1 h-4 w-4" /> Copy Treaty Setup</AppButton>
        <AppButton variant="primary" @click="addTreatyType"><Plus class="mr-1 h-4 w-4" /> Add Treaty Type</AppButton>
      </template>
      <div v-if="initialLoading" class="flex min-h-64 items-center justify-center">
        <Loader2 class="h-7 w-7 animate-spin text-indigo-600" />
      </div>
      <div v-else>
       <div class="mb-4 grid grid-cols-1 items-end gap-3 md:grid-cols-5">
         <AppSelect v-model="fiscalYear" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select fiscal year" />
         <AppSelect v-model="treatyFilters.department_id" label="Department" :options="departmentOptions" placeholder="All departments" @update:modelValue="treatyFilters.product_id = ''" />
         <AppSelect v-model="treatyFilters.product_id" label="Class" :options="filterClassOptions" :disabled="!treatyFilters.department_id" placeholder="All classes" />
         <AppSelect v-model="treatyFilters.calculation_type" label="Calculation Type" :options="calculationTypeOptions" :sort-options="false" placeholder="All calculation types" />
         <div class="flex gap-2">
           <AppButton variant="primary" @click="applyTreatyFilters">Filter</AppButton>
           <AppButton variant="secondary" @click="resetTreatyFilters">Reset</AppButton>
         </div>
       </div>

       <div class="mb-4 overflow-x-auto rounded-lg border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900">
         <table class="treaty-settings-table min-w-full border-collapse text-xs">
           <thead class="bg-gray-50 text-gray-700 dark:bg-gray-900 dark:text-gray-200">
             <tr>
               <th v-for="heading in ['SEQUENCE NO.', 'DEPARTMENT', 'CLASS', 'FISCAL YEAR', 'TREATY TYPE', 'AMOUNT', 'PERCENT', 'CALCULATION TYPE', 'DISTRIBUTION TYPE', 'DISABLED', 'ACTIONS']" :key="heading" class="border border-gray-300 px-2 py-1 text-left font-semibold uppercase tracking-wider dark:border-gray-700" :class="heading === 'ACTIONS' ? 'sticky right-0 bg-gray-50 dark:bg-gray-900' : ''">
                 {{ heading }}
               </th>
             </tr>
           </thead>
           <tbody>
             <tr v-if="loading">
               <td colspan="11" class="px-3 py-8 text-center"><Loader2 class="mx-auto h-5 w-5 animate-spin text-indigo-600" /></td>
             </tr>
              <tr v-else-if="!filteredRecords.length">
               <td colspan="11" class="px-3 py-8 text-center text-gray-500">No treaties found.</td>
             </tr>
              <tr v-for="(row, index) in filteredRecords" v-else :key="row.id ?? `new-${index}`" class="even:bg-gray-50 dark:even:bg-gray-800/30">
               <td class="border border-gray-300 px-2 py-2 text-center dark:border-gray-700">{{ row.sequence || '-' }}</td>
               <td class="border border-gray-300 px-2 py-2 dark:border-gray-700">{{ departmentLabel(row) }}</td>
               <td class="border border-gray-300 px-2 py-2 dark:border-gray-700">{{ productLabel(row) }}</td>
               <td class="border border-gray-300 px-2 py-2 dark:border-gray-700">{{ row.year || '-' }}</td>
               <td class="border border-gray-300 px-2 py-2 dark:border-gray-700">{{ row.treaty_type || '-' }}</td>
               <td class="border border-gray-300 px-2 py-2 text-right dark:border-gray-700">{{ $formatNepaliNumber(row.amount_limit, { integer: true }) || '-' }}</td>
               <td class="border border-gray-300 px-2 py-2 text-right dark:border-gray-700">{{ row.percent_limit ?? '-' }}</td>
               <td class="border border-gray-300 px-2 py-2 dark:border-gray-700">{{ row.calculation_type || '-' }}</td>
               <td class="border border-gray-300 px-2 py-2 dark:border-gray-700">{{ row.distribution_type || '-' }}</td>
               <td class="border border-gray-300 px-2 py-2 text-center dark:border-gray-700">{{ row.disabled ? 'Yes' : '' }}</td>
               <td class="sticky right-0 whitespace-nowrap border border-gray-300 bg-white px-2 py-2 text-right dark:border-gray-700 dark:bg-gray-900">
                 <div class="flex items-center justify-end gap-1">
                   <AppButton type="button" variant="icon-primary" title="Edit treaty" @click="editTreaty(row)"><Pencil class="h-4 w-4" /></AppButton>
                   <AppButton type="button" variant="icon-danger" title="Delete treaty" @click="deleteTreaty(row)"><Trash2 class="h-4 w-4" /></AppButton>
                 </div>
               </td>
             </tr>
           </tbody>
         </table>
       </div>

       <div v-if="false" class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden overflow-x-auto">
          <table class="min-w-full table-fixed border-collapse text-xs font-sans">
            <colgroup>
              <col style="width: 4rem;" />
              <!-- <col style="width: 9rem;" /> -->
              <col style="width: 10rem;" />
              <col style="width: 10rem;" />
              <col class="risk-type-column" style="width: 8rem;" />
              <col style="width: 18rem;" />
              <col style="width: 9rem;" />
              <col style="width: 18rem;" />
              <col style="width: 9rem;" />
              <col style="width: 18rem;" />
              <col style="width: 12rem;" />
              <col style="width: 14rem;" />
              <col style="width: 5rem;" />
            </colgroup>
            <thead class="bg-gray-50 dark:bg-gray-900">
              <tr class="sticky top-0">
                <th rowspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Sequence No.</th>
                <!-- <th rowspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Date</th> -->
                <th rowspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Department</th>
                <th rowspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Product</th>
                <th rowspan="2" class="risk-type-header whitespace-nowrap border border-gray-200 dark:border-gray-800 px-2 py-2 text-left align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Risk Type</th>
                <th colspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-center font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Direct Session</th>
                <th colspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-center font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Retention</th>
                <th colspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-center font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Quota Share</th>
                <th rowspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Surplus</th>
                <th rowspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Total Treaty Limit</th>
                <th rowspan="2" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right align-middle font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Action</th>
              </tr>
              <tr>
                <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Percentage</th>
                <th class="whitespace-nowrap border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Max SI Limit</th>
                <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Percentage</th>
                <th class="whitespace-nowrap border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Max SI Limit</th>
                <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Percentage</th>
                <th class="whitespace-nowrap border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Max SI Limit</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-if="loading"
              >
                <td colspan="13" class="border border-gray-200 dark:border-gray-800 py-8 text-center text-sm text-gray-400">
                  <Loader2 class="mx-auto h-6 w-6 animate-spin text-indigo-600" />
                </td>
              </tr>
              <tr
                v-else-if="!records.length"
              >
                <td colspan="13" class="border border-gray-200 dark:border-gray-800 py-8 text-center text-sm text-gray-400">
                  No records found.
                </td>
              </tr>
              <tr
                v-for="(row, index) in records"
                v-if="!loading"
                :key="row.id ?? `new-${index}`"
                class="transition-colors even:bg-gray-50/70 dark:even:bg-gray-800/25 hover:bg-gray-50 dark:hover:bg-gray-800/50"
              >
                <!-- Sequence No. -->
                <td class="border border-gray-200 dark:border-gray-800 align-top">
                  <input
                    v-if="isEditing(row)"
                    :value="rowNumber(row)"
                    type="number" min="1" :max="records.length"
                    class="table-cell-input text-center"
                    @change="patchSortOrder(row, $event.target.value)"
                  />
                  <span v-else class="table-cell-view justify-center">{{ rowNumber(row) }}</span>
                </td>
                <!-- Date -->
                <!-- <td class="border border-gray-200 dark:border-gray-800 align-top">
                  <AppInput v-if="isEditing(row)" :model-value="row.date" @update:model-value="patch(row, 'date', $event)" type="date" input-class="table-cell-input" />
                  <span v-else>{{ row.date || '-' }}</span>
                </td> -->
                <!-- Department dropdown -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <AppSelect
                    v-if="isEditing(row)"
                    :model-value="row.department_id"
                    :options="departmentOptions"
                    placeholder="Department"
                    @update:modelValue="v => onRowDepartmentChange(row, v)"
                  />
                  <span v-else class="table-cell-view truncate">{{ departmentLabel(row) }}</span>
                </td>
                <!-- Product dropdown -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <AppSelect
                    v-if="isEditing(row)"
                    :model-value="row.product_id"
                    :options="productOptionsFor(row)"
                    placeholder="Product"
                    :disabled="!row.department_id"
                    @update:modelValue="v => patch(row, 'product_id', v)"
                  />
                  <span v-else class="table-cell-view truncate">{{ productLabel(row) }}</span>
                </td>
                <!-- Risk Type -->
                <td class="risk-type-cell border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="row.risk_type" type="text" placeholder="Risk type" class="table-cell-input" @input="patch(row, 'risk_type', $event.target.value)" />
                  <span v-else class="table-cell-view truncate">{{ row.risk_type || '-' }}</span>
                </td>
                <!-- Direct Cession % -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.direct_cession_percentage, { integer: true })" type="text" inputmode="numeric" placeholder="0" class="table-cell-input text-right" @input="patch(row, 'direct_cession_percentage', $event.target.value.replace(/,/g, ''))" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.direct_cession_percentage, { integer: true }) || '-' }}</span>
                </td>
                <!-- Direct Cession Max SI -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.direct_cession_maximum_si_limit, { integer: true })" type="text" inputmode="numeric" placeholder="0" class="table-cell-input text-right" @input="patch(row, 'direct_cession_maximum_si_limit', $event.target.value.replace(/,/g, ''))" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.direct_cession_maximum_si_limit, { integer: true }) || '-' }}</span>
                </td>
                <!-- Retention -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.retention_percentage, { integer: true })" type="text" inputmode="numeric" placeholder="0" class="table-cell-input text-right" @input="patch(row, 'retention_percentage', $event.target.value.replace(/,/g, ''))" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.retention_percentage, { integer: true }) || '-' }}</span>
                </td>
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.retention_maximum_si_limit, { integer: true })" type="text" inputmode="numeric" placeholder="0" class="table-cell-input text-right" @input="patch(row, 'retention_maximum_si_limit', $event.target.value.replace(/,/g, ''))" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.retention_maximum_si_limit, { integer: true }) || '-' }}</span>
                </td>
                <!-- Quota Share % -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.quota_share_percentage, { integer: true })" type="text" inputmode="numeric" placeholder="0" class="table-cell-input text-right" @input="patch(row, 'quota_share_percentage', $event.target.value.replace(/,/g, ''))" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.quota_share_percentage, { integer: true }) || '-' }}</span>
                </td>
                <!-- Quota Share Max SI -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.quota_share_maximum_si_limit, { integer: true })" type="text" inputmode="numeric" placeholder="0" class="table-cell-input text-right" @input="patch(row, 'quota_share_maximum_si_limit', $event.target.value.replace(/,/g, ''))" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.quota_share_maximum_si_limit, { integer: true }) || '-' }}</span>
                </td>
                <!-- Surplus -->
                <td class="border border-gray-200 dark:border-gray-800 align-top px-2 py-2">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.surplus, { integer: true })" type="text" inputmode="numeric" placeholder="0" class="table-cell-input text-right" @input="patch(row, 'surplus', $event.target.value.replace(/,/g, ''))" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.surplus, { integer: true }) || '-' }}</span>
                </td>
                <!-- Total Treaty Limit (auto) — always shown readonly, editable or not -->
                <td class="border border-gray-200 dark:border-gray-800 align-top">
                  <input v-if="isEditing(row)" :value="$formatNepaliNumber(row.total_treaty_limit, { integer: true })" type="text" readonly
                    title="Auto-calculated: Direct Cession SI Limit + Retention SI Limit + Quota Share SI Limit + Surplus" class="table-cell-readonly" />
                  <span v-else class="table-cell-view justify-end text-right">{{ $formatNepaliNumber(row.total_treaty_limit, { integer: true }) || '-' }}</span>
                </td>
                <!-- Action -->
                <td class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right align-top">
                  <div class="flex items-center justify-end gap-0.5">
                    <AppButton
                      v-if="row.id"
                      type="button"
                      variant="icon-primary"
                      title="Edit row"
                      @click="openEdit(row)"
                    >
                      <Pencil class="h-4 w-4" />
                    </AppButton>
                    <AppButton type="button" variant="icon-danger" title="Delete row" @click="removeRow(row)">
                      <Trash2 class="h-4 w-4" />
                    </AppButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
         <div v-if="false" class="mt-4 flex justify-end gap-3">
          <AppButton variant="success" @click="addRow">Add Row</AppButton>
          <AppButton variant="primary" :loading="saving" @click="saveRecords">Save Rates</AppButton>
        </div>
      </div>
    </AppCard>

    <AppTeleport v-model="treatyAddModalOpen" :title="treatyAddDraft?.id ? 'Edit Treaty' : 'Add Treaty'" size="lg" @close="treatyAddDraft = null">
      <div v-if="treatyAddDraft" class="grid gap-4 sm:grid-cols-2">
        <AppSelect v-model="treatyAddDraft.treaty_type" label="Treaty Type" :options="treatyTypeOptions" :sort-options="false" placeholder="Select treaty type" />
        <AppSelect v-model="treatyAddDraft.department_id" label="Department" :options="departmentOptions" placeholder="Select department" @update:modelValue="treatyAddDraft.product_id = ''" />
        <AppSelect v-model="treatyAddDraft.product_id" label="Class" :options="productOptionsFor(treatyAddDraft)" placeholder="Select class" :disabled="!treatyAddDraft.department_id" />
        <AppSelect v-model="treatyAddDraft.year" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select fiscal year" />
        <AppInput v-model="treatyAddDraft.amount_limit" label="Amount Limit" type="number" min="0" />
        <AppInput v-model="treatyAddDraft.percent_limit" label="Percent Limit" type="number" min="0" max="100" step="0.01" />
        <AppSelect v-model="treatyAddDraft.calculation_type" label="Calculation Type" :options="calculationTypeOptions" :sort-options="false" placeholder="Select calculation type" />
        <AppInput v-model.number="treatyAddDraft.sequence" label="Sequence No." type="number" min="1" />
        <AppSelect v-model="treatyAddDraft.distribution_type" label="Distribution Type" :options="distributionTypeOptions" placeholder="Select distribution type" />
        <label class="flex items-center gap-2 self-end text-sm text-gray-700 dark:text-gray-300">
          <input v-model="treatyAddDraft.disabled" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600" />
          Disabled
        </label>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="treatyAddDraft = null">Cancel</AppButton>
        <AppButton variant="primary" :loading="treatySaving" @click="saveTreaty">{{ treatyAddDraft?.id ? 'Save' : 'Add' }}</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="treatyDeleteModalOpen" title="Delete Treaty" size="sm" @close="treatyDeleteTarget = null">
      <p class="text-center text-sm text-gray-600 dark:text-gray-300">Delete treaty “{{ treatyDeleteTarget?.treaty_type }}”?</p>
      <template #footer>
        <AppButton variant="secondary" @click="treatyDeleteTarget = null">Cancel</AppButton>
        <AppButton variant="danger" @click="confirmDeleteTreaty">Delete</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="copyModalOpen" title="Copy Treaty Setup" size="lg" @close="copyDraft = null">
      <div v-if="copyDraft" class="grid gap-4 sm:grid-cols-2">
        <AppSelect v-model="copyDraft.source_department_id" label="From Department" :options="departmentOptions" placeholder="Select department" @update:modelValue="copyDraft.source_product_id = ''" />
        <AppSelect v-model="copyDraft.source_product_id" label="From Class" :options="copySourceClassOptions" :disabled="!copyDraft.source_department_id" />
        <AppSelect v-model="copyDraft.target_department_id" label="To Department" :options="departmentOptions" placeholder="Select department" @update:modelValue="copyDraft.target_product_id = ''" />
        <AppSelect v-model="copyDraft.target_product_id" label="To Class" :options="productOptionsFor({ department_id: copyDraft.target_department_id })" :disabled="!copyDraft.target_department_id" placeholder="Select class" />
        <AppSelect v-model="copyDraft.calculation_type" label="Calculation Type" :options="copyCalculationTypeOptions" :sort-options="false" />
      </div>
      <p v-if="copyDraft && copySourceRows.length" class="mt-3 text-sm text-gray-500">{{ copySourceRows.length }} treaty setup row(s) will be copied for fiscal year {{ fiscalYear }}.</p>
      <template #footer>
        <AppButton variant="secondary" @click="copyDraft = null">Cancel</AppButton>
        <AppButton variant="primary" :loading="copyingTreaty" @click="copyTreatySetup">Copy Setup</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="treatyTypeModalOpen" :title="treatyTypeDraft?.id ? 'Edit Treaty Type' : 'Treaty Types'" size="lg" @close="treatyTypeDraft = null; treatyTypeSequenceChanged = false; treatyTypeSequenceDrafts = new Map()">
      <div class="space-y-4">
        <div>
          <label class="block text-sm">{{ treatyTypeDraft?.id ? 'Edit Treaty Type' : 'Add New Treaty Type' }}
            <input v-model="treatyTypeDraft.name" type="text" maxlength="100" placeholder="Enter treaty type" class="table-cell-input mt-1 h-12" @keyup.enter="saveTreatyType" />
          </label>
        </div>
        <div>
          <div class="mb-2 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Available Treaty Types</h3>
            <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300">{{ treatyTypes.length }} types</span>
          </div>
          <div v-if="!treatyTypes.length" class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500 dark:border-gray-700">No treaty types available.</div>
          <div v-else class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="grid grid-cols-[4rem_1fr_7rem] bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
              <span>SN</span><span class="text-center">Treaty Type</span><span class="text-right">Actions</span>
            </div>
            <div v-for="type in treatyTypes" :key="type.id" class="grid grid-cols-[4rem_1fr_7rem] items-center border-t border-gray-200 px-4 py-3 text-sm dark:border-gray-700">
              <input :value="type.sequence" type="number" min="1" class="table-cell-input w-14 text-center" @input="updateTreatyTypeSequence(type, $event)" />
              <span class="text-center font-medium text-gray-800 dark:text-gray-100">{{ type.name }}</span>
              <span class="flex justify-end gap-1">
                <AppButton variant="icon-primary" title="Edit treaty type" @click="editTreatyType(type)"><Pencil class="h-4 w-4" /></AppButton>
                <AppButton variant="icon-danger" title="Delete treaty type" @click="deleteTreatyType(type)"><Trash2 class="h-4 w-4" /></AppButton>
              </span>
            </div>
          </div>
        </div>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="treatyTypeDraft = null">Cancel</AppButton>
        <AppButton variant="primary" :loading="treatyTypeSaving" :disabled="!treatyTypeDraft?.name?.trim() && !treatyTypeSequenceChanged" @click="saveTreatyType">Save</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="treatyTypeDeleteModalOpen" title="Delete Treaty Type" size="sm" @close="treatyTypeDeleteTarget = null">
      <div class="text-center">
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-950/40 dark:text-red-400">
          <Trash2 class="h-6 w-6" />
        </div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Delete this treaty type?</h3>
        <p class="mt-2 text-sm text-gray-500">“{{ treatyTypeDeleteTarget?.name }}” will be permanently removed.</p>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="treatyTypeDeleteModalOpen = false">Cancel</AppButton>
        <AppButton variant="danger" @click="confirmDeleteTreatyType">Delete Treaty Type</AppButton>
      </template>
    </AppTeleport>

    <!-- Edit row modal -->
    <AppTeleport v-model="editModalOpen" :title="editDraft?.isNew ? 'Add Treaty Setup' : 'Edit Treaty Setup'" size="xl" @close="editDraft = null">
        <div class="space-y-4">
          <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <label class="text-sm">Sequence No.
              <input v-model.number="editDraft.sortOrder" type="number" min="1" :max="records.length" class="table-cell-input mt-1" />
            </label>
            <div>
              <span class="text-sm">Department</span>
              <AppSelect class="mt-1" :model-value="editDraft.department_id" :options="departmentOptions" placeholder="Department" @update:modelValue="v => { editDraft.department_id = v; editDraft.product_id = '' }" />
            </div>
            <div>
              <span class="text-sm">Product</span>
              <AppSelect class="mt-1" :model-value="editDraft.product_id" :options="productOptionsFor(editDraft)" placeholder="Product" :disabled="!editDraft.department_id" @update:modelValue="v => editDraft.product_id = v" />
            </div>
            <label class="text-sm">Risk Type
              <input v-model="editDraft.risk_type" type="text" class="table-cell-input mt-1" />
            </label>
            <label v-for="field in ['direct_cession_percentage', 'direct_cession_maximum_si_limit', 'retention_percentage', 'retention_maximum_si_limit', 'quota_share_percentage', 'quota_share_maximum_si_limit', 'surplus']" :key="field" class="text-sm">
              {{ formatFieldLabel(field) }}
              <input :value="$formatNepaliNumber(editDraft[field])" type="text" inputmode="decimal" class="table-cell-input mt-1 text-right" @input="editDraft[field] = $event.target.value.replace(/,/g, ''); recalcTotalTreatyLimit(editDraft)" />
            </label>
            <label class="text-sm">Total Treaty Limit
              <input :value="$formatNepaliNumber(editDraft.total_treaty_limit)" type="text" readonly class="table-cell-readonly mt-1 text-right" />
            </label>
          </div>
        </div>
        <template #footer>
          <AppButton variant="secondary" @click="editDraft = null">Cancel</AppButton>
          <AppButton variant="primary" :loading="saving" @click="saveEdit">Save</AppButton>
        </template>
    </AppTeleport>

    <!-- Delete Confirmation Modal -->
    <div v-if="deleteModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <AppCard class="w-full max-w-sm">
        <div class="space-y-4">
          <h3 class="text-lg font-semibold">Delete Treaty Setup?</h3>
          <p class="text-sm text-gray-600">This action cannot be undone.</p>
          <div class="flex gap-2">
            <AppButton variant="danger" @click="confirmDeleteRow">Delete</AppButton>
            <AppButton variant="secondary" @click="deleteModalOpen = false">Cancel</AppButton>
          </div>
        </div>
      </AppCard>
    </div>
  </AppLayout>
</template>

<style scoped>
.risk-type-column {
  width: 8rem !important;
}

.risk-type-header,
.risk-type-cell {
  min-width: 8rem;
  width: 8rem;
}

table tbody td {
  padding: 0.25rem 0.375rem;
}

.treaty-settings-table th,
.treaty-settings-table td {
  padding-top: 0.25rem;
  padding-bottom: 0.25rem;
}

.table-cell-view {
  display: flex;
  min-height: 2.25rem;
  align-items: center;
}

.table-cell-input {
  width: 100%;
  min-width: 0;
  border-radius: 0.75rem;
  border: 1px solid #d1d5db;
  background-color: #ffffff;
  padding: 0.375rem 0.5rem;
  font-size: 0.75rem;
  color: #111827;
  outline: none;
  transition: border-color 0.15s, box-shadow 0.15s;
  appearance: none;
}
.table-cell-input::placeholder { color: #9ca3af; }
.table-cell-input:focus { border-color: transparent; box-shadow: 0 0 0 2px #6366f1; }

.dark .table-cell-input { border-color: #374151; background-color: #1f2937; color: #f3f4f6; }
.dark .table-cell-input::placeholder { color: #6b7280; }
.dark .table-cell-input:focus { border-color: transparent; box-shadow: 0 0 0 2px #6366f1; }

.table-cell-readonly {
  width: 100%;
  min-width: 0;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  background-color: #f3f4f6;
  padding: 0.375rem 0.5rem;
  font-size: 0.75rem;
  font-weight: 600;
  color: #6b7280;
  cursor: not-allowed;
  outline: none;
}
.dark .table-cell-readonly { border-color: #374151; background-color: rgba(31, 41, 55, 0.6); color: #9ca3af; }
</style>
