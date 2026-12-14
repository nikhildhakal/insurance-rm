<template>
<AppLayout>
  <AppCard title="Policy Settings Backups" subtitle="Daily automated backups of all product policy settings" buttons>
    <template #buttons>
      <AppButton variant="secondary" size="sm" :loading="loading" @click="loadBackups">
        <RefreshCw class="h-4 w-4" />
        Refresh
      </AppButton>
    </template>

    <AppTable
      :columns="columns"
      :rows="backups"
      :loading="loading"
      :show-search="false"
      :show-date-filter="false"
      :show-page-size="false"
      :paginate="false"
    >
      <template #size="{ value }">
        {{ formatBytes(value) }}
      </template>
      <template #modified_at="{ value }">
        {{ formatDate(value) }}
      </template>
      <template #actions="{ row }">
        <AppButton
          variant="success"
          size="sm"
          :loading="downloadingFile === row.filename"
          @click="downloadBackup(row.filename)"
        >
          <Download class="h-4 w-4" />
          Download
        </AppButton>
      </template>
    </AppTable>
  </AppCard>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { RefreshCw, Download } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTable from '@/components/ui/AppTable.vue'
import api from '@/lib/axios'
import AppLayout from '@/layouts/AppLayout.vue'

const columns = [
  { key: 'filename', label: 'Filename' },
  { key: 'size', label: 'Size', width: '120px' },
  { key: 'modified_at', label: 'Created At', width: '220px' },
  { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '140px' },
]

const backups = ref([])
const loading = ref(false)
const downloadingFile = ref(null)

function formatBytes(bytes) {
  if (!bytes) return '0 B'
  const units = ['B', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(1024))
  return `${(bytes / Math.pow(1024, i)).toFixed(1)} ${units[i]}`
}

function formatDate(timestamp) {
  if (!timestamp) return '—'
  return new Date(timestamp * 1000).toLocaleString()
}

async function loadBackups() {
  loading.value = true
  try {
    const { data } = await api.get('/api/policy/backups')
    backups.value = data
  } catch (error) {
    toast.error(error.response?.data?.message || 'Could not load backups.')
  } finally {
    loading.value = false
  }
}

async function downloadBackup(filename) {
  downloadingFile.value = filename
  try {
    const { data } = await api.get(`/api/policy/backups/${filename}`, {
      responseType: 'blob',
    })
    const url = URL.createObjectURL(new Blob([data], { type: 'application/json' }))
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    a.click()
    URL.revokeObjectURL(url)
  } catch {
    toast.error('Could not download backup.')
  } finally {
    downloadingFile.value = null
  }
}

onMounted(loadBackups)
</script>