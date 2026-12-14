<template>
  <AppCard :title="isLogin ? 'Login History' : 'Underwriting Setup History'" :subtitle="isLogin ? 'Who logged in, when, and from where.' : 'Who changed which underwriting setup, and when.'">
    <AppTable :columns="columns" :rows="rows" :loading="loading" :show-search="true" search-placeholder="Search user / email / IP..." :paginate="true" :server-side="true" :total-rows="total" sort-field="id" sort-direction="desc" @page-change="onPageChange">
      <template #user="{ row }">{{ row.user?.name || row.email || '—' }}</template>
      <template #created_at="{ row }">{{ formatAdDate(row.created_at) }} {{ new Date(row.created_at).toLocaleTimeString() }}</template>
      <template #changes="{ row }">
        <details v-if="row.old_values || row.new_values"><summary class="cursor-pointer text-xs text-blue-600">View</summary>
          <pre class="max-w-md overflow-auto text-xs">{{ JSON.stringify({ old: row.old_values, new: row.new_values }, null, 1) }}</pre></details>
      </template>
    </AppTable>
  </AppCard>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import api from '@/lib/axios'
import { formatAdDate } from '@/lib/dateFormats'

const props = defineProps({ kind: { type: String, default: 'login' } })
const isLogin = computed(() => props.kind === 'login')
const columns = computed(() => isLogin.value
  ? [{ key: 'user', label: 'User' }, { key: 'email', label: 'Email' }, { key: 'event', label: 'Event' }, { key: 'ip_address', label: 'IP' }, { key: 'location', label: 'Location' }, { key: 'user_agent', label: 'Device' }, { key: 'created_at', label: 'Time' }]
  : [{ key: 'user', label: 'Changed By' }, { key: 'module', label: 'Setup' }, { key: 'action', label: 'Action' }, { key: 'subject_id', label: 'Record ID' }, { key: 'changes', label: 'Changes' }, { key: 'ip_address', label: 'IP' }, { key: 'created_at', label: 'Time' }]
  .map(c => ({ ...c, sortable: false })))
const rows = ref([]), total = ref(0), loading = ref(false), page = ref(1), pageSize = ref(15), search = ref('')

async function load() {
  loading.value = true
  try {
    const { data } = await api.get(isLogin.value ? '/api/login-histories' : '/api/setup-histories', { params: { page: page.value, per_page: pageSize.value, search: search.value } })
    rows.value = data.data; total.value = data.total
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to load history') } finally { loading.value = false }
}
function onPageChange({ page: p, pageSize: ps }) { page.value = p; pageSize.value = ps; load() }
onMounted(load)
</script>
