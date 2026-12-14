<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Plus, Pencil, Trash2, ListPlus, Upload, FileSpreadsheet, Download, Check, X } from 'lucide-vue-next'
import ExcelJS from 'exceljs'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { downloadWorkbook, normalizeFieldKey } from '@/lib/policyUtils'
import { useAuthStore } from '@/stores/auth'
import DepartmentLookupSettings from './DepartmentLookupSettings.vue'
import EndorsementNumbers from './EndorsementNumbers.vue'

const auth = useAuthStore()
const activeTab = ref('general')
const roleNames = computed(() =>
  [auth.user?.role, ...(auth.user?.role_names || [])].filter(Boolean).map(role => role.toLowerCase()),
)
const isAdminLike = computed(() => roleNames.value.some(role => ['super_admin', 'admin'].includes(role)))
const hasPermission = permission => isAdminLike.value || auth.user?.permissions?.includes(permission)
const canManageGeneralLookups = computed(() => hasPermission('manage lookup types'))
const canViewDepartmentSettings = computed(() => hasPermission('view department lookup settings'))
const tabs = computed(() => [
  ...(canManageGeneralLookups.value ? [{ id: 'general', label: 'General Lookups' }] : []),
  ...(canManageGeneralLookups.value ? [{ id: 'endorsement-numbers', label: 'Endorsement Numbers' }] : []),
  ...(canViewDepartmentSettings.value
    ? [{ id: 'department', label: 'Department Settings' }]
    : []),
])

if (!canManageGeneralLookups.value) activeTab.value = 'department'

const loading = ref(false)
const lookupTypes = ref([])

async function loadLookupTypes() {
  loading.value = true
  try {
    const { data } = await api.get('/api/admin/lookup-types')
    lookupTypes.value = data
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not load lookup types.')
  } finally {
    loading.value = false
  }
}
onMounted(() => {
  if (canManageGeneralLookups.value) loadLookupTypes()
})

const typeColumns = [
  { key: 'code', label: 'Code' },
  { key: 'label', label: 'Label' },
  { key: 'value_type', label: 'Type', align: 'center', width: '110px' },
  { key: 'lookup_value', label: 'Value(s)', align: 'center', width: '160px' },
  { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '280px' },
]

const valueTypeOptions = [
  { value: 'select', label: 'Select' },
  { value: 'number', label: 'Number' },
  { value: 'percent', label: 'Percent' },
  { value: 'text', label: 'Text' },
]
const valueTypeLabel = (type) =>
  valueTypeOptions.find((option) => option.value === (type || 'select'))?.label || 'Select'

function formattedLookupValue(type) {
  if ((type.value_type || 'select') === 'select') return type.values_count ?? 0
  if (type.fixed_value === null || type.fixed_value === undefined || type.fixed_value === '') return '—'
  if (type.value_type === 'percent') return `${type.fixed_value}%`
  if (type.value_type === 'number') {
    const number = Number(type.fixed_value)
    return Number.isFinite(number)
      ? new Intl.NumberFormat(undefined, { maximumFractionDigits: 12 }).format(number)
      : type.fixed_value
  }
  return type.fixed_value
}

/* ---------------- Add Lookup Type ---------------- */
const typeModalOpen = ref(false)
const typeSaving = ref(false)
const typeEditingId = ref(null)
const typeDeleteTarget = ref(null)
const typeForm = reactive({ code: '', label: '', value_type: 'select', fixed_value: '', use_nepali: true })
function openAddType() {
  typeEditingId.value = null
  typeForm.code = ''
  typeForm.label = ''
  typeForm.value_type = 'select'
  typeForm.fixed_value = ''
  typeForm.use_nepali = true
  typeModalOpen.value = true
}

function openEditType(type) {
  typeEditingId.value = type.id
  typeForm.code = type.code
  typeForm.label = type.label
  typeForm.value_type = type.value_type || 'select'
  typeForm.fixed_value = type.fixed_value ?? ''
  typeForm.use_nepali = type.use_nepali
  typeModalOpen.value = true
}

const derivedCode = computed(() => normalizeFieldKey(typeForm.label))

async function saveType() {
  if (!typeForm.label.trim()) {
    toast.error('Label is required.')
    return
  }
  typeForm.code = derivedCode.value
  if (!typeForm.code) {
    toast.error('Label must contain at least one letter or number.')
    return
  }
  if (typeForm.value_type !== 'select') {
    const fixedValue = String(typeForm.fixed_value ?? '').trim()
    if (!fixedValue) {
      toast.error('A fixed value is required.')
      return
    }
    if (['number', 'percent'].includes(typeForm.value_type)) {
      const numericValue = Number(fixedValue)
      if (!Number.isFinite(numericValue)) {
        toast.error('Enter a valid numeric value.')
        return
      }
      if (typeForm.value_type === 'percent' && (numericValue < 0 || numericValue > 100)) {
        toast.error('Percent must be between 0 and 100.')
        return
      }
    }
  }
  typeSaving.value = true
  try {
    const payload = {
      label: typeForm.label.trim(),
      value_type: typeForm.value_type,
      fixed_value:
        typeForm.value_type === 'select' ? null : String(typeForm.fixed_value ?? '').trim(),
      use_nepali: typeForm.value_type === 'select' ? typeForm.use_nepali : false,
    }
    const { data: result } = typeEditingId.value
      ? await api.put(`/api/admin/lookup-types/${typeEditingId.value}`, payload)
      : await api.post('/api/admin/lookup-types', { ...payload, code: typeForm.code.trim() })
    toast.success(typeEditingId.value ? 'Lookup type updated.' : 'Lookup type created.')
    typeModalOpen.value = false
    if (typeEditingId.value) {
      lookupTypes.value = lookupTypes.value.map(type => type.id === result.id ? { ...type, ...result } : type)
    } else {
      lookupTypes.value = [{ ...result, values_count: 0, values: [] }, ...lookupTypes.value]
    }
    typeEditingId.value = null
  } catch (error) {
    toast.error(
      error.response?.data?.errors?.value_type?.[0] ||
        error.response?.data?.errors?.fixed_value?.[0] ||
        error.response?.data?.errors?.code?.[0] ||
        error.response?.data?.message ||
        'Could not create lookup type.',
    )
  } finally {
    typeSaving.value = false
  }
}

async function confirmDeleteType() {
  const type = typeDeleteTarget.value
  if (!type) return
  try {
    await api.delete(`/api/admin/lookup-types/${type.id}`)
    lookupTypes.value = lookupTypes.value.filter(item => item.id !== type.id)
    typeDeleteTarget.value = null
    toast.success('Lookup type deleted.')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not delete lookup type.')
  }
}

/* ---------------- Manage Values ---------------- */
const valuesModalOpen = ref(false)
const activeType = ref(null)
const valueForm = reactive({ value_en: '', code: '', value_np: '', sort_order: 0, applies_to: [] })
const valueSaving = ref(false)

const editingId = ref(null)
const editRow = reactive({ value_en: '', code: '', value_np: '', sort_order: 0, applies_to: [] })

// Vehicle lookups can be limited to specific motor classes (blank = every class).
const supportsProductFilter = computed(() => String(activeType.value?.code || '').startsWith('vehicle_'))
const productOptions = ref([])
let productsLoaded = false

async function loadProductOptions() {
  if (productsLoaded) return
  try {
    const { data } = await api.get('/api/products', { params: { search: 'Motor Insurance', per_page: 100 } })
    productOptions.value = (data?.data || data || [])
      .filter((p) => p.product_code && String(p.department_name || p.department?.name) === 'Motor Insurance')
      .map((p) => ({ value: p.product_code, label: p.product_name }))
    productsLoaded = true
  } catch {
    toast.error('Could not load products for the class filter.')
  }
}

const productLabel = (code) => productOptions.value.find((o) => o.value === code)?.label || code
const editSaving = ref(false)

const valueColumns = computed(() => [
  { key: 'sort_order', label: 'Order', align: 'center', width: '70px' },
  { key: 'value_en', label: 'Value (EN)' },
  { key: 'code', label: 'Code' },
  ...(activeType.value?.use_nepali ? [{ key: 'value_np', label: 'Value (NP)' }] : []),
  ...(supportsProductFilter.value ? [{ key: 'applies_to', label: 'Applies to (blank = all)', sortable: false }] : []),
  { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '140px' },
])

function openManageValues(type) {
  if ((type.value_type || 'select') !== 'select') return
  activeType.value = type
  resetValueForm()
  editingId.value = null
  valuesModalOpen.value = true
  if (String(type.code || '').startsWith('vehicle_')) loadProductOptions()
}

function resetValueForm() {
  valueForm.value_en = ''
  valueForm.code = ''
  valueForm.value_np = ''
  valueForm.sort_order = (activeType.value?.values?.length || 0) + 1
  valueForm.applies_to = []
}

function startEditValue(value) {
  editingId.value = value.id
  editRow.value_en = value.value_en
  editRow.code = value.code || ''
  editRow.value_np = value.value_np || ''
  editRow.sort_order = value.sort_order || 0
  editRow.applies_to = Array.isArray(value.applies_to) ? [...value.applies_to] : []
}

function cancelEditValue() {
  editingId.value = null
}

async function saveEditValue(id) {
  if (!editRow.value_en.trim()) {
    toast.error('Value (EN) is required.')
    return
  }
  editSaving.value = true
  try {
    await api.put(`/api/admin/lookup-values/${id}`, {
      value_en: editRow.value_en.trim(),
      code: editRow.code.trim() || null,
      value_np: editRow.value_np.trim() || null,
      sort_order: editRow.sort_order,
      ...(supportsProductFilter.value ? { applies_to: editRow.applies_to.length ? editRow.applies_to : null } : {}),
    })
    toast.success('Value updated.')
    editingId.value = null
    await refreshActiveType()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not save value.')
  } finally {
    editSaving.value = false
  }
}

async function saveValue() {
  if (!valueForm.value_en.trim()) {
    toast.error('Value (EN) is required.')
    return
  }
  valueSaving.value = true
  try {
    await api.post('/api/admin/lookup-values', {
      lookup_type_id: activeType.value.id,
      value_en: valueForm.value_en.trim(),
      code: valueForm.code.trim() || null,
      value_np: valueForm.value_np.trim() || null,
      sort_order: valueForm.sort_order,
      ...(supportsProductFilter.value ? { applies_to: valueForm.applies_to.length ? valueForm.applies_to : null } : {}),
    })
    toast.success('Value added.')
    resetValueForm()
    await refreshActiveType()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not save value.')
  } finally {
    valueSaving.value = false
  }
}

const bulkValuesText = ref('')
const bulkSaving = ref(false)

async function saveBulkValues() {
  const lines = bulkValuesText.value
    .split('\n')
    .map((l) => l.trim())
    .filter(Boolean)

  if (!lines.length) {
    toast.error('Enter at least one value.')
    return
  }

  const baseOrder = (activeType.value?.values?.length || 0)
  const values = lines.map((line, index) => {
    const [en, np] = line.split('|').map((s) => s?.trim())
    return {
      value_en: en,
      value_np: activeType.value?.use_nepali ? (np || null) : null,
      sort_order: baseOrder + index + 1,
    }
  })

  bulkSaving.value = true
  try {
    await api.post('/api/admin/lookup-values/import', {
      lookup_type_id: activeType.value.id,
      values,
    })
    toast.success(`Added ${values.length} value${values.length !== 1 ? 's' : ''}.`)
    bulkValuesText.value = ''
    await refreshActiveType()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not add values.')
  } finally {
    bulkSaving.value = false
  }
}

const deleteConfirmValue = ref(null)
async function confirmDeleteValue() {
  if (!deleteConfirmValue.value) return
  try {
    await api.delete(`/api/admin/lookup-values/${deleteConfirmValue.value.id}`)
    toast.success('Value removed.')
    deleteConfirmValue.value = null
    await refreshActiveType()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not remove value.')
  }
}
async function toggleUseNepali(value) {
  if (!activeType.value) return
  try {
    await api.put(`/api/admin/lookup-types/${activeType.value.id}`, { use_nepali: value })
    activeType.value = { ...activeType.value, use_nepali: value }
    lookupTypes.value = lookupTypes.value.map((t) =>
      t.id === activeType.value.id ? { ...t, use_nepali: value } : t,
    )
    toast.success(value ? 'Nepali values enabled.' : 'Nepali values disabled.')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not update setting.')
  }
}

async function refreshActiveType() {
  await loadLookupTypes()
  activeType.value = lookupTypes.value.find((t) => t.id === activeType.value?.id) || null
}

const activeValueRows = computed(() => activeType.value?.values || [])

/* ---------------- Excel Import ---------------- */
const importInputRef = ref(null)
const importing = ref(false)
const formatModalOpen = ref(false)

function triggerImportPicker() {
  importInputRef.value?.click()
}

async function handleImportFile(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file || !activeType.value) return

  importing.value = true
  try {
    const buffer = await file.arrayBuffer()
    const workbook = new ExcelJS.Workbook()
    await workbook.xlsx.load(buffer)
    const sheet = workbook.worksheets[0]

    const rows = []
    sheet.eachRow((row, rowNumber) => {
      if (rowNumber === 1) return // header row
      const sortOrder = row.getCell(1).value
      const valueEn = row.getCell(2).value
      const valueNp = row.getCell(3).value
      const en = String(valueEn ?? '').trim()
      if (!en) return
      rows.push({
        sort_order: Number(sortOrder) || rows.length + 1,
        value_en: en,
        value_np: String(valueNp ?? '').trim() || null,
      })
    })

    if (!rows.length) {
      toast.error('No valid rows found in the file.')
      return
    }

    await api.post('/api/admin/lookup-values/import', {
      lookup_type_id: activeType.value.id,
      values: rows,
    })
    toast.success(`Imported ${rows.length} value${rows.length !== 1 ? 's' : ''}.`)
    await refreshActiveType()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not import the file. Check the format.')
  } finally {
    importing.value = false
  }
}

async function downloadSampleTemplate() {
  const workbook = new ExcelJS.Workbook()
  const sheet = workbook.addWorksheet('Values')
  sheet.columns = [
    { header: 'Sort Order', key: 'sort_order', width: 14 },
    { header: 'Value (EN)', key: 'value_en', width: 30 },
    { header: 'Value (NP)', key: 'value_np', width: 30 },
  ]
  sheet.addRow({ sort_order: 1, value_en: 'Kathmandu', value_np: 'काठमाडौं' })
  sheet.addRow({ sort_order: 2, value_en: 'Pokhara', value_np: '' })
  sheet.getRow(1).font = { bold: true }
  await downloadWorkbook(workbook, 'lookup_values_template.xlsx')
}
</script>

<template>
  <div class="mb-2 overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
    <div class="flex min-w-max" role="tablist" aria-label="Lookup settings">
      <button
        v-for="tab in tabs"
        :key="tab.id"
        type="button"
        role="tab"
        :aria-selected="activeTab === tab.id"
        :class="[
          'border-b-2 px-4 py-2.5 text-sm font-medium transition-colors',
          activeTab === tab.id
            ? 'border-indigo-600 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-950/40 dark:text-indigo-300'
            : 'border-transparent text-gray-500 hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100',
        ]"
        @click="activeTab = tab.id"
      >
        {{ tab.label }}
      </button>
    </div>
  </div>

  <div v-show="activeTab === 'general' && canManageGeneralLookups">
  <AppCard title="Lookup Setup" buttons>
    <template #buttons>
      <AppButton variant="primary" @click="openAddType">
        <Plus class="h-4 w-4" />
        Add Lookup Type
      </AppButton>
    </template>

      <AppTable
      :columns="typeColumns"
      :rows="lookupTypes"
      :loading="loading"
      search-placeholder="Search lookup types..."
      :show-date-filter="false"
      :show-page-size="false"
      sort-field=""
      sort-direction=""
    >
      <template #value_type="{ row }">
        <span
          class="rounded-full px-2.5 py-0.5 text-xs font-medium"
          :class="
            (row.value_type || 'select') === 'select'
              ? 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300'
              : 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300'
          "
        >
          {{ valueTypeLabel(row.value_type) }}
        </span>
      </template>
      <template #lookup_value="{ row }">
        <span
          v-if="(row.value_type || 'select') === 'select'"
          class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-700 dark:bg-sky-900/40 dark:text-sky-300"
        >
          {{ formattedLookupValue(row) }}
        </span>
        <span v-else class="block max-w-40 truncate text-sm" :title="String(row.fixed_value ?? '')">
          {{ formattedLookupValue(row) }}
        </span>
      </template>
      <template #is_active="{ row }">
        <span
          class="rounded-full px-2.5 py-0.5 text-xs font-medium"
          :class="
            row.is_active
              ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
              : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
          "
        >
          {{ row.is_active ? 'Active' : 'Inactive' }}
        </span>
      </template>
      <template #actions="{ row }">
        <div class="flex items-center justify-center gap-2">
          <button v-if="(row.value_type || 'select') === 'select'" type="button" class="cursor-pointer inline-flex items-center gap-1 rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-700 hover:bg-sky-200 dark:bg-sky-900/40 dark:text-sky-300" @click="openManageValues(row)">
            <ListPlus class="h-4 w-4" /> Manage Values
          </button>
          <button type="button" class="cursor-pointer inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-200 dark:bg-indigo-900/40 dark:text-indigo-300" title="Edit lookup type" @click="openEditType(row)"><Pencil class="h-4 w-4" /> Edit</button>
          <button type="button" class="cursor-pointer inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300" title="Delete lookup type" @click="typeDeleteTarget = row"><Trash2 class="h-4 w-4" /> Delete</button>
        </div>
      </template>
    </AppTable>
  </AppCard>

  <!-- Add Lookup Type -->
  <AppTeleport v-model="typeModalOpen" :title="typeEditingId ? 'Edit Lookup Type' : 'Add Lookup Type'" size="sm">
    <div class="space-y-4">
      <AppInput
        v-model="typeForm.label"
        label="Label"
        placeholder="e.g. Departments"
        hint="This is what you and others will see when picking this lookup elsewhere."
        required
      />
     <AppInput :model-value="derivedCode" label="Code" disabled hint="Generated automatically from the label." />
      <AppSelect
        v-model="typeForm.value_type"
        label="Type"
        :options="valueTypeOptions"
        :disabled="Boolean(typeEditingId && typeForm.value_type !== 'select')"
        :hint="
          typeEditingId && typeForm.value_type !== 'select'
            ? 'A populated fixed lookup cannot change type.'
            : 'Select creates a dropdown list; other types store one reusable value.'
        "
        :searchable="false"
        required
      />
      <div v-if="typeForm.value_type !== 'select'" class="relative">
        <AppInput
          v-model="typeForm.fixed_value"
          :type="['number', 'percent'].includes(typeForm.value_type) ? 'number' : 'text'"
          :label="typeForm.value_type === 'percent' ? 'Fixed Value (%)' : 'Fixed Value'"
          :placeholder="typeForm.value_type === 'text' ? 'Enter text' : 'Enter value'"
          required
        />
      </div>
      <label v-if="typeForm.value_type === 'select'" class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
        <input type="checkbox" v-model="typeForm.use_nepali" />
        Use Nepali values
      </label>
    </div>
    <template #footer>
      <AppButton variant="ghost" @click="typeModalOpen = false">Cancel</AppButton>
      <AppButton variant="primary" :loading="typeSaving" @click="saveType">{{ typeEditingId ? 'Update' : 'Save' }}</AppButton>
    </template>
  </AppTeleport>

  <AppTeleport v-model="typeDeleteTarget" title="Delete Lookup Type" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      Delete <strong>{{ typeDeleteTarget?.label }}</strong>{{ (typeDeleteTarget?.value_type || 'select') === 'select' ? ' and all its values' : '' }}?
    </p>
    <template #footer>
      <AppButton variant="ghost" @click="typeDeleteTarget = null">Cancel</AppButton>
      <AppButton variant="danger" @click="confirmDeleteType">Delete</AppButton>
    </template>
  </AppTeleport>

  <!-- Manage Values -->
  <AppTeleport
    v-model="valuesModalOpen"
    :title="`Manage Values — ${activeType?.label || ''}`"
    size="lg"
  >
    <div class="space-y-4">
      <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
        <input
          type="checkbox"
          :checked="activeType?.use_nepali"
          @change="toggleUseNepali($event.target.checked)"
        />
        Use Nepali values for this lookup
      </label>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-gray-500 dark:text-gray-400">
          Add values one at a time below, or import many at once from Excel.
        </p>
        <div class="flex items-center gap-2">
          <AppButton variant="ghost" size="sm" @click="formatModalOpen = true">
            <FileSpreadsheet class="h-4 w-4" />
            See Excel Format
          </AppButton>
          <AppButton variant="secondary" size="sm" :loading="importing" @click="triggerImportPicker">
            <Upload class="h-4 w-4" />
            Import from Excel
          </AppButton>
          <input
            ref="importInputRef"
            type="file"
            accept=".xlsx,.xls"
            class="hidden"
            @change="handleImportFile"
          />
        </div>
      </div>

          <div
        class="grid grid-cols-4 gap-3 rounded-lg border border-dashed border-sky-300 p-3 sm:grid-cols-[1fr_1fr_100px_auto]"
      >
        <AppInput v-model.number="valueForm.sort_order" label="Order" type="number" />
        <AppInput v-model="valueForm.value_en" label="Value (EN)" placeholder="English value" />
        <AppInput v-model="valueForm.code" label="Code" placeholder="e.g. 01 or PPR" />
        <AppInput v-if="activeType?.use_nepali" v-model="valueForm.value_np" label="Value (NP)" placeholder="Nepali value" />
        <AppSelect
          v-if="supportsProductFilter"
          v-model="valueForm.applies_to"
          class="col-span-4 sm:col-span-full"
          label="Applies to (blank = all classes)"
          :options="productOptions"
          multiple
          placeholder="All classes"
        />
        <div class="flex items-end gap-2">
          <AppButton variant="primary" :loading="valueSaving" @click="saveValue"> Add </AppButton>
        </div>
      </div>

      <div class="rounded-lg border border-dashed border-sky-300 p-3 space-y-2">
        <p class="text-xs font-medium text-gray-600 dark:text-gray-400">
          Add multiple values at once — one per line{{ activeType?.use_nepali ? ', use "English | Nepali" to include Nepali' : '' }}.
        </p>
             <textarea
          v-model="bulkValuesText"
          rows="4"
          :placeholder="activeType?.use_nepali ? 'Kathmandu | काठमाडौं\nPokhara' : 'Kathmandu\nPokhara'"
          class="w-full rounded-xl border border-gray-300 bg-white-50 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500"
        ></textarea>
        <div class="flex justify-end">
          <AppButton variant="primary" size="sm" :loading="bulkSaving" @click="saveBulkValues">
            Add All
          </AppButton>
        </div>
      </div>

      <AppTable
        :columns="valueColumns"
        :rows="activeValueRows"
        :show-search="false"
        :show-date-filter="false"
        :show-page-size="false"
        :paginate="false"
      >
        <template #sort_order="{ row }">
          <AppInput
            v-if="editingId === row.id"
            v-model.number="editRow.sort_order"
            type="number"
            size="sm"
          />
          <span v-else>{{ row.sort_order }}</span>
        </template>
        <template #value_en="{ row }">
          <AppInput v-if="editingId === row.id" v-model="editRow.value_en" size="sm" />
          <span v-else>{{ row.value_en }}</span>
        </template>
        <template #code="{ row }">
          <AppInput v-if="editingId === row.id" v-model="editRow.code" size="sm" />
          <span v-else>{{ row.code || '—' }}</span>
        </template>
        <template #value_np="{ row }">
          <AppInput v-if="editingId === row.id" v-model="editRow.value_np" size="sm" />
          <span v-else>{{ row.value_np || '—' }}</span>
        </template>
        <template #applies_to="{ row }">
          <AppSelect
            v-if="editingId === row.id"
            v-model="editRow.applies_to"
            :options="productOptions"
            multiple
            placeholder="All classes"
          />
          <span v-else>{{ row.applies_to?.length ? row.applies_to.map(productLabel).join(', ') : 'All classes' }}</span>
        </template>
        <template #actions="{ row }">
          <div v-if="editingId === row.id" class="flex items-center justify-center gap-3">
            <button
              type="button"
              class="text-emerald-600 hover:text-emerald-500 disabled:opacity-50"
              title="Save"
              :disabled="editSaving"
              @click="saveEditValue(row.id)"
            >
              <Check class="h-4 w-4" />
            </button>
            <button
              type="button"
              class="text-gray-500 hover:text-gray-400"
              title="Cancel"
              @click="cancelEditValue"
            >
              <X class="h-4 w-4" />
            </button>
          </div>
          <div v-else class="flex items-center justify-center gap-3">
            <button
              type="button"
              class="text-sky-600 hover:text-sky-500"
              title="Edit"
              @click="startEditValue(row)"
            >
              <Pencil class="h-4 w-4" />
            </button>
            <button
              type="button"
              class="text-red-600 hover:text-red-500"
              title="Remove"
              @click="deleteConfirmValue = row"
            >
              <Trash2 class="h-4 w-4" />
            </button>
          </div>
        </template>
      </AppTable>
    </div>
    <template #footer>
      <AppButton variant="ghost" @click="valuesModalOpen = false">Close</AppButton>
    </template>
  </AppTeleport>

  <!-- Excel format preview -->
  <AppTeleport v-model="formatModalOpen" title="Expected Excel Format" size="md">
    <div class="space-y-4 text-sm text-gray-700 dark:text-gray-300">
      <p>
        The first row must be the header. Column order matters: <strong>Sort Order</strong>,
        <strong>Value (EN)</strong>, <strong>Value (NP)</strong>. Nepali values can be left blank.
      </p>
      <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
        <table class="min-w-full border-collapse text-left text-xs">
          <thead>
            <tr class="bg-gray-100 dark:bg-gray-900">
              <th class="border border-gray-200 px-3 py-2 dark:border-gray-700">Sort Order</th>
              <th class="border border-gray-200 px-3 py-2 dark:border-gray-700">Value (EN)</th>
              <th class="border border-gray-200 px-3 py-2 dark:border-gray-700">Value (NP)</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">1</td>
              <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">Kathmandu</td>
              <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">काठमाडौं</td>
            </tr>
            <tr>
              <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">2</td>
              <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">Pokhara</td>
              <td class="border border-gray-200 px-3 py-2 dark:border-gray-700"></td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppButton variant="secondary" size="sm" @click="downloadSampleTemplate">
        <Download class="h-4 w-4" />
        Download Sample Template
      </AppButton>
    </div>
    <template #footer>
      <AppButton variant="ghost" @click="formatModalOpen = false">Close</AppButton>
    </template>
  </AppTeleport>

  <!-- Delete confirm -->
  <AppTeleport v-model="deleteConfirmValue" title="Remove Value" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      Remove <strong>{{ deleteConfirmValue?.value_en }}</strong> from
      <strong>{{ activeType?.label }}</strong
      >? This cannot be undone.
    </p>
    <template #footer>
      <AppButton variant="ghost" @click="deleteConfirmValue = null">Cancel</AppButton>
      <AppButton variant="danger" @click="confirmDeleteValue">Remove</AppButton>
    </template>
  </AppTeleport>
  </div>

  <EndorsementNumbers v-if="activeTab === 'endorsement-numbers' && canManageGeneralLookups" />
  <DepartmentLookupSettings v-if="activeTab === 'department' && canViewDepartmentSettings" />
</template>
