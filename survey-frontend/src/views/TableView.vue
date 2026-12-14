<template>
  <AppLayout>
    <div class="space-y-2">
      <div class="flex justify-between items-center mb-4">
        <h1 class="text-xl font-semibold">Recent Surveys</h1>
      </div>

      <Table ref="tableRef" :columns="columns" :rows="rows" :loading="loading" :show-search="true" :show-date-filter="true"
        date-column-key="reg_date">
        <template #insured_name="{ value }">
          <div class="font-semibold">{{ value }}</div>
        </template>

        <template #est_loss="{ value }">
          <div>
            ₹{{ parseFloat(value).toLocaleString('en-IN') }}
          </div>
        </template>

        <template #reg_date="{ value }">
          <div>
            {{ formatDateShort(value) }}
          </div>
        </template>

        <template #deputation="{ value }">
          <div>
            {{ value === '—' ? 'Not assigned' : formatDateShort(value) }}
          </div>
        </template>

        <template #actions>
          <div class="flex flex-col space-y-1">
            <a href="#" class="text-blue-600 hover:underline">Edit</a>
            <a href="#" class="text-blue-600 hover:underline">Attach Policy</a>
            <a href="#" class="text-blue-600 hover:underline">Assign Surveyor</a>
          </div>
        </template>
      </Table>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import AppLayout from '../layouts/AppLayout.vue'
import Table from '../components/ui/AppTable.vue'

const tableRef = ref(null)

const formatDateShort = (dateString) => {
  if (!dateString || dateString === '—') return '—'
  const date = new Date(dateString)
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

const columns = [
  { key: 'policy_no', label: 'POLICY NO', width: '14%', sortable: true, cellAlign: 'left' },
  { key: 'insured_name', label: 'INSURED NAME', width: '16%', bold: true, sortable: true, cellAlign: 'left' },
  { key: 'actions', label: 'ACTIONS', width: '10%', align: 'left', sortable: false },
  {
    key: 'reg_date',
    label: 'REG DATE',
    width: '12%',
    sortable: true,
    cellAlign: 'left'
  },
  {
    key: 'est_loss',
    label: 'EST LOSS',
    width: '8%',
    align: 'right',
    sortable: true,
    cellAlign: 'right'
  },
  { key: 'address', label: 'ADDRESS', width: '14%', sortable: true, cellAlign: 'left' },
  { key: 'phone', label: 'PHONE', width: '8%', sortable: false, cellAlign: 'left' },
  { key: 'damage', label: 'DAMAGE', width: '6%', sortable: true, cellAlign: 'left' },
  {
    key: 'deputation',
    label: 'DEPUTATION',
    width: '8%',
    sortable: true,
    cellAlign: 'left'
  },
  { key: 'surveyor', label: 'SURVEYOR', width: '8%', sortable: true, cellAlign: 'left' }
]

const rows = ref([])
const loading = ref(false)
</script>

<style scoped>
button {
  transition: all 0.2s ease;
}
</style>