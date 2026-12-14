<template>
  <AppCard title="Quarter Management" subtitle="Manage quarterly reporting periods." buttons>
    <template #buttons><AppButton variant="success" size="sm" @click="openCreate">+ Create Quarter</AppButton></template>
    <AppTable :columns="columns" :rows="rows" :loading="loading" :show-search="true" search-placeholder="Search quarters..." :paginate="true" :server-side="true" :total-rows="total" sort-field="id" sort-direction="desc" @page-change="onPageChange">
      <template #filters><div class="w-full sm:w-56"><AppSelect v-model="fiscalYearFilter" label="" :options="fiscalYearOptions" placeholder="All Fiscal Years" clearable @update:model-value="applyFiscalYearFilter" /></div></template>
      <template #fiscal_year="{ row }">{{ row.fiscal_year?.fiscal_year || '—' }}</template><template #start_date="{ row }">{{ formatAdDate(row.start_date) }}</template><template #start_date_bs="{ row }">{{ formatBsDate(row.start_date_bs) }}</template><template #end_date="{ row }">{{ formatAdDate(row.end_date) }}</template><template #end_date_bs="{ row }">{{ formatBsDate(row.end_date_bs) }}</template>
      <template #actions="{ row }"><div class="flex justify-end gap-2"><AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton><AppButton variant="danger" size="sm" @click="remove(row)">Delete</AppButton></div></template>
    </AppTable>
    <AppTeleport v-model="modalOpen" :title="editingId ? 'Edit Quarter' : 'Create Quarter'" size="md">
      <div class="grid gap-3 sm:grid-cols-2">
        <AppSelect v-model="form.fiscal_year_id" label="Fiscal Year" :options="fiscalYearOptions" clearable />
        <AppSelect v-model="form.quarter" label="Quarter" :options="quarterOptions" clearable />
        <div class="sm:col-span-2 grid grid-cols-2 gap-2 rounded-lg border border-gray-200 bg-gray-50/50 p-2 dark:border-gray-700 dark:bg-gray-900/40"><AppInput v-model="form.start_date" label="Start Date (AD)" type="date" input-class="h-10" @update:model-value="form.start_date_bs = adToBs($event)" /><NpDatePicker v-model="form.start_date_bs" label="Start Date (BS)" input-class="!box-border !min-h-0 !h-10 !rounded-md !border-gray-400 !bg-white !px-3 !py-2 !text-sm dark:!border-gray-600 dark:!bg-gray-800" @update:model-value="form.start_date = bsToAd($event) || ''" /></div>
        <div class="sm:col-span-2 grid grid-cols-2 gap-2 rounded-lg border border-gray-200 bg-gray-50/50 p-2 dark:border-gray-700 dark:bg-gray-900/40"><AppInput v-model="form.end_date" label="End Date (AD)" type="date" input-class="h-10" @update:model-value="form.end_date_bs = adToBs($event)" /><NpDatePicker v-model="form.end_date_bs" label="End Date (BS)" input-class="!box-border !min-h-0 !h-10 !rounded-md !border-gray-400 !bg-white !px-3 !py-2 !text-sm dark:!border-gray-600 dark:!bg-gray-800" @update:model-value="form.end_date = bsToAd($event) || ''" /></div>
      </div>
      <template #footer><AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton><AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton></template>
    </AppTeleport>
    <AppTeleport v-model="deleteModalOpen" title="Delete Quarter" size="sm"><p class="text-sm">Delete this quarter?</p><template #footer><AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton><AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">Delete</AppButton></template></AppTeleport>
  </AppCard>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'; import AppTable from '@/components/ui/AppTable.vue'; import AppButton from '@/components/ui/AppButton.vue'; import AppInput from '@/components/ui/AppInput.vue'; import AppSelect from '@/components/ui/AppSelect.vue'; import AppTeleport from '@/components/ui/AppTeleport.vue'; import NpDatePicker from '@/components/ui/NpDatePicker.vue'; import NepaliDate from 'nepali-date-converter'; import { bsToAd } from '@/lib/bsToAd'; import { formatAdDate, formatBsDate } from '@/lib/dateFormats'; import api from '@/lib/axios'
defineOptions({ name: '/underwriting/quarters' })
const columns = [{ key: 'fiscal_year', label: 'Fiscal Year', sortable: false }, { key: 'quarter', label: 'Quarter', sortable: false }, { key: 'start_date', label: 'Start Date (AD)', sortable: false }, { key: 'start_date_bs', label: 'Start Date (BS)', sortable: false }, { key: 'end_date', label: 'End Date (AD)', sortable: false }, { key: 'end_date_bs', label: 'End Date (BS)', sortable: false }, { key: 'actions', label: 'Actions', sortable: false, align: 'right' }]
const quarterOptions = ['First Quarter', 'Second Quarter', 'Third Quarter', 'Fourth Quarter'].map(value => ({ value, label: value }))
const emptyForm = () => ({ fiscal_year_id: '', quarter: '', start_date: '', start_date_bs: '', end_date: '', end_date_bs: '' })
const rows = ref([]), fiscalYears = ref([]), form = ref(emptyForm()), loading = ref(false), saving = ref(false), total = ref(0), page = ref(1), pageSize = ref(10), editingId = ref(null), modalOpen = ref(false), deleteModalOpen = ref(false), deleteTarget = ref(null), deletingId = ref(null), search = ref(''), fiscalYearFilter = ref('')
const fiscalYearOptions = ref([])
function adToBs(value) { if (!value) return ''; try { return new NepaliDate(new Date(`${value}T00:00:00`)).format('YYYY-MM-DD') } catch { return '' } }
async function loadYears() { const { data } = await api.get('/api/fiscal-years', { params: { per_page: 1000 } }); fiscalYears.value = data.data || data; fiscalYearOptions.value = fiscalYears.value.map(item => ({ value: item.id, label: `${item.fiscal_year || `Fiscal Year ${item.id}`}${item.is_default ? ' (Default)' : ''}` })) }
async function load() { loading.value = true; try { const { data } = await api.get('/api/quarters', { params: { page: page.value, per_page: pageSize.value, search: search.value, fiscal_year_id: fiscalYearFilter.value } }); rows.value = data.data || data; total.value = data.total ?? rows.value.length } catch (error) { toast.error(error.response?.data?.message || 'Failed to load quarters') } finally { loading.value = false } }
function applyFiscalYearFilter() { page.value = 1; load() }
function onPageChange({ page: p, pageSize: ps }) { page.value = p; pageSize.value = ps; load() }
function openCreate() { form.value = emptyForm(); editingId.value = null; modalOpen.value = true }
function openEdit(row) { const start = row.start_date?.slice(0, 10) || ''; const end = row.end_date?.slice(0, 10) || ''; form.value = { fiscal_year_id: row.fiscal_year_id || '', quarter: row.quarter || '', start_date: start, start_date_bs: row.start_date_bs || adToBs(start), end_date: end, end_date_bs: row.end_date_bs || adToBs(end) }; editingId.value = row.id; modalOpen.value = true }
async function save() { saving.value = true; try { if (editingId.value) await api.put(`/api/quarters/${editingId.value}`, form.value); else await api.post('/api/quarters', form.value); modalOpen.value = false; await load(); toast.success(editingId.value ? 'Quarter updated' : 'Quarter created') } catch (error) { toast.error(error.response?.data?.message || 'Failed to save quarter') } finally { saving.value = false } }
function remove(row) { deleteTarget.value = row; deleteModalOpen.value = true }
async function confirmDelete() { const row = deleteTarget.value; if (!row) return; deletingId.value = row.id; try { await api.delete(`/api/quarters/${row.id}`); await load(); toast.success('Quarter deleted') } catch (error) { toast.error(error.response?.data?.message || 'Failed to delete quarter') } finally { deletingId.value = null; deleteModalOpen.value = false; deleteTarget.value = null } }
onMounted(async () => { try { await loadYears(); fiscalYearFilter.value = fiscalYears.value.find(item => item.is_default)?.id || ''; await load() } catch (error) { toast.error(error.response?.data?.message || 'Failed to load quarter data') } })
</script>
