<template>
  <AppCard title="Classwise VAT Setup" subtitle="Enter VAT settings for every department and class.">
    <div class="mb-4 grid gap-3 md:grid-cols-2 xl:grid-cols-12">
      <AppSelect
        v-model="fiscalYear"
        class="xl:col-span-3"
        label="Fiscal Year"
        :options="fiscalYearOptions"
        placeholder="Select fiscal year"
        required
        :disabled="bulkSaving"
      />
      <AppSelect
        v-model="selectedDepartmentId"
        class="xl:col-span-4"
        label="Department"
        :options="departmentOptions"
        placeholder="All departments"
        clearable
        :disabled="bulkSaving"
      />
      <AppInput
        v-model="classSearch"
        class="xl:col-span-3"
        label="Search Class"
        placeholder="Class name or code"
        :disabled="bulkSaving"
      />
    </div>

    <div class="mb-3 flex justify-end">
      <AppButton variant="primary" :loading="bulkSaving" :disabled="loading || savingId !== null || !filteredRows.length" @click="saveAll">
        Save All ({{ filteredRows.length }})
      </AppButton>
    </div>

    <AppTable :columns="columns" :rows="filteredRows" :loading="loading" :paginate="false" :show-search="false">
      <template #vat_percentage="{ row }"><AppInput v-model.number="row.vat_percentage" type="number" min="0" max="100" step="0.01" input-class="!py-1.5 min-w-[110px] text-right font-mono" :disabled="bulkSaving" @focus="clearZero(row, 'vat_percentage')" @click.stop /></template>
      <template #is_default="{ row }"><AppSelect v-model="row.is_default" :options="defaultOptions" size="sm" class="vat-default-select" :disabled="bulkSaving" @click.stop /></template>
      <template #updated_by="{ row }">{{ row.updated_by?.name || '—' }}</template>
      <template #updated_at="{ row }">{{ formatDate(row.updated_at) }}</template>
      <template #actions="{ row }"><div class="flex justify-end gap-2"><AppButton variant="success" size="sm" :loading="savingId === row.key" :disabled="bulkSaving" @click="save(row)">{{ isSavedForSelectedYear(row) ? 'Update' : 'Save' }}</AppButton><AppButton v-if="isSavedForSelectedYear(row)" variant="danger" size="sm" :disabled="bulkSaving" @click="remove(row)">Delete</AppButton></div></template>
    </AppTable>
    <AppTeleport v-model="deleteModalOpen" title="Delete VAT Setup" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">Delete this VAT setup?</p>
      <template #footer><AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton><AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">Delete</AppButton></template>
    </AppTeleport>
  </AppCard>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

defineOptions({ name: '/underwriting/classwise-vat' })
const columns = [
  { key: 'department_name', label: 'Department', sortable: false },
  { key: 'product_name', label: 'Class', sortable: false },
  { key: 'vat_percentage', label: 'VAT Percentage', sortable: false, align: 'right' },
  { key: 'is_default', label: 'Is Default', sortable: false },
  { key: 'updated_by', label: 'Updated by', sortable: false },
  { key: 'updated_at', label: 'Update Date', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
const defaultOptions = [{ value: true, label: 'Yes' }, { value: false, label: 'No' }]
const rows = ref([]), products = ref([]), settings = ref([]), fiscalYearOptions = ref([]), fiscalYear = ref(''), loading = ref(false), savingId = ref(null), bulkSaving = ref(false)
const selectedDepartmentId = ref(''), classSearch = ref('')
const deleteModalOpen = ref(false), deleteTarget = ref(null), deletingId = ref(null)
const formatDate = value => formatAdDate(value)
const clearZero = (row, field) => { if (Number(row[field]) === 0) row[field] = '' }

const departmentOptions = computed(() => {
  const departments = new Map()
  products.value.forEach(product => {
    const id = product.department_id
    const name = product.department?.name || product.department_name
    if (id != null && name) departments.set(String(id), name)
  })
  return [...departments.entries()]
    .map(([value, label]) => ({ value, label }))
    .sort((a, b) => a.label.localeCompare(b.label))
})

const filteredRows = computed(() => {
  const departmentId = String(selectedDepartmentId.value || '')
  const search = classSearch.value.trim().toLowerCase()
  return rows.value.filter(row => {
    const matchesDepartment = !departmentId || String(row.department_id || '') === departmentId
    const classText = `${row.product_name || ''} ${row.product_name_np || ''} ${row.product_code || ''}`.toLowerCase()
    return matchesDepartment && (!search || classText.includes(search))
  })
})

async function getAll(url) {
  const result = []; let page = 1; let lastPage
  do {
    const { data } = await api.get(url, { params: { page, per_page: 100 } })
    result.push(...(data.data || data)); lastPage = Number(data.last_page || 1); page++
  } while (page <= lastPage)
  return result
}
function rebuildRows() {
  const saved = new Map(settings.value.filter(item => String(item.fiscal_year) === String(fiscalYear.value)).map(item => [`${item.department_id}:${item.product_id}`, item]))
  const orderedProducts = [...products.value].sort((a, b) => {
    const departmentCompare = String(a.department?.name || a.department_name || '').localeCompare(String(b.department?.name || b.department_name || ''))
    return departmentCompare || String(a.product_name || '').localeCompare(String(b.product_name || ''))
  })
  rows.value = orderedProducts.map(product => {
    const item = saved.get(`${product.department_id}:${product.id}`)
    return { ...item, id: item?.id || null, key: `${product.department_id}:${product.id}`, fiscal_year: fiscalYear.value, department_id: product.department_id, product_id: product.id, department_name: product.department?.name || product.department_name, product_name: product.product_name, product_name_np: product.product_name_np, product_code: product.product_code, vat_percentage: item?.vat_percentage ?? 0, is_default: item?.is_default ?? true }
  })
}
function isSavedForSelectedYear(row) { return !!row.id && String(row.fiscal_year) === String(fiscalYear.value) }
async function loadData() {
  loading.value = true
  try {
    const [productRows, settingRows, yearRows] = await Promise.all([getAll('/api/products'), getAll('/api/classwise-vat-settings'), getAll('/api/fiscal-years')])
    products.value = productRows; settings.value = settingRows
    fiscalYearOptions.value = yearRows.filter(item => item.fiscal_year).map(item => ({ value: item.fiscal_year, label: `${item.fiscal_year}${item.is_default ? ' (Default)' : ''}` }))
    fiscalYear.value = yearRows.find(item => item.is_default)?.fiscal_year || yearRows[0]?.fiscal_year || fiscalYearOptions.value[0]?.value || ''
    rebuildRows()
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to load VAT setup') } finally { loading.value = false }
}
watch(fiscalYear, rebuildRows)
async function save(row) {
  if (!fiscalYear.value) return toast.error('Fiscal year is required')
  savingId.value = row.key
  const payload = { fiscal_year: fiscalYear.value, department_id: row.department_id, product_id: row.product_id, vat_percentage: Number(row.vat_percentage) || 0, is_default: row.is_default === true || row.is_default === 'true' }
  try {
    const { data } = isSavedForSelectedYear(row) ? await api.put(`/api/classwise-vat-settings/${row.id}`, payload) : await api.post('/api/classwise-vat-settings', payload)
    Object.assign(row, data); row.id = data.id
    settings.value = settings.value.filter(item => item.id !== data.id && !(item.fiscal_year === data.fiscal_year && item.product_id === data.product_id)); settings.value.push(data)
    toast.success('VAT setup saved')
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to save VAT setup') } finally { savingId.value = null }
}
async function saveAll() {
  if (!fiscalYear.value) return toast.error('Fiscal year is required')
  const visibleRows = [...filteredRows.value]
  if (!visibleRows.length) return toast.error('There are no rows to save')
  const payload = visibleRows.map(row => ({
    fiscal_year: fiscalYear.value,
    department_id: row.department_id,
    product_id: row.product_id,
    vat_percentage: Number(row.vat_percentage) || 0,
    is_default: row.is_default === true || row.is_default === 'true',
  }))
  bulkSaving.value = true
  try {
    const { data } = await api.post('/api/classwise-vat-settings/bulk', { rows: payload })
    for (const saved of data) {
      const row = visibleRows.find(item => String(item.department_id) === String(saved.department_id) && String(item.product_id) === String(saved.product_id))
      if (row) Object.assign(row, saved)
    }
    const savedKeys = new Set(data.map(item => `${item.fiscal_year}:${item.department_id}:${item.product_id}`))
    settings.value = settings.value.filter(item => !savedKeys.has(`${item.fiscal_year}:${item.department_id}:${item.product_id}`))
    settings.value.push(...data)
    toast.success('VAT setups saved')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save VAT setups')
  } finally {
    bulkSaving.value = false
  }
}
function remove(row) { deleteTarget.value = row; deleteModalOpen.value = true }
async function confirmDelete() {
  const row = deleteTarget.value; if (!row) return; deletingId.value = row.id
  try { await api.delete(`/api/classwise-vat-settings/${row.id}`); row.id = null; row.vat_percentage = 0; settings.value = settings.value.filter(item => item.id !== deletingId.value); toast.success('VAT setup deleted') }
  catch (error) { toast.error(error.response?.data?.message || 'Failed to delete VAT setup') }
  finally { deletingId.value = null; deleteModalOpen.value = false; deleteTarget.value = null }
}
onMounted(loadData)
</script>

<style scoped>
.vat-default-select :deep(.app-select-control) {
  --vs-min-height: 32px;
  --vs-font-size: 13px;
  --vs-padding-y: 0.25rem;
}
</style>
