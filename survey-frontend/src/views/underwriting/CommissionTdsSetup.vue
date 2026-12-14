<template>
  <AppCard title="Commission & TDS Setup" subtitle="Enter commission and TDS settings for every department.">
    <div class="mb-4 grid gap-4 sm:grid-cols-3">
      <AppSelect v-model="fiscalYear" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select fiscal year" required :disabled="bulkSaving" />
      <AppSelect v-model="selectedDepartment" label="Department" :options="departmentOptions" placeholder="All departments" clearable :disabled="bulkSaving" />
      <AppSelect v-model="selectedAgencyType" label="Agency Type" :options="agencyTypes" placeholder="All agency types" clearable :disabled="bulkSaving" />
    </div>
    <div class="mb-3 flex justify-end">
      <AppButton variant="primary" :loading="bulkSaving" :disabled="loading || savingId !== null || !filteredRows.length" @click="saveAll">
        Save All ({{ filteredRows.length }})
      </AppButton>
    </div>
    <AppTable :columns="columns" :rows="filteredRows" :loading="loading" :paginate="false" :show-search="false">
      <template #commission_percentage="{ row }"><AppInput v-model.number="row.commission_percentage" type="number" min="0" max="100" step="0.01" input-class="!py-1.5 min-w-[110px] text-right font-mono" :disabled="bulkSaving" @focus="clearZero(row, 'commission_percentage')" @click.stop /></template>
      <template #is_default="{ row }"><AppSelect v-model="row.is_default" :options="defaultOptions" size="sm" :disabled="bulkSaving" @click.stop /></template>
      <template #agency_type="{ row }">{{ row.agency_type_label }}</template>
      <template #commission_tax_percentage="{ row }"><AppInput v-model.number="row.commission_tax_percentage" type="number" min="0" max="100" step="0.01" input-class="!py-1.5 min-w-[110px] text-right font-mono" :disabled="bulkSaving" @focus="clearZero(row, 'commission_tax_percentage')" @click.stop /></template>
      <template #updated_by="{ row }">{{ row.updated_by?.name || '—' }}</template>
      <template #updated_at="{ row }">{{ formatDate(row.updated_at) }}</template>
      <template #actions="{ row }"><div class="flex justify-end gap-2"><AppButton variant="success" size="sm" :loading="savingId === row.key" :disabled="bulkSaving" @click="save(row)">{{ row.id ? 'Update' : 'Save' }}</AppButton><AppButton v-if="row.id" variant="danger" size="sm" :disabled="bulkSaving" @click="remove(row)">Delete</AppButton></div></template>
    </AppTable>
    <AppTeleport v-model="deleteModalOpen" title="Delete Commission & TDS Setup" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">Delete this department setup?</p>
      <template #footer><AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton><AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">Delete</AppButton></template>
    </AppTeleport>
  </AppCard>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const agencyTypes = [
  { value: 'institutional', label: 'Institutional' },
  { value: 'natural_person', label: 'Natural Person' },
]
const columns = [
  { key: 'fiscal_year', label: 'Fiscal Year', sortable: false, rowspanKey: 'department_group_key' },
  { key: 'department_name', label: 'Department', sortable: false, rowspanKey: 'department_group_key' }, { key: 'agency_type', label: 'Agency Type', sortable: false }, { key: 'commission_percentage', label: 'Commission Percentage', sortable: false, align: 'right' },
  { key: 'is_default', label: 'Is Default', sortable: false }, { key: 'commission_tax_percentage', label: 'Commission Tax Percentage', sortable: false, align: 'right' },
  { key: 'updated_by', label: 'Updated by', sortable: false }, { key: 'updated_at', label: 'Update Date', sortable: false }, { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
const defaultOptions = [{ value: true, label: 'Yes' }, { value: false, label: 'No' }]
const rows = ref([]), departments = ref([]), settings = ref([]), fiscalYearOptions = ref([]), fiscalYear = ref(''), loading = ref(false), savingId = ref(null), bulkSaving = ref(false)
const selectedDepartment = ref(''), selectedAgencyType = ref('')
const departmentOptions = computed(() => departments.value.map(department => ({ value: department.id, label: department.name })))
const filteredRows = computed(() => rows.value.filter(row =>
  (!selectedDepartment.value || String(row.department_id) === String(selectedDepartment.value))
  && (!selectedAgencyType.value || row.agency_type === selectedAgencyType.value),
))
const deleteModalOpen = ref(false), deleteTarget = ref(null), deletingId = ref(null)
const formatDate = value => formatAdDate(value)
const clearZero = (row, field) => { if (Number(row[field]) === 0) row[field] = '' }
async function getAll(url) {
  const result = []; let page = 1; let lastPage
  do { const { data } = await api.get(url, { params: { page, per_page: 100 } }); result.push(...(data.data || data)); lastPage = Number(data.last_page || 1); page++ } while (page <= lastPage)
  return result
}
function rebuildRows() {
  const saved = new Map(settings.value.filter(item => String(item.fiscal_year) === String(fiscalYear.value)).map(item => [`${item.department_id}:${item.agency_type}`, item]))
  rows.value = departments.value.flatMap(department => agencyTypes.map(agencyType => {
    const item = saved.get(`${department.id}:${agencyType.value}`)
    return { ...item, id: item?.id || null, key: `${department.id}:${agencyType.value}`, department_group_key: `${fiscalYear.value}:${department.id}`, fiscal_year: fiscalYear.value, department_id: department.id, department_name: department.name, agency_type: agencyType.value, agency_type_label: agencyType.label, commission_percentage: item?.commission_percentage ?? 0, is_default: item?.is_default ?? false, commission_tax_percentage: item?.commission_tax_percentage ?? 0 }
  }))
}
async function loadData() {
  loading.value = true
  try {
    // Load fiscal years independently so a missing/empty commission table cannot hide this dropdown.
    const [departmentResult, settingResult, yearResult] = await Promise.allSettled([
      api.get('/api/products/departments'),
      getAll('/api/commission-tds-settings'),
      getAll('/api/fiscal-years'),
    ])
    if (yearResult.status === 'rejected') throw yearResult.reason
    const departmentRows = departmentResult.status === 'fulfilled' ? departmentResult.value : { data: [] }
    const settingRows = settingResult.status === 'fulfilled' ? settingResult.value : []
    const yearRows = yearResult.value
    departments.value = departmentRows.data || []
    settings.value = settingRows
    fiscalYearOptions.value = yearRows.filter(item => item.fiscal_year).map(item => ({ value: item.fiscal_year, label: `${item.fiscal_year}${item.is_default ? ' (Default)' : ''}` }))
    fiscalYear.value = yearRows.find(item => item.is_default)?.fiscal_year || yearRows[0]?.fiscal_year || fiscalYearOptions.value[0]?.value || ''
    rebuildRows()
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to load commission and TDS setup') } finally { loading.value = false }
}
watch(fiscalYear, rebuildRows)
async function save(row) {
  if (!fiscalYear.value) return toast.error('Fiscal year is required')
  savingId.value = row.key
  const payload = { fiscal_year: fiscalYear.value, department_id: row.department_id, agency_type: row.agency_type, commission_percentage: Number(row.commission_percentage) || 0, is_default: row.is_default === true || row.is_default === 'true', commission_tax_percentage: Number(row.commission_tax_percentage) || 0 }
  try { const { data } = row.id ? await api.put(`/api/commission-tds-settings/${row.id}`, payload) : await api.post('/api/commission-tds-settings', payload); Object.assign(row, data, { department_name: data.department?.name || row.department_name, agency_type: data.agency_type || row.agency_type, agency_type_label: agencyTypes.find(item => item.value === (data.agency_type || row.agency_type))?.label || row.agency_type_label }); settings.value = settings.value.filter(item => item.id !== data.id && !(String(item.fiscal_year) === String(data.fiscal_year) && String(item.department_id) === String(data.department_id) && item.agency_type === data.agency_type)); settings.value.push(data); toast.success('Commission and TDS setup saved') } catch (error) { toast.error(error.response?.data?.message || 'Failed to save commission and TDS setup') } finally { savingId.value = null }
}
async function saveAll() {
  if (!fiscalYear.value) return toast.error('Fiscal year is required')
  const visibleRows = [...filteredRows.value]
  if (!visibleRows.length) return toast.error('There are no rows to save')
  const payload = visibleRows.map(row => ({
    fiscal_year: fiscalYear.value,
    department_id: row.department_id,
    agency_type: row.agency_type,
    commission_percentage: Number(row.commission_percentage) || 0,
    is_default: row.is_default === true || row.is_default === 'true',
    commission_tax_percentage: Number(row.commission_tax_percentage) || 0,
  }))
  bulkSaving.value = true
  try {
    const { data } = await api.post('/api/commission-tds-settings/bulk', { rows: payload })
    for (const saved of data) {
      const row = visibleRows.find(item => String(item.department_id) === String(saved.department_id) && item.agency_type === saved.agency_type)
      if (row) Object.assign(row, saved, {
        department_name: saved.department?.name || row.department_name,
        agency_type_label: agencyTypes.find(item => item.value === saved.agency_type)?.label || row.agency_type_label,
      })
    }
    const savedKeys = new Set(data.map(item => `${item.fiscal_year}:${item.department_id}:${item.agency_type}`))
    settings.value = settings.value.filter(item => !savedKeys.has(`${item.fiscal_year}:${item.department_id}:${item.agency_type}`))
    settings.value.push(...data)
    toast.success('Commission and TDS setups saved')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save commission and TDS setups')
  } finally {
    bulkSaving.value = false
  }
}
function remove(row) { deleteTarget.value = row; deleteModalOpen.value = true }
async function confirmDelete() { const row = deleteTarget.value; if (!row) return; deletingId.value = row.id; try { await api.delete(`/api/commission-tds-settings/${row.id}`); row.id = null; settings.value = settings.value.filter(item => item.id !== deletingId.value); toast.success('Setup deleted') } catch (error) { toast.error(error.response?.data?.message || 'Failed to delete setup') } finally { deletingId.value = null; deleteModalOpen.value = false; deleteTarget.value = null } }
onMounted(loadData)
</script>
