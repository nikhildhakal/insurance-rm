<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import api from '@/lib/axios'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
const rates = ref([])
const search = ref('')
const page = ref(1)
const editingId = ref(null)
const editRow = reactive({})
const newRow = reactive({ item_name: '', all_risk: '', all_risk_duplicate: '', basic: '', minimum: '' })
const showAdd = ref(false)
const loading = ref(false)
const deleteTarget = ref(null)
const emit = defineEmits(['close'])

async function fetchRates() {
  loading.value = true
  const url = search.value
    ? `/api/marine/rates/search?q=${encodeURIComponent(search.value)}`
    : `/api/marine/rates?per_page=20&page=${page.value}`
 const { data } = await api.get(url)
rates.value = data.data?.data ?? data.data ?? data
loading.value = false
}

let t
watch(search, () => { clearTimeout(t); t = setTimeout(fetchRates, 300) })
onMounted(fetchRates)

function startEdit(row) {
  editingId.value = row.id
  Object.assign(editRow, row)
}
function cancelEdit() { editingId.value = null }

async function saveEdit(id) {
  await api.put(`/api/marine/rates/${id}`, {
    item_name: editRow.item_name,
    all_risk: editRow.all_risk,
    basic: editRow.basic,
    minimum: editRow.minimum,
  })
  editingId.value = null
  fetchRates()
}

function confirmDelete(row) {
  deleteTarget.value = row
}

async function removeRate() {
  await api.delete(`/api/marine/rates/${deleteTarget.value.id}`)
  deleteTarget.value = null
  fetchRates()
}

async function addRate() {
  await api.post('/api/marine/rates', { ...newRow })
  Object.assign(newRow, { item_name: '', all_risk: '', all_risk_duplicate: '', basic: '', minimum: '' })
  showAdd.value = false
  fetchRates()
}
</script>

<template>
  <div class="p-4 space-y-4">
    <div class="flex items-center justify-between gap-2">
  <input v-model="search" type="text" placeholder="Search item name..."
    class="w-64 rounded-xl border border-gray-200 dark:border-gray-700 px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-gray-900" />
  <div class="flex items-center gap-2">
    <AppButton variant="outline" color="indigo" size="md" @click="emit('close')">
      Back to Risk Table
    </AppButton>
    <AppButton variant="success" size="md" @click="showAdd = !showAdd">
      {{ showAdd ? 'Cancel' : 'Add Rate' }}
    </AppButton>
  </div>
</div>

    <div v-if="showAdd" class="flex flex-wrap gap-2 items-center border border-gray-200 dark:border-gray-700 rounded-xl p-3">
      <input v-model="newRow.item_name" placeholder="Item name" class="rounded-lg border px-2 py-1 text-sm dark:bg-gray-900 dark:border-gray-700" />
      <input v-model.number="newRow.all_risk" placeholder="All Risk" type="number" step="0.001" class="w-24 rounded-lg border px-2 py-1 text-sm dark:bg-gray-900 dark:border-gray-700" />
      <input v-model.number="newRow.basic" placeholder="Basic" type="number" step="0.001" class="w-24 rounded-lg border px-2 py-1 text-sm dark:bg-gray-900 dark:border-gray-700" />
      <input v-model.number="newRow.minimum" placeholder="Minimum" type="number" step="0.001" class="w-24 rounded-lg border px-2 py-1 text-sm dark:bg-gray-900 dark:border-gray-700" />
      <AppButton variant="success" size="sm" @click="addRate">Save</AppButton>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
          <tr>
            <th class="px-3 py-2 text-left">Item</th>
            <th class="px-3 py-2 text-left">All Risk</th>
            <th class="px-3 py-2 text-left">Basic</th>
            <th class="px-3 py-2 text-left">Minimum</th>
            <th class="px-3 py-2 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          <tr v-if="loading"><td colspan="6" class="px-3 py-4 text-center text-gray-400">Loading...</td></tr>
          <tr v-for="row in rates" :key="row.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
            <template v-if="editingId === row.id">
              <td class="px-3 py-1.5"><input v-model="editRow.item_name" class="w-full rounded border px-1.5 py-1 dark:bg-gray-900 dark:border-gray-700" /></td>
              <td class="px-3 py-1.5"><input v-model.number="editRow.all_risk" type="number" step="0.001" class="w-20 rounded border px-1.5 py-1 dark:bg-gray-900 dark:border-gray-700" /></td>
              <td class="px-3 py-1.5"><input v-model.number="editRow.basic" type="number" step="0.001" class="w-20 rounded border px-1.5 py-1 dark:bg-gray-900 dark:border-gray-700" /></td>
              <td class="px-3 py-1.5"><input v-model.number="editRow.minimum" type="number" step="0.001" class="w-20 rounded border px-1.5 py-1 dark:bg-gray-900 dark:border-gray-700" /></td>
              <td class="px-3 py-1.5 text-right space-x-1">
                <AppButton variant="success" size="xs" @click="saveEdit(row.id)">Save</AppButton>
                <AppButton variant="ghost" size="xs" @click="cancelEdit">Cancel</AppButton>
              </td>
            </template>
            <template v-else>
              <td class="px-3 py-2">{{ row.item_name }}</td>
              <td class="px-3 py-2">{{ row.all_risk }}</td>
             
              <td class="px-3 py-2">{{ row.basic }}</td>
              <td class="px-3 py-2">{{ row.minimum }}</td>
              <td class="px-3 py-2 text-right space-x-1">
                <AppButton variant="icon-primary" size="xs" @click="startEdit(row)">Edit</AppButton>
                <AppButton variant="icon-danger" size="xs" @click="confirmDelete(row)">Delete</AppButton>
              </td>
            </template>
          </tr>
          <tr v-if="!loading && !rates.length"><td colspan="6" class="px-3 py-4 text-center text-gray-400">No rates found</td></tr>
        </tbody>
      </table>
    </div>
  </div>
      <AppTeleport v-model="deleteTarget" title="Delete Rate" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">
        Are you sure you want to delete <strong>{{ deleteTarget?.item_name }}</strong>? This cannot be undone.
      </p>
      <template #footer>
        <AppButton variant="ghost" size="sm" @click="deleteTarget = null">Cancel</AppButton>
        <AppButton variant="danger" size="sm" @click="removeRate">Delete</AppButton>
      </template>
    </AppTeleport>
</template>