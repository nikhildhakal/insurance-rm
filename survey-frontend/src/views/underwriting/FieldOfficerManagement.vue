<template>
  <AppCard title="Field Officer Management" subtitle="Manage field officers." buttons>
    <template #buttons><AppButton variant="success" size="sm" @click="openCreate">+ Create Field Officer</AppButton></template>
    <AppTable :columns="columns" :rows="officers" :loading="loading" :show-search="true" search-placeholder="Search field officers..." :search-button="true" :paginate="true" :server-side="true" :total-rows="total" sort-field="id" sort-direction="desc" @search="onSearch" @page-change="onPageChange">
      <template #filters>
        <div class="w-full sm:w-64">
          <AppSelect
            v-model="selectedBranchId"
            label="Working Station"
            :options="branchOptions"
            placeholder="All working stations"
            clearable
            @update:model-value="onWorkingStationChange"
          />
        </div>
      </template>
      <template #branch_name="{ value, row }">{{ value || row.branch?.branch_name_english || branchNames.get(String(row.branch_id)) || row.branch_id || '—' }}</template>
      <template #full_address="{ row }">{{ displayFullAddress(row) }}</template>
      <template #appointed_date_bs="{ value }">{{ formatBsDate(value) }}</template>
      <template #actions="{ row }"><div class="flex justify-end gap-2"><AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton><AppButton variant="danger" size="sm" @click="remove(row)">Delete</AppButton></div></template>
    </AppTable>

    <AppTeleport v-model="modalOpen" :title="editingId ? 'Edit Field Officer' : 'Create Field Officer'" size="lg">
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <AppInput v-model="form.name_english" label="Name in English" required /><AppInput v-model="form.name_nepali" label="Name in Nepali" />
        <AppInput v-model="form.designation" label="Designation" /><AppSelect v-model="form.branch_id" label="Working Station" :options="branchOptions" clearable />
        <AppInput v-model="form.full_address" label="Full Address" /><AppSelect v-model="form.province" label="Province" :options="provinceOptions" clearable />
        <DistrictSelect v-model="form.district" label="District" :province-id="form.province" require-province /><LocalLevelSelect v-model="form.local_level" label="Local Level" :district-id="form.district" />
        <AppInput v-model="form.ward_number" label="Ward Number" type="number" /><AppInput v-model="form.tole" label="Tole" />
        <NpDatePicker v-model="form.appointed_date_bs" label="Appointed Date (BS)" /><AppSelect v-model="form.gender" label="Gender" :options="genderOptions" clearable />
        <AppInput v-model="form.contact_no" label="Contact No" type="number" /><AppInput v-model="form.email" label="Email" type="email" />
        <AppInput v-model="form.marketing_code" label="Marketing Code" /><AppSelect v-model="form.status" label="Status" :options="statusOptions" required />
      </div>
      <template #footer><AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton><AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton></template>
    </AppTeleport>

    <AppTeleport v-model="deleteModalOpen" title="Delete Field Officer" size="sm"><p class="text-sm">Are you sure you want to delete <strong>{{ deleteTarget?.name_english }}</strong>?</p><template #footer><AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton><AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">Delete</AppButton></template></AppTeleport>
  </AppCard>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'; import AppTable from '@/components/ui/AppTable.vue'; import AppButton from '@/components/ui/AppButton.vue'; import AppInput from '@/components/ui/AppInput.vue'; import AppSelect from '@/components/ui/AppSelect.vue'; import AppTeleport from '@/components/ui/AppTeleport.vue'; import NpDatePicker from '@/components/ui/NpDatePicker.vue'; import DistrictSelect from '@/components/kyc/atoms/DistrictSelect.vue'; import LocalLevelSelect from '@/components/kyc/atoms/LocalLevelSelect.vue'; import { useDistricts } from '@/composables/useDistricts'; import { formatBsDate } from '@/lib/dateFormats'; import api from '@/lib/axios'
defineOptions({ name: '/underwriting/field-officers' })
const emptyForm = () => ({ name_english: '', name_nepali: '', designation: '', branch_id: '', full_address: '', province: '', district: '', local_level: '', ward_number: '', tole: '', appointed_date_bs: '', gender: '', contact_no: '', email: '', marketing_code: '', status: 'Active' })
const { provinces } = useDistricts(); const provinceOptions = provinces.map(({ value, label }) => ({ value, label: label.replace(' Province', '') })); const branchOptions = ref([]); const branchNames = ref(new Map()); const selectedBranchId = ref(''); const officers = ref([]); const form = ref(emptyForm()); const loading = ref(false), saving = ref(false), modalOpen = ref(false), editingId = ref(null), deleteModalOpen = ref(false), deleteTarget = ref(null), deletingId = ref(null), total = ref(0), page = ref(1), pageSize = ref(10), search = ref('')
const genderOptions = ['Male', 'Female', 'Other'].map(value => ({ value, label: value })); const statusOptions = ['Active', 'Disable'].map(value => ({ value, label: value }));
const columns = [
  { key: 'name_english', label: 'Name (English)', sortable: false }, { key: 'name_nepali', label: 'Name (Nepali)', sortable: false }, { key: 'designation', label: 'Designation', sortable: false },
  { key: 'branch_name', label: 'Working Station', sortable: false }, { key: 'full_address', label: 'Full Address', sortable: false },
  { key: 'appointed_date_bs', label: 'Appointed Date (BS)', sortable: false }, { key: 'gender', label: 'Gender', sortable: false }, { key: 'contact_no', label: 'Contact No', sortable: false }, { key: 'email', label: 'Email', sortable: false },
  { key: 'marketing_code', label: 'Marketing Code', sortable: false }, { key: 'status', label: 'Status', sortable: false }, { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
function displayFullAddress(row) { return row.full_address || row.fullAddress || row.address || '—' }
async function load() { loading.value = true; try { const { data } = await api.get('/api/field-officers', { params: { page: page.value, per_page: pageSize.value, search: search.value || undefined, branch_id: selectedBranchId.value || undefined } }); officers.value = data.data || data; total.value = data.total ?? officers.value.length } catch (e) { toast.error(e.response?.data?.message || 'Failed to load field officers') } finally { loading.value = false } }
async function loadBranches() { try { const { data } = await api.get('/api/branches', { params: { per_page: 1000 } }); const rows = data.data || data; branchOptions.value = rows.map(x => ({ value: x.id, label: x.branch_name_english || x.branch_name_nepali || `Branch ${x.id}` })); branchNames.value = new Map(rows.map(x => [String(x.id), x.branch_name_english || x.branch_name_nepali || `Branch ${x.id}`])) } catch { /* keep empty */ } }
function onSearch(value) { search.value = value; page.value = 1; load() }; function onWorkingStationChange() { page.value = 1; load() }; function onPageChange({ page: p, pageSize: ps }) { page.value = p; pageSize.value = ps; load() }; function openCreate() { form.value = emptyForm(); editingId.value = null; modalOpen.value = true }; function openEdit(row) { form.value = { ...emptyForm(), ...row }; editingId.value = row.id; modalOpen.value = true }; function remove(row) { deleteTarget.value = row; deleteModalOpen.value = true }
async function save() { if (!form.value.name_english.trim()) return toast.error('Name in English is required'); saving.value = true; try { if (editingId.value) await api.put(`/api/field-officers/${editingId.value}`, form.value); else await api.post('/api/field-officers', form.value); const editing = !!editingId.value; modalOpen.value = false; await load(); toast.success(editing ? 'Field officer updated' : 'Field officer created') } catch (e) { toast.error(e.response?.data?.message || 'Failed to save field officer') } finally { saving.value = false } }
async function confirmDelete() { const row = deleteTarget.value; if (!row) return; deletingId.value = row.id; try { await api.delete(`/api/field-officers/${row.id}`); await load(); toast.success('Field officer deleted') } catch (e) { toast.error(e.response?.data?.message || 'Failed to delete field officer') } finally { deletingId.value = null; deleteModalOpen.value = false; deleteTarget.value = null } }
onMounted(() => { load(); loadBranches() })
</script>
