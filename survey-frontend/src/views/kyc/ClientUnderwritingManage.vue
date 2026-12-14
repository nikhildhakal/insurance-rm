<template>
    <AppCard :title="clientName" subtitle="Manage customer underwriting workflow." back @back="router.push('/underwriting/kyc')">
      <template #back-actions><AppButton v-if="isSuperAdmin" variant="outline" color="indigo" size="sm" @click="openHistory">KYC History</AppButton></template>
      <ClientKycWizard embedded @submitted="router.push('/underwriting/kyc')" />
    </AppCard>
    <AppTeleport v-model="showHistory" title="KYC History" size="lg">
      <AppTable :columns="historyColumns" :rows="history" :loading="historyLoading" :paginate="false" sort-field="id" sort-direction="desc">
        <template #user="{ row }">{{ row.user?.name || row.user?.email || '—' }}</template>
        <template #changes="{ row }"><span>{{ row.action === 'submitted' ? `KYC submitted${row.new_values?.changes && Object.keys(row.new_values.changes).length ? ` — ${describeChanges(row.new_values.changes)}` : ''}` : describeChanges(row.new_values) }}</span></template>
        <template #created_at="{ row }">{{ row.created_at ? new Date(row.created_at).toLocaleString() : '—' }}</template>
      </AppTable>
    </AppTeleport>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppTable from '@/components/ui/AppTable.vue'
import api from '@/lib/axios'
import ClientKycWizard from '@/components/kyc/ClientKycWizard.vue'
import { useClientKycStore } from '@/stores/clientKyc'
import { useTabsStore } from '@/stores/tabs'
import { useAuthStore } from '@/stores/auth'

defineOptions({ name:  '/underwriting/clients/:clientId/manage'  })
const route = useRoute()
const router = useRouter()
const store = useClientKycStore(route.params.clientId)
const tabsStore = useTabsStore()
const auth = useAuthStore()
const isSuperAdmin = computed(() => [auth.user?.role, ...(auth.user?.role_names || [])].some(role => String(role).toLowerCase() === 'super_admin'))
const tabPath = route.path
const showHistory = ref(false), historyLoading = ref(false), history = ref([])
const historyColumns = [
  { key: 'user', label: 'User', sortable: false },
  { key: 'action', label: 'Action', sortable: false },
  { key: 'changes', label: 'Changes', sortable: false },
  { key: 'created_at', label: 'When', sortable: false },
]
const clientName = computed(() => store.client?.c_name || (route.params.clientId === 'new' ? 'Create Customer' : ''))
const shortClientName = computed(() => clientName.value.trim().split(/\s+/).slice(0, 2).join(' '))

async function openHistory() {
  showHistory.value = true
  historyLoading.value = true
  try { const { data } = await api.get(`/api/clients/${route.params.clientId}/kyc/history`); history.value = data }
  finally { historyLoading.value = false }
}

function describeChanges(value) {
  const parts = []
  const add = (key, item) => {
    if (item === null || item === undefined || item === '') { parts.push(`${key.replace(/_/g, ' ')}: cleared`); return }
    if (typeof item === 'object') return
    parts.push(`${key.replace(/_/g, ' ')}: ${item}`)
  }
  Object.entries(value || {}).forEach(([section, fields]) => {
    if (fields && typeof fields === 'object' && !Array.isArray(fields)) Object.entries(fields).forEach(([key, item]) => add(key, item))
    else add(section, fields)
  })
  return parts.length ? parts.join('; ') : 'Updated KYC information'
}

onMounted(async () => {
  if (route.params.clientId === 'new') return
  if (String(store.clientId) !== String(route.params.clientId) || !store.client?.c_name) {
    await store.load(route.params.clientId)
  }
})

watch(shortClientName, name => {
  if (!name) return
  tabsStore.updateTabLabel(tabPath, `${name} - KYC`)
}, { immediate: true })
</script>
