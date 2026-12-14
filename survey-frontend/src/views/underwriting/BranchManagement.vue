<template>
  <AppCard title="Branch Management" subtitle="Manage regional offices, branches and sub-branches." buttons>
    <template #buttons>
      <div class="flex flex-wrap gap-2">
        <AppButton variant="secondary" size="sm" @click="openLookup('types')">+ Add Type of Branch</AppButton>
        <AppButton variant="success" size="sm" @click="openCreate">+ Create Branch</AppButton>
      </div>
    </template>
    <AppTable :columns="columns" :rows="branches" :loading="loading" :show-search="true" :search-button="true" :paginate="true"
      :server-side="true" :total-rows="total" sort-field="id" sort-direction="desc" @search="onSearch" @page-change="onPageChange">
      <template #actions="{ row }">
        <div class="flex justify-end gap-1">
          <AppButton
            :variant="row.disabled ? 'icon-success' : 'icon-warning'"
            :title="row.disabled ? 'Enable branch' : 'Disable branch'"
            :aria-label="row.disabled ? 'Enable branch' : 'Disable branch'"
            @click="openDisable(row)"
          >
            <Power class="h-4 w-4" />
          </AppButton>
          <AppButton variant="icon-primary" title="Edit branch" aria-label="Edit branch" @click="openEdit(row)">
            <Edit class="h-4 w-4" />
          </AppButton>
          <AppButton variant="icon-danger" title="Delete branch" aria-label="Delete branch" @click="remove(row)">
            <Trash2 class="h-4 w-4" />
          </AppButton>
        </div>
      </template>
      <template #disabled="{ value }"><span :class="value ? 'text-red-600' : 'text-green-600'">{{ value ? 'Disabled' : 'Active' }}</span></template>
      <template #formatted_address="{ row }">{{ formattedAddress(row) }}</template>
      <template #regional_office="{ row }">{{ row.regional_office?.name || '—' }}</template>
    </AppTable>

    <AppTeleport v-model="modalOpen" :title="editingId ? 'Edit Branch' : 'Create New Branch'" size="lg">
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <AppSelect v-model="form.type_of_branch" label="Type of Branch" :options="branchTypeOptions" />
        <AppSelect v-model="form.regional_office_id" label="Under the Regional Office" :options="regionalOfficeOptions" clearable />
        <AppInput v-model="form.branch_name_english" label="Branch Name English" />
        <AppInput v-model="form.branch_name_nepali" label="Branch Name Nepali" />
        <AppInput v-model="form.branch_code" label="Branch Code" type="text" />
        <AppInput v-model="form.external_branch_code" label="External Branch Code" />
        <AppInput v-model="form.branch_address" label="Branch Address" />
        <AppSelect v-model="form.province" label="Province" :options="provinceOptions" clearable />
        <DistrictSelect v-model="form.district" label="District" :province-id="provinceId" require-province />
        <LocalLevelSelect v-model="form.local_level" label="Local Level" :district-id="districtId" />
        <AppInput v-model="form.ward_no" label="Ward No." type="number" />
        <AppInput v-model="form.tole" label="Tole" />
        <AppInput v-model="form.phone_no" label="Phone No." type="number" />
        <AppInput v-model="form.email" label="Email id" type="email" />
        <div class="flex items-end sm:col-span-2 lg:col-span-3">
          <LocationPicker :model-value="form" @update:model-value="Object.assign(form, $event)" />
        </div>
      </div>

      <template #footer><AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton><AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update Branch' : 'Create Branch' }}</AppButton></template>
    </AppTeleport>

    <AppTeleport v-model="lookupModalOpen" :title="lookupType === 'types' ? 'Manage Types of Branch' : 'Manage Regional Offices'" size="md">
      <AppInput v-model="lookupName" :label="lookupType === 'types' ? 'New Type of Branch' : 'New Regional Office'" @keyup.enter="saveLookup" />
      <div class="mt-4 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800/50">
        <div class="border-b border-gray-200 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:text-gray-400">Existing values</div>
        <div v-for="item in lookupItems" :key="item.id" class="flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3 last:border-0 dark:border-gray-700 dark:bg-gray-900">
          <span class="text-sm text-gray-800 dark:text-gray-100">{{ item.name }}</span>
          <div class="flex gap-2"><AppButton variant="secondary" size="sm" @click="editLookup(item)">Edit</AppButton><AppButton variant="danger" size="sm" @click="deleteLookup(item)">Delete</AppButton></div>
        </div>
        <p v-if="!lookupItems.length" class="px-4 py-4 text-sm text-gray-500 dark:text-gray-400">No values found.</p>
      </div>
      <template #footer><AppButton variant="secondary" @click="lookupModalOpen = false; resetLookupForm()">Cancel</AppButton><AppButton variant="success" :loading="lookupSaving" @click="saveLookup">{{ lookupEditingId ? 'Update' : 'Save' }}</AppButton></template>
    </AppTeleport>

    <AppTeleport v-model="deleteModalOpen" title="Delete Branch" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">Are you sure you want to delete branch <strong>{{ deleteTarget?.branch_name_english || deleteTarget?.id }}</strong>?</p>
      <template #footer>
        <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
        <AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">Delete</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="disableModalOpen" :title="disableTarget?.disabled ? 'Enable Branch' : 'Disable Branch'" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">{{ disableTarget?.disabled ? 'Enable' : 'Disable' }} branch <strong>{{ disableTarget?.branch_name_english || disableTarget?.id }}</strong>? Disabled branches cannot be selected for new operations.</p>
      <template #footer><AppButton variant="ghost" @click="disableModalOpen = false">Cancel</AppButton><AppButton :variant="disableTarget?.disabled ? 'success' : 'danger'" :loading="disablingId === disableTarget?.id" @click="confirmDisable">{{ disableTarget?.disabled ? 'Enable' : 'Disable' }}</AppButton></template>
    </AppTeleport>
  </AppCard>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Edit, Power, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import DistrictSelect from '@/components/kyc/atoms/DistrictSelect.vue'
import LocalLevelSelect from '@/components/kyc/atoms/LocalLevelSelect.vue'
import LocationPicker from '@/components/kyc/atoms/LocationPicker.vue'
import { useDistricts } from '@/composables/useDistricts'
import api from '@/lib/axios'

defineOptions({ name: '/underwriting/branches' })
const emptyForm = () => ({ type_of_branch: '', regional_office_id: null, branch_name_english: '', branch_name_nepali: '', branch_code: '', external_branch_code: '', branch_address: '', province: '', district: '', local_level: '', ward_no: '', tole: '', phone_no: '', email: '', latitude: '', longitude: '', location_name: '' })
const branchTypeOptions = ref([]), regionalOfficeOptions = ref([]), branchTypeValues = ref([]), regionalOfficeValues = ref([])
const { provinces } = useDistricts()
const districtNames = ref(new Map()), localLevelNames = ref(new Map())
const provinceOptions = provinces.map(({ value, label }) => ({ value, label: label.replace(' Province', '') }))
const branches = ref([]), loading = ref(false), saving = ref(false), modalOpen = ref(false), editingId = ref(null), deleteModalOpen = ref(false), deleteTarget = ref(null), deletingId = ref(null), disableModalOpen = ref(false), disableTarget = ref(null), disablingId = ref(null), form = ref(emptyForm()), total = ref(0), page = ref(1), pageSize = ref(10), searchQuery = ref(''), lookupModalOpen = ref(false), lookupType = ref('types'), lookupName = ref(''), lookupEditingId = ref(null), lookupSaving = ref(false)
const provinceId = computed(() => form.value.province)
const districtId = computed(() => form.value.district)
const lookupItems = computed(() => lookupType.value === 'types' ? branchTypeValues.value : regionalOfficeValues.value)
watch(() => form.value.type_of_branch, value => { if (value !== 'Regional Office') form.value.regional_office_id = null })
const columns = [
  { key: 'type_of_branch', label: 'Type of Branch', sortable: false }, { key: 'branch_name_english', label: 'Branch Name English', sortable: false }, { key: 'branch_name_nepali', label: 'Branch Name Nepali', sortable: false },
  { key: 'branch_code', label: 'Branch Code', sortable: false }, { key: 'regional_office', label: 'Regional Office', sortable: false },
  { key: 'formatted_address', label: 'Address', sortable: false }, { key: 'phone_no', label: 'Phone No.', sortable: false },
  { key: 'email', label: 'Email', sortable: false }, { key: 'disabled', label: 'Status', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
function provinceName(value, row) { return provinceOptions.find(option => String(option.value) === String(value))?.label || row?.province || value || '—' }
function districtName(value, row) { return districtNames.value.get(String(value)) || row?.district || value || '—' }
function localLevelName(value, row) { return localLevelNames.value.get(String(value)) || row?.local_level || value || '—' }
function formattedAddress(row) {
  return [
    row.branch_address,
    row.tole,
    row.ward_no ? `Ward No. ${row.ward_no}` : null,
    localLevelName(row.local_level, row),
    districtName(row.district, row),
    provinceName(row.province, row),
  ].filter(value => value && value !== '—').join(', ') || '—'
}
async function loadLocationNames(rows) {
  try {
    const { data: districts } = await api.get('/api/districts')
    districtNames.value = new Map(districts.map(item => [String(item.id), item.name]))
    const ids = [...new Set(rows.map(row => row.district).filter(Boolean).map(String))]
    const results = await Promise.all(ids.map(id => api.get('/api/municipalities', { params: { district_id: id } })))
    localLevelNames.value = new Map(results.flatMap(result => result.data).map(item => [String(item.id), [item.name, item.type].filter(Boolean).join(' ')]))
  } catch { /* Keep the stored value as a fallback if lookups are unavailable. */ }
}
async function loadBranches() { loading.value = true; try { const { data } = await api.get('/api/branches', { params: { page: page.value, per_page: pageSize.value, search: searchQuery.value || undefined, include_disabled: true } }); branches.value = data.data || data; total.value = data.total ?? branches.value.length; await loadLocationNames(branches.value) } catch (error) { toast.error(error.response?.data?.message || 'Failed to load branches') } finally { loading.value = false } }
async function loadLookups() { try { const [types, offices] = await Promise.all([api.get('/api/branch-lookups/types'), api.get('/api/branch-lookups/regional-offices')]); branchTypeValues.value = types.data; regionalOfficeValues.value = offices.data; refreshLookupOptions() } catch (error) { toast.error(error.response?.data?.message || 'Failed to load branch options') } }
function refreshLookupOptions() { branchTypeOptions.value = branchTypeValues.value.map(item => ({ value: item.name, label: item.name })); regionalOfficeOptions.value = regionalOfficeValues.value.map(item => ({ value: item.id, label: item.name })) }
function openLookup(type) { lookupType.value = type; resetLookupForm(); lookupModalOpen.value = true }
function resetLookupForm() { lookupName.value = ''; lookupEditingId.value = null }
function editLookup(item) { lookupEditingId.value = item.id; lookupName.value = item.name }
async function saveLookup() { const name = lookupName.value.trim(); if (!name) return; const isEditing = !!lookupEditingId.value; const label = lookupType.value === 'types' ? 'Type of Branch' : 'Regional Office'; lookupSaving.value = true; try { const url = `/api/branch-lookups/${lookupType.value}`; const { data } = lookupEditingId.value ? await api.put(`${url}/${lookupEditingId.value}`, { name }) : await api.post(url, { name }); const values = lookupType.value === 'types' ? branchTypeValues : regionalOfficeValues; if (lookupEditingId.value) { const item = values.value.find(item => item.id === lookupEditingId.value); if (item) item.name = data.name } else { values.value.push(data); if (lookupType.value === 'types') form.value.type_of_branch = data.name; else if (form.value.type_of_branch === 'Regional Office') form.value.regional_office_id = data.id } refreshLookupOptions(); resetLookupForm(); toast.success(`${label} ${isEditing ? 'updated' : 'added'} successfully`) } catch (error) { toast.error(error.response?.data?.message || 'Failed to save option') } finally { lookupSaving.value = false } }
async function deleteLookup(item) { if (!window.confirm(`Delete "${item.name}"?`)) return; const label = lookupType.value === 'types' ? 'Type of Branch' : 'Regional Office'; try { await api.delete(`/api/branch-lookups/${lookupType.value}/${item.id}`); const values = lookupType.value === 'types' ? branchTypeValues : regionalOfficeValues; values.value = values.value.filter(value => value.id !== item.id); refreshLookupOptions(); if (lookupEditingId.value === item.id) resetLookupForm(); toast.success(`${label} deleted successfully`) } catch (error) { toast.error(error.response?.data?.message || 'Failed to delete option') } }
function onSearch(query) { searchQuery.value = query || ''; page.value = 1; loadBranches() }
function onPageChange({ page: p, pageSize: ps }) { page.value = p; pageSize.value = ps; loadBranches() }
function openCreate() { form.value = emptyForm(); editingId.value = null; modalOpen.value = true }
function openEdit(branch) { form.value = { ...emptyForm(), ...branch }; editingId.value = branch.id; modalOpen.value = true }
async function save() { saving.value = true; try { const payload = { ...form.value }; if (editingId.value) await api.put(`/api/branches/${editingId.value}`, payload); else await api.post('/api/branches', payload); const wasEditing = !!editingId.value; modalOpen.value = false; await loadBranches(); toast.success(wasEditing ? 'Branch updated' : 'Branch created') } catch (error) { toast.error(error.response?.data?.message || 'Failed to save branch') } finally { saving.value = false } }
async function remove(branch) { deleteTarget.value = branch; deleteModalOpen.value = true }
function openDisable(branch) { disableTarget.value = branch; disableModalOpen.value = true }
async function confirmDisable() { const branch = disableTarget.value; if (!branch) return; disablingId.value = branch.id; try { const { data } = await api.patch(`/api/branches/${branch.id}/disabled`, { disabled: !branch.disabled }); const index = branches.value.findIndex(item => item.id === branch.id); if (index !== -1) branches.value[index] = data; toast.success(data.disabled ? 'Branch disabled' : 'Branch enabled') } catch (error) { toast.error(error.response?.data?.message || 'Failed to update branch status') } finally { disablingId.value = null; disableModalOpen.value = false; disableTarget.value = null } }
async function confirmDelete() { const branch = deleteTarget.value; if (!branch) return; deletingId.value = branch.id; try { await api.delete(`/api/branches/${branch.id}`); await loadBranches(); toast.success('Branch deleted') } catch (error) { toast.error(error.response?.data?.message || 'Failed to delete branch') } finally { deletingId.value = null; deleteModalOpen.value = false; deleteTarget.value = null } }
onMounted(() => { loadLookups(); loadBranches() })
</script>
