<template>
  <AppCard title="Fiscal Year Management" subtitle="Manage fiscal years and reporting periods." buttons>
    <template #buttons><AppButton variant="success" size="sm" @click="openCreate">+ Create Fiscal Year</AppButton></template>
    <AppTable :columns="columns" :rows="years" :loading="loading" :show-search="true" search-placeholder="Search fiscal years..." :paginate="true" :server-side="true" :total-rows="total" sort-field="id" sort-direction="desc" @page-change="onPageChange">
      <template #start_date="{ row }">{{ formatAdDate(row.start_date) }}</template>
      <template #start_date_bs="{ row }">{{ formatBsDate(row.start_date_bs) }}</template>
      <template #end_date="{ row }">{{ formatAdDate(row.end_date) }}</template>
      <template #end_date_bs="{ row }">{{ formatBsDate(row.end_date_bs) }}</template>
      <template #is_default="{ row }"><span :class="row.is_default ? 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'" class="rounded-full px-2 py-1 text-xs">{{ row.is_default ? 'Yes' : 'No' }}</span></template>
      <template #actions="{ row }"><div class="flex justify-end gap-2"><AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton><AppButton variant="danger" size="sm" @click="remove(row)">Delete</AppButton></div></template>
    </AppTable>

    <AppTeleport v-model="modalOpen" :title="confirmingTransfer ? 'Confirm Settings Transfer' : editingId ? 'Edit Fiscal Year' : 'Create Fiscal Year'" size="md">
      <div v-if="confirmingTransfer" class="space-y-3 text-sm text-gray-600 dark:text-gray-300">
        <p>
          Are you sure you want to transfer settings from fiscal year
          <strong class="text-gray-900 dark:text-gray-100">{{ defaultFiscalYear?.fiscal_year }}</strong>
          to the new fiscal year
          <strong class="text-gray-900 dark:text-gray-100">{{ form.fiscal_year || 'unnamed' }}</strong>?
        </p>
        <p>This copies field officer targets, Commission &amp; TDS settings, and Classwise VAT settings.</p>
      </div>
      <div v-else class="grid gap-3 sm:grid-cols-2">
        <AppInput v-model="form.fiscal_year" label="Fiscal Year" placeholder="083-084" />
        <AppInput v-model="form.year_of_operation" label="Year of Operation" placeholder="083-084" />
        <div class="sm:col-span-2 grid grid-cols-2 gap-2 rounded-lg border border-gray-200 bg-gray-50/50 p-2 dark:border-gray-700 dark:bg-gray-900/40"><AppInput v-model="form.start_date" label="Start Date (AD)" type="date" input-class="h-10" @update:model-value="form.start_date_bs = adToBs($event)" /><NpDatePicker v-model="form.start_date_bs" label="Start Date (BS)" input-class="h-10" @update:model-value="form.start_date = bsToAd($event) || ''" /></div>
        <div class="sm:col-span-2 grid grid-cols-2 gap-2 rounded-lg border border-gray-200 bg-gray-50/50 p-2 dark:border-gray-700 dark:bg-gray-900/40"><AppInput v-model="form.end_date" label="End Date (AD)" type="date" input-class="h-10" @update:model-value="form.end_date_bs = adToBs($event)" /><NpDatePicker v-model="form.end_date_bs" label="End Date (BS)" input-class="h-10" @update:model-value="form.end_date = bsToAd($event) || ''" /></div>
        <AppInput v-model="form.report_year" label="Report Year" type="number" />
        <label class="flex items-center gap-2 text-sm"><input v-model="form.is_default" type="checkbox" /> Is Default Fiscal Year</label>
      </div>
      <template #footer>
        <template v-if="confirmingTransfer">
          <AppButton variant="secondary" :disabled="saving" @click="confirmingTransfer = false">Back</AppButton>
          <AppButton variant="secondary" :disabled="saving" :loading="saving && !transferringSettings" @click="persist(false)">Create without transferring</AppButton>
          <AppButton variant="success" :disabled="saving" :loading="saving && transferringSettings" @click="persist(true)">Transfer and Create</AppButton>
        </template>
        <template v-else>
          <AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton>
          <AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton>
        </template>
      </template>
    </AppTeleport>
    <AppTeleport v-model="deleteModalOpen" title="Delete Fiscal Year" size="sm"><p class="text-sm text-gray-600 dark:text-gray-300">Delete fiscal year <strong>{{ deleteTarget?.fiscal_year }}</strong>?</p><template #footer><AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton><AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">Delete</AppButton></template></AppTeleport>
  </AppCard>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import NepaliDate from 'nepali-date-converter'
import { bsToAd } from '@/lib/bsToAd'
import { formatAdDate, formatBsDate } from '@/lib/dateFormats'
import api from '@/lib/axios'

defineOptions({ name: '/underwriting/fiscal-years' })
const columns = [
  { key: 'fiscal_year', label: 'Fiscal Year', sortable: false }, { key: 'start_date', label: 'Start Date (AD)', sortable: false }, { key: 'start_date_bs', label: 'Start Date (BS)', sortable: false },
  { key: 'end_date', label: 'End Date (AD)', sortable: false }, { key: 'end_date_bs', label: 'End Date (BS)', sortable: false }, { key: 'year_of_operation', label: 'Year of Operation', sortable: false },
  { key: 'report_year', label: 'Report Year', sortable: false }, { key: 'is_default', label: 'Is Default Fiscal Year', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
const emptyForm = () => ({ fiscal_year: '', start_date: '', start_date_bs: '', end_date: '', end_date_bs: '', year_of_operation: '', report_year: '', is_default: null })
const years = ref([]), form = ref(emptyForm()), loading = ref(false), saving = ref(false), total = ref(0), page = ref(1), pageSize = ref(10), editingId = ref(null), modalOpen = ref(false), deleteModalOpen = ref(false), deleteTarget = ref(null), deletingId = ref(null), defaultFiscalYear = ref(null), confirmingTransfer = ref(false), transferringSettings = ref(false)
function adToBs(value) { if (!value) return ''; try { return new NepaliDate(new Date(`${value}T00:00:00`)).format('YYYY-MM-DD') } catch { return '' } }
async function load() {
  loading.value = true
  try {
    const [{ data }, { data: allData }] = await Promise.all([
      api.get('/api/fiscal-years', { params: { page: page.value, per_page: pageSize.value } }),
      api.get('/api/fiscal-years', { params: { per_page: 1000 } }),
    ])
    years.value = data.data || data
    total.value = data.total ?? years.value.length
    const allYears = allData.data || allData
    defaultFiscalYear.value = allYears.find(item => item.is_default && item.fiscal_year) || null
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load fiscal years')
  } finally {
    loading.value = false
  }
}
function onPageChange({ page: p, pageSize: ps }) { page.value = p; pageSize.value = ps; load() }
function openCreate() {
  form.value = emptyForm()
  editingId.value = null
  confirmingTransfer.value = false
  modalOpen.value = true
}
function openEdit(row) {
  const startDate = row.start_date?.slice(0, 10) || ''
  const endDate = row.end_date?.slice(0, 10) || ''
  form.value = {
    fiscal_year: row.fiscal_year,
    start_date: startDate,
    start_date_bs: adToBs(startDate),
    end_date: endDate,
    end_date_bs: adToBs(endDate),
    year_of_operation: row.year_of_operation,
    report_year: row.report_year,
    is_default: row.is_default,
  }
  editingId.value = row.id
  confirmingTransfer.value = false
  modalOpen.value = true
}
function save() {
  if (!editingId.value && defaultFiscalYear.value) {
    confirmingTransfer.value = true
    return
  }
  persist(false)
}
async function persist(transferSettings) {
  const sourceFiscalYear = defaultFiscalYear.value?.fiscal_year
  saving.value = true
  transferringSettings.value = transferSettings
  try {
    if (editingId.value) {
      await api.put(`/api/fiscal-years/${editingId.value}`, form.value)
    } else {
      await api.post('/api/fiscal-years', {
        ...form.value,
        transfer_settings: transferSettings,
        ...(transferSettings ? { transfer_from_fiscal_year: sourceFiscalYear } : {}),
      })
    }

    const editing = !!editingId.value
    modalOpen.value = false
    confirmingTransfer.value = false
    await load()
    toast.success(editing
      ? 'Fiscal year updated'
      : transferSettings
        ? `Fiscal year created and settings transferred from ${sourceFiscalYear}`
        : 'Fiscal year created')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save fiscal year')
  } finally {
    saving.value = false
    transferringSettings.value = false
  }
}
function remove(row) { deleteTarget.value = row; deleteModalOpen.value = true }
async function confirmDelete() { const row = deleteTarget.value; if (!row) return; deletingId.value = row.id; try { await api.delete(`/api/fiscal-years/${row.id}`); await load(); toast.success('Fiscal year deleted') } catch (error) { toast.error(error.response?.data?.message || 'Failed to delete fiscal year') } finally { deletingId.value = null; deleteModalOpen.value = false; deleteTarget.value = null } }
onMounted(load)
</script>
