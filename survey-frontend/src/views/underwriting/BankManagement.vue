<template>
  <AppCard title="Bank Management" subtitle="Manage bank and finance details." buttons>
    <template #buttons>
      <AppButton variant="success" size="sm" @click="openCreate">+ Create Bank</AppButton>
    </template>
    <AppTable :columns="columns" :rows="banks" :loading="loading" :show-search="true" :paginate="true"
      :server-side="true" :total-rows="total" sort-field="id" sort-direction="desc" @page-change="onPageChange">
      <template #actions="{ row }">
        <div class="flex justify-end gap-2">
          <AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton>
          <AppButton variant="danger" size="sm" @click="remove(row)">Delete</AppButton>
        </div>
      </template>
    </AppTable>

    <AppTeleport v-model="modalOpen" :title="editingId ? 'Edit Bank' : 'Create New Bank'" size="md">
      <div class="grid gap-3 sm:grid-cols-2">
        <AppInput v-model="form.bank_name" label="Bank Name" required />
        <AppInput v-model="form.code" label="Code" />
        <AppInput v-model="form.bank_name_np" label="Bank Name (Nepali)" />
        <AppSelect v-model="form.type" label="Type" :options="typeOptions" required />
        <AppInput v-model="form.address" label="Address" />
        <AppInput v-model="form.address_np" label="Address (Nepali)" />
        <AppInput v-model="form.phone" label="Phone" />
        <AppInput v-model="form.email" label="Email" />
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton>
        <AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update Bank' : 'Create Bank' }}</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="deleteModalOpen" title="Delete Bank" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">Are you sure you want to delete bank <strong>{{ deleteTarget?.bank_name || deleteTarget?.id }}</strong>?</p>
      <template #footer>
        <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
        <AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">Delete</AppButton>
      </template>
    </AppTeleport>
  </AppCard>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

defineOptions({ name: '/underwriting/banks' })

const emptyForm = () => ({
  bank_name: '',
  code: '',
  bank_name_np: '',
  address: '',
  address_np: '',
  phone: '',
  email: '',
  type: 'Bank',
})
const typeOptions = [{ value: 'Bank', label: 'Bank' }, { value: 'Finance', label: 'Finance' }]
const banks = ref([]), loading = ref(false), saving = ref(false), modalOpen = ref(false), editingId = ref(null), deleteModalOpen = ref(false), deleteTarget = ref(null), deletingId = ref(null)
const form = ref(emptyForm()), total = ref(0), page = ref(1), pageSize = ref(10)
const columns = [
  { key: 'bank_name', label: 'Bank Name', sortable: false },
  { key: 'code', label: 'Code', sortable: false },
  { key: 'bank_name_np', label: 'Bank Name (Nepali)', sortable: false },
  { key: 'address', label: 'Address', sortable: false },
  { key: 'address_np', label: 'Address (Nepali)', sortable: false },
  { key: 'phone', label: 'Phone', sortable: false },
  { key: 'email', label: 'Email', sortable: false },
  { key: 'type', label: 'Type', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

async function loadBanks() {
  loading.value = true
  try {
    const { data } = await api.get('/api/banks', { params: { page: page.value, per_page: pageSize.value } })
    banks.value = data.data || data
    total.value = data.total ?? banks.value.length
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to load banks') }
  finally { loading.value = false }
}
function onPageChange({ page: p, pageSize: ps }) { page.value = p; pageSize.value = ps; loadBanks() }
function openCreate() { form.value = emptyForm(); editingId.value = null; modalOpen.value = true }
function openEdit(bank) { form.value = { ...emptyForm(), ...bank }; editingId.value = bank.id; modalOpen.value = true }
async function save() {
  if (!form.value.bank_name.trim()) return toast.error('Bank name is required')
  saving.value = true
  try {
    if (editingId.value) await api.put(`/api/banks/${editingId.value}`, form.value)
    else await api.post('/api/banks', form.value)
    modalOpen.value = false; await loadBanks(); toast.success(editingId.value ? 'Bank updated' : 'Bank created')
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to save bank') }
  finally { saving.value = false }
}
async function remove(bank) {
  deleteTarget.value = bank; deleteModalOpen.value = true
}
async function confirmDelete() {
  const bank = deleteTarget.value
  if (!bank) return
  deletingId.value = bank.id
  try { await api.delete(`/api/banks/${bank.id}`); await loadBanks(); toast.success('Bank deleted') }
  catch (error) { toast.error(error.response?.data?.message || 'Failed to delete bank') }
  finally { deletingId.value = null; deleteModalOpen.value = false; deleteTarget.value = null }
}
onMounted(loadBanks)
</script>
