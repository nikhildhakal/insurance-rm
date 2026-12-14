<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Pencil, Plus, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const endorsementNumbers = ref([])
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const formOpen = ref(false)
const deleteOpen = ref(false)
const editingId = ref(null)
const deleteTarget = ref(null)
const form = reactive({ code: '', name: '' })
const columns = [
  { key: 'code', label: 'Code', width: '140px' },
  { key: 'name', label: 'Name / Title' },
  { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '160px' },
]

async function loadEndorsementNumbers() {
  loading.value = true
  try {
    const { data } = await api.get('/api/admin/endorsement-numbers')
    endorsementNumbers.value = data
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not load endorsement numbers.')
  } finally {
    loading.value = false
  }
}

function openAdd() {
  editingId.value = null
  form.code = ''
  form.name = ''
  formOpen.value = true
}

function openEdit(row) {
  editingId.value = row.id
  form.code = row.code
  form.name = row.name
  formOpen.value = true
}

async function save() {
  const code = String(form.code).trim()
  const name = form.name.trim()
  if (!/^\d+$/.test(code)) {
    toast.error('Code must be a non-negative whole number.')
    return
  }
  if (!name) {
    toast.error('Name / Title is required.')
    return
  }

  saving.value = true
  try {
    const payload = { code: Number(code), name }
    const { data } = editingId.value
      ? await api.put(`/api/admin/endorsement-numbers/${editingId.value}`, payload)
      : await api.post('/api/admin/endorsement-numbers', payload)

    endorsementNumbers.value = editingId.value
      ? endorsementNumbers.value.map(row => row.id === data.id ? data : row)
      : [...endorsementNumbers.value, data]
    endorsementNumbers.value.sort((left, right) => left.code - right.code)
    toast.success(editingId.value ? 'Endorsement number updated.' : 'Endorsement number created.')
    formOpen.value = false
  } catch (error) {
    toast.error(
      error.response?.data?.errors?.code?.[0] ||
        error.response?.data?.errors?.name?.[0] ||
        error.response?.data?.message ||
        'Could not save endorsement number.',
    )
  } finally {
    saving.value = false
  }
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  deleting.value = true
  try {
    await api.delete(`/api/admin/endorsement-numbers/${deleteTarget.value.id}`)
    endorsementNumbers.value = endorsementNumbers.value.filter(row => row.id !== deleteTarget.value.id)
    toast.success('Endorsement number deleted.')
    deleteOpen.value = false
    deleteTarget.value = null
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not delete endorsement number.')
  } finally {
    deleting.value = false
  }
}

onMounted(loadEndorsementNumbers)
</script>

<template>
  <AppCard title="Endorsement Numbers" subtitle="Manage unique numeric codes and their names or titles." buttons>
    <template #buttons>
      <AppButton variant="primary" @click="openAdd">
        <Plus class="h-4 w-4" />
        Add Endorsement Number
      </AppButton>
    </template>

    <AppTable
      :columns="columns"
      :rows="endorsementNumbers"
      :loading="loading"
      search-placeholder="Search endorsement numbers..."
      :show-date-filter="false"
      :show-page-size="false"
      sort-field="code"
      sort-direction="asc"
    >
      <template #actions="{ row }">
        <div class="flex items-center justify-center gap-2">
          <button
            type="button"
            class="inline-flex cursor-pointer items-center gap-1 rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-200 dark:bg-indigo-900/40 dark:text-indigo-300"
            @click="openEdit(row)"
          >
            <Pencil class="h-4 w-4" /> Edit
          </button>
          <button
            type="button"
            class="inline-flex cursor-pointer items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300"
            @click="deleteTarget = row; deleteOpen = true"
          >
            <Trash2 class="h-4 w-4" /> Delete
          </button>
        </div>
      </template>
    </AppTable>
  </AppCard>

  <AppTeleport v-model="formOpen" :title="editingId ? 'Edit Endorsement Number' : 'Add Endorsement Number'" size="sm">
    <div class="space-y-4">
      <AppInput v-model="form.code" label="Numeric Code" type="number" min="0" step="1" required />
      <AppInput v-model="form.name" label="Name / Title" placeholder="e.g. Change of Address" required />
    </div>
    <template #footer>
      <AppButton variant="ghost" :disabled="saving" @click="formOpen = false">Cancel</AppButton>
      <AppButton variant="primary" :loading="saving" @click="save">
        {{ editingId ? 'Save Changes' : 'Create' }}
      </AppButton>
    </template>
  </AppTeleport>

  <AppTeleport v-model="deleteOpen" title="Delete Endorsement Number" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      Delete <strong>{{ deleteTarget?.name }}</strong> (code {{ deleteTarget?.code }})? This cannot be undone.
    </p>
    <template #footer>
      <AppButton variant="ghost" :disabled="deleting" @click="deleteOpen = false">Cancel</AppButton>
      <AppButton variant="danger" :loading="deleting" @click="confirmDelete">Delete</AppButton>
    </template>
  </AppTeleport>
</template>
