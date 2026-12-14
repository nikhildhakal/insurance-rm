<template>
  <div>
    <AppCard title="Policy Approval Requests" subtitle="Draft policies waiting for approval.">
      <AppTable :columns="columns" :rows="rows" :loading="loading" :show-search="true" :paginate="true">
        <template #status="{ row }">
          <span :class="row.status === 'approved' ? 'text-green-600' : 'text-amber-600'" class="text-sm font-medium capitalize">{{ row.status }}</span>
        </template>
        <template #premium_amount="{ row }">{{ money(row.premium_amount) }}</template>
        <template #actions="{ row }">
          <AppButton size="sm" variant="primary" @click="openDetails(row)">View Details</AppButton>
        </template>
      </AppTable>
    </AppCard>

    <AppTeleport v-model="detailOpen" title="Approval Request Details" size="lg">
      <div v-if="detail" class="space-y-4 text-sm">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <p v-for="[label, value] in detailRows" :key="label">
            <span class="text-gray-500">{{ label }}:</span> <strong>{{ value || '—' }}</strong>
          </p>
        </div>
        <div v-if="detail.policy_summary">
          <p class="mb-1 font-semibold">Premium Summary</p>
          <p>Premium: {{ money(detail.policy_summary.premium_total?.amount) }}</p>
          <p>VAT: {{ money(detail.policy_summary.vat?.amount) }}</p>
          <p>Stamp Duty: {{ money(detail.policy_summary.stamp_duty?.amount) }}</p>
          <p>Total: {{ money(detail.policy_summary.total?.amount) }}</p>
        </div>
        <AppSelect v-if="detail.status === 'pending' && !detail.client_id" v-model="pickedClient" label="Select Customer (required to approve)"
          :options="clientOptions" placeholder="Select customer" />
      </div>
      <template #footer>
        <AppButton variant="ghost" @click="detailOpen = false">Close</AppButton>
        <AppButton v-if="detail?.status === 'pending'" variant="primary" :loading="approving"
          :disabled="!detail.client_id && !pickedClient" @click="approve">Approve Policy</AppButton>
      </template>
    </AppTeleport>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

defineOptions({ name: '/underwriting/policy-approvals' })

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'requested_by_name', label: 'Sent By' },
  { key: 'client_name', label: 'Customer' },
  { key: 'department_name', label: 'Department' },
  { key: 'product_name', label: 'Class' },
  { key: 'premium_amount', label: 'Amount' },
  { key: 'status', label: 'Status' },
  { key: 'actions', label: 'Actions' },
]
const rows = ref([])
const loading = ref(false)
const detail = ref(null)
const detailOpen = ref(false)
const approving = ref(false)
const pickedClient = ref(null)
const clientOptions = ref([])

const money = (v) => Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const detailRows = computed(() => {
  const d = detail.value || {}
  return [
    ['Sent By', d.requested_by_name], ['Customer', d.client_name || 'Not selected yet'], ['Customer Phone', d.client_phone],
    ['Draft No.', d.document_no], ['Policy No.', d.policy_number], ['Department', d.department_name],
    ['Class', d.product_name], ['Branch', d.branch_name], ['Premium', money(d.premium_amount)],
    ['Period', [d.policy_period_from, d.policy_period_to].filter(Boolean).join(' → ')],
    ['Requested At', d.created_at], ['Approved By', d.approved_by_name], ['Approved At', d.approved_at],
  ]
})

const load = async () => {
  loading.value = true
  try {
    const { data } = await api.get('/api/policy-approvals')
    rows.value = data.data || []
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to load requests')
  } finally {
    loading.value = false
  }
}

const openDetails = async (row) => {
  const { data } = await api.get(`/api/policy-approvals/${row.id}`)
  detail.value = data
  pickedClient.value = null
  if (!data.client_id && !clientOptions.value.length) {
    const res = await api.get('/api/policy/clients', { params: { per_page: 1000 } })
    clientOptions.value = (res.data.data || res.data).map(c => ({ value: c.id, label: `${c.c_name || c.kyc_name_en || ''}${c.code ? ' (' + c.code + ')' : ''}` }))
  }
  detailOpen.value = true
}

const approve = async () => {
  approving.value = true
  try {
    const { data } = await api.post(`/api/policy-approvals/${detail.value.id}/approve`, { client_id: pickedClient.value || undefined })
    toast.success(`Approved. Policy no: ${data.policy_number}`)
    detailOpen.value = false
    await load()
  } catch (e) {
    toast.error(e.response?.data?.message || 'Approval failed')
  } finally {
    approving.value = false
  }
}

onMounted(load)
</script>
