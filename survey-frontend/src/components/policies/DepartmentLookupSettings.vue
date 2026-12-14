<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const auth = useAuthStore()
const departments = ref([])
const rows = ref([])
const selectedDepartmentId = ref('')
const optionsLoading = ref(false)
const rowsLoading = ref(false)
const adding = ref(false)
const savingId = ref(null)
const updateTarget = ref(null)
const deleteTarget = ref(null)
const deletingId = ref(null)
const addForm = reactive({ label: '', value: '' })
const addErrors = reactive({ label: '', value: '' })

const roleNames = computed(() =>
  [auth.user?.role, ...(auth.user?.role_names || [])]
    .filter(Boolean)
    .map((role) => role.toLowerCase()),
)
const isAdminLike = computed(() =>
  roleNames.value.some((role) => ['super_admin', 'admin'].includes(role)),
)
const hasPermission = (permission) =>
  isAdminLike.value || auth.user?.permissions?.includes(permission)
const canAdd = computed(() => hasPermission('add department setting'))
const canEdit = computed(() => hasPermission('edit department setting'))
const canDelete = computed(() => hasPermission('delete department setting'))
const departmentOptions = computed(() =>
  departments.value.map((department) => ({ value: department.id, label: department.name })),
)

const columns = [
  { key: 'label', label: 'Label', sortable: false },
  { key: 'key', label: 'Key', sortable: false },
  { key: 'value', label: 'Value', sortable: false, align: 'right', width: '200px' },
  { key: 'updated_by', label: 'Updated By', sortable: false },
  { key: 'updated_at', label: 'Updated At', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right', width: '170px' },
]

function formatDate(value) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return `${formatAdDate(value)} ${date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}

function formatValue(value) {
  const numericValue = Number(value)
  return Number.isFinite(numericValue) ? numericValue.toFixed(3) : value
}

function responseErrors(error) {
  return error.response?.data?.errors || {}
}

function errorMessage(error, fallback) {
  const errors = responseErrors(error)
  return Object.values(errors).flat()[0] || error.response?.data?.message || fallback
}

function validateEntry(entry, errors) {
  errors.label = ''
  errors.value = ''
  if (!String(entry.label || '').trim()) {
    errors.label = 'Label is required.'
  } else if (!entry.id && !/^[a-z]/.test(settingKey(entry.label))) {
    errors.label = 'The generated key must start with a letter.'
  }
  if (entry.value === '' || entry.value === null || entry.value === undefined) {
    errors.value = 'Value is required.'
  } else if (!Number.isFinite(Number(entry.value)) || Number(entry.value) < 0) {
    errors.value = 'Enter a non-negative number.'
  } else if (!/^\d+(?:\.\d{1,3})?$/.test(String(entry.value))) {
    errors.value = 'Use no more than 3 decimal places.'
  }
  return !errors.label && !errors.value
}

const settingKey = (label) =>
  String(label || '')
    .trim()
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '')

async function loadOptions() {
  optionsLoading.value = true
  try {
    const { data } = await api.get('/api/department-lookup-settings/options')
    departments.value = data || []
    if (!selectedDepartmentId.value && departments.value.length) {
      selectedDepartmentId.value = String(departments.value[0].id)
    }
  } catch (error) {
    toast.error(errorMessage(error, 'Could not load departments.'))
  } finally {
    optionsLoading.value = false
  }
}

async function loadRows() {
  if (!selectedDepartmentId.value) {
    rows.value = []
    return
  }
  rowsLoading.value = true
  try {
    const { data } = await api.get('/api/department-lookup-settings', {
      params: { department_id: selectedDepartmentId.value },
    })
    rows.value = (data || []).map((row) => ({
      ...row,
      value: formatValue(row.value),
      errors: { label: '', value: '' },
    }))
  } catch (error) {
    toast.error(errorMessage(error, 'Could not load department settings.'))
  } finally {
    rowsLoading.value = false
  }
}

async function addSetting() {
  if (!canAdd.value) return
  if (!selectedDepartmentId.value) return
  if (!validateEntry(addForm, addErrors)) return
  adding.value = true
  try {
    const { data } = await api.post('/api/department-lookup-settings', {
      department_id: selectedDepartmentId.value,
      label: addForm.label.trim(),
      value: Number(addForm.value),
    })
    rows.value.push({ ...data, value: formatValue(data.value), errors: { label: '', value: '' } })
    rows.value.sort((a, b) => a.key.localeCompare(b.key))
    addForm.label = ''
    addForm.value = ''
    toast.success('Department setting added.')
  } catch (error) {
    const errors = responseErrors(error)
    addErrors.label = errors.label?.[0] || errors.key?.[0] || ''
    addErrors.value = errors.value?.[0] || ''
    if (!addErrors.label && !addErrors.value) {
      toast.error(errorMessage(error, 'Could not add department setting.'))
    }
  } finally {
    adding.value = false
  }
}

function requestUpdate(row) {
  if (!canEdit.value) return
  if (!validateEntry(row, row.errors)) return
  updateTarget.value = row
}

async function confirmUpdate() {
  if (!canEdit.value) return
  const row = updateTarget.value
  if (!row) return
  savingId.value = row.id
  try {
    const { data } = await api.put(`/api/department-lookup-settings/${row.id}`, {
      department_id: selectedDepartmentId.value,
      label: row.label.trim(),
      value: Number(row.value),
    })
    Object.assign(row, data, { value: formatValue(data.value), errors: { label: '', value: '' } })
    rows.value.sort((a, b) => a.key.localeCompare(b.key))
    toast.success('Department setting updated.')
    updateTarget.value = null
  } catch (error) {
    const errors = responseErrors(error)
    row.errors.label = errors.label?.[0] || errors.key?.[0] || ''
    row.errors.value = errors.value?.[0] || ''
    if (!row.errors.label && !row.errors.value) {
      toast.error(errorMessage(error, 'Could not update department setting.'))
    }
    updateTarget.value = null
  } finally {
    savingId.value = null
  }
}

async function confirmDelete() {
  if (!canDelete.value) return
  const row = deleteTarget.value
  if (!row) return
  deletingId.value = row.id
  try {
    await api.delete(`/api/department-lookup-settings/${row.id}`)
    rows.value = rows.value.filter((item) => item.id !== row.id)
    toast.success('Department setting deleted.')
    deleteTarget.value = null
  } catch (error) {
    toast.error(errorMessage(error, 'Could not delete department setting.'))
  } finally {
    deletingId.value = null
  }
}

watch(selectedDepartmentId, () => {
  addForm.label = ''
  addForm.value = ''
  addErrors.label = ''
  addErrors.value = ''
  loadRows()
})
onMounted(loadOptions)
</script>

<template>
  <AppCard
    title="Department Settings"
    subtitle="Add reusable numeric key/value settings for each department."
  >
    <div class="mb-4 max-w-xl">
      <AppSelect
        v-model="selectedDepartmentId"
        label="Department"
        :options="departmentOptions"
        :loading="optionsLoading"
        placeholder="Select department"
        required
      />
    </div>

    <div
      v-if="canAdd && selectedDepartmentId"
      class="mb-4 grid gap-3 rounded-lg border border-dashed border-indigo-300 p-3 dark:border-indigo-800 md:grid-cols-[minmax(220px,1fr)_minmax(190px,1fr)_minmax(160px,240px)_auto]"
    >
      <AppInput
        v-model="addForm.label"
        label="Label"
        placeholder="e.g. Driver Sum Insured"
        :error="addErrors.label"
        required
        @update:model-value="addErrors.label = ''"
        @enter="addSetting"
      />
      <AppInput
        :model-value="settingKey(addForm.label)"
        label="Key"
        placeholder="Generated automatically"
        hint="Generated automatically from the label."
        disabled
      />
      <AppInput
        v-model="addForm.value"
        label="Value"
        type="number"
        min="0"
        step="0.001"
        placeholder="Enter value"
        :error="addErrors.value"
        input-class="text-right font-mono"
        required
        @update:model-value="addErrors.value = ''"
        @enter="addSetting"
      />
      <div class="flex items-end">
        <AppButton variant="primary" :loading="adding" @click="addSetting">Add Setting</AppButton>
      </div>
    </div>

    <AppTable
      :columns="columns"
      :rows="rows"
      :loading="rowsLoading"
      :paginate="false"
      :show-search="false"
      :show-date-filter="false"
    >
      <template #label="{ row }">
        <AppInput
          v-if="canEdit"
          v-model="row.label"
          :error="row.errors.label"
          input-class="!py-1.5"
          @update:model-value="row.errors.label = ''"
          @enter="requestUpdate(row)"
          @click.stop
        />
        <span v-else>{{ row.label }}</span>
      </template>
      <template #key="{ row }">
        <code class="text-xs text-indigo-700 dark:text-indigo-300">{{ row.key }}</code>
      </template>
      <template #value="{ row }">
        <AppInput
          v-if="canEdit"
          v-model="row.value"
          type="number"
          min="0"
          step="0.001"
          :error="row.errors.value"
          input-class="!py-1.5 min-w-[160px] text-right font-mono"
          @update:model-value="row.errors.value = ''"
          @enter="requestUpdate(row)"
          @click.stop
        />
        <span v-else class="font-mono">{{ row.value }}</span>
      </template>
      <template #updated_by="{ row }">{{ row.updated_by?.name || '—' }}</template>
      <template #updated_at="{ row }">{{ formatDate(row.updated_at) }}</template>
      <template #actions="{ row }">
        <div v-if="canEdit || canDelete" class="flex justify-end gap-2">
          <AppButton
            v-if="canEdit"
            variant="success"
            size="sm"
            :loading="savingId === row.id"
            @click="requestUpdate(row)"
          >
            Update
          </AppButton>
          <AppButton v-if="canDelete" variant="danger" size="sm" @click="deleteTarget = row">
            Delete
          </AppButton>
        </div>
        <span v-else class="text-xs text-gray-500 dark:text-gray-400">View only</span>
      </template>
    </AppTable>
  </AppCard>

  <AppTeleport v-model="updateTarget" title="Update Department Setting" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      Update <strong>{{ updateTarget?.label }}</strong> with key
      <code class="text-indigo-700 dark:text-indigo-300">{{ updateTarget?.key }}</code>
      and value <strong>{{ updateTarget?.value }}</strong>?
    </p>
    <template #footer>
      <AppButton variant="ghost" :disabled="Boolean(savingId)" @click="updateTarget = null">
        Cancel
      </AppButton>
      <AppButton
        variant="success"
        :loading="savingId === updateTarget?.id"
        @click="confirmUpdate"
      >
        Update
      </AppButton>
    </template>
  </AppTeleport>

  <AppTeleport v-model="deleteTarget" title="Delete Department Setting" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      Delete <strong>{{ deleteTarget?.label }}</strong>? This cannot be undone.
    </p>
    <template #footer>
      <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
      <AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDelete">
        Delete
      </AppButton>
    </template>
  </AppTeleport>
</template>
