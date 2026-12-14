<template>
  <AppLayout>
    <AppCard title="Policy Management" subtitle="Manage customer policy workflow.">
      <AppTable :columns="columns" :rows="clients" :loading="loading" :show-search="true" :paginate="true" sort-field="policy_sort" sort-direction="desc">
        <template #c_phone="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">{{ row.c_phone || '—' }}</span>
        </template>
        <template #c_address="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">{{ row.c_address || '—' }}</span>
        </template>
        <template #department="{ row }">
          <span
            class="inline-block rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700 dark:bg-sky-900/30 dark:text-sky-400"
          >
            {{ row.department_name || '—' }}
          </span>
        </template>
        <template #product="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">{{ row.product_name || '—' }}</span>
        </template>
        <template #actions="{ row }">
          <AppButton v-if="row.department_id && row.product_id" variant="primary" size="sm" @click="router.push(`/underwriting/clients/${row.id}/policy/${row.product_code}`)">Manage Policy</AppButton>
          <AppButton v-else variant="success" size="sm" @click="router.push(`/underwriting/clients/${row.id}/policy`)">Create Policy</AppButton>
        </template>
      </AppTable>
    </AppCard>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'

const router = useRouter()
const clients = ref([])
const loading = ref(true)
const columns = [
  { key: 'id', label: 'Customer ID', sortable: false },
  { key: 'c_name', label: 'Name', sortable: false },
  { key: 'c_phone', label: 'Phone', sortable: false },
  { key: 'c_address', label: 'Address', sortable: false },
  { key: 'department', label: 'Department', sortable: false },
  { key: 'product', label: 'Product', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

async function loadClients() {
  loading.value = true
  try {
    const { data } = await api.get('/api/policy/clients', { params: { per_page: 500 } })
    clients.value = data.data || data
  } finally {
    loading.value = false
  }
}

onMounted(loadClients)
</script>
